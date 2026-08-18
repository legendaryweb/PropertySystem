from __future__ import annotations

import ast
import unittest
from pathlib import Path


PRODUCTION_ROOT = Path(__file__).resolve().parents[1]


def _python_files() -> list[Path]:
    files = []
    for path in PRODUCTION_ROOT.rglob("*.py"):
        if "/tests/" in str(path):
            continue
        files.append(path)
    return files


class NoPublicBindTest(unittest.TestCase):
    def test_production_code_never_binds_or_listens_on_tcp(self) -> None:
        forbidden_calls = {"listen", "bind", "serve_forever"}
        forbidden_names = {
            "HTTPServer",
            "TCPServer",
            "FastAPI",
            "Flask",
            "uvicorn",
            "aiohttp",
        }
        for path in _python_files():
            tree = ast.parse(path.read_text(encoding="utf-8"), filename=str(path))
            for node in ast.walk(tree):
                if isinstance(node, ast.Call):
                    func = node.func
                    name = getattr(func, "attr", None) or getattr(func, "id", None)
                    self.assertNotIn(
                        name,
                        forbidden_calls,
                        f"{path} must not call {name}() — PIP-MCP is stdio only",
                    )
                if isinstance(node, ast.Name):
                    self.assertNotIn(
                        node.id,
                        forbidden_names,
                        f"{path} must not reference {node.id} — no public HTTP MCP",
                    )

    def test_manifest_is_stdio_without_url(self) -> None:
        manifest = (
            Path(__file__).resolve().parents[3]
            / "hermes"
            / "optional-mcps"
            / "pip"
            / "manifest.yaml"
        )
        text = manifest.read_text(encoding="utf-8")
        self.assertIn("type: stdio", text)
        self.assertNotIn("type: http", text)
        self.assertNotIn("\n  url:", text)
        self.assertNotIn("0.0.0.0", text)
