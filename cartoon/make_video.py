#!/usr/bin/env python3
"""
Auto cartoon video maker, Kiro edition (runs on GitHub Actions).

  topic ──► Kiro CLI writes the story (scenes, narration, caption)
        ──► Kiro draws every scene as an SVG cartoon (same character design)
        ──► rsvg-convert turns the SVGs into 1080×1920 pictures
        ──► Piper (free, offline, open-source) reads the narration in Hindi/English
        ──► ffmpeg: zoom/pan animation, fades, voice, Hindi subtitles, music
        ──► out/video.mp4, thumbnail.jpg, caption.txt, subtitles.srt, story.json

Only KIRO_API_KEY is needed. Gemini is optional (--art gemini / --voice-engine gemini
with GEMINI_API_KEY) for photo-like images or a different voice.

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

W, H, FPS = 1080, 1920, 30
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
        f"Make exactly {scenes} scenes. Each narration is 1-2 short sentences (max 30 words): a clear beginning, "
        "a problem, and a happy ending with a gentle moral.\n"
        "Characters are animals or fictional people. No real people, brands, violence or scary content.\n"
        "Return ONLY valid JSON (no markdown) with keys:\n"
        '  "title": string,\n'
        '  "characters": string (English: exact visual design of each main character as simple shapes and hex colours, '
        "e.g. 'crow: round black body #222, orange beak #f59e0b, white eyes with big pupils, red scarf #ef4444'),\n"
        '  "moral": string,\n'
        f'  "scenes": [{{"narration": string, {voice_rule}, "image_prompt": string (English: setting, action, poses, '
        'camera framing for this scene)}],\n'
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
    items = [s for s in story.get("scenes", []) if isinstance(s, dict) and str(s.get("narration", "")).strip() and str(s.get("image_prompt", "")).strip()]
    if len(items) < 2:
        raise MakerError("The story has fewer than 2 usable scenes.")
    tags = []
    for t in story.get("hashtags", []) or []:
        t = "#" + re.sub(r"\s+", "", str(t)).lstrip("#")
        if len(t) > 1 and t not in tags:
            tags.append(t)
    return {
        "title": str(story.get("title") or "Cartoon story").strip()[:120],
        "characters": str(story.get("characters") or "").strip()[:1200],
        "moral": str(story.get("moral") or "").strip()[:300],
        "scenes": [{"narration": str(s["narration"]).strip()[:400],
                    "voice_text": str(s.get("voice_text") or s["narration"]).strip()[:500],
                    "image_prompt": str(s["image_prompt"]).strip()[:800]} for s in items[:scenes]],
        "caption": str(story.get("caption") or story.get("title") or "").strip()[:500],
        "hashtags": tags[:12],
    }


def write_story(topic: str, language: str, scenes: int, engine: str) -> dict:
    prompt = story_prompt(topic, language, scenes)
    text = kiro(prompt) if engine == "kiro" else gemini_text(prompt)
    return validate_story(parse_json(text), scenes)


# --------------------------------------------------------------------------- SVG cartoons by Kiro

def svg_prompt(story: dict, scene: dict, index: int, style: str, reference_svg: str | None) -> str:
    ref = ("\nReuse the exact character drawings (same shapes, proportions and colours) from this earlier scene; "
           "change only poses, positions, expressions and the background:\n" + reference_svg[:12000]) if reference_svg else ""
    return (
        "Draw one scene of a children's cartoon as a single SVG image.\n"
        f"Style: {style}.\n"
        f"Characters (keep exactly this design): {story['characters']}\n"
        f"Scene {index + 1}: {scene['image_prompt']}\n"
        "Rules: root element <svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 1080 1920\">; portrait 9:16; "
        "fill the whole frame with a detailed background (sky, ground, scenery); characters large in the middle of the frame "
        "(roughly y 600-1500), the bottom 350 px kept simple because subtitles go there; "
        "use only basic shapes, paths, groups and linearGradient/radialGradient; give each character a <g id=\"...\">; "
        "no <text>, no <image>, no external links, no scripts, no CSS animations; under 25 KB.\n"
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


def scene_args(image: Path, audio: Path, seconds: float, index: int, out: Path) -> list[str]:
    frames = max(1, int(round(seconds * FPS)))
    moves = [  # gentle zoom in, zoom out and slow pans so the drawing feels alive
        ("min(1+0.0009*on,1.18)", "iw/2-(iw/zoom/2)", "ih/2-(ih/zoom/2)"),
        ("max(1.18-0.0009*on,1)", "iw/2-(iw/zoom/2)", "ih/2-(ih/zoom/2)"),
        ("1.12", f"(iw-iw/zoom)*on/{frames}", "ih/2-(ih/zoom/2)"),
        ("1.12", f"(iw-iw/zoom)*(1-on/{frames})", "ih/2-(ih/zoom/2)"),
    ]
    z, x, y = moves[index % len(moves)]
    fade = min(0.35, seconds / 4)
    vf = (f"scale={W}:{H}:force_original_aspect_ratio=increase,crop={W}:{H},scale={W*2}:{H*2},"
          f"zoompan=z='{z}':x='{x}':y='{y}':d={frames}:s={W}x{H}:fps={FPS},"
          f"fade=t=in:st=0:d={fade:.2f},fade=t=out:st={max(0, seconds - fade):.2f}:d={fade:.2f},format=yuv420p")
    return ["ffmpeg", "-y", "-loop", "1", "-i", str(image), "-i", str(audio),
            "-filter_complex", f"[0:v]{vf}[v];[1:a]apad=pad_dur=1,aresample=48000[a]",
            "-map", "[v]", "-map", "[a]", "-t", f"{seconds:.2f}",
            "-c:v", "libx264", "-preset", "veryfast", "-crf", "20", "-r", str(FPS),
            "-c:a", "aac", "-b:a", "160k", "-ac", "2", str(out)]


def srt_time(t: float) -> str:
    ms = int(round(t * 1000))
    return f"{ms // 3600000:02}:{ms // 60000 % 60:02}:{ms // 1000 % 60:02},{ms % 1000:03}"


def subtitle_chunks(text: str, max_words: int = 7) -> list[str]:
    words = text.split()
    chunks = [words[i:i + max_words] for i in range(0, len(words), max_words)]
    if len(chunks) > 1 and len(chunks[-1]) < 3:  # no tiny leftover line flashing on screen
        last = chunks.pop()
        chunks[-1] += last
    return [" ".join(c) for c in chunks] or [text]


def build_srt(narrations: list[str], durations: list[float]) -> str:
    lines, start, n = [], 0.0, 1
    for text, dur in zip(narrations, durations):
        chunks = subtitle_chunks(text)
        speak = max(0.5, dur - 0.5)
        total = sum(len(c) for c in chunks) or 1
        t = start
        for c in chunks:
            d = speak * len(c) / total
            lines.append(f"{n}\n{srt_time(t)} --> {srt_time(t + d)}\n{c}\n")
            t += d
            n += 1
        start += dur
    return "\n".join(lines)


def ass_time(t: float) -> str:
    cs = int(round(t * 100))
    return f"{cs // 360000}:{cs // 6000 % 60:02}:{cs // 100 % 60:02}.{cs % 100:02}"


def build_ass(srt: str) -> str:
    """Styled subtitles; rendered with complex shaping so Hindi conjuncts join correctly."""
    def sec(v: str) -> float:
        return int(v[0:2]) * 3600 + int(v[3:5]) * 60 + int(v[6:8]) + int(v[9:12]) / 1000

    events = []
    for block in re.split(r"\n\s*\n", srt.strip()):
        lines = block.strip().split("\n")
        if len(lines) < 3 or "-->" not in lines[1]:
            continue
        a, b = [x.strip() for x in lines[1].split("-->")]
        text = " ".join(lines[2:]).replace("{", "(").replace("}", ")")
        events.append(f"Dialogue: 0,{ass_time(sec(a))},{ass_time(sec(b))},Main,,0,0,0,,{text}")
    return (f"[Script Info]\nScriptType: v4.00+\nPlayResX: {W}\nPlayResY: {H}\nWrapStyle: 0\nScaledBorderAndShadow: yes\n\n"
            "[V4+ Styles]\nFormat: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, "
            "ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding\n"
            "Style: Main,Noto Sans Devanagari,72,&H00FFFFFF,&H00FFFFFF,&H00000000,&H64000000,-1,0,0,0,100,100,0,0,1,6,3,2,80,80,330,1\n\n"
            "[Events]\nFormat: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n" + "\n".join(events) + "\n")


def final_args(joined: Path, ass: Path, music: Path | None, out: Path) -> list[str]:
    sub = str(ass).replace("\\", "/").replace(":", r"\:").replace("'", r"\'")
    cmd = ["ffmpeg", "-y", "-i", str(joined)]
    if music:
        cmd += ["-stream_loop", "-1", "-i", str(music)]
        audio = "[0:a]volume=1.0[v0];[1:a]volume=0.12[m];[v0][m]amix=inputs=2:duration=first:normalize=0[a]"
    else:
        audio = "[0:a]anull[a]"
    return cmd + ["-filter_complex", f"[0:v]ass='{sub}':shaping=complex[v];{audio}",
                  "-map", "[v]", "-map", "[a]", "-c:v", "libx264", "-preset", "medium", "-crf", "21",
                  "-pix_fmt", "yuv420p", "-movflags", "+faststart", "-c:a", "aac", "-b:a", "192k", "-shortest", str(out)]


def assemble(images: list[Path], voices: list[Path], narrations: list[str], work: Path, out: Path, music: Path | None) -> float:
    clips, durs = [], []
    for i, (img, wav) in enumerate(zip(images, voices)):
        d = round(duration(wav) + 0.5, 2)
        clip = work / f"scene{i + 1:02}.mp4"
        log(f"animating scene {i + 1}/{len(images)} ({d:.1f}s)")
        run(scene_args(img, wav, d, i, clip))
        clips.append(clip)
        durs.append(d)
    listing = work / "list.txt"
    listing.write_text("".join(f"file '{c.name}'\n" for c in clips))
    joined = work / "joined.mp4"
    run(["ffmpeg", "-y", "-f", "concat", "-safe", "0", "-i", str(listing), "-c", "copy", str(joined)])
    srt_text = build_srt(narrations, durs)
    (work / "subtitles.srt").write_text(srt_text, encoding="utf-8")
    ass = work / "subtitles.ass"
    ass.write_text(build_ass(srt_text), encoding="utf-8")
    run(final_args(joined, ass, music, out))
    return sum(durs)


# --------------------------------------------------------------------------- main

SAMPLE_SVG = """<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1080 1920">
<defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7dd3fc"/><stop offset="1" stop-color="#e0f2fe"/></linearGradient></defs>
<rect width="1080" height="1920" fill="url(#sky)"/><circle cx="880" cy="260" r="110" fill="#fde047"/>
<ellipse cx="260" cy="420" rx="150" ry="55" fill="#fff"/><ellipse cx="700" cy="520" rx="120" ry="45" fill="#fff"/>
<path d="M0 1400 Q540 1250 1080 1400 L1080 1920 L0 1920 Z" fill="#4ade80"/>
<g id="crow"><ellipse cx="540" cy="1050" rx="210" ry="180" fill="#222" stroke="#000" stroke-width="10"/>
<circle cx="600" cy="930" r="105" fill="#222" stroke="#000" stroke-width="10"/><circle cx="630" cy="910" r="38" fill="#fff"/>
<circle cx="640" cy="915" r="18" fill="#000"/><path d="M690 940 L800 965 L690 990 Z" fill="#f59e0b" stroke="#000" stroke-width="6"/>
<path d="M480 1010 Q300 960 340 1130 Q420 1080 500 1090 Z" fill="#333" stroke="#000" stroke-width="8"/>
<rect x="520" y="1010" width="150" height="40" rx="18" fill="#ef4444"/><path d="M500 1220 L480 1300 M580 1220 L600 1300" stroke="#f59e0b" stroke-width="14"/></g>
<g id="pot"><path d="M780 1320 Q860 1200 940 1320 Q980 1480 860 1520 Q740 1480 780 1320 Z" fill="#b45309" stroke="#000" stroke-width="10"/></g>
</svg>"""


def pick_music(folder: Path) -> Path | None:
    files = sorted([p for p in folder.glob("*") if p.suffix.lower() in (".mp3", ".m4a", ".wav", ".ogg")]) if folder.is_dir() else []
    return files[int(time.time()) % len(files)] if files else None


def main(argv: list[str] | None = None) -> int:
    ap = argparse.ArgumentParser(description="Auto cartoon video maker (Kiro)")
    ap.add_argument("--topic", default=os.environ.get("TOPIC", ""))
    ap.add_argument("--language", default=os.environ.get("LANGUAGE") or "hindi", choices=sorted(LANGUAGES))
    ap.add_argument("--scenes", type=int, default=int(os.environ.get("SCENES") or 6))
    ap.add_argument("--style", default=os.environ.get("STYLE") or DEFAULT_STYLE)
    ap.add_argument("--voice", default=os.environ.get("VOICE") or "female", help="female or male")
    ap.add_argument("--art", default=os.environ.get("ART") or "kiro", choices=["kiro", "gemini"])
    ap.add_argument("--out", default="out")
    ap.add_argument("--selftest", action="store_true", help="render a sample SVG and Piper voice without calling Kiro")
    a = ap.parse_args(argv)

    out = Path(a.out)
    work = out / "work"
    work.mkdir(parents=True, exist_ok=True)
    voices_dir = Path(os.environ.get("PIPER_VOICES", Path.home() / ".cache/piper-voices"))
    gender = "male" if a.voice.lower().startswith("m") else "female"
    style = re.sub(r"\s+", " ", a.style).strip()[:300] or DEFAULT_STYLE
    music = pick_music(Path(__file__).with_name("music"))

    if a.selftest:
        story = validate_story({"title": "Self-test", "characters": "crow", "caption": "self-test", "scenes": [
            {"narration": "एक प्यासा कौआ पानी ढूँढ रहा था।", "image_prompt": "test"},
            {"narration": "उसे एक घड़ा मिला।", "image_prompt": "test"}]}, 2)
        svgs = [clean_svg(SAMPLE_SVG)] * 2
        written_by = "selftest"
    else:
        topic = re.sub(r"\s+", " ", a.topic).strip()[:300]
        if not topic:
            raise MakerError('Give a topic, e.g. --topic "Pyasa kauwa"')
        scenes = max(3, min(10, a.scenes))
        engine = "kiro" if kiro_binary() and os.environ.get("KIRO_API_KEY") else ("gemini" if os.environ.get("GEMINI_API_KEY") else "kiro")
        log(f"Kiro is writing a {scenes}-scene {a.language} story about: {topic}")
        story = write_story(topic, a.language, scenes, engine)
        written_by = engine
        log(f"story: {story['title']}")
        svgs = []

    images, voices, tts_used = [], [], set()
    model = piper_model(a.language, gender, voices_dir)
    for i, scene in enumerate(story["scenes"]):
        png = work / f"img{i + 1:02}.png"
        if a.selftest:
            render_svg(svgs[i], png)
        elif a.art == "gemini":
            log(f"Gemini is drawing scene {i + 1}/{len(story['scenes'])}")
            cand = gemini_call(GEMINI_IMAGE, {"contents": [{"role": "user", "parts": [{"text": f"{style}. Characters: {story['characters']}. Scene: {scene['image_prompt']}. No text."}]}],
                                              "generationConfig": {"responseModalities": ["IMAGE"], "imageConfig": {"aspectRatio": "9:16"}}})
            png.write_bytes(gemini_inline(cand))
        else:
            log(f"Kiro is drawing scene {i + 1}/{len(story['scenes'])}")
            svg = draw_scene(story, scene, i, style, svgs[0] if svgs else None)
            svgs.append(svg)
            render_svg(svg, png)
        images.append(png)

        log(f"voice {i + 1}/{len(story['scenes'])}")
        wav = work / f"voice{i + 1:02}.wav"
        tts_used.add(speak_piper(scene["voice_text"], model, wav))
        voices.append(wav)

    video = out / "video.mp4"
    total = assemble(images, voices, [s["narration"] for s in story["scenes"]], work, video, music)
    run(["ffmpeg", "-y", "-i", str(images[0]), "-frames:v", "1", str(out / "thumbnail.jpg")])
    run(["ffmpeg", "-y", "-ss", "1", "-i", str(video), "-frames:v", "1", str(out / "preview.jpg")])
    scenes_dir = out / "scenes"
    scenes_dir.mkdir(exist_ok=True)
    for p in work.glob("img*.svg"):
        shutil.copy(p, scenes_dir / p.name)  # editable drawings

    caption = "\n\n".join(x for x in [story["title"], story["caption"], ("Moral: " + story["moral"]) if story["moral"] else "", " ".join(story["hashtags"]), "AI-generated cartoon"] if x)
    (out / "caption.txt").write_text(caption + "\n", encoding="utf-8")
    (out / "story.json").write_text(json.dumps({**story, "written_by": written_by, "art": "selftest" if a.selftest else a.art,
                                                "voice": "+".join(sorted(tts_used)), "seconds": round(total, 1)}, ensure_ascii=False, indent=2), encoding="utf-8")
    shutil.copy(work / "subtitles.srt", out / "subtitles.srt")
    shutil.rmtree(work, ignore_errors=True)

    log(f"done: {video} ({total:.0f}s, {video.stat().st_size / 1e6:.1f} MB)")
    summary = os.environ.get("GITHUB_STEP_SUMMARY")
    if summary:
        with open(summary, "a", encoding="utf-8") as f:
            f.write(f"## 🎬 {story['title']}\n\n- {total:.0f} seconds, {len(story['scenes'])} scenes\n- Story: {written_by} · Art: {'selftest' if a.selftest else a.art} · Voice: {'+'.join(sorted(tts_used))}\n"
                    f"- Download: **Artifacts → cartoon-video** (below)\n\n### Caption\n\n```\n{caption}\n```\n")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except MakerError as e:
        print(f"::error::{e}", flush=True)
        sys.exit(1)
