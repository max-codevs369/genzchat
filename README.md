# GenZ Chat

Aplikasi chat buat ngobrol bareng teman, rasanya mirip WhatsApp tapi jalan langsung di browser dan bisa dipasang di HP sebagai aplikasi.

**Coba langsung:** https://chat.mibersduoanam.my.id

## Apa saja yang bisa dilakukan

Kirim pesan teks, foto, file, stiker, dan pesan suara. Pesan muncul seketika, lengkap dengan centang terkirim dan dibaca, tanda online, terakhir dilihat, dan tulisan "mengetik…".

Pesan bisa dibalas, diteruskan, disematkan, diberi bintang, diedit sampai 15 menit, diberi reaksi (dan reaksinya bisa ditarik lagi), atau dihapus untuk semua orang.

Ada status 24 jam beserta daftar siapa yang sudah melihat, telepon suara dan video satu lawan satu, serta telepon grup sampai 8 orang. Notifikasi tetap masuk walau aplikasinya ditutup, dan panggilan masuk bisa diangkat atau ditolak langsung dari notifikasi.

Setiap kali masuk, kode 6 angka dikirim ke email, jadi akun tidak bisa dipakai orang lain hanya dengan kata sandi.

## Dibangun dengan

Laravel 12, Livewire 4, dan [WireChat](https://github.com/wirechat/wirechat) yang tampilannya sudah banyak diubah. Pesan realtime lewat Pusher, telepon memakai WebRTC, notifikasi memakai Web Push, dan tampilan dibuat dengan Tailwind CSS 4 dan Alpine.js. Di server memakai PostgreSQL; untuk pengembangan di laptop MySQL juga bisa.

## Menjalankan di laptop

Butuh PHP 8.3, Composer, Node.js, dan MySQL atau PostgreSQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan webpush:vapid
php artisan migrate
npm run build
php artisan serve
php artisan queue:work --queue=high,messages,default
```

Isi `.env` dengan koneksi database, akun Pusher (`PUSHER_*`), dan SMTP untuk kirim kode login (`MAIL_*`). Queue worker wajib jalan, karena pesan realtime, notifikasi, dan email kode lewat antrean.

Untuk menjalankan tes:

```bash
php artisan test
```

## Telepon di jaringan yang ketat

Di jaringan seluler dan banyak WiFi kantor atau kampus, dua HP sering tidak bisa tersambung langsung, jadi panggilan butuh server TURN. Server produksi memakai coturn sendiri yang dipasang otomatis oleh `deploy/update.sh`. Untuk server lain, isi `TURN_URL` dan `TURN_SECRET` (kata sandi sementara dibuat otomatis per pengguna), atau `TURN_USERNAME` dan `TURN_CREDENTIAL` kalau memakai layanan TURN dengan akun tetap.

## Lisensi

Kode ini dirilis dengan [Lisensi MIT](LICENSE). Kamu bebas memakai, mengubah, dan membagikannya, asal pemberitahuan hak cipta di file `LICENSE` tetap disertakan.
