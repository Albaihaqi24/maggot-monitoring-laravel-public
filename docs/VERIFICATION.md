# Verifikasi aktual — 29 Oktober 2026

## Proyek dan ruang lingkup

Proyek aktif: C:/Maggot/laravel-maggot, Laravel 13.39.0 + Livewire 4.4.8 + MySQL 8.4.13. Flutter di folder induk tidak diubah. Workspace ini tidak memiliki repository Git untuk membandingkan perubahan; pemeriksaan memakai isi file dan pengujian aktual, bukan klaim dari dokumentasi lama.

Menu/route/controller/service/model sensor sudah sebagian dihapus sebelum pemeriksaan ini. Sisa yang ditemukan menyebabkan dashboard Operator dan unduhan CSV gagal. Tidak ada aplikasi baru atau dependency runtime baru yang dibuat.

## Pembersihan yang dilakukan

- ReportController: hapus import/pembacaan SensorLog, baris dan kolom pengukuran otomatis. CSV hanya memuat sampah, pakan, biomassa, panen dan masalah; rentang WIB, hak Owner dan perlindungan formula tetap diuji.
- Dashboard Operator: hapus pemanggilan komponen environment yang sudah tidak tersedia sehingga halaman dapat dirender kembali.
- Dashboard Owner: hapus relasi device pada audit dan sembunyikan aktivitas historis dengan entity_type sensor_devices/sensor_logs tanpa menghapus audit. Grafik manual biomassa, pakan dan panen dipertahankan.
- Bootstrap: lepas pemuatan routes/api.php yang sudah kosong dan hapus file kosong tersebut. Endpoint penerimaan lama tidak tersedia.
- Hapus import Devices pada pengujian otorisasi, label validasi ambang dan terjemahan aksi perangkat. Factory Settings tidak lagi mengisi konfigurasi ambang; kolom SOP lama tetap diberi nilai fixture agar cocok dengan skema historis.
- Perbarui skrip browser untuk tiga canvas manual serta halaman yang masih tersedia. Tambahkan pemeriksaan tidak ada menu sensor.
- Bersihkan contoh token/payload perangkat dan klaim polling otomatis dari README serta petunjuk deployment. Target aktif adalah tunnel gratis, tanpa hosting berbayar.
- Pint juga merapikan format ManagementService tanpa perubahan perilaku yang disengaja.

Migration historis tetap utuh. Tabel sensor_devices, sensor_logs dan kolom konfigurasi lama tidak dihapus atau dimigrasikan pada database pengguna. Aplikasi tidak membaca pengukuran maupun token dari tabel tersebut. Filter audit hanya mengecualikan nama jenis entitas lama pada tabel audit. Penghapusan fisik membutuhkan backup, pemeriksaan dependensi dan migration terpisah; belum dilakukan.

## Pengujian otomatis

Run final: **67 tes lulus, 275 assertion, 0 gagal/error**, 20,017 detik. Pengujian memakai MySQL maggot_monitoring_test / maggot_test. TestCase menolak target lain sebelum refresh. Tidak ada migrate/fresh/refresh pada database pengguna.

Cakupan meliputi login, registrasi Operator pending, persetujuan/penonaktifan dan pencabutan sesi, pembatasan role/action, batch, stok limbah, pakan, biomassa, maggot/kasgot, tugas, masalah, KPI/FCR, CSV, audit, grafik manual, halaman/endpoint yang dihentikan dan penyimpanan histori audit.

Database pengguna hanya diperiksa lewat migrate:status: keempat migration berstatus Ran. Tidak ada migration tambahan pada database tersebut.

Pint final: passed. Blade view:cache: berhasil. Build Vite 8.3.5: **berhasil**, 2,04 detik, exit 0. Build dijalankan melalui Node portable proyek; Execution Policy sistem tidak diubah.

Aset hasil build:
- app-Bn3TZrK0.css — 55,86 kB
- app-DGNe_Gio.js — 295,98 kB
- charts-gJycSl-K.js — 203,67 kB

## Browser lokal dengan database testing

Chromium headless melalui scripts/verify-browser.cjs: **passed**, 8 kombinasi Owner/Operator × 1440/1024/768/390 px. Sidebar 252 px pada desktop, drawer tertutup pada layar kecil, header 76 px, KPI 4/2/2/1 kolom, tanpa overflow. Screenshot desktop/mobile ditinjau dari hasil tersimpan.

Run browser terdokumentasi sebelumnya lulus dengan dua grafik manual. Skrip kini memeriksa tiga canvas (biomassa, pakan, panen); percobaan ulang browser pada 29 Oktober tidak selesai dan dihentikan. Data ketiga grafik lulus tes fitur dan JavaScript hasil build berhasil, tetapi grafik panen belum diverifikasi secara visual di browser.

Ini bukti pada database testing lokal, bukan login pengguna pada database demo publik. File hasil ada di storage/app/private/ui-verification/results.json beserta screenshot.

## Akses lokal dan tunnel gratis


Saat verifikasi terakhir, Laravel berjalan di http://127.0.0.1:8000 dan MySQL hanya mendengar di 127.0.0.1:33307; port MySQL 3306 tertutup. Server testing port 8001 sudah dihentikan. Cloudflared saat ini **tidak berjalan**, sehingga URL publik Quick Tunnel tidak tersedia sampai tunnel dinyalakan kembali.

Tunnel lama took-definitions-dive-belongs.trycloudflare.com tidak lagi terdaftar di DNS (NXDOMAIN, juga diperiksa melalui DNS Cloudflare). Proses lama dihentikan dan cloudflared dijalankan ulang dengan origin yang sama: http://127.0.0.1:8000. Tunnel QUIC pertama sempat lulus pemeriksaan lalu mengalami timeout jaringan berulang dan error Cloudflare 1033; transport diubah ke HTTP/2. URL HTTP/2 sempat NXDOMAIN sebelum propagasi, lalu DNS Google/Cloudflare memberikan alamat yang valid. HTTPS diverifikasi dengan sertifikat domain, kemudian pemeriksaan akhir melalui DNS biasa laptop juga berhasil. Pengguna sempat melaporkan link belum bisa dibuka dari HP; keberhasilan di HP belum dikonfirmasi. Tidak ada resource berbayar atau akun hosting dibuat.

URL yang pernah berhasil diverifikasi (uji 28 Oktober; tidak aktif saat ini):

https://proteins-ticket-catalogs-minority.trycloudflare.com/login

Hasil HTTPS aktual melalui URL HTTP/2 tersebut (pemeriksaan ulang DNS biasa setelah pulih: login, redirect Owner/Operator, perangkat, .env, log dan error tanpa trace):

| Pemeriksaan | Hasil |
| --- | --- |
| GET /login | 200 |
| GET /owner, /operator, /operations tanpa login | 302 ke login HTTPS domain yang sama |
| GET /devices | 404 |
| POST /api/v1/sensor-readings | 404 |
| POST /logout tanpa CSRF | 419 |
| GET /.env | 404, isi tidak terekspos |
| GET /storage/logs/laravel.log | 403 |
| GET /storage/app/private/releases/ | 403 |
| Route tidak ditemukan, Accept JSON | 404 tanpa trace/exception/file debug |
| CSS dan kedua file JS hasil build | 200, tipe konten benar |

Cookie session Secure, HttpOnly dan SameSite=Lax; cookie XSRF Secure dan SameSite=Lax. Tidak ada tautan aset HTTP pada halaman login HTTPS. Proxy hanya mempercayai 127.0.0.1. CSRF tidak dinonaktifkan. APP_DEBUG=false disimpan di .env lokal; server demo juga sudah memakai override debug=false dan secure cookie=true. Tidak ada public/hot atau symlink storage ke direktori private/log.

Bukti status publik tanpa token/cookie tersimpan di storage/app/private/ui-verification/public-checks.json.

## Batas dan tindakan pengguna

URL aktif saat pemeriksaan, bersifat sementara dan bergantung pada laptop, MySQL, Laravel, cloudflared serta internet tetap hidup. Ini bukan hosting 24/7. Restart tunnel menghasilkan URL lain; ikuti docs/DEPLOYMENT.md.

Tindakan pengguna: coba lagi URL login terbaru di HP/browser lain setelah propagasi DNS, lalu masuk memakai akun yang sudah ada. Jika tetap gagal, catat teks error. Login Owner/Operator dengan akun pengguna, perubahan data pada database pengguna melalui tunnel dan reset lewat SMTP nyata belum diuji pada run ini. Pengujian role dan transaksi sudah lulus di database testing terpisah. Mail lokal masih log, sehingga email reset belum terbukti terkirim ke mailbox nyata. Tidak ada kata sandi akun pengguna yang diubah.
