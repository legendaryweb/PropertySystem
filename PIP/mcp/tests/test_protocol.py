from __future__ import annotations

import json
import unittest

from pip_mcp.client import PipClient
from pip_mcp.protocol import McpServer

from fakes import FakeUrlopen


class ProtocolTest(unittest.TestCase):
    def setUp(self) -> None:
        self.fake = FakeUrlopen({"data": [{"id": 1}]})
        self.server = McpServer(PipClient(token="tok", urlopen_fn=self.fake))

    def test_initialize_advertises_tools_and_no_http_transport(self) -> None:
        reply = self.server.handle(
            {"jsonrpc": "2.0", "id": 1, "method": "initialize", "params": {}}
        )
        self.assertEqual("pip", reply["result"]["serverInfo"]["name"])
        self.assertIn("tools", reply["result"]["capabilities"])

    def test_tools_list_includes_search_and_deals(self) -> None:
        reply = self.server.handle({"jsonrpc": "2.0", "id": 2, "method": "tools/list"})
        names = {tool["name"] for tool in reply["result"]["tools"]}
        self.assertIn("search_properties", names)
        self.assertIn("get_deals", names)
        self.assertEqual(5, len(names))

    def test_tools_call_search_properties(self) -> None:
        reply = self.server.handle(
            {
                "jsonrpc": "2.0",
                "id": 3,
                "method": "tools/call",
                "params": {"name": "search_properties", "arguments": {"q": "Centurion"}},
            }
        )
        self.assertFalse(reply["result"]["isError"])
        self.assertIn("/search?q=Centurion", self.fake.calls[0].full_url)
        payload = json.loads(reply["result"]["content"][0]["text"])
        self.assertEqual(1, payload["data"][0]["id"])

    def test_tools_call_get_deals(self) -> None:
        reply = self.server.handle(
            {
                "jsonrpc": "2.0",
                "id": 4,
                "method": "tools/call",
                "params": {"name": "get_deals", "arguments": {}},
            }
        )
        self.assertFalse(reply["result"]["isError"])
        self.assertTrue(self.fake.calls[0].full_url.endswith("/deals"))

    def test_initialized_notification_has_no_reply(self) -> None:
        self.assertIsNone(
            self.server.handle({"jsonrpc": "2.0", "method": "notifications/initialized"})
        )
