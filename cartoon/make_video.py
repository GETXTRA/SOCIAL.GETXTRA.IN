#!/usr/bin/env python3
"""
Auto cartoon video maker (runs on GitHub Actions).

  topic ──► Kiro CLI (or Gemini) writes the story as JSON
        ──► Gemini makes one cartoon image per scene (same character)
        ──► Gemini TTS reads each scene
        ──► ffmpeg: zoom/pan animation, transitions, voice, subtitles, music
        ──► out/video.mp4, thumbnail.jpg, caption.txt, story.json

Only the Python standard library and ffmpeg are needed.

Environment:
  GEMINI_API_KEY   required (images and voice; story too if Kiro is not set up)
  KIRO_API_KEY     optional: Kiro CLI writes the story (ksk_… key)
  GEMINI_TEXT_MODEL / GEMINI_IMAGE_MODEL / GEMINI_TTS_MODEL   optional overrides

  python3 make_video.py --topic "चालाक लोमड़ी और कौआ" --language hindi
  python3 make_video.py --selftest     # checks the ffmpeg pipeline without any API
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
from pathlib import Path

GEMINI = "https://generativelanguage.googleapis.com/v1beta/models/"
TEXT_MODEL = os.environ.get("GEMINI_TEXT_MODEL") or "gemini-2.5-flash"
IMAGE_MODEL = os.environ.get("GEMINI_IMAGE_MODEL") or "gemini-2.5-flash-image"
TTS_MODEL = os.environ.get("GEMINI_TTS_MODEL") or "gemini-2.5-flash-preview-tts"

W, H, FPS = 1080, 1920, 30
LANGUAGES = {
    "hindi": "Write everything (narration, title, caption) in simple Hindi using Devanagari script.",
    "hinglish": "Write narration and caption in Hinglish (Hindi words in Roman script, mixed with easy English).",
    "english": "Write everything in simple English for children.",
}
DEFAULT_STYLE = "bright colourful 2D cartoon, children's storybook illustration, soft shading, cute expressive characters, clean background"


def log(msg: str) -> None:
    print(f"[cartoon] {msg}", flush=True)


class MakerError(RuntimeError):
    pass


# --------------------------------------------------------------------------- story

def story_prompt(topic: str, language: str, scenes: int) -> str:
    return (
        "You write short animated cartoon stories for kids (vertical YouTube Shorts / Instagram Reels).\n"
        f"Topic: {topic}\n"
        f"{LANGUAGES[language]}\n"
        f"Make exactly {scenes} scenes. Each scene's narration is 1-2 short sentences (max 30 words), warm and easy to follow, "
        "with a clear beginning, a problem, and a happy ending with a gentle moral.\n"
        "Characters are animals or fictional people. No real people, brands, violence or scary content.\n"
        "Return ONLY valid JSON, no markdown, with keys:\n"
        '  "title": string,\n'
        '  "characters": string (English: a precise visual description of every main character - species, colours, clothes - '
        "reused in every image so they look the same),\n"
        '  "moral": string,\n'
        '  "scenes": [{"narration": string, "image_prompt": string (English: what happens in this scene, setting, '
        'action, camera framing; do not repeat the character description)}],\n'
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
        "characters": str(story.get("characters") or "").strip()[:800],
        "moral": str(story.get("moral") or "").strip()[:300],
        "scenes": [{"narration": str(s["narration"]).strip()[:400], "image_prompt": str(s["image_prompt"]).strip()[:800]} for s in items[:scenes]],
        "caption": str(story.get("caption") or story.get("title") or "").strip()[:500],
        "hashtags": tags[:12],
    }


def kiro_binary() -> str | None:
    for c in (shutil.which("kiro-cli"), str(Path.home() / ".local/bin/kiro-cli"), str(Path.home() / ".kiro/bin/kiro-cli")):
        if c and Path(c).is_file() and os.access(c, os.X_OK):
            return c
    return None


def write_with_kiro(prompt: str) -> str:
    """Kiro CLI headless mode (kiro.dev/docs/cli/headless)."""
    binary = kiro_binary()
    if not binary or not os.environ.get("KIRO_API_KEY"):
        raise MakerError("Kiro CLI or KIRO_API_KEY not available")
    work = Path(os.environ.get("RUNNER_TEMP", "/tmp")) / "kiro-work"
    work.mkdir(parents=True, exist_ok=True)  # empty folder: nothing for the agent to read or change
    full = prompt + "\nAnswer with the JSON only. Do not use tools, read files or run commands."
    result = subprocess.run([binary, "chat", "--v3", "--no-interactive", "--trust-tools="], input=full, text=True,
                            capture_output=True, cwd=work, timeout=300, env={**os.environ, "NO_COLOR": "1", "TERM": "dumb"})
    if result.returncode != 0:
        raise MakerError(f"Kiro CLI exit {result.returncode}: {(result.stderr or result.stdout).strip()[:300]}")
    return re.sub(r"\x1b\[[0-9;?]*[ -/]*[@-~]", "", result.stdout)


def gemini_call(model: str, body: dict, timeout: int = 180) -> dict:
    key = os.environ.get("GEMINI_API_KEY")
    if not key:
        raise MakerError("GEMINI_API_KEY is missing. Add it in GitHub → Settings → Secrets and variables → Actions.")
    data = json.dumps(body).encode()
    for attempt in range(5):
        req = urllib.request.Request(GEMINI + model + ":generateContent", data=data, method="POST",
                                     headers={"x-goog-api-key": key, "Content-Type": "application/json"})
        try:
            with urllib.request.urlopen(req, timeout=timeout) as r:
                return json.loads(r.read())
        except urllib.error.HTTPError as e:
            detail = e.read().decode(errors="replace")[:400]
            if e.code in (429, 500, 502, 503, 504) and attempt < 4:
                wait = 15 * (attempt + 1)
                log(f"Gemini {model} busy (HTTP {e.code}), retrying in {wait}s")
                time.sleep(wait)
                continue
            raise MakerError(f"Gemini {model} HTTP {e.code}: {detail}")
        except urllib.error.URLError as e:
            if attempt < 4:
                time.sleep(10)
                continue
            raise MakerError(f"Could not reach Gemini: {e}")
    raise MakerError("Gemini did not answer")


def parts(resp: dict) -> list:
    cand = (resp.get("candidates") or [{}])[0]
    if cand.get("finishReason") in ("SAFETY", "PROHIBITED_CONTENT", "IMAGE_SAFETY") or resp.get("promptFeedback", {}).get("blockReason"):
        raise MakerError("Gemini blocked this request for safety reasons. Try a gentler topic.")
    return cand.get("content", {}).get("parts", []) or []


def write_with_gemini(prompt: str) -> str:
    resp = gemini_call(TEXT_MODEL, {"contents": [{"role": "user", "parts": [{"text": prompt}]}],
                                    "generationConfig": {"responseMimeType": "application/json"}})
    return "".join(p.get("text", "") for p in parts(resp))


def write_story(topic: str, language: str, scenes: int) -> tuple[dict, str]:
    prompt = story_prompt(topic, language, scenes)
    try:
        story = validate_story(parse_json(write_with_kiro(prompt)), scenes)
        return story, "kiro"
    except MakerError as e:
        log(f"Kiro not used ({e}); writing the story with Gemini")
    return validate_story(parse_json(write_with_gemini(prompt)), scenes), "gemini"


# --------------------------------------------------------------------------- images and voice

def image_prompt(story: dict, scene: dict, style: str, first: bool) -> str:
    keep = "" if first else " Keep the characters exactly as in the reference image (same faces, colours and clothes)."
    return (f"{style}. Vertical 9:16 frame. Characters: {story['characters']}. Scene: {scene['image_prompt']}.{keep} "
            "No text, letters or watermarks in the image.")


def make_image(prompt: str, reference: bytes | None) -> bytes:
    content = ([{"inlineData": {"mimeType": "image/png", "data": base64.b64encode(reference).decode()}}] if reference else []) + [{"text": prompt}]
    resp = gemini_call(IMAGE_MODEL, {"contents": [{"role": "user", "parts": content}],
                                     "generationConfig": {"responseModalities": ["IMAGE"], "imageConfig": {"aspectRatio": "9:16"}}})
    for p in parts(resp):
        inline = p.get("inlineData") or p.get("inline_data")
        if inline and inline.get("data"):
            return base64.b64decode(inline["data"])
    raise MakerError(f"Gemini returned no image ({IMAGE_MODEL}). Image generation may need billing enabled on the Google AI Studio key.")


def voice_instruction(language: str) -> str:
    return {"hindi": "Read this children's story line in Hindi, warm and expressive storyteller voice, natural pace:",
            "hinglish": "Read this children's story line in Hinglish with a warm Indian storyteller voice:",
            "english": "Read this children's story line in a warm, expressive storyteller voice:"}[language]


def make_voice(text: str, language: str, voice: str) -> bytes:
    resp = gemini_call(TTS_MODEL, {
        "contents": [{"role": "user", "parts": [{"text": f"{voice_instruction(language)}\n{text}"}]}],
        "generationConfig": {"responseModalities": ["AUDIO"], "speechConfig": {"voiceConfig": {"prebuiltVoiceConfig": {"voiceName": voice}}}},
    })
    for p in parts(resp):
        inline = p.get("inlineData") or p.get("inline_data")
        if inline and inline.get("data"):
            return base64.b64decode(inline["data"])  # 16-bit PCM, 24 kHz, mono
    raise MakerError(f"Gemini returned no audio ({TTS_MODEL}).")


# --------------------------------------------------------------------------- ffmpeg

def run(cmd: list[str]) -> None:
    r = subprocess.run(cmd, capture_output=True, text=True)
    if r.returncode != 0:
        raise MakerError("ffmpeg failed: " + " ".join(cmd[:6]) + " …\n" + r.stderr[-1500:])


def duration(path: Path) -> float:
    r = subprocess.run(["ffprobe", "-v", "error", "-show_entries", "format=duration", "-of", "default=nw=1:nk=1", str(path)], capture_output=True, text=True)
    try:
        return float(r.stdout.strip())
    except ValueError:
        raise MakerError(f"Could not read the length of {path.name}")


def scene_args(image: Path, audio: Path, seconds: float, index: int, out: Path) -> list[str]:
    frames = max(1, int(round(seconds * FPS)))
    # Alternate gentle zoom-in, zoom-out and slow pans so the cartoon feels alive.
    moves = [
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
        speak = max(0.5, dur - 0.5)  # last half second is the pause before the next scene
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
    """ASS version of the subtitles (styled, rendered with complex shaping for Hindi)."""
    events = []
    for block in re.split(r"\n\s*\n", srt.strip()):
        lines = block.strip().split("\n")
        if len(lines) < 3 or "-->" not in lines[1]:
            continue
        a, b = [x.strip() for x in lines[1].split("-->")]
        sec = lambda v: int(v[0:2]) * 3600 + int(v[3:5]) * 60 + int(v[6:8]) + int(v[9:12]) / 1000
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
    # shaping=complex: HarfBuzz joins Devanagari conjuncts (क्ष, श्य) correctly.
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

def pick_music(folder: Path) -> Path | None:
    files = sorted([p for p in folder.glob("*") if p.suffix.lower() in (".mp3", ".m4a", ".wav", ".ogg")]) if folder.is_dir() else []
    return files[int(time.time()) % len(files)] if files else None


def selftest_assets(work: Path, count: int = 3) -> tuple[dict, list[Path], list[Path]]:
    """Pipeline check only: plain coloured frames and tones, clearly labelled TEST."""
    story = {"title": "Pipeline self-test", "characters": "", "moral": "", "caption": "self-test", "hashtags": [],
             "scenes": [{"narration": f"यह परीक्षण दृश्य {i + 1} है। Test scene {i + 1}.", "image_prompt": "test"} for i in range(count)]}
    images, voices = [], []
    for i, colour in enumerate(["0x3b82f6", "0x22c55e", "0xf97316"][:count]):
        img, wav = work / f"img{i + 1:02}.png", work / f"voice{i + 1:02}.wav"
        run(["ffmpeg", "-y", "-f", "lavfi", "-i", f"color=c={colour}:s=1024x1792", "-frames:v", "1", str(img)])
        run(["ffmpeg", "-y", "-f", "lavfi", "-i", f"sine=frequency={330 + 110 * i}:duration=2", "-ar", "24000", "-ac", "1", str(wav)])
        images.append(img)
        voices.append(wav)
    return story, images, voices


def main(argv: list[str] | None = None) -> int:
    ap = argparse.ArgumentParser(description="Auto cartoon video maker")
    ap.add_argument("--topic", default=os.environ.get("TOPIC", ""))
    ap.add_argument("--language", default=os.environ.get("LANGUAGE", "hindi"), choices=sorted(LANGUAGES))
    ap.add_argument("--scenes", type=int, default=int(os.environ.get("SCENES") or 6))
    ap.add_argument("--style", default=os.environ.get("STYLE") or DEFAULT_STYLE)
    ap.add_argument("--voice", default=os.environ.get("VOICE") or "Kore")
    ap.add_argument("--out", default="out")
    ap.add_argument("--selftest", action="store_true", help="check ffmpeg and fonts without calling any API")
    a = ap.parse_args(argv)

    out = Path(a.out)
    work = out / "work"
    work.mkdir(parents=True, exist_ok=True)
    music = pick_music(Path(__file__).with_name("music"))

    if a.selftest:
        story, images, voices = selftest_assets(work)
        source = "selftest"
    else:
        topic = re.sub(r"\s+", " ", a.topic).strip()[:300]
        if not topic:
            raise MakerError("Give a topic, e.g. --topic \"Pyasa kauwa\"")
        scenes = max(3, min(12, a.scenes))
        style = re.sub(r"\s+", " ", a.style).strip()[:300] or DEFAULT_STYLE
        voice = re.sub(r"[^A-Za-z]", "", a.voice) or "Kore"

        log(f"writing a {scenes}-scene {a.language} story about: {topic}")
        story, source = write_story(topic, a.language, scenes)
        log(f"story by {source}: {story['title']}")

        images, voices, reference = [], [], None
        for i, scene in enumerate(story["scenes"]):
            log(f"drawing scene {i + 1}/{len(story['scenes'])}")
            png = make_image(image_prompt(story, scene, style, reference is None), reference)
            img = work / f"img{i + 1:02}.png"
            img.write_bytes(png)
            reference = reference or png  # the first image keeps every later character on-model
            images.append(img)

            log(f"recording voice {i + 1}/{len(story['scenes'])}")
            pcm = work / f"voice{i + 1:02}.pcm"
            pcm.write_bytes(make_voice(scene["narration"], a.language, voice))
            wav = work / f"voice{i + 1:02}.wav"
            run(["ffmpeg", "-y", "-f", "s16le", "-ar", "24000", "-ac", "1", "-i", str(pcm), str(wav)])
            voices.append(wav)

    video = out / "video.mp4"
    total = assemble(images, voices, [s["narration"] for s in story["scenes"]], work, video, music)
    run(["ffmpeg", "-y", "-i", str(images[0]), "-vf", f"scale={W}:{H}:force_original_aspect_ratio=increase,crop={W}:{H}", "-frames:v", "1", str(out / "thumbnail.jpg")])

    caption = "\n\n".join(x for x in [story["title"], story["caption"], ("Moral: " + story["moral"]) if story["moral"] else "", " ".join(story["hashtags"]), "AI-generated cartoon"] if x)
    (out / "caption.txt").write_text(caption + "\n", encoding="utf-8")
    (out / "story.json").write_text(json.dumps({**story, "written_by": source, "seconds": round(total, 1)}, ensure_ascii=False, indent=2), encoding="utf-8")
    shutil.copy(work / "subtitles.srt", out / "subtitles.srt")
    if a.selftest:  # a frame of the finished video, to check subtitles and fonts
        run(["ffmpeg", "-y", "-ss", "1", "-i", str(video), "-frames:v", "1", str(out / "preview.jpg")])
    shutil.rmtree(work, ignore_errors=True)

    log(f"done: {video} ({total:.0f}s, {video.stat().st_size / 1e6:.1f} MB)")
    summary = os.environ.get("GITHUB_STEP_SUMMARY")
    if summary:
        with open(summary, "a", encoding="utf-8") as f:
            f.write(f"## 🎬 {story['title']}\n\n- Length: {total:.0f} seconds, {len(story['scenes'])} scenes\n- Story written by: {source}\n"
                    f"- Download: **Artifacts → cartoon-video** (below)\n\n### Caption\n\n```\n{caption}\n```\n")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except MakerError as e:
        print(f"::error::{e}", flush=True)
        sys.exit(1)
