#!/usr/bin/env python3
"""
Auto cartoon video maker, Kiro edition (runs on GitHub Actions).

  topic ──► Kiro CLI writes the story (scenes, narration, caption)
        ──► Kiro draws every scene as an SVG cartoon (same character design)
        ──► rsvg-convert turns the SVGs into 1080×1920 pictures
        ──► Piper (free, offline, open-source) reads the narration in Hindi/English
        ──► ffmpeg: zoom/pan animation, fades, voice, Hindi subtitles, music
        ──► out/video.mp4, thumbnail.jpg, caption.txt, subtitles.srt, story.json

Only KIRO_API_KEY is needed (Gemini can write the story instead if only GEMINI_API_KEY is set).
Characters are animated per frame (walk, run, jump, wave, dance, talk, blink, lip-sync): see animate.py.

  python3 make_video.py --topic "प्यासा कौआ" --language hindi
  python3 make_video.py --selftest      # checks SVG rendering, Piper, ffmpeg (no Kiro call)
"""

from __future__ import annotations

import argparse
import base64
import json
import os
import re
import shutil
import subprocess
import sys
import time
import urllib.error
import urllib.request
import xml.etree.ElementTree as ET
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from animate import ACTIONS, MOVES, Rig, loudness, render as render_frames  # noqa: E402

W, H, FPS = 1080, 1920, 24
XFADE = 0.4  # seconds of crossfade between scenes
TRANSITIONS = ["fade", "slideleft", "circleopen", "smoothup", "wiperight", "dissolve", "slideright", "radial"]
LANGUAGES = {
    "hindi": "Write narration, title and caption in simple Hindi (Devanagari script).",
    "hinglish": "Write narration and caption in Hinglish (Hindi in Roman script mixed with easy English).",
    "english": "Write narration, title and caption in simple English for children.",
}
DEFAULT_STYLE = "flat, bright, colourful children's cartoon; thick rounded outlines; big expressive eyes; soft gradient sky; simple friendly shapes"

# Piper voices (rhasspy/piper-voices on Hugging Face, MIT/CC licensed models).
PIPER_BASE = "https://huggingface.co/rhasspy/piper-voices/resolve/main/"
PIPER_VOICES = {
    ("hindi", "female"): "hi/hi_IN/priyamvada/medium/hi_IN-priyamvada-medium",
    ("hindi", "male"): "hi/hi_IN/pratham/medium/hi_IN-pratham-medium",
    ("english", "female"): "en/en_US/amy/medium/en_US-amy-medium",
    ("english", "male"): "en/en_US/ryan/medium/en_US-ryan-medium",
}

GEMINI = "https://generativelanguage.googleapis.com/v1beta/models/"
GEMINI_TEXT = os.environ.get("GEMINI_TEXT_MODEL") or "gemini-2.5-flash"
GEMINI_IMAGE = os.environ.get("GEMINI_IMAGE_MODEL") or "gemini-2.5-flash-image"
GEMINI_TTS = os.environ.get("GEMINI_TTS_MODEL") or "gemini-2.5-flash-preview-tts"


def log(msg: str) -> None:
    print(f"[cartoon] {msg}", flush=True)


class MakerError(RuntimeError):
    pass


# --------------------------------------------------------------------------- Kiro

def kiro_binary() -> str | None:
    for c in (shutil.which("kiro-cli"), str(Path.home() / ".local/bin/kiro-cli"), str(Path.home() / ".kiro/bin/kiro-cli")):
        if c and Path(c).is_file() and os.access(c, os.X_OK):
            return c
    return None


def kiro(prompt: str, timeout: int = 420) -> str:
    """One headless Kiro CLI answer (kiro.dev/docs/cli/headless). No tools are trusted."""
    binary = kiro_binary()
    if not binary:
        raise MakerError("Kiro CLI is not installed.")
    key = re.sub(r"\s+", "", os.environ.get("KIRO_API_KEY", "")).strip("\"'")  # pasted keys often carry spaces or quotes
    if not key:
        raise MakerError("KIRO_API_KEY is missing. Add it in GitHub → Settings → Secrets and variables → Actions.")
    if not key.startswith("ksk_"):
        raise MakerError("KIRO_API_KEY does not look like a Kiro API key (it should start with ksk_). Create one at app.kiro.dev → API Keys.")
    work = Path(os.environ.get("RUNNER_TEMP", "/tmp")) / "kiro-work"
    work.mkdir(parents=True, exist_ok=True)  # empty folder: nothing for the agent to read or change
    full = prompt + "\n\nReply with the requested content only. Do not use tools, read files or run commands."
    for attempt in range(3):
        r = subprocess.run([binary, "chat", "--v3", "--no-interactive", "--trust-tools="], input=full, text=True,
                           capture_output=True, cwd=work, timeout=timeout, env={**os.environ, "KIRO_API_KEY": key, "NO_COLOR": "1", "TERM": "dumb"})
        out = re.sub(r"\x1b\[[0-9;?]*[ -/]*[@-~]", "", r.stdout or "")
        if r.returncode == 0 and out.strip():
            return out
        err = (r.stderr or r.stdout or "").strip()[-400:]
        if re.search(r"(AccessDenied|token included in the request is invalid|401|403)", err):
            raise MakerError("Kiro rejected the API key (HTTP 403: invalid token). Create a new key at app.kiro.dev → API Keys, "
                             "then update the KIRO_API_KEY secret (Settings → Secrets and variables → Actions). "
                             "The key must be from a Pro, Pro+ or Power plan, and on a company plan the admin must allow API keys.")
        if attempt < 2 and re.search(r"(rate|throttl|timeout|temporar|try again|50\d)", err, re.I):
            time.sleep(20 * (attempt + 1))
            continue
        raise MakerError(f"Kiro CLI failed (exit {r.returncode}): {err or 'no output'}")
    raise MakerError("Kiro CLI did not answer")


# --------------------------------------------------------------------------- story

def story_prompt(topic: str, language: str, scenes: int) -> str:
    voice_rule = ('"voice_text": the same line written in Devanagari script so a Hindi voice can read it'
                  if language == "hinglish" else '"voice_text": exactly the same as narration')
    return (
        "You write short animated cartoon stories for kids (vertical YouTube Shorts / Instagram Reels).\n"
        f"Topic: {topic}\n{LANGUAGES[language]}\n"
        f"Make exactly {scenes} scenes. The characters TALK TO EACH OTHER: most scenes are a short conversation of 2-4 lines "
        "(question, answer, reaction), and a narrator line only where needed. Each line max 20 words. Clear beginning, a problem, "
        "a happy ending with a gentle moral. Characters are animals or fictional people (2-3 of them). No real people, brands, "
        "violence or scary content.\n"
        "Return ONLY valid JSON (no markdown) with keys:\n"
        '  "title": string,\n'
        '  "cast": [{"id": short lowercase latin id like "chiku", "name": string, "gender": "male" or "female", '
        '"design": English visual design as simple shapes and hex colours, e.g. "round white body #fff, long ears pink inside #f9a8d4, blue shorts #3b82f6"}],\n'
        '  "moral": string,\n'
        f'  "scenes": [{{"lines": [{{"speaker": "narrator" or a cast id, "text": string, {voice_rule}}}], '
        '"image_prompt": string (English: setting, poses, framing; characters facing each other when they talk), '
        '"actions": [{"character": cast id, "action": one of ' + ", ".join(ACTIONS) + ', "move": one of ' + ", ".join(MOVES) + '}] '
        "(one entry per character visible in the scene; move = walking into or out of the frame)}],\n"
        '  "caption": string (social media caption, max 300 characters),\n'
        '  "hashtags": [strings starting with #, max 12]\n'
    )


def parse_json(text: str) -> dict:
    text = re.sub(r"^```(?:json)?\s*|\s*```$", "", text.strip(), flags=re.M).strip()
    match = re.search(r"\{.*\}", text, re.S)
    for candidate in (text, match.group(0) if match else None):
        if not candidate:
            continue
        try:
            data = json.loads(candidate)
        except json.JSONDecodeError:
            continue
        if isinstance(data, dict):
            return data
    raise MakerError("The story answer was not valid JSON: " + text[:200])


def validate_story(story: dict, scenes: int) -> dict:
    cast = []
    for c in story.get("cast", []) or []:
        if isinstance(c, dict) and re.fullmatch(r"[a-z][a-z0-9_]{0,20}", str(c.get("id", "")).lower()):
            cast.append({"id": str(c["id"]).lower(), "name": str(c.get("name") or c["id"])[:40],
                         "gender": "male" if str(c.get("gender", "")).lower().startswith("m") else "female",
                         "design": str(c.get("design") or "").strip()[:500]})
    cast = cast[:3]
    ids = {c["id"] for c in cast}
    def lines_of(x: dict) -> list[dict]:
        raw = x.get("lines") if isinstance(x.get("lines"), list) else [{"speaker": x.get("speaker"), "text": x.get("narration"), "voice_text": x.get("voice_text")}]
        out = []
        for ln in raw[:5]:
            if isinstance(ln, dict) and str(ln.get("text") or "").strip():
                sp = str(ln.get("speaker") or "narrator").lower()
                text = str(ln["text"]).strip()[:300]
                out.append({"speaker": sp if sp in ids else "narrator", "text": text, "voice_text": str(ln.get("voice_text") or text).strip()[:400]})
        return out

    items = [x for x in story.get("scenes", []) if isinstance(x, dict) and lines_of(x) and str(x.get("image_prompt", "")).strip()]
    if len(items) < 2:
        raise MakerError("The story has fewer than 2 usable scenes.")
    tags = []
    for t in story.get("hashtags", []) or []:
        t = "#" + re.sub(r"\s+", "", str(t)).lstrip("#")
        if len(t) > 1 and t not in tags:
            tags.append(t)
    out_scenes = []
    for x in items[:scenes]:
        lines = lines_of(x)
        speaker = next((ln["speaker"] for ln in lines if ln["speaker"] != "narrator"), "narrator")
        actions = {}
        for a in x.get("actions", []) or []:
            if isinstance(a, dict) and str(a.get("character", "")).lower() in ids:
                actions[str(a["character"]).lower()] = {
                    "action": a.get("action") if a.get("action") in ACTIONS else "idle",
                    "move": a.get("move") if a.get("move") in MOVES else "none"}
        for ln in lines:  # everyone who speaks is on screen
            if ln["speaker"] in ids:
                actions.setdefault(ln["speaker"], {"action": "talk", "move": "none"})
        out_scenes.append({"speaker": speaker, "lines": lines,
                           "narration": " ".join(ln["text"] for ln in lines)[:600],
                           "voice_text": " ".join(ln["voice_text"] for ln in lines)[:800],
                           "image_prompt": str(x["image_prompt"]).strip()[:800], "actions": actions})
    characters = str(story.get("characters") or "; ".join(f"{c['id']} ({c['name']}): {c['design']}" for c in cast)).strip()[:1500]
    return {
        "title": str(story.get("title") or "Cartoon story").strip()[:120],
        "cast": cast, "characters": characters,
        "moral": str(story.get("moral") or "").strip()[:300],
        "scenes": out_scenes,
        "caption": str(story.get("caption") or story.get("title") or "").strip()[:500],
        "hashtags": tags[:12],
    }


def write_story(topic: str, language: str, scenes: int, engine: str) -> dict:
    prompt = story_prompt(topic, language, scenes)
    text = kiro(prompt) if engine == "kiro" else gemini_text(prompt)
    return validate_story(parse_json(text), scenes)


# --------------------------------------------------------------------------- SVG cartoons by Kiro

def svg_prompt(story: dict, scene: dict, index: int, style: str, reference_svg: str | None) -> str:
    ref = ("\nReuse the exact character rigs (same shapes, proportions, colours, classes and pivots) from this earlier scene; "
           "change only positions, expressions and the background:\n" + reference_svg[:14000]) if reference_svg else ""
    visible = ", ".join(f"char-{k}" for k in scene["actions"]) or ", ".join(f"char-{c['id']}" for c in story["cast"]) or "all main characters"
    return (
        "Draw one scene of a children's cartoon as a single animatable SVG.\n"
        f"Style: {style}.\n"
        f"Characters (keep exactly this design): {story['characters']}\n"
        f"Scene {index + 1}: {scene['image_prompt']}\n"
        f"Characters in this scene: {visible}.\n"
        "Rules:\n"
        "- Root: <svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 1080 1920\">, portrait 9:16.\n"
        "- Rich background filling the frame (sky gradient, ground, scenery, depth with lighter far objects). Put clouds in "
        "<g class=\"cloud\">, trees/flowers/grass tufts that can swing in <g class=\"sway\" data-pivot=\"x y\"> (pivot at their base).\n"
        "- Each character is ONE group <g id=\"char-ID\" data-pivot=\"x y\"> (pivot = point between its feet), large, standing "
        "on the ground around y 1300-1450, characters not overlapping. Inside it, separate child groups with these classes so they "
        "can be animated: head (data-pivot at the neck), eyes (both eyes together, data-pivot at eye centre), mouth (closed smile), "
        "mouth-open (open mouth, same place), arm-left and arm-right (data-pivot at the shoulder), leg-left and leg-right "
        "(data-pivot at the hip), tail if any. Draw body first, then legs, arms, head, eyes, mouth.\n"
        "- Shading: soft gradients, cheek blush, small highlights in eyes, a soft ellipse shadow under each character.\n"
        "- Keep the bottom 380 px simple (subtitles go there).\n"
        "- Only basic shapes, paths, groups, linearGradient/radialGradient. No <text>, <image>, scripts, CSS or external links. Under 30 KB.\n"
        "Reply with the SVG code only, starting with <svg and ending with </svg>." + ref
    )


ALLOWED = {"svg", "g", "path", "rect", "circle", "ellipse", "line", "polyline", "polygon", "defs", "lineargradient",
           "radialgradient", "stop", "clippath", "mask", "use", "title", "desc", "filter", "fegaussianblur", "feoffset",
           "feblend", "femerge", "femergenode", "feflood", "fecomposite", "fedropshadow", "symbol", "pattern"}


def clean_svg(text: str) -> str:
    """Extract the SVG, drop anything unsafe or unsupported, force the 1080×1920 frame."""
    m = re.search(r"<svg\b.*?</svg>", text, re.S | re.I)
    if not m:
        raise MakerError("Kiro's answer had no <svg> drawing.")
    raw = m.group(0)
    ET.register_namespace("", "http://www.w3.org/2000/svg")
    ET.register_namespace("xlink", "http://www.w3.org/1999/xlink")
    try:
        root = ET.fromstring(raw)
    except ET.ParseError as e:
        raise MakerError(f"The SVG is not valid XML: {e}")

    def local(tag: str) -> str:
        return tag.rsplit("}", 1)[-1].lower()

    def scrub(el: ET.Element) -> None:
        for child in list(el):
            if local(child.tag) not in ALLOWED:
                el.remove(child)
                continue
            for attr in list(child.attrib):
                value = child.attrib[attr]
                name = local(attr)
                if name.startswith("on") or (name == "href" and not value.startswith("#")) or "url(" in value and "url(#" not in value:
                    del child.attrib[attr]
            scrub(child)

    if local(root.tag) != "svg":
        raise MakerError("The drawing's root element is not <svg>.")
    for attr in [a for a in root.attrib if local(a).startswith("on")]:
        del root.attrib[attr]
    scrub(root)
    root.set("viewBox", root.get("viewBox") or "0 0 1080 1920")
    root.set("width", str(W))
    root.set("height", str(H))
    root.set("preserveAspectRatio", "xMidYMid slice")
    out = ET.tostring(root, encoding="unicode")
    if len(re.findall(r"<(path|rect|circle|ellipse|polygon)\b", out)) < 8:
        raise MakerError("The drawing is too simple (fewer than 8 shapes).")
    return out


def draw_scene(story: dict, scene: dict, index: int, style: str, reference_svg: str | None) -> str:
    prompt = svg_prompt(story, scene, index, style, reference_svg)
    last = None
    for attempt in range(2):
        try:
            return clean_svg(kiro(prompt if attempt == 0 else prompt + f"\n\nYour previous answer was rejected ({last}). Try again."))
        except MakerError as e:
            last = str(e)
            log(f"scene {index + 1} drawing rejected: {e}")
    raise MakerError(f"Kiro could not draw scene {index + 1}: {last}")


def render_svg(svg: str, png: Path) -> None:
    src = png.with_suffix(".svg")
    src.write_text(svg, encoding="utf-8")
    run(["rsvg-convert", "-w", str(W), "-h", str(H), "-b", "white", "-o", str(png), str(src)])


# --------------------------------------------------------------------------- Piper voice

def piper_model(language: str, gender: str, folder: Path) -> Path:
    key = ("english" if language == "english" else "hindi", gender)
    rel = PIPER_VOICES.get(key) or PIPER_VOICES[(key[0], "female")]
    model = folder / (rel.rsplit("/", 1)[-1] + ".onnx")
    folder.mkdir(parents=True, exist_ok=True)
    for suffix in (".onnx", ".onnx.json"):
        target = model.with_suffix(suffix) if suffix == ".onnx" else Path(str(model) + ".json")
        if not target.exists():
            log(f"downloading voice {target.name}")
            try:
                urllib.request.urlretrieve(PIPER_BASE + rel + suffix + "?download=true", target)
            except Exception as e:  # noqa: BLE001
                raise MakerError(f"Could not download the Piper voice {target.name}: {e}")
    return model


def speak_piper(text: str, model: Path, wav: Path) -> str:
    attempts = [
        (["piper", "--model", str(model), "--output_file", str(wav)], text),
        ([sys.executable, "-m", "piper", "-m", str(model), "-f", str(wav), "--", text], None),
    ]
    for cmd, stdin in attempts:
        if cmd[0] == "piper" and not shutil.which("piper"):
            continue
        r = subprocess.run(cmd, input=stdin, text=True, capture_output=True, timeout=300)
        if r.returncode == 0 and wav.exists() and wav.stat().st_size > 1000:
            return "piper"
    lang = "en" if model.name.startswith("en_") else "hi"
    if shutil.which("espeak-ng"):
        r = subprocess.run(["espeak-ng", "-v", lang, "-s", "150", "-w", str(wav), text], capture_output=True, text=True)
        if r.returncode == 0 and wav.exists():
            log("Piper failed; used espeak-ng (robotic voice)")
            return "espeak-ng"
    raise MakerError("Piper could not create the voice-over.")


# --------------------------------------------------------------------------- optional Gemini

def gemini_call(model: str, body: dict, timeout: int = 180) -> dict:
    key = os.environ.get("GEMINI_API_KEY")
    if not key:
        raise MakerError("GEMINI_API_KEY is missing (only needed for the Gemini options).")
    data = json.dumps(body).encode()
    for attempt in range(5):
        req = urllib.request.Request(GEMINI + model + ":generateContent", data=data, method="POST",
                                     headers={"x-goog-api-key": key, "Content-Type": "application/json"})
        try:
            with urllib.request.urlopen(req, timeout=timeout) as r:
                resp = json.loads(r.read())
            break
        except urllib.error.HTTPError as e:
            if e.code in (429, 500, 502, 503, 504) and attempt < 4:
                time.sleep(15 * (attempt + 1))
                continue
            raise MakerError(f"Gemini {model} HTTP {e.code}: {e.read().decode(errors='replace')[:300]}")
    cand = (resp.get("candidates") or [{}])[0]
    if cand.get("finishReason") in ("SAFETY", "PROHIBITED_CONTENT", "IMAGE_SAFETY"):
        raise MakerError("Gemini blocked this request for safety reasons.")
    return cand


def gemini_text(prompt: str) -> str:
    cand = gemini_call(GEMINI_TEXT, {"contents": [{"role": "user", "parts": [{"text": prompt}]}], "generationConfig": {"responseMimeType": "application/json"}})
    return "".join(p.get("text", "") for p in cand.get("content", {}).get("parts", []))


def gemini_inline(cand: dict) -> bytes:
    for p in cand.get("content", {}).get("parts", []):
        inline = p.get("inlineData") or p.get("inline_data")
        if inline and inline.get("data"):
            return base64.b64decode(inline["data"])
    raise MakerError("Gemini returned no image or audio.")


# --------------------------------------------------------------------------- ffmpeg

def run(cmd: list[str]) -> None:
    r = subprocess.run(cmd, capture_output=True, text=True)
    if r.returncode != 0:
        raise MakerError(f"{cmd[0]} failed: " + " ".join(cmd[1:6]) + " …\n" + (r.stderr or r.stdout)[-1500:])


def duration(path: Path) -> float:
    r = subprocess.run(["ffprobe", "-v", "error", "-show_entries", "format=duration", "-of", "default=nw=1:nk=1", str(path)], capture_output=True, text=True)
    try:
        return float(r.stdout.strip())
    except ValueError:
        raise MakerError(f"Could not read the length of {path.name}")


def clip_args(frames_dir: Path, audio: Path, seconds: float, index: int, out: Path) -> list[str]:
    """Animated frames + voice → one scene clip, with a slow camera push-in or pull-back."""
    z = "1+0.0007*on" if index % 2 == 0 else "1.07-0.0007*on"
    vf = (f"scale={W * 2}:{H * 2},zoompan=z='{z}':x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':d=1:s={W}x{H}:fps={FPS},"
          "format=yuv420p")
    return ["ffmpeg", "-y", "-framerate", str(FPS), "-i", str(frames_dir / "f%05d.png"), "-i", str(audio),
            "-filter_complex", f"[0:v]{vf}[v];[1:a]apad=pad_dur=2,aresample=48000[a]",
            "-map", "[v]", "-map", "[a]", "-t", f"{seconds:.2f}",
            "-c:v", "libx264", "-preset", "veryfast", "-crf", "19", "-r", str(FPS),
            "-c:a", "aac", "-b:a", "160k", "-ac", "2", str(out)]


def srt_time(t: float) -> str:
    ms = int(round(t * 1000))
    return f"{ms // 3600000:02}:{ms // 60000 % 60:02}:{ms // 1000 % 60:02},{ms % 1000:03}"


def ass_time(t: float) -> str:
    cs = int(round(t * 100))
    return f"{cs // 360000}:{cs // 6000 % 60:02}:{cs // 100 % 60:02}.{cs % 100:02}"


def subtitle_chunks(text: str, max_words: int = 7) -> list[str]:
    words = text.split()
    chunks = [words[i:i + max_words] for i in range(0, len(words), max_words)]
    if len(chunks) > 1 and len(chunks[-1]) < 3:  # no tiny leftover line flashing on screen
        last = chunks.pop()
        chunks[-1] += last
    return [" ".join(c) for c in chunks] or [text]


def timed_chunks(narrations: list[str], starts: list[float], durations: list[float]) -> list[tuple[float, float, str]]:
    """(start, end, text) for every subtitle line; the last 0.6 s of a scene is silence."""
    out = []
    for text, start, dur in zip(narrations, starts, durations):
        if not text:
            continue
        chunks = subtitle_chunks(text)
        speak = max(0.5, dur - 0.6)
        total = sum(len(c) for c in chunks) or 1
        t = start
        for c in chunks:
            d = speak * len(c) / total
            out.append((t, t + d, c))
            t += d
    return out


def build_srt(lines: list[tuple[float, float, str]]) -> str:
    return "\n".join(f"{i}\n{srt_time(a)} --> {srt_time(b)}\n{t}\n" for i, (a, b, t) in enumerate(lines, 1))


def karaoke(text: str, seconds: float) -> str:
    """ASS \\k tags: each word lights up yellow as it is spoken."""
    words = text.replace("{", "(").replace("}", ")").split()
    total = sum(len(w) for w in words) or 1
    return " ".join(f"{{\\k{max(1, int(round(seconds * 100 * len(w) / total)))}}}{w}" for w in words)


def build_ass(lines: list[tuple[float, float, str]], titles: list[tuple[float, float, str, str]]) -> str:
    events = [f"Dialogue: 0,{ass_time(a)},{ass_time(b)},Main,,0,0,0,,{karaoke(t, b - a)}" for a, b, t in lines]
    for a, b, style, text in titles:
        events.append(f"Dialogue: 1,{ass_time(a)},{ass_time(b)},{style},,0,0,0,,{{\\fad(300,300)}}" + text.replace("{", "(").replace("}", ")"))
    head = ("ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding\n")
    return (f"[Script Info]\nScriptType: v4.00+\nPlayResX: {W}\nPlayResY: {H}\nWrapStyle: 0\nScaledBorderAndShadow: yes\n\n"
            "[V4+ Styles]\nFormat: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, " + head +
            "Style: Main,Noto Sans Devanagari,72,&H0000E5FF,&H00FFFFFF,&H00000000,&H64000000,-1,0,0,0,100,100,0,0,1,6,3,2,80,80,330,1\n"
            "Style: Title,Noto Sans Devanagari,104,&H0000E5FF,&H00FFFFFF,&H00402000,&H64000000,-1,0,0,0,100,100,0,0,1,9,4,8,60,60,230,1\n"
            "Style: Cta,Noto Sans Devanagari,64,&H00FFFFFF,&H00FFFFFF,&H00B03000,&H64000000,-1,0,0,0,100,100,0,0,1,7,3,8,70,70,260,1\n\n"
            "[Events]\nFormat: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n" + "\n".join(events) + "\n")


def final_args(clips: list[Path], durations: list[float], ass: Path, music: Path | None, out: Path) -> list[str]:
    """Join clips with varied transitions (xfade + acrossfade), burn karaoke subtitles, mix music."""
    cmd = ["ffmpeg", "-y"]
    for c in clips:
        cmd += ["-i", str(c)]
    n = len(clips)
    f = [f"[{i}:v]settb=AVTB,fps={FPS},format=yuv420p[v{i}]" for i in range(n)]
    v, a, offset = "[v0]", "[0:a]", 0.0
    for i in range(1, n):
        offset += durations[i - 1] - XFADE
        f.append(f"{v}[v{i}]xfade=transition={TRANSITIONS[(i - 1) % len(TRANSITIONS)]}:duration={XFADE}:offset={offset:.2f}[x{i}]")
        f.append(f"{a}[{i}:a]acrossfade=d={XFADE}[a{i}]")
        v, a = f"[x{i}]", f"[a{i}]"
    sub = str(ass).replace("\\", "/").replace(":", r"\:").replace("'", r"\'")
    f.append(f"{v}ass='{sub}':shaping=complex[vout]")
    if music:
        cmd += ["-stream_loop", "-1", "-i", str(music)]
        f.append(f"{a}volume=1.0[vo];[{n}:a]volume=0.12[m];[vo][m]amix=inputs=2:duration=first:normalize=0[aout]")
    else:
        f.append(f"{a}anull[aout]")
    return cmd + ["-filter_complex", ";".join(f), "-map", "[vout]", "-map", "[aout]",
                  "-c:v", "libx264", "-preset", "medium", "-crf", "21", "-pix_fmt", "yuv420p", "-movflags", "+faststart",
                  "-c:a", "aac", "-b:a", "192k", str(out)]


def starts_for(durations: list[float]) -> list[float]:
    out, t = [], 0.0
    for d in durations:
        out.append(t)
        t += d - XFADE
    return out


# --------------------------------------------------------------------------- main

SAMPLE_SVG = """<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1080 1920">
<defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#38bdf8"/><stop offset="1" stop-color="#e0f2fe"/></linearGradient>
<radialGradient id="body" cx="0.4" cy="0.35" r="0.7"><stop offset="0" stop-color="#4b5563"/><stop offset="1" stop-color="#111827"/></radialGradient></defs>
<rect width="1080" height="1920" fill="url(#sky)"/><circle cx="880" cy="260" r="110" fill="#fde047"/>
<g class="cloud"><ellipse cx="260" cy="420" rx="150" ry="55" fill="#fff"/><ellipse cx="320" cy="390" rx="90" ry="50" fill="#fff"/></g>
<g class="cloud"><ellipse cx="700" cy="560" rx="120" ry="45" fill="#fff"/></g>
<path d="M0 1300 Q540 1180 1080 1300 L1080 1920 L0 1920 Z" fill="#4ade80"/>
<g class="sway" data-pivot="150 1330"><rect x="135" y="1080" width="30" height="250" fill="#92400e"/><circle cx="150" cy="1040" r="110" fill="#16a34a"/></g>
<ellipse cx="540" cy="1440" rx="200" ry="30" fill="#000" opacity="0.15"/>
<g id="char-crow" data-pivot="540 1440">
<g class="leg-left" data-pivot="500 1260"><path d="M500 1260 L480 1430" stroke="#f59e0b" stroke-width="16" fill="none"/></g>
<g class="leg-right" data-pivot="580 1260"><path d="M580 1260 L600 1430" stroke="#f59e0b" stroke-width="16" fill="none"/></g>
<ellipse cx="540" cy="1120" rx="210" ry="180" fill="url(#body)" stroke="#000" stroke-width="10"/>
<g class="arm-left" data-pivot="420 1060"><path d="M420 1060 Q260 1120 330 1240 Q400 1170 450 1150 Z" fill="#374151" stroke="#000" stroke-width="8"/></g>
<g class="arm-right" data-pivot="660 1060"><path d="M660 1060 Q820 1120 750 1240 Q680 1170 630 1150 Z" fill="#374151" stroke="#000" stroke-width="8"/></g>
<g class="head" data-pivot="560 1000"><circle cx="580" cy="900" r="110" fill="url(#body)" stroke="#000" stroke-width="10"/>
<g class="eyes" data-pivot="600 880"><circle cx="560" cy="880" r="34" fill="#fff"/><circle cx="640" cy="880" r="34" fill="#fff"/>
<circle cx="566" cy="886" r="16" fill="#000"/><circle cx="646" cy="886" r="16" fill="#000"/></g>
<path d="M670 930 L790 955 L670 980 Z" fill="#f59e0b" stroke="#000" stroke-width="6"/>
<g class="mouth"><path d="M675 958 L760 958" stroke="#000" stroke-width="5"/></g>
<g class="mouth-open"><path d="M670 950 L770 975 L670 1000 Z" fill="#b91c1c"/></g></g>
<rect x="500" y="1000" width="160" height="40" rx="18" fill="#ef4444"/></g>
</svg>"""


def pick_music(folder: Path) -> Path | None:
    files = sorted([p for p in folder.glob("*") if p.suffix.lower() in (".mp3", ".m4a", ".wav", ".ogg")]) if folder.is_dir() else []
    return files[int(time.time()) % len(files)] if files else None


CTA = {"hindi": "कहानी पसंद आई तो लाइक, शेयर और सब्सक्राइब करना न भूलें!",
       "hinglish": "कहानी पसंद आई तो लाइक, शेयर और सब्सक्राइब करना न भूलें!",
       "english": "Liked the story? Like, share and subscribe!"}
CTA_TEXT = {"hindi": CTA["hindi"], "hinglish": "Kahani pasand aayi? Like, share aur subscribe karo!", "english": CTA["english"]}
MORAL = {"hindi": "सीख: ", "hinglish": "Seekh: ", "english": "Moral: "}


def main(argv: list[str] | None = None) -> int:
    ap = argparse.ArgumentParser(description="Auto cartoon video maker (Kiro)")
    ap.add_argument("--topic", default=os.environ.get("TOPIC", ""))
    ap.add_argument("--language", default=os.environ.get("LANGUAGE") or "hindi", choices=sorted(LANGUAGES))
    ap.add_argument("--scenes", type=int, default=int(os.environ.get("SCENES") or 6))
    ap.add_argument("--style", default=os.environ.get("STYLE") or DEFAULT_STYLE)
    ap.add_argument("--voice", default=os.environ.get("VOICE") or "female", help="narrator voice: female or male")
    ap.add_argument("--out", default="out")
    ap.add_argument("--selftest", action="store_true", help="animate a sample rig with the real Piper voice, no Kiro call")
    a = ap.parse_args(argv)

    out = Path(a.out)
    work = out / "work"
    work.mkdir(parents=True, exist_ok=True)
    voices_dir = Path(os.environ.get("PIPER_VOICES", Path.home() / ".cache/piper-voices"))
    narrator = "male" if a.voice.lower().startswith("m") else "female"
    style = re.sub(r"\s+", " ", a.style).strip()[:300] or DEFAULT_STYLE
    music = pick_music(Path(__file__).with_name("music"))
    lang = a.language

    if a.selftest:
        story = validate_story({"title": "प्यासा कौआ", "moral": "मेहनत से हर मुश्किल आसान होती है।", "caption": "self-test",
                                "cast": [{"id": "crow", "name": "कालू", "gender": "male", "design": "black crow"},
                                         {"id": "mina", "name": "मीना", "gender": "female", "design": "small crow"}],
                                "scenes": [{"lines": [{"speaker": "narrator", "text": "एक प्यासा कौआ पानी ढूँढ रहा था।"}], "image_prompt": "t",
                                            "actions": [{"character": "crow", "action": "walk", "move": "enter_left"}, {"character": "mina", "action": "idle"}]},
                                           {"lines": [{"speaker": "mina", "text": "कालू, तुम उदास क्यों हो?"},
                                                      {"speaker": "crow", "text": "मुझे बहुत प्यास लगी है, मीना।"},
                                                      {"speaker": "mina", "text": "चलो, साथ में पानी ढूँढते हैं!"}], "image_prompt": "t",
                                            "actions": [{"character": "crow", "action": "talk"}, {"character": "mina", "action": "wave"}]}]}, 2)
        sample = clean_svg(SAMPLE_SVG)
        crow = re.search(r'<g id="char-crow".*?</g>\s*</svg>', SAMPLE_SVG, re.S).group(0).rsplit("</svg>", 1)[0]
        second = crow.replace('id="char-crow"', 'id="char-mina" transform="translate(-330 140) scale(0.75)"').replace("#ef4444", "#22c55e")
        sample = clean_svg(SAMPLE_SVG.replace("</svg>", second + "</svg>"))
        svgs = [sample] * 2
        written_by = "selftest"
    else:
        topic = re.sub(r"\s+", " ", a.topic).strip()[:300]
        if not topic:
            raise MakerError('Give a topic, e.g. --topic "Pyasa kauwa"')
        scenes = max(3, min(10, a.scenes))
        engine = "kiro" if kiro_binary() and os.environ.get("KIRO_API_KEY") else ("gemini" if os.environ.get("GEMINI_API_KEY") else "kiro")
        log(f"Kiro is writing a {scenes}-scene {lang} story about: {topic}")
        story = write_story(topic, lang, scenes, engine)
        written_by = engine
        log(f"story: {story['title']} · cast: {', '.join(c['name'] for c in story['cast'])}")
        svgs = []
        for i, scene in enumerate(story["scenes"]):
            log(f"Kiro is drawing scene {i + 1}/{len(story['scenes'])}")
            svgs.append(draw_scene(story, scene, i, style, svgs[0] if svgs else None))

    genders = {c["id"]: c["gender"] for c in story["cast"]}
    models = {g: piper_model(lang, g, voices_dir) for g in {"female", "male"}}
    tts_used: set[str] = set()

    def voice(text: str, gender: str, name: str) -> Path:
        wav = work / f"{name}.wav"
        tts_used.add(speak_piper(text, models[gender], wav))
        return wav

    def conversation(lines: list[dict], name: str) -> tuple[Path, list[tuple[float, float, str, str]]]:
        """One voice file per line, joined with short pauses; returns (wav, [(start, end, speaker, text)])."""
        parts, segs, t = [], [], 0.0
        for j, ln in enumerate(lines):
            wav = voice(ln["voice_text"], genders.get(ln["speaker"], narrator), f"{name}-{j}")
            norm = work / f"{name}-{j}n.wav"
            run(["ffmpeg", "-y", "-i", str(wav), "-ar", "22050", "-ac", "1", "-af", "apad=pad_dur=0.35", str(norm)])
            d = duration(norm)
            segs.append((t, t + d - 0.35, ln["speaker"], ln["text"]))
            parts.append(norm)
            t += d
        joined = work / f"{name}.wav"
        listing = work / f"{name}.txt"
        listing.write_text("".join(f"file '{p.name}'\n" for p in parts))
        run(["ffmpeg", "-y", "-f", "concat", "-safe", "0", "-i", str(listing), "-c", "copy", str(joined)])
        return joined, segs

    plan_all = {c["id"]: {"action": "idle", "move": "none"} for c in story["cast"]}
    first = list(plan_all)[:1]
    specs = []  # (name, svg, plan, segments, wav)
    wav, segs = conversation([{"speaker": "narrator", "text": "", "voice_text": story["title"]}], "v00-intro")
    specs.append(("intro", svgs[0], {**plan_all, **{k: {"action": "wave", "move": "none"} for k in first}}, [], wav))
    for i, scene in enumerate(story["scenes"]):
        wav, segs = conversation(scene["lines"], f"v{i + 1:02}")
        specs.append((f"s{i + 1:02}", svgs[i], scene["actions"] or plan_all, segs, wav))
    outro_line = (MORAL[lang] + story["moral"] + " " if story["moral"] else "") + CTA[lang]
    outro_text = ((MORAL[lang] + story["moral"] + " ") if story["moral"] else "") + CTA_TEXT[lang]
    wav, segs = conversation([{"speaker": "narrator", "text": outro_text, "voice_text": outro_line}], "v99-outro")
    specs.append(("outro", svgs[-1], {k: {"action": "celebrate", "move": "none"} for k in plan_all} or plan_all, segs, wav))

    clips, durs, all_segs = [], [], []
    for idx, (name, svg, plan, segs, wav) in enumerate(specs):
        d = round(duration(wav) + 0.6, 2)
        frames_dir = work / f"frames-{name}"
        log(f"animating {name} ({d:.1f}s, {len(segs)} lines)")
        rig = Rig(svg)

        def speaker_at(t: float, segs=segs) -> str | None:
            return next((sp for a0, b0, sp, _ in segs if a0 <= t <= b0 and sp != "narrator"), None)

        n = render_frames(rig, d, FPS, plan, speaker_at, loudness(wav, FPS, int(round(d * FPS)) + 1), frames_dir, W, H)
        if idx == 1:
            shutil.copy(frames_dir / "f00000.png", out / "thumbnail.png")
        clip = work / f"{name}.mp4"
        run(clip_args(frames_dir, wav, d, idx, clip))
        shutil.rmtree(frames_dir, ignore_errors=True)
        clips.append(clip)
        durs.append(d)
        all_segs.append(segs)
        log(f"  {n} frames")

    starts = starts_for(durs)
    names = {c["id"]: c["name"] for c in story["cast"]}
    lines = []
    for start, segs in zip(starts, all_segs):
        for a0, b0, sp, text in segs:
            if text:
                label = f"{names[sp]}: " if sp in names else ""
                lines += timed_chunks([label + text], [start + a0], [b0 - a0 + 0.6])
    titles = [(starts[0] + 0.1, starts[0] + durs[0] - 0.2, "Title", story["title"]),
              (starts[-1] + 0.3, starts[-1] + durs[-1], "Cta", "👍 LIKE  •  SHARE  •  SUBSCRIBE")]
    ass = work / "subtitles.ass"
    ass.write_text(build_ass(lines, titles), encoding="utf-8")
    (out / "subtitles.srt").write_text(build_srt(lines), encoding="utf-8")

    video = out / "video.mp4"
    log("joining scenes with transitions, subtitles and music")
    run(final_args(clips, durs, ass, music, video))
    total = sum(durs) - XFADE * (len(durs) - 1)
    run(["ffmpeg", "-y", "-i", str(out / "thumbnail.png"), "-q:v", "3", str(out / "thumbnail.jpg")])
    (out / "thumbnail.png").unlink(missing_ok=True)
    run(["ffmpeg", "-y", "-ss", f"{starts[1] + 1:.2f}", "-i", str(video), "-frames:v", "1", str(out / "preview.jpg")])
    if a.selftest:  # contact sheet: 12 moments of the video in one picture
        run(["ffmpeg", "-y", "-i", str(video), "-vf", f"fps=12/{total:.2f},scale=270:-1,tile=6x2", "-frames:v", "1", str(out / "contact.jpg")])
    scenes_dir = out / "scenes"
    scenes_dir.mkdir(exist_ok=True)
    for i, svg in enumerate(svgs):
        (scenes_dir / f"scene{i + 1:02}.svg").write_text(svg, encoding="utf-8")  # editable drawings

    caption = "\n\n".join(x for x in [story["title"], story["caption"], (MORAL[lang] + story["moral"]) if story["moral"] else "", " ".join(story["hashtags"]), "AI-generated cartoon"] if x)
    (out / "caption.txt").write_text(caption + "\n", encoding="utf-8")
    (out / "story.json").write_text(json.dumps({**story, "written_by": written_by, "voice": "+".join(sorted(tts_used)), "seconds": round(total, 1)},
                                               ensure_ascii=False, indent=2), encoding="utf-8")
    shutil.rmtree(work, ignore_errors=True)

    log(f"done: {video} ({total:.0f}s, {video.stat().st_size / 1e6:.1f} MB)")
    summary = os.environ.get("GITHUB_STEP_SUMMARY")
    if summary:
        with open(summary, "a", encoding="utf-8") as f:
            f.write(f"## 🎬 {story['title']}\n\n- {total:.0f} seconds, {len(story['scenes'])} scenes + intro + ending\n"
                    f"- Story and drawings: {written_by} · Voice: {'+'.join(sorted(tts_used))}\n"
                    f"- Download: **Artifacts → cartoon-video** (below)\n\n### Caption\n\n```\n{caption}\n```\n")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except MakerError as e:
        print(f"::error::{e}", flush=True)
        sys.exit(1)
