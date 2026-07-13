#!/bin/bash
# =========================================================
#  ChoraleConnect — backup.sh
#  Sauvegarde la base de données MySQL + les fichiers uploadés
#  vers une clé USB (ou tout dossier local) après une répétition.
#
#  Utilisation :
#    chmod +x scripts/backup.sh
#    ./scripts/backup.sh
#
#  Astuce : ajoutez une tâche cron pour automatiser, ex :
#    0 22 * * 3  /chemin/vers/chorale-connect/scripts/backup.sh
#    (tous les mercredis à 22h, jour de répétition par exemple)
# =========================================================

set -e

# --- À ADAPTER selon votre installation ---
DB_USER="root"
DB_PASS=""
DB_NAME="chorale_connect"
BACKUP_DIR="/media/usb/ChoraleConnect_Backups"   # ex : clé USB montée
PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

DATESTAMP=$(date +"%Y%m%d_%H%M%S")

mkdir -p "$BACKUP_DIR"

echo "Sauvegarde de la base $DB_NAME en cours..."
if [ -z "$DB_PASS" ]; then
  mysqldump -u"$DB_USER" "$DB_NAME" > "$BACKUP_DIR/chorale_connect_$DATESTAMP.sql"
else
  mysqldump -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" > "$BACKUP_DIR/chorale_connect_$DATESTAMP.sql"
fi
echo "✅ Sauvegarde SQL : $BACKUP_DIR/chorale_connect_$DATESTAMP.sql"

echo "Copie des fichiers de la bibliothèque (partitions/audios)..."
cp -r "$PROJECT_DIR/uploads" "$BACKUP_DIR/uploads_$DATESTAMP"
echo "✅ Fichiers copiés : $BACKUP_DIR/uploads_$DATESTAMP"

# Conserve seulement les 10 dernières sauvegardes SQL pour ne pas saturer la clé USB
cd "$BACKUP_DIR" && ls -t chorale_connect_*.sql 2>/dev/null | tail -n +11 | xargs -r rm --
echo "Sauvegarde terminée."
