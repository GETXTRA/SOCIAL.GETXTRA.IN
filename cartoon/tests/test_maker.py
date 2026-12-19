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

    def test_subtitles_karaoke_and_titles(self):
        starts = mv.starts_for([3.0, 2.0, 4.0])
        self.assertEqual(starts, [0.0, 2.6, 4.2])
        lines = mv.timed_chunks(["", "one two three", "four"], starts, [3.0, 2.0, 4.0])
        self.assertEqual(lines[0][2], "one two three")
        self.assertAlmostEqual(lines[0][0], 2.6)
        self.assertIn("00:00:02,600 --> 00:00:04,000\none two three", mv.build_srt(lines))
        ass = mv.build_ass(lines, [(0.1, 2.8, "Title", "प्यासा {कौआ}")])
        self.assertIn("Main,,0,0,0,,{\\k", ass)
        self.assertIn("Title,,0,0,0,,{\\fad(300,300)}प्यासा (कौआ)", ass)
        self.assertEqual(mv.subtitle_chunks("a b c d e f g h i"), ["a b c d e f g h i"])
        self.assertEqual(mv.subtitle_chunks("a b c d e f g h i j"), ["a b c d e f g", "h i j"])

    def test_final_join_uses_transitions(self):
        cmd = " ".join(mv.final_args([Path("a.mp4"), Path("b.mp4"), Path("c.mp4")], [3.0, 2.0, 4.0], Path("/tmp/s.ass"), None, Path("o.mp4")))
        self.assertIn("xfade=transition=fade:duration=0.4:offset=2.60", cmd)
        self.assertIn("xfade=transition=slideleft:duration=0.4:offset=4.20", cmd)
        self.assertIn("acrossfade=d=0.4", cmd)
        self.assertIn("ass='/tmp/s.ass':shaping=complex", cmd)

    def test_story_cast_speakers_and_actions(self):
        s = mv.validate_story({"title": "t", "cast": [{"id": "Chiku", "name": "Chiku", "gender": "male", "design": "white bunny"}, {"id": "bad id!"}],
                               "scenes": [{"speaker": "chiku", "narration": "Hi!", "image_prompt": "x", "actions": [{"character": "chiku", "action": "idle"}, {"character": "ghost", "action": "fly"}]},
                                          {"speaker": "someone", "narration": "Then...", "image_prompt": "y", "actions": [{"character": "chiku", "action": "teleport", "move": "enter_left"}]}]}, 6)
        self.assertEqual([c["id"] for c in s["cast"]], ["chiku"])
        self.assertEqual(s["scenes"][0]["actions"], {"chiku": {"action": "idle", "move": "none"}})
        self.assertEqual(s["scenes"][0]["lines"], [{"speaker": "chiku", "text": "Hi!", "voice_text": "Hi!", "emotion": "happy", "listener_emotion": "neutral"}],
                         "old single-line format still works")
        self.assertEqual(s["scenes"][1]["speaker"], "narrator")
        self.assertEqual(s["scenes"][1]["actions"]["chiku"], {"action": "idle", "move": "enter_left"})
        self.assertIn("chiku (Chiku): white bunny", s["characters"])

    def test_conversation_lines(self):
        s = mv.validate_story({"cast": [{"id": "a", "gender": "female"}, {"id": "b", "gender": "male"}],
                               "scenes": [{"image_prompt": "x", "actions": [{"character": "a", "action": "wave"}],
                                           "lines": [{"speaker": "a", "text": "Kaise ho?", "voice_text": "कैसे हो?"}, {"speaker": "b", "text": "Main theek hoon!"},
                                                     {"speaker": "x", "text": "Narrator here"}, {"speaker": "a", "text": ""}]},
                                          {"image_prompt": "y", "lines": [{"speaker": "narrator", "text": "The end."}]}]}, 6)
        sc = s["scenes"][0]
        self.assertEqual([ln["speaker"] for ln in sc["lines"]], ["a", "b", "narrator"])
        self.assertEqual(sc["lines"][0]["voice_text"], "कैसे हो?")
        self.assertEqual(sc["actions"]["b"], {"action": "talk", "move": "none"}, "a speaker is put on screen")
        self.assertEqual(sc["actions"]["a"]["action"], "wave")
        self.assertIn("TALK TO EACH OTHER", mv.story_prompt("t", "hindi", 5))

    def test_svg_prompt_asks_for_rig(self):
        st = mv.validate_story(STORY, 6)
        p = mv.svg_prompt(st, st["scenes"][0], 0, "flat", None)
        for word in ('<g id="char-ID"', "arm-left", "mouth-open", "data-pivot", '<g class="sway"', "all main characters"):
            self.assertIn(word, p)


class UpgradeTest(unittest.TestCase):
    def test_emotions_sfx_ambience_music_are_validated(self):
        s = mv.validate_story({"music": "funny", "cast": [{"id": "a"}],
                               "scenes": [{"image_prompt": "x", "ambience": "birds", "sfx": [{"sound": "boing", "line": 5}, {"sound": "laser"}],
                                           "lines": [{"speaker": "a", "text": "Wow!", "emotion": "surprised", "listener_emotion": "furious"}]},
                                          {"image_prompt": "y", "ambience": "lava", "lines": [{"speaker": "narrator", "text": "End"}]}]}, 6)
        self.assertEqual(s["music"], "funny")
        sc = s["scenes"][0]
        self.assertEqual((sc["ambience"], sc["sfx"]), ("birds", [{"sound": "boing", "line": 0}]))
        self.assertEqual((sc["lines"][0]["emotion"], sc["lines"][0]["listener_emotion"]), ("surprised", "neutral"))
        self.assertEqual(s["scenes"][1]["ambience"], "none")
        p = mv.story_prompt("t", "hindi", 4)
        for word in ('"emotion"', "laughing", '"ambience"', "boing", '"music"'):
            self.assertIn(word, p)

    def test_emotion_track(self):
        segs = [{"start": 0.0, "end": 1.0, "speaker": "a", "emotion": "sad", "listener_emotion": "worried"},
                {"start": 1.3, "end": 2.0, "speaker": "b", "emotion": "happy", "listener_emotion": "laughing"}]
        feel = mv.emotion_track(segs, ["a", "b"])
        self.assertEqual(feel(0.5), {"a": "sad", "b": "worried"})
        self.assertEqual(feel(1.5), {"a": "laughing", "b": "happy"})

    def test_mascot_save_and_place_keeps_the_same_character(self):
        import tempfile
        svg = mv.clean_svg(mv.SAMPLE_SVG)
        story = mv.validate_story({"cast": [{"id": "crow", "name": "Kalu", "gender": "male", "design": "black crow"}],
                                   "scenes": [{"image_prompt": "x", "lines": [{"speaker": "crow", "text": "Hi"}]}] * 2}, 2)
        with tempfile.TemporaryDirectory() as d:
            self.assertEqual(mv.save_characters([svg], story, Path(d)), ["crow"])
            rig = (Path(d) / "crow.svg").read_text()
            self.assertIn('id="m-crow-body"', rig)
            self.assertIn("url(#m-crow-body)", rig)
            self.assertNotIn('id="sky"', rig, "only the gradients the character uses")
            mascots = mv.load_mascots("crow", Path(d))
            with self.assertRaisesRegex(mv.MakerError, "not found"):
                mv.load_mascots("ghost", Path(d))
        self.assertEqual(mascots["crow"]["name"], "Kalu")

        background = mv.clean_svg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1080 1920">' + '<rect width="10" height="10"/>' * 8
                                  + '<g id="char-crow" data-pivot="300 1400" data-scale="0.8"/></svg>')
        placed = mv.place_mascots(background, mascots)
        import animate
        r = animate.Rig(placed)
        self.assertEqual([c.id for c in r.chars], ["crow"])
        self.assertEqual((r.chars[0].body.px, r.chars[0].body.py), (300.0, 1400.0))
        self.assertTrue(r.chars[0].each("arm-right") and r.chars[0].each("mouth-open"))
        self.assertIn("translate(300.0 1400.0) scale(0.800) translate(-540.0 -1440.0)", placed)
        self.assertIn('id="m-crow-body"', placed)
        # placeholder forgotten by Kiro: the character is still added
        self.assertIn('id="char-crow"', mv.place_mascots(mv.clean_svg('<svg xmlns="http://www.w3.org/2000/svg">' + "<rect/>" * 8 + "</svg>"), mascots))

        st = mv.validate_story({"cast": [{"id": "crow", "design": "something else"}, {"id": "mouse", "name": "Mini"}],
                                "scenes": [{"image_prompt": "x", "lines": [{"speaker": "crow", "text": "Hi"}]}] * 2}, 2, list(mascots.values()))
        self.assertEqual([c["id"] for c in st["cast"]], ["crow", "mouse"])
        self.assertEqual(st["cast"][0]["design"], "black crow", "saved design wins")
        self.assertIn("FIXED", mv.story_prompt("t", "hindi", 3, list(mascots.values())))
        self.assertIn("Do NOT draw these ready-made characters: crow", mv.svg_prompt(st, st["scenes"][0], 0, "flat", None, {"crow"}))


if __name__ == "__main__":
    unittest.main()
