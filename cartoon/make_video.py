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
import audio  # noqa: E402
from animate import ACTIONS, EMOTIONS, MOVES, Rig, action_sounds, loudness, render as render_frames  # noqa: E402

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

def story_prompt(topic: str, language: str, scenes: int, mascots: list[dict] | None = None) -> str:
    voice_rule = ('"voice_text": the same line written in Devanagari script so a Hindi voice can read it'
                  if language == "hinglish" else '"voice_text": exactly the same as narration')
    return (
        "You write short animated cartoon stories for kids (vertical YouTube Shorts / Instagram Reels).\n"
        f"Topic: {topic}\n{LANGUAGES[language]}\n"
        f"Make exactly {scenes} scenes. The characters TALK TO EACH OTHER: most scenes are a short conversation of 2-4 lines "
        "(question, answer, reaction), and a narrator line only where needed. Each line max 20 words. Clear beginning, a problem, "
        "a happy ending with a gentle moral. Characters are animals or fictional people (2-3 of them). No real people, brands, "
        "violence or scary content.\n"
        + (("The main characters are FIXED (use exactly these ids, names and genders; you may add at most one new side character): "
            + "; ".join(f'{m["id"]} = {m["name"]} ({m["gender"]}): {m["design"]}' for m in mascots) + "\n") if mascots else "")
        + "Give every line an emotion so the faces act it out, add sound effects where something happens, and pick background "
        "ambience and music that fit.\n"
        "Return ONLY valid JSON (no markdown) with keys:\n"
        '  "title": string,\n'
        '  "music": one of ' + ", ".join(audio.MOODS) + ',\n'
        '  "cast": [{"id": short lowercase latin id like "chiku", "name": string, "gender": "male" or "female", '
        '"design": English visual design as simple shapes and hex colours, e.g. "round white body #fff, long ears pink inside #f9a8d4, blue shorts #3b82f6"}],\n'
        '  "moral": string,\n'
        f'  "scenes": [{{"lines": [{{"speaker": "narrator" or a cast id, "text": string, {voice_rule}, '
        '"emotion": speaker\'s feeling, one of ' + ", ".join(EMOTIONS) + ', "listener_emotion": how the others react, same choices}], '
        '"ambience": one of ' + ", ".join(audio.AMBIENCE) + ', "sfx": [{"sound": one of ' + ", ".join(audio.SFX) + ', "line": index of the line it plays with}], '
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


def validate_story(story: dict, scenes: int, mascots: list[dict] | None = None) -> dict:
    cast = [{k: m[k] for k in ("id", "name", "gender", "design")} for m in (mascots or [])]
    for c in story.get("cast", []) or []:
        if isinstance(c, dict) and re.fullmatch(r"[a-z][a-z0-9_]{0,20}", str(c.get("id", "")).lower()) \
                and str(c["id"]).lower() not in {m["id"] for m in cast}:
            cast.append({"id": str(c["id"]).lower(), "name": str(c.get("name") or c["id"])[:40],
                         "gender": "male" if str(c.get("gender", "")).lower().startswith("m") else "female",
                         "design": str(c.get("design") or "").strip()[:500]})
    cast = cast[:max(3, len(mascots or []) + 1)]
    ids = {c["id"] for c in cast}
    def lines_of(x: dict) -> list[dict]:
        raw = x.get("lines") if isinstance(x.get("lines"), list) else [{"speaker": x.get("speaker"), "text": x.get("narration"), "voice_text": x.get("voice_text")}]
        out = []
        for ln in raw[:5]:
            if isinstance(ln, dict) and str(ln.get("text") or "").strip():
                sp = str(ln.get("speaker") or "narrator").lower()
                text = str(ln["text"]).strip()[:300]
                out.append({"speaker": sp if sp in ids else "narrator", "text": text, "voice_text": str(ln.get("voice_text") or text).strip()[:400],
                            "emotion": ln.get("emotion") if ln.get("emotion") in EMOTIONS else "happy",
                            "listener_emotion": ln.get("listener_emotion") if ln.get("listener_emotion") in EMOTIONS else "neutral"})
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
        sfx = []
        for e in x.get("sfx", []) or []:
            if isinstance(e, dict) and e.get("sound") in audio.SFX:
                try:
                    sfx.append({"sound": e["sound"], "line": max(0, min(len(lines) - 1, int(e.get("line", 0))))})
                except (TypeError, ValueError):
                    pass
        out_scenes.append({"speaker": speaker, "lines": lines, "sfx": sfx[:6],
                           "ambience": x.get("ambience") if x.get("ambience") in audio.AMBIENCE else "none",
                           "narration": " ".join(ln["text"] for ln in lines)[:600],
                           "voice_text": " ".join(ln["voice_text"] for ln in lines)[:800],
                           "image_prompt": str(x["image_prompt"]).strip()[:800], "actions": actions})
    characters = str(story.get("characters") or "; ".join(f"{c['id']} ({c['name']}): {c['design']}" for c in cast)).strip()[:1500]
    return {
        "title": str(story.get("title") or "Cartoon story").strip()[:120],
        "music": story.get("music") if story.get("music") in audio.MOODS else "happy",
        "cast": cast, "characters": characters,
        "moral": str(story.get("moral") or "").strip()[:300],
        "scenes": out_scenes,
        "caption": str(story.get("caption") or story.get("title") or "").strip()[:500],
        "hashtags": tags[:12],
    }


def write_story(topic: str, language: str, scenes: int, engine: str, mascots: list[dict] | None = None) -> dict:
    prompt = story_prompt(topic, language, scenes, mascots)
    text = kiro(prompt) if engine == "kiro" else gemini_text(prompt)
    return validate_story(parse_json(text), scenes, mascots)


# --------------------------------------------------------------------------- SVG cartoons by Kiro

def svg_prompt(story: dict, scene: dict, index: int, style: str, reference_svg: str | None, fixed: set[str] | None = None) -> str:
    fixed = fixed or set()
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
        "can be animated: head (data-pivot at the neck), eyes (both eyes together, data-pivot at eye centre), brow-left and brow-right "
        "(each eyebrow, data-pivot at its centre), mouth (closed smile), "
        "mouth-open (open mouth, same place), arm-left and arm-right (data-pivot at the shoulder), leg-left and leg-right "
        "(data-pivot at the hip), tail if any. Draw body first, then legs, arms, head, eyes, mouth.\n"
        "- Shading: soft gradients, cheek blush, small highlights in eyes, a soft ellipse shadow under each character.\n"
        "- Keep the bottom 380 px simple (subtitles go there).\n"
        "- Only basic shapes, paths, groups, linearGradient/radialGradient. No <text>, <image>, scripts, CSS or external links. Under 30 KB.\n"
        + ("- Do NOT draw these ready-made characters: " + ", ".join(sorted(fixed)) + ". For each one put only an empty placeholder "
           '<g id="char-ID" data-pivot="x y" data-scale="1"/> where its feet stand (y 1300-1450, data-scale 0.7-1.2 for distance), '
           "leaving room for a character about 420 px wide and 650 px tall.\n" if fixed else "")
        + "Reply with the SVG code only, starting with <svg and ending with </svg>." + ref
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


def draw_scene(story: dict, scene: dict, index: int, style: str, reference_svg: str | None, mascots: dict | None = None) -> str:
    mascots = mascots or {}
    fixed = {k for k in mascots if k in scene["actions"] or not scene["actions"]}
    prompt = svg_prompt(story, scene, index, style, reference_svg, fixed)
    last = None
    for attempt in range(2):
        try:
            svg = clean_svg(kiro(prompt if attempt == 0 else prompt + f"\n\nYour previous answer was rejected ({last}). Try again."))
            return place_mascots(svg, {k: mascots[k] for k in fixed})
        except MakerError as e:
            last = str(e)
            log(f"scene {index + 1} drawing rejected: {e}")
    raise MakerError(f"Kiro could not draw scene {index + 1}: {last}")


# --------------------------------------------------------------------------- fixed characters (mascots)

CHARACTERS = Path(__file__).with_name("characters")


def load_mascots(ids: str, folder: Path = CHARACTERS) -> dict[str, dict]:
    """Saved characters: characters/<id>.svg (rig) + <id>.json (name, gender, design)."""
    out = {}
    for cid in [x.strip().lower() for x in re.split(r"[,\s]+", ids or "") if x.strip()]:
        meta, rig = folder / f"{cid}.json", folder / f"{cid}.svg"
        if not (meta.is_file() and rig.is_file()):
            raise MakerError(f"Character '{cid}' not found. Saved characters: " + (", ".join(sorted(p.stem for p in folder.glob("*.json"))) or "none yet"))
        out[cid] = {**json.loads(meta.read_text(encoding="utf-8")), "id": cid, "svg": rig.read_text(encoding="utf-8")}
    return out


def _refs(el: ET.Element) -> set[str]:
    found = set()
    for e in el.iter():
        for v in e.attrib.values():
            found |= set(re.findall(r"url\(#([^)]+)\)", v))
            if v.startswith("#"):
                found.add(v[1:])
    return found


def extract_rig(svg: str, cid: str) -> str | None:
    """A character group and the gradients it uses, with ids prefixed so it can be pasted into any scene."""
    root = ET.fromstring(svg)
    group = next((e for e in root.iter() if (e.get("id") or "").lower() == f"char-{cid}"), None)
    if group is None or len(group) == 0:
        return None
    defs_by_id = {e.get("id"): e for e in root.iter() if e.get("id") and e is not group}
    needed, queue = set(), list(_refs(group))
    while queue:
        rid = queue.pop()
        if rid in needed or rid not in defs_by_id:
            continue
        needed.add(rid)
        queue += list(_refs(defs_by_id[rid]))
    prefix = f"m-{cid}-"
    defs = "".join(ET.tostring(defs_by_id[r], encoding="unicode") for r in sorted(needed))
    body = ET.tostring(group, encoding="unicode")
    text = f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1080 1920"><defs>{defs}</defs>{body}</svg>'
    for r in sorted(needed, key=len, reverse=True):
        text = re.sub(rf'(id="|url\(#|href="#){re.escape(r)}([")])', rf"\g<1>{prefix}{r}\g<2>", text)
    return re.sub(r"\sns\d+:|xmlns:ns\d+=\"[^\"]*\"", " ", text)


def place_mascots(svg: str, mascots: dict[str, dict]) -> str:
    """Replace Kiro's empty placeholders with the saved character rigs (identical in every video)."""
    if not mascots:
        return svg
    ET.register_namespace("", "http://www.w3.org/2000/svg")
    root = ET.fromstring(svg)
    defs = next((e for e in root if e.tag.endswith("defs")), None)
    if defs is None:
        defs = ET.Element("{http://www.w3.org/2000/svg}defs")
        root.insert(0, defs)
    spots = [(300, 1440), (780, 1440), (540, 1460)]
    for n, (cid, m) in enumerate(mascots.items()):
        rig_root = ET.fromstring(m["svg"])
        group = next((e for e in rig_root.iter() if (e.get("id") or "").lower() == f"char-{cid}"), None)
        if group is None:
            continue
        for d in (e for e in rig_root if e.tag.endswith("defs")):
            defs.extend(list(d))
        holder = next((e for e in root.iter() if (e.get("id") or "").lower() == f"char-{cid}"), None)
        if holder is None:
            holder = ET.SubElement(root, "{http://www.w3.org/2000/svg}g", {"id": f"char-{cid}", "data-pivot": "%d %d" % spots[n % 3]})
        for child in list(holder):
            holder.remove(child)
        hx, hy = [float(v) for v in (re.findall(r"-?\d+\.?\d*", holder.get("data-pivot") or "") + ["540", "1440"])[:2]]
        if not (holder.get("data-pivot") or "").strip():
            holder.set("data-pivot", f"{hx:.0f} {hy:.0f}")
        px, py = [float(v) for v in (re.findall(r"-?\d+\.?\d*", group.get("data-pivot") or "") + ["540", "1440"])[:2]]
        scale = max(0.5, min(1.5, float(re.findall(r"\d+\.?\d*", holder.get("data-scale") or "1")[0] or 1)))
        inner = ET.SubElement(holder, "{http://www.w3.org/2000/svg}g",
                              {"transform": f"translate({hx:.1f} {hy:.1f}) scale({scale:.3f}) translate({-px:.1f} {-py:.1f})"})
        if group.get("transform"):
            inner = ET.SubElement(inner, "{http://www.w3.org/2000/svg}g", {"transform": group.get("transform")})
        inner.extend(list(group))
    return ET.tostring(root, encoding="unicode")


def save_characters(svgs: list[str], story: dict, folder: Path) -> list[str]:
    folder.mkdir(parents=True, exist_ok=True)
    saved = []
    for c in story["cast"]:
        for svg in svgs:
            rig = extract_rig(svg, c["id"])
            if rig:
                (folder / f"{c['id']}.svg").write_text(rig, encoding="utf-8")
                (folder / f"{c['id']}.json").write_text(json.dumps({k: c[k] for k in ("name", "gender", "design")}, ensure_ascii=False, indent=2), encoding="utf-8")
                saved.append(c["id"])
                break
    return saved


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


def clip_args(frames_dir: Path, audio: Path, seconds: float, index: int, out: Path, sfx: Path | None = None) -> list[str]:
    """Animated frames + voice → one scene clip, with a slow camera push-in or pull-back."""
    z = "1+0.0007*on" if index % 2 == 0 else "1.07-0.0007*on"
    vf = (f"scale={W * 2}:{H * 2},zoompan=z='{z}':x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':d=1:s={W}x{H}:fps={FPS},"
          "format=yuv420p")
    mix = (f"[1:a]apad=pad_dur=2,aresample=48000[vo];[2:a]aresample=48000,volume=0.55[fx];[vo][fx]amix=inputs=2:duration=first:normalize=0[a]"
           if sfx else "[1:a]apad=pad_dur=2,aresample=48000[a]")
    return ["ffmpeg", "-y", "-framerate", str(FPS), "-i", str(frames_dir / "f%05d.png"), "-i", str(audio)] + (["-i", str(sfx)] if sfx else []) + [
            "-filter_complex", f"[0:v]{vf}[v];{mix}",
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
    if music:  # music gets quieter whenever someone speaks (sidechain ducking)
        cmd += ["-stream_loop", "-1", "-i", str(music)]
        f.append(f"{a}asplit=2[vo][sc];[{n}:a]aresample=48000,volume=0.30[m];[m][sc]sidechaincompress=threshold=0.03:ratio=6:attack=30:release=500[md];"
                 f"[vo][md]amix=inputs=2:duration=first:normalize=0[aout]")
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


def emotion_track(segs: list[dict], cast_ids: list[str]):
    """Who feels what at time t: the speaker shows the line's emotion, the others react; feelings last until the next line."""
    def at(t: float) -> dict[str, str]:
        feel = {cid: "neutral" for cid in cast_ids}
        for sg in segs:
            if sg["start"] - 0.1 > t:
                break
            for cid in cast_ids:
                if cid == sg["speaker"]:
                    feel[cid] = sg["emotion"]
                elif sg["speaker"] in cast_ids or sg["listener_emotion"] != "neutral":
                    feel[cid] = sg["listener_emotion"]
        return feel
    return at


def main(argv: list[str] | None = None) -> int:
    ap = argparse.ArgumentParser(description="Auto cartoon video maker (Kiro)")
    ap.add_argument("--topic", default=os.environ.get("TOPIC", ""))
    ap.add_argument("--language", default=os.environ.get("LANGUAGE") or "hindi", choices=sorted(LANGUAGES))
    ap.add_argument("--scenes", type=int, default=int(os.environ.get("SCENES") or 6))
    ap.add_argument("--style", default=os.environ.get("STYLE") or DEFAULT_STYLE)
    ap.add_argument("--voice", default=os.environ.get("VOICE") or "female", help="narrator voice: female or male")
    ap.add_argument("--characters", default=os.environ.get("CHARACTERS", ""), help="saved character ids to star in the video, e.g. chiku,bholu")
    ap.add_argument("--save-characters", action="store_true", default=os.environ.get("SAVE_CHARACTERS") == "true",
                    help="save this video's characters into cartoon/characters for later videos")
    ap.add_argument("--music", default=os.environ.get("MUSIC") or "auto", help="auto (story mood), happy, calm, adventure, funny, sad, or off")
    ap.add_argument("--out", default="out")
    ap.add_argument("--selftest", action="store_true", help="animate a sample rig with the real Piper voice, no Kiro call")
    a = ap.parse_args(argv)

    out = Path(a.out)
    work = out / "work"
    work.mkdir(parents=True, exist_ok=True)
    voices_dir = Path(os.environ.get("PIPER_VOICES", Path.home() / ".cache/piper-voices"))
    narrator = "male" if a.voice.lower().startswith("m") else "female"
    style = re.sub(r"\s+", " ", a.style).strip()[:300] or DEFAULT_STYLE
    lang = a.language
    mascots = load_mascots(a.characters)
    if mascots:
        log("starring saved characters: " + ", ".join(f"{m['name']} ({k})" for k, m in mascots.items()))

    if a.selftest:
        story = validate_story({"title": "प्यासा कौआ", "moral": "मेहनत से हर मुश्किल आसान होती है।", "caption": "self-test", "music": "funny",
                                "cast": [{"id": "crow", "name": "कालू", "gender": "male", "design": "black crow"},
                                         {"id": "mina", "name": "मीना", "gender": "female", "design": "small crow"}],
                                "scenes": [{"lines": [{"speaker": "narrator", "text": "एक प्यासा कौआ पानी ढूँढ रहा था।", "listener_emotion": "worried"}],
                                            "image_prompt": "t", "ambience": "birds",
                                            "actions": [{"character": "crow", "action": "walk", "move": "enter_left"}, {"character": "mina", "action": "idle"}]},
                                           {"lines": [{"speaker": "mina", "text": "कालू, तुम उदास क्यों हो?", "emotion": "worried", "listener_emotion": "sad"},
                                                      {"speaker": "crow", "text": "मुझे बहुत प्यास लगी है, मीना।", "emotion": "sad", "listener_emotion": "surprised"},
                                                      {"speaker": "mina", "text": "चलो, साथ में पानी ढूँढते हैं!", "emotion": "happy", "listener_emotion": "laughing"}],
                                            "image_prompt": "t", "ambience": "wind", "sfx": [{"sound": "pop", "line": 2}],
                                            "actions": [{"character": "crow", "action": "talk"}, {"character": "mina", "action": "jump"}]}]}, 2, list(mascots.values()))
        sample = clean_svg(SAMPLE_SVG)
        crow = re.search(r'<g id="char-crow".*?</g>\s*</svg>', SAMPLE_SVG, re.S).group(0).rsplit("</svg>", 1)[0]
        second = crow.replace('id="char-crow"', 'id="char-mina" transform="translate(-330 140) scale(0.75)"').replace("#ef4444", "#22c55e")
        sample = clean_svg(SAMPLE_SVG.replace("</svg>", second + "</svg>"))
        svgs = [place_mascots(sample, mascots)] * 2
        written_by = "selftest"
    else:
        topic = re.sub(r"\s+", " ", a.topic).strip()[:300]
        if not topic:
            raise MakerError('Give a topic, e.g. --topic "Pyasa kauwa"')
        scenes = max(3, min(10, a.scenes))
        engine = "kiro" if kiro_binary() and os.environ.get("KIRO_API_KEY") else ("gemini" if os.environ.get("GEMINI_API_KEY") else "kiro")
        log(f"Kiro is writing a {scenes}-scene {lang} story about: {topic}")
        story = write_story(topic, lang, scenes, engine, list(mascots.values()))
        written_by = engine
        log(f"story: {story['title']} · cast: {', '.join(c['name'] for c in story['cast'])} · music: {story['music']}")
        svgs = []
        for i, scene in enumerate(story["scenes"]):
            log(f"Kiro is drawing scene {i + 1}/{len(story['scenes'])}")
            svgs.append(draw_scene(story, scene, i, style, svgs[0] if svgs else None, mascots))

    cast_ids = [c["id"] for c in story["cast"]]
    genders = {c["id"]: c["gender"] for c in story["cast"]}
    models = {g: piper_model(lang, g, voices_dir) for g in {"female", "male"}}
    tts_used: set[str] = set()

    def voice(text: str, gender: str, name: str) -> Path:
        wav = work / f"{name}.wav"
        tts_used.add(speak_piper(text, models[gender], wav))
        return wav

    def conversation(lines: list[dict], name: str) -> tuple[Path, list[dict]]:
        """One voice file per line, joined with short pauses; returns (wav, timed lines)."""
        parts, segs, t = [], [], 0.0
        for j, ln in enumerate(lines):
            wav = voice(ln["voice_text"], genders.get(ln["speaker"], narrator), f"{name}-{j}")
            norm = work / f"{name}-{j}n.wav"
            run(["ffmpeg", "-y", "-i", str(wav), "-ar", "22050", "-ac", "1", "-af", "apad=pad_dur=0.35", str(norm)])
            d = duration(norm)
            segs.append({**ln, "start": t, "end": t + d - 0.35})
            parts.append(norm)
            t += d
        joined = work / f"{name}.wav"
        listing = work / f"{name}.txt"
        listing.write_text("".join(f"file '{p.name}'\n" for p in parts))
        run(["ffmpeg", "-y", "-f", "concat", "-safe", "0", "-i", str(listing), "-c", "copy", str(joined)])
        return joined, segs

    def line(text: str, voice_text: str, emotion: str = "happy") -> dict:
        return {"speaker": "narrator", "text": text, "voice_text": voice_text, "emotion": emotion, "listener_emotion": emotion}

    plan_all = {cid: {"action": "idle", "move": "none"} for cid in cast_ids}
    first = cast_ids[:1]
    outro_line = (MORAL[lang] + story["moral"] + " " if story["moral"] else "") + CTA[lang]
    outro_text = ((MORAL[lang] + story["moral"] + " ") if story["moral"] else "") + CTA_TEXT[lang]
    specs = []  # (name, svg, plan, wav, lines, ambience, extra sfx)
    wav, segs = conversation([line("", story["title"])], "v00-intro")
    specs.append(("intro", svgs[0], {**plan_all, **{k: {"action": "wave", "move": "none"} for k in first}}, wav, segs, "none", [(0.05, "chime")]))
    for i, scene in enumerate(story["scenes"]):
        wav, segs = conversation(scene["lines"], f"v{i + 1:02}")
        extra = [(segs[e["line"]]["start"], e["sound"]) for e in scene["sfx"]] + [(0.0, "whoosh")]
        specs.append((f"s{i + 1:02}", svgs[i], scene["actions"] or plan_all, wav, segs, scene["ambience"], extra))
    wav, segs = conversation([line(outro_text, outro_line, "laughing")], "v99-outro")
    specs.append(("outro", svgs[-1], {k: {"action": "celebrate", "move": "none"} for k in plan_all} or plan_all, wav, segs, "none", [(0.0, "whoosh")]))

    clips, durs, all_segs = [], [], []
    for idx, (name, svg, plan, wav, segs, amb, extra) in enumerate(specs):
        d = round(duration(wav) + 0.6, 2)
        frames_dir = work / f"frames-{name}"
        log(f"animating {name} ({d:.1f}s, {len(segs)} lines, ambience {amb})")
        rig = Rig(svg)

        def speaker_at(t: float, segs=segs) -> str | None:
            return next((sg["speaker"] for sg in segs if sg["start"] <= t <= sg["end"] and sg["speaker"] != "narrator"), None)

        feel = emotion_track(segs, cast_ids)
        n = render_frames(rig, d, FPS, plan, speaker_at, loudness(wav, FPS, int(round(d * FPS)) + 1), frames_dir, W, H, feel)
        if idx == 1:
            # 0.5 s in: characters settled and eyes open (frame 0 can fall on a blink)
            pick = frames_dir / f"f{min(n - 1, int(FPS * 0.5)):05}.png"
            shutil.copy(pick, out / "thumbnail.png")
        sounds = action_sounds(plan, d, {c.id: c.index for c in rig.chars}) + extra
        fx = audio.track(sounds, d, work / f"{name}-fx.wav", amb, seed=idx + 1)
        clip = work / f"{name}.mp4"
        run(clip_args(frames_dir, wav, d, idx, clip, fx))
        shutil.rmtree(frames_dir, ignore_errors=True)
        clips.append(clip)
        durs.append(d)
        all_segs.append(segs)
        log(f"  {n} frames, {len(sounds)} sound effects")

    starts = starts_for(durs)
    total = sum(durs) - XFADE * (len(durs) - 1)
    names = {c["id"]: c["name"] for c in story["cast"]}
    lines = []
    for start, segs in zip(starts, all_segs):
        for sg in segs:
            if sg["text"]:
                label = f"{names[sg['speaker']]}: " if sg["speaker"] in names else ""
                lines += timed_chunks([label + sg["text"]], [start + sg["start"]], [sg["end"] - sg["start"] + 0.6])
    titles = [(starts[0] + 0.1, starts[0] + durs[0] - 0.2, "Title", story["title"]),
              (starts[-1] + 0.3, starts[-1] + durs[-1], "Cta", "👍 LIKE  •  SHARE  •  SUBSCRIBE")]
    ass = work / "subtitles.ass"
    ass.write_text(build_ass(lines, titles), encoding="utf-8")
    (out / "subtitles.srt").write_text(build_srt(lines), encoding="utf-8")

    music = None if a.music == "off" else pick_music(Path(__file__).with_name("music"))
    if music is None and a.music != "off":
        mood = a.music if a.music in audio.MOODS else story["music"]
        log(f"composing {mood} background music")
        music = audio.music(mood, total + 2, work / "music.wav", seed=sum(map(ord, story["title"])))

    video = out / "video.mp4"
    log("joining scenes with transitions, subtitles and music")
    run(final_args(clips, durs, ass, music, video))
    run(["ffmpeg", "-y", "-i", str(out / "thumbnail.png"), "-q:v", "3", str(out / "thumbnail.jpg")])
    (out / "thumbnail.png").unlink(missing_ok=True)
    run(["ffmpeg", "-y", "-ss", f"{starts[1] + 1:.2f}", "-i", str(video), "-frames:v", "1", str(out / "preview.jpg")])
    if a.selftest:  # contact sheet + loudness check
        r = subprocess.run(["ffmpeg", "-i", str(video), "-af", "volumedetect", "-f", "null", "-"], capture_output=True, text=True)
        log("audio: " + " ".join(re.findall(r"(mean_volume: \S+ dB|max_volume: \S+ dB)", r.stderr)))
        if a.music != "off":
            r = subprocess.run(["ffmpeg", "-i", str(music), "-af", "volumedetect", "-f", "null", "-"], capture_output=True, text=True)
            log("music: " + " ".join(re.findall(r"(mean_volume: \S+ dB)", r.stderr)))
        run(["ffmpeg", "-y", "-i", str(video), "-vf", f"fps=12/{total:.2f},scale=270:-1,tile=6x2", "-frames:v", "1", str(out / "contact.jpg")])
        run(["ffmpeg", "-y", "-ss", f"{starts[2] + 3.2:.2f}", "-i", str(video), "-frames:v", "1", str(out / "face.jpg")])
    scenes_dir = out / "scenes"
    scenes_dir.mkdir(exist_ok=True)
    for i, svg in enumerate(svgs):
        (scenes_dir / f"scene{i + 1:02}.svg").write_text(svg, encoding="utf-8")  # editable drawings

    saved = []
    if a.save_characters:
        saved = save_characters(svgs, {"cast": [c for c in story["cast"] if c["id"] not in mascots]}, CHARACTERS if not a.selftest else out / "characters")
        if saved:
            log("saved characters: " + ", ".join(saved))

    caption = "\n\n".join(x for x in [story["title"], story["caption"], (MORAL[lang] + story["moral"]) if story["moral"] else "", " ".join(story["hashtags"]), "AI-generated cartoon"] if x)
    (out / "caption.txt").write_text(caption + "\n", encoding="utf-8")
    (out / "story.json").write_text(json.dumps({**story, "written_by": written_by, "voice": "+".join(sorted(tts_used)), "seconds": round(total, 1),
                                                "saved_characters": saved}, ensure_ascii=False, indent=2), encoding="utf-8")
    shutil.rmtree(work, ignore_errors=True)

    log(f"done: {video} ({total:.0f}s, {video.stat().st_size / 1e6:.1f} MB)")
    summary = os.environ.get("GITHUB_STEP_SUMMARY")
    if summary:
        cast_text = ", ".join("%s (`%s`)" % (c["name"], c["id"]) for c in story["cast"])
        music_text = "off" if music is None else ("own file" if music.parent.name == "music" else (a.music if a.music != "auto" else story["music"]))
        with open(summary, "a", encoding="utf-8") as f:
            f.write(f"## 🎬 {story['title']}\n\n- {total:.0f} seconds, {len(story['scenes'])} scenes + intro + ending\n"
                    f"- Cast: {cast_text}\n"
                    f"- Story and drawings: {written_by} · Voice: {'+'.join(sorted(tts_used))} · Music: {music_text}\n"
                    + (f"- Saved characters for next videos: {', '.join(saved)}\n" if saved else "")
                    + f"- Download: **Artifacts → cartoon-video** (below)\n\n### Caption\n\n```\n{caption}\n```\n")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except MakerError as e:
        print(f"::error::{e}", flush=True)
        sys.exit(1)
