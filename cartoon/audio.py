"""
Background music and sound effects, synthesised in code (no files, no licences).

- music(mood, seconds, path): cheerful loop for kids' stories. Moods: happy,
  calm, adventure, funny, sad. Chords + bass + marimba-like melody + light
  percussion, all generated with a fixed seed per story.
- SFX: boing, thud, whoosh, pop, chime, sparkle, step, splash.
- Ambience beds: birds, wind, rain.
- track(events, seconds, path): mixes timed sound effects (+ ambience) into one WAV.
"""

from __future__ import annotations

import math
import random
import struct
import wave
from array import array
from pathlib import Path

RATE = 22050
SFX = ("boing", "thud", "whoosh", "pop", "chime", "sparkle", "step", "splash")
AMBIENCE = ("none", "birds", "wind", "rain")
MOODS = ("happy", "calm", "adventure", "funny", "sad")

NOTE = {"C": 0, "C#": 1, "D": 2, "D#": 3, "E": 4, "F": 5, "F#": 6, "G": 7, "G#": 8, "A": 9, "A#": 10, "B": 11}


def hz(midi: float) -> float:
    return 440.0 * 2 ** ((midi - 69) / 12)


def chord(name: str, octave: int = 4) -> list[int]:
    minor = name.endswith("m")
    root = NOTE[name.rstrip("m")] + 12 * (octave + 1)
    return [root, root + (3 if minor else 4), root + 7]


PRESETS = {
    "happy": {"bpm": 112, "chords": ["C", "G", "Am", "F"], "wave": "marimba", "drums": True, "swing": 0.0},
    "calm": {"bpm": 78, "chords": ["F", "C", "Dm", "A#"], "wave": "bell", "drums": False, "swing": 0.0},
    "adventure": {"bpm": 124, "chords": ["Dm", "A#", "F", "C"], "wave": "pluck", "drums": True, "swing": 0.0},
    "funny": {"bpm": 132, "chords": ["C", "Am", "F", "G"], "wave": "pluck", "drums": True, "swing": 0.18},
    "sad": {"bpm": 70, "chords": ["Am", "F", "C", "G"], "wave": "bell", "drums": False, "swing": 0.0},
}


def tone(buf: array, start: float, freq: float, length: float, vol: float, kind: str) -> None:
    i0 = int(start * RATE)
    n = int(length * RATE)
    end = min(len(buf), i0 + n)
    tw = 2 * math.pi * freq / RATE
    decay = {"marimba": 7.0, "pluck": 9.0, "bell": 3.0, "bass": 5.0, "pad": 0.6}.get(kind, 5.0)
    for k in range(max(0, i0), end):
        j = k - i0
        t = j / RATE
        env = math.exp(-decay * t) * min(1.0, j / 60)  # tiny attack avoids clicks
        if kind == "marimba":
            v = math.sin(tw * j) + 0.25 * math.sin(4 * tw * j) * math.exp(-20 * t)
        elif kind == "pluck":
            v = math.sin(tw * j) + 0.5 * math.sin(2 * tw * j) + 0.2 * math.sin(3 * tw * j)
        elif kind == "bell":
            v = math.sin(tw * j) + 0.35 * math.sin(2.76 * tw * j) * math.exp(-4 * t)
        elif kind == "pad":
            v = math.sin(tw * j) * (0.6 + 0.4 * math.sin(2 * math.pi * 0.5 * t)) * min(1.0, t * 3)
        else:  # bass
            v = math.sin(tw * j) + 0.3 * math.sin(2 * tw * j)
        buf[k] += vol * env * v


def noise_hit(buf: array, start: float, length: float, vol: float, rng: random.Random, bright: float = 0.6) -> None:
    i0 = int(start * RATE)
    n = int(length * RATE)
    prev = 0.0
    for j in range(n):
        k = i0 + j
        if k >= len(buf):
            break
        prev = bright * rng.uniform(-1, 1) + (1 - bright) * prev
        buf[k] += vol * prev * math.exp(-30 * j / RATE)


def music(mood: str, seconds: float, path: Path, seed: int = 1) -> Path:
    p = PRESETS.get(mood, PRESETS["happy"])
    rng = random.Random(seed)
    buf = array("f", [0.0]) * int((seconds + 1) * RATE)
    beat = 60.0 / p["bpm"]
    bar = 4 * beat
    # an 8-bar melody, reused with small variations so it feels like a song
    phrase = []
    for b in range(8):
        tones = chord(p["chords"][b % 4], 5) + [chord(p["chords"][b % 4], 5)[0] + 12]
        for step in range(8):
            if rng.random() < (0.55 if p["bpm"] > 100 else 0.4):
                phrase.append((b * bar + step * beat / 2, rng.choice(tones)))
    t0 = 0.0
    loop = 0
    while t0 < seconds:
        for b in range(8):
            start = t0 + b * bar
            if start > seconds:
                break
            c = p["chords"][b % 4]
            for m in chord(c, 3):  # soft chord pad
                tone(buf, start, hz(m), bar, 0.05, "pad")
            root = chord(c, 2)[0]
            for q in range(4):  # bass on every beat (root, fifth)
                swing = p["swing"] * beat if q % 2 else 0
                tone(buf, start + q * beat + swing, hz(root + (7 if q % 2 else 0)), beat * 0.9, 0.14, "bass")
            if p["drums"]:
                for q in range(8):
                    at = start + q * beat / 2
                    noise_hit(buf, at, 0.05, 0.05 if q % 2 else 0.03, rng, 0.9)  # shaker
                    if q in (0, 4):
                        tone(buf, at, 60, 0.18, 0.25, "bass")  # soft kick
        for at, m in phrase:
            when = t0 + at
            if when < seconds:
                tone(buf, when, hz(m + (12 if loop % 2 and rng.random() < 0.2 else 0)), beat * 1.5, 0.11, p["wave"])
        t0 += 8 * bar
        loop += 1
    fade(buf, 1.0, 2.0)
    return write(buf, path)


def fade(buf: array, fade_in: float, fade_out: float) -> None:
    n = len(buf)
    a, b = int(fade_in * RATE), int(fade_out * RATE)
    for k in range(min(a, n)):
        buf[k] *= k / a
    for k in range(min(b, n)):
        buf[n - 1 - k] *= k / b


def write(buf: array, path: Path) -> Path:
    peak = max(1e-6, max(abs(v) for v in buf))
    gain = 0.9 / peak if peak > 0.9 else 1.0
    with wave.open(str(path), "w") as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(RATE)
        w.writeframes(b"".join(struct.pack("<h", int(max(-1.0, min(1.0, v * gain)) * 32000)) for v in buf))
    return path


# --------------------------------------------------------------------------- effects

def sfx(buf: array, name: str, at: float, rng: random.Random, vol: float = 1.0) -> None:
    i0 = int(at * RATE)

    def put(j: int, v: float) -> None:
        if 0 <= i0 + j < len(buf):
            buf[i0 + j] += vol * v

    if name == "boing":
        n, ph = int(0.45 * RATE), 0.0
        for j in range(n):
            t = j / RATE
            f = 220 + 520 * (1 - math.exp(-9 * t)) + 30 * math.sin(2 * math.pi * 18 * t)
            ph += 2 * math.pi * f / RATE
            put(j, 0.5 * math.sin(ph) * math.exp(-5 * t))
    elif name == "thud":
        n, ph, prev = int(0.3 * RATE), 0.0, 0.0
        for j in range(n):
            t = j / RATE
            ph += 2 * math.pi * (95 - 55 * t / 0.3) / RATE
            prev = 0.15 * rng.uniform(-1, 1) + 0.85 * prev
            put(j, (0.7 * math.sin(ph) + 0.6 * prev) * math.exp(-14 * t))
    elif name == "whoosh":
        n, prev = int(0.5 * RATE), 0.0
        for j in range(n):
            t = j / 0.5 / RATE
            a = 0.05 + 0.5 * t
            prev = a * rng.uniform(-1, 1) + (1 - a) * prev
            put(j, 0.55 * prev * math.sin(math.pi * t))
    elif name == "pop":
        n, ph = int(0.09 * RATE), 0.0
        for j in range(n):
            t = j / RATE
            ph += 2 * math.pi * (500 + 9000 * t) / RATE
            put(j, 0.45 * math.sin(ph) * math.exp(-45 * t))
    elif name in ("chime", "sparkle"):
        notes = [1318.5, 1568.0, 2093.0] if name == "chime" else [2637.0, 3136.0, 3520.0, 4186.0]
        for k, f in enumerate(notes):
            off = int(k * (0.09 if name == "chime" else 0.05) * RATE)
            for j in range(int(0.9 * RATE)):
                t = j / RATE
                put(off + j, 0.18 * math.sin(2 * math.pi * f * t) * math.exp(-5 * t))
    elif name == "step":
        prev = 0.0
        for j in range(int(0.06 * RATE)):
            prev = 0.3 * rng.uniform(-1, 1) + 0.7 * prev
            put(j, 0.25 * prev * math.exp(-60 * j / RATE))
    elif name == "splash":
        prev = 0.0
        for j in range(int(0.6 * RATE)):
            t = j / RATE
            prev = 0.8 * rng.uniform(-1, 1) + 0.2 * prev
            put(j, 0.35 * prev * math.exp(-7 * t) * min(1.0, t * 40))


def ambience(buf: array, kind: str, rng: random.Random) -> None:
    n = len(buf)
    if kind == "birds":
        t = rng.uniform(0.3, 1.2)
        while t < n / RATE:
            f0 = rng.uniform(2400, 3600)
            for c in range(rng.randint(2, 4)):  # chirp-chirp
                i0 = int((t + c * 0.11) * RATE)
                ph = 0.0
                for j in range(int(0.07 * RATE)):
                    if i0 + j >= n:
                        break
                    tt = j / RATE
                    ph += 2 * math.pi * (f0 + 1800 * math.sin(math.pi * tt / 0.07)) / RATE
                    buf[i0 + j] += 0.05 * math.sin(ph) * math.sin(math.pi * tt / 0.07)
            t += rng.uniform(1.2, 3.0)
    elif kind in ("wind", "rain"):
        prev = 0.0
        for k in range(n):
            if kind == "wind":
                a = 0.02
                prev = a * rng.uniform(-1, 1) + (1 - a) * prev
                buf[k] += 0.9 * prev * (0.5 + 0.5 * math.sin(2 * math.pi * k / RATE / 4.0))
            else:
                prev = 0.6 * rng.uniform(-1, 1) + 0.4 * prev
                buf[k] += 0.03 * prev


def track(events: list[tuple[float, str]], seconds: float, path: Path, ambient: str = "none", seed: int = 1) -> Path:
    """All effects of one scene in a WAV the length of the scene."""
    rng = random.Random(seed)
    buf = array("f", [0.0]) * max(1, int(seconds * RATE))
    if ambient in AMBIENCE and ambient != "none":
        ambience(buf, ambient, rng)
    for at, name in sorted(events):
        if name in SFX and 0 <= at < seconds:
            sfx(buf, name, at, rng)
    return write(buf, path)
