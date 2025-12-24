#!/bin/bash

# TEFA App - Script Instalasi Otomatis
# Jalankan script ini untuk instalasi cepat

set -e  # Stop jika ada error

echo "=========================================="
echo "  TEFA App - Instalasi Otomatis"
echo "=========================================="
echo ""

# Cek Docker
echo "✓ Mengecek Docker..."
if ! command -v docker &> /dev/null; then
    echo "❌ Docker tidak ditemukan. Silakan install Docker terlebih dahulu."
    exit 1
fi

# Cek Docker Compose
echo "✓ Mengecek Docker Compose..."
if ! docker compose version &> /dev/null; then
    echo "❌ Docker Compose tidak ditemukan. Silakan install Docker Compose v2."
    exit 1
fi

# Cek file image
echo "✓ Mengecek file image..."
if [ ! -f "tefa-app-image.tar.gz" ]; then
    echo "❌ File tefa-app-image.tar.gz tidak ditemukan!"
    exit 1
fi

# Load image
echo "✓ Loading Docker image..."
if [ -f "tefa-app-image.tar" ]; then
    echo "  File sudah di-extract, loading..."
    docker load -i tefa-app-image.tar
else
    echo "  Extracting dan loading image..."
    gunzip -k tefa-app-image.tar.gz
    docker load -i tefa-app-image.tar
    echo "  Menghapus file .tar untuk menghemat space..."
    rm tefa-app-image.tar
fi

# Setup .env
echo "✓ Setup environment file..."
if [ ! -f ".env" ]; then
    cp .env.example .env
    
    # Generate APP_KEY
    if command -v openssl &> /dev/null; then
        APP_KEY="base64:$(openssl rand -base64 32)"
        echo "APP_KEY=$APP_KEY" >> .env
        echo "  APP_KEY berhasil di-generate"
    else
        echo "  ⚠️  Silakan generate APP_KEY secara manual"
    fi
else
    echo "  File .env sudah ada, skip..."
fi

# Start containers
echo "✓ Starting Docker containers..."
docker compose up -d

# Tunggu MySQL
echo "✓ Menunggu MySQL siap..."
echo "  Tunggu 20 detik..."
sleep 20

# Cek MySQL
MAX_TRIES=10
COUNTER=0
while [ $COUNTER -lt $MAX_TRIES ]; do
    if docker compose exec -T db mysql -uroot -prootpassword -e "SELECT 1" &> /dev/null; then
        echo "  MySQL sudah siap!"
        break
    fi
    COUNTER=$((COUNTER+1))
    echo "  Mencoba lagi... ($COUNTER/$MAX_TRIES)"
    sleep 3
done

if [ $COUNTER -eq $MAX_TRIES ]; then
    echo "❌ MySQL tidak bisa start. Cek log dengan: docker compose logs db"
    exit 1
fi

# Run migration
echo "✓ Menjalankan database migration dan seeder..."
docker compose exec -T app php artisan migrate:fresh --seed

# Cek status
echo ""
echo "✓ Mengecek status container..."
docker compose ps

echo ""
echo "=========================================="
echo "  ✅ INSTALASI SELESAI!"
echo "=========================================="
echo ""
echo "Aplikasi berjalan di: http://localhost:8080"
echo ""
echo "Perintah berguna:"
echo "  - Lihat log: docker compose logs -f"
echo "  - Stop app: docker compose down"
echo "  - Restart: docker compose restart"
echo ""
echo "Baca README_INSTALASI.md untuk info lebih lanjut."
echo ""
