# TEFA App - Panduan Instalasi Docker

## Persyaratan Sistem
- Docker Engine 20.10 atau lebih baru
- Docker Compose v2 atau lebih baru
- Minimal 2GB RAM tersedia
- Minimal 2GB disk space

## Cara Instalasi

### 1. Persiapan File
Pastikan Anda memiliki file-file berikut:
- ✅ `tefa-app-image.tar.gz` (Docker image)
- ✅ `docker-compose.yml`
- ✅ `docker/` (folder berisi konfigurasi)
- ✅ `.env.example`

### 2. Load Docker Image
```bash
# Extract file image (jika masih .tar.gz)
gunzip tefa-app-image.tar.gz

# Load image ke Docker
docker load -i tefa-app-image.tar

# Verifikasi image sudah ter-load
docker images | grep tefa-app
```

Output yang diharapkan:
```
tefa-app-app    latest    xxxxx    xxx MB
```

### 3. Setup Environment
```bash
# Copy .env.example ke .env
cp .env.example .env

# Generate APP_KEY
# Buka file .env dan isi APP_KEY dengan random string 32 karakter
# Atau gunakan command ini:
echo "APP_KEY=base64:$(openssl rand -base64 32)" >> .env
```

Edit file `.env` jika perlu mengubah konfigurasi database atau port.

### 4. Jalankan Aplikasi
```bash
# Start semua container
docker compose up -d

# Cek status container
docker compose ps
```

Pastikan semua container status **Up**:
- tefa-app-php
- tefa-app-nginx  
- tefa-app-mysql

### 5. Tunggu MySQL Siap
```bash
# Tunggu sekitar 15-20 detik untuk MySQL initialize
sleep 20

# Verifikasi MySQL sudah siap
docker compose exec db mysql -uroot -prootpassword -e "SELECT 1"
```

### 6. Setup Database
```bash
# Jalankan migration dan seeder
docker compose exec app php artisan migrate:fresh --seed

# Jika ada error "Access denied", tunggu beberapa detik lagi
# MySQL mungkin masih initializing
```

### 7. Akses Aplikasi
Buka browser dan akses:
```
http://localhost:8080
```

## Default Credentials
Setelah seeder berjalan, cek di:
```bash
docker compose exec app php artisan tinker
# Kemudian jalankan:
# User::all();
```

Atau cek langsung di database:
```bash
docker compose exec db mysql -uroot -prootpassword laravel -e "SELECT * FROM users LIMIT 5"
```

## Troubleshooting

### ❌ Port 8080 sudah digunakan
Edit `docker-compose.yml`, ubah:
```yaml
ports:
  - "8081:80"  # Ganti 8080 menjadi 8081 atau port lain
```

Kemudian restart:
```bash
docker compose down
docker compose up -d
```

### ❌ MySQL terus restart
```bash
# Cek log error
docker compose logs db

# Biasanya karena data lama, reset volume:
docker compose down -v
docker compose up -d
sleep 20
docker compose exec app php artisan migrate:fresh --seed
```

### ❌ Permission denied error
```bash
# Di dalam container, permission sudah otomatis di-fix
# Tapi jika masih error, jalankan:
docker compose exec app chmod -R 775 storage bootstrap/cache
docker compose exec app chown -R www-data:www-data storage bootstrap/cache
```

### ❌ Database connection error
```bash
# Clear cache
docker compose exec app php artisan config:clear
docker compose exec app php artisan cache:clear

# Restart app container
docker compose restart app
```

### ❌ Image tidak ditemukan saat docker compose up
Pastikan image sudah di-load dengan benar:
```bash
docker images | grep tefa-app-app
```

Jika tidak ada, ulangi step 2 (Load Docker Image).

## Perintah Berguna

```bash
# Lihat log semua container
docker compose logs -f

# Lihat log container tertentu
docker compose logs -f app
docker compose logs -f db

# Stop aplikasi
docker compose down

# Stop dan hapus semua data (reset total)
docker compose down -v

# Restart container tertentu
docker compose restart app
docker compose restart db

# Masuk ke container
docker compose exec app sh
docker compose exec db mysql -uroot -prootpassword laravel

# Backup database
docker compose exec db mysqldump -uroot -prootpassword laravel > backup.sql

# Restore database
docker compose exec -T db mysql -uroot -prootpassword laravel < backup.sql
```

## Informasi Teknis

### Port yang Digunakan
- **8080**: Web Application (HTTP)
- **3307**: MySQL Database (dari host machine)

### Container yang Berjalan
1. **tefa-app-php**: PHP 8.3 FPM (aplikasi Laravel)
2. **tefa-app-nginx**: Nginx 1.28 (web server)
3. **tefa-app-mysql**: MySQL 8 (database)

### Volume Persistent
- `dbdata`: Menyimpan data MySQL (tidak akan hilang saat restart)

### Network
- `tefa-app`: Network internal untuk komunikasi antar container

## Update Aplikasi

Jika ada update image baru:
```bash
# Stop aplikasi
docker compose down

# Load image baru
docker load -i tefa-app-image-new.tar

# Start lagi
docker compose up -d

# Jalankan migration (jika ada perubahan database)
docker compose exec app php artisan migrate
```

## Uninstall

```bash
# Stop dan hapus semua container + volume
docker compose down -v

# Hapus image
docker rmi tefa-app-app:latest

# Hapus file project
cd ..
rm -rf tefa-app
```

## Bantuan

Jika mengalami masalah, cek:
1. Log container: `docker compose logs`
2. Status container: `docker compose ps`
3. Versi Docker: `docker --version` dan `docker compose version`

Pastikan Docker Engine minimal versi 20.10 dan Docker Compose v2.

---

**Selamat menggunakan TEFA App! 🚀**
