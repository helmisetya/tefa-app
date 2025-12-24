# Panduan Deployment Docker TEFA App

## Cara 1: Export/Import Docker Image (Tanpa Internet)

### Di Komputer Anda (Pengirim)

#### 1. Export Docker Image
```bash
# Export image PHP app
docker save tefa-app-app:latest -o tefa-app-image.tar

# Compress untuk ukuran lebih kecil (opsional)
gzip tefa-app-image.tar
# Hasil: tefa-app-image.tar.gz (lebih kecil)
```

#### 2. Siapkan File untuk Dikirim
Kirim file-file berikut ke rekan Anda:
- `tefa-app-image.tar.gz` (atau `.tar` jika tidak di-compress)
- `docker-compose.yml`
- `docker/` (folder berisi nginx config dan entrypoint.sh)
- `.env.example` (buat dari .env Anda, hapus data sensitif)

### Di Komputer Rekan (Penerima)

#### 1. Load Docker Image
```bash
# Jika file di-compress
gunzip tefa-app-image.tar.gz

# Load image ke Docker
docker load -i tefa-app-image.tar
```

#### 2. Setup Environment
```bash
# Copy .env.example ke .env
cp .env.example .env

# Edit .env sesuai kebutuhan
nano .env
```

#### 3. Jalankan Aplikasi
```bash
# Start semua container
docker compose up -d

# Tunggu MySQL siap (sekitar 15-20 detik)
sleep 20

# Jalankan migration dan seeder
docker compose exec app php artisan migrate:fresh --seed

# Cek status
docker compose ps
```

#### 4. Akses Aplikasi
Buka browser: `http://localhost:8080`

---

## Cara 2: Push ke Docker Hub (Dengan Internet)

### Di Komputer Anda (Pengirim)

#### 1. Login ke Docker Hub
```bash
docker login
# Masukkan username dan password Docker Hub
```

#### 2. Tag dan Push Image
```bash
# Tag image dengan username Docker Hub Anda
docker tag tefa-app-app:latest USERNAME/tefa-app:latest

# Push ke Docker Hub
docker push USERNAME/tefa-app:latest
```

#### 3. Update docker-compose.yml
Edit `docker-compose.yml`, ubah bagian `build` menjadi `image`:
```yaml
services:
  app:
    image: USERNAME/tefa-app:latest  # Ganti USERNAME dengan username Docker Hub Anda
    # Hapus bagian build:
    # build:
    #   context: .
    #   dockerfile: Dockerfile
```

### Di Komputer Rekan (Penerima)

#### 1. Pull Image
```bash
# Login ke Docker Hub (jika private)
docker login

# Pull image
docker pull USERNAME/tefa-app:latest
```

#### 2. Setup dan Jalankan
```bash
# Copy file yang dikirim
# - docker-compose.yml (yang sudah diupdate)
# - docker/
# - .env.example

# Setup .env
cp .env.example .env
nano .env

# Start aplikasi
docker compose up -d
sleep 20
docker compose exec app php artisan migrate:fresh --seed
```

---

## Cara 3: Kirim Semua Source Code

Jika rekan Anda ingin build sendiri:

### Di Komputer Anda
```bash
# Buat archive dari project (exclude node_modules, vendor, dll)
tar -czf tefa-app.tar.gz \
  --exclude='node_modules' \
  --exclude='vendor' \
  --exclude='storage/logs/*' \
  --exclude='storage/framework/cache/*' \
  --exclude='storage/framework/sessions/*' \
  --exclude='storage/framework/views/*' \
  --exclude='.git' \
  .
```

### Di Komputer Rekan
```bash
# Extract
tar -xzf tefa-app.tar.gz

# Setup .env
cp .env.example .env
nano .env

# Build dan jalankan
docker compose build
docker compose up -d
sleep 20
docker compose exec app php artisan migrate:fresh --seed
```

---

## Troubleshooting

### Container MySQL Restart Terus
```bash
# Cek log
docker compose logs db

# Biasanya karena password lama, hapus volume
docker compose down -v
docker compose up -d
```

### Permission Denied Error
```bash
# Fix permission di host
sudo chmod -R 775 storage bootstrap/cache
sudo chown -R $USER:$USER storage bootstrap/cache
```

### Database Connection Error
```bash
# Pastikan MySQL sudah siap
docker compose exec db mysql -uroot -prootpassword -e "SELECT 1"

# Clear config cache
docker compose exec app php artisan config:clear
```

### Port Sudah Digunakan
Edit `docker-compose.yml`:
- Ubah port `8080:80` menjadi `8081:80` (atau port lain yang tersedia)
- Ubah port `3307:3306` menjadi `3308:3306` (atau port lain)

---

## Informasi Penting

### Default Credentials
Setelah seeder, cek di database atau file seeder untuk username/password default.

### Port yang Digunakan
- **8080**: Web application (Nginx)
- **3307**: MySQL database (dari host)

### Struktur Container
- `tefa-app-php`: PHP-FPM application
- `tefa-app-nginx`: Nginx web server
- `tefa-app-mysql`: MySQL 8 database

### Volume Persistent
- `dbdata`: Menyimpan data MySQL (persistent)

### Environment Variables Penting
```env
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=rootpassword
```

---

## Perintah Berguna

```bash
# Lihat status container
docker compose ps

# Lihat log
docker compose logs -f

# Stop semua
docker compose down

# Stop dan hapus volume (reset database)
docker compose down -v

# Restart container tertentu
docker compose restart app

# Masuk ke container
docker compose exec app sh
docker compose exec db mysql -uroot -prootpassword

# Rebuild image
docker compose build --no-cache
docker compose up -d
```
