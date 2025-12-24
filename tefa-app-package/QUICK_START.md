# 🚀 Quick Start - TEFA App

## Instalasi Super Cepat (Linux/Mac)

```bash
# 1. Masuk ke folder
cd tefa-app-package

# 2. Jalankan script instalasi
chmod +x install.sh
./install.sh

# 3. Buka browser
# http://localhost:8080
```

**Selesai!** ✅

---

## Instalasi Manual (Semua OS)

```bash
# 1. Load Docker image
gunzip tefa-app-image.tar.gz
docker load -i tefa-app-image.tar

# 2. Setup environment
cp .env.example .env
# Edit .env dan isi APP_KEY

# 3. Start aplikasi
docker compose up -d

# 4. Tunggu 20 detik, lalu setup database
sleep 20
docker compose exec app php artisan migrate:fresh --seed

# 5. Buka browser
# http://localhost:8080
```

---

## Troubleshooting Cepat

### Port 8080 sudah digunakan?
Edit `docker-compose.yml`, ubah `8080:80` menjadi `8081:80`

### MySQL error?
```bash
docker compose down -v
docker compose up -d
sleep 20
docker compose exec app php artisan migrate:fresh --seed
```

### Butuh bantuan?
Baca `README_INSTALASI.md` untuk panduan lengkap.

---

**Selamat menggunakan! 🎉**
