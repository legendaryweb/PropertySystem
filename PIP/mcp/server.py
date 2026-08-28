#!/usr/bin/env python3
"""Stdio entrypoint for the PIP-MCP server. Listens on no TCP port."""

from __future__ import annotations

import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

from pip_mcp.protocol import run_stdio  # noqa: E402


def main() -> None:
    run_stdio()


if __name__ == "__main__":
    main()
