# Checklist File untuk Rekan

Pastikan semua file berikut ada sebelum mengirim:

## ✅ File Wajib
- [ ] `tefa-app-image.tar.gz` (142 MB) - Docker image aplikasi
- [ ] `docker-compose.yml` - Konfigurasi Docker Compose
- [ ] `.env.example` - Template environment variables
- [ ] `README_INSTALASI.md` - Panduan instalasi lengkap

## ✅ Folder Wajib
- [ ] `docker/` - Berisi:
  - [ ] `docker/nginx/default.conf` - Konfigurasi Nginx
  - [ ] `docker/entrypoint.sh` - Script untuk fix permission

## Ukuran Total
Sekitar **142 MB** (setelah di-compress)

## Cara Mengirim
Pilih salah satu:
1. **Google Drive / Dropbox** - Upload folder `tefa-app-package` dan share link
2. **USB Flash Drive** - Copy folder `tefa-app-package` ke USB
3. **WeTransfer** - Upload dan kirim via email
4. **File Server Internal** - Upload ke server perusahaan

## Instruksi untuk Rekan
1. Download/copy semua file di atas
2. Baca `README_INSTALASI.md` untuk panduan lengkap
3. Jalankan perintah sesuai urutan di README

## Catatan Penting
- Pastikan rekan sudah install Docker dan Docker Compose
- Port 8080 dan 3307 harus tersedia (tidak digunakan aplikasi lain)
- Minimal 2GB RAM dan 2GB disk space tersedia
