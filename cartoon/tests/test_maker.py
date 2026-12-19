import base64
import json
import os
import sys
import unittest
from pathlib import Path
from unittest import mock

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import make_video as mv  # noqa: E402

STORY = {"title": "Pyasa Kauwa", "characters": "a small black crow with a red scarf", "moral": "Never give up",
         "scenes": [{"narration": "एक प्यासा कौआ था।", "image_prompt": "crow flying over a dry village"},
                    {"narration": "उसे एक घड़ा मिला।", "image_prompt": "crow finds a clay pot"},
                    {"narration": "", "image_prompt": "skipped"}],
         "caption": "A classic story", "hashtags": ["kids", "#story", "kids", "moral story"]}


class FakeResponse:
    def __init__(self, data): self.data = json.dumps(data).encode()
    def read(self): return self.data
    def __enter__(self): return self
    def __exit__(self, *a): return False


class MakerTest(unittest.TestCase):
    def test_parse_json_handles_fences_and_prose(self):
        self.assertEqual(mv.parse_json('```json\n{"a": 1}\n```'), {"a": 1})
        self.assertEqual(mv.parse_json('Sure! {"a": 2} hope this helps'), {"a": 2})
        with self.assertRaises(mv.MakerError):
            mv.parse_json("no json here")

    def test_validate_story_cleans_scenes_and_hashtags(self):
        s = mv.validate_story(STORY, 6)
        self.assertEqual(len(s["scenes"]), 2)
        self.assertEqual(s["hashtags"], ["#kids", "#story", "#moralstory"])
        with self.assertRaises(mv.MakerError):
            mv.validate_story({"scenes": [STORY["scenes"][0]]}, 6)

    def test_kiro_used_when_available_else_gemini(self):
        with mock.patch.dict(os.environ, {"KIRO_API_KEY": "ksk_x", "GEMINI_API_KEY": "g"}), \
             mock.patch.object(mv, "kiro_binary", return_value="/usr/bin/kiro-cli"), \
             mock.patch.object(mv.subprocess, "run", return_value=mock.Mock(returncode=0, stdout="\x1b[32m" + json.dumps(STORY) + "\x1b[0m", stderr="")) as run:
            story, source = mv.write_story("crow", "hindi", 6)
        self.assertEqual((source, story["title"]), ("kiro", "Pyasa Kauwa"))
        cmd = run.call_args.args[0]
        self.assertEqual(cmd, ["/usr/bin/kiro-cli", "chat", "--v3", "--no-interactive", "--trust-tools="])
        self.assertIn("Topic: crow", run.call_args.kwargs["input"])

        gemini = {"candidates": [{"content": {"parts": [{"text": json.dumps(STORY)}]}}]}
        with mock.patch.dict(os.environ, {"GEMINI_API_KEY": "g"}, clear=True), \
             mock.patch.object(mv, "kiro_binary", return_value=None), \
             mock.patch.object(mv.urllib.request, "urlopen", return_value=FakeResponse(gemini)) as urlopen:
            story, source = mv.write_story("crow", "hindi", 6)
        self.assertEqual(source, "gemini")
        req = urlopen.call_args.args[0]
        self.assertTrue(req.full_url.endswith("gemini-2.5-flash:generateContent"))
        self.assertEqual(req.get_header("X-goog-api-key"), "g")

    def test_image_request_uses_reference_and_portrait(self):
        png = b"\x89PNGdata"
        resp = {"candidates": [{"content": {"parts": [{"text": "here"}, {"inlineData": {"mimeType": "image/png", "data": base64.b64encode(png).decode()}}]}}]}
        with mock.patch.dict(os.environ, {"GEMINI_API_KEY": "g"}), \
             mock.patch.object(mv.urllib.request, "urlopen", return_value=FakeResponse(resp)) as urlopen:
            self.assertEqual(mv.make_image("draw", b"REF"), png)
        body = json.loads(urlopen.call_args.args[0].data)
        self.assertEqual(body["generationConfig"], {"responseModalities": ["IMAGE"], "imageConfig": {"aspectRatio": "9:16"}})
        self.assertEqual(body["contents"][0]["parts"][0]["inlineData"]["data"], base64.b64encode(b"REF").decode())

    def test_voice_request_and_safety_block(self):
        resp = {"candidates": [{"content": {"parts": [{"inlineData": {"mimeType": "audio/L16;codec=pcm;rate=24000", "data": base64.b64encode(b"\0\1").decode()}}]}}]}
        with mock.patch.dict(os.environ, {"GEMINI_API_KEY": "g"}), \
             mock.patch.object(mv.urllib.request, "urlopen", return_value=FakeResponse(resp)) as urlopen:
            self.assertEqual(mv.make_voice("नमस्ते", "hindi", "Kore"), b"\0\1")
        body = json.loads(urlopen.call_args.args[0].data)
        self.assertEqual(body["generationConfig"]["speechConfig"]["voiceConfig"]["prebuiltVoiceConfig"]["voiceName"], "Kore")
        self.assertIn("Hindi", body["contents"][0]["parts"][0]["text"])

        blocked = {"candidates": [{"finishReason": "SAFETY"}]}
        with mock.patch.dict(os.environ, {"GEMINI_API_KEY": "g"}), \
             mock.patch.object(mv.urllib.request, "urlopen", return_value=FakeResponse(blocked)):
            with self.assertRaises(mv.MakerError):
                mv.make_image("x", None)

    def test_missing_key_is_explained(self):
        with mock.patch.dict(os.environ, {}, clear=True):
            with self.assertRaisesRegex(mv.MakerError, "GEMINI_API_KEY"):
                mv.make_image("x", None)

    def test_subtitles_follow_scene_timing(self):
        srt = mv.build_srt(["one two three", "four"], [3.0, 2.0])
        self.assertIn("00:00:00,000 --> 00:00:02,500\none two three", srt)
        self.assertIn("00:00:03,000 --> 00:00:04,500\nfour", srt)
        self.assertEqual(mv.subtitle_chunks("a b c d e f g h i"), ["a b c d e f g h i"])
        self.assertEqual(mv.subtitle_chunks("a b c d e f g h i j"), ["a b c d e f g", "h i j"])

    def test_ass_subtitles_use_complex_shaping(self):
        ass = mv.build_ass(mv.build_srt(["यह परीक्षण {दृश्य}"], [3.0]))
        self.assertIn("Dialogue: 0,0:00:00.00,0:00:02.50,Main,,0,0,0,,यह परीक्षण (दृश्य)", ass)
        self.assertIn("Style: Main,Noto Sans Devanagari,72", ass)
        cmd = " ".join(mv.final_args(Path("/tmp/j.mp4"), Path("/tmp/s.ass"), None, Path("o.mp4")))
        self.assertIn("ass='/tmp/s.ass':shaping=complex", cmd)

    def test_scene_animation_varies(self):
        a = " ".join(mv.scene_args(Path("i.png"), Path("v.wav"), 4.0, 0, Path("o.mp4")))
        b = " ".join(mv.scene_args(Path("i.png"), Path("v.wav"), 4.0, 2, Path("o.mp4")))
        self.assertIn("zoompan=z='min(1+0.0009*on,1.18)'", a)
        self.assertIn("d=120:s=1080x1920:fps=30", a)
        self.assertIn("(iw-iw/zoom)*on/120", b)
        self.assertIn("fade=t=out:st=3.65", a)


if __name__ == "__main__":
    unittest.main()
