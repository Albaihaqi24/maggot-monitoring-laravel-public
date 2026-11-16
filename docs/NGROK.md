# Alamat tetap untuk demo Maggot Monitoring

Proyek: `C:\Maggot\laravel-maggot`. Aplikasi tetap Laravel + Livewire + MySQL lokal. Fitur sensor tidak digunakan. Laptop dan internet harus menyala; alamat tetap tidak membuat aplikasi tersedia ketika laptop mati.

## Status yang benar-benar sudah diperiksa

29 Oktober 2026:

- Agent resmi ngrok **3.39.13** terpasang pada `C:\Maggot\.tools\ngrok\ngrok.exe`, dengan tanda tangan valid dari ngrok, Inc.
- Launcher lokal dan pengujian keamanan/proses tersedia. **28 assertion launcher lulus**, termasuk pengulangan izin folder privat, penolakan domain yang salah, penjagaan kredensial saat mengubah environment, lock startup bersamaan, identitas PID, dan penghentian child fixture milik pengujian.
- **67 tes aplikasi lulus, 275 assertion**, pada MySQL testing terpisah. Browser testing lulus untuk Owner/Operator pada 8 kombinasi ukuran layar; penyimpanan, grafik manual, pembaruan Livewire, dan logout berjalan tanpa error JavaScript.
- Pemeriksaan launcher dua kali tanpa konfigurasi berhenti dengan pesan yang sama; tidak membuat tunnel acak. Pada pemeriksaan Start tanpa konfigurasi, `.env` tidak berubah dan tidak ada proses layanan tambahan.
- Pengguna mengonfirmasi paket Free dan menyelesaikan setup authtoken lokal pada prompt tersembunyi. Agent berhasil membuka **https://finch-gorgeous-speller.ngrok-free.dev**. Pengujian 29 Oktober memakai target HTTP **127.0.0.1:8000**; launcher sekarang memilih port lokal kosong pada rentang 8000–8010. Kredensial tidak dimasukkan ke repository.
- **Restart tunnel live berhasil diuji:** agent dihentikan, jumlah proses ngrok menjadi nol, login lokal tetap HTTP 200, kemudian agent baru dijalankan. API lokal ngrok menunjukkan URL yang identik dan login publik kembali HTTP 200. Ini menguji restart tunnel, bukan reboot Windows penuh.
- Pengulangan Start ketika layanan aktif tidak mengganti PID atau menambah jumlah proses PHP/MySQL/ngrok. `.env` memakai APP_URL domain akun, APP_DEBUG=false, SESSION_SECURE_COOKIE=true, TRUSTED_PROXIES=127.0.0.1. Tidak menjalankan migration atau seeder dan tidak mengubah data pengguna.
- **Pemeriksaan HTTPS publik langsung:** form login dan field CSRF tersedia; dashboard tamu dialihkan HTTP 302 ke login pada domain HTTPS yang sama; cookie sesi Secure dan HttpOnly; `.env` HTTP 404, log HTTP 403, `/phpmyadmin` dan `/mysql` HTTP 404. Seluruh tiga aset build (CSS, JavaScript aplikasi, chunk grafik) HTTP 200; HTML login tidak mengacu ke localhost atau Vite.
- **Belum diverifikasi melalui ngrok live:** login Owner/Operator, akses sesuai role setelah login, aksi Livewire, penyimpanan/muat ulang data, dan logout. Pengujian tersebut menunggu tindakan pengguna di browser; hasil tes database testing di atas bukan bukti pengujian akun/data aktif melalui tunnel.

## Mengapa link Cloudflare kemarin berubah

Cloudflare Quick Tunnel memberikan nama sementara ketika proses baru dibuat. Menyimpan nama tersebut dalam file hanya menyimpan teks; tidak mencadangkan atau mengaktifkan kembali alamat itu. Launcher baru tidak menjalankan Quick Tunnel dan tidak mengganti domain akun dengan URL acak ketika gagal.

## Ketentuan gratis yang diperiksa

ngrok Free menyediakan satu assigned dev domain akun yang dapat dipakai lagi setelah agent restart. Domain akun pengguna, autentikasi agent, dan halaman login live sudah diverifikasi; domain custom tidak digunakan.

Batas yang diperiksa: **1 GB transfer keluar/bulan**, **20.000 request HTTP/bulan**, hingga **3 endpoint online**, **3 agent**, satu pengguna dan satu dev domain. Request aset/Livewire ikut memakai kuota. Sesi tidak memiliki timeout bawaan, tetapi tetap tunduk pada kuota dan status akun.

Browser dapat menampilkan peringatan ngrok: klik **Visit Site**; cookie menyembunyikannya selama tujuh hari. Header pengujian `ngrok-skip-browser-warning` hanya melewati peringatan penyedia, bukan autentikasi/CSRF aplikasi. Tidak membeli paket untuk menghilangkan peringatan.

Sumber resmi: [batas Free dan dev domain](https://ngrok.com/docs/pricing-limits/free-plan-limits), [download Windows](https://ngrok.com/download/windows), [config v3](https://ngrok.com/docs/gateway/agent/config/v3), [CLI HTTP](https://ngrok.com/docs/gateway/agent/cli).

## Setup satu kali — setelah login akun berhasil

1. Buka https://dashboard.ngrok.com/signup dan login/daftar dengan akun sendiri. Pastikan paket **Free**. Jika diminta kartu, upgrade, atau pembayaran untuk domain tersebut, berhenti; jangan menyetujuinya.
2. Di dashboard buka **Domains** (`https://dashboard.ngrok.com/domains`). Cari assigned development domain yang sudah diberikan, misalnya `nama-yang-diberikan.ngrok-free.app`. Jangan memesan custom domain atau domain berbayar. Jika tidak ada, berhenti dan periksa status akun, bukan memakai nama buatan.
3. Buka halaman **Your Authtoken** (`https://dashboard.ngrok.com/get-started/your-authtoken`). Token hanya disalin untuk dimasukkan pada prompt lokal berikut. Jangan kirim token/password/OTP ke chat, source, tangkapan layar, atau repository.
4. Klik dua kali **`Setup Ngrok.cmd`** di folder proyek. Ketik `FREE` hanya setelah paket akun benar-benar dipastikan. Masukkan domain tadi, lalu tempel token pada prompt tersembunyi. Tidak ada token di argumen command maupun riwayat PowerShell.
5. Setup memeriksa format konfigurasi ngrok secara lokal. Ini belum membuktikan token diterima atau domain tersedia; verifikasi live terjadi pada Start.

Konfigurasi berada di `%LOCALAPPDATA%\MaggotMonitoring`, di luar repository. `ngrok.yml` berisi token dalam format YAML standar ngrok dan dilindungi DACL hanya untuk pengguna Windows ini serta SYSTEM. Jangan membagikan folder atau log di sana. `settings.json` menyimpan URL yang dipilih dan konfirmasi Free, tanpa token. Tidak menimpa konfigurasi ngrok global milik aplikasi lain.

Setup memperbarui hanya `APP_URL`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES=127.0.0.1`, dan `ASSET_URL` kosong pada `.env`. APP_KEY serta kredensial/database dipertahankan. Penggantian file environment bersifat atomic. Jangan mengubah assigned domain atau akun sesudah membagikan link jika ingin URL tetap sama.

## Setiap laptop dinyalakan

1. Aktifkan internet.
2. Klik dua kali **`Mulai Maggot.cmd`** pada `C:\Maggot\laravel-maggot`.
3. Tunggu pesan **BERHASIL** beserta URL lokal dan publik. Gunakan link publik yang sama dari `settings.json`, bukan link Quick Tunnel lama.

Launcher memeriksa executable dan identitas pemilik port sebelum memulai proses. Port yang sudah dipakai layanan lain dilewati; port lokal kosong pertama pada rentang 8000–8010 dipilih. MySQL memakai konfigurasi/datadir lama pada loopback `127.0.0.1:33307`; tidak ada inisialisasi datadir, migration, seeder, reset, atau pembuatan database. Laravel dan ngrok menggunakan port terpilih yang sama. Halaman login harus memuat judul Maggot Monitoring, form email/kata sandi, dan konfigurasi proxy HTTPS yang benar; respons HTTP/JSON saja tidak dianggap sukses. Aset harus sudah dibuild dan `public/hot` tidak boleh aktif. ngrok dipanggil sebagai tunnel HTTP menuju `http://127.0.0.1:<port-terpilih>` dengan `--url` domain yang tersimpan; tidak ada endpoint TCP/MySQL.

Launcher memeriksa domain aktual melalui API agent loopback 4040, lalu memeriksa halaman login HTTPS publik. Local traffic inspection dinonaktifkan. Kegagalan akun, kuota, internet atau domain menghasilkan error; tidak ada fallback ke URL acak, upgrade, atau perubahan firewall. Menjalankan launcher lagi memakai layanan yang cocok dan lock mencegah dua startup bersamaan.

Launcher `.cmd` memakai `RemoteSigned` hanya untuk proses PowerShell yang menjalankan script lokal ini. Tidak menjalankan `Set-ExecutionPolicy`, tidak mengubah kebijakan permanen, dan tidak melewati Group Policy organisasi. Jika kebijakan organisasi menolak, minta administrator menandatangani/mengizinkan script; jangan melemahkan kebijakan sistem.

## Menghentikan atau memulai ulang

- Klik **`Hentikan Maggot.cmd`**. Ini menghentikan hanya proses yang dicatat sebagai milik launcher dengan PID, waktu pembuatan, executable, dan marker yang cocok. Proses yang sudah aktif sebelum launcher dipakai ulang dan tidak diambil alih.
- Jika MySQL memang dimulai launcher, Stop memakai event shutdown bersih monitor MySQL 8.4 Windows; tidak force-kill database. Jika event/izin gagal, launcher memberi error dan membiarkan database tetap hidup. MySQL yang telah berjalan sebelumnya tidak dihentikan; shutdown Windows secara normal akan menutupnya.
- Untuk menguji restart tunnel saja, dari PowerShell di folder proyek:

```powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\public.ps1 -Action StopTunnel
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\public.ps1 -Action Start
```

Catat URL sebelum dan sesudah, buka login dari perangkat lain, lalu uji login Owner/Operator, Livewire, simpan/muat ulang, grafik, logout, serta penolakan tamu. **Jangan menandai restart berhasil hanya karena agent berjalan.** Restart agent dan HTTP 200 pada domain identik sudah diuji 29 Oktober 2026; pengujian akun dan penyimpanan live masih menunggu pengguna.

Pemeriksaan tanpa memulai layanan: gunakan `-Action Check`. Status proses milik launcher: `-Action Status`. Script lama `scripts/start.ps1` hanya untuk akses lokal dan bukan launcher domain tetap.

## Jika gagal

- **Kendala login akun:** sampaikan teks error/tahap saja. Jangan bagikan password, OTP, token, atau cookie.
- **Domain/kredensial belum dikonfigurasi:** selesaikan setup; belum ada URL tetap yang bisa dibagikan.
- **Domain perlu pembayaran/kartu:** hentikan langkah tersebut. Jangan memakai custom domain; evaluasi dev domain Free yang diberikan akun. Jika akun tidak menyediakannya, target belum terpenuhi dan alternatif perlu disepakati secara terbuka.
- **Kuota habis/agent/domain bentrok:** periksa Usage dan endpoint akun. Tunggu kuota pulih atau hentikan agent milik akun lain yang memang Anda kelola; jangan meng-upgrade otomatis.
- **Port lokal dipakai aplikasi lain:** launcher melewati port tersebut dan mencoba port kosong berikutnya hingga 8010. Jika seluruh rentang dipakai, launcher berhenti tanpa mengambil alih proses.
- **Aset/konfigurasi Laravel:** buat build production terlebih dahulu. Jika config dicache, jalankan `php artisan config:clear` dari proyek Laravel lalu ulangi. Jangan menonaktifkan CSRF, login atau role untuk memperbaiki Livewire.

Tidak diperlukan paket berbayar. Belum ada biaya/resource berbayar diaktifkan dalam pekerjaan ini.


## Kestabilan server lokal

Mulai Lokal.cmd memakai mode Local tanpa persyaratan ngrok dan tidak membuat tunnel acak. Laravel berjalan di latar belakang dengan --no-reload dan --tries=1. Cookie sesi mengikuti HTTP lokal atau HTTPS dari proxy loopback tepercaya; HTTPS tetap Secure. Penulisan environment yang isinya sama kini tidak mengganti file/timestamp, sehingga tidak memicu restart server lama. Deteksi listener menangani metadata PID 0 dengan koneksi TCP nyata dan identitas executable/proyek yang diverifikasi; tidak mengambil alih layanan lain.

Pada pemeriksaan 29 Oktober, MySQL/Laravel/tunnel masih hidup dan tidak ada fatal error baru ketika masalah dilaporkan. Pengujian terpisah enam siklus login-refresh-logout Owner/Operator lulus. Gejala awal putus saat login belum direproduksi, sehingga perbaikan startup ini bukan klaim bahwa seluruh gangguan jaringan/login sudah terselesaikan.
