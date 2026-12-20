# PKL Monitor

Fondasi Sistem Manajemen Praktik Kerja Lapangan untuk SMK Negeri 20 Jakarta.

## Persyaratan

- Docker Desktop dengan Docker Compose
- Node.js 20.19+ atau 22.12+
- npm

PHP, Composer, dan PostgreSQL dijalankan di dalam container; instalasi lokal tidak diperlukan.

## Menjalankan secara lokal

Di PowerShell, dari direktori proyek:

```powershell
Copy-Item .env.example .env
npm ci
docker compose up --build -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
npm run build
```

Buka [http://localhost:8000](http://localhost:8000). Untuk pengembangan frontend dengan hot reload, jalankan `npm run dev` di terminal terpisah. PostgreSQL tersedia di `localhost:5433` dari host dan `postgres:5432` dari container aplikasi.

Layanan PostgreSQL dan aplikasinya berjalan di jaringan Compose terpisah. Kredensial dalam `.env.example` hanya untuk pengembangan lokal; ganti kredensial dan `APP_DEBUG` sebelum deployment. Data PostgreSQL disimpan di named volume `postgres-data`.

## Perintah umum

```powershell
docker compose exec app php artisan test
docker compose exec app php artisan migrate:status
docker compose logs -f app postgres
npm run build
docker compose down
```

`docker compose down` mempertahankan data database. Untuk menghapus data lokal secara sengaja, jalankan `docker compose down --volumes`.

## Struktur dan konvensi

- Modular monolith: kelompokkan kode fitur di bawah `app/Modules/<NamaModul>/`, mengikuti PSR-4 `App\Modules\...`; setiap modul menjaga batas domainnya dan menggunakan layanan modul lain melalui antarmuka yang jelas.
- Ikuti konvensi Laravel dan PSR-12; gunakan Laravel Pint (`vendor/bin/pint --test`) untuk pemeriksaan format.
- Jaga controller tetap tipis, validasi input melalui Form Request, dan letakkan aturan bisnis bersama modul pemiliknya.
- Gunakan migration untuk perubahan skema dan query berparameter melalui Eloquent atau Query Builder.
- Jangan menelan exception. Biarkan exception ditangani Laravel agar dilaporkan ke log; tambahkan konteks terstruktur saat menangani kegagalan yang memang dapat dipulihkan.
- Pertahankan `APP_DEBUG=true` hanya untuk pengembangan lokal; nonaktifkan untuk lingkungan yang dapat diakses publik.
- Blade dan Tailwind CSS menjadi fondasi UI; gunakan Alpine.js hanya untuk interaksi kecil di sisi klien.
- Gunakan zona waktu aplikasi `Asia/Jakarta`; simpan waktu secara konsisten dan format untuk pengguna pada zona waktu aplikasi.

## Cakupan saat ini

Hanya fondasi aplikasi, tampilan awal, konfigurasi PostgreSQL, dan infrastruktur pengembangan yang disiapkan. Fitur operasional PKL belum diimplementasikan.
