#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# GSU Website — Production Backup Script (PostgreSQL + Storage Bind Mount)
# Fitur:
#   - pg_dump -Fc --no-owner --no-acl + arsip tar.gz storage/app/public
#   - Integrity check otomatis (ukuran > 0 byte, pg_restore --list, tar -tzf)
#   - Retensi 14 hari HANYA dijalankan jika backup baru lolos verifikasi
#   - Hook opsional off-site backup via rclone
# ==============================================================================

BACKUP_DIR="${BACKUP_DIR:-/var/backups/gsu}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
DB_CONTAINER="${DB_CONTAINER:-gsu_db}"
BACKEND_CONTAINER="${BACKEND_CONTAINER:-gsu_backend}"
DB_NAME="${DB_DATABASE:-gsu_prod}"
DB_USER="${DB_USERNAME:-gsu_user}"
RCLONE_REMOTE="${RCLONE_REMOTE:-}" # Contoh: gdrive:gsu-backups

TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
TARGET_DIR="${BACKUP_DIR}/${TIMESTAMP}"
DB_DUMP_FILE="${TARGET_DIR}/gsu_db_${TIMESTAMP}.dump"
STORAGE_TAR_FILE="${TARGET_DIR}/gsu_storage_${TIMESTAMP}.tar.gz"

mkdir -p "${TARGET_DIR}"

echo "[$(date -Iseconds)] Memulai backup GSU Website ke ${TARGET_DIR}..."

# 1. Dump PostgreSQL dalam format custom terkompresi (.dump)
docker exec "${DB_CONTAINER}" pg_dump -U "${DB_USER}" -d "${DB_NAME}" -Fc --no-owner --no-acl \
  > "${DB_DUMP_FILE}"

# 2. Arsip folder storage/app/public dari kontainer backend
docker exec "${BACKEND_CONTAINER}" tar -czf - -C /var/www/html/storage/app public \
  > "${STORAGE_TAR_FILE}"

# 3. Integrity Check Otomatis (Wajib lolos sebelum menghapus backup lama)
echo "[$(date -Iseconds)] Memverifikasi integritas file backup..."
if [ ! -s "${DB_DUMP_FILE}" ]; then
  echo "[ERROR] File dump database kosong: ${DB_DUMP_FILE}" >&2
  exit 1
fi

if [ ! -s "${STORAGE_TAR_FILE}" ]; then
  echo "[ERROR] File arsip storage kosong: ${STORAGE_TAR_FILE}" >&2
  exit 1
fi

if ! docker exec -i "${DB_CONTAINER}" pg_restore --list < "${DB_DUMP_FILE}" > /dev/null; then
  echo "[ERROR] Verifikasi pg_restore --list gagal! Backup lama TIDAK dihapus." >&2
  exit 1
fi

if ! tar -tzf "${STORAGE_TAR_FILE}" > /dev/null; then
  echo "[ERROR] Verifikasi arsip tar.gz storage gagal! Backup lama TIDAK dihapus." >&2
  exit 1
fi

echo "[$(date -Iseconds)] Integrity check LULUS."

# 4. Hapus backup lokal lebih lama dari RETENTION_DAYS hari (aman karena backup baru sudah terverifikasi)
find "${BACKUP_DIR}" -mindepth 1 -maxdepth 1 -type d ! -name "pre_restore_*" -mtime +"${RETENTION_DAYS}" -exec rm -rf {} +

# 5. Opsional: Salin ke penyimpanan off-site dengan rclone
if [ -n "${RCLONE_REMOTE}" ] && command -v rclone >/dev/null 2>&1; then
  echo "[$(date -Iseconds)] Mengunggah backup ke ${RCLONE_REMOTE}/${TIMESTAMP}..."
  rclone copy "${TARGET_DIR}" "${RCLONE_REMOTE}/${TIMESTAMP}" --transfers=2
fi

echo "[$(date -Iseconds)] Backup selesai dengan sukses: ${TARGET_DIR}"
