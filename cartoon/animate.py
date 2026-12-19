"""
Character animation for Kiro's SVG scenes.

Kiro draws every character as a "rig": a group id="char-<name>" with parts
marked by class: eyes, mouth, mouth-open, arm-left, arm-right, leg-left,
leg-right (each may carry data-pivot="x y" = joint position). Backgrounds can
mark class="cloud" (drifts) and class="sway" (trees, flowers swing).

For every video frame we set SVG transforms on those groups (walk, run, jump,
wave, dance, fall, celebrate, talk, breathing, blinking, lip-sync to the voice
loudness), then rsvg-convert renders the frames in parallel.
"""

from __future__ import annotations

import math
import os
import re
import subprocess
import wave
import xml.etree.ElementTree as ET
from array import array
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

ACTIONS = ("idle", "talk", "walk", "run", "jump", "wave", "dance", "fall", "sit", "celebrate")
EMOTIONS = ("neutral", "happy", "laughing", "sad", "angry", "surprised", "worried")
MOVES = ("none", "enter_left", "enter_right", "exit_left", "exit_right")
PARTS = ("eyes", "mouth", "mouth-open", "arm-left", "arm-right", "leg-left", "leg-right", "head", "tail",
         "brow-left", "brow-right", "tear")
SVG = "{http://www.w3.org/2000/svg}"
NUM = r"-?\d*\.?\d+(?:e-?\d+)?"


def local(tag: str) -> str:
    return tag.rsplit("}", 1)[-1].lower()


def classes(el: ET.Element) -> set[str]:
    return set((el.get("class") or "").split())


def _f(v, default=0.0) -> float:
    try:
        return float(re.match(NUM, str(v).strip()).group(0))
    except (AttributeError, TypeError, ValueError):
        return default


def bbox(el: ET.Element) -> tuple[float, float, float, float] | None:
    """Rough bounding box from shape coordinates (ignores inner transforms)."""
    xs: list[float] = []
    ys: list[float] = []
    for e in el.iter():
        a, tag = e.attrib, local(e.tag)
        if tag in ("circle", "ellipse"):
            cx, cy = _f(a.get("cx")), _f(a.get("cy"))
            rx = _f(a.get("r", a.get("rx")))
            ry = _f(a.get("r", a.get("ry")))
            xs += [cx - rx, cx + rx]
            ys += [cy - ry, cy + ry]
        elif tag == "rect":
            x, y = _f(a.get("x")), _f(a.get("y"))
            xs += [x, x + _f(a.get("width"))]
            ys += [y, y + _f(a.get("height"))]
        elif tag == "line":
            xs += [_f(a.get("x1")), _f(a.get("x2"))]
            ys += [_f(a.get("y1")), _f(a.get("y2"))]
        elif tag in ("polygon", "polyline", "path"):
            raw = a.get("points") if tag != "path" else a.get("d")
            if tag == "path" and raw and re.search(r"[a-z]", raw.replace("e", "")):
                # relative commands: use only the first absolute point
                nums = [float(n) for n in re.findall(NUM, raw)[:2]]
            else:
                nums = [float(n) for n in re.findall(NUM, raw or "")]
            xs += nums[0::2]
            ys += nums[1::2]
    if not xs or not ys:
        return None
    return min(xs), min(ys), max(xs), max(ys)


def pivot(el: ET.Element, where: str) -> tuple[float, float]:
    p = re.findall(NUM, el.get("data-pivot") or "")
    if len(p) >= 2:
        return float(p[0]), float(p[1])
    b = bbox(el) or (0, 0, 1080, 1920)
    cx = (b[0] + b[2]) / 2
    return {"bottom": (cx, b[3]), "top": (cx, b[1])}.get(where, (cx, (b[1] + b[3]) / 2))


class Part:
    def __init__(self, el: ET.Element, where: str):
        self.el = el
        self.orig = el.get("transform", "")
        self.px, self.py = pivot(el, where)
        self.display = el.get("display")

    def set(self, dx=0.0, dy=0.0, rot=0.0, sx=1.0, sy=1.0) -> None:
        ours = (f"translate({dx:.1f} {dy:.1f}) translate({self.px:.1f} {self.py:.1f}) rotate({rot:.2f}) "
                f"scale({sx:.3f} {sy:.3f}) translate({-self.px:.1f} {-self.py:.1f})")
        self.el.set("transform", (ours + " " + self.orig).strip())

    def show(self, visible: bool) -> None:
        self.el.set("display", "inline" if visible else "none")


class Character:
    def __init__(self, el: ET.Element, index: int):
        self.id = (el.get("id") or "").removeprefix("char-").lower()
        self.index = index
        self.body = Part(el, "bottom")
        self.parts: dict[str, list[Part]] = {}
        for e in el.iter():
            if e is el:
                continue
            for c in classes(e) & set(PARTS):
                where = "top" if c.startswith(("arm", "leg")) else ("bottom" if c == "head" else "center")
                self.parts.setdefault(c, []).append(Part(e, where))
        self._add_face(el)
        for p in self.parts.get("mouth-open", []) + self.parts.get("tear", []):
            p.show(False)

    def _add_face(self, el: ET.Element) -> None:
        """Eyebrows (for expressions) and a tear drop, drawn just above / below the eyes if Kiro did not."""
        eyes = self.parts.get("eyes")
        if not eyes:
            return
        b = bbox(eyes[0].el)
        if not b:
            return
        x0, y0, x1, y1 = b
        w, h = max(20.0, x1 - x0), max(20.0, y1 - y0)
        parent = next((e for e in el.iter() if eyes[0].el in list(e)), el)
        if not self.parts.get("brow-left"):
            for side, cx in (("brow-left", x0 + w * 0.25), ("brow-right", x0 + w * 0.75)):
                g = ET.SubElement(parent, SVG + "g", {"class": side, "data-pivot": f"{cx:.1f} {y0 - h * 0.3:.1f}"})
                d = f"M{cx - w * 0.17:.1f} {y0 - h * 0.28:.1f} Q{cx:.1f} {y0 - h * 0.38:.1f} {cx + w * 0.17:.1f} {y0 - h * 0.28:.1f}"
                sw = max(7.0, h * 0.16)
                # light edge + dark brow: visible on light and dark faces
                ET.SubElement(g, SVG + "path", {"d": d, "stroke": "#f8fafc", "stroke-width": f"{sw + 6:.1f}", "stroke-linecap": "round", "fill": "none", "opacity": "0.85"})
                ET.SubElement(g, SVG + "path", {"d": d, "stroke": "#1f2937", "stroke-width": f"{sw:.1f}", "stroke-linecap": "round", "fill": "none"})
                self.parts.setdefault(side, []).append(Part(g, "center"))
        if not self.parts.get("tear"):
            tx, ty, r = x0 + w * 0.2, y1 + h * 0.15, max(12.0, h * 0.22)
            g = ET.SubElement(parent, SVG + "g", {"class": "tear", "data-pivot": f"{tx:.1f} {ty:.1f}"})
            ET.SubElement(g, SVG + "path", {"d": f"M{tx:.1f} {ty - r * 1.6:.1f} Q{tx + r:.1f} {ty:.1f} {tx:.1f} {ty + r:.1f} Q{tx - r:.1f} {ty:.1f} {tx:.1f} {ty - r * 1.6:.1f} Z",
                                           "fill": "#60a5fa", "stroke": "#1d4ed8", "stroke-width": "2"})
            self.parts.setdefault("tear", []).append(Part(g, "center"))

    def each(self, name: str):
        return self.parts.get(name, [])


class Rig:
    def __init__(self, svg: str):
        ET.register_namespace("", "http://www.w3.org/2000/svg")
        self.root = ET.fromstring(svg)
        self.chars = [Character(e, i) for i, e in enumerate(e for e in self.root.iter() if (e.get("id") or "").lower().startswith("char-"))]
        self.clouds = [Part(e, "center") for e in self.root.iter() if "cloud" in classes(e) or (e.get("id") or "").lower() in ("clouds", "cloud")]
        self.sway = [Part(e, "bottom") for e in self.root.iter() if "sway" in classes(e)]

    def character(self, cid: str) -> Character | None:
        cid = cid.lower()
        return next((c for c in self.chars if c.id == cid), None)

    def frame(self, t: float, dur: float, plan: dict[str, dict], speaking: str | None, loud: float,
              emotions: dict[str, str] | None = None) -> str:
        """speaking = id of the character talking right now (None = narrator or silence)."""
        emotions = emotions or {}
        for i, c in enumerate(self.clouds):
            c.set(dx=((18 + 6 * i) * t) % 400 - 40 * i)
        for i, s in enumerate(self.sway):
            s.set(rot=2.5 * math.sin(2 * math.pi * t / 2.4 + i))
        for c in self.chars:
            pose(c, plan.get(c.id, {"action": "idle", "move": "none"}), t, dur, speaking == c.id, loud,
                 listening=speaking is not None and speaking != c.id, emotion=emotions.get(c.id, "neutral"))
        return ET.tostring(self.root, encoding="unicode")


def ease(p: float) -> float:
    p = max(0.0, min(1.0, p))
    return p * p * (3 - 2 * p)


def pose(c: Character, plan: dict, t: float, dur: float, speaking: bool, loud: float, listening: bool = False,
         emotion: str = "neutral") -> None:
    action, move = plan.get("action", "idle"), plan.get("move", "none")
    ph = c.index * 1.3
    dx = dy = rot = 0.0
    sx = 1.0
    sy = 1.0 + 0.012 * math.sin(2 * math.pi * t / 1.7 + ph)  # breathing
    limb = {"arm-left": 0.0, "arm-right": 0.0, "leg-left": 0.0, "leg-right": 0.0}
    head = 2.0 * math.sin(2 * math.pi * t / 2.2 + ph)

    if action in ("walk", "run"):
        period, bounce, swing = (0.36, 22, 30) if action == "run" else (0.56, 13, 22)
        s = math.sin(2 * math.pi * t / period + ph)
        dy -= bounce * abs(s)
        rot += 6 if action == "run" else 0
        limb.update({"leg-left": swing * s, "leg-right": -swing * s, "arm-left": -0.8 * swing * s, "arm-right": 0.8 * swing * s})
    elif action == "jump":
        hop = max(0.0, math.sin(2 * math.pi * t / 1.0 + ph))
        dy -= 170 * hop
        sy *= 1 - 0.08 * (1 - hop) * (hop < 0.15)
        limb.update({"arm-left": 35 * hop, "arm-right": -35 * hop})
    elif action == "wave":
        limb["arm-right"] = -120 + 28 * math.sin(2 * math.pi * t / 0.45)
    elif action == "dance":
        rot += 8 * math.sin(2 * math.pi * t / 0.8 + ph)
        dy -= 18 * abs(math.sin(2 * math.pi * t / 0.4 + ph))
        limb.update({"arm-left": 50 * math.sin(2 * math.pi * t / 0.8), "arm-right": -50 * math.sin(2 * math.pi * t / 0.8)})
    elif action == "celebrate":
        hop = max(0.0, math.sin(2 * math.pi * t / 0.7 + ph))
        dy -= 90 * hop
        limb.update({"arm-left": 150 - 15 * hop, "arm-right": -150 + 15 * hop})
    elif action == "fall":
        p = ease(t / 0.7)
        rot += 80 * p
        dy += 10 * p
        limb.update({"arm-left": 60 * p, "arm-right": -60 * p})
    elif action == "sit":
        dy += 25
        sy *= 0.94
    elif action == "talk":
        head = 4 * math.sin(2 * math.pi * t / 0.9 + ph)
        limb["arm-right"] = -25 + 12 * math.sin(2 * math.pi * t / 1.1)

    if move != "none":
        span = 620
        if move.startswith("enter"):
            off = (1 - ease(t / max(0.5, 0.6 * dur))) * span
        else:
            off = ease((t - 0.4 * dur) / max(0.5, 0.6 * dur)) * span
        dx += -off if move.endswith("left") else off
        if 0 < off < span and action not in ("walk", "run"):  # moving: add steps
            s = math.sin(2 * math.pi * t / 0.56 + ph)
            dy -= 12 * abs(s)
            limb.update({"leg-left": 20 * s, "leg-right": -20 * s})

    calm = action in ("idle", "talk", "sit")
    if speaking:
        dy -= 3 * loud
        head += 3 * loud
        if calm:  # talking with the hands
            limb["arm-right"] = -35 + 22 * math.sin(2 * math.pi * t / 0.7)
            limb["arm-left"] = 15 + 10 * math.sin(2 * math.pi * t / 0.9 + 1)
    elif listening and calm:  # listener nods and leans in
        head = 5 * max(0.0, math.sin(2 * math.pi * t / 1.2 + ph))
        rot += 2.0

    if emotion == "laughing":
        dy -= 8 * abs(math.sin(2 * math.pi * t / 0.3))
        head += 4 * math.sin(2 * math.pi * t / 0.3)
    elif emotion == "sad":
        head -= 6
        sy *= 0.97
        limb["arm-left"] *= 0.4
        limb["arm-right"] *= 0.4
    elif emotion == "angry":
        dx += 3 * math.sin(2 * math.pi * t / 0.08)  # shaking
        limb.update({"arm-left": 25, "arm-right": -25})
    elif emotion == "surprised":
        dy -= 10 * max(0.0, 1 - t / 0.3)
        limb.update({"arm-left": 70, "arm-right": -70})
    elif emotion == "worried":
        head = 3 * math.sin(2 * math.pi * t / 0.5)

    c.body.set(dx=dx, dy=dy, rot=rot, sx=sx, sy=sy)
    for name, angle in limb.items():
        for p in c.each(name):
            p.set(rot=angle)
    for p in c.each("head"):
        p.set(rot=head)
    for p in c.each("tail"):
        p.set(rot=10 * math.sin(2 * math.pi * t / 0.9 + ph))

    face = FACES.get(emotion, FACES["neutral"])
    period = 3.1 + 0.7 * c.index  # blink
    closed = (t + ph) % period < 0.13
    for p in c.each("eyes"):
        p.set(sx=face["eyes"], sy=0.1 if closed else face["eyes"] * face["squint"])
    for p in c.each("brow-left"):
        p.set(dy=face["brow_dy"], rot=face["brow_rot"])
    for p in c.each("brow-right"):
        p.set(dy=face["brow_dy"], rot=-face["brow_rot"])
    for p in c.each("tear"):
        p.show(emotion == "sad")
        p.set(dy=(t * 60) % 70)

    open_mouth = (speaking and loud > 0.28) or emotion in ("laughing", "surprised") and not speaking
    if c.each("mouth-open"):
        for p in c.each("mouth-open"):
            p.show(open_mouth)
            p.set(sx=0.7 if emotion == "surprised" else 1.0, sy=(0.6 + 0.4 * abs(math.sin(2 * math.pi * t / 0.3))) if emotion == "laughing" else 1.0)
        for p in c.each("mouth"):
            p.show(not open_mouth)
            p.set(sy=face["mouth"])
    else:
        for p in c.each("mouth"):
            p.set(sy=face["mouth"] * (1.0 + (1.4 * loud if speaking else 0.0)))


# Eye size, squint, eyebrow lift / tilt and mouth shape per emotion. mouth -1 = smile flipped into a frown.
FACES = {
    "neutral": {"eyes": 1.0, "squint": 1.0, "brow_dy": 0, "brow_rot": 0, "mouth": 1.0},
    "happy": {"eyes": 1.0, "squint": 0.85, "brow_dy": -6, "brow_rot": 0, "mouth": 1.2},
    "laughing": {"eyes": 1.0, "squint": 0.45, "brow_dy": -8, "brow_rot": 0, "mouth": 1.3},
    "sad": {"eyes": 0.95, "squint": 0.9, "brow_dy": -4, "brow_rot": -16, "mouth": -1.0},
    "angry": {"eyes": 0.95, "squint": 0.75, "brow_dy": 6, "brow_rot": 20, "mouth": 0.35},
    "surprised": {"eyes": 1.25, "squint": 1.0, "brow_dy": -16, "brow_rot": 0, "mouth": 1.0},
    "worried": {"eyes": 1.1, "squint": 1.0, "brow_dy": -6, "brow_rot": -10, "mouth": -0.6},
}


def action_sounds(plan: dict[str, dict], dur: float, index_of: dict[str, int]) -> list[tuple[float, str]]:
    """Sound effects that match what the characters do (same timing as pose())."""
    ev: list[tuple[float, str]] = []
    for cid, p in plan.items():
        ph = index_of.get(cid, 0) * 1.3
        action, move = p.get("action", "idle"), p.get("move", "none")
        if action == "jump":
            k = 0
            while (t := (k - ph / (2 * math.pi)) * 1.0) < dur:
                if t >= 0:
                    ev.append((t, "boing"))
                k += 1
        elif action == "fall":
            ev.append((0.65, "thud"))
        elif action == "celebrate":
            ev.append((0.2, "sparkle"))
        elif action in ("walk", "run"):
            period = 0.36 if action == "run" else 0.56
            t = 0.0
            while t < dur:
                ev.append((t, "step"))
                t += period / 2
        if move.startswith("enter"):
            ev.append((0.05, "whoosh"))
        elif move.startswith("exit"):
            ev.append((0.4 * dur, "whoosh"))
    return ev


def loudness(wav_path: Path, fps: int, frames: int) -> list[float]:
    """Voice loudness per video frame, 0..1 (drives the lip-sync)."""
    try:
        with wave.open(str(wav_path)) as w:
            rate, width, channels = w.getframerate(), w.getsampwidth(), w.getnchannels()
            data = w.readframes(w.getnframes())
    except (wave.Error, OSError):
        return [0.0] * frames
    if width != 2:
        return [0.0] * frames
    samples = array("h")
    samples.frombytes(data[: len(data) // 2 * 2])
    if channels > 1:
        samples = samples[::channels]
    step = max(1, rate // fps)
    levels = []
    for i in range(frames):
        chunk = samples[i * step:(i + 1) * step]
        levels.append(math.sqrt(sum(s * s for s in chunk) / len(chunk)) if chunk else 0.0)
    peak = max(levels) or 1.0
    return [min(1.0, v / (0.6 * peak)) for v in levels]


def render(rig: Rig, dur: float, fps: int, plan: dict[str, dict], speaking, levels: list[float],
           folder: Path, width: int, height: int, emotions=None) -> int:
    folder.mkdir(parents=True, exist_ok=True)
    frames = max(1, int(round(dur * fps)))
    def who(i: int) -> str | None:
        if callable(speaking):
            return speaking(i / fps)
        return speaking

    def feel(i: int) -> dict[str, str]:
        return emotions(i / fps) if callable(emotions) else (emotions or {})

    svgs = [rig.frame(i / fps, dur, plan, who(i), levels[i] if i < len(levels) else 0.0, feel(i)) for i in range(frames)]

    def one(i: int) -> None:
        out = folder / f"f{i:05}.png"
        r = subprocess.run(["rsvg-convert", "-w", str(width), "-h", str(height), "-b", "white", "-o", str(out)],
                           input=svgs[i].encode(), capture_output=True)
        if r.returncode != 0:
            raise RuntimeError("rsvg-convert failed: " + r.stderr.decode(errors="replace")[:300])

    with ThreadPoolExecutor(max_workers=max(2, (os.cpu_count() or 2) * 2)) as pool:
        list(pool.map(one, range(frames)))
    return frames
