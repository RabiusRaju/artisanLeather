"""Local-only Caddy configuration regression checks, no runtime API calls."""
import copy
import json
from pathlib import Path
import runpy
import subprocess
import unittest

candidate = runpy.run_path(str(Path(__file__).with_name("production-legal-candidate.py")))


class RouteReview(unittest.TestCase):
    def setUp(self):
        self.active = json.loads(subprocess.check_output(
            ["caddy", "adapt", "--adapter", "caddyfile", "--config", "-"],
            input=b"artisanleatherom.com {\n root * /tmp\n route {\n try_files {path} /index.html\n file_server\n }\n}\n",
            stderr=subprocess.DEVNULL))

    def test_minimal_diff(self):
        merged = copy.deepcopy(self.active)
        candidate["insert"](merged)
        subprocess.run(["caddy", "validate", "--config", "-"], input=json.dumps(merged).encode(),
                       check=True, capture_output=True)
        nested = candidate["select"](merged)[0]["handle"][-1]["routes"]
        new = nested.pop(0)
        self.assertEqual(set(new["match"][0]["path"]), {
            "/privacy", "/terms", "/returns", "/privacy/", "/terms/", "/returns/"})
        self.assertEqual(merged, self.active)

    def test_reject_shadowing(self):
        for shadow in [{"group": "fixture"}, {"terminal": True},
                       {"match": [{"path": ["/terms"]}]},
                       {"match": [{"path": ["/api/*"]}, {"path": ["/privacy"]}]},
                       {"match": [{"path": ["/api/*"]}], "handle": [{"handler": "authentication"}]},
                       {"handle": [{"handler": "unknown"}]}]:
            config = copy.deepcopy(self.active)
            candidate["select"](config).insert(0, {"handle": [{"handler": "headers"}], **shadow})
            with self.assertRaises(ValueError):
                candidate["insert"](config)


if __name__ == "__main__":
    unittest.main()
