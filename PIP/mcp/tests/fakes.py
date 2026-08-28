from __future__ import annotations

import json
from typing import Any
from urllib.request import Request


class FakeResponse:
    def __init__(self, body: bytes, status: int = 200) -> None:
        self._body = body
        self.status = status

    def read(self) -> bytes:
        return self._body

    def __enter__(self) -> "FakeResponse":
        return self

    def __exit__(self, *args: Any) -> None:
        return None


class FakeUrlopen:
    def __init__(self, body: Any | None = None, status: int = 200) -> None:
        self.calls: list[Request] = []
        payload = body if body is not None else {"data": []}
        raw = payload if isinstance(payload, (bytes, bytearray)) else json.dumps(payload).encode("utf-8")
        self.response = FakeResponse(raw, status)

    def __call__(self, request: Request, timeout: int | None = None) -> FakeResponse:
        self.calls.append(request)
        return self.response
