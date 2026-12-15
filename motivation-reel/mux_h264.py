#!/usr/bin/env python3
"""Wrap the packed H.264 stream from reel.js renderVideo() into an MP4.

Packed format: uint32 BE header length, JSON header {w,h,fps,sizes,keys,ts,desc},
then the AVCC samples back to back. desc is the avcC record (base64).

usage: python3 mux_h264.py packed.bin output.mp4
"""
import base64
import json
import struct
import sys


def box(t, payload):
    return struct.pack('>I4s', 8 + len(payload), t) + payload


def full(t, ver, flags, payload):
    return box(t, struct.pack('>I', (ver << 24) | flags) + payload)


MATRIX = struct.pack('>9I', 0x10000, 0, 0, 0, 0x10000, 0, 0, 0, 0x40000000)


def main(src, dst):
    d = open(src, 'rb').read()
    hl = struct.unpack('>I', d[:4])[0]
    meta = json.loads(d[4:4 + hl])
    data = d[4 + hl:]
    w, h, fps = meta['w'], meta['h'], meta['fps']
    sizes, keys, ts = meta['sizes'], meta['keys'], meta['ts']
    avcc = base64.b64decode(meta['desc'])
    n = len(sizes)
    assert sum(sizes) == len(data), 'size mismatch'

    timescale = fps * 1000
    fdur = 1000
    pts = [round(t * timescale / 1_000_000) for t in ts]
    order = sorted(pts)
    delay = max(0, max(order[i] - pts[i] for i in range(n)))
    dts = [order[i] - delay for i in range(n)]
    cts = [pts[i] - dts[i] for i in range(n)]
    duration = n * fdur

    avc1 = (b'\0' * 6 + struct.pack('>H', 1) + b'\0' * 16 + struct.pack('>HH', w, h)
            + struct.pack('>II', 0x480000, 0x480000) + b'\0' * 4 + struct.pack('>H', 1)
            + b'\0' * 32 + struct.pack('>Hh', 0x18, -1) + box(b'avcC', avcc))
    stsd = full(b'stsd', 0, 0, struct.pack('>I', 1) + box(b'avc1', avc1))
    stts = full(b'stts', 0, 0, struct.pack('>III', 1, n, fdur))
    ctts = b''
    if any(cts):
        runs = []
        for c in cts:
            if runs and runs[-1][1] == c:
                runs[-1][0] += 1
            else:
                runs.append([1, c])
        ctts = full(b'ctts', 0, 0, struct.pack('>I', len(runs)) + b''.join(struct.pack('>II', a, b) for a, b in runs))
    ks = [i + 1 for i, k in enumerate(keys) if k]
    stss = full(b'stss', 0, 0, struct.pack('>I', len(ks)) + b''.join(struct.pack('>I', k) for k in ks))
    stsc = full(b'stsc', 0, 0, struct.pack('>IIII', 1, 1, n, 1))
    stsz = full(b'stsz', 0, 0, struct.pack('>II', 0, n) + b''.join(struct.pack('>I', s) for s in sizes))

    def build(offset):
        stco = full(b'stco', 0, 0, struct.pack('>II', 1, offset))
        stbl = box(b'stbl', stsd + stts + ctts + stss + stsc + stsz + stco)
        dinf = box(b'dinf', full(b'dref', 0, 0, struct.pack('>I', 1) + full(b'url ', 0, 1, b'')))
        minf = box(b'minf', full(b'vmhd', 0, 1, b'\0' * 8) + dinf + stbl)
        hdlr = full(b'hdlr', 0, 0, b'\0' * 4 + b'vide' + b'\0' * 12 + b'VideoHandler\0')
        mdhd = full(b'mdhd', 0, 0, struct.pack('>IIIIHH', 0, 0, timescale, duration, 0x55C4, 0))
        mv_dur = duration * 1000 // timescale
        tkhd = full(b'tkhd', 0, 3, struct.pack('>IIIII', 0, 0, 1, 0, mv_dur) + b'\0' * 8
                    + struct.pack('>hhHH', 0, 0, 0, 0) + MATRIX + struct.pack('>II', w << 16, h << 16))
        trak = box(b'trak', tkhd + box(b'mdia', mdhd + hdlr + minf))
        mvhd = full(b'mvhd', 0, 0, struct.pack('>IIIIIH', 0, 0, 1000, mv_dur, 0x10000, 0x100) + b'\0' * 10
                    + MATRIX + b'\0' * 24 + struct.pack('>I', 2))
        return box(b'moov', mvhd + trak)

    ftyp = box(b'ftyp', b'isom' + struct.pack('>I', 512) + b'isomiso2avc1mp41')
    moov = build(0)
    mdat_hdr = struct.pack('>I4s', 8 + len(data), b'mdat')
    moov = build(len(ftyp) + len(moov) + len(mdat_hdr))
    with open(dst, 'wb') as f:
        f.write(ftyp + moov + mdat_hdr + data)
    print(f'wrote {dst}: {n} frames, {duration / timescale:.2f}s, {w}x{h}, keyframes={len(ks)}, reorder={"yes" if any(cts) else "no"}')


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
