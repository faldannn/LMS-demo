# Project Rules & Development Workflow - LMS Demo Nexus (Demo System)

Project folder ini adalah **LMS Demo System** yang berdiri sendiri (standalone) untuk kebutuhan showcase / portfolio CP Nexus.

---

## 1. Lingkungan Mandiri (Standalone Environment)
- **Terputus Total dari Server Produksi**: DILARANG mengunggah, menghubungkan, atau menyinkronkan file ke server hosting produksi Hostinger (`domains/smaiassyafiiyah02.com/public_html/lms/`) atau server hosting lainnya.
- **Terputus dari GitHub Utama**: Project ini telah diputus dari remote repository `NexusDevWeb/lms-assyafiiyah.git`.
- File perubahan hanya disimpan dan dikembangkan secara lokal di folder `c:\laravel10\Copy an\lms-assyafiiyah-copy` sampai repository GitHub baru untuk demo disiapkan.

---

## 2. Testing & Validasi Lokal
- Verifikasi sintaks PHP: `php -l <path-to-file>`
- Jalankan test jika ada unit/feature test: `php artisan test`
- Pastikan tampilan dan fitur demo berjalan optimal tanpa ketergantungan API/server live.

---

## 3. Version Control (Repository Demo LMS)
- Remote repository demo resmi: `https://github.com/faldannn/LMS-demo.git` (DILARANG keras push ke remote selain repo ini).
- **Sinkronisasi Kolaborator**: Sebelum mulai mengedit kode, jalankan `git pull origin main` agar perubahan terbaru dari kolaborator ikut terbawa.
- **Auto-Push & Auto-Deploy**: Setiap selesai melakukan perubahan kode yang sudah lolos validasi (`php -l`), langsung lakukan commit dan `git push origin main` ke `https://github.com/faldannn/LMS-demo.git` tanpa perlu menunggu konfirmasi lagi, agar Vercel langsung men-deploy pembaruan secara otomatis.
- Alur kerja standar:
  ```powershell
  git pull origin main
  git add -A
  git commit -m "<tipe>: <deskripsi perubahan>"
  # Push otomatis khusus ke https://github.com/faldannn/LMS-demo.git:
  git push origin main
  ```

