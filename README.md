# Maggot Monitoring

Aplikasi satu unit budidaya: Laravel 13, Livewire 4, PHP 8.4, MySQL 8.4, Tailwind 4, Chart.js 4. Proyek lama di folder induk tidak diubah.

## Launcher alamat publik tetap

Launcher baru: **Mulai Maggot.cmd**. Setup sekali melalui **Setup Ngrok.cmd** setelah login ngrok Free dan assigned dev domain akun tersedia. Token dimasukkan pada prompt lokal tersembunyi dan disimpan di luar repository. Setelah laptop menyala: aktifkan internet, klik Mulai Maggot.cmd, tunggu BERHASIL, lalu gunakan link yang sama. Hentikan proses milik launcher melalui **Hentikan Maggot.cmd**.

**Status 29 Oktober 2026: login publik tersedia di https://finch-gorgeous-speller.ngrok-free.dev/login. Autentikasi agent berhasil; tunnel dihentikan dan dijalankan ulang dengan URL identik serta login HTTP 200. Pengulangan Start tidak membuat proses ganda.** Login Owner/Operator, aksi Livewire, dan penyimpanan melalui URL publik masih menunggu pengujian pengguna. Launcher tidak menggunakan URL acak jika konfigurasi/akun gagal. Tidak ada paket berbayar diaktifkan. Lihat [langkah, batas Free dan hasil pengujian](docs/NGROK.md).

## Mulai di laptop ini — akses lokal saja

Klik dua kali **Mulai Lokal.cmd** untuk menjalankan MySQL/Laravel di latar belakang tanpa akun ngrok. Tunggu BERHASIL, lalu buka URL yang dicetak (port 8000, atau port kosong berikutnya hingga 8010 jika 8000 dipakai). Jendela launcher boleh ditutup; Hentikan Maggot.cmd menghentikan proses milik launcher. Mode ini tidak menyalakan atau mengganti tunnel.


Opsi terminal untuk debugging (jendela harus tetap terbuka; untuk pemakaian biasa gunakan Mulai Lokal.cmd di atas). Buka PowerShell di **C:\Maggot\laravel-maggot**:

```powershell
.\scripts\start.ps1
```

Buka URL yang dicetak. Skrip menyalakan MySQL terpisah pada loopback **33307** dan server Laravel pada port kosong pertama di rentang 8000–8010. Tidak menggunakan MariaDB XAMPP dan tidak mengubah layanan port 3306. Tutup server dengan Ctrl+C. Data MySQL berada di folder induk `.tools/laravel/mysql-data`; jangan hapus folder itu.

Pada terminal PowerShell kedua, buat Owner pertama:

```powershell
.\scripts\artisan.ps1 maggot:create-owner
```

Isi nama, email, dan kata sandi minimal 12 karakter dua kali (maksimal 72 byte). Kata sandi tidak ditampilkan dan tidak menjadi argumen command. Tidak ada akun/password Owner bawaan. Command menolak jika Owner sudah ada. Jangan kirim kata sandi ke chat.

Login Owner → buat batch → Operator mendaftar lewat halaman Daftar → Owner membuka Operator dan menyetujui → Operator login → input limbah masuk → pakan dari stok tersebut → biomassa → panen. Pilih tugas terkait agar otomatis selesai. Panen akhir menutup batch dan membatalkan tugas batch lainnya. Catatan yang telah disimpan tidak dapat dihapus lewat UI; periksa isian sebelum menyimpan.

Sesuaikan harga acuan maggot dan kasgot di Pengaturan. Harga yang sudah tersalin ke catatan panen tidak berubah saat harga acuan diperbarui.

## Struktur

- `app/Models`: data, cast DECIMAL, relasi.
- `app/Livewire`, `resources/views/livewire`: halaman dan form.
- `app/Policies`, `app/Http/Middleware`: izin dan pemeriksaan akun aktif.
- `app/Services`: transaksi operasional, audit, manajemen, KPI.
- `app/Support`: aturan validasi, desimal BCMath, waktu WIB/UTC.
- `database/migrations`, `database/factories`, `database/seeders`.
- `tests/Feature`: skenario perilaku dan keamanan pada MySQL khusus.

Identitas petugas selalu dari session. Registrasi menghasilkan Operator pending, tanpa pilihan role. Penonaktifan mencabut session tersimpan, dan setiap action memeriksa status terbaru. Trigger MySQL menolak UPDATE/DELETE audit.

Pencatatan operasional (`/operator/operations`) dan pelaksanaan tugas hanya untuk Operator aktif. Owner menjadwalkan, membatalkan dan memantau tugas, mengelola batch/akun/pengaturan/keuangan, serta membaca laporan; Owner tidak boleh mencatat pekerjaan lapangan atau menyelesaikan tugas Petugas. Pilihan pelaksana dan validasi server hanya menerima Operator aktif. Data historis tetap dipertahankan. URL lama `/owner/operations` mengarahkan Owner ke ringkasan dengan penjelasan, tanpa membuka formulir. Profil tetap terpisah di `/owner/profile` dan `/operator/profile`; `/operations` dan `/profile` lama mengarah sesuai akun aktif. Middleware role juga berlaku pada pembaruan Livewire. State operasional, profil, dan dashboard Petugas terikat pada ID serta role akun yang membuka halaman; jika akun/role berubah, aksi lama dihentikan sebelum menyimpan dan halaman diarahkan ke ruang kerja akun aktif dengan pemberitahuan. Sesi yang sudah keluar/berakhir diarahkan ke Login, akun pending ke halaman persetujuan, dan akun nonaktif dikeluarkan. Pengalihan tidak mengirim ulang formulir.

Tab dalam satu profil browser berbagi sesi login. BroadcastChannel memberi tahu tab lain saat akun berubah, tanpa membagikan token, password atau cookie. Jika browser tidak mendukungnya, server tetap memeriksa setiap navigasi dan aksi; konflik sesi Livewire (409 khusus sesi), sesi berakhir (401), atau CSRF lama (419) memicu pemulihan. Penolakan izin tindakan biasa (403) tetap berlaku. Tidak menyimpan token autentikasi di LocalStorage/SessionStorage dan tidak menonaktifkan CSRF. Untuk memakai Owner dan Petugas sekaligus, gunakan profil browser berbeda atau jendela privat. Setelah pembaruan ini, muat ulang tab lama sebelum mengisi formulir kembali; isian yang belum disimpan dapat hilang saat berpindah akun.

## Instalasi di mesin lain

Butuh PHP **8.4+** (BCMath, PDO MySQL, intl untuk utilitas CLI, mbstring, OpenSSL, cURL, fileinfo, DOM/XML, tokenizer, Ctype; ZIP untuk Composer), Composer 2, Node 24 LTS + npm, **MySQL 8.4**. Jangan menggunakan SQLite untuk tes.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Buat database UTF8MB4 `maggot_monitoring` dan user aplikasi tersendiri. Isi DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env, APP_URL serta APP_KEY. Jangan commit .env.

Di laptop ini dependency portable sudah dipasang di folder induk .tools; wrapper scripts/composer.ps1 dan scripts/npm.ps1 tersedia. PHP memakai C:/xampp/php/php.exe. Konfigurasi .env lokal sudah dibuat dengan password acak, bukan .env.example.

Sebelum migration, pastikan database target benar (lihat nilai DB_HOST/DB_DATABASE, jangan bagikan password). Untuk database berisi data, backup dahulu.

```bash
php artisan migrate:status
php artisan migrate
php artisan maggot:create-owner
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Jika port 8000 dipakai, gunakan port kosong lain; `scripts/start.ps1` memilih dan mencetak port yang tersedia secara otomatis.

Urutan migration mengikuti timestamp: users → cache → jobs → create_monitoring_tables. Jangan menjalankan migrate:fresh/refresh pada database pengembangan atau produksi. Migration monitoring membuat constraint dan trigger audit. MySQL lokal portable memakai skip-log-bin; hosting dengan binary log mungkin memerlukan akun migrator/DBA yang berhak membuat trigger. Jangan memberikan SUPER ke user aplikasi hanya untuk mengatasi error migration. Jangan menjalankan ulang migration parsial tanpa inspeksi tabel dan backup.

## Data demo opsional

Tidak ada data operasional simulasi secara otomatis. Buat Owner dan setujui setidaknya satu Operator aktif lebih dahulu, kemudian jika memang ingin contoh:

```powershell
.\scripts\artisan.ps1 db:seed --class=DemoSeeder
```

Hanya local/testing; kode batch berlabel DEMO, tidak menggandakan data saat dijalankan ulang. Demo menambah data ke database yang sedang terpilih; jangan dipakai untuk laporan operasional nyata. Tidak ada kredensial contoh yang dibuat.

## Definisi angka

- KPI bulanan memakai kalender WIB dari tanggal 1 sampai sebelum tanggal 1 bulan berikutnya. Penyimpanan timestamp UTC; tampilan operasional WIB.
- Panen maggot dan kasgot dijumlah dari log panen periode terpilih.
- Limbah dimanfaatkan = pemberian pakan aktual / 1000 ton. Limbah masuk terpisah; keduanya tidak dijumlahkan sebagai limbah terolah.
- Estimasi pendapatan = hasil maggot/kasgot × harga yang disalin dari pengaturan **saat pencatatan panen**. Bukan laba dan bukan penerimaan kas.
- FCR seluruh batch selesai = total pakan / hasil maggot pada **kelompok batch selesai yang sama**, termasuk batch selesai yang diarsipkan. Bukan FCR bulanan. Jika ada batch selesai tanpa pakan atau hasil positif, tampilkan Belum tersedia.
- Grafik biomassa memakai hingga 60 penimbangan manual terakhir untuk batch dan periode terpilih. Grafik pakan memakai total harian WIB dari pemberian pakan yang dicatat.
- Stok limbah berkurang dari pemberian pakan yang mengacu pada penerimaan tertentu. Transaksi dan kunci database mencegah penggunaan stok melebihi sisa.
- Pengiriman ulang operasi dengan UUID sama dan isi sama mengembalikan catatan sebelumnya; UUID yang dipakai ulang untuk isi lain ditolak. Antarmuka menonaktifkan tombol saat menyimpan.

## Email dan pemulihan

Lokal memakai MAIL_MAILER=log. Minta reset di /forgot-password, lalu baca tautan dalam **storage/logs/laravel.log** secara lokal. Log berisi tautan sensitif; jangan dipublikasikan atau ditempel ke chat. Tautan satu kali mengikuti expiry broker Laravel (60 menit). Reset mencabut session lama.

Produksi perlu SMTP nyata: MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_SCHEME (smtp atau smtps sesuai penyedia), MAIL_FROM_ADDRESS dan MAIL_FROM_NAME. Atur APP_URL ke domain HTTPS sebelum mengirim tautan. Uji pengiriman ke mailbox Anda; mail log lokal bukan bukti email terkirim. Tidak ada kewajiban verifikasi email tahap ini; Owner menyetujui Operator.

## Skema lama

Fitur sensor dan endpoint penerimaan datanya sudah dihentikan. Migration lama dan data yang mungkin sudah ada tetap dipertahankan dan tidak digunakan oleh aplikasi.

## Pengujian dan build

Database tes wajib terpisah: `maggot_monitoring_test`, user `maggot_test` yang hanya berhak ke database itu. .env.testing privat telah disiapkan di laptop ini. Di mesin lain, buat .env.testing dari .env.example dengan APP_ENV=testing, APP_KEY khusus, DB_DATABASE=maggot_monitoring_test, DB_USERNAME=maggot_test, dan password user tes.

TestCase memeriksa environment, driver, nama DB dan user **sebelum** refresh database. PHPUnit memaksa driver MySQL dan nama database tes. Jangan menggunakan kredensial produksi. Tes membuat ulang tabel **hanya DB tes**, lalu setiap skenario diisolasi transaksi.

```powershell
.\scripts\artisan.ps1 test
# Formatter
C:\xampp\php\php.exe vendor/bin/pint --format agent
.\scripts\npm.ps1 run build
```

Atau jika dependency ada di PATH:

```bash
php artisan test
vendor/bin/pint --format agent
npm run build
```

Lihat [hasil verifikasi](docs/VERIFICATION.md) dan [deployment PHP/MySQL](docs/DEPLOYMENT.md). Hasil pengujian terbaru dicatat setelah dijalankan. Email reset melalui SMTP nyata belum diverifikasi.

## Batas operasional

Tidak ada queue worker/scheduler/WebSocket yang diperlukan tahap ini: pekerjaan sinkron dan dashboard diperbarui melalui tombol muat ulang atau perubahan filter. Backup rutin dan restore drill tetap diperlukan.

Server laptop berhenti jika laptop mati/sleep. Agar independen dari laptop, pindahkan **Laravel dan MySQL** ke hosting online. Build frontend statis Netlify saja tidak menjalankan backend PHP ini. Akses demo memakai Cloudflare Quick Tunnel; lihat status aktual dan langkah menjalankannya di docs/VERIFICATION.md dan docs/DEPLOYMENT.md.

## Tampilan dan target hosting

Sidebar desktop 252 px pada viewport mulai 1100 px; layar lebih kecil menggunakan hamburger/drawer tertutup. Header ringkas dan KPI langsung tampil. Operator memiliki aksi cepat dan batch siap panen. Role, validasi serta transaksi tetap diperiksa server.

Konfigurasi akses demo memakai **Cloudflare Quick Tunnel gratis**, tanpa akun/kartu dan tanpa hosting berbayar. Laptop, Laravel dan MySQL harus tetap hidup. Ikuti [langkah tunnel](docs/DEPLOYMENT.md#akses-demo-sementara-cloudflare-quick-tunnel); URL publik baru tercetak ketika tunnel dijalankan. Owner lokal yang sudah dibuat tetap tersedia; jangan membuat Owner kedua.

```powershell
.\scripts\artisan.ps1 maggot:deployment-check --production
.\scripts\package-release.ps1
```

Command check hanya membaca target/config/skema, tanpa migration. ZIP source dan build tersimpan di storage/app/private/releases; tidak berisi .env asli, data atau dependency. Jalankan composer install --no-dev pada host. Backup/restore dan urutan migration ada pada docs/DEPLOYMENT.md.

## Penjualan dan biaya (Owner)

Menu **Penjualan & biaya** (`/finance`) mencatat pembeli, penjualan maggot/kasgot dari satu catatan panen, pembayaran bertahap, dan biaya umum atau per batch. Stok maggot dan kasgot dihitung terpisah; jumlah terjual tidak boleh melebihi panen, dan pembayaran tidak boleh melebihi sisa tagihan. Permintaan yang diulang memakai ID sama tidak menggandakan catatan. Semua penyimpanan keuangan dicatat dalam audit.

Harga transaksi diisi pada penjualan. Harga acuan panen di Pengaturan tetap digunakan untuk estimasi panen; estimasi tersebut tidak menambah penjualan atau uang masuk. Satu penjualan memuat satu produk dari satu catatan panen. Setelah menyimpan penjualan, catat pembayaran pada tab Pembayaran, termasuk untuk penjualan yang langsung lunas.

Ringkasan mengikuti bulan WIB: **penjualan** berdasarkan tanggal transaksi, **pembayaran** berdasarkan tanggal uang diterima, **biaya** berdasarkan tanggal biaya dikeluarkan, **laba berdasarkan biaya tercatat = penjualan - biaya**, dan **selisih kas = pembayaran - biaya**. Piutang menampilkan seluruh sisa tagihan sampai saat ini, terlepas dari filter bulan. Biaya yang tidak dicatat belum masuk perhitungan laba. Ekspor CSV keuangan tersedia per bulan dan hanya dapat diakses Owner.

Schema baru disediakan oleh `database/migrations/2026_11_16_093254_create_finance_tables.php` (tabel `sales`, `sale_payments`, `expenses`). Startup tidak menjalankan migration. Pada database yang belum diaktifkan, halaman menampilkan pemberitahuan dan tidak membaca tabel keuangan yang belum ada. Pada 16 November 2026, pengguna menyetujui aktivasi dan hanya migration tersebut diterapkan ke `maggot_monitoring`, setelah backup privat 21 tabel dibuat. Database aktif kini berisi 24 tabel, tiga tabel keuangan masih kosong, dan jumlah data bisnis lama tetap sama. Migration historis dan data lama tidak diubah. Jangan menjalankan ulang migration secara sembarangan; periksa status terlebih dahulu.

Verifikasi pengembangan 16 November 2026: 88 tes / 335 assertion lulus di MySQL testing terpisah, build Vite berhasil, browser menguji penjualan-refresh, cicilan, pelunasan, biaya, laba, CSV, penolakan Operator, serta layar 1440/390 px tanpa error JavaScript. Schema aktif sudah diperiksa sesudah aktivasi; pengujian yang menulis transaksi dan pembayaran tetap hanya memakai akun/database testing. Login aktif HTTP 200; halaman serta CSV keuangan tamu dialihkan ke login. Tidak memasukkan transaksi contoh ke database aktif.

## Melihat database lokal di phpMyAdmin

Web memakai MySQL 8.4 pada `127.0.0.1:33307`, database `maggot_monitoring`, akun `maggot_app`. MariaDB bawaan XAMPP pada port 3306 adalah instance berbeda, sehingga database dengan nama sama di sana tidak menunjukkan data web ini.

Pada laptop ini buka http://127.0.0.1/phpmyadmin/index.php?server=2 dan pilih profil **Maggot Monitoring - MySQL 8.4 (33307)**. Login memakai akun database `maggot_app` dan nilai `DB_PASSWORD` dari `.env` lokal, bukan sandi akun Owner web. Profil menggunakan autentikasi cookie; password database tidak disimpan dalam konfigurasi phpMyAdmin. Apache tetap membatasi phpMyAdmin ke akses lokal. Konfigurasi laptop ini berada di `C:\xampp\phpMyAdmin\config.inc.php`; backup sebelumnya tersimpan privat di `%LOCALAPPDATA%\MaggotMonitoring\backups` dan tidak masuk repository.

Form tugas pakan/panen hanya menawarkan batch aktif atau siap panen. Ketika seluruh batch selesai/diarsipkan, form memberi penjelasan dan tautan membuat batch baru; riwayat tetap tersimpan. Tugas umum/kebersihan boleh tanpa batch. Mengganti jenis tugas mempertahankan judul, petugas dan tenggat. Input operasional sebaiknya melalui web agar validasi, relasi, dan audit tetap dijalankan.

## Mengulang pengujian browser

```powershell
.\scripts\artisan.ps1 test
.\scripts\artisan.ps1 db:seed --class=BrowserTestSeeder --env=testing
.\scripts\browser-server.ps1
```

Pada terminal lain: node scripts/verify-browser.cjs. Playwright dipasang terpisah di .tools/laravel-browser pada folder induk; Chrome memakai instalasi lokal. Mesin lain dapat mengatur PLAYWRIGHT_MODULE_PATH dan CHROME_PATH. Skrip hanya mengakses loopback 8001 dan akun fixture. Jangan menjalankan phpunit bersama server uji karena tes membuat ulang tabel DB testing. Screenshot/laporan tersimpan privat di storage/app/private/ui-verification.

Untuk regresi sesi antar-tab saja, jalankan `node scripts/verify-browser.cjs --session-only`. Skenario mencakup notifikasi antar-tab, pemulihan ke role aktif, penolakan snapshot lama, browser tanpa BroadcastChannel, CSRF kedaluwarsa, logout, serta memastikan isian lama tidak tersimpan.
