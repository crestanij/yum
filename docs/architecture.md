# Yum Architecture

## 1. Request Lifecycle

Yum is a full-stack monolith built on **Laravel 13**, **Inertia v3**, **Vue 3.5 + TypeScript**, and **Laravel Wayfinder**:

1. Incoming requests hit Nginx inside the container (or PHP dev server locally) and forward to `public/index.php`.
2. `bootstrap/app.php` configures:
   - Unauthenticated `/up` healthcheck route.
   - `trustProxies(at: '*')` for Cloudflare Proxy / `cloudflared` forwarded headers.
   - Middleware priority placing `VerifyCloudflareAccess` before `AuthenticatesRequests` so Cloudflare Zero Trust JWTs authenticate before `auth` redirects to `/login`.
   - `CloudflareCacheControl` ensuring dynamic HTML/Inertia responses carry `Cache-Control: private, no-store, max-age=0` and `Vary: Accept, X-Inertia`.
3. Controllers return `Inertia::render('...')` with lowercase `config/inertia.php` `page_paths` (`resources/js/pages`) and exact-case component paths verified by tests for Linux compatibility.
4. Frontend pages use generated Wayfinder modules (`@routes/*`, `@actions/*`) instead of hardcoded URL strings.

## 2. Database Schema & SQLite WAL Mode

Yum uses SQLite (`database/database.sqlite` locally, `/data/database.sqlite` in Docker).

In `AppServiceProvider::boot()`, WAL pragmas (`journal_mode=WAL`, `synchronous=NORMAL`, `busy_timeout=5000`, `foreign_keys=ON`, `temp_store=MEMORY`) are applied **only** when `$database !== ':memory:' && is_string($database) && file_exists($database)` so pre-DB commands (`package:discover`, `wayfinder:generate`) succeed during Docker/CI builds.

### Core Tables

- `users`: Invite-only family members with `is_admin` flag and normalized lowercase emails.
- `login_attempts`: Audit log recording password & Cloudflare Access sign-ins with `CF-Connecting-IP`.
- `app_settings`: Encrypted/plain admin-configurable settings (e.g., AI Vision provider, model, encrypted API keys).
- `categories`: Curated editable primary categories (`Biscuits & Slices`, `Cakes`, `Bread`, `Desserts`, `Mains`, `Breakfast`, `Cocktails & Drinks`, etc.).
- `sources`: First-class recipe provenance (`family`, `friend`, `book`, `website`, `original`) with normalized deduplication.
- `tags` & `recipe_tag`: Freeform `#tags` attached to recipes.
- `recipes`: Structured `ingredients` JSON, `steps` JSON (with optional `timer_minutes`), prep/cook/total minutes, servings & yield unit, `oven_temp_c`, `cover_image_path`, `is_favorite`, opt-in `share_token`, and denormalized lowercase `search_text`.
- `recipe_photos`: Original handwritten card scans and extra photos stored on Laravel's `local` disk (`storage/app/private/recipes/...`) and served via authenticated `/media/{path}` (or scoped `/s/{token}/media/{path}` for shared recipes).
- `recipe_logs`: Cooking journal entries ("Make Notes") with date, 1–5 star rating, notes, and finished dish photo.

## 3. Photo-to-Recipe & URL Extraction Pipeline

- `RecipeImageService` uses PHP GD + EXIF orientation to normalize, auto-rotate, and resize phone photos (max 1800px) before saving to `storage/app/private/recipes/...`.
- `RecipeExtractionManager` resolves the active AI Vision provider (`gemini`, `openai`, or `ollama`) from `app_settings` with `.env` fallback:
  - `GeminiRecipeExtractor` calls Gemini `generateContent` with inline base64 images and JSON response mode.
  - `OpenAiCompatibleRecipeExtractor` supports both OpenAI Vision and local Ollama Vision (`/v1/chat/completions`).
  - If no API key/endpoint is configured (or if an API call fails), the importer falls back gracefully to **Manual Side-by-Side Mode**, opening the uploaded photos right next to the recipe form.
- `RecipeUrlImporter` enforces SSRF protection (blocking private/loopback/reserved IP ranges), parses Schema.org `application/ld+json` `Recipe` blocks, and falls back to AI text extraction when configured.

## 4. Authentication & Shared Library Model

- **Invite-Only Multi-User**: The first registered (or Cloudflare Access) user automatically becomes Admin (`is_admin = true`). Public `/register` immediately closes (`403`) once any user exists.
- **Shared Cookbook**: All authenticated family/friend accounts view, search, add, edit, and log recipes in the shared cookbook. Admins manage users (`/admin/users`), AI settings (`/admin/settings`), login logs (`/admin/login-logs`), and system info (`/admin/about`).
- **Opt-In Public Cards**: Individual recipes can generate a revocable `share_token` exposing a clean read-only card at `/s/{token}` without revealing other recipes or user accounts.
