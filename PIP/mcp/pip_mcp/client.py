"""HTTP client for PIP /api/v1. No database access."""

from __future__ import annotations

import json
import os
import uuid
from dataclasses import dataclass
from typing import Any, Callable, Mapping
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode
from urllib.request import Request, urlopen

UrlOpen = Callable[..., Any]

DEFAULT_BASE_URL = "http://127.0.0.1/api/v1"
DEFAULT_TIMEOUT = 30


class PipApiError(Exception):
    def __init__(self, message: str, status: int | None = None, body: str = "") -> None:
        super().__init__(message)
        self.status = status
        self.body = body


@dataclass(frozen=True)
class PipResponse:
    status: int
    body: str

    def json(self) -> Any:
        if not self.body:
            return None
        return json.loads(self.body)


class PipClient:
    """Bearer-token HTTP client. GET/POST only — never a direct DB handle."""

    def __init__(
        self,
        base_url: str = DEFAULT_BASE_URL,
        token: str = "",
        timeout: int = DEFAULT_TIMEOUT,
        urlopen_fn: UrlOpen | None = None,
    ) -> None:
        self.base_url = base_url.rstrip("/")
        self.token = token
        self.timeout = timeout
        self._urlopen = urlopen_fn or urlopen

    @classmethod
    def from_env(cls) -> "PipClient":
        token = os.environ.get("PIP_TOKEN", "").strip()
        if not token:
            raise PipApiError("PIP_TOKEN is not set. Issue one with: php artisan service:token hermes")
        timeout = int(os.environ.get("PIP_TIMEOUT", str(DEFAULT_TIMEOUT)))
        return cls(
            base_url=os.environ.get("PIP_API_BASE", DEFAULT_BASE_URL),
            token=token,
            timeout=timeout,
        )

    def get(self, path: str, params: Mapping[str, Any] | None = None) -> PipResponse:
        url = self._url(path, params)
        return self._request("GET", url)

    def post_json(self, path: str, payload: Mapping[str, Any]) -> PipResponse:
        url = self._url(path)
        body = json.dumps(payload).encode("utf-8")
        return self._request("POST", url, body=body, content_type="application/json")

    def post_multipart(
        self,
        path: str,
        fields: Mapping[str, str],
        files: Mapping[str, tuple[str, bytes, str]],
    ) -> PipResponse:
        url = self._url(path)
        boundary = uuid.uuid4().hex
        chunks: list[bytes] = []
        for name, value in fields.items():
            chunks.append(
                (
                    f"--{boundary}\r\n"
                    f'Content-Disposition: form-data; name="{name}"\r\n\r\n'
                    f"{value}\r\n"
                ).encode("utf-8")
            )
        for name, (filename, content, mime) in files.items():
            chunks.append(
                (
                    f"--{boundary}\r\n"
                    f'Content-Disposition: form-data; name="{name}"; filename="{filename}"\r\n'
                    f"Content-Type: {mime}\r\n\r\n"
                ).encode("utf-8")
            )
            chunks.append(content)
            chunks.append(b"\r\n")
        chunks.append(f"--{boundary}--\r\n".encode("utf-8"))
        return self._request(
            "POST",
            url,
            body=b"".join(chunks),
            content_type=f"multipart/form-data; boundary={boundary}",
        )

    def _url(self, path: str, params: Mapping[str, Any] | None = None) -> str:
        path = path if path.startswith("/") else f"/{path}"
        url = f"{self.base_url}{path}"
        if params:
            filtered = {k: v for k, v in params.items() if v is not None and v != ""}
            if filtered:
                url = f"{url}?{urlencode(filtered)}"
        return url

    def _request(
        self,
        method: str,
        url: str,
        body: bytes | None = None,
        content_type: str | None = None,
    ) -> PipResponse:
        headers = {
            "Accept": "application/json",
            "Authorization": f"Bearer {self.token}",
        }
        if content_type is not None:
            headers["Content-Type"] = content_type
        request = Request(url, data=body, headers=headers, method=method)
        try:
            with self._urlopen(request, timeout=self.timeout) as response:
                raw = response.read()
                status = getattr(response, "status", 200)
                text = raw.decode("utf-8") if raw else ""
                return PipResponse(status=int(status), body=text)
        except HTTPError as exc:
            err_body = exc.read().decode("utf-8", errors="replace") if exc.fp else ""
            raise PipApiError(
                f"PIP {method} {url} failed with HTTP {exc.code}",
                status=exc.code,
                body=err_body,
            ) from exc
        except URLError as exc:
            raise PipApiError(f"PIP {method} {url} unreachable: {exc.reason}") from exc
