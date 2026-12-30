# AGENTS.md — Yum AI Development Guidelines

This repository is **Yum**, a family & friends recipe book built on the **Laravel 13 + Vue 3 + Inertia v3 + Tailwind CSS v4 + shadcn-vue + Wayfinder + SQLite WAL + Docker + PWA** stack.

## Project Map

- `app/Http/Controllers/`: Auth (`Auth/`), Admin (`Admin/`), Recipes (`RecipeController`, `RecipeImportController`, `RecipeLogController`, `SharedRecipeController`), Sources (`SourceController`), Categories (`CategoryController`), Private Media (`MediaController`).
- `app/Services/RecipeExtraction/`: Pluggable AI Vision (`GeminiRecipeExtractor`, `OpenAiCompatibleRecipeExtractor`, `RecipeExtractionManager`, `RecipePromptBuilder`) and `RecipeUrlImporter`.
- `app/Services/RecipeImageService.php`: GD image resizing & EXIF rotation.
- `app/Http/Middleware/`: `VerifyCloudflareAccess`, `CloudflareCacheControl`, `EnsureUserIsAdmin`, `HandleInertiaRequests`.
- `resources/js/pages/`: Exact-case Inertia Vue 3 TypeScript pages (`Recipes/`, `Sources/`, `Categories/`, `Auth/`, `Settings/`, `Admin/`).
- `resources/js/components/ui/`: `shadcn-vue` (`new-york`, `neutral`, Reka UI) primitives.
- `resources/js/lib/recipeUnits.ts`: Servings scaler, unicode fraction formatter, Metric ↔ Imperial converter, WhatsApp/SMS formatter.
- `docker/` & `Dockerfile` & `compose.yaml`: Multi-stage, multi-arch (`linux/amd64`, `linux/arm64`) container packaging.

## Essential Commands

```bash
php artisan wayfinder:generate --with-form
npx vue-tsc --noEmit
npm run build
php artisan test
gh run list --limit 3
```

## Non-Negotiable Stack Invariants

1. **Icons**: Import all icons exclusively from `@lucide/vue` (never `lucide-vue-next`).
2. **Healthcheck**: Keep `/up` unauthenticated and exempt from `VerifyCloudflareAccess` and edge cache headers.
3. **Service Worker (`public/sw.js`)**: Never cache `/up`, `/login`, `/logout`, `*/poll`, non-GET requests, or `X-Inertia` responses.
4. **SQLite WAL Persistence**: Always persist the full `/data` directory in Docker (not just `database.sqlite`) so `-wal` and `-shm` files remain intact.
5. **SQLite Pre-DB Guard**: Keep the `file_exists($database)` guard around SQLite `PRAGMA` statements in `AppServiceProvider::boot()` so pre-DB Artisan commands succeed in Docker/CI builds.
6. **Nginx Proxy Params**: Keep `if_not_empty` on `HTTP_X_FORWARDED_*` FastCGI params in `docker/nginx.conf.template`.
7. **Case-Sensitive Inertia Paths**: Keep `config/inertia.php` `page_paths` and `testing.page_paths` set to `resource_path('js/pages')` and ensure every `Inertia::render('...')` string matches exact filename casing on Linux.
8. **Android Ergonomics**: Keep `Input.vue` / `Textarea.vue` using explicit `:value` + `@input` (never `useVModel(..., { passive: true })`) and avoid `backdrop-blur-xl` on fixed mobile nav bars.
9. **Wayfinder & Releases**: Always regenerate and commit `resources/js/actions` and `resources/js/routes` after route/controller edits, bump `VERSION` cleanly on release pushes unless asked otherwise, and verify `gh run list` passes before advising `docker compose pull`.
