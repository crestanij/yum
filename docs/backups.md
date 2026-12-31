# Backups & Disaster Recovery (`Chassis v1.0`)

Every fleet application ships with **consistent, zero-downtime SQLite WAL backups** built directly into both the Admin GUI and the Artisan CLI.

> **Important SQLite WAL Rule:** Never rely on a raw `cp`, `rsync`, or Docker volume snapshot of a running `/data` directory while SQLite is actively writing. Copying `database.sqlite` and `database.sqlite-wal` milliseconds apart can yield a corrupted backup. Always snapshot through `php artisan app:backup` (which uses SQLite's native `VACUUM INTO`).

---

## 1. Built-In Admin Hub (`/admin/backups`)

1. **Create Snapshot Now**: Runs an atomic `VACUUM INTO` snapshot of SQLite plus all files under `storage/app`, saving `<slug>-backup-<timestamp>.zip` to `/data/backups` (retaining the latest 7 by default).
2. **Download Full Backup (`.zip`)**: Streams a complete archive containing `database.sqlite`, `storage/`, and `manifest.json`.
3. **Download Portable JSON (`.json`)**: Exports all non-ephemeral database tables (excluding `password` and `remember_token`) for inspection or migration.
4. **Restore From Backup (`.zip`)**:
   - Requires **Administrator password confirmation**.
   - Rejects unsafe archive paths (Zip-Slip / Zip-Bomb protection) and mismatched `app_slug` archives.
   - Runs `PRAGMA integrity_check` on the uploaded SQLite file inside a temporary directory before touching live data.
   - Automatically writes a **pre-restore safety snapshot** (`/data/backups/<slug>-pre-restore-<timestamp>.zip`).
   - Swaps SQLite (clearing stale `-wal`/`-shm` files) and `storage/app` files, runs `php artisan migrate --force` so older backups upgrade seamlessly, and clears stale sessions.

---

## 2. Headless CLI Commands

```bash
# Create an atomic backup and keep the newest 7 snapshots
docker compose exec app php artisan app:backup --keep=7

# Restore a backup from disk (inside the container)
docker compose exec app php artisan app:restore /data/backups/<slug>-backup-YYYYMMDD-HHMMSS.zip

# Export portable JSON to stdout or a file
docker compose exec app php artisan app:export-json --output=/data/backups/export.json

# Verify SQLite WAL mode, integrity_check, writable storage, and Cloudflare Access
docker compose exec app php artisan app:doctor
```

---

## 3. Automated Encrypted Off-Site Backups: Backrest (Restic GUI) → Local NAS / External Drive

**Backrest** provides a clean web UI over **Restic** to schedule, encrypt, deduplicate, and verify backups onto a Local NAS (SMB/NFS) or mounted external drive.

### A. Host Layout Assumption
Keep each app stack in `/opt/stacks/<app>/` (`compose.yaml` + `.env`) and mount your NAS backup share on the Docker host (e.g., `/mnt/nas-backups/docker-fleet`).

### B. Backrest Plan Configuration
1. **Repository**: Create a Restic repository pointing to `/mnt/nas-backups/docker-fleet/<host-name>` (store the Restic repository password in your password manager).
2. **Pre-Backup Hook (`CONDITION_SNAPSHOT_START`)**:
   Run an atomic hot snapshot across every running fleet container before Restic reads the files:
   ```sh
   for c in servicelog yum cve-link trolley; do
     if docker ps --format '{{.Names}}' | grep -qx "$c"; then
       docker exec "$c" php artisan app:backup --keep=7
     fi
   done
   ```
3. **Included Paths**:
   - Docker volume mountpoints (or `/data/backups` inside each volume): `*_app_data/_data/backups` and `*_app_storage/_data`
   - Stack definitions and secrets: `/opt/stacks` (`compose.yaml` and **`.env`**, which contains **`APP_KEY`**)
4. **Retention Policy**:
   - Keep `7` daily, `4` weekly, `6` monthly snapshots.
   - Schedule a monthly `restic check --read-data-subset=10%` task in Backrest to verify archive integrity.

### C. Don't Forget `APP_KEY`!
Back up every app's `.env` `APP_KEY` separately in your password manager (Bitwarden / 1Password). Encrypted session cookies and stored third-party credentials require the original `APP_KEY` when restoring onto a fresh host.
