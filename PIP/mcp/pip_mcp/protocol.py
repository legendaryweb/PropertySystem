"""Minimal newline-delimited JSON-RPC MCP protocol (stdio, no TCP)."""

from __future__ import annotations

import json
import sys
from typing import Any, TextIO

from pip_mcp import __version__
from pip_mcp.client import PipClient
from pip_mcp.tools import TOOL_SCHEMAS, call_tool

PROTOCOL_VERSION = "2024-11-05"
SERVER_NAME = "pip"


class McpServer:
    def __init__(self, client: PipClient) -> None:
        self.client = client

    def handle(self, message: dict[str, Any]) -> dict[str, Any] | None:
        method = message.get("method")
        msg_id = message.get("id")
        params = message.get("params") or {}

        if method is None:
            return self._error(msg_id, -32600, "Invalid Request")

        if method == "initialize":
            return self._result(
                msg_id,
                {
                    "protocolVersion": PROTOCOL_VERSION,
                    "capabilities": {"tools": {}},
                    "serverInfo": {"name": SERVER_NAME, "version": __version__},
                },
            )

        if method == "notifications/initialized" or method.startswith("notifications/"):
            return None

        if method == "ping":
            return self._result(msg_id, {})

        if method == "tools/list":
            return self._result(msg_id, {"tools": TOOL_SCHEMAS})

        if method == "tools/call":
            name = params.get("name")
            arguments = params.get("arguments") or {}
            if not name:
                return self._error(msg_id, -32602, "Missing tool name")
            try:
                text = call_tool(self.client, name, arguments)
            except KeyError:
                return self._error(msg_id, -32601, f"Unknown tool: {name}")
            except (ValueError, RuntimeError) as exc:
                return self._result(
                    msg_id,
                    {
                        "content": [{"type": "text", "text": str(exc)}],
                        "isError": True,
                    },
                )
            return self._result(
                msg_id,
                {
                    "content": [{"type": "text", "text": text}],
                    "isError": False,
                },
            )

        if msg_id is None:
            return None
        return self._error(msg_id, -32601, f"Method not found: {method}")

    @staticmethod
    def _result(msg_id: Any, result: Any) -> dict[str, Any]:
        return {"jsonrpc": "2.0", "id": msg_id, "result": result}

    @staticmethod
    def _error(msg_id: Any, code: int, message: str) -> dict[str, Any]:
        return {"jsonrpc": "2.0", "id": msg_id, "error": {"code": code, "message": message}}


def run_stdio(
    client: PipClient | None = None,
    stdin: TextIO | None = None,
    stdout: TextIO | None = None,
) -> None:
    server = McpServer(client or PipClient.from_env())
    infile = stdin or sys.stdin
    outfile = stdout or sys.stdout
    for raw in infile:
        line = raw.strip()
        if not line:
            continue
        try:
            message = json.loads(line)
        except json.JSONDecodeError:
            continue
        reply = server.handle(message)
        if reply is None:
            continue
        outfile.write(json.dumps(reply, separators=(",", ":")) + "\n")
        outfile.flush()
