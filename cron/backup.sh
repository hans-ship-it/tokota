#!/bin/bash

# Konfigurasi
DB_HOST="mysql"
DB_USER="root"
DB_PASS="rootpassword"
DB_NAME="kasir_db"
BACKUP_DIR="/backup"
DATE=$(date +%Y%m%d_%H%M%S)

# Buat backup
mysqldump -h $DB_HOST -u $DB_USER -p$DB_PASS $DB_NAME > $BACKUP_DIR/backup_$DATE.sql

# Kompres backup
gzip $BACKUP_DIR/backup_$DATE.sql

# Hapus backup yang lebih dari 7 hari
find $BACKUP_DIR -name "backup_*.sql.gz" -mtime +7 -delete

echo "Backup completed: backup_$DATE.sql.gz"