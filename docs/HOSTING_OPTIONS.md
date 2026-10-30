# Pilihan hosting — diperiksa 28 Oktober 2026

## Status: belum ada hosting yang dapat dipilih tanpa kartu

OCI Always Free sempat dipilih untuk dievaluasi, tetapi pendaftarannya meminta kartu kredit/debit untuk verifikasi dan pengguna tidak bersedia memberikannya. Jalur OCI dihentikan. Belum ada akun OCI yang terhubung, VM/database dibuat, migration remote dijalankan, atau URL produksi diterbitkan. Belum ada persetujuan biaya hosting.

Arsitektur yang direncanakan menjalankan aplikasi Laravel + Livewire dan MySQL 8.4 pada satu VM Linux ARM. Oracle mencantumkan kuota Always Free A1 hingga 1.500 OCPU-jam dan 9.000 GB-jam per bulan (setara 2 OCPU dan 12 GB RAM), serta 200 GB Block Volume di home region. Kapasitas A1 dapat tidak tersedia. Aplikasi dan MySQL dikelola sendiri; pembaruan OS, firewall, SMTP, HTTPS/domain, backup, monitoring, dan pemulihan menjadi tanggung jawab pemilik aplikasi.

### Biaya, akun, dan batas availability

- Resource yang benar-benar berlabel **Always Free-eligible** dan tetap dalam kuota: US$0/bulan. Periksa layar ringkasan biaya sebelum membuat setiap resource. Jangan meng-upgrade ke Pay As You Go atau membuat resource berbayar tanpa persetujuan eksplisit.
- Pendaftaran meminta kartu kredit/debit untuk verifikasi. Oracle dapat melakukan authorization hold sementara; dokumentasi menyebut hold bukan tagihan dan biasanya dilepas bank dalam 3–5 hari.
- Kredit trial US$300 hanya berlaku sampai 30 hari atau kredit habis, mana yang lebih dahulu. Ini bukan jaminan semua resource trial gratis setelah masa tersebut; gunakan hanya resource Always Free.
- VM Always Free dapat direklamasi jika selama periode 7 hari CPU p95 <20%, network <20%, dan (untuk A1) memory <20%. Akun yang idle 30 hari atau lebih dapat dianggap abandoned dan ditangguhkan/diakhiri. OCI Free Tier tidak menyediakan SLA dan pengguna Always Free tidak mendapat dukungan Oracle Support penuh.
- Domain khusus, SMTP, backup di luar kuota/lokasi, atau resource tambahan dapat berbiaya pada penyedia masing-masing. Domain dan layanan email tidak termasuk dalam rencana US$0 ini.

Jika kelak persyaratan kartu dapat diterima, OCI Always Free secara teknis dapat menjalankan aplikasi kecil dengan backup serta pemantauan, tetapi reklamasi dan ketiadaan SLA berarti bukan jaminan layanan publik selalu tersedia.

Sumber resmi: [OCI Free Tier dan FAQ](https://www.oracle.com/cloud/free/faq/), [kuota dan kebijakan idle Always Free](https://docs.oracle.com/en-us/iaas/Content/FreeTier/freetier_topic-Always_Free_Resources.htm).

## Alternatif gratis yang diperiksa

### Render Free — tidak cocok untuk produksi Laravel + MySQL

Render Free menyediakan web service serta Postgres/Key Value, bukan MySQL terkelola. Web service tidur setelah 15 menit tanpa trafik masuk, filesystem-nya ephemeral, dan kuota web service gratis 750 jam/bulan; Render secara eksplisit tidak merekomendasikan instance gratis untuk aplikasi produksi. Menjalankan MySQL sendiri pada filesystem ephemeral akan kehilangan data saat restart/deploy. Karena itu opsi ini tidak memenuhi kebutuhan MySQL persisten dan layanan yang selalu siap.

Sumber: [Render Free](https://render.com/docs/free).

### Railway Free/Trial — uji coba, bukan hosting berkelanjutan yang memadai

Trial memberi kredit US$5 sekali selama maksimum 30 hari. Setelah trial, Free memiliki kredit US$1/bulan; volume trial dihapus 30 hari setelah kredit berakhir bila akun tidak di-upgrade. Paket Hobby berharga US$5/bulan dan menyertakan US$5 kredit pemakaian, tetapi komputasi dan storage di atasnya ditagih. Railway mensyaratkan metode pembayaran pascabayar untuk upgrade.

Perkiraan beban kecil untuk aplikasi dan MySQL 24/7 pada Hobby: sekitar **US$13–17/bulan** sebelum pajak/domain/SMTP/backup eksternal. Asumsi: gabungan RAM terpakai 1 GB sepanjang bulan (US$10), CPU rata-rata 0,1–0,25 vCPU (US$2–5), volume MySQL 5 GB (US$0,75), dan egress 10 GB (US$0,50); jumlah tersebut sudah memperhitungkan kredit pemakaian US$5 dalam paket. Pemakaian aktual bergantung pada traffic, memori, query, dan transfer. MySQL perlu dijalankan sendiri pada volume persistent dan backup harus direncanakan.

Sumber: [Railway trial](https://docs.railway.com/pricing/free-trial), [paket dan tarif resource](https://docs.railway.com/pricing/plans).

## Alternatif berbayar: Laravel Cloud Starter

Starter tercantum **US$5/bulan** dengan kredit pemakaian US$5 dan bulan pertama langganan baru gratis. Kredit digunakan untuk compute dan resource; bukan berarti gabungan aplikasi + MySQL gratis. Biaya bergantung pada ukuran/lamanya compute aplikasi, MySQL, storage dan backup; storage/backup MySQL tetap ditagih ketika compute database tidur. Flex dapat scale-to-zero sehingga permintaan pertama setelah tidur sedikit lebih lambat. Periksa estimasi aktual di dashboard sebelum membuat resource.

Harga domain/SMTP dan pajak dapat menambah tagihan. Tidak dipilih saat ini; membuat resource Cloud memerlukan persetujuan biaya terpisah.

Sumber: [harga Laravel Cloud](https://laravel.com/cloud/pricing), [Laravel MySQL dan scale-to-zero](https://laravel.com/cloud/docs/resources/databases/laravel-mysql).

## Status persiapan

- Direktori aplikasi Laravel: `laravel-maggot`; proyek Flutter pada folder induk tidak termasuk deployment.
- CLI OCI tidak tersedia di komputer ini dan konfigurasi OCI belum ada. Akses Console/akun belum diverifikasi; pendaftaran OCI dihentikan karena memerlukan kartu.
- Belum ada resource berbayar dibuat, database remote disentuh, migration dijalankan, atau data lokal dipindahkan.
- Jangan mengirim password, private key, token, `.env`, backup database, atau secret melalui chat.

Tidak ada opsi yang saat ini memenuhi sekaligus semua batasan: tanpa kartu, gratis, MySQL persisten, serta service yang selalu siap untuk produksi. Jika batasan berubah, pilih provider terlebih dahulu; setelah itu ikuti langkah, pemeriksaan database, backup, dan validasi Owner–Operator di [DEPLOYMENT.md](./DEPLOYMENT.md). Resource berbayar tetap memerlukan persetujuan eksplisit.
