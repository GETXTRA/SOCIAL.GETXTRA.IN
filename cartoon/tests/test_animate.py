import math
import struct
import sys
import tempfile
import unittest
import wave
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import animate  # noqa: E402
import make_video as mv  # noqa: E402


def transform(svg: str, cls: str) -> str:
    import re
    m = re.search(r'<g[^>]*class="' + cls + r'"[^>]*>', svg)
    return re.search(r'transform="([^"]*)"', m.group(0)).group(1) if m and "transform" in m.group(0) else ""


class AnimateTest(unittest.TestCase):
    def setUp(self):
        self.rig = animate.Rig(mv.clean_svg(mv.SAMPLE_SVG))

    def test_rig_finds_character_parts(self):
        self.assertEqual([c.id for c in self.rig.chars], ["crow"])
        crow = self.rig.chars[0]
        for part in ("eyes", "mouth", "mouth-open", "arm-left", "arm-right", "leg-left", "leg-right", "head"):
            self.assertTrue(crow.each(part), part)
        self.assertEqual((crow.body.px, crow.body.py), (540.0, 1440.0))
        self.assertEqual(len(self.rig.clouds), 2)
        self.assertEqual(len(self.rig.sway), 1)

    def test_walk_moves_legs_and_enters_from_left(self):
        plan = {"crow": {"action": "walk", "move": "enter_left"}}
        a = self.rig.frame(0.1, 4, plan, None, 0)
        b = self.rig.frame(0.25, 4, plan, None, 0)
        self.assertNotEqual(transform(a, "leg-left"), transform(b, "leg-left"))
        import re
        dx0 = float(re.search(r'id="char-crow"[^>]*transform="translate\((-?[\d.]+)', a).group(1))
        dx1 = float(re.search(r'id="char-crow"[^>]*transform="translate\((-?[\d.]+)', self.rig.frame(3.9, 4, plan, None, 0)).group(1))
        self.assertLess(dx0, -400)
        self.assertGreater(dx1, -5)

    def test_lip_sync_and_blink(self):
        loud = self.rig.frame(1.0, 4, {"crow": {"action": "talk"}}, "crow", 0.9)
        quiet = self.rig.frame(1.0, 4, {"crow": {"action": "talk"}}, "crow", 0.0)
        self.assertIn('class="mouth-open" display="inline"', loud)
        self.assertIn('class="mouth-open" display="none"', quiet)
        blink = self.rig.frame(0.05, 4, {}, None, 0)
        self.assertIn("scale(1.000 0.100)", transform(blink, "eyes"))

    def test_listener_nods_and_speaker_gestures(self):
        svg = mv.clean_svg(mv.SAMPLE_SVG.replace("</svg>", '<g id="char-b"><circle cx="200" cy="1300" r="80"/><g class="head" data-pivot="200 1250"><circle cx="200" cy="1200" r="50"/></g></g></svg>'))
        rig = animate.Rig(svg)
        frames = [rig.frame(t / 24, 4, {"crow": {"action": "idle"}, "b": {"action": "idle"}}, "crow", 0.8) for t in range(0, 24, 3)]
        heads = {transform(f, "head") for f in frames}
        arms = {transform(f, "arm-right") for f in frames}
        self.assertGreater(len(heads), 2, "heads move while talking/listening")
        self.assertGreater(len(arms), 2, "speaker gestures")

    def test_rig_without_parts_still_animates(self):
        svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1080 1920"><g id="char-a"><circle cx="500" cy="1300" r="100"/></g></svg>'
        rig = animate.Rig(svg)
        self.assertEqual((rig.chars[0].body.px, rig.chars[0].body.py), (500.0, 1400.0), "pivot from bounding box")
        self.assertIn("translate(", rig.frame(0.3, 2, {"a": {"action": "jump"}}, None, 0))

    def test_loudness_from_wav(self):
        with tempfile.TemporaryDirectory() as d:
            p = Path(d) / "v.wav"
            with wave.open(str(p), "w") as w:
                w.setnchannels(1)
                w.setsampwidth(2)
                w.setframerate(24000)
                w.writeframes(b"".join(struct.pack("<h", int(12000 * math.sin(i / 5)) if i < 12000 else 0) for i in range(24000)))
            levels = animate.loudness(p, 24, 24)
        self.assertGreater(levels[3], 0.9)
        self.assertEqual(levels[20], 0.0)


if __name__ == "__main__":
    unittest.main()
