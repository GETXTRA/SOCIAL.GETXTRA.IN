import json
import os
import sys
import unittest
from pathlib import Path
from unittest import mock

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import make_video as mv  # noqa: E402

STORY = {"title": "Pyasa Kauwa", "characters": "crow: round black body #222", "moral": "Never give up",
         "scenes": [{"narration": "Ek pyasa kauwa tha.", "voice_text": "एक प्यासा कौआ था।", "image_prompt": "crow flying"},
                    {"narration": "Use ek ghada mila.", "image_prompt": "crow finds a pot"},
                    {"narration": "", "image_prompt": "skipped"}],
         "caption": "A classic story", "hashtags": ["kids", "#story", "kids", "moral story"]}


def ok(stdout):
    return mock.Mock(returncode=0, stdout=stdout, stderr="")


class MakerTest(unittest.TestCase):
    def test_parse_json_handles_fences_and_prose(self):
        self.assertEqual(mv.parse_json('```json\n{"a": 1}\n```'), {"a": 1})
        self.assertEqual(mv.parse_json('Sure! {"a": 2} hope this helps'), {"a": 2})
        with self.assertRaises(mv.MakerError):
            mv.parse_json("no json here")

    def test_validate_story(self):
        s = mv.validate_story(STORY, 6)
        self.assertEqual(len(s["scenes"]), 2)
        self.assertEqual(s["scenes"][0]["voice_text"], "एक प्यासा कौआ था।")
        self.assertEqual(s["scenes"][1]["voice_text"], "Use ek ghada mila.", "falls back to narration")
        self.assertEqual(s["hashtags"], ["#kids", "#story", "#moralstory"])

    def test_kiro_story_call(self):
        with mock.patch.dict(os.environ, {"KIRO_API_KEY": "ksk_x"}), \
             mock.patch.object(mv, "kiro_binary", return_value="/usr/bin/kiro-cli"), \
             mock.patch.object(mv.subprocess, "run", return_value=ok("\x1b[32m" + json.dumps(STORY) + "\x1b[0m")) as run:
            story = mv.write_story("crow", "hinglish", 6, "kiro")
        self.assertEqual(story["title"], "Pyasa Kauwa")
        self.assertEqual(run.call_args.args[0], ["/usr/bin/kiro-cli", "chat", "--v3", "--no-interactive", "--trust-tools="])
        self.assertIn("Devanagari", run.call_args.kwargs["input"], "hinglish asks for a Devanagari voice line")

    def test_key_is_trimmed_and_403_is_explained(self):
        denied = mock.Mock(returncode=1, stdout="", stderr='HTTP 403 {"__type":"com.amazon.kiro.runtimeservice#AccessDeniedException","message":"The bearer token included in the request is invalid."}')
        with mock.patch.dict(os.environ, {"KIRO_API_KEY": " ksk_abc\n"}), \
             mock.patch.object(mv, "kiro_binary", return_value="/usr/bin/kiro-cli"), \
             mock.patch.object(mv.subprocess, "run", return_value=denied) as run:
            with self.assertRaisesRegex(mv.MakerError, "Kiro rejected the API key"):
                mv.kiro("hi")
        self.assertEqual(run.call_args.kwargs["env"]["KIRO_API_KEY"], "ksk_abc")
        self.assertEqual(run.call_count, 1, "no retries on an invalid key")
        with mock.patch.dict(os.environ, {"KIRO_API_KEY": "sk-openai"}), mock.patch.object(mv, "kiro_binary", return_value="/usr/bin/kiro-cli"):
            with self.assertRaisesRegex(mv.MakerError, "ksk_"):
                mv.kiro("hi")

    def test_missing_kiro_key_is_explained(self):
        with mock.patch.dict(os.environ, {}, clear=True), mock.patch.object(mv, "kiro_binary", return_value="/usr/bin/kiro-cli"):
            with self.assertRaisesRegex(mv.MakerError, "KIRO_API_KEY"):
                mv.kiro("hi")

    def test_clean_svg_removes_unsafe_parts_and_forces_frame(self):
        dirty = ("Here you go:\n```svg\n<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1080 1920' onload='x()'>"
                 "<script>alert(1)</script><image href='http://evil/x.png'/><text>hi</text>"
                 "<g id='hero' onclick='y()'>" + "<circle cx='1' cy='1' r='1'/>" * 8 + "<use href='http://evil#a'/><use href='#a'/></g>"
                 "<rect width='1' height='1' style='fill:url(http://evil/a)'/></svg>\n```")
        svg = mv.clean_svg(dirty)
        for bad in ("script", "<image", "<text", "onload", "onclick", "http://evil"):
            self.assertNotIn(bad, svg)
        self.assertIn('href="#a"', svg)
        self.assertIn('width="1080"', svg)
        self.assertIn('preserveAspectRatio="xMidYMid slice"', svg)
        with self.assertRaisesRegex(mv.MakerError, "too simple"):
            mv.clean_svg("<svg xmlns='http://www.w3.org/2000/svg'><rect/></svg>")
        with self.assertRaisesRegex(mv.MakerError, "no <svg>"):
            mv.clean_svg("sorry")
        self.assertGreater(len(mv.clean_svg(mv.SAMPLE_SVG)), 500)

    def test_draw_scene_retries_and_reuses_first_drawing(self):
        good = mv.SAMPLE_SVG
        with mock.patch.dict(os.environ, {"KIRO_API_KEY": "ksk_x"}), \
             mock.patch.object(mv, "kiro_binary", return_value="/usr/bin/kiro-cli"), \
             mock.patch.object(mv.subprocess, "run", side_effect=[ok("I cannot draw"), ok(good)]) as run:
            svg = mv.draw_scene(mv.validate_story(STORY, 6), mv.validate_story(STORY, 6)["scenes"][1], 1, "flat", "<svg>REF</svg>")
        self.assertIn("<svg", svg)
        second = run.call_args_list[1].kwargs["input"]
        self.assertIn("previous answer was rejected", second)
        self.assertIn("<svg>REF</svg>", second)
        self.assertIn('viewBox="0 0 1080 1920"', second)

    def test_piper_voice_choice(self):
        self.assertTrue(mv.PIPER_VOICES[("hindi", "female")].endswith("hi_IN-priyamvada-medium"))
        with mock.patch.object(mv.urllib.request, "urlretrieve") as get:
            m = mv.piper_model("hinglish", "male", Path("/tmp/pv-test"))
        self.assertEqual(m.name, "hi_IN-pratham-medium.onnx")
        self.assertTrue(get.call_args_list[0].args[0].startswith(mv.PIPER_BASE + "hi/hi_IN/pratham/medium/hi_IN-pratham-medium.onnx"))

    def test_subtitles(self):
        srt = mv.build_srt(["one two three", "four"], [3.0, 2.0])
        self.assertIn("00:00:00,000 --> 00:00:02,500\none two three", srt)
        self.assertIn("00:00:03,000 --> 00:00:04,500\nfour", srt)
        self.assertEqual(mv.subtitle_chunks("a b c d e f g h i"), ["a b c d e f g h i"])
        self.assertEqual(mv.subtitle_chunks("a b c d e f g h i j"), ["a b c d e f g", "h i j"])
        ass = mv.build_ass(srt)
        self.assertIn("Dialogue: 0,0:00:00.00,0:00:02.50,Main,,0,0,0,,one two three", ass)
        self.assertIn("ass='/tmp/s.ass':shaping=complex", " ".join(mv.final_args(Path("/tmp/j.mp4"), Path("/tmp/s.ass"), None, Path("o.mp4"))))

    def test_scene_animation_varies(self):
        a = " ".join(mv.scene_args(Path("i.png"), Path("v.wav"), 4.0, 0, Path("o.mp4")))
        b = " ".join(mv.scene_args(Path("i.png"), Path("v.wav"), 4.0, 2, Path("o.mp4")))
        self.assertIn("zoompan=z='min(1+0.0009*on,1.18)'", a)
        self.assertIn("(iw-iw/zoom)*on/120", b)


if __name__ == "__main__":
    unittest.main()
