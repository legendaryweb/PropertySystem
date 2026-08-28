"""Narrow MCP tool set (D §11.1). Each tool is one HTTP call to PIP."""

from __future__ import annotations

import base64
import binascii
import json
from typing import Any, Callable

from pip_mcp.client import PipApiError, PipClient

ToolHandler = Callable[[PipClient, dict[str, Any]], str]


def _dump(value: Any) -> str:
    return json.dumps(value, indent=2, default=str)


def search_properties(client: PipClient, arguments: dict[str, Any]) -> str:
    q = arguments.get("q")
    if not q:
        raise ValueError("q is required")
    response = client.get(
        "/search",
        params={
            "q": q,
            "entity_type": arguments.get("entity_type"),
            "limit": arguments.get("limit"),
        },
    )
    return _dump(response.json())


def get_property(client: PipClient, arguments: dict[str, Any]) -> str:
    property_id = arguments.get("id")
    if property_id is None:
        raise ValueError("id is required")
    response = client.get(f"/properties/{property_id}")
    return _dump(response.json())


def get_deals(client: PipClient, arguments: dict[str, Any]) -> str:
    response = client.get(
        "/deals",
        params={
            "stage": arguments.get("stage"),
            "page": arguments.get("page"),
            "per_page": arguments.get("per_page"),
        },
    )
    return _dump(response.json())


def ingest_listing(client: PipClient, arguments: dict[str, Any]) -> str:
    if not arguments.get("address"):
        raise ValueError("address is required")
    payload = {"type": "property_listing", **arguments}
    response = client.post_json("/ingest", payload)
    return _dump(response.json())


def ingest_document(client: PipClient, arguments: dict[str, Any]) -> str:
    filename = arguments.get("filename")
    content_b64 = arguments.get("content_base64")
    if not filename or not content_b64:
        raise ValueError("filename and content_base64 are required")
    try:
        content = base64.b64decode(content_b64, validate=True)
    except (ValueError, binascii.Error) as exc:
        raise ValueError("content_base64 is not valid base64") from exc

    fields = {"type": arguments.get("type", "pdf")}
    for key in ("document_type", "entity_type", "entity_id", "source"):
        if arguments.get(key) is not None:
            fields[key] = str(arguments[key])

    mime = arguments.get("mime_type", "application/pdf")
    response = client.post_multipart(
        "/ingest",
        fields=fields,
        files={"file": (filename, content, mime)},
    )
    return _dump(response.json())


TOOLS: dict[str, ToolHandler] = {
    "search_properties": search_properties,
    "get_property": get_property,
    "get_deals": get_deals,
    "ingest_listing": ingest_listing,
    "ingest_document": ingest_document,
}

TOOL_SCHEMAS: list[dict[str, Any]] = [
    {
        "name": "search_properties",
        "description": "Search PIP properties and related entities. Calls GET /api/v1/search.",
        "inputSchema": {
            "type": "object",
            "properties": {
                "q": {"type": "string", "description": "Search query"},
                "entity_type": {"type": "string", "description": "Optional entity type filter"},
                "limit": {"type": "integer", "minimum": 1, "maximum": 100},
            },
            "required": ["q"],
        },
    },
    {
        "name": "get_property",
        "description": "Fetch one PIP property by id. Calls GET /api/v1/properties/{id}.",
        "inputSchema": {
            "type": "object",
            "properties": {
                "id": {"type": "integer", "description": "Property id"},
            },
            "required": ["id"],
        },
    },
    {
        "name": "get_deals",
        "description": "List PIP deals. Calls GET /api/v1/deals.",
        "inputSchema": {
            "type": "object",
            "properties": {
                "stage": {"type": "string"},
                "page": {"type": "integer", "minimum": 1},
                "per_page": {"type": "integer", "minimum": 1, "maximum": 100},
            },
        },
    },
    {
        "name": "ingest_listing",
        "description": (
            "File a listing into PIP via POST /api/v1/ingest. "
            "PIP stores Hermes output as Evidence (source_type=hermes) plus an unverified KnowledgeFact; "
            "it never writes listing_price onto properties."
        ),
        "inputSchema": {
            "type": "object",
            "properties": {
                "address": {"type": "string"},
                "listing_price": {"type": "number"},
                "description": {"type": "string"},
                "url": {"type": "string"},
                "external_source": {"type": "string"},
                "external_id": {"type": "string"},
                "erf_number": {"type": "string"},
                "unit_number": {"type": "string"},
                "bedrooms": {"type": "number"},
                "bathrooms": {"type": "number"},
                "source": {"type": "string"},
            },
            "required": ["address"],
        },
    },
    {
        "name": "ingest_document",
        "description": (
            "Ingest a document into PIP via POST /api/v1/ingest. "
            "PIP stores it as Evidence (source_type=hermes) plus an unverified KnowledgeFact."
        ),
        "inputSchema": {
            "type": "object",
            "properties": {
                "filename": {"type": "string"},
                "content_base64": {"type": "string", "description": "Raw file bytes, base64-encoded"},
                "type": {"type": "string", "enum": ["pdf", "document"], "default": "pdf"},
                "document_type": {"type": "string"},
                "mime_type": {"type": "string"},
                "entity_type": {"type": "string"},
                "entity_id": {"type": "integer"},
            },
            "required": ["filename", "content_base64"],
        },
    },
]


def call_tool(client: PipClient, name: str, arguments: dict[str, Any] | None) -> str:
    handler = TOOLS.get(name)
    if handler is None:
        raise KeyError(name)
    try:
        return handler(client, arguments or {})
    except PipApiError as exc:
        detail = exc.body or str(exc)
        raise RuntimeError(f"{name} failed: {detail}") from exc
