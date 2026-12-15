# Motivation Reel – @kamleshchopra7611

**Videos** (1080×1920, 9:16, 39 sec, H.264):
- `Motivation_Reel_kamleshchopra7611_Voiceover.mp4`: **final**. Hindi AI voiceover (Piper TTS, `hi_IN-pratham` voice), no music, AAC audio.
- `Motivation_Reel_kamleshchopra7611_NoMusic.mp4`: no background music (silent audio track). Use this one for the voiceover.
- `Motivation_Reel_kamleshchopra7611.mp4`: with synthesized background music.

## Adding the voiceover

1. Record the "Voiceover line" column below on your phone, in one take (about 38 sec). Speak with energy and follow the timings.
2. **CapCut / InShot:** import the NoMusic video, add your recording under Audio, line it up at 0:00, and export at 1080p.
3. **Or here:** upload the recording (mp3/m4a/wav) to this chat and I'll merge it into the video with `record({ music: false, voice: <file> })`.

## Script (voiceover timing)

| Time | Scene | On-screen caption / voiceover line |
|---|---|---|
| 0–3s | **HOOK – "RUKO!"** + 39-second timer | "Ruko! Agar tum give up karne wale ho, toh ye video tumhare liye hai." |
| 3–7s | Log Kya Kahenge? (comments get crossed out, "IGNORE KARO" stamp) | "Log kahenge — tumse nahi hoga. Unki baaton pe mat ruko, kaam ko bolne do." |
| 7–11.4s | 1% Daily Rule (1.00x → 37.8x counter + graph) | "Roz sirf 1% better bano — saal ke end mein 37 guna aage." |
| 11.4–15.6s | Motivation vs Discipline (battery + 7-day streak) | "Motivation aata-jaata hai, discipline roz kaam aata hai." |
| 15.6–19.8s | Fail Hona = Seekhna (staircase: Fail → Seekho → Phir Try → JEET) | "Har failure ek seedhi hai — girna haar nahi, rukna haar hai." |
| 19.8–24s | Comparison Band Karo (Chapter 1 vs Chapter 20) | "Apne Chapter 1 ko kisi ke Chapter 20 se mat milao. Bas kal se behtar bano." |
| 24–28.2s | Aaj Se Shuru Karo (KAL ❌ → AAJ, 3 steps) | "Kal nahi — aaj se. Goal likho, phone side, pehla step lo." |
| 28.2–32.2s | Quote (music break) | "Sapne woh nahi jo neend mein aayein, sapne woh hain jo neend na aane de." – Dr. A.P.J. Abdul Kalam |
| 32.2–36.8s | CTA (Follow + comment "YES") | "Agar haan, toh comment karo YES, aur follow karo roz ki motivation ke liye." |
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

## How to edit / re-render

- All text, timings and brand details are in `reel.js` (`BRAND` at the top; each scene is an `S(duration, draw)` block).
- Open `index.html` in Chrome and call `record()` in the console to render it again. That gives a fragmented MP4. Run `python3 remux.py input.mp4 output.mp4` to turn it into a standard MP4 with the correct duration.

## Regenerating the AI voiceover

The voiceover text (Devanagari, so the Hindi voice pronounces it correctly) and the timings are in `voiceover/lines.json`. If you edit and push that file to this branch, the GitHub Action `.github/workflows/voiceover-reel.yml` builds the voice again with Piper and commits a new `_Voiceover.mp4`. To use a different voice, put `rohan` (male) or `priyamvada` (female) first in `voice_preference`.
