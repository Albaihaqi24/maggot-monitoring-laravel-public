# Deployment Laravel + MySQL

Aplikasi ini membutuhkan server PHP dan MySQL. Hosting statis seperti Netlify saja tidak dapat menjalankan backend ini. Belum ada target hosting yang dapat dipakai: OCI Always Free mensyaratkan verifikasi kartu dan jalur tersebut dihentikan. Lihat HOSTING_OPTIONS.md untuk opsi serta batasannya; jangan membuat resource berbayar tanpa persetujuan eksplisit.

## Alamat publik tetap: ngrok Free

Alur utama sekarang memakai **Mulai Maggot.cmd**, **Setup Ngrok.cmd**, dan **Hentikan Maggot.cmd** pada folder proyek Laravel. Petunjuk setelah laptop menyala, penyimpanan token lokal, batas Free, dan cara menguji restart ada pada [NGROK.md](NGROK.md). Assigned domain akun belum tersedia karena pengguna mengalami kendala login; jangan menyatakan URL tetap atau restart berhasil sebelum pengujian live.

Cloudflare Quick Tunnel di bagian berikut hanya referensi lama. Menyimpan URL acaknya dalam file tidak mempertahankan alamat tersebut; launcher baru tidak menjadikannya fallback.

## Akses demo sementara: Cloudflare Quick Tunnel (cara lama, URL berubah)

Pemeriksaan 29 Oktober 2026: aplikasi lokal berjalan di 127.0.0.1:8000, tetapi proses cloudflared sedang berhenti. URL sebelumnya https://proteins-ticket-catalogs-minority.trycloudflare.com/login pernah merespons 200 dari laptop; URL publik itu tidak tersedia sampai tunnel dinyalakan kembali. Perintah di bawah akan membuat URL sementara yang baru.

Quick Tunnel gratis, tanpa akun/kartu/domain, dan memberi URL HTTPS `trycloudflare.com` sementara. Siapa pun yang mengetahui URL dapat membuka aplikasi; autentikasi dan izin Owner–Operator Laravel tetap wajib untuk dashboard/data. Jangan bagikan data rahasia atau gunakan ini untuk produksi. URL berganti saat tunnel dibuat ulang; laptop, MySQL, Laravel, dan jaringan harus tetap hidup. Tunnel dapat terputus dan tidak memiliki SLA. Batas resmi saat diperiksa: 200 request bersamaan.

`cloudflared.exe` ditempatkan di `.tools/cloudflared/cloudflared.exe` dari rilis resmi Cloudflare dan tanda tangan digital Cloudflare diverifikasi. Tidak diperlukan akun Cloudflare maupun resource berbayar.

Buka dua terminal PowerShell:

**Terminal 1 — database dan aplikasi lokal**

```powershell
Set-Location 'C:\Maggot\laravel-maggot'
.\scripts\start-mysql.ps1
$port = 8001 # gunakan port kosong yang dicetak/dipilih; launcher utama memilih otomatis
$env:APP_DEBUG = 'false'
$env:SESSION_SECURE_COOKIE = 'true'
$env:TRUSTED_PROXIES = '127.0.0.1'
$env:APP_URL = "http://127.0.0.1:$port"
& 'C:/xampp/php/php.exe' artisan serve --host=127.0.0.1 "--port=$port"
```

Server Laravel hanya bind ke loopback. Jika port 8000 dipakai, pilih port kosong lain dan gunakan nilai yang sama di kedua terminal. `TRUSTED_PROXIES` hanya mempercayai cloudflared lokal agar Laravel membaca skema HTTPS dan host dari forwarded headers. URL route/aset HTTP mengikuti request publik; jangan hardcode URL Quick Tunnel yang berubah. Jangan membuka port MySQL 33307 ke LAN/internet.

**Terminal 2 — tunnel HTTP Laravel saja**

```powershell
$port = 8001 # harus sama dengan port Laravel di Terminal 1
& 'C:\Maggot\.tools\cloudflared\cloudflared.exe' tunnel --protocol http2 --url "http://127.0.0.1:$port"
```

HTTP/2 dipilih karena QUIC/UDP tidak stabil pada jaringan yang diuji; origin Laravel tetap loopback. Buka URL `https://....trycloudflare.com` yang tercetak. Nama baru dapat memerlukan waktu sebelum resolver DNS mengenalinya. Jika muncul error 1033 atau nama tidak ditemukan, periksa terminal cloudflared dan koneksi jaringan; jangan menonaktifkan CSRF atau mengaktifkan debug. `APP_DEBUG=false`, cookie secure, build aset Vite di `public/build`, serta rute tamu ke login diperiksa sebelum tunnel diaktifkan. Jangan membuat `public/hot`; jangan menonaktifkan CSRF, login, atau middleware akses untuk memperbaiki masalah tunnel. Berhenti dengan Ctrl+C di Terminal 2 untuk menutup URL publik, lalu Ctrl+C di Terminal 1 untuk menghentikan Laravel. MySQL lokal tetap berjalan setelahnya.

Perubahan source untuk proxy adalah satu baris `$middleware->trustProxies(at: env('TRUSTED_PROXIES'));` di `bootstrap/app.php`. Untuk mengembalikan source sepenuhnya ke perilaku semula, hapus baris tersebut. APP_DEBUG=false juga disimpan pada .env lokal agar restart tidak mengaktifkan debug. Override secure cookie dan proxy di atas berlaku pada proses Terminal 1 dan hilang saat proses ditutup. Nilai APP_URL tetap menjadi fallback lokal; URL/aset pada request publik memakai host dan HTTPS dari proxy tepercaya.

Fitur sensor dan endpoint penerimaan datanya sudah dihentikan. Migration yang pernah membuat tabel sensor tidak dihapus atau dijalankan ulang; tabel serta data lama tetap tersimpan dan tidak dipakai aplikasi. Jangan menghapus tabel tersebut tanpa backup, pemeriksaan dependensi database, serta migration terpisah yang disetujui.

## 1. Siapkan server dan database

Document root domain harus menunjuk ke **laravel-maggot/public**, bukan folder proyek. Jangan memindahkan index.php ke root. Apache dapat menggunakan public/.htaccess yang disertakan; untuk Nginx gunakan try_files menuju public/index.php sesuai dokumentasi Laravel. Pada OCI, gunakan instance A1 hanya jika Console menandainya **Always Free-eligible** dan tetap dalam kuota Free Tier. Jalankan aplikasi dan MySQL pada VM yang sama; database tidak dikelola oleh OCI dalam rencana ini.

Buat database produksi UTF8MB4 dan user runtime tersendiri. Port MySQL tidak perlu dibuka untuk seluruh internet; batasi ke server aplikasi/jaringan privat. Gunakan TLS jika database remote sesuai persyaratan host. Backup harus tersimpan di luar direktori public dan, untuk pemulihan dari kehilangan VM, juga di luar VM.

Gunakan akun migrator terpisah jika memungkinkan. Migration membutuhkan CREATE/ALTER/INDEX/REFERENCES/TRIGGER dan hak terkait skema; runtime cukup SELECT/INSERT/UPDATE tabel operasional serta DELETE pada sessions/password_reset_tokens/cache bila dipakai. Runtime tidak memerlukan DROP/ALTER/TRIGGER. Activity logs dilindungi dua trigger; runtime tidak memerlukan UPDATE/DELETE pada tabel tersebut.

Dengan binary logging aktif, hosting mungkin mensyaratkan hak tambahan khusus migrator saat CREATE TRIGGER. Minta dukungan DBA/hosting. Jangan menambah SUPER ke user runtime atau menonaktifkan perlindungan global server secara sembarangan. MySQL portable lokal menggunakan skip-log-bin hanya untuk pengembangan tanpa replikasi.

## 2. Instal dan konfigurasi rahasia

Upload source melalui Git atau mekanisme host. Jangan upload .env lokal, .env.testing, database laptop, log, .tools, atau kredensial root. Pada server:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
```

Jika Node tidak tersedia di host, build di CI/mesin pengembang dengan lockfile yang sama lalu upload public/build bersama source. Jangan upload public/hot.

Set environment melalui panel host atau file .env di luar document root:

```dotenv
APP_NAME="Maggot Monitoring"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-produksi-anda
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
MAGGOT_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=host-database-anda
DB_PORT=3306
DB_DATABASE=database_produksi_anda
DB_USERNAME=user_runtime_anda
DB_PASSWORD=REDACTED_CONFIGURE_LOCALLY
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=smtp
MAIL_HOST=host-smtp-anda
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=REDACTED_CONFIGURE_LOCALLY
MAIL_PASSWORD=REDACTED_CONFIGURE_LOCALLY
MAIL_FROM_ADDRESS=noreply@domain-anda
MAIL_FROM_NAME="Maggot Monitoring"
LOG_LEVEL=warning
```

Isi APP_KEY dengan **php artisan key:generate** saat instalasi pertama saja. Jangan mengganti kunci pada setiap deployment. Jangan menaruh password/token dalam argumen shell atau Git. Aktifkan sertifikat HTTPS dan redirect HTTP ke HTTPS. Jika memakai reverse proxy, konfigurasi trusted proxy sesuai alamat host, bukan mempercayai semua alamat tanpa kebutuhan.

User web server harus dapat menulis storage dan bootstrap/cache; source lain cukup dibaca. Hindari chmod 777. Pastikan server menolak akses dotfiles, log dan folder vendor.

## 3. Migration aman

Sebelum menulis database, buka konfigurasi deployment dan periksa HOST, PORT, DATABASE, USER (tanpa menampilkan password). Pastikan bukan database laptop atau testing. Ambil backup dengan fasilitas backup host atau mysqldump melalui credential file privat, misalnya:

```bash
mysqldump --defaults-extra-file=/path/privat/backup.cnf --single-transaction --routines --triggers database_produksi > /backup/di-luar-public/sebelum-deploy.sql
```

Credential file harus dibatasi aksesnya. Verifikasi backup dapat dipulihkan pada database terpisah.

```bash
php artisan config:clear
php artisan migrate:status
php artisan migrate --force
php artisan migrate:status
```

Urutan database baru:
1. 0001_01_01_000000_create_users_table
2. 0001_01_01_000001_create_cache_table
3. 0001_01_01_000002_create_jobs_table
4. 2026_10_28_022417_create_monitoring_tables

Jika migration gagal sebagian, MySQL DDL mungkin sudah tersimpan. Jangan langsung menjalankan ulang, migrate:fresh, atau menghapus tabel. Periksa migration status, tabel, constraints, dan kedua trigger activity_logs_no_update/activity_logs_no_delete. Perbaikan harus berdasarkan kondisi nyata dan backup.

Untuk pembaruan dengan perubahan database, aktifkan maintenance mode jika diperlukan dan pastikan ada rencana rollback kode serta restore database. Migrasi destruktif tidak dijalankan otomatis oleh aplikasi.

## 4. Owner, aset, dan cache

Pada instalasi baru:

```bash
php artisan maggot:create-owner
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Command Owner harus dijalankan interaktif pada SSH/terminal host; password disembunyikan. Command menolak Owner kedua. Jangan jalankan DemoSeeder di produksi. Jika ada Operator terdaftar, Owner menyetujuinya dari halaman Operator.

Aplikasi tahap ini memakai queue sync dan pembaruan dashboard lewat tombol atau filter, sehingga tidak memerlukan worker atau scheduler. Jika kelak beralih ke queued email atau job periodik, worker/scheduler harus ditambahkan dan dipantau.

## 5. Verifikasi dari internet

- /login dan /register dapat dibuka tanpa akun.
- /owner dan /operations mengarahkan tamu ke login.
- Login Owner; buat batch, tugas, harga dan SOP.
- Registrasi Operator di browser lain; pastikan masih pending, lalu setujui sebagai Owner.
- Operator hanya melihat data operasional, tugas dan riwayat sendiri. Coba URL pengelolaan Owner dan ekspor CSV: harus ditolak.
- Input limbah, pakan, biomassa, panen dengan tugas. Pastikan stok dan status berubah sesuai transaksi, hasil muncul setelah muat ulang dari perangkat lain.
- Refresh /owner atau /operator langsung tetap bekerja dengan rewrite ke index.php.
- Logout, coba masuk akun nonaktif, dan reset password melalui email SMTP nyata.
- Periksa log server untuk error tanpa mempublikasikan log atau token.

Backup terjadwal, pemantauan kesehatan, pembaruan keamanan, serta pengujian restore menjadi tanggung jawab operasional host. Aplikasi laptop tetap berhenti ketika laptop mati; hanya deployment server + database online yang membuatnya independen dari laptop.

Acuan resmi: [deployment Laravel 13](https://laravel.com/docs/13.x/deployment), [mail Laravel](https://laravel.com/docs/13.x/mail), [instalasi Livewire 4](https://livewire.laravel.com/docs/4.x/installation).

## Kandidat yang dievaluasi: OCI Always Free (tidak dipilih)

Pendaftaran OCI meminta kartu kredit/debit untuk verifikasi identitas; pengguna tidak bersedia memberikan kartu sehingga jalur OCI saat ini dihentikan. Langkah berikut hanya berlaku jika pilihan ini ditinjau kembali kemudian. Jangan meng-upgrade akun ke Pay As You Go atau membuat resource yang tidak berlabel Always Free tanpa persetujuan eksplisit. Kredit trial US$300 berlaku 30 hari; jangan mengandalkannya untuk biaya setelah trial. Kuota Always Free yang relevan adalah sampai 2 OCPU dan 12 GB RAM A1 serta 200 GB Block Volume di home region, dengan keterbatasan kapasitas.

1. Jika jalur ini disetujui kembali, masuk ke Console OCI dan pastikan akun tetap pada Free Tier. Pilih A1 Flex di home region hanya jika resource ditandai **Always Free-eligible**. Jika kapasitas tidak tersedia, berhenti; jangan beralih ke shape berbayar.
2. Buat VM Ubuntu ARM, siapkan kunci SSH, dan pasang PHP 8.4 beserta ekstensi Laravel, Composer, Node/npm, Nginx, serta MySQL 8.4 ARM. Batasi security list/firewall ke SSH dari alamat yang diperlukan dan HTTP/HTTPS; jangan membuka port MySQL ke internet.
3. Hubungkan domain milik Anda ke public IP VM melalui DNS. Sertifikat HTTPS otomatis (misalnya Let's Encrypt) tidak mengenakan biaya sertifikat, tetapi domain, bila perlu dibeli, dapat berbiaya. Jangan publikasikan IP atau kredensial SSH di chat.
4. Deploy hanya folder **laravel-maggot** dari monorepo; jangan deploy atau mengubah proyek Flutter di folder induk. Document root Nginx tetap `laravel-maggot/public`. Simpan `.env` di VM, bukan Git.
5. Jalankan MySQL pada VM dan ikat ke loopback/private interface saja. Buat database UTF8MB4, user migrator terpisah bila memungkinkan, dan user runtime dengan hak minimum. Pertahankan dukungan trigger audit tanpa memberikan hak global berlebihan.
6. Konfigurasi secret produksi secara privat: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, APP_KEY baru khusus produksi yang persisten, koneksi MySQL localhost, database session, cookie HTTPS, dan SMTP nyata. SMTP/domain dapat memerlukan biaya dari penyedia lain.
7. Build aset dengan lockfile proyek. Sebelum menulis database, periksa host/database/user tanpa menampilkan password. Pada database baru saja, ambil backup awal, periksa status migration, lalu jalankan `php artisan migrate --force` secara eksplisit. Jangan pernah memakai `migrate:fresh`/`refresh` atau menjalankan migration otomatis saat boot.
8. Setelah migration, jalankan `php artisan maggot:deployment-check --production`, tinjau trigger audit, uji pemulihan backup pada database terpisah, lalu bootstrap Owner melalui `php artisan maggot:create-owner` secara interaktif. Jangan membuat akun Owner dengan password tetap di source.

**Risiko ketersediaan:** OCI dapat mereklamasi instance Always Free yang selama 7 hari memenuhi seluruh ambang idle (CPU p95 <20%, network <20%, dan pada A1 memory <20%). Akun yang idle 30 hari atau lebih juga dapat dianggap abandoned. Free Tier tidak memberikan SLA/support penuh. Siapkan backup rutin yang terenkripsi di luar VM dan pantau kesehatan; jangan menjanjikan uptime tanpa batas.

Acuan resmi: [OCI Free Tier dan FAQ](https://www.oracle.com/cloud/free/faq/), [kuota Always Free](https://docs.oracle.com/en-us/iaas/Content/FreeTier/freetier_topic-Always_Free_Resources.htm), [deployment Laravel 13](https://laravel.com/docs/13.x/deployment), [mail Laravel](https://laravel.com/docs/13.x/mail).
