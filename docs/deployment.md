# Deploying Yum

## 1. Prerequisites (Ubuntu / Linux Server)

Install Docker Engine and Docker Compose plugin. If adding your user to the `docker` group:

```bash
sudo usermod -aG docker "$USER"
```

> **Important**: You **must** completely log out (`exit`) of your SSH session and reconnect so the new group membership takes effect. Verify with `id` (it should include `(docker)`) before running `docker compose`, otherwise you will hit `/var/run/docker.sock` permission errors.

## 2. Docker Compose Setup

Create a deployment directory with `compose.yaml` and `.env` (no git clone required):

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
# Set true behind HTTPS/Cloudflare; leave blank for plain HTTP LAN access
# SESSION_SECURE_COOKIE=true
# Optional: configure AI Vision here or later in Admin -> AI Vision Settings
# RECIPE_AI_PROVIDER=gemini
# GEMINI_API_KEY=your-key-here
EOF

docker compose up -d
```

If the GHCR package is private, authenticate Docker once first (`echo "$GITHUB_PAT" | docker login ghcr.io -u crestanij --password-stdin`).

Verify the healthcheck:

```bash
curl -fsS "http://127.0.0.1:${PORT:-8080}/up"
```

### Custom `PORT` & `docker compose ps` Note

You can run Yum on any port simply by changing `PORT` in `.env` (e.g., `PORT=8081`). Nginx binds to `${PORT}` via `envsubst` and `compose.yaml` publishes `"${PORT:-8080}:${PORT:-8080}"`.

Note that `docker compose ps` will still display unmapped `8080/tcp, 9000/tcp` metadata from the image's `EXPOSE` directive alongside your active mapping (e.g., `0.0.0.0:8081->8081/tcp`) — this is normal Docker metadata and does not expose extra host ports.

## 3. Persistent Volumes & Safe SQLite WAL Backups

`compose.yaml` mounts two persistent named volumes:

- `app_data:/data` — **Always persist the full `/data` directory** (not just `database.sqlite`) so SQLite WAL sidecar files (`database.sqlite-wal` and `database.sqlite-shm`) stay intact across restarts.
- `app_storage:/var/www/html/storage/app` — Persists all uploaded original recipe card photos and finished dish photos.

**Safe Online SQLite Backup** (never use plain `cp` on a live WAL database):

```bash
docker compose exec app sqlite3 /data/database.sqlite ".backup '/data/backup.sqlite'"
docker compose cp app:/data/backup.sqlite ./yum-backup-$(date +%F).sqlite
docker compose exec app rm -f /data/backup.sqlite
```

To restore, stop the container (`docker compose stop app`), replace `/data/database.sqlite` (removing any stale `-wal` and `-shm` files), and start again.

## 4. Cloudflare Tunnel & Cloudflare Access

- Point your `cloudflared` tunnel origin to `http://<container-name>:8080` (or your configured `PORT`).
- Yum's Nginx template uses `if_not_empty` on `HTTP_X_FORWARDED_*` FastCGI params and `real_ip_header CF-Connecting-IP`, so both Cloudflare traffic and direct LAN visits work cleanly.
- To enable Cloudflare Access SSO, set in `.env`:
  ```dotenv
  CF_ACCESS_ENABLED=true
  CF_ACCESS_TEAM_DOMAIN=https://your-team.cloudflareaccess.com
  CF_ACCESS_AUD=your-application-audience-tag
  ```
- Only add a Cloudflare Access Bypass policy for `/up` if an *external* uptime monitor probes `/up` publicly; Docker's internal `HEALTHCHECK` calls `http://127.0.0.1:${PORT}/up` inside the container.

## 5. Headless User Management CLI

Manage accounts directly inside the running container:

```bash
docker compose exec app php artisan user:list
docker compose exec app php artisan user:create --name="Mum" --email="mum@example.com"
docker compose exec app php artisan user:reset-password mum@example.com
docker compose exec app php artisan user:admin mum@example.com
docker compose exec app php artisan user:delete mum@example.com
```

## 6. Installing Yum as an Android PWA

1. Open Yum in **Chrome on Android** over HTTPS.
2. Tap the **⋮** browser menu and select **Install app** (or **Add to Home screen**).
3. Launch **Yum** from your home screen for a full-screen standalone app with bottom navigation, direct camera photo capture for handwritten cards, and Kitchen Cook Mode with Screen Wake Lock.
