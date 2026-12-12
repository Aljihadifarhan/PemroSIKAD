# SIKAD — Sistem Informasi Akademik

Aplikasi akademik sederhana: PHP native (tanpa framework), MySQL (PDO),
desain Neumorphism (token warna & shadow diambil dari referensi desain Stitch
— lihat `docs/perancangan.md`). Dibuat untuk mudah dibaca dan dikembangkan
tanpa tooling tambahan (tidak ada Composer/npm build step, tidak ada library
chart/JS pihak ketiga — grafik dashboard pakai SVG inline buatan sendiri).

## Menjalankan secara lokal

```bash
# 1. Pastikan MySQL jalan, lalu buat database + seed data awal
mysql -uroot < database/schema.sql

# 2. Jalankan PHP built-in server dari root project
php -S localhost:8000

# 3. Buka http://localhost:8000
#    Login demo:
#      admin  / admin123   (role: admin)
#      guru1  / guru123    (role: guru)
#      siswa1 / siswa123   (role: siswa)
```

Kredensial database diatur di `config/database.php` (default: host
`localhost`, user `root`, password kosong). Sesuaikan kalau environment
Anda berbeda.

> Kalau database `sikad` sudah pernah dibuat SEBELUM tabel
> `role_menu_access` punya kolom `action` (fitur hak akses per-aksi),
> `CREATE TABLE IF NOT EXISTS` di `schema.sql` tidak akan mengubah tabel
> lama itu. Drop dulu tabelnya (`DROP TABLE role_menu_access;`) lalu
> jalankan ulang `mysql -uroot < database/schema.sql` supaya terbuat
> dengan skema+seed yang baru. Tidak ada migration tool di project ini —
> konsisten dengan cara kerja project (lihat bagian Testing manual).
>
> Kalau database `sikad` sudah ada SEBELUM kolom `status` ditambahkan ke
> tabel `siswa`, jalankan manual (lihat komentar di `database/schema.sql`):
> `ALTER TABLE siswa ADD COLUMN status ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif' AFTER nama_wali;`

## Struktur folder

```
docs/          perancangan.md — dokumentasi desain (palet, ERD, wireframe)
config/        Koneksi database (getDbConnection())
includes/      Kode bersama: auth, helper, header/footer tampilan
assets/        CSS (desain Neumorphism), JS (modal konfirmasi), img/design
database/      schema.sql — struktur tabel + data seed
index.php      Halaman login (juga entry point root "/")
dashboard.php  Ringkasan statistik + grafik tren kehadiran & distribusi nilai
logout.php     Hancurkan session, redirect ke login

guru/      guru/kelas/siswa/mapel/jadwal/nilai/absensi/user masing-masing
kelas/     punya struktur folder identik:
siswa/       index.php  - daftar + search/filter
mapel/       create.php - form tambah
jadwal/      edit.php   - form edit
nilai/       delete.php - hapus (dipanggil via POST dari index.php)
absensi/     (absensi, jadwal, dan nilai punya file tambahan, lihat di bawah)
user/        (khusus admin, lihat di bawah)
akses/       (khusus admin, lihat di bawah)
```

`guru/` adalah modul rujukan — baca komentar di `guru/index.php` untuk pola
lengkapnya. Modul lain (siswa, kelas, mapel, nilai, jadwal, absensi)
mengikuti pola yang sama persis, hanya beda tabel/kolom.

Pengecualian pola CRUD standar:
- `absensi/` tidak punya create/edit terpisah — `form.php` menampilkan satu
  kelas penuh pada satu tanggal, lalu `save.php` melakukan bulk upsert
  (`INSERT ... ON DUPLICATE KEY UPDATE`) untuk semua siswa sekaligus.
- `jadwal/` punya `cetak.php` tambahan: halaman cetak/export PDF via
  `window.print()` browser (tidak ada library PDF pihak ketiga).
- `nilai/` punya `laporan.php` tambahan: rekap Nilai Akhir + predikat +
  peringkat kelas per siswa, siap cetak. Bukan modul CRUD — cuma
  agregasi read-only dari tabel `nilai` yang sama, dipagari permission
  `nilai` (`view`) yang sama juga (tidak terdaftar sebagai menu terpisah
  di `MANAGEABLE_MENUS`/halaman Hak Akses). Rumus Nilai Akhir (Tugas 30% +
  UTS 30% + UAS 40%) dan logika predikat A–D ada di
  `hitungNilaiAkhir()`/`tentukanPredikat()` di `includes/functions.php` —
  satu sumber kebenaran yang dipakai juga oleh `dashboard.php` untuk donut
  distribusi predikat.
- `user/` mengelola tabel `users` (akun login admin/guru/siswa), bukan
  entitas tingkat sekolah seperti modul lain. Setiap file di `user/`
  memanggil `requireAdmin()` setelah `requireLogin()` — hanya role `admin`
  yang bisa membuka modul ini, non-admin diarahkan ke `dashboard.php`.
  Menu "Manajemen User" di sidebar juga hanya dirender untuk admin
  (`isAdmin()` di `includes/header.php`). Hapus akun sendiri dan hapus
  admin terakhir ditolak secara eksplisit di `user/delete.php`.
- `akses/` mengelola hak akses menu **+ aksi** per role (tabel
  `role_menu_access`, lihat `includes/access.php`). Admin SELALU akses
  penuh ke semua menu dan semua aksi (hardcoded, tidak lewat tabel ini —
  supaya admin tidak bisa mengunci dirinya sendiri). Role `guru` dan
  `siswa` masing-masing punya form sendiri di `akses/index.php` (matrix
  menu x aksi), disimpan oleh `akses/save.php` satu role per submit. Menu
  yang bisa diatur: `siswa`, `guru`, `kelas`, `mapel`, `jadwal`, `nilai`,
  `absensi` (lihat `MANAGEABLE_MENUS` di `includes/access.php`) —
  `dashboard`, `user`, dan `akses` sendiri tidak diatur lewat matrix ini.
  Aksi yang bisa diatur per menu: `view`, `tambah`, `edit`, `hapus` (lihat
  `MENU_ACTIONS`).

## Desain: Neumorphism, sidebar berkelompok, modal konfirmasi

- Token warna/shadow neumorphism ada di `assets/css/style.css`
  (`--bg`, `--primary`, `--raised`, `--inset`, dst.) — cocok persis dengan
  `docs/perancangan.md` §6. Jangan hardcode warna/shadow baru di luar
  variabel ini.
- Sidebar dikelompokkan otomatis per kategori (Utama/Data Master/
  Akademik/Laporan/Administrasi) oleh `includes/header.php` lewat array
  `$navCategory`, lalu dirender dari `$navGroups`. Breadcrumb di topbar
  (`Data Master › Data Siswa`) diturunkan dari kategori yang sama — tidak
  perlu diset manual per halaman.
- Search bar di topbar bersifat global dan fungsional: submit GET ke
  `siswa/index.php?q=...` dari halaman manapun.
- Tombol logout ada di dalam user-chip pojok kanan atas (ikon di samping
  nama user), bukan di sidebar.
- Semua modal konfirmasi hapus pakai `assets/js/confirm-modal.js` —
  progressive enhancement atas `<form data-confirm="pesan...">`, bukan
  `confirm()` bawaan browser. Untuk form hapus baru, ikuti pola yang sama:
  hilangkan `onsubmit`, tambahkan atribut `data-confirm` pada `<form>`.
- Avatar inisial di tabel (Data Siswa, Nilai, Presensi Terbaru di
  dashboard) pakai satu fungsi bersama `inisialNama()` di
  `includes/functions.php` — jangan duplikasi logika substr manual.

## Hak akses menu & aksi (role guru/siswa)

Selain auth per-session, ada satu lapis otorisasi tambahan: **hak akses
menu + aksi per role**, diatur admin di halaman "Hak Akses"
(`akses/index.php`). Ini granular per aksi — misalnya guru bisa diberi
akses `view` ke menu Nilai tanpa `tambah`/`edit`/`hapus` (read-only),
bukan cuma on/off per menu.

- Setiap file di modul yang ada di `MANAGEABLE_MENUS` (`siswa/, guru/,
  kelas/, mapel/, jadwal/, nilai/, absensi/`) memanggil
  `requireMenuAccess('<menu_key>', '<action>')` tepat setelah
  `requireLogin()`, dengan `<action>` sesuai file itu sendiri:
  `index.php` -> `view`, `create.php` -> `tambah`, `edit.php` -> `edit`,
  `delete.php` -> `hapus` (`absensi/form.php` & `absensi/save.php`
  dipetakan ke `tambah` karena absensi tidak punya `edit.php` terpisah —
  satu form yang sama melakukan upsert; `nilai/laporan.php` dipetakan ke
  `view` yang sama dengan `nilai/index.php`). Ini enforcement backend yang
  nyata, bukan cuma menyembunyikan tombol — akses URL langsung tetap
  diblokir dan diarahkan ke `dashboard.php` dengan flash pesan.
- Tombol "+ Tambah ...", ikon Edit, dan ikon Hapus di tiap `index.php` juga
  disembunyikan sesuai hak akses (`$canTambah`/`$canEdit`/`$canHapus` dari
  `canAccessMenu($key, 'tambah'|'edit'|'hapus')`) supaya UI tidak
  menampilkan tombol yang ujungnya akan ditolak backend.
- Admin tidak pernah dicek ke tabel `role_menu_access` — `canAccessMenu()`
  langsung `return true` untuk admin. Ini sengaja supaya mustahil admin
  mengunci dirinya sendiri keluar dari modul/aksi manapun lewat matrix.
- Menambah modul baru yang perlu diatur per-role: tambahkan entrinya ke
  `MANAGEABLE_MENUS` di `includes/access.php`, insert default 4 baris
  (`view`/`tambah`/`edit`/`hapus`, masing-masing untuk `guru` & `siswa`)
  ke `database/schema.sql`, lalu panggil `requireMenuAccess('<key>',
  '<action>')` di tiap file modul itu setelah `requireLogin()`, dan
  tambahkan variabel `$canTambah`/`$canEdit`/`$canHapus` di `index.php`
  modul itu untuk menyembunyikan tombol — sama seperti pola existing.

## Konsep inti yang perlu dipahami sebelum menambah fitur

1. **Auth** (`includes/auth.php`) — session PHP biasa, bukan JWT/SSO. Setiap
   halaman yang butuh login WAJIB panggil `requireLogin()` di baris paling
   atas. Untuk file di dalam folder modul (satu level dari root), pakai
   `requireLogin('../index.php')`.

2. **CSRF + proteksi POST** (`includes/functions.php`) — setiap `<form>`
   yang mengubah data wajib menyertakan `csrfToken()` sebagai hidden input,
   dan setiap file penerima (`create.php`/`edit.php`/`delete.php`) wajib
   memanggil `requirePost()` di awal sebelum memproses `$_POST`.

3. **Layout** (`includes/header.php` + `includes/footer.php`) — setiap
   halaman mengisi 4 variabel (`$base`, `$activePage`, `$pageTitle`,
   `$pageSub`) sebelum `require` header, lalu `require` footer di akhir.
   `$base` adalah `''` untuk file di root, `'../'` untuk file di dalam
   folder modul — dipakai supaya link CSS/nav/JS tetap benar dari
   kedalaman folder manapun.

4. **Menambah menu baru di sidebar** — tambahkan satu entri ke
   `$allNavItems` DAN satu entri ke `$navCategory` (kategori: Utama/Data
   Master/Akademik/Laporan/Administrasi) di `includes/header.php`, key-nya
   harus sama dengan `$activePage` yang dipakai modul baru itu. Breadcrumb
   dan pengelompokan sidebar otomatis ikut tanpa perlu diset manual.

5. **Semua query pakai prepared statement (PDO)** — jangan pernah
   menyisipkan variabel langsung ke string SQL. Semua output ke HTML wajib
   dibungkus `e()` (escaping) dari `includes/functions.php`.

6. **Jangan duplikasi helper** — ikon SVG (`icon()`), inisial avatar
   (`inisialNama()`), dan rumus nilai akhir/predikat (`hitungNilaiAkhir()`,
   `tentukanPredikat()`, `kelompokkanNilaiPerEntitas()`) semuanya sudah ada
   di `includes/functions.php`. Pakai itu, jangan tulis ulang logikanya di
   file modul.

## Menambah modul CRUD baru (contoh: "ruangan")

1. Tambahkan tabel ke `database/schema.sql` (dan jalankan `CREATE TABLE`
   yang sama manual ke database yang sudah ada).
2. Buat folder `ruangan/` lalu salin `guru/index.php`, `create.php`,
   `edit.php`, `delete.php` sebagai titik awal — ganti nama tabel, kolom,
   dan label teks. Untuk tombol hapus, pakai pola `icon-btn` +
   `<form data-confirm="...">` (lihat `siswa/index.php`), bukan
   `onsubmit="confirm(...)"`.
3. Tambahkan entri `'ruangan' => [...]` ke `$allNavItems` DAN ke
   `$navCategory` (pilih kategori yang sesuai) di `includes/header.php`.
4. Set `$activePage = 'ruangan';` dan `$base = '../';` di keempat file tadi.

## Testing manual

Tidak ada automated test suite. Cara memverifikasi perubahan:

```bash
php -l path/ke/file.php   # cek syntax error
php -S localhost:8000     # jalankan lalu uji manual di browser,
                           # atau pakai curl dengan cookie jar untuk
                           # simulasi login + submit form (lihat riwayat
                           # kerja sebelumnya untuk contoh skrip curl)
```
# Pemro
