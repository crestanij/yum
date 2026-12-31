# AGENTS.md — Yum AI Development Guidelines

This repository is **Yum**, a family & friends recipe book built on **Golden Chassis v1.0** (**Laravel 13 + PHP 8.5 + Vue 3.5 + Inertia v3 + Tailwind CSS v4 + shadcn-vue + Wayfinder + SQLite WAL + Docker + PWA**).

## Golden Chassis v1.0 Architecture

- **Core Platform (`app/Core/`, `routes/core.php`, `resources/js/core/`, `resources/js/pages/core/`, `tests/Feature/Core/`)**: Owns invite-only multi-user Auth, optional Cloudflare Access RS256 SSO, Admin Hub (Users, Atomic `VACUUM INTO` Backups & Password-Confirmed Restore, System/Queue Health, Login Logs, About), Self-Service Settings, Docker packaging (`Dockerfile`, `docker/*`, `compose.yaml`), GitHub Actions CI, and `docs/backups.md`.
- **Integrity Manifest (`.chassis-manifest.json`)**: Lists LF-normalized SHA-256 checksums for every Core-owned file (enforced by `ChassisIntegrityTest`). **NEVER edit Core-owned files listed in `.chassis-manifest.json` inside the app** — update the canonical Golden Chassis instead.
- **App Connector (`config/app_manifest.php`)**: Single app-owned config declaring slug (`yum`), name (`Yum`), tagline (`Family Cookbook`), accent (`amber`), icon (`UtensilsCrossed`), `auth.mode` (`invite_only`), `auth.cloudflare_exempt` (`['up', 's/*']` so public shared recipes stay accessible), `workers` (`queue: false`, `scheduler: false`), sidebar/mobile navigation, `admin_tabs` (`AI Vision` at `/admin/settings`), and `user_owned_relations` (`recipes`, `recipeLogs`).
- **User Extension (`app/Models/User.php`)**: Extends `App\Core\Models\CoreUser` and adds only domain relationships (`recipes()`, `recipeLogs()`).

## Project Map (Domain Files)

- `app/Http/Controllers/`: Recipes (`RecipeController`, `RecipeImportController`, `RecipeLogController`, `SharedRecipeController`), Sources (`SourceController`), Categories (`CategoryController`), Private Media (`MediaController`), Admin AI Vision (`Admin/AdminSettingsController`).
- `app/Services/RecipeExtraction/`: Pluggable AI Vision (`GeminiRecipeExtractor`, `OpenAiCompatibleRecipeExtractor`, `RecipeExtractionManager`, `RecipePromptBuilder`) and `RecipeUrlImporter`.
- `app/Services/RecipeImageService.php`: GD image resizing & EXIF rotation.
- `resources/js/pages/`: Exact-case domain Inertia Vue 3 TypeScript pages (`Recipes/`, `Sources/`, `Categories/`, `Admin/Settings.vue`). Core auth/settings/admin pages live in `resources/js/pages/core/`.
- `resources/js/components/ui/`: `shadcn-vue` (`new-york`, `neutral`, Reka UI) primitives.
- `resources/js/lib/recipeUnits.ts`: Servings scaler, unicode fraction formatter, Metric ↔ Imperial converter, WhatsApp/SMS formatter.
- `docs/backups.md`: Backup & Restore guide (built-in `/admin/backups`, `app:backup` / `app:restore`, Backrest / Restic off-box strategy).

## Essential Commands

```bash
php artisan wayfinder:generate --with-form
npx vue-tsc --noEmit
npm run build
php artisan test

# Headless Core CLI commands
php artisan app:backup
php artisan app:restore <backup.zip>
php artisan app:export-json
php artisan app:doctor
php artisan user:list
php artisan user:create
php artisan user:reset-password
php artisan user:admin
php artisan user:delete

# CI verification
gh run list --limit 3
```

## Non-Negotiable Stack Invariants

1. **Golden Chassis Integrity**: Never modify any file listed in `.chassis-manifest.json`; keep `config/app_manifest.php` accurate and extend `App\Core\Models\CoreUser`.
2. **Icons**: Import all icons exclusively from `@lucide/vue` (never `lucide-vue-next`).
3. **Healthcheck & Public Shares**: Keep `/up` unauthenticated and exempt from Cloudflare Access and edge cache headers, and keep `s/*` in `config/app_manifest.php` `auth.cloudflare_exempt` so opt-in shared recipe cards (`/s/{token}`) work publicly.
4. **Service Worker (`public/sw.js`)**: Never cache `/up`, `/login`, `/logout`, `*/poll`, non-GET requests, or `X-Inertia` responses.
5. **SQLite WAL Persistence**: Always persist the full `/data` directory in Docker (not just `database.sqlite`) so `-wal` and `-shm` files remain intact.
6. **SQLite Pre-DB Guard**: Keep the `file_exists($database)` guard around SQLite `PRAGMA` statements in `CoreServiceProvider::boot()` so pre-DB Artisan commands succeed in Docker/CI builds.
7. **Nginx Proxy Params**: Keep `if_not_empty` on `HTTP_X_FORWARDED_*` FastCGI params in `docker/nginx.conf.template`.
8. **Case-Sensitive Inertia Paths**: Keep `config/inertia.php` `page_paths` and `testing.page_paths` set to `resource_path('js/pages')` and ensure every `Inertia::render('...')` string matches exact filename casing on Linux.
9. **Android Ergonomics**: Keep `Input.vue` / `Textarea.vue` using explicit `:value` + `@input` (never `useVModel(..., { passive: true })`) and avoid `backdrop-blur-xl` on fixed mobile nav bars.
10. **Wayfinder & Releases**: Always regenerate and commit `resources/js/actions` and `resources/js/routes` after route/controller edits, bump `VERSION` cleanly on release pushes unless asked otherwise, and verify `gh run list` passes before advising `docker compose pull`.
