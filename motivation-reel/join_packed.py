#!/usr/bin/env python3
"""Join packed H.264 chunks from renderVideo({from, to}) into one packed file.
Every chunk must start with a keyframe and use the same avcC (same encoder config).

usage: python3 join_packed.py out.bin chunk0.bin chunk1.bin ...
"""
import json
import struct
import sys


def read(p):
    d = open(p, 'rb').read()
    n = struct.unpack('>I', d[:4])[0]
    return json.loads(d[4:4 + n]), d[4 + n:]


def main(out, parts):
    metas, datas = zip(*(read(p) for p in parts))
    descs = {m['desc'] for m in metas}
    if len(descs) != 1:
        sys.exit('chunks have different avcC; cannot join without re-encoding')
    m = dict(metas[0])
    for k in ('sizes', 'keys', 'ts'):
        m[k] = [v for mm in metas for v in mm[k]]
    for mm in metas:
        assert mm['keys'][0] == 1, 'chunk does not start with a keyframe'
    mj = json.dumps(m).encode()
    with open(out, 'wb') as f:
        f.write(struct.pack('>I', len(mj)) + mj + b''.join(datas))
    print(f'joined {len(parts)} chunks: {len(m["sizes"])} frames')


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2:])
