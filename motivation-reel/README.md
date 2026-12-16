# Motivation Reel – @kamleshchopra7611

**Final video:** `Motivation_Reel_kamleshchopra7611_v5_Chalkboard_Voiceover.mp4`. 1080×1920 (9:16), 39 sec, 30 fps, H.264 + AAC. Chalkboard style picked from the 5 demos in `demos/`, with Hindi AI voiceover (Piper `hi_IN-pratham`) and captions synced to the voice.

| File | What it is |
|---|---|
| `..._v5_Chalkboard_Voiceover.mp4` | **Final**: chalkboard version + voiceover |
| `..._v5_Chalkboard_NoAudio.mp4` | Same chalkboard visuals, no audio |
| `demos/Demo_1..5_*.mp4` | 10-second style demos (Kinetic, Neon, Luxury Gold, Brutal Pop, Chalkboard) |
| `..._v4_3D_Voiceover.mp4` | Previous full 3D version + voiceover |
| `..._v4_3D_NoAudio.mp4` | Same 3D visuals, no audio |
| `..._v3_Voiceover.mp4` | Previous 2D black modern design + voiceover |
| `..._v3_NoAudio.mp4` | Same visuals, no audio (to add your own voice or music) |
| `..._v2_Voiceover.mp4` | Previous cinematic version (orange light rays, bokeh, grain) |
| `..._Voiceover.mp4`, `..._NoMusic.mp4`, `..._.mp4` | v1 (first version) |

## Chalkboard version (v5)

Source: `chalk/chalk.js` (open `chalk/index.html` over https, `await ready`, then `renderVideo()`, then run `mux_h264.py`). The look: a textured blackboard with a wooden frame and chalk tray, every line and word drawn with a speckled chalk texture, a moving chalk stick that drops dust while writing, hand-drawn doodles in each scene (a clock, speech bubbles, a growth graph, hatched batteries, a stick figure climbing stairs to a trophy, books, a KAL scribble with AAJ circled, a heart, a share and a bookmark), a duster wiping the board between scenes, and word-by-word chalk captions underlined in sync with the voice. Fonts: Permanent Marker (Apache 2.0) and Caveat (OFL), in `fonts/`.

## 3D version (v4)

Source is in `v4/` (`reel3d.js`, bundled Three.js r187 in `v4/lib`, MIT license). Every scene is real 3D: extruded metallic text in Bebas Neue (`fonts/`, OFL), 3D batteries, a bar chart, stairs with a lathe-turned trophy and confetti, 3D books with an X, KAL shattering into shards, extruded Like/Share/Save icons, and a spinning gold KC coin. A moving camera, fog, floor grid, floating dust and a light bloom finish it off. Captions are a 2D overlay synced to the voice.

Render: serve the `motivation-reel/` folder over **https** (WebCodecs needs a secure context), open `v4/index.html`, `await ready`, then run `renderVideo({from, to})` in chunks, since software WebGL takes about 0.27 s per frame. Join the chunks with `python3 join_packed.py all.bin c0.bin c1.bin ...` and convert with `python3 mux_h264.py all.bin out.mp4`.

## Design (v3)

Style decisions come from the [UI UX Pro Max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) skill database:
- **Style:** Dark Mode (OLED). Pure `#000` background, a subtle dot grid, minimal glow, high-contrast white text.
- **Colors:** energetic orange on black (`#EA580C` / `#F97316` / `#FB923C`), muted text `#A1A1AA`.
- **Typography:** Outfit, from the "Geometric Modern" pairing. Bundled in `fonts/` under the SIL Open Font License (`fonts/OFL.txt`).
- **Motion:** character stagger on headlines, back-out pops, ease-out on entry. No decorative infinite loops.
- **Captions:** word-by-word karaoke with the active word in an orange box, timed to the voice lines.

## Script (voiceover timing)

| Time | Scene | Voiceover / captions |
|---|---|---|
| 0–3s | **HOOK – "RUKO!"** glitch slam + 39-second timer | "Ruko! Give up karne wale ho? Toh ye video tumhare liye hai." |
| 3–7s | Log Kya Kahenge? (comments struck out, "IGNORE KARO" stamp) | "Log kahenge, tumse nahi hoga. Mat ruko, kaam ko bolne do." |
| 7–11.4s | 1% Daily Rule (1.00x → 37.8x counter + graph) | "Roz sirf 1% better bano, saal ke end mein 37 guna aage." |
| 11.4–15.6s | Motivation vs Discipline (battery cells + 7-day streak) | "Motivation aata-jaata hai, discipline roz kaam aata hai." |
| 15.6–19.8s | Fail Hona = Seekhna (3D stairs → trophy + confetti) | "Har failure ek seedhi hai. Girna haar nahi, rukna haar hai." |
| 19.8–24s | Comparison Band Karo (Chapter 1 vs Chapter 20) | "Apna Chapter 1, kisi ke Chapter 20 se mat milao. Kal se behtar bano." |
| 24–28.2s | Aaj Se Shuru Karo ("KAL" shatters → "AAJ", 3 steps) | "Kal nahi, aaj se. Goal likho, aur pehla step lo." |
| 28.2–32.2s | Quote, words appear in sync with the voice | "Sapne woh nahi jo neend mein aayein, sapne woh hain jo neend na aane de." – Dr. A.P.J. Abdul Kalam |
| 32.2–36.8s | CTA (Follow tap, comment "YES", Like/Share/Save) | "Agar ye video tumhare liye tha, toh comment karo YES, aur follow karo, roz ki motivation ke liye." |
| 36.8–39s | End card – Kamlesh Chopra, @kamleshchopra7611 | — |

## Post caption

```
Ruko ✋ ye video tumhare liye hai 🔥

Log kahenge "tumse nahi hoga" — tum kaam ko bolne do.
Roz 1% better = saal ke end mein 37x 📈

Agar ye tumhare liye tha, comment karo "YES" 👇
Follow @kamleshchopra7611 for daily motivation 💪

#motivation #motivationalquotes #hindimotivation #successmindset #discipline #selfimprovement #reelsindia #trendingreels #viralreels #kamleshchopra7611
```

## Editing and re-rendering

1. All visuals, text and brand details are in `reel.js` (`BRAND` and `C` color tokens at the top; each scene is an `S(duration, draw)` block; captions are in `VO`).
2. Open `index.html` in Chrome, `await fontReady`, then `await renderVideo()`. It encodes every frame at exactly 30 fps and returns a packed H.264 Blob. Save it, then run `python3 mux_h264.py packed.bin output_NoAudio.mp4`.
3. Voiceover: the text (Devanagari, so the Hindi voice pronounces it correctly) and the timings are in `voiceover/lines.json`, which also sets the input video and output name. Pushing a change to it triggers `.github/workflows/voiceover-reel.yml`, which builds the voice with Piper TTS and commits the new `_Voiceover.mp4`. For a different voice, put `rohan` or `priyamvada` first in `voice_preference`. If you change a voice line, update the matching line in `VO` in `reel.js` so the captions stay in sync.
