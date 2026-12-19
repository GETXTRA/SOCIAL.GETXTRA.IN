# Auto Cartoon Video Maker

Topic do, aur GitHub apne aap 9:16 cartoon video bana dega (YouTube Shorts / Instagram Reels).

1. **Kahani:** Kiro (agar `KIRO_API_KEY` secret ho), warna Gemini.
2. **Cartoon images:** Gemini. Pehli image ka character har scene mein same rakha jaata hai.
3. **Awaaz:** Gemini TTS (Hindi, Hinglish ya English).
4. **Video:** ffmpeg: zoom/pan animation, fade transitions, subtitles, optional music.

## Ek baar setup

GitHub → repo → **Settings → Secrets and variables → Actions → New repository secret**:

| Name | Value | Zaroori? |
|---|---|---|
| `GEMINI_API_KEY` | aistudio.google.com/apikey se | Haan |
| `KIRO_API_KEY` | app.kiro.dev → API Keys (`ksk_…`) | Nahi (kahani Kiro se likhwani ho to) |

Image banane ke liye Google AI Studio key par billing chalu karni pad sakti hai.

## Video banana

**Actions → Cartoon video → Run workflow** → topic likho → **Run workflow**.
5–10 minute baad run kholo → **Artifacts → cartoon-video** download karo. Usme:
`video.mp4`, `thumbnail.jpg`, `caption.txt` (caption + hashtags), `subtitles.srt`, `story.json`.

## Roz apne aap

`cartoon/topics.txt` mein topics likho aur `.github/workflows/cartoon-video.yml` mein `schedule:` wali do lines se `#` hata do.

## Kharcha (andaza)

GitHub: private repo mein 2000 minute/mahina free (ek video ≈ 4–6 minute), public repo mein free.
Gemini: ek video = 1 text call + 6 images + 6 voice calls. Google ki current pricing dekho.
Kiro: aapke Kiro plan ke credits.
