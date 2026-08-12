# Contabo Bare-Metal Deployment

Production PIP runs on Contabo VPS (169.58.168.18) as bare-metal Ubuntu: PHP/Postgres/Redis/nginx via apt/systemd, no Docker. Co-resident with Hermes.

## Critical: SPA Cache Headers

After frontend deploys, browsers can cache `index.html` (especially for URL `/`) that still points at a deleted hashed `/assets/index-XXXX.js` → **permanent blank page**. Hashed assets are fine with long cache; the HTML shell must not be cached.

### nginx Configuration

The following configuration is **already applied** on the live server. This documents the required setup:

```nginx
# Root location — must serve index.html with no-cache
location = / {
    add_header Cache-Control "no-cache, no-store, must-revalidate" always;
    add_header Pragma "no-cache" always;
    add_header Expires "0" always;
    try_files /index.html =404;
}

# index.html must never be cached
location = /index.html {
    add_header Cache-Control "no-cache, no-store, must-revalidate" always;
    add_header Pragma "no-cache" always;
    add_header Expires "0" always;
}

# Hashed assets can be cached forever
location /assets/ {
    add_header Cache-Control "public, max-age=31536000, immutable" always;
}
```

### Critical Pitfall

**Do NOT rely only on** `location = /index.html` **while using** `index index.html` **under** `location /`:

- Requests to `/` bypass the `index.html` location block via the `index` directive
- Both `location = /` and `location = /index.html` are required

### Verification

After deployment, verify cache headers with curl:

```bash
# Root URL should show no-store
curl -sSI http://169.58.168.18/ | grep -i cache-control
# Expected: Cache-Control: no-cache, no-store, must-revalidate

# Direct index.html should show no-store
curl -sSI http://169.58.168.18/index.html | grep -i cache-control
# Expected: Cache-Control: no-cache, no-store, must-revalidate

# Hashed assets should show long immutable cache
curl -sSI http://169.58.168.18/assets/index-abc123.js | grep -i cache-control
# Expected: Cache-Control: public, max-age=31536000, immutable
```

### Why This Matters

1. Vite builds generate hashed filenames for JavaScript/CSS (e.g., `index-abc123.js`)
2. `index.html` references these hashed assets
3. On each deploy, old hashed assets are deleted and new ones are created
4. If browsers cache `index.html`, they'll request deleted assets → blank page
5. Hashed assets can be cached forever (content hash changes → new filename)

## Deployment Stack

| Component | Implementation |
|-----------|---------------|
| PHP | 8.4 via apt |
| PostgreSQL | via apt + PostGIS |
| Redis | via apt |
| nginx | via apt |
| Process management | systemd |
| AI | Hermes (local co-resident) + OpenRouter fallback |

## Vite Build Configuration

Contabo SPA builds require explicit resolve aliases in `vite.config.ts` when using monorepo packages like `@property-system/ui`. The following aliases ensure React dependencies resolve correctly from the frontend's `node_modules`:

```ts
react: path.resolve(__dirname, 'node_modules/react'),
'react-dom': path.resolve(__dirname, 'node_modules/react-dom'),
'react-router-dom': path.resolve(__dirname, 'node_modules/react-router-dom'),
```

These are configured in `PIP/frontend/vite.config.ts` alongside the `@property-system/ui` package alias.

## Development vs. Production

| Environment | Stack |
|-------------|-------|
| **Local dev** | Docker Compose: app, nginx, postgres, redis, opensearch, frontend, optional Ollama |
| **Production** | Bare-metal Ubuntu: PHP-FPM, nginx, postgres, redis via systemd. No Docker. |

OpenSearch and Ollama are local dev only; production uses Hermes for AI.
