#!/usr/bin/env python3
"""Generate a Hindi voiceover with Piper TTS and mux it onto the reel.

Each line in lines.json is synthesized separately, trimmed, sped up if it
would overflow its time slot, and placed at its start time. The result is
mixed and loudness-normalized, then muxed with the silent video (H.264 copy +
AAC audio). Needs piper-tts, ffmpeg and ffprobe (see the GitHub workflow).
"""
import json
import os
import subprocess
import sys
import tempfile
import urllib.request

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..', '..'))
HF = 'https://huggingface.co/rhasspy/piper-voices'
MAX_TEMPO = 1.35


def run(cmd, **kw):
    print('+', ' '.join(cmd) if isinstance(cmd, list) else cmd, flush=True)
    return subprocess.run(cmd, check=True, **kw)


def duration(path):
    out = subprocess.check_output(['ffprobe', '-v', 'error', '-show_entries', 'format=duration',
                                   '-of', 'default=nw=1:nk=1', path])
    return float(out.strip())


def pick_voice(pref, workdir):
    url = 'https://huggingface.co/api/models/rhasspy/piper-voices/tree/main/hi/hi_IN?recursive=true'
    with urllib.request.urlopen(url, timeout=60) as r:
        tree = json.load(r)
    models = sorted(x['path'] for x in tree if x.get('path', '').endswith('.onnx'))
    print('Available Hindi Piper voices:', models)
    if not models:
        return None

    def rank(p):
        name = os.path.basename(p)
        pi = next((i for i, k in enumerate(pref) if k in name), len(pref))
        qi = {'high': 0, 'medium': 1, 'low': 2, 'x_low': 3}.get(name.rsplit('-', 1)[-1].replace('.onnx', ''), 4)
        return (pi, qi)

    best = sorted(models, key=rank)[0]
    print('Using voice:', best)
    model = os.path.join(workdir, os.path.basename(best))
    for suffix in ('', '.json'):
        urllib.request.urlretrieve(f'{HF}/resolve/main/{best}{suffix}', model + suffix)
    return model


def synth(model, text, out, length_scale):
    if model:
        run(['piper', '--model', model, '--config', model + '.json', '--output_file', out,
             '--length_scale', str(length_scale), '--sentence_silence', '0.15'],
            input=text.encode('utf-8'))
    else:  # fallback: espeak-ng Hindi
        run(['espeak-ng', '-v', 'hi', '-s', '150', '-w', out, text])


def main():
    cfg = json.load(open(os.path.join(HERE, 'lines.json'), encoding='utf-8'))
    video = os.path.join(ROOT, cfg['video'])
    output = os.path.join(ROOT, cfg['output'])
    voice_wav = os.path.join(ROOT, cfg['voice_wav'])
    vdur = duration(video)
    work = tempfile.mkdtemp()
    model = pick_voice(cfg.get('voice_preference', []), work)

    inputs, filters, report = [], [], []
    for i, line in enumerate(cfg['lines']):
        raw = os.path.join(work, f'l{i}.wav')
        synth(model, line['text'], raw, line.get('length_scale', cfg.get('length_scale', 1.0)))
        # trim leading/trailing silence to measure the real spoken length
        trimmed = os.path.join(work, f't{i}.wav')
        trim = ('silenceremove=start_periods=1:start_threshold=-45dB,areverse,'
                'silenceremove=start_periods=1:start_threshold=-45dB,areverse')
        run(['ffmpeg', '-y', '-v', 'error', '-i', raw, '-af', trim, trimmed])
        d = duration(trimmed)
        slot = line['end'] - line['start']
        tempo = min(MAX_TEMPO, max(1.0, d / slot))
        final_len = d / tempo
        report.append((i, round(d, 2), round(slot, 2), round(tempo, 2),
                       'OVERFLOW' if final_len > slot + 0.05 else 'ok'))
        inputs += ['-i', trimmed]
        ms = int(line['start'] * 1000)
        filters.append(f'[{i}:a]aresample=48000,atempo={tempo:.4f},adelay={ms}:all=1[a{i}]')

    n = len(cfg['lines'])
    mix = ''.join(f'[a{i}]' for i in range(n))
    filters.append(f'{mix}amix=inputs={n}:normalize=0:dropout_transition=0,'
                   'highpass=f=70,acompressor=threshold=-20dB:ratio=3:attack=5:release=120,'
                   f'loudnorm=I=-15:TP=-1.5:LRA=8,aresample=48000,apad,atrim=0:{vdur:.3f},'
                   'pan=stereo|c0=c0|c1=c0[vo]')
    run(['ffmpeg', '-y', '-v', 'error', *inputs, '-filter_complex', ';'.join(filters),
         '-map', '[vo]', '-c:a', 'pcm_s16le', voice_wav])
    run(['ffmpeg', '-y', '-v', 'error', '-i', video, '-i', voice_wav,
         '-map', '0:v:0', '-map', '1:a:0', '-c:v', 'copy', '-c:a', 'aac', '-b:a', '192k',
         '-t', f'{vdur:.3f}', '-movflags', '+faststart', output])

    print('\nline  spoken  slot  tempo  status')
    for r in report:
        print('  '.join(str(x) for x in r))
    print(subprocess.check_output(['ffprobe', '-v', 'error', '-show_entries',
                                   'stream=codec_name,width,height,sample_rate,channels:format=duration,size',
                                   '-of', 'compact', output]).decode())
    if any(r[4] != 'ok' for r in report):
        print('WARNING: some lines overflow their slot; shorten text in lines.json', file=sys.stderr)


if __name__ == '__main__':
    main()
