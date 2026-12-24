"""Offline release invariants. No SSH, production boot or database access."""
import pathlib
import subprocess
import tempfile
import unittest

ROOT = pathlib.Path(__file__).resolve().parents[1]
WORKFLOW = ROOT / ".github/workflows/deploy-production.yml"
SERVER = ROOT / "scripts/production-release.sh"


class ReleaseTest(unittest.TestCase):
    def test_push_lock_sequence_and_protections(self):
        workflow = WORKFLOW.read_text()
        script = SERVER.read_text()
        for gate in ("branches: [main]", "group: artisan-production", "cancel-in-progress: false",
                     "git rev-parse HEAD", "git rev-parse origin/main", "StrictHostKeyChecking=yes",
                     "flock -n", "npm test", "php artisan test", "GH_TOKEN:"):
            self.assertIn(gate, workflow)
        for forbidden in ("--delete", "db:seed", "migrate:fresh", "migrate:rollback", "queue:restart",
                          "queue:work", "workflow_dispatch", "migrate --force"):
            self.assertNotIn(forbidden, workflow + script)
        for excluded in (".env*", "/storage/", "/public/storage", "/public/uploads/", "/public/media/"):
            self.assertIn("--exclude='"+excluded+"'", script)
        steps = ["verify preflight", "php artisan down", "verify snapshot", "php artisan migrate --realpath",
                 "rsync -r", "ready 2>/dev/null", "cd \"$web\"", "mv -f", "verify verify", "php artisan up"]
        positions = [script.index(step) for step in steps]
        self.assertEqual(positions, sorted(positions))
        self.assertEqual(script.count("php artisan migrate "), 1)
        self.assertIn('--path="$bundle/backend/database/migrations/$attempt"', script)
        self.assertIn("|| fail", script[script.index("evidence=$("):].splitlines()[0])
        self.assertFalse(any((WORKFLOW.parent / f"deploy-{name}.yml").exists() for name in ("backend", "frontend")))

    def test_recovery_refusal(self):
        # Exercise the real shell gate in a temporary directory, without running the release.
        source = SERVER.read_text()
        check = source[source.index("verify() {"):source.index("bash release-guard.sh")]
        with tempfile.TemporaryDirectory() as tmp:
            hook = pathlib.Path(tmp) / "hook"
            for reply, ok in [("exit 1", False), ("echo VERIFIED; exit 1", False),
                              ("echo stale", False), ("echo VERIFIED", True)]:
                hook.write_text("#!/bin/sh\n"+reply+"\n")
                hook.chmod(0o700)
                result = subprocess.run(["bash", "-c",
                    'set -eu; gate=./hook; revision=fixture; bundle=$PWD; fail() { exit 1; }\n'
                    +'timeout() { shift; "$@"; }\n'+check+"verify preflight"], cwd=tmp, capture_output=True)
                self.assertEqual(result.returncode == 0, ok)


if __name__ == "__main__":
    unittest.main()
