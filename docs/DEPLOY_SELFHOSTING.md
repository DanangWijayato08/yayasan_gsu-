# Panduan Deployment Self-Hosting Produksi — Website Yayasan GSU

Panduan ini disusun untuk deployment **Website Yayasan Gerakan Sedekah Umat (GSU)** berbasis Docker (`Laravel 13` + `Vue 3 SPA` + `PostgreSQL 16` + `Valkey/Redis`) pada server Linux pribadi di belakang **Caddy** dan **Cloudflare Tunnel** dengan arsitektur **Same-Origin**.

---

## 1. Persiapan Server & Clone Repositori

Pastikan Docker Engine dan plugin `docker compose` sudah terpasang di server Linux Anda.

```bash
git clone https://github.com/DanangWijayato08/yayasan_gsu-.git /opt/gsu-website
cd /opt/gsu-website
```

### Siapkan Direktori Data Persisten di Host Linux (Anti-Hapus)
`docker-compose.prod.yml` menggunakan **host bind mount** (`GSU_DATA_DIR=/srv/gsu`) agar data PostgreSQL dan aset upload **tidak pernah ikut terhapus** oleh `docker compose down -v` atau `docker volume prune`. Buat direktori dan set kepemilikan UID/GID sesuai container (`postgres:16-alpine` = `70:70`, `serversideup/php:8.3-fpm-nginx` `www-data` = `82:82`):

```bash
sudo mkdir -p /srv/gsu/postgres /srv/gsu/storage
sudo chown -R 70:70 /srv/gsu/postgres
sudo chmod 700 /srv/gsu/postgres
sudo chown -R 82:82 /srv/gsu/storage
sudo chmod 775 /srv/gsu/storage
```

### Salin & Isi File Environment Produksi
```bash
cp .env.prod.example .env.prod
cp backend/.env.prod.example backend/.env.production
chmod 600 .env.prod backend/.env.production
```

Edit **`.env.prod`** dan **`backend/.env.production`**, lalu ganti seluruh nilai placeholder berikut:
- `APP_URL=https://domain-asli-anda.org`
- `CORS_ALLOWED_ORIGINS=https://domain-asli-anda.org`
- `SANCTUM_STATEFUL_DOMAINS=domain-asli-anda.org`
- `DB_PASSWORD` & `REDIS_PASSWORD` (gunakan string acak minimal 32 karakter, misal `openssl rand -hex 24`)
- `GSU_HOST_PORT=8088` (ubah bila port `8088` sudah digunakan layanan lain di server)
- `STORAGE_MODE=local`

### Generate `APP_KEY` Laravel Produksi
```bash
docker compose -f docker-compose.prod.yml --env-file .env.prod build
docker compose -f docker-compose.prod.yml --env-file .env.prod run --rm gsu-backend php artisan key:generate --show
```
Salin output `base64:...` tersebut ke `APP_KEY=` di dalam `backend/.env.production`.

### Jalankan Stack Produksi
```bash
docker compose -f docker-compose.prod.yml --env-file .env.prod up -d
docker compose -f docker-compose.prod.yml --env-file .env.prod ps
```

Pastikan seluruh layanan (`gsu_gateway`, `gsu_backend`, `gsu_scheduler`, `gsu_db`, `gsu_redis`) berstatus `Up (healthy)`.

---

## 2. Migrasi Awal & Pembuatan Akun Admin Produksi

> [!IMPORTANT]
> `AdminSeeder` secara otomatis **dinonaktifkan** pada `APP_ENV=production` agar password bawaan development (`admin123456`) tidak pernah tercipta di server produksi.

Jalankan migrasi dan buat akun admin resmi menggunakan Artisan command khusus:

```bash
# 1. Jalankan seluruh migrasi database
docker exec -it gsu_backend php artisan migrate --force

# 2. (Opsional) Seed data awal konten publik (AdminSeeder otomatis dilewati di produksi)
docker exec -it gsu_backend php artisan db:seed --force

# 3. Buat akun administrator produksi (password minimal 12 karakter)
docker exec -it gsu_backend php artisan gsu:create-admin
```

Verifikasi kesehatan lokal dari server:
```bash
curl -i http://127.0.0.1:8088/api/health
```
Respons yang benar adalah HTTP `200` dengan `"status":"ok"` pada `database`, `redis`, dan `storage`.

---

## 3. Konfigurasi Reverse Proxy (Caddy) & Cloudflare Tunnel

### A. Contoh `Caddyfile`
Jika Caddy menangani routing internal atau TLS langsung:

```caddyfile
ganti-domain-gsu.org {
    encode zstd gzip

    reverse_proxy 127.0.0.1:8088 {
        header_up Host {host}
        header_up X-Real-IP {remote_host}
        header_up X-Forwarded-For {remote_host}
        header_up X-Forwarded-Proto {scheme}
    }
}
```

### B. Cloudflare Tunnel (`cloudflared`)
Pada dashboard **Cloudflare Zero Trust → Networks → Tunnels → Public Hostname**:
- **Domain**: `ganti-domain-gsu.org`
- **Service Type**: `HTTP`
- **URL**: `127.0.0.1:8088` (atau arahkan ke port Caddy lokal jika memakai Caddy)

### C. Cloudflare Cache Rules (WAJIB)
Buat **Cache Rule** di dashboard Cloudflare (**Caching → Cache Rules**) agar API, Admin CMS, dan Sitemap dinamis tidak pernah ter-cache oleh CDN Cloudflare:
- **Rule Name**: `Bypass GSU Dynamic Routes`
- **When incoming requests match**:
  - `URI Path` **starts with** `/api/` **OR**
  - `URI Path` **starts with** `/admin` **OR**
  - `URI Path` **equals** `/sitemap.xml`
- **Then**: **Cache eligibility → Bypass cache**

---

## 4. Backup Harian Otomatis (`crontab`) & Uji Restore

Beri izin eksekusi pada script operasional:
```bash
chmod +x /opt/gsu-website/scripts/backup-gsu.sh /opt/gsu-website/scripts/restore-gsu.sh
sudo mkdir -p /var/backups/gsu
```

Pasang jadwal backup harian setiap pukul **02:00 WIB** di `crontab -e`:
```cron
0 2 * * * BACKUP_DIR=/var/backups/gsu DB_DATABASE=gsu_prod DB_USERNAME=gsu_user /opt/gsu-website/scripts/backup-gsu.sh >> /var/log/gsu-backup.log 2>&1
```
*(Jika Anda memasang `rclone` untuk off-site backup ke Google Drive/S3, tambahkan `RCLONE_REMOTE=gdrive:gsu-backups` pada baris cron di atas.)*

### Prosedur Uji Restore
```bash
# Jalankan backup manual terlebih dahulu
/opt/gsu-website/scripts/backup-gsu.sh

# Lihat direktori backup terbaru
ls -la /var/backups/gsu/

# Uji restore (meminta konfirmasi ketik 'RESTORE-GSU')
/opt/gsu-website/scripts/restore-gsu.sh /var/backups/gsu/YYYYMMDD_HHMMSS
```

---

## 5. Monitoring (Uptime Kuma)

Tambahkan monitor baru di **Uptime Kuma**:
- **Monitor Type**: `HTTP(s) - Keyword`
- **URL**: `https://ganti-domain-gsu.org/api/health`
- **Keyword**: `"status":"ok"`
- **Heartbeat Interval**: `60` detik
- **Accepted Status Codes**: `200`

Jika PostgreSQL, Valkey/Redis, atau volume storage bermasalah, endpoint akan otomatis mengembalikan HTTP `503` (`"status":"degraded"`) dan Uptime Kuma segera mengirim notifikasi peringatan.
