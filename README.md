# Yum — Family & Friends Recipe Book

**Yum** is a self-hostable, invite-only shared cookbook web application and installable Android PWA built for collecting, digitizing, organizing, and cooking recipes shared by family and friends.

## Features

- **Photo-to-Recipe Digitization**: Snap photos of handwritten index cards, stained notebook pages, or cookbook spreads (1–5 pages per recipe). Original photos are optimized and preserved permanently alongside the digital recipe. Supports pluggable AI Vision (**Google Gemini** default, **OpenAI Vision**, or self-hosted **Ollama Vision**) with an automatic **side-by-side manual review fallback** when no API key is set.
- **URL Recipe Importer**: Paste any recipe webpage link to extract structured Schema.org recipe cards (with optional AI text fallback and SSRF protection).
- **Primary Categories + Freeform Tags**: Pre-seeded, customizable primary categories (*Biscuits & Slices, Cakes, Bread, Desserts, Mains, Breakfast, Cocktails & Drinks, Salads & Sides, Soups & Stews, Snacks & Sauces*) combined with unlimited `#tags`.
- **People & Sources Tagging ("From")**: Tag who each recipe came from (*Nana Mary*, *Aunty Sue*, *Dave*, *Edmonds Cookbook*), click any contributor badge to view their recipes, search by contributor, and browse visual contributor/category charts.
- **Kitchen Cook Mode**: Screen Wake Lock keeps your phone/tablet awake while cooking, with tap-to-check ingredients, tap-to-complete steps, and one-tap step kitchen timers.
- **Servings Scaler & Metric ↔ Imperial Converter**: Scale recipes (`0.5×`, `1×`, `2×`, `3×`) with clean unicode fractions (`¼`, `½`, `¾`) and convert weights, volumes, oven temperatures, and inline step temperatures on the fly.
- **Cooking Log ("Make Notes") & Dish Photos**: Record when you cooked a dish, rate it 1–5 stars, save personal oven/ingredient tweaks, and upload finished dish photos.
- **Clean Print Card & One-Tap Share**: Ink-friendly `@media print` card layout, formatted WhatsApp/SMS copy, mobile Web Share, and toggleable read-only public share links (`/s/{token}`).
- **Invite-Only Multi-User Auth & Cloudflare Access**: First user becomes Admin; public registration closes automatically afterwards; optional Cloudflare Access RS256 JWT SSO.

## Tech Stack

- **Backend**: PHP 8.5 + Laravel 13, SQLite in WAL mode, Laravel Wayfinder, unauthenticated `/up` healthcheck
- **Frontend**: Vue 3.5 + TypeScript via Inertia v3, Tailwind CSS v4, `shadcn-vue` (`new-york`, `neutral`, Reka UI), `@lucide/vue`, tree-shaken ECharts 6
- **Clients**: Responsive Desktop sidebar + Android mobile bottom nav + installable Android PWA
- **Packaging & CI**: Single multi-stage, multi-arch (`linux/amd64`, `linux/arm64`) Docker image (default `PORT=8080`), GitHub Actions CI + GHCR publish

## Quick Start with Docker

If Docker is already installed on your server (no need to clone this repository):

```bash
mkdir -p ~/yum && cd ~/yum

cat <<'EOF' > compose.yaml
services:
  app:
    image: ghcr.io/crestanij/yum:main
    env_file:
      - .env
    ports:
      - "${PORT:-8080}:${PORT:-8080}"
    volumes:
      - app_data:/data
      - app_storage:/var/www/html/storage/app
    restart: unless-stopped

volumes:
  app_data:
  app_storage:
EOF

APP_KEY="base64:$(openssl rand -base64 32)"
cat <<EOF > .env
APP_KEY=${APP_KEY}
APP_URL=http://localhost:8080
APP_TIMEZONE=UTC
PORT=8080
SESSION_LIFETIME=43200
# Optional: configure AI Vision here or in Admin -> AI Vision Settings
# RECIPE_AI_PROVIDER=gemini
# GEMINI_API_KEY=
EOF

docker compose up -d
```

> **Private GHCR image note**: If the `ghcr.io/crestanij/yum` package is private, sign in once on your server with a GitHub Personal Access Token (`read:packages`) before running `docker compose up -d`:
> ```bash
> echo "$GITHUB_PAT" | docker login ghcr.io -u crestanij --password-stdin
> ```

Verify the container is healthy:

```bash
curl -fsS http://127.0.0.1:8080/up
```

Then open `http://<your-server>:8080/register` to create the first Admin account (public registration closes automatically once the first account is created).

### Updating Yum

```bash
cd ~/yum
docker compose pull
docker compose up -d
```

### Custom Port

Change `PORT` (and `APP_URL`) in `.env`, then run `docker compose up -d`. Note that `docker compose ps` still displays unmapped `8080/tcp, 9000/tcp` metadata from the image's `EXPOSE` directive alongside your active port mapping—this is normal Docker metadata.

## Local Development

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan wayfinder:generate --with-form
composer run dev
```

Visit `http://localhost:8000` and register the first Admin account at `/register`.

## Running Tests & Typechecks

```bash
php artisan wayfinder:generate --with-form
npx vue-tsc --noEmit
npm run build
php artisan test
```

## Documentation

- [docs/deployment.md](docs/deployment.md) — Ubuntu Docker permissions, custom `PORT`, SQLite WAL backups, Cloudflare Tunnel/Access, Android PWA installation, and headless user CLI commands.
- [docs/architecture.md](docs/architecture.md) — Request lifecycle, SQLite WAL schema, AI Vision extraction pipeline, and invite-only auth architecture.
- [AGENTS.md](AGENTS.md) — AI development guidelines and stack invariants.
