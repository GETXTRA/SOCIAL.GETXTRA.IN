# Auto Cartoon Video Maker (Kiro)

Topic do, aur GitHub apne aap 9:16 cartoon video bana dega (YouTube Shorts / Instagram Reels). Sirf **Kiro API key** chahiye.

1. **Kahani:** Kiro likhta hai (scenes, narration, caption, hashtags).
2. **Cartoon chitra:** Kiro har scene SVG drawing ke roop mein banata hai. Pehle scene ka character design har scene mein dobara use hota hai.
3. **Awaaz:** Piper, ek free open-source awaaz program jo GitHub par hi chalta hai (Hindi female/male, English). Koi key nahi lagti.
4. **Animation:** characters chalte, daudte, koodte, haath hilate, naachte, girte aur khushi manate hain. Saans lete hain, palak jhapkate hain, aur bolte waqt munh awaaz ke saath khulta hai. Baadal udte hain, ped hilte hain, aur camera dheere-dheere zoom karta hai.
5. **Video:** title wala intro, ant mein seekh aur "Like, Share, Subscribe", scenes ke beech alag-alag transitions, karaoke subtitles (bolta hua shabd peela hota hai) aur optional music.
6. **Awaaz:** narrator ki awaaz alag hoti hai, aur har character apni (male/female) awaaz mein bolta hai.

7. **Chehre ke bhaav:** khush, hansna, dukhi (aansu ke saath), gussa, hairaan aur pareshaan. Bhauhein, aankhen, munh aur shareer har dialogue ke hisaab se badalte hain, aur sunne wala bhi react karta hai.
8. **Music aur sound effects:** code se bana background music (copyright-free; mood: happy, calm, adventure, funny, sad). Music bolte waqt apne aap dheema ho jaata hai. Sound effects: koodne par boing, girne par dhap, chalne par kadmon ki aawaz, andar aane par whoosh, khushi par sparkle. Background aawazein bhi: chidiya, hawa, baarish.
9. **Apne fixed characters:** "save characters" tick karke video banao. Agli baar "characters" mein unki id (jaise `chiku,bholu`) likho, aur wahi character har video mein bilkul same dikhega.

## Ek baar setup

GitHub → repo → **Settings → Secrets and variables → Actions → New repository secret**

- Name: `KIRO_API_KEY`
- Value: app.kiro.dev → **API Keys** se banayi `ksk_…` key (Kiro Pro ya usse upar ka plan chahiye)

## Video banana

**Actions → Cartoon video → Run workflow** → topic likho → **Run workflow**.
10–20 minute baad run kholo → **Artifacts → cartoon-video** download karo. Usme:

- `video.mp4`
- `thumbnail.jpg`
- `caption.txt` (caption + hashtags)
- `subtitles.srt`
- `story.json`
- `scenes/*.svg` (drawings, edit bhi kar sakte ho)

## Options (Run workflow mein)

| Option | Matlab |
|---|---|
| characters | saved characters ki ids, jaise `chiku,bholu` (khaali = Kiro naye characters banayega) |
| save characters | is video ke naye characters save karo |
| music | auto (kahani ke hisaab se), happy, calm, adventure, funny, sad, off |

Apna gaana lagana ho to `cartoon/music/` mein royalty-free mp3 daal do; wahi baj jayega.

## Roz apne aap

`cartoon/topics.txt` mein topics likho aur `.github/workflows/cartoon-video.yml` mein `schedule:` wali do lines se `#` hata do.

## Kharcha

- **GitHub:** private repo mein 2000 minute/mahina free, public repo mein free.
- **Kiro:** ek video = 1 kahani + har scene ki 1 drawing (6 scenes = 7 Kiro calls) aapke Kiro credits se.
- **Piper aur ffmpeg:** free.

Optional: `GEMINI_API_KEY` secret ho to `ART=gemini` se photo jaisi images bhi ban sakti hain.
