#!/usr/bin/env python3
"""Convert a fragmented MP4 (as written by Chrome's MediaRecorder) into a
standard progressive MP4 with a full sample table and correct duration.
No re-encoding: sample data is copied as-is.

usage: python3 remux.py input.mp4 output.mp4
"""
import struct
import sys


def boxes(d, o, e):
    while o + 8 <= e:
        sz, t = struct.unpack('>I4s', d[o:o + 8])
        h = 8
        if sz == 1:
            sz = struct.unpack('>Q', d[o + 8:o + 16])[0]
            h = 16
        elif sz == 0:
            sz = e - o
        yield t, o, o + h, o + sz
        o += sz


def find(d, o, e, t):
    for bt, bo, bs, be in boxes(d, o, e):
        if bt == t:
            return bo, bs, be
    return None


def box(t, payload):
    return struct.pack('>I4s', 8 + len(payload), t) + payload


def full(t, ver, flags, payload):
    return box(t, struct.pack('>I', (ver << 24) | flags) + payload)


def main(src, dst):
    d = open(src, 'rb').read()
    top = list(boxes(d, 0, len(d)))
    ftyp = next(x for x in top if x[0] == b'ftyp')
    moov = next(x for x in top if x[0] == b'moov')

    # init segment: tracks + trex defaults
    tracks = {}
    order = []
    trex = {}
    mvex = find(d, moov[2], moov[3], b'mvex')
    if mvex:
        for t, bo, bs, be in boxes(d, mvex[1], mvex[2]):
            if t == b'trex':
                tid, sdi, dur, size, flags = struct.unpack('>IIIII', d[bs + 4:bs + 24])
                trex[tid] = (dur, size, flags)
    mvhd = find(d, moov[2], moov[3], b'mvhd')
    mv_ver = d[mvhd[1]]
    mv_ts = struct.unpack('>I', d[mvhd[1] + (12 if mv_ver == 0 else 20):][:4])[0]
    for t, bo, bs, be in boxes(d, moov[2], moov[3]):
        if t != b'trak':
            continue
        tkhd = find(d, bs, be, b'tkhd')
        tver = d[tkhd[1]]
        tid = struct.unpack('>I', d[tkhd[1] + (12 if tver == 0 else 20):][:4])[0]
        mdia = find(d, bs, be, b'mdia')
        mdhd = find(d, mdia[1], mdia[2], b'mdhd')
        hver = d[mdhd[1]]
        ts = struct.unpack('>I', d[mdhd[1] + (12 if hver == 0 else 20):][:4])[0]
        hdlr = find(d, mdia[1], mdia[2], b'hdlr')
        minf = find(d, mdia[1], mdia[2], b'minf')
        stbl = find(d, minf[1], minf[2], b'stbl')
        stsd = find(d, stbl[1], stbl[2], b'stsd')
        minf_other = b''.join(d[bo2:be2] for t2, bo2, bs2, be2 in boxes(d, minf[1], minf[2]) if t2 != b'stbl')
        tracks[tid] = dict(
            tkhd=d[tkhd[0]:tkhd[2]], mdhd=d[mdhd[0]:mdhd[2]], hdlr=d[hdlr[0]:hdlr[2]],
            minf_other=minf_other, stsd=d[stsd[0]:stsd[2]], ts=ts,
            handler=d[hdlr[1] + 8:hdlr[1] + 12], samples=[], chunks=[], base_dts=None)
        order.append(tid)

    # fragments
    data = bytearray()
    for t, bo, bs, be in top:
        if t != b'moof':
            continue
        moof_start = bo
        for t2, bo2, bs2, be2 in boxes(d, bs, be):
            if t2 != b'traf':
                continue
            tfhd = find(d, bs2, be2, b'tfhd')
            fl = struct.unpack('>I', d[tfhd[1]:tfhd[1] + 4])[0] & 0xFFFFFF
            p = tfhd[1] + 4
            tid = struct.unpack('>I', d[p:p + 4])[0]; p += 4
            ddur, dsize, dflags = trex.get(tid, (0, 0, 0))
            base = moof_start
            if fl & 0x01:
                base = struct.unpack('>Q', d[p:p + 8])[0]; p += 8
            if fl & 0x02:
                p += 4
            if fl & 0x08:
                ddur = struct.unpack('>I', d[p:p + 4])[0]; p += 4
            if fl & 0x10:
                dsize = struct.unpack('>I', d[p:p + 4])[0]; p += 4
            if fl & 0x20:
                dflags = struct.unpack('>I', d[p:p + 4])[0]; p += 4
            tr = tracks[tid]
            tfdt = find(d, bs2, be2, b'tfdt')
            if tfdt and tr['base_dts'] is None:
                v = d[tfdt[1]]
                tr['base_dts'] = struct.unpack('>Q' if v else '>I', d[tfdt[1] + 4:tfdt[1] + (12 if v else 8)])[0]
            for t3, bo3, bs3, be3 in boxes(d, bs2, be2):
                if t3 != b'trun':
                    continue
                vf = struct.unpack('>I', d[bs3:bs3 + 4])[0]
                ver, tf = vf >> 24, vf & 0xFFFFFF
                q = bs3 + 4
                n = struct.unpack('>I', d[q:q + 4])[0]; q += 4
                doff = 0
                if tf & 0x01:
                    doff = struct.unpack('>i', d[q:q + 4])[0]; q += 4
                first_flags = None
                if tf & 0x04:
                    first_flags = struct.unpack('>I', d[q:q + 4])[0]; q += 4
                pos = base + doff
                chunk_off = len(data)
                cnt = 0
                for i in range(n):
                    dur, size, sflags, cto = ddur, dsize, dflags, 0
                    if tf & 0x100:
                        dur = struct.unpack('>I', d[q:q + 4])[0]; q += 4
                    if tf & 0x200:
                        size = struct.unpack('>I', d[q:q + 4])[0]; q += 4
                    if tf & 0x400:
                        sflags = struct.unpack('>I', d[q:q + 4])[0]; q += 4
                    if tf & 0x800:
                        cto = struct.unpack('>i' if ver else '>I', d[q:q + 4])[0]; q += 4
                    if i == 0 and first_flags is not None:
                        sflags = first_flags
                    data += d[pos:pos + size]
                    pos += size
                    sync = not (sflags & 0x00010000)
                    tr['samples'].append((dur, size, sync, cto))
                    cnt += 1
                if cnt:
                    tr['chunks'].append((chunk_off, cnt))

    # build moov
    def stbl_for(tr, mdat_data_start):
        s = tr['samples']
        stts, last = [], None
        for dur, _, _, _ in s:
            if last is not None and stts[-1][1] == dur:
                stts[-1][0] += 1
            else:
                stts.append([1, dur])
            last = dur
        out = tr['stsd']
        out += full(b'stts', 0, 0, struct.pack('>I', len(stts)) + b''.join(struct.pack('>II', c, v) for c, v in stts))
        if any(x[3] for x in s):
            ct = []
            for _, _, _, c in s:
                if ct and ct[-1][1] == c:
                    ct[-1][0] += 1
                else:
                    ct.append([1, c])
            out += full(b'ctts', 1, 0, struct.pack('>I', len(ct)) + b''.join(struct.pack('>Ii', a, b) for a, b in ct))
        if tr['handler'] == b'vide' and not all(x[2] for x in s):
            ss = [i + 1 for i, x in enumerate(s) if x[2]]
            out += full(b'stss', 0, 0, struct.pack('>I', len(ss)) + b''.join(struct.pack('>I', i) for i in ss))
        sc, prev = [], None
        for i, (_, cnt) in enumerate(tr['chunks']):
            if cnt != prev:
                sc.append((i + 1, cnt, 1))
                prev = cnt
        out += full(b'stsc', 0, 0, struct.pack('>I', len(sc)) + b''.join(struct.pack('>III', *x) for x in sc))
        out += full(b'stsz', 0, 0, struct.pack('>II', 0, len(s)) + b''.join(struct.pack('>I', x[1]) for x in s))
        offs = [mdat_data_start + o for o, _ in tr['chunks']]
        if offs and offs[-1] > 0xFFFFFFFF:
            out += full(b'co64', 0, 0, struct.pack('>I', len(offs)) + b''.join(struct.pack('>Q', o) for o in offs))
        else:
            out += full(b'stco', 0, 0, struct.pack('>I', len(offs)) + b''.join(struct.pack('>I', o) for o in offs))
        return box(b'stbl', out)

    def patch_dur(b, ver, off_v0, off_v1, value):
        b = bytearray(b)
        if ver == 0:
            struct.pack_into('>I', b, off_v0, min(value, 0xFFFFFFFF))
        else:
            struct.pack_into('>Q', b, off_v1, value)
        return bytes(b)

    def build_moov(mdat_data_start):
        traks = b''
        movie_dur = 0
        for tid in order:
            tr = tracks[tid]
            if not tr['samples']:
                continue
            mdur = sum(x[0] for x in tr['samples'])
            mvdur = round(mdur * mv_ts / tr['ts'])
            movie_dur = max(movie_dur, mvdur)
            # box header (8) + version/flags (4) + creation/modification + ids
            tk = patch_dur(tr['tkhd'], tr['tkhd'][8], 8 + 4 + 16, 8 + 4 + 24, mvdur)
            md = patch_dur(tr['mdhd'], tr['mdhd'][8], 8 + 4 + 12, 8 + 4 + 20, mdur)
            minf = box(b'minf', tr['minf_other'] + stbl_for(tr, mdat_data_start))
            traks += box(b'trak', tk + box(b'mdia', md + tr['hdlr'] + minf))
        mh = patch_dur(d[mvhd[0]:mvhd[2]], mv_ver, 8 + 4 + 12, 8 + 4 + 20, movie_dur)
        return box(b'moov', mh + traks), movie_dur / mv_ts

    head = bytearray(d[ftyp[1]:ftyp[2]])  # keep brands, ensure isom first
    ftyp_box = box(b'ftyp', b'isom' + struct.pack('>I', 512) + b'isomiso2avc1mp41')
    moov_box, _ = build_moov(0)
    big = len(data) + 16 > 0xFFFFFFFF
    mdat_hdr = struct.pack('>I4sQ', 1, b'mdat', len(data) + 16) if big else struct.pack('>I4s', len(data) + 8, b'mdat')
    start = len(ftyp_box) + len(moov_box) + len(mdat_hdr)
    moov_box, secs = build_moov(start)
    with open(dst, 'wb') as f:
        f.write(ftyp_box + moov_box + mdat_hdr)
        f.write(data)
    info = {tracks[t]['handler'].decode(): len(tracks[t]['samples']) for t in order}
    print(f'wrote {dst}: {secs:.2f}s, samples={info}, bytes={start + len(data)}')


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
