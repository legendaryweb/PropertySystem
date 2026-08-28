from __future__ import annotations

import base64
import json
import unittest

from pip_mcp.client import PipClient
from pip_mcp.tools import TOOLS, call_tool, get_deals, search_properties

from fakes import FakeUrlopen


class ToolDispatchTest(unittest.TestCase):
    def test_search_properties_calls_get_search(self) -> None:
        fake = FakeUrlopen({"data": [{"address": "12 Lighthouse Crescent"}]})
        client = PipClient(token="tok", urlopen_fn=fake)

        text = search_properties(client, {"q": "Lighthouse"})

        self.assertIn("Lighthouse", text)
        self.assertEqual("GET", fake.calls[0].get_method())
        self.assertTrue(fake.calls[0].full_url.endswith("/search?q=Lighthouse"))

    def test_get_deals_calls_get_deals(self) -> None:
        fake = FakeUrlopen({"data": [{"id": 9, "stage": "discovered"}]})
        client = PipClient(token="tok", urlopen_fn=fake)

        text = get_deals(client, {})

        self.assertIn("discovered", text)
        self.assertEqual("GET", fake.calls[0].get_method())
        self.assertTrue(fake.calls[0].full_url.endswith("/deals"))

    def test_get_property_requires_id(self) -> None:
        client = PipClient(token="tok", urlopen_fn=FakeUrlopen())
        with self.assertRaises(ValueError):
            call_tool(client, "get_property", {})

    def test_ingest_listing_posts_property_listing(self) -> None:
        fake = FakeUrlopen({"data": {"type": "property_listing", "evidence_id": 4}})
        client = PipClient(token="tok", urlopen_fn=fake)

        call_tool(client, "ingest_listing", {"address": "2 Listing Lane", "listing_price": 1_250_000})

        request = fake.calls[0]
        self.assertEqual("POST", request.get_method())
        self.assertTrue(request.full_url.endswith("/ingest"))
        payload = json.loads(request.data.decode("utf-8"))
        self.assertEqual("property_listing", payload["type"])
        self.assertEqual("2 Listing Lane", payload["address"])

    def test_ingest_document_posts_multipart_file(self) -> None:
        fake = FakeUrlopen({"data": {"type": "pdf"}})
        client = PipClient(token="tok", urlopen_fn=fake)
        content = base64.b64encode(b"%PDF-1.4 fake").decode("ascii")

        call_tool(
            client,
            "ingest_document",
            {"filename": "statement.pdf", "content_base64": content},
        )

        request = fake.calls[0]
        self.assertEqual("POST", request.get_method())
        self.assertTrue(request.full_url.endswith("/ingest"))
        headers = {k.lower(): v for k, v in request.header_items()}
        self.assertIn("multipart/form-data", headers.get("content-type", ""))
        body = request.data.decode("latin-1")
        self.assertIn("statement.pdf", body)
        self.assertIn("name=\"type\"", body)

    def test_unknown_tool_raises(self) -> None:
        client = PipClient(token="tok", urlopen_fn=FakeUrlopen())
        with self.assertRaises(KeyError):
            call_tool(client, "drop_database", {})

    def test_tool_set_is_exactly_the_contract(self) -> None:
        self.assertEqual(
            {
                "search_properties",
                "get_property",
                "get_deals",
                "ingest_listing",
                "ingest_document",
            },
            set(TOOLS),
        )
