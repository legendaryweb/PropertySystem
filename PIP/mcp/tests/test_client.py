from __future__ import annotations

import os
import unittest
from pathlib import Path
from unittest.mock import patch

from pip_mcp.client import DEFAULT_BASE_URL, PipApiError, PipClient

from fakes import FakeUrlopen


class PipClientTest(unittest.TestCase):
    def test_get_hits_search_on_localhost_api(self) -> None:
        fake = FakeUrlopen({"data": [{"id": 1}]})
        client = PipClient(token="tok", urlopen_fn=fake)

        result = client.get("/search", params={"q": "Die Hoewes"})

        self.assertEqual(1, result.json()["data"][0]["id"])
        request = fake.calls[0]
        self.assertEqual("GET", request.get_method())
        self.assertEqual(
            f"{DEFAULT_BASE_URL}/search?q=Die+Hoewes",
            request.full_url,
        )
        self.assertEqual("Bearer tok", request.get_header("Authorization"))

    def test_get_deals_omits_empty_query_params(self) -> None:
        fake = FakeUrlopen({"data": []})
        client = PipClient(token="tok", urlopen_fn=fake)

        client.get("/deals", params={"stage": None, "page": ""})

        self.assertEqual(f"{DEFAULT_BASE_URL}/deals", fake.calls[0].full_url)

    def test_post_json_sends_ingest_payload(self) -> None:
        fake = FakeUrlopen({"data": {"type": "property_listing"}})
        client = PipClient(token="tok", urlopen_fn=fake)

        client.post_json("/ingest", {"type": "property_listing", "address": "1 Road"})

        request = fake.calls[0]
        self.assertEqual("POST", request.get_method())
        self.assertEqual(f"{DEFAULT_BASE_URL}/ingest", request.full_url)
        self.assertEqual(b'{"type": "property_listing", "address": "1 Road"}', request.data)

    def test_from_env_requires_token(self) -> None:
        with patch.dict(os.environ, {}, clear=True):
            with self.assertRaises(PipApiError):
                PipClient.from_env()


class NoDatabaseTest(unittest.TestCase):
    def test_production_modules_never_import_a_database_driver(self) -> None:
        root = Path(__file__).resolve().parents[1]
        forbidden = (
            "psycopg",
            "sqlalchemy",
            "sqlite3",
            "pymongo",
            "django.db",
            "psycopg2",
            "asyncpg",
        )
        for path in root.rglob("*.py"):
            if "/tests/" in str(path):
                continue
            text = path.read_text(encoding="utf-8")
            for token in forbidden:
                self.assertNotIn(token, text, f"{path} must not reference {token}")
