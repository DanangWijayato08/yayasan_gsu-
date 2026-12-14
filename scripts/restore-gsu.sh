#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# GSU Website — Production Restore Script (PostgreSQL + Storage Bind Mount)
# Pemakaian: ./scripts/restore-gsu.sh /var/backups/gsu/20261211_020000
# Keamanan:
#   - Wajib konfirmasi eksplisit 'YES-RESTORE'
#   - Membuat pre-restore safety backup otomatis sebelum menimpa database
# ==============================================================================

if [ $# -lt 1 ]; then
  echo "Pemakaian: $0 <direktori_backup>" >&2
  exit 1
fi

BACKUP_PATH="$1"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/gsu}"
DB_CONTAINER="${DB_CONTAINER:-gsu_db}"
BACKEND_CONTAINER="${BACKEND_CONTAINER:-gsu_backend}"
DB_NAME="${DB_DATABASE:-gsu_prod}"
DB_USER="${DB_USERNAME:-gsu_user}"

DB_DUMP="$(find "${BACKUP_PATH}" -maxdepth 1 -name 'gsu_db_*.dump' | head -n 1)"
STORAGE_ARCHIVE="$(find "${BACKUP_PATH}" -maxdepth 1 -name 'gsu_storage_*.tar.gz' | head -n 1)"

if [ -z "${DB_DUMP}" ] || [ -z "${STORAGE_ARCHIVE}" ]; then
  echo "[ERROR] File backup DB (.dump) atau storage (.tar.gz) tidak ditemukan di ${BACKUP_PATH}" >&2
  exit 1
fi

# Verifikasi integritas arsip sumber sebelum menyentuh database aktif
echo "[$(date -Iseconds)] Memverifikasi integritas arsip backup sumber..."
docker exec -i "${DB_CONTAINER}" pg_restore --list < "${DB_DUMP}" > /dev/null
tar -tzf "${STORAGE_ARCHIVE}" > /dev/null

echo "================================================================"
echo "PERINGATAN: Operasi ini akan MENIMPA database '${DB_NAME}' dan"
echo "seluruh aset pada direktori storage produksi!"
echo "  DB Dump : ${DB_DUMP}"
echo "  Storage : ${STORAGE_ARCHIVE}"
echo "================================================================"
read -r -p "Ketik 'YES-RESTORE' untuk melanjutkan: " CONFIRM

if [ "${CONFIRM}" != "YES-RESTORE" ]; then
  echo "Restore dibatalkan oleh pengguna."
  exit 1
fi

# 1. Buat pre-restore safety backup otomatis
SAFETY_TS="$(date +%Y%m%d_%H%M%S)"
SAFETY_DIR="${BACKUP_DIR}/pre_restore_${SAFETY_TS}"
mkdir -p "${SAFETY_DIR}"
echo "[$(date -Iseconds)] Membuat pre-restore safety backup di ${SAFETY_DIR}..."
docker exec "${DB_CONTAINER}" pg_dump -U "${DB_USER}" -d "${DB_NAME}" -Fc --no-owner --no-acl \
  > "${SAFETY_DIR}/gsu_db_pre_restore_${SAFETY_TS}.dump"
docker exec "${BACKEND_CONTAINER}" tar -czf - -C /var/www/html/storage/app public \
  > "${SAFETY_DIR}/gsu_storage_pre_restore_${SAFETY_TS}.tar.gz"

# 2. Restore database PostgreSQL
echo "[$(date -Iseconds)] Merestore database PostgreSQL..."
docker exec -i "${DB_CONTAINER}" pg_restore \
  -U "${DB_USER}" \
  -d "${DB_NAME}" \
  --clean --if-exists --no-owner --no-acl < "${DB_DUMP}"

# 3. Restore aset storage
echo "[$(date -Iseconds)] Merestore aset storage..."
docker exec -i "${BACKEND_CONTAINER}" tar -xzf - -C /var/www/html/storage/app < "${STORAGE_ARCHIVE}"

# 4. Bersihkan cache Laravel
echo "[$(date -Iseconds)] Membersihkan cache Laravel..."
docker exec "${BACKEND_CONTAINER}" php artisan cache:clear --no-interaction

echo "[$(date -Iseconds)] Restore selesai! Safety backup tersimpan di: ${SAFETY_DIR}"
