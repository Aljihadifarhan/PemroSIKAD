# PERANCANGAN SIKAD (Sistem Informasi Akademik Sekolah)

**Mata Kuliah:** Pemrograman Web 2 (Client-Side Programming)
**Tugas:** Tugas 1 - Milestone 1 (Perencanaan Menu & UI Wireframing)
**Nama:** `[ISI NAMA]`
**NIM:** `[ISI NIM]`
**No. Presensi:** 13
**Topik:** Sistem Informasi Akademik Sekolah (SIKAD)
**Gaya Visual:** Neumorphism

> **Catatan penyimpangan dari brief tugas:** brief awal meminta project murni client-side
> (HTML/CSS/JS + mock data, tanpa backend/database). Project ini dikembangkan lebih jauh
> menjadi aplikasi **PHP + MySQL sungguhan** dengan autentikasi sesi, role-based access
> (admin/guru/siswa), dan 9 modul CRUD — bukan 5 halaman mock seperti di brief. Dokumen ini
> sengaja ditulis ulang mengikuti kondisi nyata project, bukan versi mock aslinya, supaya
> dokumentasi tidak menyesatkan. Diskusikan dengan dosen/asisten apakah penyimpangan scope ini
> masih dapat diterima untuk Milestone 1, karena checklist asli (lihat bagian 11) mengasumsikan
> versi client-side-only.

---

## 1. Deskripsi Sistem

SIKAD adalah Admin Panel (back-office) untuk mengelola data akademik sekolah: data siswa, guru,
kelas, mata pelajaran, jadwal pelajaran, presensi harian, nilai, hingga laporan nilai per siswa.
Berbeda dari rencana awal (client-side murni dengan mock data), project ini berjalan sebagai
aplikasi **PHP 8 + MySQL** dengan sesi login sungguhan, CSRF protection, dan data yang benar-benar
tersimpan di database — bukan data tiruan di JavaScript.

**Pengguna:** tiga role — `admin` (akses penuh ke semua modul), `guru`, dan `siswa` (keduanya
diatur granular lewat halaman Hak Akses: per menu, per aksi lihat/tambah/edit/hapus).

**Tujuan perancangan:**
- Navigasi jelas dan konsisten di semua halaman lewat sidebar yang dikelompokkan per kategori.
- Tampilan modern bergaya Neumorphism dengan kontras teks yang tetap terbaca (WCAG AA).
- Alur kerja singkat: login → ringkasan di dashboard → kelola data master → input akademik →
  lihat laporan nilai.

---

## 2. Ruang Lingkup

Jauh lebih luas dari MVP 5-halaman di brief awal. Modul yang benar-benar berjalan saat ini:

| No | Modul | File | Fungsi Utama |
|----|-------|------|--------------|
| 1 | Login | `index.php` | Autentikasi sesi sungguhan (bukan mock), CSRF token, redirect ke dashboard |
| 2 | Dashboard | `dashboard.php` | Kartu statistik (total siswa/guru/kelas/mapel) + rekap absensi hari ini, dihitung langsung dari query MySQL |
| 3 | Data Siswa | `siswa/index.php`, `create.php`, `edit.php`, `delete.php` | Tabel, cari, filter kelas & status, tambah/edit/hapus (modal konfirmasi) |
| 4 | Data Guru | `guru/index.php`, `create.php`, `edit.php`, `delete.php` | CRUD data guru/pengajar |
| 5 | Data Kelas | `kelas/index.php`, `create.php`, `edit.php`, `delete.php` | CRUD kelas + wali kelas |
| 6 | Mata Pelajaran | `mapel/index.php`, `create.php`, `edit.php`, `delete.php` | CRUD mapel + KKM + guru pengampu |
| 7 | Jadwal Pelajaran | `jadwal/index.php`, `create.php`, `edit.php`, `cetak.php` | CRUD jadwal + deteksi bentrok jam, cetak/export PDF per kelas |
| 8 | Nilai | `nilai/index.php`, `create.php`, `edit.php` | Input nilai Tugas/UTS/UAS per siswa per mapel per semester |
| 9 | Laporan Nilai | `nilai/laporan.php` | Rekap Nilai Akhir + predikat + peringkat kelas per siswa, siap cetak |
| 10 | Absensi | `absensi/index.php`, `form.php`, `save.php` | Rekap harian + input absensi massal per kelas |
| 11 | Manajemen User | `user/index.php`, `create.php`, `edit.php` | CRUD akun login (admin tidak bisa hapus dirinya sendiri) |
| 12 | Hak Akses | `akses/index.php`, `save.php` | Matrix izin menu×aksi untuk role guru & siswa |

---

## 3. Hirarki Menu (Sidebar)

Dikelompokkan otomatis oleh `includes/header.php` berdasarkan kategori menu, dan menyaring item
sesuai hak akses role yang sedang login (`canAccessMenu()`):

```
SIKAD
├── UTAMA
│   └── Dashboard
├── DATA MASTER
│   ├── Siswa            -> siswa/index.php, create.php, edit.php
│   ├── Guru             -> guru/index.php, create.php, edit.php
│   ├── Kelas            -> kelas/index.php, create.php, edit.php
│   └── Mata Pelajaran   -> mapel/index.php, create.php, edit.php
├── AKADEMIK
│   ├── Jadwal Pelajaran -> jadwal/index.php, create.php, edit.php, cetak.php
│   ├── Nilai            -> nilai/index.php, create.php, edit.php
│   └── Absensi          -> absensi/index.php, form.php, save.php
├── LAPORAN
│   └── Laporan Nilai    -> nilai/laporan.php
└── ADMINISTRASI (khusus admin)
    ├── Manajemen User   -> user/index.php, create.php, edit.php
    └── Hak Akses        -> akses/index.php, save.php
```

Setiap halaman juga menampilkan breadcrumb otomatis (contoh: `Data Master › Data Siswa`) yang
diturunkan dari kategori menu yang sama.

### Hirarki Navigasi (Diagram)

```mermaid
flowchart TD
    A[Login] --> B[Dashboard]
    B --> C[Data Master]
    B --> D[Akademik]
    B --> E[Laporan]
    B --> F[Administrasi]

    C --> C1[Siswa]
    C --> C2[Guru]
    C --> C3[Kelas]
    C --> C4[Mata Pelajaran]

    D --> D1[Jadwal Pelajaran]
    D --> D2[Nilai]
    D --> D3[Absensi]

    E --> E1[Laporan Nilai]

    F --> F1[Manajemen User]
    F --> F2[Hak Akses]

    C1 --> G[Form Tambah / Edit Siswa]
    D2 --> E1
```

---

## 4. User Flow

```mermaid
flowchart LR
    S([Mulai]) --> L[Halaman Login]
    L -->|Kredensial valid| D[Dashboard]
    L -->|Kredensial salah| L
    D --> T[Data Siswa]
    T -->|Klik Tambah| F[Form Siswa]
    T -->|Klik Edit| F
    T -->|Klik Hapus| M{Modal Konfirmasi}
    M -->|Batal| T
    M -->|Ya, Hapus| T
    F -->|Validasi gagal| F
    F -->|Simpan berhasil| T
    D --> N[Input Nilai]
    N --> R[Laporan Nilai]
    R -->|Pilih siswa, semester, T.A.| R
    R -->|Cetak| P([Dialog Cetak Browser])
    D --> O([Logout])
```

---

## 5. Struktur Basis Data (ERD)

Database MySQL nyata (`database/schema.sql`), dipakai lewat PDO — bukan mock data JS.

```mermaid
erDiagram
    KELAS ||--o{ SISWA : berisi
    GURU ||--o| KELAS : wali_kelas
    KELAS ||--o{ JADWAL : dijadwalkan
    MATA_PELAJARAN ||--o{ JADWAL : diajarkan
    GURU ||--o{ MATA_PELAJARAN : mengampu
    SISWA ||--o{ ABSENSI : tercatat
    SISWA ||--o{ NILAI : memperoleh
    MATA_PELAJARAN ||--o{ NILAI : dinilai
    ROLE_MENU_ACCESS }o--|| USERS : "mengatur role"

    USERS {
        int id PK
        string username UK
        string password "bcrypt hash"
        string nama_lengkap
        enum role "admin|guru|siswa"
    }
    GURU {
        int id PK
        string nip UK
        string nama
        enum jenis_kelamin
        string telepon
        string email
    }
    KELAS {
        int id PK
        string nama_kelas
        string tingkat
        int wali_kelas_id FK
    }
    SISWA {
        int id PK
        string nis UK
        string nama
        enum jenis_kelamin
        int kelas_id FK
        string tempat_lahir
        date tanggal_lahir
        text alamat
        string telepon
        string nama_wali
        enum status "Aktif|Nonaktif"
    }
    MATA_PELAJARAN {
        int id PK
        string kode_mapel UK
        string nama_mapel
        int guru_id FK
        int kkm
    }
    JADWAL {
        int id PK
        int kelas_id FK
        int mapel_id FK
        enum hari
        time jam_mulai
        time jam_selesai
    }
    NILAI {
        int id PK
        int siswa_id FK
        int mapel_id FK
        enum jenis_nilai "Tugas|UTS|UAS"
        decimal nilai
        enum semester "Ganjil|Genap"
        string tahun_ajaran
    }
    ABSENSI {
        int id PK
        int siswa_id FK
        date tanggal
        enum status "Hadir|Izin|Sakit|Alpa"
        string keterangan
    }
    ROLE_MENU_ACCESS {
        int id PK
        enum role "guru|siswa"
        string menu_key
        enum action "view|tambah|edit|hapus"
        boolean is_allowed
    }
```

**Catatan jujur soal keterbatasan skema saat ini:**
- `ABSENSI` belum punya kolom semester/tahun ajaran, jadi rekap kehadiran per semester di rapor
  belum bisa ditampilkan akurat — sengaja tidak ditampilkan di Laporan Nilai daripada menebak.
- Tidak ada tabel profil sekolah (nama/alamat/logo), jadi Laporan Nilai tidak memakai kop surat —
  hanya judul generik "Laporan Hasil Belajar Siswa".

---

## 6. Design System (Neumorphism)

Token diambil dari hasil desain Stitch (`siakad_neumorphic_workspace/DESIGN.md`) dan
diimplementasikan persis di `assets/css/style.css`.

### 6.1 Color Palette

| Peran | HEX |
|-------|-----|
| Background / Surface | `#E3E8EF` |
| Teks utama | `#2D3748` |
| Teks sekunder | `#718096` |
| Primary / Aksen | `#3D50C2` |
| Sukses | `#38A169` |
| Peringatan | `#DD9F2E` |
| Bahaya | `#E53E3E` |

### 6.2 Typography

Font tunggal **Inter** (400/500/600/700) untuk heading maupun body — sesuai token asli Stitch,
bukan kombinasi dua font seperti rencana awal.

### 6.3 Neumorphism Tokens (CSS nyata, lihat `assets/css/style.css`)

```css
:root {
  --bg: #e3e8ef;
  --text: #2d3748;
  --text-muted: #718096;
  --primary: #3d50c2;
  --success: #38a169;
  --warning: #dd9f2e;
  --danger: #e53e3e;
  --radius: 20px;
  --radius-sm: 14px;

  --raised: -6px -6px 14px rgba(255,255,255,.9), 6px 6px 14px rgba(163,177,198,.6);
  --raised-sm: -5px -5px 12px rgba(255,255,255,.95), 5px 5px 12px rgba(163,177,198,.6);
  --inset: inset 4px 4px 8px rgba(163,177,198,.65), inset -4px -4px 8px rgba(255,255,255,.95);
  --inset-sm: inset 2px 2px 5px rgba(163,177,198,.5), inset -2px -2px 5px rgba(255,255,255,.85);
  --raised-primary: 5px 5px 14px rgba(61,80,194,.4), -4px -4px 12px rgba(255,255,255,.75);
}
```

### 6.4 Komponen Reusable (sudah dipakai di semua modul)

| Komponen | Implementasi |
|----------|--------------|
| Sidebar | Dikelompokkan per kategori, item aktif pakai `--inset-sm` + teks primary |
| Topbar | Search bar global (fungsional, submit ke pencarian siswa) + user chip |
| Breadcrumb | Otomatis dari kategori menu, generated di `includes/header.php` |
| Button | `--raised-sm` default, `--inset-sm` saat ditekan, primary pakai `--raised-primary` berwarna |
| Form Input | `--inset-sm` permanen, fokus tambah outline tipis primary |
| Card / Stat Tile | `--raised`, radius 20px, icon badge `--inset-sm` |
| Badge Status | Flat berwarna (Aktif/Nonaktif, Hadir/Izin/Sakit/Alpa, Predikat A-D) |
| Tabel | Avatar inisial di kolom nama, header `--inset-sm`, baris flat dengan hover |
| Modal Konfirmasi Hapus | Blur backdrop + `--raised`, dibangun di `assets/js/confirm-modal.js` — menggantikan `confirm()` bawaan browser di semua modul |
| Halaman Cetak (`jadwal/cetak.php`, print Laporan Nilai) | Sengaja flat hitam-putih, terpisah dari shell neumorphic, supaya ramah cetak |

### 6.5 Aturan Penerapan

1. Efek timbul hanya untuk card, tombol, sidebar item, dan icon badge.
2. Input & search selalu inset permanen (bukan raised) — mengikuti aturan asli Stitch.
3. Area cetak/print dibuat flat putih.
4. Status tidak hanya dibedakan warna: selalu disertai teks (Aktif/Nonaktif, dll).

---

## 7. UI Wireframing & Referensi Desain

### 7.1 Referensi Desain Stitch (`stitch.withgoogle.com`)

Screenshot asli dari project Stitch yang jadi acuan visual, disimpan di
`assets/img/design/`. Catatan: Stitch menampilkan data contoh yang fiktif (kop sekolah,
grafik tren, nama siswa) — yang benar-benar diimplementasikan hanya bagian yang bisa didukung
data MySQL asli (lihat kolom "Status implementasi").

| Halaman | Referensi Stitch | Status implementasi |
|---------|-------------------|----------------------|
| Login Admin | `assets/img/design/stitch-login.png` | ✅ Diimplementasikan (ikon, toggle password asli, tanpa "remember me"/"lupa password" karena belum ada backend-nya) |
| Dashboard | `assets/img/design/stitch-dashboard.png` | ⚠️ Sebagian — kartu statistik (dengan delta pertumbuhan 30 hari dari `created_at`), grafik tren kehadiran 7 hari, donut distribusi predikat nilai, dan presensi terbaru SUDAH dibuat dengan data asli (SVG inline, tanpa library chart); "Aktivitas Terbaru" (log sistem) & "Pengumuman/Agenda" TIDAK dibuat karena butuh tabel log/pengumuman yang belum ada — slot itu diisi ulang dengan "Jumlah Siswa per Kelas" yang datanya nyata |
| Data Siswa + Modal Hapus | `assets/img/design/stitch-data-siswa-modal-hapus.png` | ✅ Diimplementasikan (avatar inisial, badge status, modal konfirmasi hapus) |
| Form Tambah Siswa | `assets/img/design/stitch-form-siswa.png` | ⚠️ Sebagian — field inti sama; upload pasfoto & "verifikasi NISN ke Dapodik" TIDAK dibuat (fitur fiktif di mockup, bukan integrasi nyata) |
| Laporan Nilai | `assets/img/design/stitch-laporan-nilai-referensi.png` | ⚠️ Dibangun ulang dengan data asli (lihat `app-laporan-nilai.jpg`) — tanpa kop surat sekolah fiktif, dengan rumus Nilai Akhir yang didokumentasikan transparan |

### 7.2 Screenshot Hasil Implementasi Nyata

| Halaman | Screenshot |
|---------|------------|
| Dashboard | `assets/img/design/app-dashboard.jpg` |
| Data Siswa | `assets/img/design/app-data-siswa.jpg` |
| Laporan Nilai | `assets/img/design/app-laporan-nilai.jpg` |

### 7.3 Link Figma

- **Figma (Public):** `[TEMPEL LINK FIGMA DI SINI — belum dibuat]`
- Figma bersifat opsional untuk dokumentasi ini karena desain sudah diverifikasi langsung lewat
  implementasi kode yang berjalan, bukan sekadar mockup statis.

### 7.4 Struktur Layout (Wireframe Teks)

```
+----------------+--------------------------------------------------+
|                |  Search global | User chip (avatar + nama + role) |
|    SIDEBAR     +--------------------------------------------------+
|    (268px)     |  Breadcrumb kategori > halaman                   |
|  dikelompokkan |                                                  |
|  per kategori  |  CONTENT AREA                                    |
|  (lihat #3)    |  (cards / tabel / form / laporan)                |
|                |                                                  |
+----------------+--------------------------------------------------+
```

**Responsif:** desktop (≥1024px) sidebar penuh; <700px sidebar menyempit jadi ikon saja
(lihat media query di `assets/css/style.css`).

---

## 8. Struktur Folder Proyek (nyata)

```
sikad/
├── docs/
│   └── perancangan.md
├── database/
│   └── schema.sql
├── config/
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── access.php
│   ├── functions.php          <- helper e(), icon(), formatNilai(), dst.
│   ├── header.php             <- sidebar, breadcrumb, topbar search
│   └── footer.php
├── assets/
│   ├── css/style.css          <- token & komponen Neumorphism
│   ├── js/confirm-modal.js    <- modal konfirmasi hapus
│   └── img/design/            <- screenshot Stitch + hasil implementasi
├── siswa/        (index, create, edit, delete)
├── guru/         (index, create, edit, delete)
├── kelas/        (index, create, edit, delete)
├── mapel/        (index, create, edit, delete)
├── jadwal/       (index, create, edit, delete, cetak)
├── nilai/        (index, create, edit, delete, laporan)
├── absensi/      (index, form, save, delete)
├── user/         (index, create, edit, delete)
├── akses/        (index, save)
├── index.php     <- login
├── dashboard.php
└── logout.php
```

---

## 9. Interaktivitas yang Benar-Benar Berjalan

| Fitur | Halaman | Implementasi |
|-------|---------|---------------|
| Login sungguhan | `index.php` | Password di-hash bcrypt, session PHP, CSRF token |
| Toggle show/hide password | `index.php` | JS asli (bukan dummy) |
| Search global | Semua halaman (topbar) | Submit GET ke `siswa/index.php?q=` |
| Modal konfirmasi hapus | Semua modul CRUD | `assets/js/confirm-modal.js`, progressive enhancement atas `<form data-confirm>` |
| Validasi form | Semua form create/edit | Validasi server-side PHP (bukan cuma client-side) |
| Deteksi bentrok jadwal | `jadwal/create.php`, `edit.php` | Query overlap jam_mulai/jam_selesai per kelas+hari |
| Hitung Nilai Akhir & peringkat | `nilai/laporan.php` | Agregasi SQL + PHP, rumus didokumentasikan di halaman itu sendiri |
| Cetak | `jadwal/cetak.php`, `nilai/laporan.php` | `window.print()` dengan CSS print terpisah |

---

## 10. Status Pengerjaan

| Area | Status |
|------|--------|
| Autentikasi & hak akses (admin/guru/siswa) | Selesai |
| CRUD Data Master (Siswa, Guru, Kelas, Mapel) | Selesai |
| CRUD Akademik (Jadwal, Nilai, Absensi) | Selesai |
| Laporan Nilai per siswa (Nilai Akhir, predikat, peringkat kelas) | Selesai, dengan keterbatasan terdokumentasi (lihat §5) |
| Desain Neumorphism konsisten di semua modul | Selesai |
| Dashboard: banner, delta pertumbuhan, grafik tren kehadiran 7 hari, donut distribusi predikat, presensi terbaru | Selesai — semua dari query SQL asli, tanpa library chart eksternal |
| Rekap kehadiran per semester di rapor | Belum — butuh kolom semester/tahun ajaran di tabel `absensi` |
| Kop surat sekolah di rapor | Belum — butuh data profil sekolah asli dari pengguna |
| Dashboard: log "Aktivitas Terbaru" & "Pengumuman/Agenda" (seperti mockup Stitch) | Belum — butuh tabel log sistem/pengumuman baru yang belum ada |

---

## 11. Checklist Pengumpulan

- [ ] Nama, NIM, dan nomor presensi sudah diisi
- [x] Screenshot Stitch sudah masuk ke `assets/img/design/`
- [x] Screenshot hasil implementasi nyata masuk ke `assets/img/design/`
- [x] Diagram Mermaid tampil benar di GitHub (cek preview)
- [ ] Link Figma publik (opsional, lihat §7.3)
- [ ] Repository GitHub sudah dibuat dan di-push
- [ ] Link repository dikirim melalui LMS Mentari
- [ ] **Dikonfirmasi ke dosen/asisten:** penyimpangan scope dari brief client-side-only (lihat
      catatan di bagian atas dokumen) dapat diterima untuk tugas ini
