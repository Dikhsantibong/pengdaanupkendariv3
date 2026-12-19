# PRD — SIM-SCM UP Kendari (Sistem Management Pengadaan)

| | |
|---|---|
| **Dokumen** | Product Requirements Document (PRD) |
| **Produk** | SIM-SCM UP Kendari — Sistem Management Pengadaan |
| **Pembaruan terakhir** | 27 November 2026 |
| **Pengganti** | `prompt.md` / `PRD.md` (dirapikan dan diganti nama menjadi `prd.md`) |
| **Aturan pemeliharaan** | Setiap revisi aplikasi **wajib** dicatat di dokumen ini: perbarui bab spesifikasi yang terkait (bab 1–10) **dan** tambahkan catatan di bab 11 (Riwayat Perubahan). |

## Daftar Isi

1. [Ringkasan Produk](#1-ringkasan-produk)
2. [Prinsip Arsitektur & Hak Akses](#2-prinsip-arsitektur--hak-akses)
3. [Peran Pengguna](#3-peran-pengguna)
4. [Struktur Menu & Fitur Utama](#4-struktur-menu--fitur-utama)
5. [Alur Bisnis End-to-End](#5-alur-bisnis-end-to-end)
6. [Data Master](#6-data-master)
7. [Dokumen: Generate, Unggah, Pratinjau](#7-dokumen-generate-unggah-pratinjau)
8. [Modul Pendukung](#8-modul-pendukung)
9. [Panduan Desain & UI](#9-panduan-desain--ui)
10. [Teknologi & Deployment](#10-teknologi--deployment)
11. [Riwayat Perubahan & Penyempurnaan](#11-riwayat-perubahan--penyempurnaan)

---

## 1. Ringkasan Produk

### Nama Aplikasi
**Sistem Management Pengadaan UP Kendari**

### Tema
**Corporate & Premium** — tampilan profesional kelas enterprise, bukan tampilan "khas AI-generated" (bukan gradien ungu-biru generik, bukan bento-grid default, bukan ikon emoji, bukan bayangan/rounded-corner berlebihan tanpa alasan).

### Deskripsi

Aplikasi ini digunakan untuk mengelola seluruh proses pengadaan barang dan jasa di UP Kendari, mulai dari perencanaan, pelaksanaan, hingga monitoring dan pelaporan. Sistem bertujuan meningkatkan efisiensi proses pengadaan, meningkatkan transparansi, mempermudah koordinasi antar personel, serta mengotomatisasi penyusunan dokumen pengadaan.

### Tujuan

- Mempermudah proses pengadaan barang dan jasa.
- Meningkatkan transparansi dan akuntabilitas pengadaan.
- Memusatkan seluruh data pengadaan dalam satu sistem.
- Mempermudah monitoring progres pengadaan.
- Menghasilkan dokumen pengadaan secara otomatis (UPB, RKS, HPE, dan dokumen pendukung lainnya).

### Logo & Nama Aplikasi SIM-SCM UP KENDARI

- Nama aplikasi: **SIM-SCM UP KENDARI**, kepanjangan **Sistem Informasi Monitoring Supply Chain Management**. Kepanjangan ini tampil sebagai judul halaman depan dan di bawah nama pada halaman masuk. Dipakai pada `APP_NAME` (judul tab browser), sidebar, header halaman depan, halaman masuk, halaman error, dan dashboard.
- **Logo** dari `public/logo/app-logo.png`. Berkas asli membawa latar kotak-kotak abu-putih sebagai piksel (tidak transparan), sehingga dibuat dua turunan berlatar transparan. Centang putih di perisai dipertahankan, dan berkas asli tidak diubah.
  - `public/logo/app-logo-clean.png`: logo lengkap, dipakai di konten halaman depan (`welcome.tsx`), tinggi 64 px di ponsel dan 80 px di desktop, rata kiri sejajar judul.
  - `public/logo/app-logo-mark.png`: ikon saja (dokumen, perisai, lengkung). Dipakai di kotak putih sidebar dan header halaman depan, di samping teks "SIM-SCM / UP KENDARI".
- Komponen: `components/app-mark.tsx` (`AppMark`, `AppLogoFull`) dan `components/app-logo.tsx`. Logo PLN (`AppLogoIcon`) tetap dipakai di dokumen dan halaman masuk.

---

## 2. Prinsip Arsitektur & Hak Akses

### Prinsip Arsitektur: Data Master Modular

Seluruh data master pada aplikasi ini (Direksi Pekerjaan, Unit Tujuan, Status Progres, Daftar PIC, Jenis Dokumen, Template Dokumen, dsb.) **wajib dirancang sebagai data dinamis**, bukan hardcode di kode program. Ketentuan wajib:

- Setiap data master disimpan di tabel/koleksi tersendiri di database (bukan enum/array yang ditulis langsung di kode).
- Tersedia menu **Data Master** yang bisa diakses Administrator untuk melakukan **Create, Read, Update, Delete (CRUD)** pada setiap data master, tanpa perlu deploy ulang aplikasi.
- Penambahan/pengubahan/penghapusan item data master (mis. menambah unit baru, mengganti nama jabatan direksi, menambah pilihan status) **tidak boleh mengubah struktur skema data pengadaan yang sudah berjalan**, cukup relasi/referensi ke ID data master.
- Data master yang sudah pernah dipakai di sebuah pengadaan **tidak boleh dihapus permanen** (gunakan soft delete / status nonaktif), agar riwayat data pengadaan lama tetap utuh meski daftar master berubah.
- Struktur ini berlaku untuk semua data master yang disebutkan di seluruh dokumen ini, termasuk: Direksi Pekerjaan, Unit Tujuan, Status Progres, PIC Perencana, PIC Pelaksana, dan Template Dokumen.

### Prinsip Hak Akses: Visibilitas Data Per PIC

Setiap **PIC Perencana** dan **PIC Pelaksana** hanya dapat melihat data pengadaan yang **ditugaskan kepada dirinya sendiri** — bukan seluruh data pengadaan yang ada di sistem. Ketentuan wajib:

- Saat login, PIC Perencana hanya melihat daftar pengadaan di mana dirinya ditunjuk sebagai PIC Perencana pada pengadaan tersebut.
- Saat login, PIC Pelaksana hanya melihat daftar pengadaan di mana dirinya ditunjuk sebagai PIC Pelaksana pada pengadaan tersebut.
- Dashboard, daftar pengadaan, checklist dokumen, dan riwayat aktivitas yang ditampilkan ke seorang PIC **difilter otomatis** berdasarkan penugasan (assignment) miliknya, bukan hasil filter manual oleh pengguna.
- Seorang PIC **tidak dapat membuka, mengedit, atau melihat detail** pengadaan milik PIC lain, baik melalui menu maupun akses langsung (mis. lewat URL/ID pengadaan).
- Ketentuan ini berlaku di seluruh fitur yang menampilkan data pengadaan: Daftar Pengadaan, Perencanaan, Pelaksanaan, Monitoring, Generate Dokumen, dan Laporan.
- **Team Leader Pengadaan** dan **Administrator** dikecualikan dari pembatasan ini — keduanya tetap dapat melihat seluruh data pengadaan sebagai pengawas/pengelola sistem.
- Saat Team Leader mengganti/menunjuk ulang PIC pada suatu pengadaan (mis. PIC lama digantikan PIC baru), akses PIC lama terhadap pengadaan tersebut otomatis dicabut, dan PIC baru otomatis mendapat akses.
- **Pembuat pengadaan** selalu dapat melihat pengadaan yang ia buat, meskipun tidak ditunjuk sebagai PIC.

### Hak Akses (Dapat Diatur Administrator)

Fitur berbasis peran tidak lagi terkunci di kode, tetapi diatur Administrator melalui menu **Administrasi → Hak Akses** dalam bentuk tabel fitur × peran (centang). Contoh: memberi PIC Perencana hak **Buat perencanaan pengadaan** agar tidak hanya akun TL yang dapat membuat perencanaan.

#### Hak yang dapat diatur

| Kelompok | Hak | Bawaan |
|----------|-----|--------|
| Pengadaan | Buat perencanaan pengadaan | TL Pengadaan |
| Pengadaan | Ubah data pengadaan | TL Pengadaan |
| Pengadaan | Arsipkan pengadaan | TL Pengadaan |
| Pengadaan | Tunjuk PIC perencana & pelaksana (menu Penunjukan PIC) | TL Pengadaan |
| Pengadaan | Setujui / tolak perencanaan | TL ICC |
| Pengadaan | Nyatakan pengadaan selesai | TL Pengadaan |
| Pengadaan | Lihat seluruh pengadaan | TL Pengadaan, TL ICC |
| Penilaian Penyedia | Kelola penilaian penyedia (menu Penilaian Penyedia) — dapat diberikan mis. ke PIC Pelaksana | (hanya Administrator) |
| Administrasi | Kelola data master (seluruh menu Data Master) | (hanya Administrator) |
| Akses Menu | Menu Perencanaan | Semua peran (TL Pengadaan, TL ICC, PIC Perencana, PIC Pelaksana) |
| Akses Menu | Menu Pelaksanaan | Semua peran (TL Pengadaan, TL ICC, PIC Perencana, PIC Pelaksana) |
| Akses Menu | Menu Approval | Semua peran (TL Pengadaan, TL ICC, PIC Perencana, PIC Pelaksana) — isi antrean mengikuti hak persetujuan (lihat catatan di bawah) |
| Akses Menu | Menu Arsip Dokumen | Semua peran (TL Pengadaan, TL ICC, PIC Perencana, PIC Pelaksana) |
| Akses Menu | Menu Monitoring | Semua peran (TL Pengadaan, TL ICC, PIC Perencana, PIC Pelaksana) |
| Akses Menu | Menu Laporan (termasuk ekspor) | Semua peran (TL Pengadaan, TL ICC, PIC Perencana, PIC Pelaksana) |
| Akses Menu | Menu Monitoring Publik (tautan di menu; halaman publik tetap terbuka) | Semua peran (TL Pengadaan, TL ICC, PIC Perencana, PIC Pelaksana) |

> **Revisi menu Approval (antrean sesuai hak):**
> - Antrean **Perencanaan** hanya tampil bagi pemegang hak *Setujui / tolak perencanaan* (TL ICC).
> - Antrean **Pelaksanaan** hanya tampil bagi pemegang hak *Setujui pelaksanaan* (TL Pengadaan).
> - Akun yang memegang keduanya (mis. Administrator) berpindah lewat tab. Akun tanpa hak persetujuan melihat pesan kosong.
> - Parameter `queue` di URL tidak bisa dipakai untuk membuka antrean milik peran lain; permintaan itu dikembalikan ke antrean milik akun sendiri.
> - "Keputusan Terakhir" kini menjadi tab **Riwayat Keputusan** milik antrean itu sendiri (TL Pengadaan melihat keputusan pelaksanaan, bukan keputusan perencanaan).
> - Siap untuk data banyak: filter dan pencarian yang sama dengan menu Pelaksanaan dijalankan di server, paginasi 15 per halaman, dan indeks database untuk antrean (migrasi `add_approval_queue_indexes_to_procurements_table`).
> - **Test:** `ApprovalQueueTest`.

> **Revisi hak Pelaksanaan:**
> - **TL ICC** sekarang sama seperti PIC Perencana biasa di tab Pelaksanaan: **hanya bisa melihat**. Tidak bisa mencentang checklist, mengisi isian tahapan, membuat/mengedit/mengunggah/menghapus dokumen pelaksanaan.
> - Yang bekerja di Pelaksanaan: PIC Pelaksana, TL Pengadaan, dan Administrator.
> - Hak dokumen kini mengikuti **tahap** tempat dokumen itu diminta checklist:
>   - Perencanaan: PIC Perencana dan para TL.
>   - Pelaksanaan: PIC Pelaksana, TL Pengadaan, dan Administrator.
>   - Keuangan: pemegang hak proses pembayaran.
>   - Dokumen yang tidak diminta tahapan mana pun (mis. dokumen usulan) tetap mengikuti hak lama.
> - Akibatnya, PIC Perencana juga tidak lagi bisa membuat dokumen pelaksanaan.
> - **Test:** `ExecutionRightsTest`.

#### Fleksibilitas Peran oleh Super Admin

- Super Admin (Administrator) dapat memberikan peran / hak akses approval (`Setujui / tolak perencanaan` atau `Nyatakan pengadaan selesai`) kepada **PIC Perencana** maupun **PIC Pelaksana** melalui menu **Administrasi → Hak Akses**.
- Super Admin juga dapat langsung mengubah peran pengguna menjadi **Team Leader ICC** atau **Team Leader Pengadaan** melalui menu **Administrasi → Pengguna**.
- Prinsip pemisahan tugas tetap terjaga: pengguna yang memiliki hak approval perencanaan tetap **tidak dapat menyetujui pengadaan yang ia rencanakan sendiri**.

#### Akses menu

- Setiap menu adalah hak tersendiri. Mencabut hak menu **menyembunyikan menunya** dan **menutup halamannya** (akses langsung lewat URL ditolak), bukan sekadar menyembunyikan tautan.
- Kelompok menu yang seluruh isinya dicabut tidak ditampilkan.
- **Dashboard** dan **Daftar Pengadaan** selalu tersedia, karena keduanya pintu masuk ke pengadaan yang ditugaskan.
- Hak baru ditambahkan di katalog `App\Enums\Permission` (kode, label, keterangan, kelompok, peran bawaan); setelah itu otomatis muncul di layar Hak Akses dan dapat dipakai di rute sebagai `can:<kode>`.

#### Ketentuan keamanan

- Nilai bawaan sama persis dengan perilaku sebelumnya, sehingga tidak ada akses yang berubah sebelum Administrator mengubah pengaturan. Tombol **Kembalikan Bawaan** tersedia.
- **Administrator selalu memiliki seluruh hak** dan kolomnya terkunci, agar sistem tidak pernah terkunci.
- **Kelola pengguna & hak akses** hanya untuk Administrator dan tidak dapat diberikan ke peran lain (mencegah peran menaikkan aksesnya sendiri).
- Peran yang diberi hak menyetujui perencanaan **tetap tidak dapat menyetujui perencanaan yang ia ajukan sendiri** (pemisahan tugas).
- Hak yang mengikuti penugasan — mengisi checklist, generate/unggah dokumen, mengajukan perencanaan — tetap mengikuti PIC yang ditunjuk, bukan peran.
- Perubahan berlaku pada permintaan berikutnya tanpa perlu login ulang.

---

## 3. Peran Pengguna

### Daftar Peran

#### Administrator (Super Admin)

- Memiliki akses penuh terhadap seluruh fitur, menu, data pengadaan, dan konfigurasi sistem.
- Mengelola data master (Direksi Pekerjaan, Unit Tujuan, Status Progres, Template Dokumen, dll.).
- Mengelola akun pengguna dan pembagian peran (User Management).
- Mengatur matriks **Hak Akses** per peran secara dinamis, termasuk memberikan hak approval (`procurement.review-planning` atau `procurement.complete`) kepada PIC Perencana atau PIC Pelaksana.

---

#### Team Leader Pengadaan (`team_leader_pengadaan`)

- Mengisi form input awal dan membuat pengadaan baru (`procurement.create`).
- Mengubah dan mengarsipkan data pengadaan (`procurement.update`, `procurement.delete`).
- Menunjuk PIC Perencana dan PIC Pelaksana (`procurement.assign-pic`).
- Memantau seluruh pengadaan di sistem (`procurement.view-all`).
- Menandai dan menutup bahwa pengadaan telah selesai (`procurement.complete`).

---

#### Team Leader ICC (`team_leader_icc`)

- Menyetujui atau menolak dokumen perencanaan pengadaan yang diajukan oleh PIC Perencana (`procurement.review-planning`).
- Membuka kembali penolakan perencanaan jika diperlukan revisi ulang.
- Memantau seluruh pengadaan di sistem (`procurement.view-all`).
- Mengakses antrean menu Approval, Monitoring, dan laporan.

---

#### PIC Perencana (`pic_perencana`)

- Bertanggung jawab menyusun seluruh dokumen pada tahap perencanaan dan mengajukan persetujuan (submit approval).
- Secara bawaan hanya dapat melihat dan mengakses data pengadaan yang ditugaskan kepadanya (lihat **Prinsip Hak Akses: Visibilitas Data Per PIC**).
- Dapat diberikan wewenang approval atau peran TL oleh Administrator melalui menu Hak Akses / Pengguna jika ditugaskan sebagai pengelola approve.

---

#### PIC Pelaksana (`pic_pelaksana`)

- Bertanggung jawab melaksanakan seluruh proses pengadaan hingga pengadaan siap diselesaikan.
- Secara bawaan hanya dapat melihat dan mengakses data pengadaan yang ditugaskan kepadanya (lihat **Prinsip Hak Akses: Visibilitas Data Per PIC**).
- Dapat diberikan wewenang penutupan pengadaan atau peran TL oleh Administrator melalui menu Hak Akses / Pengguna jika ditugaskan sebagai pengelola approve.

---

#### Direksi Pekerjaan (`direksi_pekerjaan`)

- Asman bidang (atau TL K3 KAM / TL Lingkungan). Meninjau lampiran usulan pekerjaan bidangnya lalu menyetujui atau mengembalikan.
- Melihat seluruh pengadaan milik bidangnya (berdasarkan Direksi Pekerjaan pengadaan).

#### Keuangan (`keuangan`)

- **Revisi (Penyerahan & Pembayaran dengan persetujuan):** staf Keuangan melengkapi berkas **Pembayaran** setelah TL Pengadaan menyetujui Penyerahan, lalu mengajukannya ke TL Keuangan (atasan staf) dan Asman Business Support. Persetujuan Asman mencatat lunas dan menutup pengadaan. Lihat bagian *Alur Penyerahan & Pembayaran dengan Persetujuan*.
- Melihat **seluruh pengadaan** (baca saja, hak "Lihat seluruh pengadaan"), tetapi tidak lagi mengusulkan pekerjaan maupun membuka menu Usulan.
- Akun bawaan: Nova Sang Jaya (TL Keuangan, sekaligus TL atasan staf keuangan), Muhammad Jaya Junaid, Inggrid Novela Pitaloka.

#### Pengusul (`pengusul`)

- Staf/TL bidang. Hanya dapat mengusulkan pekerjaan untuk bidangnya sendiri, memantau status usulan, memperbaiki usulan yang dikembalikan, dan melihat pengadaan yang ia usulkan.

#### Manager UP (`manager`)

- **Baru:** peran khusus pemantauan untuk Manager UP Kendari. Bisa melihat **seluruh proses pengadaan** (usulan sampai pembayaran, yang berjalan maupun selesai), anggaran, amandemen, DO, pembayaran, dan request COA. Bisa membuka detail lengkap setiap pengadaan.
- **Hanya lihat:** tidak bisa membuat, mengubah, menyetujui, menunjuk PIC, atau menghapus apa pun. Ia tidak termasuk *supervisor* (`isSupervisor()` = false); `UserRole::isMonitorOnly()` = true.
- **Hak bawaan:** `procurement.view-all`, Menu Monitoring, Menu Laporan, Menu Arsip Dokumen, Menu Perencanaan Anggaran (lihat saja), dan Menu Monitoring Publik. Hak ini bisa diubah Administrator di Hak Akses. Hak bawaan diberikan oleh migrasi `2026_12_04_010829_grant_the_manager_up_role_its_monitoring_rights`.
- **Akun:** dibuat Administrator lewat menu **Pengguna** dengan peran *Manager UP*. Akun uji dari seeder: `manager.up@upkendari.test`.
- **Dashboard sendiri:** lihat *Dashboard Manager UP* di bagian Dashboard.

#### Manager UL (`manager_ul`)

- **Baru:** Manager Unit Layanan (UL). Ada 4 akun, satu per UL: ULPLTD Wua Wua, ULPLTD Poasia, ULPLTD Kolaka, ULPLTD Bau Bau. UL yang dipimpin disimpan di kolom `users.ul_group` dan dipilih Administrator saat membuat akun (*UL yang Dipimpin*).
- **Tugas:** memantau dan menyetujui/mengembalikan **Cash Card** yang diajukan pengusul di bawahnya. Ia juga bisa melihat seluruh cash card UL-nya (kecuali draft).
- **Akses dibatasi:** untuk sementara **hanya fitur Cash Card** (lihat Bab 8 → *Cash Card UL*). `/dashboard` diarahkan ke `/cash-card`; menu lain menghasilkan 403.
- **Akun uji dari seeder:** `manager.ul.wuawua@upkendari.test`, `manager.ul.poasia@upkendari.test`, `manager.ul.kolaka@upkendari.test`, `manager.ul.baubau@upkendari.test`.

#### Pengusul Cash Card UL (`pengusul_ul`)

- **Baru:** akun pengusul di bawah Manager UL. Kolom **TL / atasan langsung** wajib diisi dengan salah satu Manager UL. UL pengusul mengikuti UL Manager UL-nya.
- **Tugas:** membuat, menyimpan draft, mengubah, dan mengajukan Cash Card. Pilihan Unit/Central dibatasi sesuai kelompok UL-nya.
- **Akses dibatasi:** hanya fitur Cash Card, sama seperti Manager UL.
- **Akun uji dari seeder** (satu per UL, TL = Manager UL-nya): `pengusul.ul.wuawua@upkendari.test`, `pengusul.ul.poasia@upkendari.test`, `pengusul.ul.kolaka@upkendari.test`, `pengusul.ul.baubau@upkendari.test`.

### Pindah Akun (Administrator)

Tombol **Pindah Akun** di sudut kanan atas header, hanya untuk Administrator. Administrator memilih pengguna dari daftar yang bisa dicari, lalu bekerja sebagai pengguna itu tanpa kata sandinya. Selama mode ini, header menampilkan penanda "Mode Pindah Akun oleh …" dan tombol **Kembali ke Administrator**.

Pengamanan:

- **Pelaku:** hanya akun Administrator yang aktif dan sedang masuk sebagai dirinya sendiri. Ini bukan hak yang bisa diberikan lewat layar Hak Akses.
- **Target:** bukan Administrator lain, bukan akun nonaktif atau terhapus, bukan diri sendiri.
- **Konfirmasi kata sandi:** kata sandi Administrator diminta, lalu berlaku 15 menit untuk perpindahan berikutnya (`Impersonation::CONFIRMATION_TIMEOUT`).
- **Sesi dan CSRF:** ID sesi dan token CSRF diperbarui setiap kali pindah dan kembali.
- **Konfirmasi kata sandi tidak terbawa:** konfirmasi kata sandi sesi (`auth.password_confirmed_at`) dihapus, sehingga pengaturan keamanan akun yang dipakai tetap butuh kata sandi pemilik akun itu.
- **Tidak bisa berantai:** dari sesi pindah akun tidak bisa pindah akun lagi.
- **Diblokir selama mode pindah akun** (middleware `RestrictImpersonatedSession`): ubah profil, hapus akun, ganti kata sandi, halaman keamanan, 2FA, passkey, konfirmasi kata sandi, kelola pengguna, dan Hak Akses.
- **Catatan sesi tidak cocok:** jika catatan pindah akun di sesi tidak sesuai dengan akun yang sedang masuk, catatan itu dibuang.
- **Kembali dengan aman:** jika Administrator dinonaktifkan atau kehilangan peran selama sesi, sesi dikeluarkan sepenuhnya.
- **Audit:** setiap perpindahan tercatat di tabel `impersonation_logs` (admin, akun, IP, user agent, mulai, selesai). Keluar (logout) saat mode pindah akun juga menutup catatannya.
- **Throttle:** pindah 10 kali/menit, daftar pengguna 60 kali/menit.
- **Kode dan rute:** rute `impersonation.index` / `store` / `destroy`, logika di `App\Support\Impersonation`, test `ImpersonationTest`.

### Manajemen Pengguna: Filter Lengkap dan Struktur Jabatan

- **Filter:**
  - Cari (nama, email, atau jabatan), Peran, Bidang (termasuk "Tanpa bidang"), dan Tingkat Jabatan (Direksi Pekerjaan/Asman, Team Leader, Staf, Lainnya).
  - TL / Atasan: menampilkan TL itu beserta stafnya.
  - Status (Aktif/Nonaktif).
  - Tombol **Staf tanpa TL** dengan jumlahnya, dan Reset Filter.
  - Semua filter tersimpan di URL.
- **Tingkat jabatan:**
  - Direksi Pekerjaan = role Direksi Pekerjaan yang jabatannya bukan "TL …".
  - TL = jabatan berawalan "TL" atau punya staf. TL K3 / TL Lingkungan termasuk di sini.
  - Staf = jabatan berawalan "Staf".
- **Kolom tabel:** Jabatan menampilkan label tingkat dan jumlah staf. Kolom Bidang menandai **Belum ada TL** pada staf yang belum punya atasan.
- **Tampilan Struktur Jabatan** (`?view=structure`): per bidang ditampilkan Direksi Pekerjaan, lalu setiap TL dengan daftar stafnya, kotak peringatan "Staf tanpa TL", dan kelompok Lainnya. Klik nama untuk membuka form Ubah.
- **File:** `UserController::index` (`LEVELS`, `levelOf`, `whereLevel`), `resources/js/pages/users/index.tsx`.
- **Test:** `UserManagementTest::test_the_list_filters_by_division_level_team_leader_and_status`.

### Alur Proses di Halaman Login

Panel kiri halaman login (slide pertama, `layouts/auth/auth-showcase-layout.tsx`) disesuaikan dengan alur yang berlaku sekarang, yaitu 9 langkah dalam dua kolom:

1. **Usulan Pekerjaan** (pengusul bidang): data, TOR bertanda tangan, dan Nota Dinas Usulan dilengkapi.
2. **Persetujuan Usulan** (TL atasan → Direksi Pekerjaan).
3. **Penunjukan PIC Perencana** (TL ICC).
4. **Tahap Perencanaan** (PIC Perencana): Evaluasi Harga, Penawaran, HPE, UPB, RKS, Inisiasi SMART SCM.
5. **Persetujuan Perencanaan** (TL ICC).
6. **Penunjukan PIC Pelaksana** (TL Pengadaan).
7. **Tahap Pelaksanaan** (PIC Pelaksana → TL Pengadaan), sampai status Terkontrak.
8. **Penyerahan** (PIC Pelaksana → TL Pengadaan).
9. **Pembayaran** (Keuangan → TL Keuangan → Asman Business Support), yang mencatat lunas dan menutup pengadaan.

Catatan tambahan di bawahnya: pengadaan juga dapat dibuat langsung oleh TL Pengadaan tanpa tahap usulan. Judul slide menjadi "Dari usulan sampai pembayaran lunas…".

- Keterangan tiap langkah hanya tampil di layar setinggi minimal 896 px, agar panel tidak perlu digulir di laptop 1366×768.
- Hanya tampilan yang berubah. Data slide lain (rekapitulasi, tahapan dari Data Master, unit) tetap sama.

### Login: Passkey dan Lupa Kata Sandi Dinonaktifkan

- Tombol **Sign in with a passkey** dan tautan **Lupa kata sandi?** tidak tampil di halaman login. Route-nya (`passkey.*`, `well-known.passkeys`, `password.request/email/reset/update`) membalas **404**.
- Pengelolaan passkey di Pengaturan Keamanan dan opsi passkey di Konfirmasi Kata Sandi juga ikut tersembunyi.
- **Mengaktifkan kembali:** isi `.env` lalu jalankan `php artisan optimize:clear`:
  - `LOGIN_PASSKEYS_ENABLED=true`
  - `LOGIN_PASSWORD_RESET_ENABLED=true`
- Route tetap terdaftar, agar Wayfinder dan build frontend tidak rusak. Saklar dibaca dari `config('fortify.login_options')` lewat `App\Support\LoginOptions` dan middleware `EnsureLoginOptionEnabled`.
- **Test:** `LoginOptionsTest`. `PasswordResetTest` dan `SecurityTest` menyalakan saklarnya untuk menguji fitur saat aktif.

---

## 4. Struktur Menu & Fitur Utama

### Fitur Utama

- Dashboard
- Management Pengadaan (termasuk Form Input Awal Pengadaan)
- Penunjukan PIC
- Perencanaan Pengadaan
- Pelaksanaan Pengadaan
- Monitoring Progress (berdasarkan Status Progres)
- Generate Dokumen (UPB, RKS, HPE, dll.)
- Approval
- Laporan
- Manajemen Pengguna
- Hak Akses per peran (dapat diatur Administrator)
- Manajemen Data Master (Direksi Pekerjaan, Unit Tujuan, Status Progres, dll.)
- Penilaian Kinerja Penyedia (Vendor Assessment) dengan riwayat penyedia otomatis, integrasi denda, dan Export Excel (OpenSpout).
- Notifikasi

### Struktur Menu

```text
Dashboard

Pengadaan
├── Perencanaan Anggaran         (hak menu; PRK induk per jenis anggaran; pagu bulanan cash card & pengadaan)
├── Request COA                  (hak menu; pengajuan COA Staf/TL & edit/aktivasi Keuangan)
├── Buat Perencanaan Pengadaan   (hak: Buat perencanaan pengadaan; label "Usulkan Pekerjaan" bagi pengusul)
├── Usulan Pekerjaan             (hak menu)
├── Daftar Pengadaan             (selalu tersedia)
├── Penunjukan PIC               (hak: Tunjuk PIC)
├── Perencanaan                  (hak menu)
├── Pelaksanaan                  (hak menu)
├── Penyerahan                   (hak menu)
├── Pembayaran                   (hak menu)
├── Approval                     (hak menu)
├── Arsip Dokumen                (hak menu)
└── Penilaian Penyedia           (hak: Kelola penilaian penyedia)

Monitoring
├── Monitoring Pengadaan         (hak menu)
├── Monitoring Amandemen         (hak menu)
├── Monitoring Delivery Order    (hak menu)
├── Monitoring Kontrak           (hak menu)
└── Monitoring Publik            (hak menu)

Administrasi                     (hanya Administrator)
├── Pengguna
├── Hak Akses
└── Mode Pemeliharaan

Data Master                      (hak: Kelola data master)
├── Pejabat Unit & Direksi       (gabungan Manager Unit & Direksi Pekerjaan, bertab)
├── Mitra
├── Unit Tujuan
├── Metode Pengadaan             (gabungan Metode Pengadaan & Metode Internal, bertab)
├── Sumber Anggaran
├── Segmen COA                   (kode & pilihan Segment 1–7 serta Expense Element)
├── Jenis Kontrak
├── Format No Kontrak
├── Status Progres
├── Item Checklist
├── Dokumen & Template           (gabungan Jenis Dokumen & Template Dokumen)
└── Aspek & Lembar Penilai       (gabungan Aspek Penilaian & Lembar Penilai)

Pengaturan

Catatan: master "Nomor PR/RO" sudah dihapus; Nomor PR/PO kini diinput manual pada form pengadaan.
```

---

## 5. Alur Bisnis End-to-End

### Ringkasan Alur (kondisi terkini)

```text
Usulan Pekerjaan ──► Pembuatan Pengadaan ──► Perencanaan ──► Pelaksanaan ──► Penyerahan ──► Pembayaran
 (Pengusul/Bidang,     (Form Input Awal)      (PIC Perencana)  (PIC Pelaksana)  (bertahap,     (bertahap,
  persetujuan                                                                  diketik manual) diketik manual)
  berjenjang)
```

| Tahap | Pelaku utama | Isi singkat |
|-------|--------------|-------------|
| Usulan Pekerjaan | Pengusul / Direksi Pekerjaan | Usulan + Nota Dinas + dokumen pendukung; persetujuan berjenjang Staf → TL → Direksi Pekerjaan. |
| Pembuatan Pengadaan | Team Leader / Admin | Form Input Awal (format kontrak, metode, kategori, nilai, unit). |
| Perencanaan | PIC Perencana | Checklist perencanaan (TOR/KAK, RKS, HPE, UPB, Inisiasi SMART SCM, PR/RO, dst. sesuai format & metode); persetujuan TL. |
| Pelaksanaan | PIC Pelaksana | Checklist pelaksanaan sesuai format kontrak (lihat tabel SPK di bawah); persetujuan TL. |
| Penyerahan | PIC / Direksi Pekerjaan | Tahapan diketik manual (kontrak & riwayat hanya rekomendasi); persetujuan. |
| Pembayaran | Keuangan | Tahapan diketik manual; unggah tagihan & bukti; persetujuan. |

**Tahapan Pelaksanaan format SPK (urutan standar, dapat diubah Administrator di Data Master → Item Checklist):**

| No | Tahapan | Cara penyelesaian |
|----|---------|-------------------|
| 1 | Evaluasi Dokumen | Sesuai pengaturan item checklist |
| 2 | Penyusunan HPS | Generate HPS (satu lembar A4 portrait) / unggah |
| 3 | Hasil Pembukaan Penawaran Harga | Generate formulir SMT-FM-DAN-01.02, unggah hasil TTD |
| 4 | Pakta Integritas | **Unggah saja** |
| 5 | IDD (Integrity Due Diligence) — **opsional** | **Unggah saja** |
| 6 | Proses SMART SCM & Berita Acara | **Isi Nomor Surat/BA & Tanggal BA per dokumen** (berdampingan di kartu dokumen), generate Berita Acara, unggah hasil TTD |
| 7 | Pelaksana | Pilih pelaksana dari calon mitra + rekening |
| 8 | Jaminan Bank | Isian jaminan + unggah |
| 9 | Kontrak | Generate SPK (tabel) + SPK Syarat & Ketentuan (Pasal), unggah hasil TTD |
| 10 | Rentang Waktu | Isi rentang waktu |
| 11 | Masa Pemeliharaan / Masa Garansi | Unggah / isian |

Hasil Pembukaan Penawaran Harga, Pakta Integritas, dan IDD **hanya untuk format SPK** (dikecualikan untuk PJ dan SPPL). Rincian lengkap tiap tahap ada di subbab berikut.

### Workflow Lengkap

```text
Team Leader Mengisi Form Input Awal Pengadaan
│
├── Identitas: No Kontrak, Nama Pengadaan, Nama Mitra/Pelaksana,
│   Direksi Pekerjaan, Unit Tujuan (bisa lebih dari 1), Metode, Sumber Anggaran
└── Usulan Pekerjaan: No PRK, No Nota Dinas Usulan, No Nota Dinas ICC,
    No PR/PO (manual), No COA, No WO, Nilai Sebelum Nego,
    Nilai Setelah Nego, Status Progres
            │
            ▼
(Usulan staf: disetujui TL, lalu Asman bidang → langsung masuk ke TL ICC)
            │
            ▼
Penunjukan PIC Perencana — oleh TL ICC
            │
            ▼
Tahap Perencanaan
│
├── RAB                      (unggah; dilewati SPPL)
├── Penawaran                (unggah)
├── CSMS (Sertifikat)        (unggah)
├── Nota Dinas ke Pengadaan  (unggah)
├── HPE
├── UPB
├── RKS
├── Smart SCM
└── PR / RO (Opsional)
            │
            ▼
PIC Perencana mengajukan → Approval TL ICC
            │
            ▼
Penunjukan PIC Pelaksana — oleh TL Pengadaan (hanya setelah perencanaan disetujui)
            │
            ▼
Tahap Pelaksanaan — SPK & PJ
│
├── Penyusunan HPS            (unggah)
├── Proses SMART SCM          (unggah)
├── Berita Acara              (generate 6 dokumen)
├── Surat Pesanan
├── Jaminan Bank              (unggah)
├── Kontrak                   (generate SPK saja)
├── Rentang Waktu
├── Amandemen                 (unggah, opsional)
└── Masa Pemeliharaan         (unggah)

Tahap Pelaksanaan — SPPL
│
├── BA Negosiasi              (generate, landscape)
├── Surat Pesanan             (generate)
├── Rekening Pelaksana        (isian: no rekening, bank, nama)
├── Lampiran Surat Pesanan    (Lampiran SP Barang dan Jasa)
├── Rentang Waktu Pelaksanaan (isian: tanggal mulai + hari → tanggal akhir otomatis)
└── Masa Garansi              (isian: bulan)
            │
            ▼
PIC Pelaksana mengajukan → Approval TL Pengadaan
(ditolak: kembali ke PIC Pelaksana dengan catatan, lalu diajukan ulang)
            │
            ▼
Penyerahan & Pembayaran (Keuangan) → Pengadaan Selesai
```

#### Pembagian Peran Setelah Usulan Disetujui Asman

| Langkah | Pelaku (default) | Hak akses |
|---|---|---|
| Menunjuk PIC Perencana | TL ICC | `procurement.assign-planner` — Tunjuk PIC perencana |
| Menyetujui / menolak perencanaan | TL ICC | `procurement.review-planning` |
| Menunjuk PIC Pelaksana (setelah perencanaan disetujui) | TL Pengadaan | `procurement.assign-pic` — kini berarti Tunjuk PIC pelaksana (nilai lama dipertahankan agar peran yang sudah memilikinya tidak berubah) |
| Mengajukan pelaksanaan | PIC Pelaksana yang ditunjuk (bukan TL / admin) | otomatis dari penugasan, setelah semua tahapan wajib pelaksanaan dicentang |
| Menyetujui / mengembalikan pelaksanaan | TL Pengadaan | `procurement.review-execution` — Setujui / tolak pelaksanaan |

- **Notifikasi:** persetujuan Asman memberi tahu pemegang hak Tunjuk PIC perencana (TL ICC). Pengajuan perencanaan memberi tahu pemegang hak review perencanaan. Perencanaan yang disetujui tanpa PIC Pelaksana memberi tahu pemegang hak Tunjuk PIC pelaksana. Pengajuan pelaksanaan memberi tahu TL Pengadaan; keputusan dikirim ke PIC Pelaksana; persetujuan meneruskan ke Keuangan (notifikasi tagihan).
- **Penunjukan PIC:** layar Penunjukan PIC menampilkan kolom sesuai hak. TL ICC melihat usulan yang disetujui dan mengisi PIC Perencana; TL Pengadaan hanya melihat pengadaan yang perencanaannya disetujui dan mengisi PIC Pelaksana. Server memeriksa tiap PIC terhadap haknya sendiri. Kolom PIC Perencana di form Buat Pengadaan hanya muncul bagi pemegang hak Tunjuk PIC perencana.
- **Persetujuan pelaksanaan:** kolom baru `execution_approval_state` (belum_diajukan / menunggu_persetujuan / disetujui / ditolak), `execution_submitted_at`, `execution_reviewed_at`, `execution_reviewed_by`, `execution_review_note`, `execution_revision`. Checklist pelaksanaan terkunci selama ditinjau. Persetujuan mengisi `finance_submitted_at/by` (pengadaan masuk Penyerahan & Pembayaran). Penolakan wajib bercatatan. Pengadaan yang sudah di Keuangan sebelum migrasi ditandai disetujui. Rute: `procurements.execution-approval.store/update` (menggantikan `procurements.finance.submit`).
- **Tampilan:** kartu Persetujuan Pelaksanaan di tab Pelaksanaan, antrean Approval memuat bagian "Pelaksanaan · menunggu TL Pengadaan", dashboard punya daftar "Pelaksanaan Menunggu Persetujuan Anda", dan Riwayat Approval mencatat Pelaksanaan Diajukan / Disetujui / Ditolak.
- **Test:** `ExecutionApprovalTest`, `ProcurementWorkflowTest`, `FinanceStageTest`, `EndToEndFlowTest`, `DashboardTasksTest`, `PlannerOnCreateTest`.

### Form Input Awal Pembuatan Pengadaan

Form ini (menu **Buat Perencanaan Pengadaan**) diisi oleh **Team Leader Pengadaan** — atau peran lain yang diberi hak lewat menu Hak Akses — saat pertama kali membuat sebuah pengadaan baru, sebelum proses perencanaan dimulai. Data pada form ini menjadi identitas utama pengadaan dan akan tampil pada dashboard, monitoring, serta laporan.

#### Bagian Identitas Pengadaan

| No | Field | Tipe Input | Keterangan |
|----|-------|-----------|------------|
| 1 | Jenis Kontrak | Dropdown | Format dari master Format No Kontrak (SPK, PJ, SPPL). Kategori dipilih PIC Perencana; No Kontrak diisi PIC Pelaksana di checklist Pelaksanaan (lihat poin 30) |
| 2 | Nama Pengadaan | Text | Nama/judul pekerjaan pengadaan |
| 3 | Direksi Pekerjaan | Dropdown (single select) | Diambil dari Master Data Direksi Pekerjaan |
| 4 | Unit Tujuan | Checklist (multi select) | **Dapat lebih dari 1 unit**, minimal 1; diambil dari Master Data Unit Tujuan |
| 5 | Sumber Anggaran | Dropdown | Diambil dari master Sumber Anggaran |

**Metode Pengadaan tidak lagi diisi di form.** Metode mengikuti **Format No Kontrak**, dan setiap format punya isian *Metode Pengadaan* di Data Master.

- **Pemetaan bawaan:** SPK → SPK, PJ → Tender, SPPL → Surat Pesanan.
- **Kapan metode diterapkan:** setiap kali format sebuah pengadaan dipilih atau diganti, metodenya ikut berganti (`Procurement::booted`, event `saving`). Mengubah data lain tidak mengubah metode. Format tanpa metode tidak mengubah metode pengadaan.
- **Fungsi metode tetap sama:** menentukan template RKS (Metode SPK / Tender) dan tahapan checklist yang dilewati (Surat Pesanan melewati HPE, UPB, RKS, Inisiasi SMART SCM, PR/RO).
- **Tampilan:** Metode Pengadaan tidak ditampilkan lagi di panel identitas detail, filter dan kolom daftar pengadaan, kolom laporan dan ekspor CSV, serta filter, kolom, dan isian "Dilewati Metode" di Item Checklist. Datanya tetap tersimpan (template RKS per metode, grafik dashboard per metode, dan menu Data Master Metode Pengadaan masih ada).
- **Pengecualian tahap:** semua pengecualian per metode dipindah ke **Dilewati Format Kontrak** (migrasi `move_method_exclusions_to_contract_formats`). Contohnya, SPPL kini melewati RAB, HPE, UPB, RKS, Inisiasi SMART SCM, dan PR/RO. Tabel pengecualian per metode dikosongkan agar tidak ada pengecualian tersembunyi; mekanismenya di backend masih ada untuk pemanggil lama.
- **Migrasi:** `add_procurement_method_to_contract_number_formats` hanya mengisi pengadaan yang metodenya kosong. Data lama sudah konsisten dengan pemetaan di atas.
- **Validasi:** `procurement_method_id` tidak lagi wajib. Nilainya masih diterima dari pemanggil lama, tetapi ditimpa metode format bila format punya metode.
- **Seeder:**
  - `MasterDataSeeder` mengisi metode tiap format.
  - `DemoProcurementSeeder` mengambil metode dari format, karena event model mati saat seeding.
  - `MasterDataSeeder` tidak lagi membuat ulang item checklist bawaan yang sudah dihapus pengguna.
- **Test:** `MethodFollowsFormatTest`.

#### Bagian Calon Mitra

> **Revisi kode rekanan:** setiap calon mitra punya isian **Kode Rekanan** (opsional).
> - Saat mitra dipilih sebagai pelaksana (atau langsung untuk SPPL), kode rekanannya disalin ke pengadaan (`partner_vendor_code`).
> - Kode ini tercetak otomatis di SPK tabel (`{{kode_rekanan_mitra}}`) dan menjadi isian awal Kode Rekanan di setiap DO (bisa diubah per DO).
> - Migrasi: `add_vendor_code_to_partner_candidates`.
>
> **Revisi seeder demo:**
> - Dua dari enam pola kontrak demo kini **KHS** (PJ Barang dan SPK Barang). Pekerjaan yang masih berjalan dengan kontrak KHS mendapat Daftar Harga Satuan Kontrak (material MAK 8M) dan 3 DO: satu **Terbit** (dengan dokumen), satu **Di Laksdan** (bernomor), dan satu **Menunggu Persetujuan Asman**.
> - Sebagian pekerjaan non-KHS yang masih berjalan mendapat **Amandemen I Terbit** (dengan dokumen, pasal diambil dari kontrak) dan Amandemen II yang **Di Laksdan** atau **Menunggu Persetujuan TL**.
> - Semua calon mitra demo punya kode rekanan.

> **Revisi (calon mitra di checklist, wajib lengkap):**
> - Calon mitra tidak lagi tampil di bagian atas tab Perencanaan, tetapi **di dalam tahapan checklist "Penawaran"**.
> - Setiap calon wajib berisi: nama, direktur, alamat, nomor dan tanggal surat penawaran, **nilai total penawaran sebelum nego**, dan **unggahan berkas penawaran harga** (PDF/JPG/PNG, bisa diganti).
> - Tahapan Penawaran baru bisa dicentang bila minimal ada satu calon dan semua calon lengkap. Unggahan dokumen "Penawaran" yang terpisah dilepas dari tahapan ini.
> - Tahapan yang terlanjur dicentang tetapi calonnya belum lengkap tetap dihitung belum selesai, jadi perencanaan belum bisa diajukan.
> - Status otomatis "Menunggu Penawaran" mengikuti kelengkapan penawaran calon mitra.
> - **Nota Dinas ke Pengadaan** (dulu "Nota Dinas ke Manager"):
>   - Nomor dan tanggalnya kini diisi di tahapan checklist "Nota Dinas ke Pengadaan" bersama unggahan berkasnya, dan wajib sebelum tahapan dicentang.
>   - Inputannya dihapus dari form Edit Identitas dan dari panel Identitas.
>   - Data lama tetap tersimpan dan tetap dipakai dokumen.
> - **Test:** `PlanningInputsTest`.

> **Revisi (calon mitra lebih dari satu):** calon mitra tidak lagi diisi di form Ubah Data, tetapi di kartu **Calon Mitra** pada tab Perencanaan (tabel `procurement_partner_candidates`). Kartu ini diisi oleh PIC Perencana atau pemegang hak isi perencanaan.
> - **SPK/PJ:** calon mitra boleh lebih dari satu (tambah/ubah/hapus). Mendaftarkan calon belum berarti memilih pelaksana.
> - **SPPL (tunjuk langsung):** hanya boleh **satu** mitra, dan mitra itu langsung menjadi pelaksana.
> - Tahapan pelaksanaan **"Rekening Pelaksana" diganti menjadi "Pelaksana"**. Isinya: PIC Pelaksana memilih pelaksana dari daftar calon mitra, lalu mengisi nomor rekening, bank, dan pemilik rekening.
> - Data calon yang dipilih (nama, direktur, alamat, no./tgl. surat penawaran) disalin ke pengadaan (`partner_candidate_id`, `partner_name`, dst.), sehingga placeholder dokumen lama tetap berfungsi.
> - Calon yang sudah dipilih tidak bisa dihapus. Bila calon itu dikoreksi, data pengadaan ikut diperbarui.
> - Data mitra lama otomatis dipindah menjadi calon terpilih (migrasi `create_procurement_partner_candidates_table`).
> - **Test:** `PartnerCandidateTest`.
>
> Field calon mitra:

| No | Field | Tipe Input | Keterangan |
|----|-------|-----------|------------|
| 1 | Nama Calon Mitra | Text | Wajib per calon; nama mitra/penyedia (`partner_name` setelah dipilih) |
| 2 | No. Surat Penawaran | Text | Opsional; nomor surat penawaran dari penyedia (`quotation_number`) |
| 3 | Tgl. Surat Penawaran | Date | Opsional; tanggal surat penawaran (`quotation_date`) |
| 4 | Nama Direktur | Text | Opsional; nama direktur perusahaan mitra (`partner_director_name`) — dipanggil di template dengan `{{nama_direktur}}` |
| 5 | Alamat Perusahaan | Textarea | Opsional; alamat perusahaan mitra (`partner_address`) — dipanggil di template dengan `{{alamat_perusahaan}}` atau `{{alamat_mitra}}` (otomatis terpanggil di kolom KEPADA pada dokumen Surat Pesanan) |

#### Bagian Usulan Pekerjaan

| No | Field | Tipe Input | Keterangan |
|----|-------|-----------|------------|
| 1 | No. PRK | Text | Opsional (Berpasangan dengan No. COA) |
| 2 | No. COA | Text | Opsional |
| 3 | No. PR | Text (input manual) | Opsional (Berpasangan dengan No. WO) |
| 4 | No. WO | Text | Opsional |
| 5 | No. Nodis Usulan & Tgl. Nodis Usulan | Text & Date | Nomor dan tanggal nota dinas usulan (`proposal_memo_date`) |
| 6 | No. Nodis Manager & Tgl. Nodis Manager | Text & Date | Nomor dan tanggal nota dinas ke manager (`icc_memo_date`, sebelumnya Nota Dinas ICC) |
| 7 | Nilai (Sebelum Nego) | Number (currency, Rupiah) | Nilai HPE / anggaran sebelum negosiasi |
| 8 | Nilai Setelah Nego | Number (currency, Rupiah) | Opsional; hasil kesepakatan negosiasi harga |

> **Catatan Penyempurnaan Form:**
> - Inputan nomor dan tanggal nota dinas disatukan di Edit Identitas Pengadaan.
> - Form "Nota Dinas ke Manager" yang terpisah telah dihapus seluruh inputannya, dan field Nota Dinas ICC diganti namanya menjadi **Nota Dinas ke Manager** lengkap dengan tanggal suratnya (`icc_memo_date`).
> - Field **Nama Mitra**, **No. Surat Penawaran**, **Tgl. Surat Penawaran**, **Nama Direktur**, dan **Alamat Perusahaan** dipindahkan ke bagian tersendiri bernama **Calon Mitra**.
> - Target Penyelesaian sudah dihapus dari form. Data lama yang sudah terisi tetap tersimpan.

#### Status Progres Otomatis

**Status Progres tidak lagi diisi manual.** Sistem menetapkannya sendiri dari posisi pengadaan dan dokumennya (`App\Services\ProgressStatusResolver`). Status dihitung ulang setiap kali:
- pengadaan disimpan;
- dokumen digenerate atau dihapus;
- salinan bertanda tangan diunggah atau dihapus;
- checklist dicentang atau disinkronkan.

Status ditulis dengan query langsung, sehingga tidak memicu sinkronisasi ulang isi dokumen.

| Tahap | Status | Kapan berlaku |
|---|---|---|
| Usulan (pengusul) | Penyusunan TOR | TOR belum diunggah bertanda tangan (sudah/belum digenerate) |
| | Draft Nodis Usulan | TOR sudah diunggah, Nota Dinas Usulan belum |
| | Approval Usulan | menunggu persetujuan TL / Asman |
| | Revisi Usulan | usulan dikembalikan |
| Perencanaan SPK / PJ | Inisiasi Rendan | sudah di TL ICC, PIC Perencana belum ditunjuk |
| | Penyusunan RKS | RKS, UPB, HPE belum digenerate atau RAB belum diunggah |
| | Menunggu Penawaran | penawaran harga belum diunggah |
| | Draft Nodis ke Pengadaan | Nota Dinas ke Pengadaan belum diunggah / belum diajukan |
| Perencanaan SPPL | Inisiasi Rendan | idem |
| | Draft Nota Dinas ke Laksdan | PIC ditunjuk, dokumen rendan belum lengkap / belum diajukan |
| Persetujuan | Menunggu Approval ICC / Revisi Perencanaan | perencanaan diajukan / dikembalikan |
| Pelaksanaan SPK / PJ | Inisiasi Laksdan | sudah di TL Pengadaan, PIC Pelaksana belum ditunjuk |
| | Penyusunan HPS | Penyusunan HPS belum diunggah |
| | Proses SMART SCM | dokumen SMART SCM dan seluruh Berita Acara belum lengkap |
| | Penyusunan Kontrak | kontrak, jaminan, rentang waktu, masa pemeliharaan |
| Pelaksanaan SPPL | Inisiasi Laksdan / Penyusunan Surat Pesanan | BA Negosiasi, Surat Pesanan, dan tahapan SPPL lain |
| Persetujuan | Menunggu Approval TL Pengadaan / Revisi Pelaksanaan | pelaksanaan diajukan / dikembalikan |
| Keuangan | Terkontrak | disetujui TL Pengadaan; proses Penyerahan dan Pembayaran |
| | Selesai | pembayaran dicatat |
| Manual | Batal | dipilih TL / admin lewat **Batalkan Pengadaan** (alasan wajib). Tetap Batal sampai **Cabut Pembatalan**; kedua aksi tercatat di histori |

Aturan tambahan:
- **Format SPPL:** pengadaan berformat SPPL (atau bermetode Surat Pesanan) mengikuti jalur SPPL.
- **Tahap yang dilewati:** dokumen dari tahap yang dilewati format itu tidak ditunggu.
- **Data Master Status Progres:**
  - Setiap status punya `system_key` tetap, dan kolom **Diatur Otomatis** menjelaskan aturannya.
  - Nama, kategori, dan urutan status tetap bisa diubah di layar Data Master.
  - Status yang dinonaktifkan tidak dipakai sistem; pengadaan tetap pada status terakhirnya.
- **Status lama:** Pending, Kelengkapan Dokumen, Penawaran Harga, Disposisi AMS, dan Proses Validasi dinonaktifkan (tidak dihapus). Migrasi `automate_progress_statuses_and_merge_smart_scm_step` menghitung ulang status semua pengadaan, dan pengadaan yang Batal tetap Batal.
- **Form:** isian Status Progres dihapus dari form Buat/Ubah Pengadaan. Kartu Status Progres di detail kini hanya menampilkan status beserta alasannya, plus tombol Batalkan / Cabut Pembatalan untuk TL / admin.
- **Checklist pelaksanaan:** "Proses SMART SCM" dan "Berita Acara" digabung menjadi satu checklist, **Proses SMART SCM & Berita Acara**, berisi dokumen SMART SCM dan 6 Berita Acara.
  - Pada pengadaan yang masih berjalan, langkah gabungan dianggap selesai hanya bila kedua langkah lama sudah selesai.
  - Item "Berita Acara" lama dinonaktifkan.
- **Test:** `AutomaticProgressStatusTest`.

#### Output Form

- Data pengadaan tersimpan sebagai record baru dengan status awal (default: **Pending** atau **Inisiasi Laksdan**).
- Sistem generate Nomor Pengadaan otomatis (ID unik) sebagai referensi internal.
- Setelah form ini tersimpan, Team Leader dapat melanjutkan ke tahap **Penunjukan PIC Perencana**.

### Alur Bisnis per Tahap

Setiap pengadaan mengikuti tahapan yang telah ditentukan. Setiap tahapan memiliki PIC, status, checklist dokumen, serta histori aktivitas yang dapat dipantau.

#### 0. Tahap Usulan Pekerjaan (Bidang)

Pekerjaan dapat berawal dari bidang pengguna:

1. **Pengusul** (Staf/TL bidang, peran `pengusul`) membuka menu **Usulkan Pekerjaan** dan mengisi (semua wajib kecuali yang ditandai opsional):
   1. Nama Pengadaan
   2. Direksi Pekerjaan — otomatis mengikuti bidang akun pengusul, tidak dapat diganti
   3. Sumber Anggaran
   4. Unit Tujuan
   5. Nomor PRK (bisa lebih dari satu)
   6. Nomor PR (bisa lebih dari satu)
   7. Nomor COA (bisa lebih dari satu)
   8. Nomor SR — opsional (bisa lebih dari satu)
   9. Nomor WO — opsional (bisa lebih dari satu)
   10. Nomor Nota Dinas Usulan
   11. Tanggal Nota Dinas Usulan
   12. **Dokumen Usulan** — pengusul hanya mengunggah **dua dokumen**: **TOR** dan **Nota Dinas Usulan** (PDF/JPG/PNG, maks. 20 MB). TOR otomatis **digenerate** dari template saat usulan dikirim; pengusul melengkapinya lewat **Edit TOR**, mencetak, menandatangani, lalu mengunggah TOR bertanda tangan. Keduanya boleh diunggah di form atau sesudahnya di halaman usulan. **Usulan baru dapat disetujui TL/Asman setelah kedua dokumen terunggah.** Kedua dokumen ini menggantikan tahapan *TOR / KAK* dan *Nota Dinas Usulan* yang dihapus dari checklist perencanaan, dan tetap wajib terunggah sebelum perencanaan diajukan (juga untuk pengadaan yang dibuat langsung oleh TL Pengadaan).

   Nomor yang lebih dari satu diisi per baris (tombol *Tambah*) dan disimpan sebagai satu daftar dipisah koma (`{{nomor_prk}}`, `{{nomor_sr}}`, dst. di dokumen menampilkan seluruh daftar). Metode pengadaan, nilai, calon mitra, nota dinas ke manager, dan catatan diisi kemudian oleh pengadaan/perencana setelah usulan disetujui (inputan perencana akan disesuaikan lagi). Status usulan: **Menunggu Persetujuan**.

   > **Revisi (usulan wajib lengkap):** usulan **tidak masuk** ke persetujuan TL maupun Asman sebelum pengusul melengkapi semua item berikut:
   > - Data: nama pengadaan, direksi pekerjaan, sumber anggaran, unit tujuan, nomor PRK, nomor PR, nomor COA, nomor dan tanggal nota dinas usulan.
   > - Dokumen: TOR (generate lalu unggah yang sudah TTD) dan unggahan nota dinas usulan.
   > - SR dan WO tetap opsional.
   >
   > Cara kerjanya:
   > - Selama belum lengkap, usulan **tertahan di pengusul**. Statusnya "Belum Lengkap", tidak tampil di antrean dan dashboard TL/Asman, tidak dikirim notifikasi, dan tidak bisa disetujui.
   > - Halaman usulan menampilkan daftar yang masih kurang.
   > - Begitu lengkap, usulan **otomatis diteruskan** ke TL/Asman satu kali (riwayat "Usulan diajukan" dan notifikasi), dicatat di `proposal_completed_at`.
   > - Bila berkas dihapus saat menunggu persetujuan, usulan kembali tertahan.
   > - Usulan yang sudah terlanjur di antrean tetapi belum lengkap otomatis ditahan oleh migrasi `require_complete_proposals_and_planning_inputs`.
   > - Perencanaan juga tidak bisa diajukan bila data identitas di atas belum lengkap. Tab Perencanaan menampilkan peringatan "Data identitas pengadaan belum lengkap" untuk dilengkapi lewat Edit Identitas Pengadaan.
   > - **Test:** `ProposalCompletenessTest`.
2. **Persetujuan dua tingkat.** Usulan staf lebih dulu disetujui **TL atasan langsung** pengusul (status *Menunggu Persetujuan TL*), lalu **Direksi Pekerjaan / Asman** bidang (status *Menunggu Persetujuan Asman*). TL atasan diatur per akun di **Manajemen Pengguna → TL / Atasan Langsung** (`users.team_leader_id`); siapa pun yang menjadi atasan staf otomatis mendapat antrean persetujuan di menu Usulan Pekerjaan dan dashboard. Usulan dari TL sendiri, atau dari staf tanpa TL, langsung ke Asman. Jika TL atasan sekaligus Direksi Pekerjaan bidangnya (K3 KAM, Lingkungan), cukup satu kali persetujuan.
   **Direksi Pekerjaan** (Asman bidang, atau TL untuk K3 KAM dan Lingkungan, peran `direksi_pekerjaan`) menerima notifikasi setelah TL menyetujui dan melihat usulan pada menu **Usulan Pekerjaan** dan kartu dashboard. Halaman **Tinjau Usulan** menampilkan PDF TOR (dan lampiran lain bila ada) berukuran besar di kiri dan ringkasan data serta tombol **Setujui Usulan** / **Kembalikan ke Pengusul** di kanan. Mengembalikan wajib disertai catatan.
   > **Revisi (TL K3 KAM / Lingkungan = Direksi Pekerjaan):**
   > - Persetujuan TL menjadi **persetujuan akhir**, dan usulan langsung masuk perencanaan, bila TL itu Direksi Pekerjaan bidangnya **atau** bidang itu tidak memiliki akun Direksi Pekerjaan (Asman) lain (`ProcurementService::teamLeaderApprovalIsFinal()`). Dengan begitu usulan tidak pernah menunggu Asman yang tidak ada, meski data akun TL berubah (mis. perannya bukan Direksi Pekerjaan atau haknya dicabut).
   > - Usulan yang terlanjur menunggu di level Direksi Pekerjaan pada bidang tanpa akun Asman kini muncul di antrean TL pengusul dan dapat diputuskan olehnya. Di bidang yang punya Asman, TL tetap tidak memutuskan level Asman.
   > - Label status "Menunggu Persetujuan Asman" diganti **"Menunggu Persetujuan Direksi Pekerjaan"** (untuk K3/Lingkungan, penyetujunya TL).
   > - Panel keputusan memberi tahu TL bila persetujuannya langsung meneruskan usulan ke perencanaan.
   > - **Test:** `TeamLeaderApprovalTest` (K3 & Lingkungan, bidang tanpa akun Asman, usulan yang terlanjur menunggu).
   > - **Berlaku juga untuk Amandemen dan DO:**
   >   - Pengajuan staf K3/Lingkungan langsung ke TL (sebagai Direksi Pekerjaan) dan cukup sekali disetujui. Amandemen diteruskan ke Laksdan dengan nomor Amd, DO ke Rendan.
   >   - Bila TL bukan Direksi Pekerjaan dan bidang tak punya akun Asman, persetujuan TL menjadi akhir.
   >   - Permohonan yang terlanjur menunggu di level Direksi Pekerjaan bisa diputuskan TL pengusul dan tampil di antrean Approval-nya (`AmendmentService` / `DeliveryOrderService::teamLeaderDecidesLast()` dan `asmanLevelDeciders()`, `ContractRequestQueue`).
   >   - Label "Menunggu Persetujuan Asman" menjadi "Menunggu Persetujuan Direksi Pekerjaan".
   >   - **Test:** `AmendmentTest`, `DeliveryOrderTest`.
3. Usulan yang **dikembalikan** (oleh TL maupun Asman) dapat diperbaiki pengusul (ubah data, tambah/hapus lampiran) lalu **Ajukan Ulang**; pengajuan ulang mulai lagi dari TL.
4. Usulan yang **disetujui Asman** langsung masuk perencanaan untuk **penunjukan PIC Perencana** oleh TL Pengadaan: muncul di Penunjukan PIC, Perencanaan, Monitoring Publik, dan TL Pengadaan/TL ICC mendapat notifikasi. Sebelum disetujui, usulan tidak tampil di perencanaan dan PIC tidak dapat ditunjuk.
5. Direksi Pekerjaan yang mengusulkan untuk bidangnya sendiri langsung berstatus disetujui. Direksi Pekerjaan tidak dapat menyetujui usulan bidang lain maupun usulannya sendiri.

Hak akses terkait (dapat diatur di menu Hak Akses): `procurement.propose` (Mengusulkan Pekerjaan), `procurement.approve-proposal` (Menyetujui Usulan), `menu.proposals` (menu Usulan Pekerjaan). Bidang setiap akun diatur pada **Manajemen Pengguna → Bidang (Direksi Pekerjaan)**, wajib untuk peran Pengusul dan Direksi Pekerjaan.

Akun bidang dibuat oleh `DivisionUserSeeder` (`php artisan db:seed --class=DivisionUserSeeder`), hanya membuat akun yang belum ada (password awal `password`, email `nama.lengkap@upkendari.go.id`). Akun Asman dibuat atas nama jabatan (`asman.operasi@`, `asman.engineering@`, `asman.pemeliharaan@`, `asman.bs@`) karena nama orangnya belum ditentukan, dan dapat diganti lewat Manajemen Pengguna. TL K3 KAM (Musriadi) dan TL Lingkungan (Sadri) berperan sebagai Direksi Pekerjaan bidangnya; Muhammad Amrullah sebagai Team Leader Pengadaan; Bastial tetap PIC Perencana.

Nomor usulan: usulan mendapat nomor sementara berawalan **USL/** (mis. `USL/2026/10/0001`) sampai pengadaan memberi nomor kontrak.

Setelah usulan disetujui, **TL Pengadaan** melengkapi data yang tidak diketahui bidang (Jenis Kontrak, nilai, calon mitra; metode pengadaan mengikuti format) lewat **Ubah Data**. Kategori dipilih PIC Perencana dan No Kontrak diisi PIC Pelaksana (poin 30). Selama Jenis Kontrak dan Kategori (untuk SPK/PJ) belum terisi, dokumen perencanaan belum bisa digenerate dan perencanaan belum bisa diajukan — tab Perencanaan menampilkan peringatan data apa yang kurang. *(Inputan lanjutan untuk perencana menunggu daftar dari pengguna.)*

Di setiap detail pengadaan ada tab bernama **pengusul / pembuat pengadaan** (di kiri tab Perencanaan) berisi kedua dokumen tersebut: pratinjau/edit draf TOR, berkas TOR bertanda tangan, dan scan Nota Dinas Usulan.

#### 0b. Tahap Pembuatan Pengadaan

Team Leader Pengadaan mengisi **Form Input Awal Pembuatan Pengadaan** (lihat bagian di atas) untuk mendaftarkan pengadaan baru ke dalam sistem secara langsung (tanpa tahap usulan).

#### 1. Tahap Perencanaan

##### Penunjukan PIC Perencana

Sebelum proses perencanaan dimulai, **Team Leader Pengadaan** wajib menunjuk **1 orang PIC Perencana** yang akan bertanggung jawab menyusun seluruh dokumen perencanaan.

**Beban kerja PIC saat penunjukan.** Di setiap pilihan PIC (menu Penunjukan PIC, kartu Penunjukan PIC di detail pengadaan, dan form Buat Pengadaan) ditampilkan beban kerja kandidat agar penunjuk bisa membagi tugas secara merata:

- PIC Perencana: jumlah **perencanaan berjalan** (sebagai PIC Perencana, belum disetujui) dan **pengadaan aktif** total.
- PIC Pelaksana: jumlah **pelaksanaan berjalan** (sebagai PIC Pelaksana, perencanaan sudah disetujui) dan **pengadaan aktif** total.
- Pengadaan aktif = belum selesai dan tidak batal; satu pengadaan dengan PIC yang sama di dua peran dihitung sekali.
- Warna lencana: hijau (< 5 aktif), kuning (5–7), merah (≥ 8).

##### Daftar PIC Perencana

- Himatullah
- Bastial
- Iklan Nano
- Putu Wisna

##### Checklist Perencanaan

| Tahapan | Cara penyelesaian |
|---------|-------------------|
| Evaluasi Harga (dulu RAB) | Generate dari Rincian Item (harga per calon mitra), lalu unggah hasil tanda tangan — dilewati untuk format SPPL (lihat poin 19) |
| Penawaran | **Isian** calon mitra beserta penawarannya — untuk SPPL satu mitra tunjuk langsung, sekaligus mencakup Evaluasi Harga |
| CSMS (Sertifikat) — opsional | **Unggah saja** |
| Nota Dinas ke Pengadaan | **Unggah saja** |
| HPE (Harga Perkiraan Engineer) | Generate dari template, lalu unggah hasil tanda tangan |
| UPB | Generate dari template, lalu unggah hasil tanda tangan |
| RKS (Rencana Kerja dan Syarat) | Generate dari template, lalu unggah hasil tanda tangan |
| Inisiasi SMART SCM | Centang |
| PR / RO — opsional | Centang |

- Tahapan **unggah saja** tidak menampilkan tombol generate maupun edit: dokumen disiapkan di luar sistem, diunggah (boleh beberapa berkas, PDF/JPG/PNG), lalu tahapan dapat dicentang dan lanjut ke tahap berikutnya.
- Tahapan wajib yang memiliki dokumen tetap **wajib diunggah** sebelum dapat dicentang.
- Tahapan **Checklist Perencanaan**, **Nota Dinas Usulan**, dan **TOR / KAK** (perencanaan) serta **Evaluasi Dokumen** (pelaksanaan) dinonaktifkan; TOR dan Nota Dinas Usulan kini diunggah di tab dokumen pengguna. Tahapan tersebut masih ada di Data Master dan dapat diaktifkan kembali.
- Tahapan **opsional** (mis. CSMS, Amandemen) dapat langsung dicentang tanpa dokumen; dokumennya tetap bisa diunggah bila pekerjaan memerlukannya. Sifat opsional diatur di **Data Master → Item Checklist**.
- Sifat "unggah saja" diatur per jenis dokumen di **Data Master → Jenis Dokumen** (saklar *Hanya diunggah (tanpa generate)*).

##### Susunan Tahapan per Format Kontrak & Metode

Susunan tahapan dapat disesuaikan tanpa mengubah kode, di **Data Master → Item Checklist**:

- **Dilewati oleh Format Kontrak** — tahapan tidak dipakai oleh format kontrak tertentu. Contoh bawaan: format **SPPL** melewati RAB, sehingga RAB dan Penawaran disatukan menjadi Penawaran.
- **Dilewati oleh Format Kontrak** — contoh bawaan: SPPL (metode Surat Pesanan) melewati RAB, RKS, Inisiasi SMART SCM, PR/RO, UPB, dan HPE. *(Isian "Dilewati oleh Metode Pengadaan" sudah dihapus; metode mengikuti format.)*
- Format kontrak baru dapat ditambah di **Data Master → Format No Kontrak**, lalu diatur tahapan mana yang dilewatinya.
- Susunan berlaku untuk pengadaan baru, dan untuk pengadaan lama saat datanya disimpan ulang (tahapan yang sudah selesai tetap tersimpan sebagai riwayat).

##### Output

- Seluruh dokumen perencanaan selesai.
- Dokumen RKS, UPB, dan HPE berhasil dibuat.
- Status siap untuk pelaksanaan.
- Team Leader melakukan persetujuan dokumen.
- Team Leader menunjuk PIC Pelaksana.

---

#### 2. Tahap Pelaksanaan

##### Penunjukan PIC Pelaksana

Setelah dokumen perencanaan disetujui, **Team Leader Pengadaan** menunjuk **1 orang PIC Pelaksana** yang bertanggung jawab menjalankan seluruh proses pengadaan hingga selesai.

##### Daftar PIC Pelaksana

- Sabrin
- Ahmad Bukhari
- Supriadi

##### Checklist Pelaksanaan — format SPK & PJ

> **Revisi SPK tabel + Pasal:**
> - **SPK (format SPK)** kini berbentuk tabel seperti contoh SPK UP Kendari (template `kontrak/spk.html`, khusus format SPK):
>   - Nomor, tanggal, dan judul.
>   - Dokumen terkait: Permintaan Penawaran, Surat Penawaran, BA Klarifikasi/Negosiasi.
>   - Sumber dana, Kepada (mitra + alamat), kode rekanan, dan tempat penyerahan.
>   - Tabel barang/pekerjaan (jumlah, satuan, harga satuan, jumlah harga, batas waktu), jumlah/PPN/total/terbilang dari nilai setelah nego.
>   - Tanda tangan Direktur mitra dan Manager.
>   - Rincian item dan data yang belum ada di sistem (nomor PP, BA Klarifikasi, kode rekanan) diisi di editor dokumen.
> - **Pasal-pasal SPK** yang lama dipindah menjadi dokumen baru **"SPK - Syarat & Ketentuan (Pasal)"** (kode `spk-pasal`, template SPK Barang/Jasa sesuai kategori), tetap di tahapan checklist **Kontrak** tepat di bawah SPK.
> - Jenis dokumen kini bisa dibatasi untuk satu format kontrak (Data Master → Jenis Dokumen → "Hanya untuk Format Kontrak"). Dokumen Pasal hanya diminta untuk format SPK; PJ tetap satu dokumen Surat Perjanjian.
> - Kebutuhan Penyerahan/Pembayaran untuk SPK kini dibaca dari dokumen Pasal.
> - Dokumen SPK lama yang berisi pasal otomatis dipindah menjadi dokumen Pasal (migrasi `split_spk_into_table_and_articles`), sehingga tidak ada dokumen yang hilang; SPK tabelnya tinggal digenerate.
> - **Test:** `SpkContractDocumentsTest`.

> **Catatan:** tabel di bawah adalah susunan awal. Susunan tahapan Pelaksanaan SPK terkini (termasuk Hasil Pembukaan Penawaran Harga, Pakta Integritas, IDD opsional, serta isian Nomor & Tanggal BA) ada di **Bab 5 → Ringkasan Alur** dan **Tahapan Pelaksanaan Khusus SPK**.

| Tahapan | Cara penyelesaian |
|---------|-------------------|
| Penyusunan HPS | Unggah saja |
| Proses SMART SCM | Unggah saja |
| Berita Acara | **Generate** 6 dokumen (Aanwijzing, Lampiran BAPP, Evaluasi Teknis, Evaluasi Harga, Hasil Evaluasi, Klarifikasi) lalu unggah hasil TTD |
| Surat Pesanan | Centang |
| Jaminan Bank | Unggah saja |
| Kontrak | **Format SPK:** dua dokumen, masing-masing digenerate lalu diunggah hasil TTD-nya: (1) **SPK (Surat Perintah Kerja)** berbentuk tabel; (2) **SPK - Syarat & Ketentuan (Pasal)** berisi pasal-pasal (dulu isi SPK). **Format PJ:** satu dokumen Surat Perjanjian (sudah berisi pasal). Lampiran SPK dan BA Negosiasi tidak diminta |
| Rentang Waktu | Centang |
| Amandemen — opsional | Unggah saja |
| Masa Pemeliharaan | Unggah saja |

- **Generate dokumen hanya pada Berita Acara dan Kontrak**; tahapan lain cukup diunggah.
- **Penyusunan Kontrak dihapus** (dinonaktifkan) untuk semua format.

##### Kategori Kontrak (SPK & PJ) dari Data Master Jenis Kontrak

- Untuk SPK/PJ, **Kategori** diambil dari **Data Master → Jenis Kontrak** (bawaan: KHS, Lumsum, Barang, Jasa; dapat ditambah/diubah). Kategori (Barang, Jasa, KHS, Barang dan Jasa) dipilih PIC Perencana pada panel identitas di detail pengadaan (poin 30), bukan lagi di form Buat/Ubah Pengadaan. Format lain (mis. SPPL) tidak meminta kategori.
- Setiap Jenis Kontrak memiliki **Format Dokumen** (Umum / Barang / Jasa) yang menentukan template SPK/PJ yang digenerate. Kategori Barang/Jasa pengadaan (`work_category`) tidak lagi dipilih manual, melainkan otomatis mengikuti Jenis Kontrak yang dipilih.
- Kategori tampil sebagai **Kategori Kontrak** pada panel identitas dan dapat diubah PIC Perencana sebelum perencanaan disetujui; mengubahnya ikut memperbarui format dokumen.
- Format mana yang meminta kategori diatur di **Data Master → Format No Kontrak** (sakelar "Pilih Barang / Jasa").
- Jenis kontrak tersedia sebagai placeholder `{{jenis_kontrak}}`, format dokumennya sebagai `{{kategori_pekerjaan}}`.
- **Template Dokumen** dapat dibatasi per **Metode**, per **Format No Kontrak** (SPK/PJ/SPPL), dan per **Kategori** (Barang/Jasa). Saat generate, template paling spesifik yang cocok dipakai (metode → format → kategori → versi terbaru); template tanpa batasan menjadi cadangan. Mengaktifkan template satu kategori/format tidak menonaktifkan template kategori/format lain.
- Template terpasang:
  - **SPK Jasa**: format perjanjian 20 pasal (lingkup pekerjaan).
  - **SPK Barang**: layout yang sama, pasal disesuaikan untuk barang (Jenis dan Jumlah Barang, Spesifikasi dan Mutu Barang, penyerahan di Gudang, Bon Penerimaan Barang, garansi barang). Redaksi masih standar — dapat disempurnakan di Template Dokumen.
  - **HPE PJ Barang**: "Harga Perkiraan Enjiniring" — kop logo + PT PLN Nusantara Power UP Kendari, Nomor `{{nomor_nota_dinas_usulan}}-HPE(A)`, Dasar Usulan, tabel No | Stock Code | Nama Barang dan Spesifikasi | Qty | Stn | Harga HPE (Rp.) | Keterangan, tanda tangan {{direksi_pekerjaan}} & TL Inventori Kontrol & Gudang, disahkan Manager UP Kendari.
  - **RKS PJ Jasa (Penunjukan Langsung)**: cover berbingkai (logo, PT PLN NUSANTARA POWER UP KENDARI, judul RKS, Nomor `{{nomor_rks}}`, Tanggal, "UNTUK {{nama_pengadaan}}", UP KENDARI + tahun), Daftar Isi, BAB I Umum (Dasar Hukum, Pengertian & Istilah, Undangan), BAB II Instruksi kepada Peserta (A–M, termasuk Syarat-Syarat Perjanjian 1–19), BAB III Kepatuhan Hukum & Anti Penyuapan, BAB IV Penutup + tanda tangan (TL Inventori Kontrol & Gudang, Officer Inventori Kontrol = {{pic_perencana}}, Manager UP Kendari, {{direksi_pekerjaan}}), Lampiran 1–13 (spesifikasi, contoh surat penawaran, rincian harga, surat pernyataan, pakta integritas, referensi pengalaman, ketentuan blacklist, surat minat, kesanggupan TOR, K3L, TOR, cara VICON). ±41 halaman.
  - **UPB PJ (Usulan Pengadaan Barang / Jasa)** — berlaku untuk PJ Barang maupun Jasa: kop logo + PT PLN Nusantara Power UP Kendari, judul bergaris bawah, Nomor `{{nomor_nota_dinas_usulan}}`, Sumber Dana `{{sumber_anggaran}}-{{tahun}}`, Peruntukan {{nama_pengadaan}}, Dasar Usulan "NOTA DINAS {{nomor_nota_dinas_icc}}", tabel No | Stock Code | Nama Barang dan Spesifikasi | No. Requisisi ({{nomor_pr_po}}) | No. WO ({{nomor_wo}}) | WO Description | Qty | Satuan | Tgl Dibutuhkan ({{target_penyelesaian}}) | Keterangan, tanda tangan TL Inventori Kontrol & Gudang, Officer Inventori Kontrol ({{pic_perencana}}), disetujui {{direksi_pekerjaan}}. 1 halaman A4 potret.
  - `{{nomor_rks}}` disusun otomatis dari No Kontrak: `KDD017.PJ/612/UPKD/2026` → `017.RKS-PJ/612/UPKD/2026`.
  - Klausul khusus paket (tahapan pembayaran, level CSMS, detail laporan) ditulis sebagai isian titik-titik/umum untuk disesuaikan di editor dokumen.
  - HPE PJ Jasa dan format PJ lainnya menyusul (sementara memakai template HPE umum).
- Urutan prioritas pemilihan template: **format kontrak → kategori → metode → versi terbaru**.
- **Dokumen yang belum pernah diedit** otomatis berpindah ke template yang paling cocok saat ini (mis. setelah template PJ/kategori baru dipasang atau kategori pengadaan diubah). Dokumen yang sudah diedit tetap memakai template saat dibuat; gunakan "Muat Ulang dari Template" bila ingin pindah.
- **HPE PJ** sementara berlaku untuk Barang maupun Jasa; template HPE khusus Jasa yang ditambahkan nanti otomatis lebih diutamakan.

##### Performa Dokumen Panjang

- **Editor dokumen**: polling tiap ±4 detik hanya membawa sidik versi (`liveVersion`, 40 karakter); isi dokumen diunduh ulang hanya bila sidiknya berubah.
- **Penyegaran di server** di-cache per dokumen (sidik data pengadaan + versi template + versi dokumen): dokumen tidak disusun ulang selama tidak ada yang berubah.
- **Render browser**: bab, lampiran, dan cover yang berada di luar layar tidak di-layout/paint sampai digulir (`content-visibility: auto`), di editor dokumen maupun editor template.
- **Pratinjau PDF** draf disimpan di disk per dokumen (berdasarkan sidik isi); pratinjau ulang tanpa perubahan atau versi tersimpan tidak dirender ulang. Unduhan PDF memakai cache yang sudah ada.
- **Daftar Template Dokumen** tidak lagi mengirim isi seluruh template; isi diambil saat tombol Pratinjau diklik.
- Penghitung kata/karakter editor dihitung dengan `useDeferredValue` sehingga tidak memperlambat pengetikan.
- Tanggal terbit (`{{tanggal_dokumen}}`, `{{tahun}}`) tetap tanggal generate, juga saat dokumen yang belum diedit disusun ulang mengikuti data terbaru.

##### Format Dokumen SPK (Surat Perintah Kerja)

SPK disusun sebagai perjanjian lengkap mengikuti format kontrak UP Kendari (±9–10 halaman A4 potret, font Arial):

- **Kepala**: logo PLN, judul SURAT PERINTAH KERJA, *Nomor : {{nomor_pengadaan}}*, "PT PLN NUSANTARA POWER / UP KENDARI / DAN / {{nama_mitra}} / Tentang / {{nama_pengadaan}}".
- **Para pihak**: (1) PT PLN Nusantara Power diwakili {{nama_manager}} selaku MANAGER PT PLN NP UP Kendari (nomor & tanggal SK Direksi diisi di editor), alamat Jl. Chairil Anwar No.2 Kendari — PIHAK KESATU; (2) {{nama_mitra}} berkantor di {{alamat_perusahaan}} diwakili {{nama_direktur}} selaku DIREKTUR — PIHAK KEDUA.
- **Berdasarkan** (tabel No | Uraian | Nomor Dokumen | Tanggal Dokumen): Permintaan Penawaran Harga, Surat Penawaran Harga ({{nomor_surat_penawaran}}, {{tanggal_surat_penawaran}}), Berita Acara Klarifikasi & Negosiasi.
- **Pasal 1–20**: Lingkup Pekerjaan (tabel No | Deskripsi | Volume | Satuan), Spesifikasi dan Mutu, Harga ({{nilai_setelah_nego}} + terbilang), Waktu dan Tempat Penyerahan ({{jangka_waktu_hari}} hari kalender), Cara Pembayaran (lampiran a–l + rekening {{nama_bank}}/{{nomor_rekening}}/{{nama_pemilik_rekening}}), Penyerahan Pekerjaan, Sanksi, Jaminan Produk, Garansi ({{masa_garansi_bulan}} bulan), Pembebasan Tuntutan, Pemenuhan Sistem Manajemen, Kepemilikan, Pemutusan Perjanjian, Force Majeure, Pajak dan Pungutan, Tuntutan Tambahan Biaya, Perselisihan Pendapat, Kepatuhan Hukum & Larangan KKN, Dokumen-Dokumen, Perubahan-Perubahan.
- **Penutup & tanda tangan**: dibuat di Kendari; PIHAK KEDUA ({{nama_mitra}}, DIREKTUR, {{nama_direktur}}) dan PIHAK KESATU (PT PLN NP UP KENDARI, MANAGER, {{nama_manager}}).
- **Footer setiap halaman (PDF)**: nomor SPK di kiri, paraf "PIHAK KESATU : ……" / "PIHAK KEDUA : ……" di kanan, nomor halaman di tengah.
- Data yang belum ada di sistem (nomor SK Direksi, nomor RFQ, nomor BA Klarifikasi, uraian lingkup) tampil sebagai titik-titik untuk dilengkapi di editor dokumen.

##### Format Dokumen Surat Perjanjian (PJ)

- **Pemakaian:** pada format kontrak **PJ**, langkah checklist **Kontrak** menghasilkan **Surat Perjanjian**, bukan SPK. Format SPK tetap menghasilkan Surat Perintah Kerja.
- **Template:** `pj.surat-perjanjian`, file `resources/document-templates/pj/surat-perjanjian.html`.
  - Melayani jenis dokumen `spk` yang dibatasi format PJ, sehingga pengadaan PJ otomatis memakainya.
  - Nama dokumen dan judulnya tampil sebagai **"Surat Perjanjian (PJ)"** (lihat `DocumentType::nameFor()`).
- **Kepala:** logo PLN, lalu "SURAT PERJANJIAN / tentang / {{nama_pengadaan}} / UNTUK / PT PLN NUSANTARA POWER / UNIT PEMBANGKITAN KENDARI / NOMOR : {{nomor_pengadaan}}".
- **Pembuka:** "Pada hari ini … tanggal {{tanggal_dokumen}} di Kendari".
- **Para pihak:**
  - **PIHAK KESATU:** PT PLN Nusantara Power (data akta), diwakili {{nama_manager}} selaku MANAGER.
  - **PIHAK KEDUA:** {{nama_mitra}} berkantor di {{alamat_perusahaan}}, diwakili {{nama_direktur}} selaku DIREKTUR.
- **Pertimbangan:** undangan, RKS {{nomor_rks}}, Surat Penawaran {{nomor_surat_penawaran}}/{{tanggal_surat_penawaran}}, BA Penjelasan, BA Negosiasi {{nomor_ba_nego}}, BA Hasil, dan Surat Penunjukan.
- **Pasal 1–22** mengikuti narasi standar:
  - Definisi, Lingkup, Spesifikasi & Mutu.
  - Harga: {{nilai_setelah_nego}} beserta terbilangnya.
  - Waktu & Tempat Penyerahan: {{jangka_waktu_hari}} hari kalender, paling lambat {{tanggal_selesai_pelaksanaan}}, dengan dokumen penyerahan a–g.
  - Jaminan Produk, Jaminan Pelaksanaan 5%.
  - Masa Garansi: {{masa_garansi_bulan}} bulan.
  - Pemenuhan Sistem Manajemen.
  - Cara Pembayaran digital, dengan rekening {{nama_bank}}/{{nomor_rekening}}/{{nama_pemilik_rekening}}.
  - Sanksi Keterlambatan, Pembebasan Tuntutan, Pemutusan, Force Majeure, Penyelesaian Perselisihan (BANI), Pengalihan, Pajak, Tuntutan Biaya, Penggantian Barang, Anti Penyuapan, Perubahan, Administrasi & Surat Menyurat.
- **Penutup:** ditandatangani di Kendari oleh PIHAK KEDUA (DIREKTUR) dan PIHAK KESATU (MANAGER). Footer PDF sama dengan SPK.
- **Data yang belum ada di sistem** tampil sebagai titik-titik untuk dilengkapi di editor: nomor SK Direksi, nomor undangan/BA, nilai dan nomor bank garansi, telepon/faks.
- **Migration `2026_10_15_080010_add_surat_perjanjian_template_for_pj`:**
  - Memasang template ini di database yang sudah berjalan.
  - Mengganti judul dokumen SPK pengadaan PJ yang belum ditandatangani menjadi "Surat Perjanjian (PJ) - …".
  - Dokumen yang belum diedit otomatis mengikuti template baru.

##### Checklist Pelaksanaan — format SPPL

| Tahapan | Cara penyelesaian |
|---------|-------------------|
| BA Negosiasi | **Generate** Berita Acara Negosiasi (format SPPL, Landscape) lalu unggah hasil TTD |
| Surat Pesanan | **Isian**: nomor kontrak (di Identitas Pengadaan); **Generate** Surat Pesanan lalu unggah hasil TTD |
| Pelaksana | **Isian**: mitra tunjuk langsung (satu-satunya calon mitra, otomatis terpilih), lalu nomor rekening, bank, dan pemilik rekening |
| Lampiran Surat Pesanan | Generate **Lampiran SP Barang dan Jasa** (satu dokumen untuk barang maupun jasa); unggah hasil TTD (nomor kontrak tidak lagi ditagih di sini) |
| Rentang Waktu Pelaksanaan | **Isian**: tanggal mulai + jumlah hari; **tanggal akhir dihitung otomatis** (tanggal mulai dihitung hari ke-1, mis. 1 Okt + 30 hari = 30 Okt) |
| Masa Garansi | **Isian**: jumlah bulan (mis. 2 atau 3 bulan) — menggantikan Masa Pemeliharaan |

- Tidak ada pada SPPL: Penyusunan HPS, Proses SMART SCM, Berita Acara (6 dokumen), Kontrak (SPK), Jaminan Bank, Rentang Waktu (centang biasa), Amandemen, Masa Pemeliharaan, Penyusunan Kontrak.
- **Surat Pesanan mengikuti BA Negosiasi**: template Surat Pesanan dan lampirannya otomatis memuat nilai hasil negosiasi (Nilai Setelah Nego) beserta terbilangnya, rekening pelaksana, jangka waktu dan tanggal mulai–akhir pelaksanaan, serta masa garansi.
- **Kop BA Negosiasi SPPL dan Surat Pesanan** (bukan lampiran): logo di kiri, dan di kanan header tercantum **PT. PLN Nusantara Power UP Kendari** beserta alamat *Jl. Chairil Anwar No.2, Mataiwoi, Kec. Wua-Wua, Kota Kendari, Sulawesi Tenggara 93117*. Lampiran SP Barang dan Jasa tetap memakai logo di tengah tanpa alamat.
- **Format BA Negosiasi SPPL (Harga Pembayaran Langsung)**: kop logo PLN Nusantara Power + UP KENDARI, di kanan nama & alamat perusahaan lalu Tanggal & Perusahaan; tabel NO | NAMA BARANG/JASA | VOLUME | SATUAN | HARGA SEBELUM NEGO (Harga Satuan, Jumlah Harga) | HARGA SETELAH NEGO (Harga Satuan, Jumlah Harga); baris **TOTAL HARGA**; **tanpa baris DPP 11/12, PPN 12%, dan Jumlah Total** — diganti keterangan *"\*Harga belum termasuk PPN"* di bawah tabel; tanda tangan {{nama_mitra}} / DIREKTUR dan PLN NP UP KENDARI / TL PELAKSANA PENGADAAN. Baris kelompok (mis. "A  Fabrikasi Material") dan baris kosong boleh ditambahkan; baris tanpa volume dan harga tidak dihitung sebagai item saat sinkron ke Surat Pesanan.
- **Lampiran SP Barang dan Jasa (Syarat Umum, 2 halaman)** — satu jenis dokumen saja (kode `lampiran-sp`), tidak lagi dipisah Barang dan Jasa; memakai narasi formulir UP Kendari: A. Umum, B. Penerimaan Barang / Pekerjaan, C. Pemeriksaan Barang / Pekerjaan, D. Pembayaran (daftar lampiran tagihan a–o dan rekening Bank/Nomor Rekening/Atas Nama dari isian Rekening Pelaksana), E. Sanksi Keterlambatan, F. Kepatuhan terhadap Peraturan dan Kebijakan Anti Penyuapan, G. Lain-lain. Narasinya berlaku untuk barang maupun jasa ("barang / pekerjaan"). Dokumen yang sebelumnya dibuat sebagai Lampiran SP Barang/Jasa otomatis dipindah ke jenis gabungan ini. Isinya mengalir tanpa paksaan pindah halaman, sehingga halaman 1 terisi penuh (A–D) dan sisanya (E–G) di halaman 2.
- Tahapan berisian tidak dapat dicentang sebelum isiannya lengkap; tahapan berdokumen tidak dapat dicentang sebelum dokumennya diunggah.

##### Menyusun tahapan secara modular (Data Master → Item Checklist)

Seluruh susunan di atas adalah data, bukan kode, dan dapat diubah kapan saja:

| Pengaturan per tahapan | Fungsi |
|------------------------|--------|
| Dilewati oleh Format Kontrak | Tahapan tidak dipakai oleh format tertentu (SPK, PJ, SPPL, atau format baru). |
| Dilewati oleh Format Kontrak | Tahapan tidak dipakai oleh format kontrak tertentu (metode mengikuti format). |
| Dokumen yang Dihasilkan | Dokumen wajib — semuanya harus diunggah. |
| Dokumen Pilihan (cukup salah satu) | Dokumen alternatif — cukup satu yang diunggah (mis. Jaminan Bank atau Surat Garansi). |
| Isian Tahapan | Data wajib sebelum dicentang: Rentang waktu, Masa garansi, atau Rekening pelaksana. |

- Sifat **generate** atau **unggah saja** diatur per jenis dokumen di **Data Master → Jenis Dokumen**.
- Isi template (termasuk BA Negosiasi SPPL, Surat Pesanan, Lampiran SP Barang dan Jasa) diubah di **Data Master → Template Dokumen**.
- Placeholder baru untuk template: `{{nilai_setelah_nego_terbilang}}`, `{{tanggal_mulai_pelaksanaan}}`, `{{jangka_waktu_hari}}`, `{{tanggal_selesai_pelaksanaan}}`, `{{masa_garansi_bulan}}`, `{{nomor_rekening}}`, `{{nama_bank}}`, `{{nama_pemilik_rekening}}`.

##### Output

- Kontrak / Surat Pesanan selesai.
- Masa pemeliharaan / masa garansi selesai.
- Arsip dokumen lengkap.
- Setelah seluruh tahapan **wajib** pelaksanaan selesai, PIC Pelaksana (atau TL) menekan **Serahkan ke Keuangan**. Sejak itu checklist pelaksanaan terkunci.

#### 3. Tahap Keuangan

> **Revisi terbaru (27 Okt 2026):** Penyerahan dikerjakan PIC Pelaksana dan disetujui TL Pengadaan. Pembayaran diajukan staf Keuangan, lalu disetujui TL Keuangan dan Asman Business Support; persetujuan Asman mencatat lunas dan menutup pengadaan. Tombol "Pembayaran Lunas & Tutup Pengadaan" di bawah sudah diganti. Rincian lengkap ada di bagian *Alur Penyerahan & Pembayaran dengan Persetujuan*.

> **Revisi (Penyerahan & Pembayaran = unggah dokumen):**
> - Setiap item checklist Penyerahan dan Pembayaran kini **wajib unggah berkas** (PDF/JPG/PNG, bisa beberapa sekaligus), bukan sekadar centang.
> - Item baru bisa dicentang setelah ada berkas.
> - Menghapus semua berkas otomatis membatalkan centangnya.
> - Item yang terlanjur dicentang tanpa berkas tetap dihitung belum selesai, sehingga pembayaran belum bisa diselesaikan.
> - **Tampilan seragam dengan tab Perencanaan/Pelaksanaan:** berkas Penyerahan/Pembayaran (`ChecklistFileList`) kini tampil seperti dokumen di checklist perencanaan.
>   - Kotak berlabel "Dokumen {nama item}" dengan status **Terunggah · n berkas** / **Wajib diunggah**.
>   - Klik nama berkas membuka **pratinjau dalam jendela** (Tab Baru / Unduh / Tutup), sama dengan berkas TTD.
>   - Tombol **Unggah Dokumen / Tambah Berkas** dan **Hapus** berada dalam satu grup. Untuk beberapa berkas, Hapus membuka menu pilihan berkas.
>   - Daftar berkas dan jendela pratinjau memakai komponen bersama `UploadedFileRows` dan `UploadPreviewDialog` (di `signed-upload-list.tsx`).
>   - Tab user (dokumen usulan) dan dokumen generate di Penyerahan/Pembayaran sudah memakai `ChecklistDocumentActions` yang sama dengan perencanaan (Generate, Preview PDF, Unduh PDF, Edit, Hapus).
> - Item opsional ("apabila ada") tetap opsional.
> - Berkas disimpan per item (tabel `procurement_checklist_files`, migrasi `create_procurement_checklist_files_table`) dan ikut di ZIP "Unduh Semua Dokumen" pada folder `4. Keuangan/<nama item>`.
> - **Test:** `FinanceUploadTest`.

- Pengadaan yang diserahkan muncul di menu **Keuangan** (antrean *Menunggu Pembayaran*, total nilai tagihan, dan riwayat *Sudah Dibayar*) serta kartu dashboard **Tagihan Menunggu Pembayaran**, dan seluruh akun Keuangan mendapat notifikasi.
- Peran **Keuangan** (`keuangan`) mengerjakan dua tab di detail pengadaan, yaitu **Penyerahan** dan **Pembayaran** (dulu satu tab *Keuangan*). Tautan lama `?tab=keuangan` membuka tab Penyerahan.
- **Isi checklist** diambil dari pasal syarat penyerahan dan syarat pembayaran pada template kontrak masing-masing format:

| Kontrak (format / kategori) | Tab Penyerahan | Tab Pembayaran |
|---|---|---|
| SPK Barang (SPK / barang) | Pasal 6 ayat (7) huruf a–f | Pasal 5 ayat (1) huruf a–m |
| SPK Jasa (SPK / jasa) | Pasal 6 ayat (8) huruf a–g | Pasal 5 ayat (1) huruf a–l |
| Surat Perjanjian (PJ) | Pasal 5 ayat (5) huruf a–g | Pasal 10 ayat (1) huruf a–h |
| Lampiran Surat Pesanan (SPPL) | Bagian B (Penerimaan) butir 3–4 | Bagian D (Pembayaran) butir 1 huruf a–o |

- **Sifat item:**
  - Item bertanda "(apabila ada)" atau "(jika ada)" bersifat **opsional**.
  - Untuk SPPL, item yang khusus barang atau jasa juga opsional.
  - Keterangan setiap item menyebut sumbernya, misalnya "SPK Jasa Pasal 6 ayat (8) huruf f".
- **Penyaringan per pengadaan:**
  - Syarat hanya muncul setelah **format kontrak** diisi. Untuk format yang memakai kategori (SPK), kategori **barang/jasa** juga harus diisi.
  - Selama belum diisi, kedua tab menampilkan pemberitahuan agar data itu dilengkapi lewat Ubah Data.
  - Pengadaan tanpa format tidak lagi menampilkan syarat semua format sekaligus.
  - Format kontrak memakai pengecualian format yang sudah ada.
  - Kategori barang/jasa memakai kolom baru `checklist_items.work_category` (kosong berarti berlaku untuk keduanya).
  - Tab ditentukan kolom `checklist_items.section` (`penyerahan` / `pembayaran`, enum `FinanceSection`). Item Keuangan tanpa tab tampil di Pembayaran.
- **Dibaca dari kontrak pengadaan itu sendiri (opsi B):** `ContractRequirementReader` membaca dokumen kontrak milik pengadaan.
  - **Dokumen yang dibaca:** SPK atau Surat Perjanjian (jenis dokumen `spk`) untuk format SPK/PJ, dan Lampiran SP (`lampiran-sp`) untuk SPPL.
  - **Daftar yang diambil:** daftar berhuruf yang langsung mengikuti frasa penyerahan ("dilengkapi dokumen sebagai berikut" / "harus dilengkapi dengan") dan frasa pembayaran ("melampirkan" / "dilampiri"). Daftar harus berada di paragraf atau sel yang sama dengan frasanya.
  - **Hasil:** setiap butir menjadi item checklist milik pengadaan itu (kolom `checklist_items.procurement_id`), dengan keterangan pasal, misalnya "SPK (Surat Perintah Kerja) Pasal 6 ayat (8) huruf f". Penomoran diambil dari judul pasal dan kolom nomor ayat, bukan dari teks.
  - **Sifat opsional:** item opsional bila diakhiri "(apabila ada)", "(jika ada)", atau "(untuk …)".
  - **Panjang nama:** kolom nama diperlebar menjadi 500 karakter agar teks kontrak tersimpan utuh.
  - **Pembaruan:** daftar diperbarui setiap kali detail pengadaan dibuka, mengikuti isi kontrak terbaru termasuk hasil editan.
    - Butir dengan teks yang sama tetap item yang sama, jadi centangnya bertahan.
    - Butir yang dihapus dari kontrak dinonaktifkan. Centangnya tetap tersimpan sebagai riwayat.
    - Setelah pembayaran dicatat, daftar dibekukan.
  - **Fallback ke template:** bila dokumen kontrak belum dibuat atau daftarnya tidak terbaca, tab itu memakai syarat template dari Data Master. Contohnya syarat penyerahan SPPL, yang ditulis dalam kalimat.
  - **Penanda sumber:** tiap tab menampilkan sumbernya, yaitu judul dokumen kontrak atau "template standar".
  - **Pengaman:**
    - Kontrak yang gagal dibaca dicatat di log dan tidak membuat halaman error.
    - Penulisan dikunci per pengadaan, sehingga dua pengguna yang membuka bersamaan tidak membuat item ganda.
    - Item milik pengadaan tidak tampil di Data Master, papan monitoring, atau pengadaan lain, dan tidak bisa diubah atau dihapus lewat Data Master.
    - Item itu ikut terhapus bila pengadaannya dihapus.
  - Migration: `2026_10_15_150516_add_procurement_id_to_checklist_items`. Test: `ContractRequirementTest`.
- **Penjaga kecocokan:** `FinanceRequirementSourceTest` membaca file template dan memastikan daftar syarat sama kata per kata dengan pasalnya.
  - Pengecualian yang disengaja ada dua: "selama masa garansi" menggantikan placeholder bulan, dan "TTE" menggantikan "tanda tangan elektronik" agar muat 255 karakter.
  - Bila pasal penyerahan atau pembayaran di template diubah, test ini gagal sampai syaratnya disesuaikan.
- **Data Master → Item Checklist** sekarang punya isian **Tab Keuangan** dan **Kategori Pekerjaan**, sehingga semua item tetap bisa diubah atau ditambah.
- **Filter data Item Checklist** untuk melihat susunan proses:
  - **Jenis filter:** Cari (nama, keterangan, dokumen), Tahap (termasuk Keuangan — Penyerahan / Pembayaran), Berlaku untuk Format Kontrak, Kategori Pekerjaan, Sifat, Isian Tahapan, dan Status. Ada juga tombol Reset dan jumlah "Menampilkan X dari Y".
  - **Cara kerja filter Format dan Kategori:** menampilkan item yang dilalui pengadaan dengan kriteria itu. Item yang dilewati (dikecualikan) disembunyikan, sedangkan item yang berlaku untuk semua tetap ditampilkan.
  - **Penyimpanan filter:** tersimpan di alamat halaman (query string), jadi tetap terpasang setelah item disimpan atau halaman dimuat ulang, dan bisa dibagikan lewat tautan.
  - **Teknis:** penyaringan dilakukan di sisi tampilan, tanpa perubahan backend. `MasterDataPage` mendapat prop opsional `toolbar` dan `filtered`; halaman data master lain tidak berubah.
- **Seeder dan migration:**
  - Seeder: `FinanceRequirementSeeder`, ikut `DatabaseSeeder`.
  - Migration `2026_10_15_141204_split_keuangan_into_penyerahan_and_pembayaran`: menambah kedua kolom, memasang syarat, dan menonaktifkan 6 tahapan Keuangan generik lama (Penerimaan Tagihan, BAST, Faktur Pajak, Verifikasi, Pengajuan Pembayaran, Pembayaran ke Mitra).
  - Centang lama yang sudah selesai tetap tersimpan sebagai riwayat.
- **Kartu pembayaran:** status dan tombol **Pembayaran Lunas & Tutup Pengadaan** ada di tab Pembayaran.

- Setelah semua tahapan wajib selesai, Keuangan menekan **Pembayaran Lunas & Tutup Pengadaan**: pengadaan ditutup (`completed_at`), status progres otomatis menjadi **Selesai**, dan pengusul, TL, Asman, PIC Pelaksana, serta TL Pengadaan/ICC mendapat notifikasi.
- Pengadaan tidak lagi bisa ditutup manual sebelum dibayar (hak `procurement.complete` hanya berlaku untuk pengadaan yang sudah lunas).
- Hak akses: `procurement.process-payment` (Proses pembayaran, bawaan: Keuangan) dan `menu.finance` (Menu Keuangan, bawaan: Keuangan, TL Pengadaan, TL ICC). Keuangan juga dapat mengusulkan pekerjaan.

#### Penyempurnaan Alur

- **Layout detail pengadaan:** kartu Identitas Pengadaan, Calon Mitra, dan Usulan Pekerjaan digabung menjadi satu panel ringkas (`components/procurement/identity-panel.tsx`), sehingga tab (Perencanaan, Pelaksanaan, dst.) menjadi bagian yang dominan.
  - Panel menampilkan 8 data utama dalam grid rapat (label di atas nilai): Direksi Pekerjaan, Unit Tujuan, Sumber Anggaran, Jenis Kontrak, Target Selesai, Calon Mitra, Nilai Sebelum Nego, dan Nilai Setelah Nego.
  - Rincian lainnya ada di tombol **Lihat detail lengkap**: data mitra, nomor PRK/COA/PR/SR/WO, nota dinas, dan catatan. Pilihan buka/tutup diingat per pengguna di browser.
- **Target Selesai** dipakai kolom target, kurva-S, dan penanda terlambat. Pengisinya:
  - Pemegang tombol **Edit Identitas Pengadaan** (TL Pengadaan, admin) mengisinya di form Edit, bagian Informasi Tambahan. Untuk mereka, panel identitas di halaman detail hanya-baca (Jenis Kontrak dan Target Selesai tidak bisa diubah di sana).
  - PIC Perencana, yang tidak punya form Edit, tetap mengisi Jenis Kontrak dan Target Selesai langsung di panel identitas detail sampai perencanaan disetujui.
  - Usulan dari bidang tidak pernah membawa Target Selesai.
- **Notifikasi tiap tahap** ke pengusul, TL atasan, dan Asman bidang: usulan disetujui TL/Asman, perencanaan disetujui, diserahkan ke Keuangan, dan pengadaan selesai.
- **PIC Pelaksana** yang ditunjuk sebelum perencanaan disetujui baru mendapat notifikasi saat perencanaan disetujui.
- Detail pengadaan otomatis terbuka di tab tahap yang sedang berjalan (Perencanaan / Pelaksanaan / Keuangan).

### Alur Penyerahan & Pembayaran dengan Persetujuan

> Menggantikan tombol lama "Pembayaran Lunas & Tutup Pengadaan" oleh Keuangan.

**Alur**

| Tahap | Dikerjakan | Persetujuan | Bila dikembalikan |
|---|---|---|---|
| Penyerahan | PIC Pelaksana (atau TL Pengadaan) mengunggah berkas tab Penyerahan, lalu PIC Pelaksana **Ajukan ke TL Pengadaan** | TL Pengadaan (hak baru *Setujui / kembalikan penyerahan*, bawaan TL Pengadaan) | Catatan wajib, kembali ke PIC Pelaksana (revisi bertambah) |
| Pembayaran | Staf Keuangan mengunggah berkas tab Pembayaran, lalu **Ajukan Pembayaran** | TL atasan pengaju (TL Keuangan), lalu Asman bidang TL tersebut (Asman Business Support) | Catatan wajib, kembali ke staf Keuangan |

- Persetujuan pelaksanaan oleh TL Pengadaan kini membuka **Penyerahan**. Keuangan belum diberi tahu pada saat itu; notifikasi "Tagihan menunggu pembayaran" dikirim setelah Penyerahan disetujui.
- **Persetujuan Asman** = Pembayaran Lunas. Pengadaan otomatis ditutup (status Selesai), dan notifikasi dikirim ke pengusul, TL, Asman bidang, PIC Pelaksana, serta TL Pengadaan / ICC.
- **Penentuan penyetuju pembayaran:**
  - TL dan bidang Asman ditentukan saat pengajuan dan disimpan di `payment_team_leader_id` / `payment_work_director_id`.
  - Pengaju tanpa TL, atau dengan TL yang juga Asman bidang itu, langsung ke Asman.
  - Akun tanpa bidang tidak bisa mengajukan; muncul pesan agar menghubungi Administrator.
  - Tidak ada yang memutuskan pengajuannya sendiri. Administrator dapat mewakili.
- **Checklist terkunci** selama ditinjau dan setelah disetujui. Berkas Penyerahan hanya bisa diubah pihak pelaksanaan; berkas Pembayaran hanya oleh Keuangan.
- **Siapa yang bisa mengunggah:**
  - Penyerahan: PIC Pelaksana pengadaan itu atau TL Pengadaan, selama belum diajukan atau saat dikembalikan.
  - Pembayaran: akun yang memegang hak *Proses pembayaran* (Keuangan).
  - Akun lain (mis. TL Pengadaan di tab Pembayaran) hanya melihat dan mengunduh template. Panel langkah kini menampilkan kotak "Tidak dapat mengunggah di sini" beserta alasannya, sehingga tombol unggah yang tidak ada tidak membingungkan.
- **Kolom kanan Persetujuan** kini berisi 5 tahap: Perencanaan, Pelaksanaan, Penyerahan, Pembayaran (dengan Ajukan / Setujui / Kembalikan), lalu Riwayat Approval. Riwayat mencatat Penyerahan / Pembayaran Diajukan, Disetujui, dan Dikembalikan.
- **Menu:**
  - **Penyerahan** (`/penyerahan`, hak *Menu Penyerahan*, bawaan TL Pengadaan, TL ICC, PIC Pelaksana).
  - **Pembayaran** (`/pembayaran`, dulu menu Keuangan; tautan `/keuangan` dialihkan).
  - Keduanya memakai papan yang sama (`components/finance-board.tsx`): 4 angka ringkas; tab *Perlu Diproses* / *Sudah Disetujui (Dibayar)*; daftar ringkas 15 per halaman dengan pencarian; status berwarna dan progres berkas per baris.
  - Baris memakai *container query*: di area sempit (tablet, sidebar disematkan) nama tampil penuh di baris pertama, di area lebar menjadi kolom tabel.
- **Menu Approval:** antrean baru **Penyerahan** (pemegang hak setujui penyerahan) dan **Pembayaran** (TL Keuangan / Asman yang terlibat, `App\Support\PaymentQueue`). Dashboard mendapat kartu "Penyerahan / Pembayaran Menunggu Persetujuan Anda".
- **Hak akses Keuangan:**
  - Tidak lagi *Usulkan pekerjaan* dan *Menu Usulan Pekerjaan*.
  - Mendapat *Lihat seluruh pengadaan* (baca saja; dashboard tetap dashboard Keuangan).
  - Semua tetap dapat diatur ulang di Hak Akses.
- **Penyerahan adalah tahap tersendiri**, bukan bagian Keuangan:
  - Terbuka saat status **Terkontrak** (pelaksanaan disetujui TL Pengadaan).
  - PIC Pelaksana mengunggah berkas, lalu mengajukan ke TL Pengadaan.
  - Persetujuan TL Pengadaan membuka tahap Pembayaran; sebelum itu Pembayaran **terkunci**.
  - Label tahap menjadi "Penyerahan" lalu "Pembayaran".
  - ZIP arsip memakai folder `4. Penyerahan/` dan `5. Pembayaran/`.
  - Papan Monitoring menganggap Penyerahan selesai hanya bila sudah disetujui TL Pengadaan.
- **Perbaikan data (migrasi `reopen_incomplete_handovers_of_running_jobs`):** pengadaan Terkontrak yang belum lunas, pembayarannya belum diajukan, dan berkas Penyerahan wajibnya belum lengkap dikembalikan ke Penyerahan *Belum Diajukan*. Yang berkasnya lengkap tetap disetujui. **Test:** `ReopenIncompleteHandoverTest`.
- **Data lama** (migrasi `add_handover_and_payment_approvals`):
  - Pengadaan yang sudah di Keuangan dianggap Penyerahan disetujui, sehingga staf tinggal mengajukan pembayaran.
  - Yang sudah lunas dianggap Pembayaran disetujui.
- **Test:**
  - `FinanceStageTest`: alur lengkap, pengembalian, penyetuju, langsung ke Asman, antrean Approval.
  - `FinanceUploadTest`: berkas Penyerahan milik pelaksana.
  - `EndToEndFlowTest`: usulan sampai lunas.
  - `ApprovalQueueTest`, `RoleDashboardTest`, `TeamLeaderApprovalTest`.

### Tahapan Penyerahan & Pembayaran: Diketik Manual, Kontrak dan Riwayat Hanya Rekomendasi

- **Tidak dibaca dari kontrak dan tidak diambil dari Data Master.**
  - `ProcurementService::syncChecklists` tidak lagi menambahkan tahapan Penyerahan maupun Pembayaran, baik dari dokumen kontrak maupun dari item Data Master bagian itu.
  - `readContractRequirements` dan `storeContractRequirements` dihapus.
  - Pengadaan baru mulai dengan tab Penyerahan dan Pembayaran yang kosong.
  - Perencanaan dan Pelaksanaan tidak berubah: tetap memakai Data Master.
- **Data lama aman.**
  - Tahapan Penyerahan/Pembayaran yang sudah ada di sebuah pengadaan tetap disimpan apa adanya, beserta centang, berkas, dan catatannya. Ini berlaku untuk tahapan hasil baca kontrak maupun dari Data Master sebelumnya.
  - Untuk pengadaan lama, keterangan di tab menyebut asal daftarnya (`requirements_source`).
  - `requirements_waiting_for` selalu kosong, karena tidak ada lagi yang menunggu format kontrak.
- **Tambah tahapan diketik manual** (`ProcurementStepService::TYPED_STAGES` = penyerahan dan pembayaran, `addTyped`).
  - Isian: Nama Tahapan (wajib), Keterangan, dan Opsional.
  - Tahapan dibuat sebagai milik pengadaan itu saja (`is_custom`), di urutan paling akhir.
  - Nama yang sama tidak boleh dimasukkan dua kali.
  - Tahapan ini bisa dihapus dan dipulihkan seperti tahapan lain.
- **Rekomendasi saat mengetik** (`ProcurementStepService::suggestions`, prop `stepSettings.suggestions`, `recommend()` di `step-manager.tsx`).
  1. Daftar dari dokumen kontrak pengadaan itu, ditandai "dari kontrak". Daftar ini hanya ditawarkan, tidak pernah ditambahkan otomatis. Kontrak yang tidak terbaca tidak merusak halaman.
  2. Nama tahapan bagian itu yang pernah dipakai di pengadaan lain, diurutkan dari yang paling sering, dengan jumlah pemakaiannya. Item Data Master yang belum pernah dipakai tidak ditawarkan.
  - Nama yang sudah ada di pengadaan ini tidak ditawarkan.
  - Saat mengetik, tampil nama yang kata-katanya cocok.
- **Pengajuan butuh minimal satu tahapan.**
  - `Procurement::hasFinanceChecklists` dipakai di `ProcurementPolicy::submitHandover` dan `submitPayment`.
  - Tab tanpa tahapan tidak bisa diajukan dan menampilkan catatan "Belum dapat diajukan: belum ada tahapan …" (`has_steps`, `NoStepsNote` di `finance-card.tsx`).
- **Seeder demo:** `DemoProcurementSeeder::typeFinanceSteps` mengetik tahapan Penyerahan/Pembayaran untuk data demo (nama dari template kontraknya).
- **Test:**
  - `ContractRequirementTest`: tidak ada tahapan dari kontrak maupun Data Master; kontrak yang diubah tidak berpengaruh; isi kontrak hanya rekomendasi; tahapan yang sudah ada tetap disimpan.
  - `FinanceRequirementTest`: tidak ada tahapan otomatis untuk semua format kontrak, dan tidak ada lagi yang menunggu format kontrak.
  - `FinanceStageTest::test_a_tab_without_any_step_cannot_be_submitted`.
  - `ProcurementStepTest`: tahapan yang diketik dan rekomendasinya.
  - `EndToEndFlowTest`: alur penuh sampai pembayaran dengan tahapan yang diketik. Isian Jaminan Bank ditambahkan ke data test karena langkah itu baru punya isian sejak commit `bd7e4c3`.
  - Helper test `TestCase::addHandoverAndPaymentSteps` dipakai test surat mitra, unggah berkas, dan alur keuangan untuk menyiapkan tahapan seperti yang diketik PIC.

### Tambah dan Hapus Tahapan per Pengadaan (Perencanaan, Pelaksanaan, Penyerahan, Pembayaran)

Tahapan pada tab **Perencanaan**, **Pelaksanaan**, dan **Penyerahan** dapat disesuaikan **untuk satu pengadaan saja**. Data Master (Item Checklist) dan pengadaan lain tidak berubah.

**Siapa dan kapan:**
- Hak baru **Atur tahapan pengadaan** (`procurement.manage-steps`). Bawaannya TL Pengadaan dan TL ICC, sementara Administrator selalu punya. Hak ini bisa diberikan ke peran lain di menu Hak Akses.
- Hanya selama tahap itu **belum diajukan** (terbuka lagi bila dikembalikan):
  - Perencanaan: Belum Diajukan / Ditolak.
  - Pelaksanaan: tidak sedang ditinjau dan belum diteruskan ke Penyerahan.
  - Penyerahan: Belum Diajukan / Dikembalikan dan belum lunas.
  - Pembayaran: selama pembayaran Belum Diajukan / Dikembalikan dan belum lunas.
- Tidak berlaku untuk pengadaan selesai atau batal.
- Saat tahap terkunci, pemegang hak melihat keterangan "Tahapan … hanya dapat ditambah atau dihapus selama tahap ini belum diajukan (atau saat dikembalikan)", supaya tidak terkesan fiturnya hilang.
- **Pembayaran** kini ikut diatur dengan cara yang sama: Tambah dari Data Master (syarat pembayaran kontrak lain), Hapus, dan Pulihkan.

**Tambah Tahapan** (tombol di atas tabel langkah) — **memilih dari Data Master**, bukan membuat tahapan baru:
- Daftar berisi tahapan **Item Checklist** di Data Master untuk tahap itu yang **belum ada** pada pengadaan ini, misalnya yang dilewati karena format kontrak, metode, atau kategori pekerjaannya. Untuk Penyerahan, daftarnya berisi syarat penyerahan kontrak lain.
- Setiap pilihan menampilkan keterangannya (sumber pasal/format), supaya nama yang sama dari kontrak berbeda bisa dibedakan.
- Tahapan masuk **sesuai urutan Data Master** dan berperilaku persis seperti di Data Master: dokumen, isian, wajib/opsional.
- Tahapan yang dihapus dari pengadaan dipulihkan lewat tombol **Tahapan dihapus**, bukan dari daftar ini.
- Tahapan baru tetap dibuat di Data Master → Item Checklist.
- Tahapan buatan sendiri dari versi sebelumnya (`is_custom`) tetap tampil berlabel **Tambahan** dan tetap bisa dihapus. Tahapan seperti itu tidak bisa dibuat lagi.
- Disimpan di tabel `procurement_step_additions` (migrasi `create_procurement_step_additions_table`). `syncChecklists` ikut menyertakan tahapan tambahan ini.
- Tahapan tambahan yang dihapus akan hilang dari pengadaan (catatan tambahannya dihapus). Bila sementara itu tahapan tersebut sudah menjadi bagian pengadaan karena formatnya berubah, tahapan itu dikecualikan dan bisa dipulihkan.

**Hapus Tahapan** (menu … pada baris):
- Dengan konfirmasi.
- **Ditolak** bila tahapan sudah ditandai selesai, berisi berkas unggahan, atau bercatatan, supaya tidak ada data yang hilang.
- Dokumen yang pernah dibuat tetap tersimpan.

**Pulihkan:**
- Tombol **Tahapan dihapus (n)** menampilkan tahapan yang dihapus beserta siapa dan kapan.
- **Pulihkan** mengembalikannya sebagai langkah yang belum dikerjakan.

**Teknis:**
- Migrasi `add_custom_steps_and_step_exclusions`:
  - Kolom `checklist_items.is_custom`.
  - Tabel `procurement_step_exclusions` (pengadaan, item, `removed_by`), dengan indeks unik bernama pendek `step_exclusions_unique` untuk MySQL.
  - Hak bawaan untuk TL Pengadaan dan TL ICC.
- Tahapan tambahan = item milik pengadaan dengan `is_custom = true`. Pembaca syarat kontrak (`storeContractRequirements`, `requirementsSource`) mengabaikannya, jadi tidak dinonaktifkan dan tidak menggantikan daftar template.
- `ProcurementService::syncChecklists` menambahkan item custom yang aktif dan membuang item yang dikecualikan. Baris yang sudah selesai tetap disimpan seperti aturan sebelumnya.
- Kode: `ProcurementStepService` (add/remove/restore/isOpen), `Procurements\StepController`, rute `procurements.steps.store/destroy/restore` (`/tahapan`), `ProcurementPolicy::manageSteps`, komponen `components/procurement/step-manager.tsx`.
- Setiap perubahan dicatat di riwayat aktivitas ("Tahapan … ditambahkan/dihapus/dipulihkan").
- **Test:** `ProcurementStepTest`.

### Tahapan Pelaksanaan Khusus SPK

#### Tahapan Pelaksanaan "Hasil Pembukaan Penawaran Harga" (khusus SPK)
- **Sebelumnya tidak ada tahapan ini**, jadi tahapan dan dokumen untuk metode atau format lain tidak tersentuh.
- **Tahapan baru** `MasterDataSeeder::PRICE_OPENING_STEP`:
  - posisinya tepat setelah Penyusunan HPS;
  - wajib;
  - PJ dan SPPL dikecualikan (`checklist_item_format_exclusions`).
- **Jenis dokumen baru** `hasil-pembukaan-penawaran-harga`, dengan template `standar/hasil-pembukaan-penawaran-harga.html` (lingkup format SPK). Template ini satu lembar A4 portrait sesuai formulir SMT-FM-DAN-01.02:
  - Hari/Tanggal;
  - Permintaan Penawaran `……….PP/612/UPKD/{tahun}`;
  - Judul Pengadaan;
  - tabel penyedia dengan total penawaran (termasuk PPN) dan keterangan LENGKAP, 15 baris;
  - catatan;
  - tanda tangan TL Pengadaan dan Officer Pengadaan.
- **Placeholder baru** `{{tabel_hasil_pembukaan_harga}}` (`TenderDocuments::priceOpening`).
- **Migrasi** `2026_11_17_065745_add_the_spk_price_opening_step` membuat jenis dokumen, tahapan, kaitan dokumen, pengecualian PJ/SPPL, urutan (tahapan sesudahnya digeser +1), dan memasang template.
  - Pengadaan yang Pelaksanaannya sudah diajukan, disetujui, diteruskan ke keuangan, atau selesai mendapat pengecualian untuk tahapan ini (`procurement_step_exclusions`), sehingga tidak terbuka kembali.
- **Test:** `SpkPriceOpeningTest`. Test yang disesuaikan karena SPK mendapat satu tahapan Pelaksanaan lagi: `SpplExecutionTest`, `ProcurementManagementTest`, `PublicMonitoringTest` (tampilan login kini 5 tahapan Pelaksanaan).

#### Tahapan Pelaksanaan "Pakta Integritas" (khusus SPK, hanya unggah)
- Tahapan `MasterDataSeeder::INTEGRITY_PACT_STEP`:
  - posisinya tepat setelah Hasil Pembukaan Penawaran Harga;
  - wajib;
  - PJ dan SPPL dikecualikan.
- Jenis dokumen `pakta-integritas` bersifat `upload_only`: tanpa template dan tanpa generate. Penyedia menandatangani, lalu PIC mengunggah scan-nya.
- Migrasi `2026_11_17_072803_add_the_spk_integrity_pact_step`:
  - menggeser urutan tahapan sesudahnya;
  - pengadaan yang Pelaksanaannya sudah diajukan, disetujui, atau selesai mendapat pengecualian sehingga tidak terbuka kembali.
- Test:
  - `SpkPriceOpeningTest`: Pakta Integritas dan migrasinya.
  - Hitungan tahapan SPK disesuaikan di `SpplExecutionTest`, `ProcurementManagementTest`, dan `PublicMonitoringTest` (login kini 6 tahapan Pelaksanaan).

#### Tahapan Pelaksanaan "IDD" (khusus SPK, opsional, hanya unggah)
- Tahapan `MasterDataSeeder::IDD_STEP` ("IDD"):
  - **opsional**, jadi tidak menahan pengajuan Pelaksanaan;
  - posisinya tepat setelah Pakta Integritas;
  - PJ dan SPPL dikecualikan.
- Jenis dokumen `idd` ("IDD (Integrity Due Diligence)") bersifat `upload_only`: tanpa template, hanya unggah.
- Migrasi `2026_11_18_015413_add_the_spk_idd_step` memakai pola yang sama dengan Pakta Integritas: menggeser urutan tahapan, dan pengadaan yang Pelaksanaannya sudah diajukan, disetujui, atau selesai tidak mendapatkannya.
- Test:
  - `SpkPriceOpeningTest`: IDD dan migrasinya.
  - Hitungan tahapan SPK disesuaikan di `SpplExecutionTest`, `ProcurementManagementTest`, `PublicMonitoringTest` (login kini 7 tahapan Pelaksanaan), dan `UploadOnlyStepTest`.

#### Nomor BA & Tanggal BA pada "Proses SMART SCM & Berita Acara" (per Dokumen)

- Tahapan pelaksanaan **Proses SMART SCM & Berita Acara** (format SPK & PJ) meminta isian **Nomor Surat / BA** dan **Tanggal BA** untuk **masing-masing dokumen** yang berlaku pada tahapan tersebut (mengikuti metode pengadaan pekerjaan), dengan jenis isian `berita_acara` (label "Nomor & tanggal BA").
- **Penyimpanan per dokumen (`procurement_berita_acaras`):**
  - Model `App\Models\ProcurementBeritaAcara` menyimpan `procurement_id`, `document_type_id`, `ba_number`, dan `ba_date` (unique per `(procurement_id, document_type_id)`), ditambah relasi `Procurement::beritaAcaras()` dan helper `beritaAcaraFor()`.
  - Kolom lama `procurements.smart_scm_ba_number` dan `smart_scm_ba_date` tetap dipertahankan sebagai cadangan/fallback (otomatis disinkronkan dari entri pertama yang terisi, dan dipakai jika suatu langkah tidak memiliki dokumen terhubung).
- **Validasi & pengisian bertahap:**
  - Setiap dokumen dapat diisi dan disimpan satu per satu (`PUT procurements/{procurement}/checklists/{checklist}/input` dengan payload `berita_acaras`). Dalam satu baris dokumen, nomor dan tanggal harus berpasangan (jika salah satu diisi, pasangannya wajib diisi; tanggal harus valid; `document_type_id` wajib termasuk dokumen langkah tersebut).
  - Tahapan baru dapat ditandai selesai setelah seluruh dokumen wajib pada langkah tersebut memiliki nomor & tanggal BA lengkap (selain berkas bertanda tangan); pesan penolakan: "Lengkapi isian nomor & tanggal BA (Proses SMART SCM & Berita Acara) sebelum menandai tahapan ini selesai."
- **Layout berdampingan & responsif:**
  - Input nomor & tanggal BA ditempatkan **langsung di sebelah kanan masing-masing kartu dokumen** (`ChecklistDocumentActions` + `DocumentBeritaAcaraForm` di `checklist-panel.tsx`), tanpa daftar `Isi data` ganda di atasnya.
  - Panel samping diperlebar (`sm:w-[92vw] sm:max-w-4xl`) khusus untuk langkah BA per dokumen, dan memakai *container query* (`@container`, `@xl`, `@[15rem]`) dengan 2 baris di kolom kanan (`Nomor Surat / BA` lebar penuh pada baris 1; `Tanggal BA` + tombol `Simpan` pada baris 2) agar teks nomor dan ikon kalender tidak terpotong di desktop, laptop kecil, tablet, maupun mobile.
- **Placeholder dokumen:** `{{nomor_ba_smart_scm}}` dan `{{tanggal_ba_smart_scm}}` (format "10 November 2026") pada `DocumentGenerator` otomatis membaca nomor dan tanggal BA milik dokumen yang sedang dirender/di-refresh terlebih dahulu, lalu fallback ke kolom pengadaan.
- **Migrasi:** `2026_11_18_020733_add_the_smart_scm_berita_acara_number_and_date` dan `2026_11_18_032544_create_procurement_berita_acaras_table`.
- **Test:** `SmartScmBeritaAcaraTest`, `ChecklistDocumentRequirementTest`, `EndToEndFlowTest`.

---

## 6. Data Master

### Master Data: Direksi Pekerjaan

Direksi Pekerjaan adalah pejabat yang dipilih sebagai penanggung jawab/pengarah pekerjaan saat sebuah pengadaan dibuat. Daftar ini digunakan sebagai pilihan dropdown pada form pembuatan pengadaan.

#### Daftar Direksi Pekerjaan

- Asman Pemeliharaan
- Asman Business Support
- Asman Operasi
- Team Leader K3
- Asman Engineering
- Team Leader Lingkungan

> Catatan: Data ini dikelola oleh Administrator pada menu Master Data, sehingga dapat ditambah/diubah tanpa mengubah kode aplikasi.

### Master Data: Unit Tujuan

Daftar unit yang dapat dipilih sebagai unit tujuan pengadaan:

- PLTU Moramo
- PLTD Wua Wua
- PLTD Poasia
- PLTD Poasia Containerized
- PLTD Kolaka
- PLTD Lanipa
- PLTD Ladumpi
- PLTM Sabilambo
- PLTM Mikuasi
- PLTD Bau Bau
- PLTD Pasar Wajo
- PLTD Winning
- PLTD Raha
- PLTD Wangi Wangi (Sistem Isolated Wangi Wangi)
- PLTD Ereke (Sistem Isolated Ereke)
- PLTD Langara (Sistem Isolated Langara)
- PLTM Rongi

### Master Data: Mitra

Menu **Data Master → Mitra** (`master-data.partners`, hak `manage-master-data`) berisi daftar mitra (penyedia barang/jasa).
- **Kolom:** nama, kode rekanan, nama direktur, alamat, urutan, aktif. Bisa ditambah, diubah, dan dinonaktifkan (soft delete).
- **Isi awal:** migrasi `create_partners_table` mengumpulkan semua mitra yang pernah diinput:
  - calon mitra di perencanaan;
  - mitra yang tercatat di pengadaan;
  - nama penyedia di Penilaian Penyedia.

  Nama yang sama (beda huruf besar/kecil atau spasi) digabung jadi satu mitra. Detailnya diambil dari isian terbaru, dan yang kosong dilengkapi dari isian lama.
- **Bertambah otomatis:** setiap calon mitra yang disimpan dan setiap penilaian penyedia yang dibuat atau diubah nama penyedianya mencatat mitranya (`Partner::remember`).
  - Nama baru langsung ditambahkan ke master.
  - Mitra yang sudah ada hanya dilengkapi detail yang masih kosong. Data yang sudah dikoreksi di master tidak ditimpa.
- **Saran saat mengetik:**
  - Lokasinya di kolom **Nama Calon Mitra** (Perencanaan → Penawaran) dan **Penyedia Barang/Jasa** (Buat Formulir Penilaian), memakai komponen `PartnerNameInput`.
  - Sejak huruf pertama diketik, muncul daftar mitra aktif yang cocok (maksimal 8). Nama yang diawali teks ketikan tampil lebih dulu.
  - Pilih dengan klik atau panah + Enter.
  - Di calon mitra, memilih saran langsung mengisi kode rekanan, nama direktur, dan alamat; semuanya tetap bisa diubah.
  - Mitra baru tetap bisa diketik penuh.
- **Endpoint saran:** `GET /mitra/saran?search=` (`partners.suggest`), wajib login, dibatasi 120 permintaan/menit.
- Daftar nama penyedia lama di form penilaian (cache `unique_vendor_names`) digantikan oleh master Mitra.
- **Test:** `PartnerTest`.

### Menu Data Master "Pejabat Unit & Direksi" (gabungan Manager Unit + Direksi Pekerjaan)
- Menggabungkan pengelolaan pejabat UP Kendari / Unit Layanan (`unit_managers`) dan **Direksi Pekerjaan** (`work_directors`) ke dalam satu menu bertab di `master-data/unit-managers.tsx` tanpa perubahan struktur database.
- Dilengkapi pencarian, filter jabatan/unit/status, dan paginasi klien agar daftar pejabat yang panjang mudah ditelusuri.

### Menu Data Master "Metode Pengadaan" (gabungan Metode Pengadaan + Metode Internal)
- Menggabungkan **Metode Pengadaan** (`selection_methods`) dan **Metode Internal / Template** (`procurement_methods`) dalam satu layar bertab di `master-data/selection-methods.tsx` tanpa perubahan struktur database.

### Menu Data Master "Dokumen & Template" (gabungan Jenis Dokumen + Template Dokumen)
- **Sidebar:** dua menu digabung menjadi satu, "Dokumen & Template" (`master-data.document-types.index`, halaman `master-data/documents.tsx`).
- **Layout bersih bertab:**
  - Kiri: daftar dokumen per tahap, dengan pencarian (dokumen, template, atau tahapan) dan filter tahap. Dokumen tanpa template diberi tanda merah.
  - Kanan: detail ringkas jenis dokumen (kode, cara dibuat, format kontrak, metode, status, jumlah dokumen dibuat), diikuti satu kartu kerja bertab (**Pratinjau PDF**, **Editor Visual**, **Template**, dan **Diminta pada Tahapan**) tanpa panel menumpuk di bawah pratinjau PDF dan tanpa paragraf panjang di bawah judul halaman.
  - Tombol yang tersedia: Ubah Jenis, Nonaktifkan, Tambah Template, Tampilkan, Editor Lengkap, Arsipkan.
- **Pratinjau langsung di kanan:** begitu sebuah dokumen diklik, panel kerja di kanan memuat template aktifnya (prop on-demand `workbench` via `?template=`, `DocumentTemplateController::workbench`):
  - **Pratinjau PDF** (tab awal): PDF asli dengan contoh data.
  - **Editor Visual**: `TemplateEditor`, dengan tombol "Simpan Template".
  - **Template** & **Diminta pada Tahapan**: tab tersendiri di bilah yang sama agar area PDF tetap lapang.
  - Bila sebuah dokumen punya lebih dari satu template, tombol "Tampilkan" mengganti template yang dipratinjau.
  - Dokumen "hanya diunggah" tidak memiliki pratinjau.
- **Endpoint baru** `POST master-data/document-templates/pratinjau-pdf` (`DocumentTemplateController::pdfPreview`, throttle 30/menit) merender PDF dengan mesin yang sama tanpa menyimpan apa pun. `fillSampleValues()` mengisi contoh data di frontend.
- **Dialog Pratinjau** di editor template kini punya tab Pratinjau PDF dan Tampilan Cepat (HTML).
- **Halaman lama tetap berfungsi:** daftar template lama (`document-templates.index`) dan editor tetap ada. Tombol kembali di editor menuju Dokumen & Template, dengan dokumen yang sama terpilih (`?jenis=`).
- **Test:** `DocumentsAndTemplatesPageTest`.

### Satu jenis dokumen = satu template
- **Sebelumnya** RKS (4 template), SPK (2), dan SPK Pasal (2) punya lebih dari satu template per jenis. Sekarang tiap template menjadi **jenis dokumen sendiri (varian)**:
  - `rks` (umum), `rks-spk` (Metode SPK), `rks-tender` (Metode Tender), `rks-pj-jasa` (PJ + Jasa);
  - `spk` (format SPK), `spk-pj` (Surat Perjanjian PJ);
  - `spk-pasal` (Jasa), `spk-pasal-barang` (Barang).

  Konfigurasinya ada di `App\Support\DocumentTypeVariants::FAMILIES`.
- **Kolom baru `document_types`:**
  - `family`: kode keluarga; untuk semua jenis lain sama dengan `code`;
  - `procurement_method_id`;
  - `work_category`.

  `DocumentType::appliesTo` kini juga memeriksa metode dan kategori.
- **Pemilihan varian** (`DocumentTypeVariants::bestOf`, dipakai `ChecklistItem::documentTypesFor`) mengikuti urutan prioritas yang sama dengan pemilihan template sebelumnya: format, lalu kategori, lalu metode. Setiap tahapan hanya meminta satu varian per keluarga.
- **Kompatibel ke belakang:**
  - Logika yang membaca kode dokumen kini memakai kode keluarga (`familyCode()`): ItemTableRenderer, footer PDF SPK, amandemen (`CONTRACT_DOCUMENTS`), pembaca kontrak, tanggal RKS, status otomatis, dan item layout di editor.
  - `DocumentGenerator::generate` otomatis memakai varian yang cocok, walaupun dipanggil dengan jenis `rks` atau `spk`.
  - Judul dokumen dan nama berkas tetap seperti dulu, misalnya "RKS (Rencana Kerja dan Syarat) - …", "Surat Perjanjian (PJ) - …", dan `…-rks.html`.
  - `Procurement::documentOfFamily()` mengambil dokumen terbaru sebuah keluarga.
- **Migrasi** `2026_11_17_073717_split_document_types_into_one_template_each`:
  - menambah kolom, mengisi `family`, lalu menjalankan `DocumentTypeVariants::split()`;
  - `split()` membuat varian, menyalin kaitan tahapan dan metode pemilihan, memindah tiap template ke varian yang sesuai lingkupnya, dan memindah setiap dokumen yang sudah dibuat ke varian yang diminta pengadaannya;
  - aman dijalankan ulang;
  - `MasterDataSeeder` juga memanggil `split()` untuk database baru;
  - manifest template diarahkan ke kode varian.
- **Diverifikasi di database lokal:** semua dokumen per varian sama dengan pemakaian template sebelumnya (29, 8, 9, 16, 11, 7, 10). Pemeriksaan 159 tahapan dan pengadaan menemukan 0 masalah: tidak ada dua varian per tahapan, template yang terpilih identik dengan sebelumnya, dan dokumen lama berada di varian yang diminta.
- **Ke depan:**
  - `DocumentTemplateController::ensureScopeIsFree` menolak template kedua pada jenis yang sudah punya template.
  - Halaman template baru hanya menawarkan jenis yang belum punya template.
  - Tombol "Tambah Template" di Dokumen & Template hanya muncul untuk jenis tanpa template.
  - Detail jenis menampilkan "Khusus untuk" (metode dan kategori).
- **Catatan teknis:**
  - `DocumentType` mengisi `family` saat dibuat hanya bila kolomnya sudah ada, karena migrasi lama juga membuat jenis dokumen. Migrasi pemecahan mereset cek itu (`forgetSchema`).
  - Jenis yang dibuat tanpa event model (seeder `WithoutModelEvents`) diisi `family`-nya oleh `split()`.
  - Pencarian per keluarga memakai scope `DocumentType::inFamily()`, yang juga mencocokkan `family` kosong lewat kode.
- **Cadangan seperti dulu:** dalam satu keluarga, varian yang punya template aktif diutamakan (`bestOf`). Bila template khusus metode tidak ada, RKS umum yang dipakai, persis seperti urutan cadangan template sebelumnya.
- **Dokumen belum diedit** yang dibangun ulang (`refreshDocument`/`rebuild`) ikut pindah ke varian yang paling cocok bersama template-nya (`storeRebuilt` memindah `document_type_id`). Contohnya RKS lama yang otomatis memakai RKS PJ Jasa begitu template itu terpasang.
- **Test lama yang menguji "beberapa template per jenis" disesuaikan ke aturan baru dengan skenario setara:**
  - `MethodSpecificTemplateTest`: template kedua ditolak; RKS SPK/Tender lewat varian.
  - `RksPjJasaTest`: PJ Jasa mengalahkan metode lewat varian.
  - `WorkCategoryTest`: Pasal per kategori pada format SPK.
  - `ChecklistDocumentRequirementTest`: tahapan Kontrak menautkan semua varian; template dicek dalam lingkup jenisnya.
  - `EndToEndFlowTest`: dokumen yang diminta tahapan untuk pengadaan itu (`documentTypesFor`).
  - `DemoProcurementSeederTest`: kontrak dicek lewat kode keluarga.
- **Test:** `OneTemplatePerDocumentTypeTest`, mencakup satu template per varian, varian yang diminta per format/kategori/metode, generate lewat kode keluarga, penolakan template kedua, dan pemecahan database lama tanpa kehilangan dokumen.

### Menu Data Master "Aspek & Lembar Penilai" (gabungan Aspek Penilaian + Lembar Penilai)
- **Hanya menyatukan tampilan.** Tidak ada fungsi baru: simpan, ubah, dan nonaktifkan aspek maupun lembar tetap memakai endpoint lama (`assessment-aspects.*`, `assessment-forms.*`) dengan isian dan validasi yang sama.
- **Satu layar** `master-data/assessments.tsx`, dirender oleh `AssessmentFormController` dengan prop tambahan `aspects` (`AssessmentAspectController::aspectRecords()`).
  - Alamat lama `master-data/assessment-aspects` (GET) menampilkan layar yang sama.
  - Route `Route::redirect` sengaja tidak dipakai, karena menangkap semua metode termasuk POST simpan aspek.
- **Layout:**
  - Kiri: daftar lembar penilai dan "Semua Aspek" (dengan total bobot aktif).
  - Kanan: detail lembar (kode, kedudukan, pilihan nama beserta tanggal sembunyi, status), lalu aspek yang dinilai lembar itu lengkap dengan bobot, kalimat pembuka, dan indikator a/b/c.
  - Tiap aspek bisa langsung diubah atau dinonaktifkan di tempat. Dialog memberi tahu bila aspek dipakai di lebih dari satu lembar.
- `FieldControl` dan `RowDates` di `master-data-page.tsx` kini di-export (perilakunya tidak berubah) untuk dipakai dialog layar gabungan.
- Halaman lama `assessment-aspects.tsx` dan `assessment-forms.tsx` dihapus; sidebar menjadi satu menu.
- Test: `AssessmentMasterDataTest`, termasuk layar gabungan dan aspek yang disimpan dari layar gabungan kembali ke layar itu.

### Master Data: Segmen COA

Seluruh kode dan pilihan penyusun nomor COA (Chart of Accounts) disimpan secara modular pada tabel `coa_segment_options` (model `CoaSegmentOption`, controller `MasterData\CoaSegmentOptionController`, menu **Data Master → Segmen COA**, rute `master-data.coa-segments.*`). Administrator dapat menambah, mengubah, mengaktifkan/menonaktifkan, maupun menonaktifkan (soft delete) opsi pada setiap segmen tanpa mengubah kode program:

| Segmen | Nama Segmen | Contoh Kode & Keterangan Bawaan |
|---|---|---|
| `segment_1` | Segment 1 · Struktur Bisnis | `A` (UPDK KENDARI), `B` (ENABLER (SUPPORTING)), `C` (JASA O & M), `D` (ANAK PERUSAHAAN) |
| `segment_2` | Segment 2 · District | `KD` (UPDK KENDARI — otomatis terisi pada form Request COA) |
| `segment_3` | Segment 3 · Fungsi | `12` (PLTU BATUBARA), `13` (PLTU GAS), `14` (PLTU MINYAK), `15` (PLTG GAS), `16` (PLTG MINYAK), `18` (PLTD), `19` (PLTMG), `21` (PLTMH), `31` (TATA USAHA/ADMINISTRASI), `36` (GUDANG DAN PERSEDIAAN BAHAN), `37` (BENGKEL), `38` (LABORATORIUM), `39` (WISMA DAN RUMAH DINAS), `40` (SISTIM TELEKOMUNIKASI), `41` (RUPA-RUPA JASA UMUM), `42` (PENDIDIKAN DAN LATIHAN), `43` (TEKNOLOGI INFORMASI) |
| `segment_4` | Segment 4 · Lokasi | `101` (MANAGER UPDK) s.d. `379` (LAMBUYA), termasuk `276` (UPDK KENDARI), `277` (BAUBAU), `279` (POASIA), `282` (NII TANASA PJBS), `372` (MIKUASI), `375` (SABILAMBO), `377` (WINNING), `378` (PASARWAJO) |
| `segment_5` | Segment 5 · Unit | `000` (UNIT COMMON), `001`–`024` (UNIT 1–24), serta bidang/fungsi (`314` RENDAL OPR & PEMELIHARAAN, `306` RENDAL JASA OM, `309` ENERGI PRIMER, `326` LOGISTIK, `301` PENGELOLA SISTEM, `329` KEUANGAN, `323` K3 & KAM, `325` PENGADAAN, `322` LINGKUNGAN, `399` LAINNYA, `346` OPERASI) |
| `segment_6` | Segment 6 · Sub Unit | `01` (TURBIN), `02` (DIESEL), `23` (WATER WAY SYSTEM), `38` (ENGINE), `99` (LAINNYA), dll. (30 opsi bawaan) |
| `segment_7` | Segment 7 · Aktivitas | `10` (OPERASI), `11` (OPERASI JASA O&M), `17`–`26` (KIMIA/K3/LINGKUNGAN/MAINTENANCE/ENGINEERING), `00` (ADMINISTRASI NON PEMBANGKIT) |
| `expense_element` | Expense Element | `E201` (MATERIAL LISTRIK), `E202` (MATERIAL UMUM), `E203` (MATERIAL INSTRUMEN), `E204` (MATERIAL MESIN), `F101/JBJSLN`, `F102/JBJSLN`, `F104/JBJSTK`, `F106/JBJSPU` |

- Data bawaan di-seed otomatis lewat migrasi `create_coa_segment_options_table` dan `CoaSegmentOptionSeeder` (`App\Support\CoaCatalog::seedDefaults()`).
- Halaman **Data Master → Segmen COA** (`master-data/coa-segments.tsx`) menyediakan tab filter per segmen dan pencarian cepat.

---

## 7. Dokumen: Generate, Unggah, Pratinjau

### Fitur Generate Dokumen

Fitur ini digunakan untuk menghasilkan dokumen-dokumen pengadaan (Nota Dinas Usulan, TOR, RAB, HPE, UPB, RKS, Berita Acara, Kontrak, dll.) secara otomatis berdasarkan data pengadaan yang sudah diinput di sistem.

#### Ketentuan Pengembangan Saat Ini

- **Template dokumen resmi UP Kendari belum tersedia** dan akan diberikan menyusul untuk masing-masing jenis dokumen.
- Untuk sementara, sistem dibangun terlebih dahulu menggunakan **template dokumen standar/umum** yang lazim dipakai untuk masing-masing jenis dokumen (format profesional, layout wajar, mengikuti kaidah dokumen resmi pada umumnya), agar seluruh alur generate dokumen sudah bisa berfungsi end-to-end.
- Setiap jenis dokumen tetap harus otomatis terisi (auto-fill) dari data pengadaan yang relevan, misalnya: Nama Pengadaan, Direksi Pekerjaan, Unit Tujuan, Nomor PRK, Nilai HPE/Anggaran, tanggal, serta data checklist tahap perencanaan/pelaksanaan yang sesuai dengan jenis dokumennya.

#### Wajib Modular: Template Dokumen sebagai Data Master

Agar template standar ini nantinya dapat diganti dengan template resmi **tanpa merombak sistem**, penyimpanan template wajib mengikuti aturan berikut:

- Template dokumen disimpan sebagai **data master tersendiri** (mis. tabel `document_templates`), bukan ditulis permanen di dalam kode program.
- Setiap jenis dokumen (Nota Dinas Usulan, TOR, RAB, HPE, UPB, RKS, Berita Acara, Kontrak, dst.) memiliki referensi ke satu template aktif yang dapat diganti oleh Administrator.
- Struktur template memisahkan antara **layout/format dokumen** dan **data variabel/placeholder** (mis. `{{nama_pengadaan}}`, `{{direksi_pekerjaan}}`, `{{unit_tujuan}}`, `{{nilai_hpe}}`), sehingga saat template resmi diberikan, Administrator cukup mengunggah/mengganti file template dan memetakan ulang placeholder-nya, tanpa perlu mengubah logika aplikasi.
- Sistem harus mendukung penggantian template per jenis dokumen secara independen — mengganti template RKS, misalnya, tidak boleh memengaruhi template dokumen lain yang sudah berjalan.
- Riwayat dokumen yang sudah pernah digenerate dengan template lama tetap tersimpan apa adanya (tidak berubah retroaktif saat template baru dipasang).

#### Arsitektur Template Bawaan (Library)

- **Sumber kebenaran template = database** (`document_templates`), dikelola dari Data Master → Template Dokumen, berversi.
- **Teks template bawaan TIDAK ditulis di kode PHP** (seeder/migrasi). Teks bawaan disimpan sebagai file HTML biasa di `resources/document-templates/<grup>/<nama>.html`, dideskripsikan oleh `resources/document-templates/manifest.php` (kunci, grup, file, kode jenis dokumen, metode, format kontrak, kategori, nama).
- `App\Services\DocumentTemplateLibrary` memasang/menyegarkan template bawaan; setiap template mencatat asalnya di kolom `library_key` dan `library_checksum`.
- Aturan sinkron (`php artisan templates:sync [kunci…] [--group=…] [--force] [--dry-run]`):
  - Belum terpasang → dipasang & diaktifkan (kecuali admin sudah punya template sendiri untuk cakupan yang sama).
  - Terpasang & belum diubah admin → bila file berubah, dipasang sebagai **versi baru** (versi lama tetap ada untuk riwayat dokumen).
  - Sudah diubah admin / diganti template buatan admin → **tidak ditimpa** (kecuali `--force`, tetap sebagai versi baru).
- Daftar Template Dokumen menampilkan asal: **Bawaan**, **Bawaan · diubah**, atau **Kustom**.
- Seeder template (`DocumentTemplateSeeder`, `KontrakTemplateSeeder`, `SpplDocumentTemplateSeeder`, `PjTemplateSeeder`, dst.) hanya pembungkus tipis yang menyebut grup library; `DatabaseSeeder` memakai `DocumentTemplateLibrarySeeder` (semua grup).
- Migrasi lama yang dulu menulis teks template dari kode seeder dikosongkan (hasilnya sudah ada di database lama; instalasi baru mendapat teks terbaru dari library). Riwayatnya ada di git.
- **Mengubah teks bawaan**: edit file HTML di `resources/document-templates`, commit, lalu jalankan `php artisan templates:sync` di server. **Menambah template bawaan**: tambah file + entri di `manifest.php`, lalu `templates:sync`.

#### Langkah Deploy Production

1. `git pull` (pastikan folder `resources/document-templates` ikut).
2. `composer install --no-dev --optimize-autoloader`
3. `npm ci && npm run build` (ada perubahan frontend).
4. `php artisan migrate --force` (kolom kategori barang/jasa, format kontrak pada template, asal library, langkah rekening/garansi SPK/PJ, dll.; migrasi library sekaligus memasang template bawaan yang belum ada).
5. `php artisan templates:sync --dry-run` lalu `php artisan templates:sync` — lihat laporan; template yang sudah disesuaikan admin dilewati.
6. `php artisan optimize:clear` lalu `php artisan optimize` (config/route/view cache), dan `php artisan queue:restart` bila memakai queue worker.

#### Editor Template (gaya Word, tanpa HTML)

- Tambah/Ubah template membuka **halaman editor tersendiri** (`/master-data/document-templates/create` dan `/{id}/edit`), **bukan modal**. Setelah template baru disimpan, pengguna tetap berada di editornya.
- Editor berupa lembar kertas A4 (potret/lanskap) yang tampil persis seperti hasil generate (memakai stylesheet dokumen yang sama, `DocumentGenerator::documentStylesheet()`).
- Toolbar: urungkan/ulangi, gaya paragraf (Normal, Judul 1–4), ukuran huruf (pt), tebal/miring/garis bawah/coret, warna teks, hapus format, perataan (kiri/tengah/kanan/rata kiri-kanan), daftar berpoin/bernomor, indentasi, sisipkan tabel (pilih baris × kolom), atur tabel (tambah/hapus baris & kolom, tampil/sembunyikan garis, hapus tabel), sisipkan logo, blok tanda tangan, garis pemisah, pemisah halaman, dan orientasi kertas.
- Panel **Data Otomatis** di kanan: placeholder ditampilkan sebagai label (chip) yang bisa dicari dan disisipkan dengan sekali klik — pengguna tidak pernah menulis `{{...}}` atau HTML. Saat disimpan, chip dikembalikan menjadi `{{placeholder}}` sehingga format penyimpanan & proses generate tidak berubah.
- Tombol **Pratinjau** menampilkan template dengan contoh data pengadaan.

#### Detail Pengadaan

- **Tab halaman detail pengadaan:** tab nama pengusul (dokumen usulan), **Perencanaan**, **Pelaksanaan**, **Penyerahan**, **Pembayaran**, dan **Riwayat Approval**.
  - Tab Dokumen dihapus: generate, preview, unduh, edit, dan unggah hasil TTD dilakukan langsung di baris checklist masing-masing.
- **Riwayat Approval** (dulu tab *Aktivitas*): tabel proses persetujuan dari usulan pengguna sampai pembayaran Keuangan, **yang terbaru di paling atas**.
  - Baris "Posisi saat ini" tampil paling atas, disusul approval terakhir, lalu mundur sampai "Pengadaan Dibuat" di paling bawah.
  - Nomor tetap mengikuti urutan kejadian, jadi approval terbaru bernomor paling besar.
  - Pembalikan urutan hanya di tampilan (`approval-history.tsx`); data dari server tidak berubah.
  - **Kolom:** No, Tahap (Usulan / Perencanaan / Pelaksanaan / Keuangan), Proses, Hasil (Dibuat / Diajukan / Disetujui / Dikembalikan / Ditunjuk / Selesai), Oleh (nama dan peran), Waktu, dan Keterangan (termasuk catatan pengembalian).
  - **Proses yang dicatat:** pengadaan dibuat, usulan diajukan, disetujui TL, disetujui Asman, atau dikembalikan, penunjukan PIC Perencana (tahap Perencanaan) dan PIC Pelaksana (tahap Pelaksanaan), perencanaan diajukan, disetujui, atau dikembalikan, diserahkan ke Keuangan, pembayaran selesai, dan pengadaan selesai.
  - **Posisi saat ini:** baris terakhir menunjukkan langkah yang sedang ditunggu, sampai pengadaan ditutup.
  - **Yang tidak ditampilkan:** perubahan data, status, checklist, dan dokumen tetap tercatat di database (`procurement_activities`), tetapi tidak ditampilkan di tabel ini.
  - **Tautan lama:** `?tab=aktivitas` otomatis membuka tab ini.
- Tombol Preview dokumen generate di checklist memakai gaya ringkas yang sama dengan tombol Preview berkas unggahan.

> **Revisi tanda tangan TOR:**
> - Di Lembar Pengesahan TOR, yang menyetujui di bagian paling bawah adalah **Manager**, namanya diambil dari Data Master → Manager lewat placeholder `{{nama_manager}}` yang sudah ada.
> - "Disusun oleh" dan "Diperiksa/Diketahui oleh" (Direksi Pekerjaan, Pengguna Barang/Jasa) dikosongkan (titik-titik) untuk diketik manual di editor dokumen.
> - Template terpasang sebagai versi baru lewat migrasi `update_tor_template_signed_by_manager`, kecuali template TOR sudah diubah sendiri oleh admin.
> - TOR yang sudah digenerate sebelumnya tidak berubah.
> - **Test:** `TorSignatureTest`.

#### Output

- Dokumen hasil generate dapat diunduh dalam format standar (mis. Word/PDF sesuai jenis dokumen).
- Dokumen tersimpan otomatis pada Arsip Dokumen pengadaan terkait.

> **Revisi Arsip Dokumen (folder) & tombol berkas TTD:**
> - **Folder per jenis kontrak:** menu Arsip Dokumen menampilkan folder per format kontrak (**SPK, PJ, SPPL**, mengikuti data master Format Nomor Kontrak; format amandemen tidak dijadikan folder).
>   - Folder **Lainnya** muncul bila ada pengadaan yang jenis kontraknya belum ditentukan.
>   - Folder **Semua Dokumen** menampilkan seluruh arsip.
>   - Setiap folder menampilkan jumlah dokumen yang boleh dilihat akun itu, mengikuti filter pencarian dan jenis dokumen.
>   - Format nonaktif tetap punya folder selama masih berisi dokumen.
> - **Arsip hanya untuk melihat:** tombol **Edit** (edit teks dokumen) dihapus dari Arsip Dokumen; yang tersisa Pratinjau dan Unduh PDF. Edit dokumen tetap dari checklist di halaman detail pengadaan.
> - **Dikelompokkan per pekerjaan:**
>   - Di dalam folder jenis kontrak, setiap pekerjaan (pengadaan) tampil sebagai **folder kecil** dalam grid berisi nama, nomor, dan jumlah dokumen, sehingga tidak perlu banyak scroll.
>   - Klik folder pekerjaan membuka **halaman tersendiri** `documents/pekerjaan/{pengadaan}` (`documents.procurement`, `DocumentArchiveController::procurement`, hak `menu.documents` + boleh melihat pengadaan itu).
>     - Kiri: daftar dokumen pekerjaan itu, terbaru di atas.
>     - Kanan: **pratinjau PDF berukuran besar** untuk dokumen yang dipilih (default dokumen terbaru), dengan tombol Tab Baru dan Unduh PDF.
>     - Tautan "Buka detail pengadaan" dan tombol **Kembali ke Arsip** membawa kembali folder/pencarian/filter/halaman sebelumnya. Filter jenis dokumen ikut menyaring isi folder.
>   - Halaman arsip hanya memuat jumlah dokumen per pekerjaan (`document_count`), sehingga lebih ringan.
>   - Paginasi 30 pekerjaan per halaman. Bila halaman penuh, baris folder meregang sampai bawah layar dan paginasi menempel di bawah, jadi tidak ada ruang kosong. Pekerjaan dengan dokumen yang paling baru digenerate tampil paling depan.
>   - Pencarian juga mencocokkan nama pekerjaan.
>   - Filter jenis dokumen menyaring dokumen di dalam tiap kelompok.
>   - Prop halaman `groups` menggantikan `documents`.
> - **Pratinjau PDF:** tombol **Pratinjau PDF** membuka PDF di tab baru (`?preview=1`, inline), bukan lagi pratinjau HTML.
> - **Test:** `DocumentArchiveFolderTest`.
> - **Berkas TTD di checklist:**
>   - Tombol **Preview** di samping tombol hapus dihapus; pratinjau tetap dibuka dengan mengklik nama berkas.
>   - Tombol **Hapus** pindah ke kelompok tombol Preview PDF / Unduh PDF / Edit. Untuk satu berkas, langsung menghapus berkas itu dengan konfirmasi. Untuk beberapa berkas, membuka menu pilihan berkas atau "Hapus semua berkas".
>   - Dokumen yang hanya diunggah (tanpa template, mis. Nota Dinas Usulan) tidak punya kelompok tombol, jadi Hapus berada di samping tombol Tambah Berkas.
> - **Test:** `DocumentArchiveFolderTest`.

#### Data Dokumen Selalu Terbaru (sinkron otomatis)

- Setiap data yang dipanggil template (placeholder) ditulis di dokumen sebagai **field hidup**. Saat data pengadaan berubah dari layar mana pun (form ubah pengadaan, isian checklist seperti rekening/tanggal/garansi, penunjukan PIC, status, nilai setelah nego, dll.), seluruh dokumen pengadaan itu langsung ikut diperbarui — tidak perlu "Muat Ulang dari Template".
- Dokumen yang belum pernah diedit disusun ulang penuh dari templatenya; dokumen yang sudah diedit hanya diperbarui pada field yang belum diubah manual — **ketikan manual tidak pernah ditimpa**.
- **Halaman Edit Dokumen** memeriksa data terbaru setiap ±4 detik. Perubahan data langsung tampil di editor tanpa keluar-masuk halaman (indikator "Sinkron otomatis" / "Data terbaru dimuat"); perubahan yang belum disimpan tetap utuh.
- Unduh/Pratinjau PDF dan Arsip Dokumen selalu memakai data terbaru (termasuk perubahan nama di data master).
- **Tanggal dokumen** (`{{tanggal_dokumen}}`) dan **tahun** tetap sesuai saat dokumen digenerate.

### Standar Orientasi Kertas Template Dokumen

- **Berita Acara Negosiasi (SPPL dan Kontrak/SPK), HPE, dan UPB** (umum maupun PJ) menggunakan format kertas **Lanskap (A4 Landscape)** (`@page { size: A4 landscape; ... }`).
- **Seluruh dokumen lainnya** (TOR, RKS, Nota Dinas, Surat Pesanan, Lampiran Surat Pesanan, dsb.) secara konsisten menggunakan format kertas **Potret (A4 Portrait)** (`@page { size: A4 portrait; margin: 20mm 15mm; }`).
- Pengaturan cetak HTML dan PDF secara otomatis mendeteksi konfigurasi `@page` pada dokumen sehingga orientasi kertas (landscape vs portrait) dan footer tercetak dengan koordinat yang presisi pada browser maupun Dompdf.
- Dialog pratinjau template dokumen pada Data Master dan canvas editor visual menyesuaikan lebar bingkai secara dinamis (`max-w-[297mm]` untuk dokumen landscape dan `max-w-[210mm]` untuk dokumen portrait).

### HPS satu lembar, A4 portrait
- Template `standar/penyusunan-hps.html` kini hanya Formulir HPS SMT-FM-DAN-01.01. Lembar Perhitungan Harga Satuan dan Jumlah Harga (landscape) dihapus.
- Isinya mengikuti contoh:
  - Dasar Usulan = `{{nomor_prk}}`;
  - penanda tangan kiri "OFFICER PENGADAAN";
  - angka rupiah dan kode formulir tidak terlipat;
  - lebar kolom disesuaikan.
- Migrasi `2026_11_17_065518_use_one_page_hps_template` memperbarui template HPS di database (`force`). Dokumen yang sudah digenerate tidak berubah.

### Berkas Unggahan: Lihat di Tab Baru & Unduh (seluruh tahapan)

Berlaku untuk **semua berkas yang diunggah pengguna** di Perencanaan, Pelaksanaan, Penyerahan, Pembayaran, Amandemen, Delivery Order, penawaran calon mitra, serta dokumen pendukung usulan.

- **Tanpa modal.** Tombol **Lihat** (atau klik nama berkas) membuka berkas di **tab baru**; PDF langsung dirender oleh browser (disajikan `inline`). Modal pratinjau lama (`UploadPreviewDialog`) dihapus.
- **Tombol Unduh** di setiap baris berkas. Unduhan memakai parameter `?download=1` dan disajikan sebagai `attachment`.
- **Penanda berkas unggahan.** Nama file unduhan diberi awalan **`UNGGAHAN - `** (contoh `UNGGAHAN - BA Klarifikasi.pdf`), dan baris berkas diberi label **"Berkas unggahan"**, sehingga jelas berbeda dari dokumen hasil generate sistem.
- **Arsip ZIP** per pengadaan memakai penanda yang sama: berkas unggahan → `UNGGAHAN - …`, hasil scan TTD dokumen generate → `UNGGAHAN TTD - …`; dokumen hasil generate tidak diberi awalan.
- Implementasi: `App\Support\UploadedFileType::respond()` / `downloadName()` dipakai oleh `ChecklistFileController`, `DocumentController::showSigned`, `AmendmentController::file`, `DeliveryOrderController::requestFile`, `PartnerCandidateController::quotation`, `ProposalController::attachment`. Frontend: `UploadedFileRows` + helper `withDownload()` di `signed-upload-list.tsx`.
- **Test:** `SignedDocumentUploadTest`, `FinanceUploadTest`, `DocumentArchiveDownloadTest`.

---

## 8. Modul Pendukung

### Dashboard

#### Dashboard per Peran

Setiap peran punya dashboard sendiri yang hanya menampilkan data yang berkaitan dengan perannya (`App\Support\RoleDashboard`).

- **Penentuan profil:** siapa pun yang punya hak **lihat semua pengadaan** (`procurement.view-all`) mendapat dashboard **manajemen** (Administrator, TL Pengadaan, TL ICC, atau peran lain yang diberi hak itu di Hak Akses). Peran lain mendapat dashboard sesuai perannya:

| Profil | Kartu | Daftar |
|---|---|---|
| Pengusul | Usulan Saya, Menunggu Persetujuan, Dikembalikan, Sedang Diproses, Selesai (+ Usulan Tim Menunggu Anda bila ia TL) | Usulan Saya |
| Direksi Pekerjaan | Usulan Menunggu Anda, Pengadaan Bidang Berjalan, Selesai, Nilai HPE Berjalan | Pengadaan Bidang Anda |
| PIC Perencana | Perlu Dilengkapi, Menunggu Approval ICC, Dikembalikan, Disetujui | Pengadaan yang Anda Rencanakan (yang dikembalikan di atas) |
| PIC Pelaksana | Pekerjaan Berjalan, Siap Diserahkan, Di Keuangan, Selesai | Pengadaan yang Anda Laksanakan (urut target) |
| Keuangan | Menunggu Pembayaran, Nilai Tagihan Menunggu, Dibayar Bulan Ini, Total Sudah Dibayar | Tagihan Menunggu Pembayaran |
| Lainnya | Pengadaan Saya, Berjalan, Selesai | Pengadaan Saya |

- **Bagian yang sama untuk semua profil:**
  - Kotak **Perlu Tindakan Anda**.
  - Diagram **Posisi Pengadaan** (Usulan → Perencanaan → Pelaksanaan → Keuangan → Selesai).
  - Daftar pengadaan dengan tahap, keterangan menunggu apa, status, dan target.
  - Tombol **Buat Usulan Pekerjaan** / **Buat Pengadaan** bagi yang berhak.
- **Sumber angka:** semua angka diambil dari pengadaan yang boleh dilihat pengguna (`visibleTo`). Rincian manajemen (per direksi, unit, metode, anggaran, PIC) hanya dihitung dan dikirim untuk profil manajemen.
- **Dashboard manajemen** tetap seperti sebelumnya, ditambah diagram Posisi Pengadaan.

#### Cash Card UL

Menu **Cash Card** (`/cash-card`, halaman `cash-cards/index`) untuk pengajuan cash card dari Unit Layanan.

- **Isian pengusul:** Judul Pekerjaan, Unit / Central, **Periode** (Tahun dan Bulan, wajib; bawaan bulan berjalan, pilihan tahun dari tahun lalu sampai tahun depan, disimpan di `period_year` / `period_month`), lalu salah satu dari dua cara:
  - **Tanpa rincian** (bawaan): Nilai, Volume, dan Satuan diisi langsung.
  - **Dengan Rincian Pekerjaan** (opsional, hanya untuk pekerjaan yang memiliki rincian): tabel baru muncul setelah tombol **Tambah Rincian Pekerjaan** ditekan. Selama rincian berisi item, isian Nilai/Volume/Satuan disembunyikan, dan tombol **Tanpa rincian** menghapus tabel serta mengembalikan isian tersebut.
- **Rincian Pekerjaan:** tabel bergaya Rincian Item di editor dokumen (contohnya BA Negosiasi), dengan komponen yang sama `ItemListCard`.
  - Kolom: No, Uraian Pekerjaan, Volume, Satuan, Harga Satuan, Jumlah.
  - Hanya ada tombol **Tambah Item**, tanpa kelompok. Baris bisa disisipkan, dinaikkan/diturunkan, dan dihapus, serta ditempel langsung dari Excel.
  - Setiap item wajib punya volume, satuan, dan harga satuan.
  - Jika ada rincian: **Nilai cash card = total Jumlah** (volume × harga satuan), dihitung otomatis. `volume` dan `unit_of_measure` cash card dikosongkan (null). Jika tanpa rincian: Nilai, Volume, dan Satuan wajib diisi.
  - Rincian tersimpan di tabel `cash_card_items` (`kind` selalu `item`, `description`, `volume`, `unit`, `unit_price`, `sort_order`) dan diganti utuh setiap kali cash card disimpan. Rincian ikut tampil (hanya baca) di detail cash card.
- **Pilihan Unit / Central per UL** (`App\Enums\UlGroup`). Selalu ada pilihan *Central*, ditambah unit UL tersebut:
  - ULPLTD Wua Wua: PLTD Wua Wua, PLTD Langara
  - ULPLTD Poasia: PLTD Poasia
  - ULPLTD Kolaka: PLTD/G Kolaka, PLTD Lanipa Nipa, PLTM Mikuasi, PLTM Sabilambo
  - ULPLTD Bau Bau: PLTD Bau Bau, PLTD Pasarwajo, PLTD Rongi, PLTM Winning, PLTD Ereke, PLTD Raha, PLTD Wangi Wangi
- **Alur** (`App\Enums\CashCardState`):
  1. **Draft** → Pengusul UL mengajukan. Nomor dibuat otomatis `CC/{tahun}/{0001}`. Status: *Menunggu Manager UL*.
  2. **Manager UL** (TL pengusul) menyetujui, atau mengembalikan dengan catatan wajib (status *Dikembalikan*, bisa diperbaiki lalu diajukan ulang).
  3. Setelah disetujui, cash card masuk ke **PIC Keuangan** yang ditetapkan Administrator untuk UL tersebut. Status: *Di Staf Keuangan*.
  4. **Staf Keuangan (PIC)** mengisi **Nomor PRK** dari Perencanaan Anggaran (deskripsi PRK tampil), dan **COA** dari COA aktif (deskripsi, ringkasan, dan bidang tampil). Ia bisa menyimpan dulu, lalu **Ajukan ke TL Keuangan**.
  5. **TL Keuangan** (TL dari PIC Keuangan) menekan **Proses Selesai**, yang menjadi titik akhir (*Selesai*), atau mengembalikan ke pengusul dengan catatan wajib.
- **Pengembalian untuk diperbaiki: selalu ke pengusul** (rute `cash-cards.return`, policy `returnToProposer`, catatan wajib).
  - **Manager UL** (atau Administrator) saat *Menunggu Manager UL*.
  - Setelah disetujui Manager UL, fitur kembalikan **hanya ada di TL Keuangan** (atau Administrator): tombol *Kembalikan ke Pengusul* saat *Menunggu TL Keuangan* **dan juga setelah Selesai**. Jika dari Selesai, status proses (`processed_*`) dibatalkan. Staf Keuangan tidak bisa mengembalikan.
  - Status menjadi *Dikembalikan*. Pengusul melihat catatannya, memperbaiki, lalu mengajukan ulang; cash card mengulang alur dari Manager UL (keputusan sebelumnya dikosongkan, PRK/COA tetap untuk dicek ulang Keuangan).
  - Pengembalian terakhir dicatat di `returned_by`, `returned_at`, `returned_from` (tahap asal), dan `return_note`, tampil di riwayat (urut waktu) dan di kolom Excel *PENGEMBALIAN TERAKHIR*.
- **Pengaturan PIC Keuangan:** panel khusus Administrator di halaman Cash Card. Ada satu PIC (akun berperan Keuangan) per UL, disimpan di `AppSetting` (`App\Support\CashCardSettings`). Jika PIC diganti, cash card UL itu yang sedang di staf keuangan ikut pindah ke PIC baru. Manager UL tidak bisa menyetujui sebelum PIC UL-nya ditetapkan.
- **Visibilitas:**
  - Administrator: semua.
  - Pengusul: miliknya sendiri.
  - Manager UL: cash card UL-nya.
  - PIC Keuangan: yang ditugaskan kepadanya.
  - TL Keuangan: milik staf yang ia pimpin.
- **Tab:** *Perlu Tindakan* dan *Semua*, dengan pencarian, filter status, dan baris **Periode** (Tahun / Bulan). Baris Periode juga memuat tombol hijau **Ekspor Excel**, sehingga mudah terlihat.
- **Modal detail / persetujuan:** lebar (maks. 6xl) dan dua kolom, sehingga pemberi persetujuan tidak perlu menggulir ke samping atau ke bawah.
  - Kiri: data cash card (Nilai, Periode, Unit, UL, Volume, Pengusul, tanggal, Manager, PIC/TL Keuangan, PRK/COA) dan tabel Rincian ringkas selebar kolom. Rincian yang sangat panjang menggulir di dalam tabelnya saja.
  - Kanan: panel aksi (Setujui/Kembalikan, isian PRK & COA, atau Proses Selesai) di paling atas, lalu riwayat.
  - Tahapan alur ditampilkan ringkas di header.
- **Ekspor Excel:** tombol **Ekspor Excel** di kanan atas halaman Cash Card, untuk semua peran yang membuka menu ini (Pengusul UL, Manager UL, staf/PIC Keuangan, TL Keuangan, dan Administrator). File `.xlsx` (`App\Support\CashCardExport`, rute `cash-cards.export` → `/cash-card/excel`) berisi cash card yang terlihat oleh pengguna itu, mengikuti tab, pencarian, filter status, dan **periode** (`year`, `month`) yang sedang aktif, tanpa batas halaman. Jika periode dipilih, nama file memuatnya (`cash-card-2026-12-….xlsx`). Kedua sheet punya kolom **PERIODE**. Isinya dua sheet bergaya tabel (header navy, garis, filter otomatis, baris total):
  - **Cash Card:** satu baris per cash card. Kolom: Nomor, Judul, UL, Unit/Central, Volume, Satuan (atau "Rincian (n item)"), Nilai, Status, Pengusul, Manager UL beserta tanggal dan catatannya, PIC Keuangan, PRK, COA, TL Keuangan, dan tanggal selesai.
  - **Rincian Pekerjaan:** satu baris per item rincian. Kolom: Nomor dan judul cash card, uraian, volume, satuan, harga satuan, dan jumlah.
- **Hak akses:** `App\Policies\CashCardPolicy`. Pembatasan peran khusus cash card ada di middleware `ConfineCashCardRoles`. Menu Cash Card juga muncul di sidebar grup Pengadaan untuk Administrator dan Keuangan.
- **Pagu & Sisa Anggaran Cash Card** (di halaman Cash Card, yang menjadi dashboard Pengusul UL dan Manager UL):
  - Pagunya **satu pagu gabungan per bulan**, diinput **hanya oleh bagian Anggaran** di Perencanaan Anggaran (lihat *Pagu Anggaran Bulanan*). Pagu yang sama dipakai bersama oleh cash card dan pengadaan.
  - Kartu kecil: **Pagu {tahun}** (akumulasi 12 bulan), **Terpakai {tahun}** (persentase serapan, dengan rincian cash card dan pengadaan), **Sisa Anggaran {tahun}**, dan **Sisa {bulan}**. Bulan yang dipakai adalah bulan dari filter periode, atau bulan berjalan.
  - Tautan *Lihat pagu & sisa anggaran per bulan* membuka pagu, terpakai, dan sisa tiap bulan.
  - Tahunnya mengikuti filter Tahun, atau tahun berjalan.
  - **Pagu berkurang oleh cash card yang sudah Selesai diproses TL Keuangan** (sesuai periode cash card) **dan oleh pengadaan yang pembayarannya lunas**. Cash card lama tanpa periode dihitung pada bulan selesai diprosesnya.
  - Bila cash card yang sudah selesai dikembalikan ke pengusul, nilainya kembali ke sisa.
  - Sisa yang minus (melebihi pagu) tampil merah.
- **Rute** (`routes/cash-card.php`, nama `cash-cards.*`): `index`, `store`, `update`, `destroy`, `approve` (`setujui`), `return` (`kembalikan`), `finance` (`keuangan`), `process` (`proses`), `settings` (`pengaturan`).

#### Dashboard Manager UP (layout khusus)

Akun berperan **Manager UP** membuka `/dashboard` dan mendapat halaman `manager/dashboard`, bukan dashboard manajemen biasa. Datanya dari `App\Support\ManagerOverview` dan analitik bersama. Semua angka dihitung dari **seluruh** pengadaan. Menu sidebar bernama **Dashboard Manager**.

- **Header (banner navy):** sapaan, label *Mode pantau*, dan 4 angka utama: Total Pengadaan, Berjalan (+ pending), Selesai (+ % dari total), Nilai Kontrak (+ total HPE).
- **Tab Ringkasan:**
  - **Alur Proses Pengadaan:** 11 tahap berurutan beserta jumlah pekerjaannya saat ini:
    1. Usulan menunggu TL
    2. Usulan menunggu Asman
    3. Usulan dikembalikan
    4. Menunggu PIC Perencana
    5. Perencanaan berjalan
    6. Perencanaan menunggu TL ICC
    7. Pelaksanaan berjalan
    8. Pelaksanaan menunggu TL Pengadaan
    9. Penyerahan menunggu persetujuan
    10. Pembayaran menunggu TL/Asman
    11. Selesai
  - **Amandemen & DO:** jumlah di tahap Approval, Proses (Rendan/Laksdan), Siap terbit, dan Terbit.
  - **Pembayaran:** disiapkan Keuangan, menunggu TL, menunggu Asman, dikembalikan, serta jumlah dan nilai yang lunas.
  - **Request COA:** draft, menunggu aktivasi, dan aktif.
  - **Lewat Target Selesai:** pekerjaan berjalan yang melewati target, dengan tautan ke detailnya.
  - **Aktivitas Terakhir:** 12 aktivitas terbaru dari semua pengadaan.
- **Tab Seluruh Pengadaan:** filter dashboard (periode, direksi, unit, PIC, metode, status), KPI, alur tahapan, tabel seluruh pengadaan dengan pencarian, dan grafik analitik. Setiap baris membuka detail pengadaan.
- **Tab Anggaran:** jumlah baris PRK, nilai rencana, nilai PO, realisasi (+ % serapan), PRK yang belum diusulkan, rincian per jenis anggaran, dan rincian per bidang (rencana, HPE, realisasi).
- **Tab Per Bidang:** jumlah pekerjaan, berjalan, selesai, % progres, nilai HPE, dan nilai kontrak per bidang. Klik satu bidang membuka tab Seluruh Pengadaan yang sudah tersaring ke bidang tersebut.
- Panel tab tetap terpasang (hanya disembunyikan), sehingga filter dan tabel tidak hilang saat berpindah tab.
- **Tes:** `tests/Feature/ManagerDashboardTest.php` (hak bawaan, dashboard khusus, perhitungan angka, akses lihat tanpa aksi, pembuatan akun oleh Administrator).

#### Dashboard Manajemen

Menampilkan informasi:

- Total Pengadaan
- Pengadaan Berjalan
- Pengadaan Selesai
- Pengadaan Menunggu Approval
- Pengadaan Berdasarkan PIC
- Pengadaan Berdasarkan Direksi Pekerjaan
- Pengadaan Berdasarkan Unit Tujuan
- Progress Pengadaan (berdasarkan Status Progres)
- Jadwal Pengadaan
- Statistik Pengadaan

##### Perlu Tindakan Anda (daftar tugas per akun)

Di bagian atas dashboard tampil daftar tugas sesuai akun yang login. Setiap baris bisa diklik dan langsung menuju halaman tempat tugas itu dikerjakan:

| Kartu | Muncul untuk | Isi | Klik menuju |
|---|---|---|---|
| Menunggu Persetujuan Anda | Pemegang hak *Tinjau perencanaan* | Perencanaan berstatus Menunggu Persetujuan (terlama di atas) | Detail pengadaan (kartu Approval) |
| Perlu Penunjukan PIC | Pemegang hak *Tunjuk PIC* | Pengadaan aktif yang belum punya PIC Perencana/Pelaksana | Penunjukan PIC (terfilter ke pengadaan tsb.) |
| Tugas Perencanaan Anda | PIC Perencana yang ditunjuk | Perencanaan belum diajukan / dikembalikan untuk revisi (revisi di atas) | Detail pengadaan |
| Tugas Pelaksanaan Anda | PIC Pelaksana yang ditunjuk | Pengadaan yang perencanaannya disetujui, beserta jumlah tahapan pelaksanaan yang belum selesai | Detail pengadaan |

- Pengadaan selesai, batal, atau terhapus tidak dihitung. "Lihat semua" hanya tampil bila menu tujuannya diizinkan di Hak Akses.
- Bila tidak ada tugas, tampil pesan "Tidak ada tugas yang menunggu Anda".

### Redesign Dashboard (Analitik Pengadaan)

Dashboard dibangun ulang sebagai dashboard analitik bergaya korporat PLN. Datanya diambil dari database dan disesuaikan per role.

**Susunan halaman (dari atas):**
1. Header: sapaan, deskripsi, label akun (peran dan bidang), tombol Buat Pengadaan / Buat Usulan Pekerjaan.
2. **Filter global:**
   - Periode: Semua, 6 Bulan, 1 Tahun, Per Tahun, Rentang Tanggal.
   - Direksi Pekerjaan, Unit Tujuan, PIC, Metode Pengadaan, Status Pengadaan (tahap), dan tombol Reset Filter.
   - Semua KPI, grafik, tabel, dan aktivitas mengikuti filter yang sama, berdasarkan tanggal pengadaan didaftarkan.
   - Filter tersimpan di URL dan dimuat ulang sebagian (partial reload) tanpa memuat ulang seluruh halaman.
3. **6 KPI** (manajemen):
   - Total Pengadaan, Berjalan, Selesai, Menunggu Approval (rincian usulan / perencanaan / pelaksanaan / penyerahan / pembayaran), Total Nilai HPE (Rupiah penuh), Dibatalkan.
   - Setiap kartu KPI dan kartu angka per peran (`FigureCards`) diberi warna korporat solid **flat berbeda per kartu (tanpa gradien)**: garis aksen atas `3px`, permukaan tinted flat `color-mix(in srgb, … 11%, var(--card))`, border `32%`, dan kotak ikon solid berwarna dengan ikon putih.
   - Total, Selesai, dan Nilai HPE menampilkan perubahan dibanding periode sebelumnya bila periode bertanggal dipilih.
   - Role lain tetap memakai kartu angka role-nya sendiri.
4. **Perlu Tindakan Anda**: kotak per jenis tugas (ikon, judul ukuran normal, jumlah besar), 5 kotak per baris di layar lebar, dan bisa diklik. Menggunakan gaya kartu warna solid flat yang seragam dengan kartu KPI (warna aksen berbeda antar-kartu, tanpa gradien).
   - Kartu daftar panjang dan panel "Notifikasi Belum Dibaca" dihapus dari dashboard.
   - Notifikasi tetap ada di lonceng header.
5. **Alur Tahapan:** Usulan → Perencanaan → Pelaksanaan → Penyerahan & Pembayaran → Selesai, plus Dibatalkan, lengkap dengan jumlah dan persentase. Klik tahap untuk menyaring dashboard.
6. **Grafik:**
   - Tren Pengadaan (kolom berkelompok per bulan: total, berjalan, selesai, batal).
   - Status Pengadaan (donut per tahap).
   - Perkembangan Nilai Pengadaan (area: nilai HPE, berjalan, selesai). HPE bukan realisasi bayar; target anggaran belum ada di database sehingga tidak ditampilkan.
   - Metode Pengadaan (donut).
   - Progres Pengadaan (gauge): rata-rata posisi alur, jumlah Penyusunan Surat Pesanan dan Terkontrak (dari `system_key` status), Dalam Pelaksanaan, dan persentase penyelesaian.
   - Peringkat Direksi Pekerjaan, Unit Tujuan, Sumber Anggaran (donut), dan Distribusi PIC (jumlah penugasan, bukan ukuran kinerja).
   - Setiap grafik punya tooltip, legend yang bisa diklik, kondisi kosong, dan kondisi gagal dimuat.
7. **Tabel Pengadaan Terbaru:**
   - Kolom: No, Nama, Nomor, Unit, Metode, PIC, Nilai HPE, Status, Tanggal, Aksi.
   - Pencarian, sorting (nama, nomor, HPE, tanggal), filter status, dan paginasi 10 per halaman (`table_page`).
8. **Aktivitas Terbaru** (timeline dari `procurement_activities`), dengan Jadwal Pengadaan dan Rincian Status Progres di kolom kanan.
   - Tinggi kolom kanan sama dengan aktivitas; aktivitas bisa digulir di dalam kartunya.
   - Baris grafik selalu terisi penuh (kartu terakhir melebar), tanpa ruang kosong.

**Data per role** (`DashboardAnalyticsService::PROFILE_SECTIONS`):
- Manajemen: semua bagian.
- Direksi Pekerjaan: bidangnya.
- Keuangan: pengadaan yang dibayarnya.
- PIC Perencana / Pelaksana: penugasannya.
- Pengusul: usulannya sendiri, yaitu tren, tahap, progres, dan aktivitas.
- Perbandingan antar-bidang dan antar-PIC hanya untuk manajemen.

**Teknis:**
- `app/Services/DashboardAnalyticsService.php`, `app/Support/DashboardFilters.php`, dan `app/Support/DashboardStage.php`. Tahap dihitung dalam satu query SQL, dengan aturan yang sama seperti `Procurement::currentStage()`.
- Grafik berupa SVG buatan sendiri di `resources/js/components/charts/` (chart-kit, grouped-column-chart, area-chart, ring-chart, gauge-chart, ranking-bars), tanpa library tambahan.
- Bagian tampilan ada di `resources/js/components/dashboard/analytics.tsx`.
- Palet `--viz-*` di `app.css`: biru #0878C9, navy #064477, kuning #F5C928 (khusus berjalan), hijau #237A50, merah #A83232, abu #8795A3, dengan versi dark mode.
- Angka Nilai HPE menyesuaikan lebar kartu (container query), sehingga tidak keluar dari kartunya.
- Tidak ada perubahan database.
- **Test:** `DashboardAnalyticsTest`, `RoleDashboardTest`, `DashboardTasksTest`.

### Delivery Order (DO) — Kontrak KHS

> **Alur terkini (28 November 2026):** DO dan amandemen memakai alur yang sama: Pengusul (Nota Dinas Usulan + Lampiran Pendukung) → TL → Asman → **Rendan** (PIC Perencana, dapat ditunjuk TL ICC: Nota Dinas + unggahan) → **Laksdan** (PIC Pelaksana, dapat ditunjuk TL Pengadaan: lengkapi data, ajukan) → **TL Pengadaan** (terbitkan / kembalikan ke PIC Pelaksana) → Terbit. Rincian lengkap di Bab 11 → *Alur DO & Amandemen Disamakan*; uraian di bawah ini adalah spesifikasi awal.

- **Kapan tampil:** tab **DO Delivery Order** (di sebelah Amandemen) hanya muncul untuk format **SPK / PJ** dengan jenis kontrak **KHS**. DO baru bisa diajukan setelah dokumen kontrak (SPK / Surat Perjanjian) dibuat. Satu kontrak bisa punya banyak DO, dan beberapa bisa berjalan bersamaan.
- **Daftar Harga Satuan Kontrak** (diisi Laksdan: PIC Pelaksana / TL Pengadaan):
  - Berisi material/jasa dari lampiran kontrak: kelompok (mis. MATERIAL MAK 8M 453 C), uraian, part number, satuan, dan harga satuan.
  - Setiap DO menarik item dari daftar ini.
  - Uraian dan harga disalin ke DO, sehingga perubahan daftar di kemudian hari tidak mengubah DO yang sudah dibuat.
- **Alur:**
  1. **Pengusul → Rendan:** mengisi nomor dan tanggal nota dinas usulan, mengunggah dokumennya, dan memilih item + volume dari daftar harga.
  2. Disetujui **TL**, lalu **Asman** bidang. Bila dikembalikan, pengusul memperbaiki lalu mengajukan ulang.
  3. **Rendan → Laksdan:** PIC Perencana (atau TL ICC/TL) mengisi nomor dan tanggal **Nota Dinas DO**, lalu meneruskan ke Laksdan.
  4. **Laksdan:** nomor DO terisi **otomatis**, berurutan untuk seluruh DO kontrak KHS (format "DO" di Data Master Format Nomor Kontrak, contoh D26252.DO/612/UPKD/2026), dan tetap bisa dikoreksi.
     - Laksdan mengisi tanggal DO, kode rekanan, uraian pekerjaan, tempat penyerahan, dan waktu penyerahan (hari), dan bisa menyesuaikan item.
     - Klik **Terbitkan DO** → dokumen DO digenerate dan status menjadi "DO Terbit".
- **Dokumen DO** (template `kontrak/delivery-order.html`), mengikuti contoh DO:
  - Header: nomor & tanggal DO, nomor & tanggal kontrak, Kepada (mitra + alamat), kode rekanan, uraian pekerjaan.
  - Tabel item dikelompokkan A, B, … (No, Uraian, Part Number, Volume, Satuan, Harga Satuan, Jumlah Harga), PR, total, dan terbilang.
  - Ketentuan 1–6 (tempat dan waktu penyerahan, jaminan, acuan kontrak).
  - Tanda tangan Direktur mitra dan **Manager** (Data Master Manager).
  - Dokumen bisa dibuka di editor, dipratinjau, dan diunduh.
- **Hak:** TL ICC dan PIC Perencana tidak bisa mengurus daftar harga atau menerbitkan DO; PIC Pelaksana tidak bisa mengisi Nota Dinas DO.
- **Migrasi:** `create_procurement_delivery_orders_table` (tabel DO, item DO, daftar harga kontrak, format nomor DO, jenis dokumen `delivery-order`, template).
- **Test:** `DeliveryOrderTest`.

### Amandemen Kontrak

> **Alur terkini (28 November 2026):** DO dan amandemen memakai alur yang sama: Pengusul (Nota Dinas Usulan + Lampiran Pendukung) → TL → Asman → **Rendan** (PIC Perencana, dapat ditunjuk TL ICC: Nota Dinas + unggahan) → **Laksdan** (PIC Pelaksana, dapat ditunjuk TL Pengadaan: lengkapi data, ajukan) → **TL Pengadaan** (terbitkan / kembalikan ke PIC Pelaksana) → Terbit. Rincian lengkap di Bab 11 → *Alur DO & Amandemen Disamakan*; uraian di bawah ini adalah spesifikasi awal.

> **Revisi alur Amandemen (Pengusul → TL → Asman → Laksdan):**
> 1. **Pengusul → Pengadaan:** mengisi **nomor dan tanggal nota dinas usulan** dan tanggal notulen, lalu mengunggah **dokumen nota dinas usulan** dan **notulen** (wajib) serta **surat permohonan mitra** (opsional). Daftar hadir, nomor/tanggal surat permohonan, dan perubahan pasal tidak lagi diisi pengusul.
> 2. Disetujui **TL**, lalu **Asman** bidang. Bila dikembalikan, pengusul memperbaiki dan mengajukan ulang.
> 3. **Laksdan** (PIC Pelaksana / TL Pengadaan / Administrator), tanpa singgah di perencana:
>    - Nomor Amd terisi **otomatis** saat Asman menyetujui, berurutan dengan nomor amandemen kontrak lainnya (format Amd), dan tetap bisa dikoreksi.
>    - Laksdan mengisi tanggal amandemen dan memilih **pasal yang diubah dari dokumen kontrak**. Teks "Semula berbunyi" terisi otomatis dari pasal kontrak (SPK – Syarat & Ketentuan (Pasal) / Surat Perjanjian), lalu Laksdan mengisi "Menjadi". Saat disimpan, draf dokumen langsung digenerate (**Lihat Draft** / **Edit** / **Unduh PDF**).
>    - Sebelum menerbitkan, Laksdan mengunggah **Dokumen Amandemen Final (TTD / Tervalidasi)** (`dokumen_tervalidasi`, PDF/JPG/PNG); tombol **Lihat Amandemen Tervalidasi** hanya tampil setelah dokumen final tersebut diunggah.
>    - Klik **Terbitkan Amandemen** → status menjadi "Amandemen Terbit".
> - Persetujuan akhir TL Pengadaan dan hak "Setujui / tolak amandemen kontrak" dihapus. Amandemen yang tadinya menunggu TL Pengadaan kini menunggu Laksdan.
> - **Narasi template amandemen** disesuaikan dengan kontrak:
>   - Para pihak disebut **PIHAK KESATU / PIHAK KEDUA** dengan uraian seperti di kontrak.
>   - Dasar amandemen: kontrak beserta lampirannya, Nota Dinas Usulan, dan Notulen Rapat; Surat Permohonan Amandemen dari mitra hanya dicantumkan bila diunggah (placeholder `{{butir_surat_permohonan}}`).
> - **Migrasi:** `hand_amendments_to_laksdan`. **Test:** `AmendmentTest`.

> **Revisi format & isian perubahan pasal Amandemen:**
> - **Pilihan per ayat:** pasal kontrak ditawarkan per ayat (mis. "PASAL 8 MASA GARANSI Ayat 2"). Teks semula terisi lengkap dengan butir a./b./1./- sebagai baris menjorok (`AmendmentService::contractArticles`).
> - **Isian lebih sederhana:**
>   - Laksdan cukup memilih ayat; teks *Semula* tampil sebagai pratinjau baca-saja, dengan tombol "Koreksi teks semula" bila perlu.
>   - Kolom *Menjadi* sudah terisi teks semula, jadi tinggal diubah. Satu baris = satu butir; butir dimulai "a." / "1." / "-", dan spasi di depan membuatnya menjorok.
>   - Ada pratinjau "Tampilan di dokumen".
> - **Format dokumen rapi:**
>   - Pasal ditulis tebal kapital dan ayat ditambahkan.
>   - Teks Semula/Menjadi disusun sebagai tabel bernomor menjorok (`table.teks`), seperti di kontrak.
>   - PASAL 2 Penutup tidak terpotong halaman.
> - **Setiap halaman PDF** (`DocumentPdfRenderer::stampAmendmentPages`):
>   - logo di atas;
>   - footer miring "Amandemen {ke} {nomor} tanggal {tgl kontrak}" beserta nama pengadaan;
>   - kolom "Paraf Pihak 1 / Pihak 2".
> - `LAYOUT_VERSION` disertakan pada cache PDF agar PDF lama digambar ulang.
> - **Data demo:** kolom "Menjadi" kini berisi ayat yang sama dengan jangka waktu (hari kalender) diperpanjang 30 hari dan tanggal batasnya ikut diundur, bukan lagi satu kalimat yang tidak berhubungan dengan pasalnya (`DemoProcurementSeeder::extendedTerm`). Ringkasan amandemen di tab memakai tampilan bernomor yang sama dengan dokumen.
> - Template disinkron lewat migrasi `hand_amendments_to_laksdan`. Server yang sudah menjalankannya cukup menjalankan `php artisan templates:sync kontrak.amandemen`.

> **Menu Monitoring:** grup sidebar "Pengawasan" diganti menjadi **Monitoring**, berisi:
> - **Monitoring Pengadaan** (halaman lama);
> - **Monitoring Amandemen** (`/monitoring/amandemen`);
> - **Monitoring Delivery Order** (`/monitoring/delivery-order`).
>
> Keduanya memakai hak `menu.monitoring` dan cakupan data yang sama dengan Monitoring Pengadaan, dengan ringkasan status, filter, dan pencarian. **Test:** `ContractMonitoringTest`.

Amandemen punya **tab tersendiri** di detail pengadaan (tab *Amandemen*). Langkah checklist pelaksanaan "Amandemen" yang lama dinonaktifkan; centang lamanya tetap tersimpan sebagai histori.

**Siapa dan kapan**
- Diajukan oleh **pengusul / user**: pembuat usulan, pemegang hak Usulkan Pekerjaan di bidang yang sama, atau admin.
- Tombol **Ajukan Amandemen** muncul setelah dokumen kontrak (SPK, Surat Perjanjian, atau Surat Pesanan) dibuat, sampai pengadaan selesai. Tombol tidak muncul bila pengadaan Batal.
- Hanya satu amandemen boleh terbuka sekaligus. Amandemen bisa lebih dari sekali (Amandemen I, II, dst.).

**Isian pengusul**
| Dokumen (unggah PDF/JPG/PNG) | Isian |
|---|---|
| Notulen Rapat | tanggal notulen (dipakai di dokumen) |
| Daftar Hadir | — |
| Nota Dinas Amandemen | nomor dan tanggal nota dinas |
| Surat Permohonan Amandemen | nomor dan tanggal surat |

Isian lain:
- Nomor amandemen: otomatis dari format **Amd**, tetap bisa dikoreksi.
- Tanggal amandemen dan tanggal kontrak (default: tanggal kontrak dibuat).
- Daftar **perubahan pasal**: pasal/ayat, teks *Semula berbunyi*, dan teks *Menjadi*; bisa beberapa baris.

Amandemen baru bisa diajukan bila semua dokumen dan isian lengkap; yang masih kurang ditampilkan sebagai daftar.

**Alur persetujuan** (tidak lewat perencana / TL ICC)
1. Pengusul mengajukan. Saat itu dokumen keluaran dibuat otomatis, sehingga penyetuju membaca dokumen yang akan disepakati.
2. **TL** atasan pengusul menyetujui. Bila pengusul tidak punya TL, atau TL-nya Direksi Pekerjaan bidang itu, langkah ini dilewati.
3. **Asman** (Direksi Pekerjaan) bidang menyetujui.
4. **TL Pengadaan** memberi persetujuan akhir (hak baru `procurement.approve-amendment`, default TL Pengadaan) → status *Disetujui*.

Aturan tambahan:
- **Dikembalikan:** catatan wajib diisi. Pengusul memperbaiki lalu mengajukan ulang (revisi bertambah) dan dokumen dibuat ulang.
- **Penyetuju:** tidak ada yang menyetujui amandemennya sendiri, dan admin bisa mewakili.
- **Notifikasi:** dikirim ke penyetuju berikutnya; keputusan akhir dikirim ke pengusul dan PIC Pelaksana.
- **Riwayat Approval:** mencatat Amandemen Diajukan / Disetujui TL / Disetujui Asman / Disetujui TL Pengadaan / Dikembalikan.

**Dokumen keluaran**
- Template: `resources/document-templates/kontrak/amandemen.html` (manifest `kontrak.amandemen`, jenis dokumen `amandemen-kontrak`), mengikuti contoh Amandemen I Surat Perjanjian.
- Jenis kontrak menyesuaikan format: SURAT PERJANJIAN (PJ), SURAT PERINTAH KERJA (SPK), atau SURAT PESANAN (SPPL).
- Isi Pasal 1 *Perubahan Ketentuan* disusun dari baris perubahan. Teks pengguna di-escape.
- Dokumen tersimpan sebagai dokumen pengadaan (`procurement_documents.procurement_amendment_id`). Dokumen bisa dibuka di editor dan pratinjau yang sama, serta di-regenerate dengan data amandemennya.
- Dokumen tidak bisa dibuat dari tombol generate biasa.
- Placeholder baru tercantum di katalog template (awalan "Amandemen:").

**Penomoran**
- Format **Amd** (KDD054.Amd/612/UPKD/2026) ada di Data Master Format No Kontrak, dengan saklar *Untuk Nomor Amandemen*. Kode format amandemen tidak diubah menjadi huruf besar.
- Format amandemen tidak ditawarkan sebagai format kontrak pengadaan, dan validasi menolaknya.

**Teknis**
- Tabel `procurement_amendments`, `procurement_amendment_changes`, `procurement_amendment_files`. Berkas disimpan di disk privat `amendments/{id}` dan hanya bisa dibuka oleh yang berhak melihat pengadaan.
- Layanan `App\Services\AmendmentService`, controller `Procurements\AmendmentController`, rute `procurements.amendments.*`.
- Test: `AmendmentTest`.

### Penilaian Kinerja Penyedia — Output Sertifikat Akumulasi

Lembar **Akumulasi** pada detail penilaian dicetak sebagai **Sertifikat "LAPORAN KINERJA SUPPLIER"** (tombol **Cetak Sertifikat**), terpisah dari lembar penilai per-fungsi yang tetap memakai formulir internal `FORMULIR PENILAIAN KINERJA PENYEDIA BARANG DAN JASA`.

Ketentuan tampilan sertifikat:

- **Tata letak berbingkai** dengan hiasan sudut biru navy dan emas (kiri-atas & kanan-bawah) serta **watermark "PLN"** abu-abu samar di latar.
- Judul **LAPORAN KINERJA SUPPLIER**, diikuti "diberikan kepada" dan nama penyedia.
- **Tanpa nomor VO/nomor formulir** pada sertifikat.
- **Narasi**: "Hasil kinerja perusahaan terhadap surat perjanjian nomor *(nomor kontrak)*, tanggal *(tanggal kontrak)* tentang *(nama pekerjaan/pengadaan)*".
- **Tabel berbobot**: kolom Indikator, **Bobot** (persentase per aspek), Level [1-5] (rata-rata level tiap aspek antar penilai), dan Nilai (= Level × Bobot), ditutup baris **Total Nilai** (jumlah seluruh Nilai berbobot). Bobot tiap aspek dikelola sebagai data master pada **Aspek Penilaian** (field Bobot %), total bobot aspek aktif sebaiknya 100%. Aspek yang belum dinilai tampil "-" dan tidak menambah total.
- **Tanggal** diambil dari **tanggal BASTP** (fallback tanggal formulir).
- Ditandatangani oleh **Tim Pengadaan** (menggantikan "Kepala Divisi Supply Chain Management").
- **Tipografi ringkas** setara ukuran Word (± 9pt body, judul 15pt) dengan gaya korporat bersih, diusahakan muat dalam satu halaman A4. Margin diatur pada `@page` sehingga bila isi melebar ke halaman kedua, teksnya tetap berada di dalam margin kertas; ornamen sudut & watermark tetap full-bleed di setiap halaman.

#### Bagikan Sertifikat per Tahun (format chat WhatsApp)

- Di halaman daftar Penilaian Penyedia ada panel **Sertifikat Penilaian per Tahun**: pilih tahun (tahun formulir dibuat, sama dengan filter periode), lalu **Bagikan via WhatsApp** atau **Salin Pesan**.
- Pilihan isi PDF: **Semua penilaian** (lengkap dan belum lengkap) atau **Hanya yang lengkap** (setiap aspek di setiap lembar sudah dinilai, aturan yang sama dengan penanda "lengkap" pada folder mitra; scope `VendorAssessment::complete()`). Jumlah masing-masing tampil di pilihan, dan pesan chat menyebut isi yang dipilih. Bila belum ada yang lengkap, tombol bagikan disembunyikan.
- Pesan memakai format chat yang sama dengan "Kirim ke Pengadaan" (Yth Bapak/Ibu, tahun, jumlah sertifikat, Lembar : Akumulasi, tautan, Tim Pengadaan PT PLN Nusantara Power UP Kendari). WhatsApp dibuka tanpa nomor tujuan sehingga penerima dipilih sendiri.
- Tautan bertanda tangan (`signed`) `penilaian-penyedia/sertifikat-tahunan/{tahun}` (tambahan `?lengkap=1` untuk yang lengkap saja, ikut ditandatangani) (`vendor-assessments.download-yearly-certificates`) membuka **satu PDF berisi seluruh sertifikat tahun itu**, satu halaman per penilaian, urut nama mitra. Tautan dapat dibuka tanpa login; tautan yang diubah ditolak (403), tahun tanpa penilaian 404.

#### Folder per Mitra & Penanda Kelengkapan

- **Daftar = folder per mitra:** daftar Penilaian Penyedia tampil sebagai grid folder kecil, satu folder per mitra/penyedia, sama seperti Arsip Dokumen.
  - Nama yang sama dengan beda huruf besar/kecil atau spasi digabung (`LOWER(TRIM(vendor_name))`).
  - Tiap folder menampilkan jumlah penilaian dan penanda **Semua lengkap** (hijau) atau **x/y lengkap** (kuning).
  - Paginasi 30 folder. Bila halaman penuh, baris meregang sampai bawah layar. Mitra yang terakhir dinilai tampil paling depan.
  - Pencarian (pekerjaan/penyedia/nomor PO), Ekspor Excel, tombol Buat Formulir, dan panel Request Penilaian Vendor tetap ada.
- **Halaman folder mitra** `penilaian-penyedia/mitra?nama=` (`vendor-assessments.vendor`):
  - Kiri: daftar penilaian mitra itu (terbaru di atas) berisi pekerjaan, nomor kontrak/PO, tanggal, penanda **Lengkap** / **x/y aspek**, dan nilai akhir.
  - Kanan: **pratinjau PDF besar** dengan pilihan **Sertifikat (Akumulasi)** atau **Semua Lembar** (memakai rute cetak yang sudah ada), tombol Tab Baru, dan **Buka & Isi Nilai** ke halaman penilaian.
  - Judul memakai ejaan nama dari Data Master Mitra beserta kode rekanan dan direktur.
  - Tombol **Kembali ke Penilaian** membawa pencarian dan halaman sebelumnya.
- **Test:** `VendorAssessmentTest` (`test_the_list_tells_a_fully_scored_assessment_apart`, `test_assessments_are_filed_in_one_folder_per_vendor`, `test_an_unknown_vendor_folder_is_not_found`).

#### Daftar Pengadaan per Mitra & Label Dokumen Tervalidasi

- **Daftar Pengadaan = folder per mitra:** halaman `procurements` kini dibuka dengan grid folder per mitra, sama seperti halaman Monitoring.
  - Tiap folder menampilkan jumlah pengadaan dan penanda **x/y selesai**. Pengadaan tanpa mitra masuk folder **Belum Ada Mitra** (`?mitra=tanpa-mitra`), yang selalu tampil paling akhir.
  - Klik folder (`?mitra=`) untuk membuka tabel pengadaan mitra itu, dengan tombol **Semua Mitra** untuk kembali. Filter tetap berlaku di dalam folder.
  - Saat mengetik pencarian (tanpa folder terbuka), hasilnya langsung tampil sebagai tabel lintas semua folder.
  - Hak lihat tidak berubah: PIC hanya melihat folder dari pengadaan miliknya.
  - Logika folder dipindah ke trait `App\Concerns\GroupsByPartner`, dipakai `MonitoringController` dan `ProcurementController` (konstanta `NO_PARTNER` tetap bisa diakses lewat kedua controller). Prop `procurements` tetap dikirim.
  - Test: `ProcurementPartnerFoldersTest`.
- **Label dokumen tervalidasi:** di checklist semua tahapan dan tab Usulan:
  - "Unggah TTD", "Unggah dokumen/berkas", "Unggah Hasil TTD", dan "Unggah Dokumen" diganti menjadi **Unggah Dokumen Tervalidasi**.
  - "… bertanda tangan" / "… diunggah" diganti menjadi **… tervalidasi**.
  - Kolom Aksi tabel langkah dilebarkan (16.5rem), dan tombolnya membungkus teks agar tidak menutupi kolom Status.
- **Request Penilaian Vendor:** request yang sudah dibuat penilaiannya keluar dari daftar request dan cukup dilihat di folder mitranya.

#### Request Penilaian Vendor (tautan rincian tagihan)

Bagian **Request Penilaian Vendor** ada di halaman Penilaian Penyedia, di atas daftar formulir.

- **Tautan tetap:** tautannya satu dan tidak pernah berubah, yaitu `{APP_URL}/permintaan-penilaian`.
  - Tautan ini dicantumkan di kontrak lewat variabel template `{{tautan_penilaian_vendor}}`.
  - Di halaman Penilaian Penyedia tautan tampil beserta tombol **Salin Tautan** dan **Buka**.
  - **Salin Tautan** menyalin pesan siap kirim: "Semangat Pagi / Bapak/Ibu / Untuk request Penilaian Vendor mohon agar dibantu mengisi rincian tagihan pada link berikut :" diikuti tautannya, lalu "Terima Kasih".
- **Ikon situs:** `public/favicon.ico`, `favicon.svg`, dan `apple-touch-icon.png` (dulu logo Laravel, yang tampil di pratinjau tautan WhatsApp) diganti logo PLN dari `public/logo/icon.png`.
  - Vendor cukup mengklik tautan, tidak perlu akun.
  - Setiap kiriman menjadi satu request baru, dan tautan tetap bisa dipakai vendor berikutnya. Setelah mengirim, vendor melihat layar "terkirim" dengan tombol **Isi Request Lain**.
  - Batas kiriman 10 per menit per IP.
- **Pengisian oleh vendor / pelaksana:** semua isian wajib, kecuali No. HP/WhatsApp pengisi yang opsional:
  - Pekerjaan
  - Pelaksana
  - No Kontrak/DO
  - Tgl. Kontrak
  - Termin
  - Nilai tagihan
  - No BASTP
  - Tgl BASTP
  - Denda (Ada / Tidak ada)
  - Nama pengisi
- **Tampilan request:** rincian yang masuk tampil sebagai **Request baru**, lengkap dengan isiannya. Tombol **Buat Penilaian** membuka formulir penilaian yang sudah terisi:
  - Pekerjaan → Project
  - Pelaksana → Penyedia
  - No Kontrak/DO → No Kontrak
  - Tgl. Kontrak → Tanggal Kontrak
  - Tgl BASTP → Tanggal BASTP
  - Denda → Denda
  - Termin, Nilai tagihan, No BASTP dan nama pengisi → Catatan internal (tidak tercetak)
- **Setelah penilaian dibuat:** request otomatis keluar dari daftar Request Penilaian Vendor dan penilaiannya ada di folder mitranya (datanya tetap tersimpan, tertaut ke penilaian lewat `vendor_assessment_id`). Daftar hanya berisi request yang menunggu diproses. Request yang salah atau ganda bisa dihapus dari daftar.
- **Tanpa request:** pembuatan formulir penilaian berjalan seperti sebelumnya.
- **Data:** tabel `vendor_assessment_requests`, model `VendorAssessmentRequest` (`formUrl()` memberi tautan tetap). Controller admin `VendorAssessmentRequestController` (hapus), controller publik `AssessmentRequestFormController`. Halaman publik: `assessment-signing/request`.

### Peran Anggaran & Perencanaan Anggaran (PRK)

- **Peran baru:** `UserRole::Anggaran` (`anggaran`).
- **Akun:**
  - Haskar Udin (`haskar.udin@upkendari.go.id`), jabatan Staf Anggaran.
  - Kata sandi awal `password`; ganti setelah login.
  - Dibuat oleh migrasi `2026_11_12_032427_create_anggaran_account_for_haskar_udin`, hanya bila email itu belum ada.
- **Menu "Perencanaan Anggaran"** (`/perencanaan-anggaran`, `BudgetPlanController`, halaman `budget-plans/index.tsx`).
  - Kolom per baris:
    - PRK Induk
    - Bidang (Direksi Pekerjaan)
    - Deskripsi PRK Induk
    - Deskripsi Sub Program
    - Rencana AI / Nilai RAB
    - Rencana AKI
    - No WO
    - No PR
  - Tersedia ringkasan jumlah PRK, total AI, dan total AKI, serta filter bidang dan pencarian.
  - Tabel `budget_plans` dibuat oleh migrasi `2026_11_12_032424_create_budget_plans_table`.
- **Hak akses** (bisa diubah di Hak Akses):
  - `budget-plans.manage` (tambah, ubah, hapus): default untuk peran Anggaran.
  - `menu.budget-plans` (lihat): default untuk Anggaran, TL Pengadaan, dan TL ICC.
- **Usulan Pekerjaan / Buat Perencanaan:**
  - Bila bagian Anggaran sudah menyediakan PRK untuk bidang yang dipilih, Nomor PRK berubah menjadi daftar pilihan (`PrkPicker`; data dari `options.budgetPlans`).
  - Memilih PRK ikut mengisi Nomor WO dan Nomor PR dari baris anggarannya.
  - Bila bidang itu belum punya PRK, Nomor PRK tetap diketik seperti sebelumnya.
  - Nomor PRK pengadaan lama tetap tampil.
- **Pemberian hak di database yang sudah berjalan:**
  - Migrasi `2026_11_12_034046_grant_budget_plan_permissions` mengisi `role_permissions` untuk kedua hak tersebut.
  - Tanpa migrasi ini, menu Perencanaan Anggaran tidak muncul untuk peran Anggaran di production.
- **Test:** `BudgetPlanTest`.

### Perencanaan Anggaran Lengkap, Isi Otomatis Usulan, Ekspor Excel

- **Isian akun Anggaran mengikuti lembar Excel UPKD.** Kolom baru di `budget_plans` (migrasi `2026_11_12_034536_add_contract_and_payment_columns_to_budget_plans_table`); semuanya opsional:
  - **Program:** Distrik
  - **Kontrak:**
    - PO Stock / Non Stock
    - No PO Ellipse / Surat Penunjukan / DO / Surkes UMRO
    - Alokasi PJB2 / Unit
    - Item PO Ellipse
    - Supplier
    - Tanggal PO
    - Nilai PO
    - Tanggal Levering
    - Keterangan Progres Kontrak
  - **Fisik / BA:** Keterangan Progres Fisik / BA
  - **Pembayaran:**
    - Nilai Invoice
    - Nomor Invoice
    - Tanggal Bayar (boleh lebih dari satu)
    - Nomor Bukti Bayar
    - Keterangan Progres Bayar
- **Halaman:**
  - Tabel lebar dengan pita grup Program / Kontrak / Fisik-BA / Pembayaran, serta baris total AI, AKI, PO, dan invoice.
  - Form dibagi per bagian.
  - Nilai rupiah yang dibiarkan 0 disimpan kosong.
- **Usulan Pekerjaan:** memilih Nomor PRK ikut mengisi:
  - nama pekerjaan (bila masih kosong), dari Deskripsi PRK Induk dan Sub Program;
  - nilai HPE (bila masih 0), dari Rencana AI / Nilai RAB;
  - Nomor WO dan Nomor PR.

  Semuanya masih bisa diubah. Pengusul hanya melihat data program; kolom kontrak dan pembayaran hanya untuk Anggaran.
- **Ekspor Excel:**
  - Tombol "Unduh Excel" (`/perencanaan-anggaran/excel`, `BudgetPlanController::export`, `App\Support\BudgetPlanExport`, OpenSpout).
  - Isi berkas:
    - sheet "UPKD" dengan catatan "*) dalam Rupiah penuh";
    - pita grup berwarna dan judul kolom seperti lembar asli;
    - angka berformat ribuan;
    - kolom Bidang di akhir;
    - baris TOTAL.
  - Ekspor mengikuti filter dan pencarian yang sedang aktif.
- **Test:** `BudgetPlanTest`, mencakup kolom baru, pilihan yang tidak dikenal, isi berkas Excel, dan hak unduh.

### Pagu Anggaran Bulanan (dipakai Cash Card dan Pengadaan)

- **Bagian atas halaman Perencanaan Anggaran**, panel *Pagu Anggaran Bulanan* (komponen `resources/js/components/monthly-budget.tsx`):
  - Pilihan tahun, lalu tabel 12 bulan berisi **Pagu**, **Cash Card Selesai**, **Pengadaan Lunas**, **Total Terpakai**, **Sisa Anggaran**, dan **Serapan (%)**, dengan baris **Total {tahun}**.
  - Kartu kecil akumulasi tahunan: Pagu, Terpakai, Sisa Anggaran tahun itu, dan Sisa bulan berjalan. Kartu ikut berubah saat angka sedang diketik.
- **Siapa yang mengisi:** **hanya peran Anggaran** (akun Haskar Udin), lewat tombol **Simpan Pagu**.
  - Pemeriksaannya memakai `MonthlyBudget::isKeptBy()`, di controller dan di prop `canManageBudget`.
  - Administrator pun hanya melihat, walau tetap bisa mengelola baris PRK.
  - Pemegang `menu.budget-plans` lainnya hanya melihat.
- **Cara menghitung** (`MonthlyBudget::summary()`):
  - Terpakai per bulan = nilai cash card berstatus *Selesai* pada periode bulan itu + nilai pengadaan yang **pembayarannya lunas** (`payment_completed_at`) pada bulan itu.
  - Nilai pengadaan = nilai setelah negosiasi, atau HPE bila belum ada.
  - Sisa per bulan = pagu − terpakai. Sisa per tahun = jumlah pagu 12 bulan − jumlah terpakai.
- **Data:**
  - Tabel `monthly_budgets` (`year`, `month`, `pagu_value`, `updated_by`; unik per tahun+bulan), dibuat oleh migrasi `2026_12_06_192833_create_monthly_budgets_table`.
  - Bulan yang dikosongkan bernilai 0.
- **Rute:** `PUT /perencanaan-anggaran/pagu-bulanan` (`budget-plans.monthly-budget`, `MonthlyBudgetController@update`). Rute ini memakai middleware `can:budget-plans.manage`, ditambah pemeriksaan peran Anggaran. Tahun yang tampil dipilih lewat parameter `tahun_pagu` di halaman Perencanaan Anggaran.
- **Test:** `MonthlyBudgetTest`, mencakup:
  - simpan dan ubah pagu;
  - validasi;
  - hak akses (hanya Anggaran; Administrator, Keuangan, TL Pengadaan, Manager UL, dan Pengusul UL ditolak);
  - hanya cash card Selesai yang mengurangi pagu, termasuk pagu minus dan cash card lama tanpa periode;
  - pengadaan lunas mengurangi pagu pada bulan pelunasannya, dengan nilai setelah nego atau HPE, sedangkan yang belum lunas tidak;
  - nilai kembali ke sisa bila cash card dikembalikan;
  - tampilan di Perencanaan Anggaran dan Cash Card.

### Request COA & Aktivasi COA (Staf/TL & Keuangan)

Modul **Request COA** (`/request-coa`, menu **Pengadaan → Request COA**) menyediakan alur pengajuan, perbaikan, aktivasi, dan sinkronisasi nomor COA ke form Usulan Pekerjaan:

- **Hak Akses (dapat diatur di Administrasi → Hak Akses):**
  - `coa.request` (*Ajukan request COA*): bawaan `Pengusul` (Staf & TL bidang), `Direksi Pekerjaan`, `TL Pengadaan`, `TL ICC`.
  - `coa.manage` (*Edit & aktivasi COA (Keuangan)*): bawaan `Keuangan`.
  - `menu.coa-requests` (*Menu Request COA*): bawaan seluruh peran di atas + Administrator.
- **Form Penyusunan COA (8 Segmen):**
  - Seluruh pilihan dropdown dibaca dinamis dari **Data Master → Segmen COA** (`coa_segment_options` aktif).
  - **Segment 2 (District)** otomatis terisi `KD — UPDK KENDARI`.
  - **Output Kode COA** tersusun otomatis secara *real-time* dari penggabungan berurutan `Segment 1 + Segment 2 + Segment 3 + Segment 4 + Segment 5 + Segment 6 + Segment 7 + Expense Element` tanpa pemisah (contoh: `AKD213720002320F102/JBJSLN`, `CKD192820013822F104/JBJSTK`).
- **Aksi Pengusul (Staf & TL):**
  - **Simpan** — menyimpan sebagai `Draft` (masih dapat diubah/dihapus sendiri sebelum diajukan).
  - **Request Aktivasi** — mengirim usulan ke antrean **Keuangan** (status `Menunggu Aktivasi`) dan mengirim notifikasi ke akun Keuangan aktif.
  - **Batalkan Request** — membatalkan pengajuan (`POST /request-coa/{coaRequest}/batalkan`) selama belum diaktifkan bagian Keuangan; request ditarik dari antrean Keuangan dan dikembalikan ke status `Draft`.
- **Aksi Bagian Keuangan:**
  - Menerima **seluruh** usulan COA berstatus `Menunggu Aktivasi` maupun `Aktif` dari seluruh bidang, sekaligus melihat antrean pada kartu **Perlu Tindakan Anda → Request COA Menunggu Aktivasi** di Dashboard.
  - **Edit / Perbaikan Langsung:** Keuangan dapat mengubah isian segmen mana pun, keterangan/catatan, maupun menyesuaikan kode COA final secara langsung, lalu memilih **Simpan Perubahan** atau **Simpan & Aktivasi**.
  - **Aktivasi:** mengaktifkan kode COA (`status = aktif`), mencatat `activated_by` & `activated_at`, serta mengirim notifikasi ke pengusul.
- **Sinkronisasi ke Usulan Pekerjaan:**
  - Kolom **Nomor COA** pada form **Usulkan Pekerjaan** / **Buat Perencanaan Pengadaan** (`ProcurementForm`) berupa input teks/multi-baris **tanpa dropdown pilih**; saat pengguna memasukkan nomor COA yang berstatus **Aktif** (tanpa membedakan huruf besar/kecil), sistem otomatis menarik dan menampilkan informasi COA tersebut di bawah kolom input (status COA Aktif, jumlah pemakaian, keperluan/deskripsi, rincian segmen, bidang, serta aktivator Keuangan) sambil tetap mengizinkan input manual untuk nomor COA lama.
- **Pemakaian COA per pekerjaan (`App\Support\CoaUsage`):**
  - Setiap kode COA menampilkan berapa kali dipakai di usulan/pengadaan (kolom **Dipakai** di tabel Request COA, terlihat oleh Pengusul/TL maupun Keuangan). Tombol **Detail** menampilkan daftar pekerjaan yang memakainya (nomor + nama, maks. 20, sisanya "dan N lainnya").
  - Pencocokan per entri utuh pada kolom **Nomor COA** pengadaan (daftar dipisah koma), tanpa membedakan huruf besar/kecil; kode yang hanya mirip (mis. berakhiran lain) tidak dihitung.
  - Panel informasi otomatis COA aktif di bawah kolom **Nomor COA** pada form usulan ikut menampilkan jumlah pemakaian (`dipakai N×`).
- **Sinkronisasi saat Keuangan mengoreksi kode COA aktif:** bila kode COA yang sudah **Aktif** diubah, kode lama pada Nomor COA seluruh usulan/pengadaan yang memakainya ikut diganti dengan kode baru (nomor COA lain di daftar tetap). Penggantian dilewati bila masih ada request COA aktif lain dengan kode lama. Pesan sukses menyebut jumlah usulan/pengadaan yang diperbarui.
- **Alur Pengusul/TL → Keuangan (diuji):** request aktivasi dari Pengusul (Staf/TL bidang), Direksi Pekerjaan, TL Pengadaan, dan TL ICC masuk ke antrean Keuangan (halaman Request COA dan Dashboard *Perlu Tindakan Anda*), lalu Keuangan dapat mengaktifkannya.
- **File terkait:** migrasi `create_coa_segment_options_table` & `create_coa_requests_table`, enum `CoaSegment` & `CoaRequestStatus`, `App\Support\CoaCatalog`, model `CoaSegmentOption` & `CoaRequest`, `CoaRequestController`, `CoaRequestNotification`, `resources/js/pages/coa-requests/index.tsx`, `resources/js/pages/master-data/coa-segments.tsx`.
- **Test:** `CoaRequestTest`, `CoaUsageTest`.

### Mode Pemeliharaan (Administrator)

Administrator dapat menutup aplikasi sementara saat pemeliharaan, lewat menu **Administrasi → Mode Pemeliharaan** (`/pemeliharaan`, khusus Administrator).

**Pengaturan:**
- Sakelar aktif/nonaktif.
- **Pesan** yang tampil di halaman login (kosong = pesan bawaan).
- **Perkiraan selesai**, hanya sebagai informasi; mode tetap aktif sampai dimatikan.
- Ada pratinjau tampilan login, serta catatan siapa yang terakhir mengubah dan kapan.

**Saat aktif:**
- **Halaman login** menampilkan kotak "Aplikasi Sedang dalam Pemeliharaan" beserta pesan, perkiraan selesai, dan keterangan "Untuk sementara hanya Administrator yang dapat masuk". Formulir login tetap ada agar Administrator bisa masuk.
- **Hanya Administrator yang dapat masuk.** Email lain (termasuk yang tidak terdaftar) ditolak sebelum kata sandi diperiksa, dengan pesan yang sama.
- **Pengguna lain yang sedang masuk** dikeluarkan saat membuka halaman berikutnya, dengan pesan di halaman login. Permintaan latar (JSON, mis. notifikasi) dijawab 503.
- **Halaman publik** (Beranda, Monitoring Publik, formulir dan tanda tangan vendor) dialihkan ke halaman login.
- **Administrator tetap bekerja seperti biasa**, termasuk saat **Pindah Akun**. Setiap halaman menampilkan pita kuning "Mode pemeliharaan aktif" dengan tautan ke pengaturannya.

**Teknis:**
- Disimpan di database (tabel `app_settings`, kunci `maintenance`), bukan di cache, sehingga tidak hilang oleh `php artisan optimize:clear`.
- Tidak memakai `php artisan down` (yang juga mengunci Administrator).
- Kode: `App\Support\MaintenanceMode`, middleware `BlockDuringMaintenance` (grup web, setelah `HandleInertiaRequests`), `MaintenanceController`, halaman `pages/maintenance/edit.tsx`, komponen `maintenance-banner.tsx`, prop `maintenance` di halaman login.
- Migrasi: `create_app_settings_table`.
- **Test:** `MaintenanceModeTest`.

### Data Demo

`DemoProcurementSeeder` (tidak termasuk `DatabaseSeeder`) membuat **72 pengadaan dummy** yang menempuh alur sebenarnya dari usulan staf sampai pembayaran. Setiap langkah dicatat dengan waktu mundur di Riwayat Approval.

| Posisi | Jumlah |
|---|---|
| Usulan menunggu TL / menunggu Asman / dikembalikan | 5 / 5 / 3 |
| Usulan disetujui, perlu penunjukan PIC Perencana (TL ICC) | 4 |
| Penyusunan perencanaan / menunggu approval ICC / dikembalikan ICC | 8 / 6 / 4 |
| Perencanaan disetujui, perlu penunjukan PIC Pelaksana (TL Pengadaan) | 2 |
| Pelaksanaan / siap diajukan / menunggu approval TL Pengadaan / dikembalikan TL Pengadaan | 8 / 2 / 3 / 1 |
| Di Keuangan (Penyerahan & Pembayaran sebagian dicentang) / lunas & selesai | 8 / 10 |
| Batal | 3 |

- **Pengusul:** akun Pengusul dari `DivisionUserSeeder`, bergiliran. Usulan melewati TL timnya, lalu Asman bidangnya.
- **Penomoran:** usulan memakai nomor `USL/…`. Setelah format kontrak diisi, nomornya menjadi nomor kontrak (SPK, PJ, atau SPPL).
- **Format kontrak:** bergiliran antara SPK Barang, SPK Jasa, PJ Barang, SPPL, dan PJ Jasa, lengkap dengan metode, jenis kontrak, mitra, rekening, jangka waktu, garansi, dan nilai nego.
- **Dokumen:** TOR, Nota Dinas Usulan, RKS, HPE, UPB, serta dokumen kontrak (SPK, Surat Perjanjian, atau Lampiran SP) dibuat dari template. Karena kontraknya dibuat, syarat Penyerahan dan Pembayaran terbaca dari kontrak itu.
- **Penyetuju perencanaan:** TL ICC menunjuk PIC Perencana dan menyetujui perencanaan; TL Pengadaan menunjuk PIC Pelaksana dan menyetujui pelaksanaan. Bila akun salah satunya tidak ada, Administrator yang mengisinya.
- **Penanda:** semua data demo memakai catatan "Data demo (DemoProcurementSeeder)." Menjalankan ulang seeder menghapus data demo sebelumnya (hanya yang bertanda itu), lalu membuat ulang.
- **Menjalankan:** `php artisan db:seed --class=DemoProcurementSeeder`, setelah `php artisan migrate --seed`. Test: `DemoProcurementSeederTest`.

### Presentasi Alur Aplikasi

> **Versi terbaru (3 Desember 2026):** `presentasi/SIM-SCM-UP-Kendari.pptx` (dapat diedit) dan `presentasi/SIM-SCM-UP-Kendari.pdf`, 15 slide 16:9, latar korporat-teknologi navy. Pembuka menyebut **Aplikasi SCM (Supply Chain Management) UP Kendari** dengan logo SIM-SCM (`app-logo-clean.png`, `app-logo-mark.png`), logo PLN (`logo.png`), dan logo vendor pelaksana (`vendor.png`) di setiap slide. Isi: Cover, Apa itu SIM-SCM, Peta alur end-to-end (6 langkah + status progres + 4 proses pendukung), Peran, Tahap 1 Usulan, Tahap 2 Perencanaan, Tahap 3 Pelaksanaan SPK/PJ (12 langkah), SPK/PJ vs SPPL, Tahap 4–5 Penyerahan & Pembayaran, Alur seragam Amandemen & DO (7 langkah), Request & Aktivasi COA, Dokumen, Monitoring & Penilaian Penyedia, Data Master & Hak Akses, Penutup. Disusun dengan layout (master) dan tema bernama sehingga warna/huruf dapat diubah di PowerPoint; tiap slide memiliki catatan pembicara. Versi lama (`Sistem-Pengadaan-Kendari.*`) tetap disimpan.

- **Berkas:** `presentasi/Sistem-Pengadaan-Kendari.pptx` (dapat diedit) dan `presentasi/Sistem-Pengadaan-Kendari.pdf` (distribusi), 13 slide 16:9.
- **Isi:** Cover, Gambaran Umum, Alur Utama (5 tahap), Aktor & Tanggung Jawab, Usulan, Perencanaan, Pelaksanaan, Percabangan SPK/PJ vs SPPL, Penyerahan, Pembayaran, Amandemen dan DO (proses pendukung, bukan tahap 6–7), Ringkasan.
- **Header tiap slide:** logo vendor `public/logo/vendor.png` di kiri dan logo PLN `public/logo/logo.png` di kanan, keduanya dengan rasio asli (tinggi 0,5") di atas pita navy.
- **Dasar alur:** dokumen ini, dicocokkan dengan hak bawaan di kode (`Permission::defaultRoles`): penunjuk PIC Perencana bawaan = TL ICC; Pembayaran Lunas hanya bila semua item wajib Keuangan (Penyerahan dan Pembayaran) selesai (`ProcurementPolicy::completePayment`).
- **Ditandai "perlu dikonfirmasi":** Surat Pesanan sebagai tahapan checklist SPPL (belum menjadi item checklist aktif) dan penunjuk PIC Perencana (dokumen menyebut TL Pengadaan, kode TL ICC).
- **Cara membuat ulang:** skrip pptxgenjs; PDF diekspor lewat PowerPoint (Save As PDF).

---

## 9. Panduan Desain & UI

### Panduan Tema & Gaya Visual (Corporate Premium)

Aplikasi ini digunakan oleh manajemen dan staf PLN Nusantara Power di lingkungan kerja formal, sehingga tampilan harus terasa **terpercaya, rapi, dan matang** — selevel dengan sistem enterprise/ERP korporat, bukan landing page startup atau template AI generik.

#### Prinsip Utama

- **Serius, bukan playful.** Hindari ilustrasi kartun, emoji sebagai ikon fungsional, warna-warni cerah tanpa makna, atau animasi berlebihan.
- **Identitas korporat kuat.** Palet ditetapkan **biru muda dan putih** selaras logo PLN: putih sebagai warna dasar, satu aksen biru PLN yang konsisten untuk elemen penting (tombol utama, status aktif, highlight data, navigasi). **Kuning pisang** (kuning logo PLN) dipakai sangat terbatas — hanya sebagai penanda status "berjalan" — bukan sebagai warna dominan.
- **Tema tunggal, tidak dapat diubah.** Aplikasi dikunci pada satu tema terang biru-putih di seluruh halaman. Fitur pengaturan tampilan (appearance) dan mode gelap dinonaktifkan agar tampilan seragam di semua perangkat.
- **Hierarki visual jelas.** Data penting (nilai HPE, status progres, deadline) ditonjolkan lewat ukuran, bobot font, dan warna — bukan lewat dekorasi.
- **Densitas informasi tinggi tapi rapi.** Karena ini aplikasi kerja (bukan marketing page), gunakan tabel, grid data, dan card yang padat informasi namun tetap punya spacing dan alignment presisi, bukan padat berantakan.
- **Konsistensi komponen.** Satu jenis tombol, satu gaya badge status, satu gaya card di seluruh aplikasi — hindari campur-campur gaya antar halaman.

#### Yang Harus Dihindari (ciri khas "AI-generated" generik)

- Gradien warna ungu-ke-biru atau pink-ke-oranye sebagai background utama.
- Ikon emoji (📊 📁 ✅) sebagai pengganti ikon UI — gunakan icon set profesional (mis. line-icon set seperti Lucide/Feather) dengan gaya konsisten.
- Card dengan shadow tebal melayang tanpa border, terkesan "mengambang" berlebihan.
- Font default sans-serif generik tanpa hierarki (semua teks terlihat sama beratnya).
- Layout simetris sempurna dengan whitespace berlebihan yang membuat aplikasi kerja terasa kosong/tidak padat informasi.
- Badge/status berwarna neon atau pastel yang tidak korporat.

#### Tipografi

- Font utama: sans-serif profesional dengan karakter tegas dan mudah dibaca dalam tabel data (mis. Inter, IBM Plex Sans, Söhne, atau setara).
- Hierarki jelas: judul halaman (bold, ukuran besar), label section (medium, uppercase-tracking tipis untuk kesan formal), body text (regular), angka/data penting (semi-bold, tabular numerals agar rapi di tabel).

#### Palet Warna (ditetapkan — biru muda & putih PLN)

Palet ini sudah tetap dan diterapkan di seluruh halaman melalui `resources/css/app.css`. Tema tunggal (light), tanpa mode gelap.

- **Base:** putih untuk kartu/permukaan, biru-putih sangat terang untuk background halaman, biru keabuan gelap untuk teks utama (bukan hitam pekat penuh).
- **Aksen Korporat:** satu warna **biru muda PLN** yang jelas untuk tombol utama, tautan, highlight data, dan elemen navigasi aktif (teks putih di atasnya).
- **Navigasi:** sidebar tetap berwarna biru PLN dengan teks putih, menjadi jangkar visual di setiap halaman.
- **Kuning pisang (logo PLN):** dipakai sangat terbatas — hanya pada badge status "berjalan" — sebagai sentuhan identitas, bukan warna utama.
- **Warna Status (Status Progres):** mengikuti kategori status. Abu-abu untuk tahap usulan (pending), merah gelap untuk Batal, kuning pisang untuk proses berjalan (Inisiasi Rendan sampai Terkontrak), dan hijau tua untuk Selesai.
- Hindari warna neon, pastel childish, atau kombinasi lebih dari 2 warna aksen sekaligus dalam satu tampilan.

#### Layout & Komponen

- **Navigasi:** sidebar tetap (fixed) di kiri untuk menu utama, header atas berisi identitas pengguna/notifikasi — pola umum aplikasi enterprise/ERP.
- **Dashboard:** kombinasi kartu ringkasan (angka besar + label kecil) di bagian atas, diikuti tabel/list detail di bawahnya — bukan grafik dekoratif tanpa fungsi.
- **Tabel data** (Daftar Pengadaan, Monitoring, dsb.): baris rapi dengan garis pemisah tipis, kolom status memakai badge warna sesuai kategori di atas, dapat di-sort dan difilter.
- **Form input** (termasuk Form Input Awal Pengadaan): label di atas field, spacing konsisten, validasi jelas dengan warna merah gelap untuk error — bukan merah terang.
- **Aksen dekoratif seminimal mungkin.** Setiap elemen visual harus punya fungsi (menunjukkan status, hierarki, atau navigasi), bukan sekadar hiasan.
- **Teks pengantar halaman ringkas.** Hindari paragraf penjelasan panjang berlapis di bawah judul halaman (`PageHeader`) atau catatan kecil bertele-tele di dalam kartu; cukup satu frasa/kalimat singkat atau hilangkan deskripsi bila judul halaman sudah jelas.
- **Tab tahapan pita panah (`StageStepper`).** Saat tab tahapan diklik (`selected`) maupun diarahkan kursor (`:hover`), seluruh bentuk panah berubah menjadi satu warna solid dengan transisi halus (`duration-300 ease-out`) tanpa garis putih tipis di bawah.
- **Dialog konfirmasi seragam (`ConfirmDialogHost` / `confirmAction`).** Seluruh tindakan destruktif maupun konfirmasi penting memakai modal konfirmasi korporat terpusat (bukan popup bawaan browser seperti `window.confirm`, `window.alert`, atau `window.prompt`), dengan strip aksen atas (`destructive` / `primary`), ikon Lucide terbingkai, micro-label `.section-label`, deskripsi singkat, dan footer abu-abu lembut dengan tombol **Batal** serta tombol aksi semantik.

#### Referensi Kelas Tampilan

Tampilan yang dituju setara dengan aplikasi internal korporat/BUMN kelas enterprise (mis. sistem ERP, dashboard keuangan korporat, portal internal perusahaan besar) — rapi, presisi, dan "mahal" secara visual tanpa terlihat ramai atau seperti template gratis.

### Panduan Sistem Desain (DESIGN.md)

`DESIGN.md` di root proyek berisi panduan gaya komponen aplikasi agar bisa dipakai ulang di aplikasi lain:

- prinsip desain;
- tipografi;
- palet warna (dasar, status, grafik);
- radius, border, dan shadow;
- token CSS lengkap, disalin langsung dari `resources/css/app.css`;
- resep class Tailwind untuk tombol, field, select, tabs, tabel, badge, StatusBadge, PageHeader, Panel, StatCard, KPI card, tile tugas, notice, empty state, filter, paginasi, timeline, pipeline, grafik SVG, layout, dan aksesibilitas;
- daftar periksa untuk aplikasi baru.

Bila token atau komponen inti berubah, perbarui juga `DESIGN.md`.

---

## 10. Teknologi & Deployment

- Stack dan konvensi mengikuti `CLAUDE.md` (Laravel 13, PHP 8.4, Inertia v3 + React 19, Tailwind CSS v4, Wayfinder, Fortify, PHPUnit 12, Pint, Larastan, Laravel Reverb untuk notifikasi realtime).
- Pedoman tampilan: `DESIGN.md`.

### Langkah Deployment ke Production

1. Lokal: `npm run build`, lalu commit dan push (termasuk `public/build`).
2. Server: **backup database terlebih dahulu**.
3. Server: `git pull`
4. Server: `php artisan migrate --force`
5. Server: `php artisan optimize:clear`

---

## 11. Riwayat Perubahan & Penyempurnaan

Catatan revisi dalam urutan waktu. Bagian yang menjadi spesifikasi inti sudah dipindah ke bab 1–10; bagian di bawah ini menjelaskan alasan dan detail tiap penyempurnaan.

### Fitur Tambahan & Penyempurnaan Terkini

#### 1. Fitur Preview Dokumen pada Checklist Perencanaan & Pelaksanaan
- Setiap dokumen yang diunggah pada tabel checklist perencanaan maupun pelaksanaan kini dilengkapi tombol **Preview** (ikon mata `Eye`) di sebelah tombol Unduh dan Hapus.
- Tombol Preview memunculkan modal dialog responsif yang menampilkan dokumen secara langsung di dalam browser (menggunakan `iframe` untuk berkas PDF dan tag `img` untuk berkas PNG/JPG), sehingga pengguna tidak perlu mengunduh file untuk memeriksa kelengkapan dokumen.

#### 2. Standarisasi Logo Perusahaan pada Dokumen
- Seluruh template dokumen (Nota Dinas Usulan, TOR, UPB, RKS, SPK, BA Negosiasi, Surat Pesanan, Lampiran SP Barang dan Jasa) menggunakan logo korporat resmi PLN yang bersumber dari `public/logo/sidebar-logo.png`.
- Mendukung embedding gambar base64 otomatis pada render DOMPDF/HTML untuk memastikan logo selalu tampil sempurna baik di lingkungan lokal maupun server production tanpa terhalang konfigurasi allow-url-fopen atau path asset.

#### 3. Penataan Form Usulan Pekerjaan & Nota Dinas
- Urutan inputan Usulan Pekerjaan disusun simetris dan rapi:
  1. No. PRK & No. COA
  2. No. PR & No. WO
  3. No. Nodis Usulan & Tgl. Nodis Usulan (`proposal_memo_date`)
  4. No. Nodis Manager & Tgl. Nodis Manager (`icc_memo_date`)
  5. Nilai Sebelum Nego & Nilai Setelah Nego
  6. Status Progres
- Inputan terpisah "Nota Dinas ke Manager" dihapus, dan field Nota Dinas ICC digantikan menjadi "Nota Dinas ke Manager" dengan penambahan inputan tanggal resmi.

#### 4. Penataan Role & Kemampuan Approval PIC sebagai TL
- Tidak ada penambahan akun dummy baru untuk Team Leader; akun pengguna tetap akun pegawai riil (PIC Perencana, PIC Pelaksana, dan Administrator).
- Akun PIC Perencana (misal: Bastial) dapat diberikan peran sebagai **Team Leader ICC** atau diberikan hak akses approval perencanaan (`procurement.review-planning`) oleh Super Admin.
- Ketika PIC bertindak sebagai perencana dan juga memiliki hak/peran TL ICC, setelah mengajukan perencanaan (**Ajukan Persetujuan**), tombol **Setujui** dan **Tolak** langsung muncul di halaman detail sehingga dapat langsung menyetujui pengadaan tersebut.
- PIC Pelaksana yang diberikan peran **Team Leader Pengadaan** (atau hak `procurement.complete`) dapat langsung menandai pengadaan selesai, menunjuk PIC, serta membuat pengadaan baru.
- Pilihan dropdown penunjukan PIC Perencana secara otomatis menyertakan akun berstatus `pic_perencana` dan `team_leader_icc`, sementara PIC Pelaksana menyertakan akun `pic_pelaksana` dan `team_leader_pengadaan`.

#### 5. Penyesuaian Dokumen Template PO / Surat Pesanan & Data Master Manager Unit
- **Perbaikan Garis Kolom Tanda Tangan**: Garis kolom tabel tanda tangan pada template Surat Pesanan dan Purchase Order (PO) diperbaiki dengan border penutup utuh atas-bawah-kiri-kanan (`border: 1px solid #000; border-top: 1px solid #000; margin-top: 0; margin-bottom: 0;`), sehingga garis kolom tidak terputus atau terbuka di bagian atas.
- **Penandatangan Manager**: Pihak penandatangan di sisi kanan dokumen Surat Pesanan ditetapkan sebagai **Manager** (`PT PLN NUSANTARA POWER UP KENDARI - MANAGER`), dan nama Manager diambil secara dinamis dari **Data Master → Manager Unit** (`{{nama_manager}}`).
- **Data Master Manager Unit**: Disediakan menu **Data Master → Manager Unit** (`unit-managers`) untuk mengelola daftar nama dan jabatan Manager UP Kendari yang aktif.
- **Otomatisasi Nomor & Tanggal Nota Dinas**: Pada template Surat Pesanan, bagian `1. NOTA DINAS` kini memanggil nomor (`{{nomor_nota_dinas_manager}}`) dan tanggal nota dinas (`{{tanggal_nota_dinas_manager}}`) secara dinamis dari form Usulan Pekerjaan.
- **Inputan Nomor & Tanggal Surat Penawaran**: Ditambahkan field **No. Surat Penawaran** (`quotation_number`) dan **Tgl. Surat Penawaran** (`quotation_date`) pada Edit Identitas Pengadaan (bagian Usulan Pekerjaan), yang langsung terhubung ke bagian `2. SURAT PENAWARAN` pada template Surat Pesanan (`{{nomor_surat_penawaran}}` dan `{{tanggal_surat_penawaran}}`).

#### 6. Penyederhanaan Halaman Edit Dokumen
- Bagian daftar kartu **Data yang Terpanggil** di bagian bawah editor dokumen telah dihilangkan dari antarmuka halaman edit dokumen ([`document-editor.tsx`](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/pages/procurements/document-editor.tsx)). Layar kini lebih bersih, fokus, dan langsung menampilkan lembar kerja Editor Visual dan Pratinjau Cetak.

#### 7. Integrasi Alamat Calon Mitra pada Dokumen Surat Pesanan
- Bagian **KEPADA** pada dokumen Surat Pesanan kini memanggil alamat calon mitra secara dinamis menggunakan tag `{{alamat_mitra}}` (atau `{{alamat_perusahaan}}`) yang bersumber dari inputan **Alamat Perusahaan** pada form Calon Mitra.
- Jika alamat belum diisi, sistem secara cerdas menampilkan teks default `"DI TEMPAT"`. Begitu alamat diisi pada Edit Identitas Pengadaan, dokumen Surat Pesanan yang telah digenerate otomatis tersinkronisasi tanpa harus menekan tombol muat ulang secara manual.

#### 8. Lembar Halaman Terpisah di Editor Visual
- Dokumen yang lebih dari satu halaman tampil sebagai lembar-lembar terpisah di Editor Visual. Di antara lembar ada jeda abu-abu berlabel **Halaman N**. Dokumen satu halaman tidak berubah.
- Batas halaman tidak ditebak di browser karena font dan margin di layar berbeda dengan PDF. Editor menomori setiap elemen, lalu mengirim draf ke `POST procurements/{p}/documents/{d}/pages` (`documents.pages`). Mesin PDF (dompdf, `DocumentPdfRenderer::sheetStarts`) menata draf itu dan melaporkan elemen pertama di setiap halaman. Hasilnya di-cache 1 hari per isi dokumen. Permintaan ini dikirim ulang ±0,8 detik setelah penulis berhenti mengetik.
- Elemen awal lembar diberi atribut `data-sheet-start` sehingga editor membuka jeda di atasnya; aturan CSS ada di `app.css`. Atribut ini dibuang sebelum disimpan atau dipratinjau, jadi tidak pernah masuk ke dokumen maupun PDF. Baris tabel yang pindah halaman ikut dipisah. Teks yang terpotong di tengah sel atau paragraf hanya diberi garis putus-putus. Penanda manual **Batas Halaman** tetap memakai tampilannya sendiri.

#### 9. Perbaikan Error "Attempt to read property "name" on null" (production)
- **Gejala:** halaman edit dokumen error bila akun PIC Perencana atau PIC Pelaksana pengadaan itu sudah dihapus. Akun pengguna memakai soft delete, sedangkan relasi `planner` / `executor` tidak membaca akun yang terhapus.
- **Perbaikan:**
  - Placeholder `pic_perencana` / `pic_pelaksana` di `DocumentGenerator::placeholderValues` menampilkan "-" bila akunnya tidak ada lagi.
  - Hal yang sama berlaku untuk kolom PIC di ekspor laporan (`ReportController`).
- **Cakupan:** tidak ada fungsi atau fitur baru.
- **Test:** `DocumentEditingTest::test_the_editor_opens_when_the_pic_accounts_were_deleted`.

#### 10. Filter Format Kontrak di Halaman Perencanaan & Pelaksanaan
- **Filter:** halaman **Perencanaan** dan **Pelaksanaan** punya filter **Format Kontrak** (Semua / SPK / PJ / SPPL) di samping filter Sumber Anggaran.
- **Sumber pilihan:** master data Format Nomor Kontrak (`MasterDataOptions::contractFormats`, scope `forContracts`), jadi format Amandemen dan Delivery Order tidak ikut tampil. Format baru yang ditambahkan di master data otomatis muncul.
- **Penerapan:**
  - Parameter `contract_number_format_id` ditambahkan ke filter bersama `ProcurementFilters`.
  - Dropdown memakai `extraSelects` yang sudah ada di `ProcurementFilterBar`, sehingga filter lain dan tombol Reset tetap bekerja seperti sebelumnya.
- **Filter Jenis Kontrak:** di kedua halaman yang sama ada juga filter **Jenis Kontrak**.
  - Pilihannya dari master data **Jenis Kontrak** (saat ini KHS, Lumsum, Barang, Jasa) lewat `MasterDataOptions::contractTypes()` yang sudah ada, dengan parameter `contract_type_id` di `ProcurementFilters`.
  - Jenis baru seperti "Barang dan Jasa" cukup ditambahkan di Data Master → Jenis Kontrak, lalu otomatis muncul di filter.
- **Test:** `ContractFormatFilterTest`.

#### 11. Tab Aktif Berwarna Biru
- **Komponen tab bawaan** (`components/ui/tabs.tsx`): tab aktif kini bergaris bawah dan berteks **biru (primary)** tebal; tab lain berubah biru saat disorot. Berlaku di detail pengadaan (Perencanaan, Pelaksanaan, Penyerahan, Pembayaran, Amandemen, DO, Riwayat Approval), editor dokumen, dan detail penilaian penyedia.
- **Halaman Approval:** tab antrean (Usulan/Perencanaan/Pelaksanaan) dan tab **Menunggu Keputusan / Riwayat Keputusan** yang aktif berlatar biru dengan teks putih (sebelumnya putih di atas abu-abu sehingga tidak terlihat). Lencana jumlah ikut menyesuaikan warnanya.
- **Pengaturan → Tampilan:** pilihan tema yang aktif juga berlatar biru.

#### 12. Kolom No di Perencanaan, Pelaksanaan, dan Penunjukan PIC
- Ketiga daftar punya kolom **No** di paling kiri. Nomor berlanjut antarhalaman (halaman 2 mulai dari 16), dihitung dari `meta.from` paginasi.
- `ProcurementTable` mendapat opsi `numbered` (hanya dipakai di Perencanaan dan Pelaksanaan, jadi daftar lain tidak berubah). Tabel Penunjukan PIC menambah kolom yang sama memakai helper `firstRowNumber`.
- **Test:** `PaginationContractTest::test_numbered_lists_learn_where_their_page_starts`.

#### 13. Rincian Item di Editor Dokumen (tabel item tidak lagi diketik per sel)
- **Lokasi:** editor dokumen yang berisi tabel item punya tab **Rincian Item** paling kiri dan langsung terbuka. Dokumennya: BA Negosiasi (SPPL), Surat Pesanan/PO, SPK (tabel), HPE, UPB, Penyusunan HPS, Penawaran, dan Lampiran SPK.
  - Tab hanya muncul bila tabel itemnya benar-benar ada (`ItemTableRenderer::hasTable`).
  - Dokumen pasal (SPK Pasal, Surat Perjanjian PJ, Lampiran SP) tetap memakai editor biasa tanpa perubahan.
- **Isian berbentuk grid**, dengan kolom Uraian, Part No., Volume, Satuan, Harga Satuan Sebelum Nego, Harga Satuan Setelah Nego, dan Jumlah (otomatis), serta total.
  - Baris **Kelompok** menjadi judul (A, B, …) bercetak tebal. Item di bawahnya bernomor 1, 2, … dan baris kelompok tidak dihitung sebagai item.
  - Tombol yang tersedia: **Tambah Item**, **Tambah Kelompok**, **+ Item** di baris kelompok (menambah di akhir kelompok itu, sehingga Kelompok A tetap bisa ditambah setelah Kelompok B dibuat), **+** di baris item (menyisipkan tepat di bawahnya), naik/turun, dan hapus.
  - Bisa **tempel dari Excel** di kolom Uraian, dengan urutan kolom Uraian, Part No, Volume, Satuan, Harga Sebelum, Harga Setelah. Baris yang hanya berisi uraian menjadi kelompok.
- **Realtime:** setiap perubahan isian (jeda 0,4 detik) menyusun ulang tabel di draf Editor Visual lewat server (`documents.items-preview`, renderer yang sama dengan cetakan), sehingga Editor Visual dan Pratinjau Cetak langsung menampilkan hasilnya.
- **Simpan:** isian ikut tersimpan dengan tombol **Simpan Perubahan** dokumen (`item_rows` di `documents.update`, hak `manageItems`).
  - Pihak yang boleh mengisi: perencana selama perencanaan, pelaksana setelah perencanaan disetujui. Isian terkunci setelah diserahkan ke Keuangan atau bila pengadaan Batal.
  - Setelah disimpan, semua tabel item dokumen pengadaan itu ikut tersusun ulang, dan **Nilai Setelah Nego** mengikuti total setelah nego.
- **Tanpa fitur ganda:** di Editor Visual dokumen bertabel item, tombol sisip tabel serta aksi tambah/hapus baris/kolom dan Hitung Ulang disembunyikan. Dokumen lain tidak berubah.
- **Output tidak berubah:** tabel disusun dengan markup dan gaya sel yang sama seperti template (`ItemTableRenderer`).
  - SPK: baris pekerjaan, baris "A. kelompok" dan "- item"; baris JUMLAH/PPN/TOTAL tetap.
  - HPE: kolom Stock Code berisi part number, Harga HPE berisi jumlah, lalu baris Jumlah.
  - HPS/Penawaran/Lampiran SPK: Sub Total, PPN 12%, Total, dan Terbilang.
  - Tabel yang kolom harganya belum terisi dibiarkan seperti template.
- **Data:** tabel `procurement_contract_items` (juga daftar harga DO KHS) ditambah `volume` dan `price_before`, dan `unit_price` boleh kosong (migrasi `extend_contract_items_into_procurement_items`).
  - Tabel BA Negosiasi yang sudah ada dibaca sekali menjadi Rincian Item.
  - Untuk BA Negosiasi tanpa Rincian Item, editor langsung menampilkan baris tabelnya sebagai isian awal.
  - Tabel yang masih diketik di editor BA Negosiasi juga dibaca menjadi Rincian Item saat disimpan.
- **Perbaikan bug:** baris kelompok yang terketik dengan volume 1 dan harga 0 (mis. "Material & Tools Tangki 50 KL") dulu terbaca sebagai item Rp 0 di Surat Pesanan. Sekarang baris tanpa harga dibaca sebagai judul kelompok, dan Surat Pesanan mencetaknya sebagai baris kelompok.
- **Test:** `ProcurementItemsTest`.

#### 14. Nama Penanda Tangan Huruf Besar
- Di seluruh template, nama penanda tangan di blok tanda tangan dicetak **huruf besar** lewat `text-transform: uppercase` pada namanya saja. Ini berlaku untuk Manager, Direktur, Direksi Pekerjaan, PIC Perencana/Pelaksana, dan TL Pelaksana Pengadaan.
- Data tetap tersimpan apa adanya, dan nama yang sama di teks isi (mis. "arahan dari Direksi Pekerjaan" di TOR, uraian para pihak) tidak berubah.
- Sebanyak 26 template diperbarui dan disinkron lewat migrasi `uppercase_signatory_names_in_templates`. Template yang sudah diubah admin tidak ditimpa, dan dokumen lama tetap seperti saat digenerate.
- **Test:** `SignatoryNamesTest`.

#### 15. Kolom Isian Lebih Jelas
- **Seluruh aplikasi:** border kolom isian (token `--input`) dibuat lebih gelap, dari `oklch(0.88 …)` menjadi `oklch(0.72 …)` di mode terang dan dari `0.35` menjadi `0.48` di mode gelap. Input, Textarea, dan Select juga diberi latar `bg-background`, sehingga setiap kolom yang perlu diisi tampak jelas berbeda dari kartu di sekitarnya. Ini berlaku di semua form (usulan, perencanaan, checklist, master data, penilaian, login, dan lain-lain), begitu juga Checkbox dan Switch yang memakai token yang sama.
- **Grid Rincian Item:**
  - Sel isian berlatar abu-biru (`bg-muted`) dengan border gelap, lalu berubah putih saat diketik.
  - Kolom nama kelompok bernuansa biru.
  - Kepala tabel dibuat lebih tegas.

#### 16. Satu Template per Dokumen & HPE/UPB Format Terbaru
- **HPE dan UPB** sekarang hanya punya satu template, yaitu format terbaru UP Kendari (sebelumnya khusus PJ), dan berlaku untuk semua format kontrak (SPK, PJ, SPPL).
  - HPE berjudul "Harga Perkiraan Enjiniring" dengan kolom No., Stock Code, Nama Barang dan Spesifikasi, Qty, Stn, Harga HPE (Rp.), dan Keterangan, lalu baris Jumlah.
  - UPB berjudul "USULAN PENGADAAN BARANG / JASA" dengan kolom No., Stock Code, Nama Barang dan Spesifikasi, No. Requisisi, No. WO, WO Description, Qty, Satuan, Tgl Dibutuhkan, dan Keterangan.
  - File template lama `umum/hpe.html` dan `umum/upb.html` diganti dengan format terbaru, dan entri `pj.hpe`/`pj.upb` dihapus dari manifest.
- **Rincian Item di UPB:** UPB kini ikut memakai tab Rincian Item, seperti HPE.
  - Setiap item menjadi satu baris berisi nomor, Stock Code (part number), uraian (baris baru tetap menjadi baris baru, mis. spesifikasi), Qty, dan Satuan huruf besar.
  - No. Requisisi, No. WO, dan Tgl Dibutuhkan dari baris pekerjaan template diisikan ke setiap item.
  - UPB tidak memiliki harga, jadi tabel langsung tersusun begitu item diisi.
- **Baris kosong** pengisi tabel di template (HPE dan UPB) tetap dipertahankan setelah tabel disusun dari Rincian Item.
- **Satu versi per template:**
  - Sinkron template bawaan (`templates:sync`) kini memperbarui template yang sudah terpasang langsung, tanpa membuat versi 2, 3, dan seterusnya.
  - Migrasi `keep_a_single_template_per_document` menghapus versi lama di setiap cakupan template, menghapus HPE/UPB PJ dan template bawaan yang sudah digabung (Lampiran SP/Surat Pesanan Barang & Jasa) yang tidak terpakai, lalu menjadikan template yang tersisa versi 1.
  - Dokumen yang menunjuk template yang dihapus dialihkan ke template yang dipertahankan. Isi dokumennya tidak berubah, dan dokumen yang belum diedit otomatis tersusun ulang dari template terbaru saat dibuka.
  - Hasil di database lokal: 38 template, semuanya aktif dan versi 1.
- **Test:** `SingleTemplateVersionTest`, `ProcurementItemsTest` (tabel UPB), `DocumentTemplateLibraryTest`, `RksPjJasaTest`, `WorkCategoryTest`, `SignatoryNamesTest`.

#### 17. Tidak Ada Template Versi 2
- Di Data Master → Template Dokumen, menambah template untuk dokumen (dengan metode, format kontrak, dan kategori yang sama) yang sudah punya template kini **ditolak** dengan pesan "Dokumen ini sudah punya template (…). Ubah template itu saja; satu dokumen hanya memakai satu template."
- Template baru selalu **versi 1**. Mengubah template memperbarui template itu sendiri, dan memindahkan template ke dokumen yang sudah punya template juga ditolak.
- Template yang sudah diarsipkan tidak dihitung, jadi dokumennya boleh diberi template baru (versi 1).
- **Test:** `MasterDataManagementTest` (`test_administrator_cannot_add_a_second_version_of_a_template`, `test_a_template_cannot_be_moved_onto_a_document_that_has_one`), `WorkCategoryTest`.

#### 18. Semua Nama Penanda Tangan Huruf Besar (lanjutan)
- Melengkapi poin 14: seluruh blok tanda tangan di 31 template kini dijamin huruf besar lewat `<span style="text-transform: uppercase;">`, termasuk:
  - kolom nama yang dikosongkan untuk diketik nanti ("( Nama Jelas )" dan titik-titik), sehingga nama yang diketik di editor ikut tercetak huruf besar;
  - nama yang sebelumnya hanya mengandalkan class `.upper` milik template (Direktur di SPK Pasal, Surat Perjanjian, Amandemen; PIC Perencana di RKS PJ), karena class bisa hilang saat diedit di Editor Visual;
  - nama mitra di atas tanda tangannya (Surat Pesanan, SPK tabel, DO, BA Negosiasi SPPL) dan nama/jabatan penyedia di lampiran RKS PJ.
- Nama di teks isi tetap seperti data tersimpan. Disinkron lewat migrasi `uppercase_every_signatory_name_in_templates` (template yang diubah admin tidak ditimpa).
- **Test:** `SignatoryNamesTest::test_every_name_under_a_signature_in_every_template_prints_in_capitals`.

#### 19. RAB menjadi Evaluasi Harga
- Langkah checklist perencanaan **RAB (Rencana Anggaran Biaya)** berganti nama menjadi **Evaluasi Harga**, begitu juga jenis dokumennya (kode tetap `rab`). Dokumen ini sekarang **digenerate** (tidak lagi hanya unggah), lalu tetap diunggah versi bertanda tangannya.
- **Format dokumen** sesuai contoh "EVALUASI HARGA PERKIRAAN ENJINIRING" (A4 lanskap):
  - Kolom No., Stock Code, Nama Barang dan Spesifikasi, Harga (No PO, Tgl PO, Supplier, Harga Lalu), satu kolom per calon mitra (nama mitra huruf besar), dan Harga HPE.
  - Di bawah tabel tercantum Informasi Tambahan dan RKAP Budget.
- **Harga per mitra diisi di Rincian Item:** editor Evaluasi Harga menampilkan satu kolom harga untuk setiap calon mitra, dan tabel dokumen tersusun realtime.
  - Disimpan di tabel baru `procurement_item_quotations` (item × calon mitra).
  - Harga HPE memakai harga HPE item; bila kosong, otomatis diisi harga mitra terendah.
  - Menyimpan Rincian Item dari editor dokumen lain tidak menghapus harga mitra.
  - Menambah, mengubah, atau menghapus calon mitra langsung menyusun ulang kolom mitra di dokumen.
- SPPL tetap melewati langkah ini. Teks "RAB" di halaman login, beranda, Item Checklist, dan status progres ikut diganti.
- Migrasi: `create_procurement_item_quotations_table`, `rename_rab_to_evaluasi_harga` (template `umum.rab` dipasang ulang dengan format baru).
- **Test:** `EvaluasiHargaTest`; `UploadOnlyStepTest` dan `ChecklistDocumentRequirementTest` disesuaikan.

#### 20. Kolom Rincian Item Mengikuti Dokumennya
- Grid Rincian Item kini menampilkan kolom yang sama dengan tabel cetakan dokumen yang sedang diedit, dengan urutan dan istilahnya. Data item tetap satu, dan kolom yang tidak tampil tidak berubah:

| Dokumen | Kolom grid (setelah No & Uraian) |
|---|---|
| BA Negosiasi / BA Negosiasi SPPL | Volume, Satuan, Harga Sblm Nego, Harga Stlh Nego, Jumlah |
| Surat Pesanan | Volume, Satuan, Harga Satuan, Jumlah Harga |
| SPK, Lampiran SPK | Volume, Satuan, Harga Satuan, Jumlah |
| HPE | Stock Code, Qty, Stn, Harga Satuan, Harga HPE (jumlah) |
| Evaluasi Harga | Stock Code, No PO, Tgl PO, Supplier, Harga Lalu, satu kolom per calon mitra, Harga HPE |
| Penyusunan HPS / Penawaran | Volume, Satuan, Harga Satuan, Jumlah |
| UPB | Stock Code, Qty, Satuan |

- Part No. tidak lagi tampil di dokumen yang tidak mencetaknya (BA Nego, Surat Pesanan, SPK, HPS, Penawaran).
- **Pembelian terakhir (Evaluasi Harga):** item kini menyimpan No PO, Tgl PO, Supplier, dan Harga Lalu (migrasi `add_previous_purchase_to_procurement_contract_items`). Keempatnya tercetak di kolom "Harga"; Harga Lalu yang kosong tercetak 0,00 seperti contoh. Menyimpan dari editor dokumen lain tidak menghapusnya.
- Bila pengadaan belum punya calon mitra, editor Evaluasi Harga menampilkan pesan agar calon mitra ditambahkan dulu.
- **Isian awal:** HPE, UPB, dan Evaluasi Harga tanpa Rincian Item langsung membuka grid berisi baris pekerjaan seperti yang tercetak di template (nama pekerjaan, 1 LOT, nilai HPE). Baris ini baru tersimpan saat Simpan Perubahan.
- Tempel dari Excel mengikuti urutan kolom yang tampil.
- **Perbaikan urutan baris HPE:** item kini tercetak tepat di bawah kepala tabel, lalu baris kosong pengisi, lalu baris Jumlah. Sebelumnya baris kosong berada di atas item, sehingga data terdorong ke bawah tabel. Dokumen yang belum diedit tersusun ulang otomatis (`ItemTableRenderer::VERSION` ikut dalam sidik pembaruan dokumen).
- **Perbaikan:** dokumen yang belum diedit (mis. Surat Pesanan) kini ikut tersusun ulang saat Rincian Item berubah. Sebelumnya cache pembaruan dokumen tidak memperhitungkan Rincian Item, sehingga Surat Pesanan masih mencetak judul kelompok sebagai item "Lot Rp 0". Selain itu, `syncItemDocuments` tidak lagi mengubah dokumen yang sudah diunggah versi bertanda tangannya.
- **Test:** `ProcurementItemsTest::test_an_unedited_document_follows_items_changed_elsewhere`.

#### 21. Keamanan Berkas Unggahan
- **Cara penyimpanan (sudah ada):** semua unggahan disimpan di disk privat `storage/app/private` (di luar folder publik, tanpa `public/storage`) dengan nama acak. Berkas hanya dibuka lewat rute aplikasi yang memeriksa hak `view` pengadaan dan kepemilikan berkasnya. Unggahan dibatasi PDF/JPG/PNG (lampiran usulan juga DOC/XLS), maksimal 20 MB.
- **Celah yang ditutup:** akhiran nama berkas dan jenisnya dulu memakai nama dan jenis kiriman browser. Akibatnya, berkas berisi PDF yang diberi nama `.html` (polyglot PDF/HTML berisi script) lolos validasi, tersimpan sebagai `.html`, dan saat dipratinjau bisa tampil sebagai halaman web di domain aplikasi (XSS).
- **Perbaikan:**
  - Kelas baru `App\Support\UploadedFileType` menentukan akhiran dan jenis berkas dari **isinya**. Kelas ini dipakai di semua tempat unggah: dokumen bertanda tangan (`SignedDocumentStore`), berkas checklist, penawaran calon mitra, berkas amandemen, permintaan DO, dan lampiran usulan.
  - Saat ditampilkan, berkas memakai jenis dari daftar putih (PDF, JPEG, PNG tampil di browser; selain itu hanya diunduh) ditambah header `X-Content-Type-Options: nosniff`. Berkas lama yang tercatat dengan jenis kiriman browser ikut aman, karena jenis di luar daftar putih selalu diunduh.
  - Rute bawaan `storage/{path}` (GET dan PUT) ditutup dengan `'serve' => false` pada disk `local` di `config/filesystems.php`, karena aplikasi tidak memakainya.
- **Belum ada (di luar aplikasi):** enkripsi berkas di disk, pemindaian virus, dan backup folder `storage/app/private` (perlu diatur di server).
- **Test:** `UploadSecurityTest`.

#### 22. Halaman Error (403, 404, 419, 429, 500, 503)
- Halaman error bawaan Laravel diganti halaman milik aplikasi (`resources/js/pages/error.tsx`) dengan gaya korporat biru-putih yang sama (sesuai Panduan Tema):
  - header berlogo PLN "Management Pengadaan · UP Kendari";
  - kartu putih dengan garis aksen biru, ikon dan kode status besar berwarna biru, judul, penjelasan, dan saran langkah;
  - footer PT PLN Nusantara Power · UP Kendari.
- Isi per status:

| Status | Judul | Tombol |
|---|---|---|
| 403 | Anda tidak memiliki akses ke halaman ini (alasan khusus dari sistem, mis. saat Pindah Akun, ikut ditampilkan) | Ke Dashboard / Masuk, Kembali |
| 404 | Halaman tidak ditemukan | Ke Dashboard / Masuk, Kembali |
| 419 | Sesi halaman sudah berakhir | Muat Ulang, Ke Dashboard, Kembali |
| 429 | Terlalu banyak permintaan dalam waktu singkat, dengan hitung mundur "Coba lagi dalam N detik" dari header `Retry-After` | Muat Ulang (aktif setelah hitung mundur), Ke Dashboard, Kembali |
| 500 / 503 | Terjadi kesalahan pada sistem / Sistem sedang dalam pemeliharaan | Muat Ulang, Ke Dashboard, Kembali |

- Tombol Ke Dashboard tampil untuk pengguna yang sudah masuk; pengunjung mendapat tombol Masuk.
- **Teknis:**
  - `Inertia::handleExceptionsUsing` di `AppServiceProvider::configureErrorPages`.
  - Status 500/503 hanya memakai halaman ini saat `APP_DEBUG=false`, agar stack trace tetap terlihat saat pengembangan.
  - Permintaan JSON tetap mendapat jawaban JSON.
  - `Route::fallback` di `routes/web.php` membuat alamat yang tidak dikenal tetap melewati session, sehingga halaman 404 tahu siapa yang login.
- **Test:** `ErrorPagesTest`.

#### 23. Persetujuan Pelaksanaan di Kolom Kanan
- Kartu **Persetujuan Pelaksanaan** (ajukan ke TL Pengadaan, catatan, Setujui & Teruskan ke Keuangan / Kembalikan) dipindah dari bawah checklist tab Pelaksanaan ke **kolom kanan** detail pengadaan, tepat di bawah kartu Persetujuan Perencanaan. Dengan begitu kolom kanan yang tadinya kosong terpakai, dan tombol persetujuan langsung terlihat tanpa menggulir checklist yang panjang.
- Gayanya disamakan dengan kartu Persetujuan Perencanaan: label bagian, lencana status, dan tombol selebar kartu. Kartu tetap hanya muncul setelah perencanaan disetujui. Setelah diserahkan ke Keuangan, kartu berganti menjadi keterangan "Pelaksanaan disetujui dan diserahkan ke Keuangan".
- Di layar sempit, kolom kanan tetap turun ke bawah konten seperti sebelumnya.
- **Lebih ringkas:** daftar "Tahapan wajib yang belum selesai" di kartu Persetujuan Pelaksanaan dan Persetujuan Perencanaan (kolom kanan) diganti satu baris, misalnya "8 tahapan wajib di checklist Pelaksanaan belum selesai", karena tahapannya sudah terlihat di checklist di sebelahnya. Daftar di tab Pembayaran tetap.

#### 24. Amandemen & Delivery Order di Menu Approval
- **Sebelumnya:** menu Approval hanya berisi antrean Perencanaan (TL ICC) dan Pelaksanaan (TL Pengadaan). Persetujuan Amandemen dan DO hanya bisa ditemukan lewat notifikasi atau tab Amandemen/DO di detail pengadaan.
- **Sekarang** ada dua antrean baru, **Amandemen** dan **Delivery Order**, masing-masing dengan jumlah yang menunggu, tab Menunggu Keputusan / Riwayat Keputusan, dan tombol **Tinjau** yang membuka tab Amandemen/DO pengadaan itu (keputusan diambil di sana, dengan isi permohonan lengkap).
- **Siapa melihat apa** (aturan sama dengan policy, `App\Support\ContractRequestQueue`):

| Langkah | Amandemen | DO |
|---|---|---|
| Persetujuan TL | TL atasan pengusul | TL atasan pengusul |
| Persetujuan Asman | Direksi Pekerjaan bidang pengadaan | Direksi Pekerjaan bidang pengadaan |
| Rendan (Nota Dinas DO) | — | PIC Perencana pengadaan itu, atau TL (TL ICC/TL Pengadaan/Admin) |
| Laksdan (penerbitan) | PIC Pelaksana pengadaan itu, TL Pengadaan, Admin | PIC Pelaksana pengadaan itu, TL Pengadaan, Admin |

  Tidak ada yang memutuskan permohonannya sendiri. Riwayat Keputusan berisi permohonan yang pernah disetujui/dikembalikan, diteruskan, atau diterbitkan pengguna itu.
- **Akses menu:** menu Approval kini juga terbuka bagi yang terlibat (mis. Asman dan TL atasan yang tidak memegang hak Menu Approval), lewat gate `open-approvals`. Pengguna yang tidak terlibat dan tidak punya hak tetap tidak melihat menu ini.
- **Test:** `ContractApprovalQueueTest`; `ApprovalQueueTest` disesuaikan (TL ICC kini juga mendapat antrean DO, TL Pengadaan antrean Amandemen dan DO).

#### 25. Notifikasi Realtime, Pop-up Browser, dan Panel Dashboard
- **Sebelumnya:** notifikasi tersimpan di database dan hanya tampil lewat ikon lonceng dan halaman Notifikasi. Angka di lonceng baru berubah saat berpindah halaman, tidak ada notifikasi browser, dan notifikasi hanya bisa ditandai dibaca sekaligus.
- **Realtime (tanpa library baru):**
  - Aplikasi yang terbuka memeriksa notifikasi baru setiap 15 detik dan setiap kali tab kembali aktif, lewat `GET notifications/feed`.
  - Angka di lonceng dan panel Dashboard langsung berubah tanpa memuat ulang halaman.
  - Notifikasi baru muncul sebagai pemberitahuan di dalam aplikasi (dengan tombol Buka).
- **Pop-up browser:**
  - Tombol **Aktifkan Notifikasi Browser** ada di panel Dashboard dan halaman Notifikasi; browser meminta izin sekali.
  - Setelah diizinkan, notifikasi baru tampil sebagai pop-up browser saat aplikasi tidak sedang di depan (tab lain, jendela lain, atau diperkecil). Mengklik pop-up membuka pengadaannya dan menandai notifikasi dibaca.
  - Satu notifikasi hanya diumumkan sekali walau aplikasi terbuka di beberapa tab.
  - Batasan: pop-up hanya muncul selama aplikasi terbuka di salah satu tab, dan memerlukan HTTPS di production (localhost dikecualikan). Pemberitahuan saat browser tertutup memerlukan Web Push atau WebSocket (Laravel Reverb), yang butuh paket dan proses server tambahan.
- **Panel "Notifikasi Belum Dibaca" di Dashboard:** tampil paling atas setiap kali aplikasi dibuka selama masih ada notifikasi yang belum dibaca (hingga 5 terbaru, dengan tautan Lihat semua). Tiap notifikasi punya tombol **Buka** dan **Tandai dibaca**, ditambah **Tandai semua dibaca**. Panel hilang sendiri saat semua sudah dibaca.
- **Tautan tepat sasaran:** notifikasi Amandemen dan DO kini membuka tab Amandemen/DO pengadaannya (`ProcurementMilestone` menyimpan `tab`).
- **Tandai dibaca per notifikasi:** `PUT notifications/{id}/read`, juga di halaman Notifikasi.
- **Teknis:** `App\Support\NotificationFeed`, `NotificationController::feed/read`, `resources/js/lib/notification-feed.ts`, `components/notification-watcher.tsx` (dipasang di layout aplikasi), `notification-panel.tsx`, `browser-notification-toggle.tsx`.
- **Test:** `NotificationFeedTest`.

#### 26. Notifikasi Realtime dengan Laravel Reverb
- **Terpasang:** `laravel/reverb` (Composer), `laravel-echo`, `pusher-js`, dan `@laravel/echo-react` (npm), lewat `php artisan install:broadcasting --reverb`.
  - Berkas baru: `config/broadcasting.php`, `config/reverb.php`, dan `routes/channels.php` (kanal privat `App.Models.User.{id}`, hanya pemiliknya yang boleh mendengar). `bootstrap/app.php` kini mendaftarkan `channels`.
  - `.env`: `BROADCAST_CONNECTION=reverb`, serta `REVERB_*` dan `VITE_REVERB_*`.
- **Alur:**
  1. Setiap notifikasi yang tersimpan memicu listener `App\Listeners\BroadcastUnreadNotifications`. Listener ini berjalan **setelah transaksi database selesai**, jadi notifikasi yang batal (rollback) tidak pernah disiarkan.
  2. Listener menyiarkan event `App\Events\UnreadNotificationsChanged` (`notifications.changed`, `ShouldBroadcastNow`) ke kanal pemiliknya, berisi daftar notifikasi belum dibaca terbaru dan id notifikasi yang baru.
  3. Tab aplikasi yang terbuka langsung memperbarui lonceng dan panel Dashboard, lalu menampilkan pemberitahuan dalam aplikasi atau pop-up browser.
  4. Menandai dibaca (satu atau semua) juga disiarkan, sehingga tab dan perangkat lain ikut berubah.
- **Aman bila Reverb mati:** kegagalan siaran hanya dicatat di log (`rescue`). Batas waktu koneksi ke Reverb 2–3 detik (`client_options` di `config/broadcasting.php`), dan polling tetap berjalan sebagai cadangan setiap 60 detik serta saat tab kembali aktif.
- **Otorisasi kanal:** Echo dikonfigurasi di `resources/js/lib/echo.ts` dengan `channelAuthorization.customHandler` yang mengirim cookie `XSRF-TOKEN` setiap kali otorisasi. Halaman tidak memakai tag meta csrf-token, dan cara ini tetap berlaku setelah login atau Pindah Akun.
  - Bila `VITE_REVERB_APP_KEY` belum terbaca oleh Vite, Echo tidak dipasang dan aplikasi tetap memakai polling.
- **Menjalankan:**
  - `composer run dev` kini juga menjalankan `php artisan reverb:start`.
  - Di production, Reverb dijalankan sebagai proses tetap (mis. Supervisor), lalu `REVERB_HOST`/`REVERB_PORT`/`REVERB_SCHEME` disesuaikan dengan domain HTTPS (biasanya lewat reverse proxy `wss`).
- **Asal koneksi:** `config/reverb.php` membaca `REVERB_ALLOWED_ORIGINS` (dipisah koma, bawaan `*`). Di production isi dengan domain aplikasi. Semua variabel Reverb kini tercantum di `.env.example`.
- **Panduan production:**
  1. Butuh server yang bisa menjalankan proses tetap dan reverse proxy WebSocket (VPS dengan Supervisor dan Nginx/Apache). Tanpa itu, aplikasi tetap berjalan dengan polling 60 detik.
  2. Backup database. Lalu `composer install --no-dev --optimize-autoloader`.
  3. Atur `.env` production:
     - **Server ke Reverb (jalur internal):** `BROADCAST_CONNECTION=reverb`, kunci `REVERB_APP_*` baru, `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8080`, `REVERB_SCHEME=http`, `REVERB_SERVER_HOST=127.0.0.1`, `REVERB_SERVER_PORT=8080`, `REVERB_ALLOWED_ORIGINS=<domain>`.
     - **Browser ke Reverb (jalur publik):** `VITE_REVERB_HOST=<domain>`, `VITE_REVERB_PORT=443`, `VITE_REVERB_SCHEME=https`.
  4. `npm ci && npm run build`, setelah `.env` diisi, karena nilai `VITE_REVERB_*` ikut dibangun ke aset.
  5. `php artisan migrate --force`, lalu `php artisan optimize`.
  6. Supervisor menjalankan `php artisan reverb:start --host=127.0.0.1 --port=8080`. Nginx meneruskan `location /app/` (dengan garis miring, agar `/approvals` tidak ikut tertangkap) ke `http://127.0.0.1:8080` dengan header `Upgrade`/`Connection "Upgrade"` (Apache: `mod_proxy_wstunnel`, `ProxyPass /app/ ws://127.0.0.1:8080/app/`). Port 8080 tidak perlu dibuka ke publik.
  7. Setiap deploy berikutnya: `php artisan reverb:restart`.
  8. Cek di DevTools → Network → WS: koneksi `wss://<domain>/app/...` berstatus 101.
- **Perbaikan ikut serta:**
  - Halaman Notifikasi sempat error `Cannot read properties of undefined (reading 'toString')` karena tab yang masih memakai kode lama menerima data format baru. Data notifikasi kini tetap menyertakan `procurement_id` untuk tab atau build lama.
  - Tombol Aktifkan Notifikasi Browser sempat menyebabkan *hydration mismatch* di Dashboard. Status izin kini dibaca lewat `useSyncExternalStore`, dengan snapshot server yang sama dengan render server.
- **Test:** `RealtimeNotificationTest` (siaran saat notifikasi baru dan saat dibaca, tidak ada siaran saat rollback, pekerjaan tetap jalan bila Reverb tak terjangkau, otorisasi kanal hanya untuk pemiliknya).

#### 27. Tab DO dan Amandemen Lebih Ringkas
- **Masalah:** tab DO dan Amandemen menampilkan semuanya sekaligus: paragraf alur yang panjang, seluruh daftar harga kontrak, dan setiap permohonan sebagai kartu besar berisi semua rincian, termasuk DO/Amandemen yang sudah terbit. Pengguna sulit menemukan apa yang harus dikerjakan.
- **Susunan baru** (berlaku untuk kedua tab; data dan alur di server tidak berubah):
  - **Judul satu baris** menggantikan paragraf alur.
  - **Perlu tindakan Anda:** hanya permohonan yang menunggu tindakan pengguna (mengisi, menyetujui, Nota Dinas DO, atau menerbitkan) yang tampil sebagai kartu lengkap berbingkai biru. Kartu hanya memuat bagian milik pengguna:
    - pengusul mendapat isian dan unggahan;
    - penyetuju mendapat ringkasan, berkas, dan tombol Setujui/Kembalikan;
    - Rendan/Laksdan mendapat formnya, dengan rincian permohonan dilipat di balik tombol Detail.
  - **Sedang diproses** dan **DO terbit / Amandemen terbit:** satu baris per permohonan (nomor, tanggal, jumlah item atau perubahan pasal, total, status) dengan tombol **Preview PDF** dan **Detail**. Detail membuka tahapan, ringkasan, berkas, tombol dokumen (Preview PDF, Unduh PDF, Edit), dan riwayat persetujuan.
  - **Indikator tahapan** di setiap permohonan: DO = Pengusul › TL › Asman › Rendan › Laksdan › Terbit; Amandemen = Pengusul › TL › Asman › Laksdan › Terbit. Tahap selesai dicentang, tahap berjalan berwarna kuning (merah bila dikembalikan).
  - **Daftar Harga Satuan Kontrak** (DO) dilipat secara bawaan. Yang tampil hanya jumlah item dengan tombol Detail dan Ubah Daftar.
  - **Dokumen Permohonan** (Amandemen) hanya menampilkan berkas yang diunggah, kecuali saat pengusul mengisinya.
  - Tombol dokumen diseragamkan dengan checklist: Preview PDF, Unduh PDF, Edit.
- **Teknis:** komponen bersama `components/procurement/request-progress.tsx` (`RequestProgress`, `RequestDocumentActions`, `DetailToggle`), dipakai di `delivery-order-tab.tsx` dan `amendment-tab.tsx`.

#### 28. Riwayat Status & Sisa Tahapan Menuju Terkontrak
- **Sebelumnya:** kartu Status Progres hanya menampilkan status saat ini. Status otomatis diubah diam-diam tanpa catatan, jadi tidak ada riwayat dan tidak terlihat berapa langkah lagi.
- **Riwayat status:** tabel baru `procurement_status_histories` mencatat setiap status yang dimasuki pengadaan, beserta nama status saat itu, waktu, dan pengguna yang tindakannya memicu perubahan.
  - Status otomatis dicatat di `ProgressStatusResolver::apply`. Status saat pengadaan dibuat atau diubah manual (Batal / cabut pembatalan) dicatat lewat event `saved` pada model.
  - **Pengadaan lama** disusun ulang riwayatnya oleh migrasi `create_procurement_status_histories_table` dari jejak aktivitas: usulan diajukan/disetujui/dikembalikan, perencanaan diajukan/disetujui/ditolak, pelaksanaan diajukan/disetujui/ditolak, diserahkan ke Keuangan, pembayaran, dan pembatalan. Riwayat ditutup dengan status saat ini.
  - Tahap yang tidak meninggalkan jejak aktivitas (mis. Penyusunan RKS) tetap tampil di urutan sebagai selesai, tetapi tanpa tanggal.
- **Urutan tahapan sesuai format** (`ProgressStatusResolver::path` dan `journey`):
  - **SPK/PJ:** (bila berawal dari usulan: Penyusunan TOR › Draft Nodis Usulan › Approval Usulan ›) Inisiasi Rendan › Penyusunan RKS › Menunggu Penawaran › Draft Nodis ke Pengadaan › Menunggu Approval ICC › Inisiasi Laksdan › Penyusunan HPS › Proses SMART SCM › Penyusunan Kontrak › Menunggu Approval TL Pengadaan › **Terkontrak** › Selesai.
  - **SPPL:** (usulan ›) Inisiasi Rendan › Draft Nota Dinas ke Laksdan › Menunggu Approval ICC › Inisiasi Laksdan › Penyusunan Surat Pesanan › Menunggu Approval TL Pengadaan › **Terkontrak** › Selesai.
  - Status Revisi Usulan/Perencanaan/Pelaksanaan menempati posisi tahap persetujuannya. Status yang dinonaktifkan di Data Master tidak dihitung.
- **Kartu Status Progres** kini menampilkan:
  - "Tahap X dari Y" dengan bilah kemajuan, dan **"N status lagi menuju Terkontrak"** (atau "Sudah terkontrak");
  - daftar tahapan: tahap selesai dicentang biru dengan tanggal masuk, tahap sekarang ditandai kuning "· sekarang", sisanya abu-abu;
  - tombol **Riwayat status (n)** yang membuka daftar perubahan status (terbaru di atas) dengan waktu dan pelakunya.
- **Test:** `StatusJourneyTest`.

#### 29. Header TOR: Nomor Dokumen Kosong, Tanggal Terbit Sesuai Tanggal Generate
- Pada kop TOR (`umum/tor.html`), **Nomor Dokumen / Pengadaan** sekarang dikosongkan untuk diisi manual. Sebelumnya terisi nomor pengadaan.
- Baris **Halaman** juga dikosongkan. Sebelumnya tertulis "1 dari {status progres}", yang keliru.
- **Tanggal Terbit** tetap tanggal TOR digenerate (`{{tanggal_dokumen}}`, dibekukan).
- Migrasi `clear_the_document_number_of_the_tor_header` memperbarui template terpasang, juga TOR yang sudah ada (kecuali yang sudah punya scan bertanda tangan): nomor dan halaman dikosongkan, Tanggal Terbit diset ke tanggal generate-nya. Sebelumnya ada TOR yang menampilkan tanggal render ulang, bukan tanggal generate.
- **Test:** `TorHeaderTest`.

#### 30. Jenis Kontrak di Form, Kategori oleh PIC Perencana, Nomor Kontrak oleh PIC Pelaksana
- **Form Buat/Ubah Pengadaan:**
  - Label "Jenis No Kontrak" menjadi **Jenis Kontrak** (pilihan SPK / PJ / SPPL tetap di sini, karena menentukan tahapan Perencanaan).
  - Kolom **No Kontrak** dan pilihan **Kategori** dihapus dari form.
- **Kategori Kontrak** (Barang, Jasa, KHS, Barang dan Jasa) dipilih **PIC Perencana** pada panel Identitas Pengadaan di detail pengadaan, selama perencanaan belum disetujui.
  - "Barang dan Jasa" ditambahkan ke Data Master → Jenis Kontrak (migrasi `add_barang_dan_jasa_contract_type`) dan mencetak format SPK/PJ umum.
  - Lumsum tetap ada di data master dan dapat dinonaktifkan bila tidak dipakai.
  - Untuk usulan dengan format SPK/PJ, dokumen perencanaan menunggu Jenis Kontrak dan Kategori terisi.
- **Pengadaan baru** terdaftar dengan nomor registrasi internal: `PGD/tahun/bulan/urut`, atau `USL/...` untuk usulan.
- **Checklist Pelaksanaan:** isian baru **Nomor kontrak** (`ChecklistInput::ContractNumber`), diisi PIC Pelaksana.
  - Dipasang pada tahapan **Kontrak** untuk SPK/PJ dan **Surat Pesanan** untuk SPPL (sebelumnya di Lampiran Surat Pesanan), sehingga tiap format cukup sekali (migrasi `ask_for_the_contract_number_in_execution`, `move_sppl_contract_number_input_to_surat_pesanan`, dan `MasterDataSeeder`). Lihat bagian *Nomor Kontrak SPPL Pindah ke Langkah Surat Pesanan*.
  - Isian menawarkan nomor otomatis berikutnya sesuai format (tombol "Pakai nomor otomatis").
  - Nomor wajib unik dan tidak boleh berupa nomor registrasi PGD/USL.
  - Tahapan belum bisa dicentang sebelum nomor terisi. Dokumen yang sudah digenerate ikut memakai nomor baru secara otomatis.
- **Test:** `ContractNumberInputTest`; `ContractNumberTest`, `WorkCategoryTest`, `PlanningIdentityTest`, `MethodFollowsFormatTest`, dan `EndToEndFlowTest` disesuaikan.

#### 31. Pembagian Isian: User, Rendan, Laksdan
- **User** (pembuat pengadaan atau pengusul) memilih **Jenis Kontrak** (SPK / PJ / SPPL) di form Buat Pengadaan, kini juga di form Usulan Pekerjaan.
  - Di server tetap opsional, sehingga alur lama tidak rusak. Perencanaan menunggu isian ini lewat peringatan data kurang.
- **Rendan** (PIC Perencana) memilih **Metode Pengadaan** dan **Kategori Kontrak** di panel Identitas Pengadaan, sebelum perencanaan disetujui.
  - Pilihan metode: Penunjukan Langsung, Pengadaan Langsung, Lelang Terbuka 1 Tahap 1 Sampul, Lelang Terbuka 1 Tahap 2 Sampul.
  - Setiap perubahan tercatat di riwayat aktivitas.
- **Laksdan** (PIC Pelaksana) mengisi **No Kontrak** di checklist Pelaksanaan (poin 30).
- **Data Master → Metode Pengadaan** baru: tabel `selection_methods`, kolom `procurements.selection_method_id` (migrasi `create_selection_methods_table`), dapat ditambah/diubah/dinonaktifkan.
  - Placeholder `{{metode_pengadaan}}` mencetak metode ini. Bila belum dipilih, yang dicetak metode internal.
- Metode lama (Surat Pesanan / SPK / Tender) tetap dipakai sistem untuk memilih template dan tahapan sesuai format. Menunya diganti nama menjadi **Data Master → Metode Internal (Template)**.
- **Test:** `SelectionMethodTest`; batas jumlah query di `MethodSpecificTemplateTest` dinaikkan satu karena ada daftar metode pada opsi detail pengadaan.

#### 32. Empat Penanda Tangan Lembar Pengesahan TOR
- Lembar Pengesahan TOR (`umum/tor.html`) kini ditandatangani empat pihak, dan namanya terisi otomatis dari data:
  1. **Disusun oleh: User**, yaitu pembuat usulan/pengadaan (`{{nama_penyusun}}`).
  2. **Diperiksa/Diketahui oleh**, kiri: **Asman bidang user** sesuai Direksi Pekerjaan pengadaan (jabatan `{{direksi_pekerjaan}}`, nama `{{nama_asman_pengguna}}`).
  3. **Diperiksa/Diketahui oleh**, kanan: **Asman Engineering** (`{{nama_asman_engineering}}`). Diambil dari Direksi Pekerjaan bernama "...Engineering" dan akun yang berhak menyetujui usulan bidang itu.
  4. **Disetujui oleh: Manager** (`{{nama_manager}}`), seperti sebelumnya.
- Bila akun Asman belum ada, nama diganti garis titik untuk diisi manual. Semua nama dicetak huruf besar.
- **SPPL hanya tiga penanda tangan:** Asman bidang user di kiri, user di kanan, dan Manager di bawahnya. Asman Engineering tidak ikut.
- Template TOR tetap satu. Blok tanda tangan disusun sistem sesuai format lewat placeholder `{{pengesahan_tor}}` (migrasi `sign_the_sppl_tor_by_three`).
- Migrasi `sign_the_tor_by_the_user_and_both_asman` memperbarui template terpasang. TOR yang belum diedit ikut menyesuaikan saat dibuka; TOR yang sudah diedit tetap seperti isinya.
- **Test:** `TorHeaderTest`.

#### 33. Margin Halaman TOR di Editor Template
- Di Data Master → Template Dokumen, halaman TOR sebelumnya menempel ke tepi tanpa margin. TOR adalah satu-satunya template berbentuk dokumen HTML lengkap, dan marginnya hanya diatur `@page` (15 mm) yang berlaku di PDF.
- Editor (`resources/js/lib/template-document.ts`) kini menampilkan TOR di lembar A4 dengan margin 15 mm, sama dengan PDF. Pratinjau HTML-nya juga diberi margin yang sama (khusus layar).
- Pratinjau template punya contoh nilai untuk `{{pengesahan_tor}}` dan nama-nama penanda tangan.

#### 34. Level Risiko CSMS oleh User
- Form Buat Pengadaan / Usulan Pekerjaan punya isian **Level Risiko CSMS**: Low, Moderat, High, Extreme (enum `CsmsRiskLevel`, kolom `procurements.csms_risk_level`).
- Ditampilkan di panel Identitas Pengadaan dan dicetak lewat placeholder `{{level_risiko_csms}}`.
- **Test:** `CsmsRiskLevelTest`.

#### 35. TOR: Kerangka Poin, Kop Formulir, dan Tanggal Terbit dari User
- **Isi TOR hanya poin dan sub-poin.** Narasi diketik manual di editor dokumen, di bawah setiap poin ada baris kosong untuk mulai mengetik. Penomoran juga dirapikan: sebelumnya ada dua poin 9 dan sub-poin 10.x di bawah poin 9.
  - Poin: 1 Pendahuluan (1.1 Latar Belakang, 1.2 Maksud dan Tujuan dengan 1.2.1 Maksud dan 1.2.2 Tujuan, 1.3 Lokasi, 1.4 Nama Pengguna Barang/Jasa); 2 Pedoman Acuan Teknis (2.1 Standart Nasional & Internasional Terkait); 3 Lingkup Pekerjaan; 4 Performance Design; 5 Kualifikasi Calon Pelaksana; 6 Detail Uraian Pekerjaan; 7 Kelengkapan Pelaksanaan; 8 Aspek K3 dan Keamanan (8.1 Identifikasi Bahaya dan Risiko Kerja); 9 Laporan Hasil Pekerjaan (9.1 Laporan Hasil Pekerjaan, 9.2 Dokumen Penagihan); 10 Barang Sisa & Limbah; 11 Quality Acceptance; 12 Waktu Penyelesaian; 13 Garansi; 14 Lain-lain.
  - Sampul, identitas program, dan Lembar Pengesahan tidak berubah.
- **Kop mengikuti formulir resmi:** logo | PT PLN NUSANTARA POWER / INTEGRATED MANAGEMENT SYSTEM / TERM OF REFERENCE (TOR) | Nomor Dokumen, Revisi (00), Tanggal Terbit, Halaman.
  - **Nomor Dokumen** tetap sama di setiap TOR: `FMKP – 167 – 9.1.1.2.e.a.c - 001` (nomor formulir, statis). Migrasi `put_the_form_number_on_the_tor_kop` mengisinya di template dan TOR lama yang belum bertanda tangan.
  - **Halaman** dikosongkan untuk diisi manual.
- **Tanggal Terbit TOR** diisi user di form Buat Pengadaan / Usulan Pekerjaan (kolom `procurements.tor_issue_date`).
  - Dicetak di kop lewat `{{tanggal_terbit}}` dengan format `06 - 02 - 2023`.
  - Bila kosong, yang dicetak tanggal TOR digenerate.
- **TOR yang sudah ada** (migrasi `outline_the_tor_and_use_the_form_kop`):
  - TOR yang belum diedit dibangun ulang dari template baru.
  - TOR yang sudah diedit tetap berisi teks yang diketik, hanya kop-nya yang diganti.
  - TOR yang sudah punya scan bertanda tangan tidak diubah.
- **Test:** `TorHeaderTest` (kerangka poin, kop, tanggal terbit dari user, perbaikan TOR lama). `SignatoryNamesTest` disesuaikan karena narasi TOR dihapus.

#### 36. Template TOR Dipaksa Kerangka Poin & Command Perbaikan TOR
- **Template TOR bawaan selalu dipasang**, meskipun sebelumnya diubah admin. Ini berlaku untuk seeder (`DocumentTemplateLibrarySeeder`, properti `$forced = ['umum.tor']` di `LibraryTemplateSeeder`) dan migrasi TOR (`sync(..., force: true)`).
  - Sebelumnya, template yang pernah disesuaikan admin dilewati, sehingga narasi lama bisa tetap tampil di production.
- **Command `php artisan tor:perbaiki`** memasang template TOR bawaan lalu memperbaiki TOR yang sudah dibuat:
  - TOR yang belum diedit dibangun ulang menjadi kerangka poin. Tanggal generate-nya tetap.
  - TOR yang sudah diketik hanya diganti kop-nya; teks yang diketik tetap ada.
  - TOR bertanda tangan dilewati.
  - `--termasuk-ttd`: TOR bertanda tangan ikut dibangun ulang. Scan-nya tidak berubah.
  - `--timpa-isian`: TOR yang sudah diketik juga dibangun ulang menjadi kerangka poin, dan isiannya hilang.
  - `--dry-run`: hanya menampilkan jumlah, tanpa mengubah apa pun.
- Pendukung: `DocumentGenerator::rebuild()` membangun ulang satu dokumen dari template yang berlaku sambil menjaga tanggal generate. `App\Support\TorKop` berisi kop formulir TOR.
- **Test:** `RepairTorDocumentsTest`.

#### 37. Label "Penyusun" pada Lembar Pengesahan TOR
- Di Lembar Pengesahan TOR, tulisan "User" di atas nama pembuat usulan/pengadaan diganti **"Penyusun"**. Berlaku untuk SPK/PJ (di bawah "Disusun oleh:") dan SPPL (kolom kanan).
- TOR yang belum diedit ikut berubah saat dibuka. Untuk TOR yang sudah diedit, `php artisan tor:perbaiki` mengganti "User" menjadi "Penyusun" bersama kop-nya, tanpa menyentuh isian lain.
- `tor:perbaiki` mengenali label "User" meskipun selnya sudah diubah editor (ada `style`, atau dibungkus `<span>`/`<b>`). Command ini juga:
  - menampilkan semua template TOR aktif, dengan opsi `--nonaktifkan-template-lain` untuk mematikan template TOR selain bawaan;
  - menyediakan `--detail` untuk melihat tiap TOR: bertanda tangan, diedit, tindakan, dan apakah masih "User".
- TOR yang sudah punya scan bertanda tangan hanya diperbaiki dengan `--termasuk-ttd`.

#### 38. Semua Tanggal TOR = Tanggal Terbit TOR, Lokasi Kendari
- Semua tanggal di TOR memakai **Tanggal Terbit TOR** yang diisi user, atau tanggal generate bila kosong:
  - TANGGAL di sampul, Tanggal di identitas program, dan tanggal di Lembar Pengesahan memakai `{{tanggal_terbit_tor}}` (contoh: 06 Februari 2023);
  - tahun di pita sampul memakai `{{tahun_terbit_tor}}`;
  - Tanggal Terbit di kop memakai `{{tanggal_terbit}}` (06 - 02 - 2023).
- Lokasi di Lembar Pengesahan statis **"Kendari, <tanggal>"**, tidak lagi menyebut unit tujuan.
- Template diperbarui paksa oleh migrasi `date_the_tor_by_its_issue_date_in_kendari`. Untuk TOR yang sudah diedit, `tor:perbaiki` menyesuaikan tanggal sampul, tanggal identitas, dan baris "Kendari, tanggal"; isian lain tetap.
- **Test:** `TorHeaderTest`, `RepairTorDocumentsTest`, `TorDocumentTemplateTest`.

#### 39. Total Tabel Berita Acara Negosiasi
- **SPPL** (tabel "Harga Sebelum/Setelah Nego"): rumus sudah benar. TOTAL HARGA = Σ (Qty × Harga Satuan), sebelum dan sesudah nego, dihitung dari Rincian Item.
- **SPK/PJ** (lampiran "Rincian Hasil Negosiasi Harga"): sebelumnya tabel ini tidak dihitung sama sekali; Qty, harga, Sub Total, PPN, dan Total hanya titik-titik. Sekarang tabelnya digambar dari Rincian Item (`ItemTableRenderer::negoBreakdown`):
  - Jumlah per baris = Qty × Harga Negosiasi;
  - Sub Total = Σ Jumlah;
  - PPN = 12% × Sub Total;
  - Total Harga Akhir = Sub Total + PPN, beserta terbilangnya.
- `ItemTableRenderer::VERSION` naik ke 3, sehingga BA Negosiasi yang belum diedit digambar ulang saat dibuka.
- **Test:** `BaNegosiasiTotalTest`.

#### 40. Lembar Pengesahan TOR: Huruf Besar, Tanpa Jarak Judul–Jabatan
- Baris kosong (`small-gap`) antara judul ("DIPERIKSA/DIKETAHUI OLEH:", "DISUSUN OLEH:", "DISETUJUI OLEH:") dan jabatan dihapus. Jarak yang tersisa hanya ruang tanda tangan di atas nama.
- Semua teks pada form tanda tangan ditulis huruf besar (judul, jabatan seperti ASMAN OPERASI / PENYUSUN / ASMAN ENGINEERING / MANAGER, dan nama). Huruf besar ditulis langsung, bukan lewat CSS, sehingga tetap bertahan saat diedit atau diunduh.
- `tor:perbaiki` kini menggambar ulang seluruh Lembar Pengesahan pada TOR yang sudah diedit (`DocumentGenerator::torApprovalPage`): judul, "Kendari, tanggal terbit", dan tanda tangan. Isian poin-poin tetap.
- **Test:** `TorHeaderTest`, `TorSignatureTest`, `RepairTorDocumentsTest`.

#### 41. Baris Kelompok Tabel BA Negosiasi SPPL Di-merge
- Baris kelompok ("A | Material & Tools Tangki 50 KL") kini berisi huruf di kolom NO dan nama kelompok yang di-merge (`colspan="7"`) sampai kolom terakhir. Sebelumnya diikuti enam sel kosong.
- Parser BA Negosiasi (`parseNegotiationItems`) mengenali baris kelompok yang di-merge, sehingga kelompok tidak hilang saat dokumen disimpan dari editor.
- Dokumen yang sudah diedit kini ikut menggambar ulang tabel itemnya dari Rincian Item saat dibuka (teks lain tetap). `ItemTableRenderer::VERSION` naik ke 4, sehingga BA Negosiasi yang sudah ada langsung memakai tampilan baru. Dokumen bertanda tangan tidak diubah.
- **Test:** `BaNegosiasiTotalTest`.

#### 42. Template Berita Acara Tahap "Proses SMART SCM & Berita Acara" Mengikuti Formulir Unit
- Enam template diganti sesuai formulir UP Kendari. Semuanya memakai logo `/logo/sidebar-logo.png`, kop "PT PLN Nusantara Power / UP KENDARI", dan nama penanda tangan huruf besar.
  1. **BA Pemberian Penjelasan (Aanwijzing)**: Nomor …/BAP/612/UPKD, bagian I–V (Penjelasan, Pertanyaan & Jawaban, Perubahan/Koreksi, Kesimpulan, Penutup). Tanda tangan: peserta (calon mitra) di kiri; UP Kendari di kanan (TL Pengadaan – Team Leader Pengadaan, PIC Pelaksana – Junior Officer Pengadaan).
  2. **Lampiran BAPP – Catatan Hasil Pembukaan Penawaran**: tabel kelengkapan (Dokumen Teknis a–l, Dokumen Kewajaran Harga, Kesimpulan Akhir, Paraf Peserta) dengan **satu kolom per calon mitra** (A/L), plus keterangan A/TA dan L/TL.
  3. **BA Evaluasi Teknis (Lampiran 3)**: Evaluasi Kualifikasi dan Pembuktian Kualifikasi (Teknis), dokumen a–l per calon mitra (M), Kesimpulan MEMENUHI, dan User Peminta.
  4. **BA Evaluasi Harga (Lampiran 4)**: Hasil Evaluasi Penawaran (Surat Penawaran Harga M, Kesimpulan LULUS, **Urutan Harga Penawaran** dari harga penawaran termurah).
  5. **BA Evaluasi Administrasi, Teknik dan Harga** (Hasil Evaluasi): pemasukan penawaran dan harganya, evaluasi administrasi/keuangan/teknis/penawaran, **urutan harga terkoreksi beserta % terhadap HPS**, HPS (+PPN 12%), keputusan; ditandatangani TL Pengadaan, TL ICC, PIC Perencana, dan PIC Pelaksana.
  6. **BA Klarifikasi Teknik**: Nomor …/BAK/612/UPKD, tabel peserta dengan nomor surat penawaran, butir 1–4, dan tanda tangan peserta serta UP Kendari.
- Data diisi otomatis dari calon mitra (nama, nomor surat penawaran, nilai penawaran), pejabat (TL Pengadaan = peninjau pelaksanaan atau TL Pengadaan aktif; TL ICC = peninjau perencanaan atau TL ICC aktif), PIC, nomor dan tanggal RKS, metode pengadaan (bawaan "Pengadaan Langsung"), serta hari/tanggal/bulan/tahun yang dieja dari tanggal dokumen (`App\Support\TenderDocuments`).
  - Placeholder baru: `{{hari_dokumen}}`, `{{tanggal_dokumen_terbilang}}`, `{{bulan_dokumen}}`, `{{tahun_dokumen_terbilang}}`, `{{tanggal_rks}}`, `{{metode_pemilihan}}`, `{{nama_pejabat_pelaksana}}`, `{{nama_pejabat_perencana}}`, `{{jumlah_peserta}}`, `{{daftar_peserta}}`, `{{daftar_peserta_ttd}}`, `{{tabel_peserta_penawaran}}`, `{{tabel_pembukaan_penawaran}}`, `{{tabel_evaluasi_teknis}}`, `{{tabel_evaluasi_harga}}`, `{{tabel_pemasukan_penawaran}}`, `{{tabel_hasil_administrasi}}`, `{{tabel_hasil_keuangan}}`, `{{tabel_hasil_teknis}}`, `{{tabel_hasil_penawaran}}`, `{{tabel_urutan_harga}}`.
  - Tanda evaluasi (A, L, M, LULUS, MEMENUHI) diisi sebagai hasil umum dan dapat dikoreksi di editor dokumen. Tanpa calon mitra, tabel menyediakan tiga baris kosong.
- Migrasi `put_the_tender_berita_acara_templates_in_place` mengganti keenam template terpasang (paksa). Dokumen yang belum diedit mengikuti saat dibuka; yang sudah diedit tetap, dan dapat diganti dengan "Muat Ulang dari Template".
- Semua template bawaan dan template aktif di database sudah memakai logo `sidebar-logo.png`.
- **Test:** `TenderBeritaAcaraTest`; `BeritaAcaraDocumentTest` disesuaikan dengan judul baru.
- **Test:** `TorHeaderTest`, `RepairTorDocumentsTest`.

#### 43. Data Master Manager Unit: Pejabat Unit Layanan
- 27 pejabat Unit Layanan ditambahkan ke Data Master → Manager Unit lewat seeder `UnitLayananManagerSeeder` (juga dipanggil `MasterDataSeeder`). Nama di kolom Nama, jabatan di kolom Jabatan, dan unit di kolom Keterangan:
  - **ULPLTD WUA WUA** (5): Manager UL, TL Pemeliharaan, TL Operasi, TL OPHAR PLTD Langara, TL K3L.
  - **ULPLTD POASIA** (4): Manager UL, TL Pemeliharaan, TL Operasi, TL K3L.
  - **ULPLTDG KOLAKA** (8): Manager UL, TL Pemeliharaan, TL Operasi, TL K3L, TL OPHAR PLTM Sabilambo, PLTD Lanipa Nipa, PLTM Mikuasi, PLTG Kolaka.
  - **ULPLTD BAU BAU** (10): Manager UL, TL Operasi, TL Pemeliharaan, TL K3L, TL OPHAR PLTD Raha, PLTD Ereke, PLTD Wangi Wangi, PLTM Winning, PLTM Rongi, PLTD Pasarwajo.
- Urutannya ditaruh setelah data yang sudah ada (`max(sort_order) + 1` dst.), sehingga Manager UP Kendari yang menandatangani dokumen (`{{nama_manager}}`, yaitu manager aktif dengan urutan terkecil) tidak berubah.
- Hanya baris yang belum ada yang ditambahkan (dicocokkan dengan nama, termasuk yang sudah dihapus). Perubahan atau penghapusan oleh administrator tetap dipertahankan saat seeder dijalankan ulang.
- Ejaan yang dirapikan dari daftar: PPOASIA → POASIA, WIINNING → WINNING, PLM RONGI → PLTM RONGI.
- **Menjalankan:** `php artisan db:seed --class=UnitLayananManagerSeeder --force`.
- **Test:** `UnitLayananManagerSeederTest`.

#### 44. Jabatan Manager Unit Dipilih dari Dropdown Bertingkat
- Isian Jabatan pada Tambah/Ubah Manager kini dropdown (`App\Enums\UnitManagerLevel`), urut dari yang tertinggi:
  1. **MANAGER**: jabatan tertinggi; tanpa unit.
  2. **MANAGER UL**: memegang beberapa unit (pilih banyak).
  3. **TL**: satu bidang di beberapa unit. Pilih **Bidang** (`App\Enums\TeamLeaderField`: Pemeliharaan, Operasi, K3L) dan beberapa unit.
  4. **TL OPHAR**: memegang 1 unit (pilih satu).
- Unit diambil dari Data Master **Unit Tujuan** (tabel pivot `target_unit_unit_manager`, berurutan sesuai pilihan). Isian Bidang/Unit hanya tampil bila jabatannya membutuhkan (`visible` pada `MasterField`).
- Kolom `position` kini ditulis otomatis dari pilihan: "MANAGER", "MANAGER UL", "TL PEMELIHARAAN", "TL OPHAR PLTD LANGARA" (nama unit dari Unit Tujuan). Tabel menampilkan kolom **Unit**.
- Validasi: TL wajib bidang dan minimal 1 unit; Manager UL wajib minimal 1 unit; TL OPHAR wajib tepat 1 unit. Pilihan yang tertinggal dari jabatan lain diabaikan, dan Manager tidak memegang unit.
- `{{nama_manager}}` di dokumen hanya mengambil pejabat berjabatan **MANAGER** (aktif, urutan terkecil), sehingga Manager UL/TL tidak pernah tercetak sebagai Manager UP Kendari.
- Migrasi `arrange_unit_managers_by_level` menambah kolom `level` dan `field`, membaca jabatan lama menjadi tingkat dan bidang, lalu menautkan unit pejabat Unit Layanan (`UnitLayananManagerSeeder::arrange()`):
  - **WUA WUA**: PLTD Wua Wua, PLTD Langara.
  - **POASIA**: PLTD Poasia, PLTD Poasia Containerized.
  - **KOLAKA**: PLTD Kolaka, PLTD Lanipa, PLTM Sabilambo, PLTM Mikuasi.
  - **BAU BAU**: PLTD Bau Bau, Raha, Ereke, Wangi Wangi, Winning, PLTM Rongi, PLTD Pasar Wajo.
  - TL OPHAR ditautkan ke unitnya, dan jabatannya mengikuti nama di Unit Tujuan (mis. TL OPHAR PLTD WINNING, TL OPHAR PLTD LANIPA, TL OPHAR PLTD PASAR WAJO).
  - **PLTG Kolaka** belum ada di Unit Tujuan, sehingga RIZAL JHON belum punya unit.
  - Pejabat yang sudah punya unit atau tingkatnya sudah diubah administrator tidak disentuh.
- **Test:** `UnitManagerLevelTest`, `UnitLayananManagerSeederTest`; `MasterDataManagementTest` disesuaikan.

#### 45. Template Surat Mitra di Keuangan: Unduh (Word), lalu Unggah
- Langkah Keuangan yang dibuktikan dengan unggahan kini menawarkan tombol **Unduh Template (Word)** bila langkahnya adalah salah satu surat mitra. Surat tidak digenerate: mitra memasang kop perusahaannya, melengkapi, menandatangani, lalu berkasnya diunggah kembali di langkah yang sama (`App\Support\FinanceLetters`, rute `procurements.checklists.template`).
- Langkah dikenali dari namanya, termasuk langkah yang dibaca dari kontrak:

| Surat (jenis dokumen) | Langkah yang menawarkan |
|---|---|
| Surat Jalan (`surat-jalan`) | nama memuat "Surat Jalan" |
| Surat Pengantar Penyerahan Pekerjaan (`surat-pengantar-penyerahan`) | "Surat (Pengantar) Penyerahan Pekerjaan" |
| Berita Acara Serah Terima Pekerjaan / BASTP (`berita-acara-serah-terima`) | "Berita Acara Serah Terima" / "Serah Terima Pekerjaan", termasuk langkah yang mengunggah dokumen upload-only (BAST) |
| BA Pemeriksaan / Penyelesaian Pekerjaan (`berita-acara-pemeriksaan`) | "Berita Acara Pemeriksaan …" / "Berita Acara Penyelesaian …" |
| Surat Pernyataan Garansi Material (`surat-pernyataan-garansi`) | "Surat (Pernyataan) Garansi …", kecuali "Garansi Pekerjaan" |
| Surat Permohonan Pembayaran (`surat-permohonan-pembayaran`) | "Permohonan Pembayaran" |

- **Isi otomatis:**
  - **Kop:** kotak bertuliskan "[ KOP SURAT PERUSAHAAN ]".
  - **Nama direktur:** tertulis "( NAMA DIREKTUR )".
  - **Kontrak:** jenis kontrak (Surat Perintah Kerja (SPK) / Surat Perjanjian / Surat Pesanan), nomor kontrak, dan tanggal kontrak (tanggal dokumen kontrak digenerate).
  - **Data pengadaan:** nama pekerjaan (huruf besar), nilai termasuk PPN beserta terbilangnya, rekening, dan masa garansi.
  - **Surat Jalan:** tabel barang dari Rincian Item (5 baris kosong bila belum ada).
  - **Penerima (Data Master Manager Unit):** unit tujuan; "Up / Mengetahui" = Manager UL yang memegang unit itu; penerima = TL OPHAR unit itu, atau TL Pemeliharaan Unit Layanannya.
  - **Judul BA:** mengikuti langkahnya (Pemeriksaan Barang / Pemeriksaan Pekerjaan / Penyelesaian Pekerjaan).
  - **BASTP:** PIHAK PERTAMA = Manager UP Kendari (`{{nama_manager}}`), PIHAK KEDUA = Direktur mitra; kolom materai 10.000 di sisi pelaksana.
  - **Data yang belum ada:** tercetak garis titik-titik.
- Placeholder baru: `{{unit_penerima}}`, `{{up_penerima}}`, `{{nama_penerima}}`, `{{nama_manager_penerima}}`, `{{tabel_surat_jalan}}`, `{{judul_berita_acara}}`, `{{nama_berita_acara}}`; `{{nomor_kontrak}}`, `{{tanggal_kontrak}}`, `{{jenis_dokumen_kontrak_judul}}` kini juga terisi pada surat mitra.
- Template tersimpan di Data Master → Template Dokumen (grup `keuangan`, file `resources/document-templates/keuangan/*.html`) dan dapat diubah administrator. Kelima jenis dokumen tidak ditawarkan di panel Generate dan ditolak oleh permintaan generate.
- File Word dibuat dari HTML (`App\Support\WordDocument`): tampilan cetak A4, gaya template dipindah ke head, dan live field ditulis sebagai teks biasa.
- Tombol juga muncul pada langkah yang mengunggah dokumen upload-only (mis. BAST), di atas daftar dokumennya; langkah dengan dokumen yang digenerate tidak ditawari.
- **Migrasi:** `add_the_partner_letters_for_keuangan` (jenis dokumen + template) dan `add_the_handover_report_for_keuangan` (BASTP). **Test:** `FinanceLettersTest`.

#### 46. TOR Dua Versi Tanda Tangan: SPPL Tiga Orang, SPK/PJ Empat Orang (Dipastikan)
- Satu template TOR (`umum.tor`); halaman Lembar Pengesahan (`{{pengesahan_tor}}`) mengikuti format kontrak:
  - **SPPL (3):** Diperiksa/Diketahui Asman bidang user (kiri), Disusun Penyusun/user (kanan), lalu Disetujui Manager di bawah.
  - **SPK dan PJ (4):** Disusun Penyusun/user, lalu Diperiksa/Diketahui Asman bidang user (kiri) dan Asman Engineering (kanan), lalu Disetujui Manager.
- **Perbaikan:** TOR yang narasinya sudah diketik (revisi > 0) kini juga menggambar ulang halaman Lembar Pengesahan dari data saat dibuka atau saat data pengadaan berubah. Bila Jenis Kontrak diganti (mis. SPK menjadi SPPL), jumlah penanda tangannya ikut berubah, dan narasi yang diketik tetap utuh (`DocumentGenerator::redrawTorApproval`). TOR yang sudah memiliki scan bertanda tangan tidak berubah.
- **Test:** `TorHeaderTest` (`test_an_spk_or_pj_tor_is_signed_by_four_and_an_sppl_tor_by_three`, `test_a_typed_tor_follows_a_change_of_contract_format`).

#### 47. Editor Dokumen: Tab Seperti Word dan Toolbar Lebih Lengkap
- **Tab tidak lagi memindahkan fokus atau halaman** (sebelumnya browser memindahkan fokus ke elemen berikutnya, sehingga halaman melompat). Di editor dokumen (`visual-editor.tsx`), termasuk TOR:
  - Di sel tabel: Tab / Shift+Tab pindah ke sel berikut / sebelumnya, seperti sebelumnya.
  - Di butir daftar: Tab menjorokkan butir, Shift+Tab mengembalikannya.
  - Di teks biasa: Tab menyisipkan jarak satu tab (spasi tak terputus, sehingga tetap terlihat di PDF); Shift+Tab mengurangi indentasi.
- **Toolbar ditambah:** coret, superskrip, subskrip, ukuran huruf (8–24 pt), warna huruf, stabilo, hapus format, rata kiri / tengah / kanan / kiri-kanan, serta tambah / kurangi indentasi.
  - Ukuran dan warna ditulis sebagai style inline agar terbaca PDF.
  - Pilihan teks diingat, sehingga pemilih warna tetap mewarnai teks yang dipilih.

#### 48. Isian Nomor RKS, HPE, dan UPB di Checklist Perencanaan
- Langkah **RKS**, **HPE**, dan **UPB** pada checklist perencanaan kini masing-masing punya isian **Nomor RKS / Nomor HPE / Nomor UPB** (jenis isian baru `rks_number`, `hpe_number`, `upb_number` pada `ChecklistInput`; kolom `procurements.rks_number`, `hpe_number`, `upb_number`).
- Sama seperti isian lain: langkah baru bisa dicentang dan perencanaan baru bisa diajukan setelah nomornya diisi. Langkah yang sudah tercentang tetapi nomornya kosong dihitung belum selesai.
- **Dokumen:**
  - `{{nomor_rks}}` memakai nomor yang diisi; bila kosong, tetap diturunkan dari No Kontrak seperti sebelumnya.
  - Placeholder baru `{{nomor_hpe}}` (bila kosong: nomor nota dinas usulan + "-HPE(A)") dan `{{nomor_upb}}` (bila kosong: nomor nota dinas usulan). Template HPE dan UPB kini memakainya pada baris Nomor.
- **Migrasi:** `add_document_numbers_to_planning_steps` (kolom, pemasangan isian pada ketiga langkah bila belum diberi isian lain oleh administrator, dan sinkron template HPE/UPB). **Test:** `PlanningDocumentNumbersTest`.

#### 49. Monitoring dalam Folder per Mitra, Monitoring Kontrak, dan Filter Tahun/Bulan
- **Monitoring Pengadaan, Amandemen, dan Delivery Order** kini dibuka sebagai **folder per mitra** (nama mitra disamakan tanpa beda huruf besar/kecil dan spasi; mitra yang paling baru aktif di depan; folder **Belum Ada Mitra** di akhir). Tampilannya sama dengan folder Penilaian Penyedia.
  - **Isi folder:**
    - **Pengadaan:** jumlah pekerjaan dan berapa yang selesai.
    - **Amandemen / DO:** jumlah amandemen/DO, jumlah pekerjaan, dan berapa yang terbit.
  - **Klik folder** (`?mitra=`): Monitoring Pengadaan menampilkan daftar pekerjaan mitra itu (tabel yang sama seperti sebelumnya). Amandemen dan DO menampilkan tabel yang **dikelompokkan per pekerjaan** (baris judul No/nama pekerjaan, lalu Amandemen I, II, ... / DO ke-1, 2, ...).
  - **Filter tetap berlaku:** kartu status, pencarian, dan filter tetap ada, baik di tampilan folder maupun di dalam folder. Tombol **Semua Mitra** kembali ke folder dengan filter yang sama.
- **Monitoring Kontrak** (baru, menu Monitoring, `monitoring/kontrak`, hak `menu.monitoring`): folder per **mitra yang sedang terkontrak**, yaitu pengadaan yang sudah bernomor kontrak (bukan PGD/USL), punya mitra, dan status progresnya bukan Selesai/Batal.
  - Isi folder: No Kontrak, pekerjaan, direksi, jenis (SPK/PJ/SPPL), nilai, masa pelaksanaan beserta sisa/lewat hari, dan status.
  - Filter: cari, jenis kontrak, direksi pekerjaan, tahun/bulan.
- **Filter Tahun dan Bulan** di seluruh halaman daftar (`App\Support\FilterPeriod`, komponen `PeriodFilter`):
  - Daftar Pengadaan, Perencanaan, Pelaksanaan, Penunjukan PIC, Approval, Laporan, Monitoring Pengadaan, dan Monitoring Kontrak: tanggal pengadaan didaftarkan (`created_at`), lewat filter bersama `ProcurementFilters` / `ProcurementFilterBar`.
  - Monitoring Amandemen / DO: tanggal amandemen/DO dibuat.
  - Arsip Dokumen: tanggal dokumen digenerate.
  - Penilaian Penyedia: tanggal formulir dibuat.
  - Pilihan tahun dimulai dari data paling awal sampai tahun ini; bulan tanpa tahun berarti bulan itu di setiap tahun.
- Pencarian filter bersama kini juga mencocokkan **nama mitra**.
- **Test:** `ContractMonitoringTest` (disesuaikan dengan folder, ditambah folder pengadaan, Monitoring Kontrak, dan filter tahun/bulan).

#### 50. Berita Acara SMART SCM per Metode Pengadaan (Pengadaan Langsung vs Penunjukan Langsung / Lelang)
- **Jenis dokumen kini bisa dibatasi per Metode Pengadaan** (pivot `document_type_selection_method`; Data Master → Jenis Dokumen, isian **Hanya untuk Metode Pengadaan**, kolom **Metode**). Kosong berarti semua metode. Pengadaan yang metodenya belum dipilih Rendan dianggap **Pengadaan Langsung** (`DocumentType::appliesTo`).
- **Langkah "Proses SMART SCM & Berita Acara"** memuat BA semua metode secara berurutan (`App\Support\TenderBeritaAcara::STEP`). Setiap pengadaan hanya diminta BA metodenya:

| Metode | BA |
|---|---|
| Pengadaan Langsung | BA Aanwijzing, Lampiran BAPP, BA Evaluasi Teknis (Lampiran 3), BA Evaluasi Harga (Lampiran 4), BA Evaluasi Administrasi, Teknik dan Harga, BA Klarifikasi (seperti sebelumnya) |
| Penunjukan Langsung, Lelang 1 Tahap 1 Sampul, Lelang 1 Tahap 2 Sampul | BA Pemberian Penjelasan (Aanwijzing) versi lelang, Lampiran BAPP, Evaluasi Kualifikasi Administrasi (Lampiran 1), Keuangan (Lampiran 2), Teknis (Lampiran 3) versi lelang, Lampiran 4 Harga, BA Evaluasi ATH, BA Klarifikasi, BA Negosiasi Penawaran, BA Hasil Pengadaan, Nota Dinas Usulan Calon Pemenang, BA Penetapan Pemenang, Pengumuman Pemenang, SPPBJ |
| Tambahan khusus Lelang 1 Tahap 2 Sampul | BA Pembukaan Penawaran Sampul 1, Pengumuman Hasil Evaluasi Sampul 1, BA Pembukaan Penawaran Sampul 2 |

- Lampiran BAPP, Lampiran 4 Harga, BA Evaluasi ATH, dan BA Klarifikasi sementara dipakai bersama semua metode, karena versi lelangnya belum dikirim (dianggap sama). Bila nanti ada versi lelangnya, batasi dokumen lama ke Pengadaan Langsung di Data Master atau lewat migrasi.
- **Template** baru di `resources/document-templates/lelang/*.html` (grup `lelang`), mengikuti formulir unit:
  - Semua memakai logo `sidebar-logo.png`.
  - Nomor surat titik-titik (mis. `..../BAPPS2/612/UPKD/{tahun}`).
  - Hari/tanggal dieja.
- **Data otomatis** (`App\Support\LelangDocuments`):
  - **Pemenang** = calon mitra yang dipilih sebagai pelaksana, atau penawaran termurah.
  - **Harga:** penawarannya (format 2.274.589.800,00), harga setelah negosiasi termasuk PPN beserta terbilang, dan persentase terhadap **HPS termasuk PPN**.
  - **Metode penyampaian:** Satu Tahap Satu/Dua Sampul.
  - **Tabel:** Lampiran 1–3 (dokumen a–g / a–d / a–h per calon mitra, tanda M, kesimpulan LULUS/MEMENUHI; tahun laporan keuangan = tahun lalu; kriteria CSMS = level risiko CSMS pengadaan), nilai penawaran, hasil evaluasi sampul 1, nominasi (pemenang = Nominator ke-1; NPWP titik-titik), negosiasi, negosiasi terhadap HPS, urutan harga terhadap HPS, dan pengumuman pemenang (kolom sampul 1/2 hanya untuk 2 sampul).
  - **Penanda tangan:** TL Pengadaan, PIC Pelaksana, Manager, user/penyusun (Tim Teknis / USER), dan direktur pemenang.
- **Migrasi:** `add_tender_berita_acara_per_selection_method` (pivot, 13 jenis dokumen baru, batasan metode, tautan ke langkah dengan urutan, dan pemasangan template grup `lelang`). Seeder `MasterDataSeeder` mengikuti `TenderBeritaAcara`.
- **Test:** `TenderMethodDocumentsTest`; `MethodSpecificTemplateTest` disesuaikan (hanya menghitung jenis dokumen buatannya sendiri).

#### 51. Rapikan Tampilan Monitoring dan Filter Daftar
- **Folder mitra (Pengadaan, Amandemen, DO, Kontrak):** halaman terisi sampai bawah layar dan pagination selalu di bagian paling bawah, seperti di Penilaian Penyedia (`partner-folder-grid.tsx`).
- **Kartu status tanpa baris ganjil** (`resources/js/lib/layout.ts`):
  - `evenColumns()` memilih jumlah kolom (4 sampai 7) yang menyisakan tempat kosong paling sedikit di baris terakhir, misalnya 21 status menjadi 7 × 3.
  - `cardBasis()` membuat kartu baris terakhir tetap memenuhi lebar.
  - Dipakai di kartu status Monitoring Pengadaan dan ringkasan Amandemen/DO/Kontrak.
- **Menu Laporan dihapus dari grup Monitoring di sidebar.** Halaman, rute, dan hak aksesnya tetap ada.
- **Filter Pelaksanaan, Perencanaan, dan semua halaman yang memakai `ProcurementFilterBar`:**
  - Lebar setiap filter mengikuti panjang labelnya.
  - Isi pilihan tidak lagi melebarkan kolom (`w-0 min-w-full`).
  - Mulai layar `xl`, semua filter muat dalam satu baris; bila sempit, label turun ke baris kedua, bukan filternya.
  - Juga diterapkan pada Tahun/Bulan (`period-filter.tsx`) dan filter Monitoring Kontrak/Amandemen/DO.

#### 52. Cover RKS Baru (Sesuai Contoh)
- **Semua RKS** (template `rks.spk`, `rks.tender`, `pj.rks-jasa`, `umum.rks`) memakai cover yang sama seperti contoh, dari atas ke bawah:
  - Garis biru diagonal di pojok kiri atas dan kanan bawah. Biru muda dan biru tua langsung bersambung, tanpa garis putih pembatas.
  - **PT PLN NUSANTARA POWER / RENCANA KERJA DAN SYARAT-SYARAT / (RKS)**.
  - **NOMOR :** `{{nomor_rks}}` (dari isian No RKS di checklist, atau diturunkan dari No Kontrak) dan **TANGGAL :** `{{tanggal_dokumen}}`, huruf kapital.
  - Logo PLN Nusantara Power.
  - Nama pekerjaan `{{nama_pengadaan}}` dalam huruf kapital.
  - Pita biru di bawah berisi **UNIT PEMBANGKITAN KENDARI** dan `{{tahun}}`; narasi "Satuan Supply Chain Management 2025" pada contoh sudah diganti.
- **Gambar latar:** `public/image/rks-cover.png` (A4, 150 dpi), ditarik sebesar margin halaman (atas 20 mm, kiri 15 mm, atau 22 mm untuk RKS PJ) sehingga PDF-nya penuh sampai tepi kertas.
- **Teks cover** tetap teks biasa sehingga bisa diedit di editor.
- **Halaman kosong setelah cover** di RKS SPK/Tender dihilangkan (`page-break-after: auto` karena bab berikutnya sudah memulai halaman baru).
- **Di editor dokumen dan editor template:** gambar cover tampil sampai tepi kertas dan dipotong di bawah cover supaya tidak menutupi Daftar Isi (`app.css`, `template-document.ts`).
- **Migrasi `put_the_new_cover_on_every_rks`:**
  - Memperbarui keempat template RKS.
  - Template RKS yang sudah diubah administrator tetap menyimpan perubahannya; hanya cover lamanya yang diganti.
  - Dokumen RKS yang sudah dibuat sebelumnya tidak berubah; buat ulang dokumennya untuk mendapatkan cover baru.
- **Test:** `RksCoverTest` (baru). `MethodSpecificTemplateTest` dan `RksPjJasaTest` disesuaikan dengan judul cover baru.

#### 53. Editor Visual Seperti Word: Zoom, Pengaturan Halaman, dan Area Edit Lebih Luas
Berlaku di **Edit Dokumen** (pengadaan) dan **editor Template Dokumen** (Data Master).

- **Lembar kertas sesuai ukuran asli:**
  - Lebar, tinggi, dan margin mengikuti pengaturan halaman dokumen.
  - Batas halaman (dari mesin PDF) dan jarak antarlembar mengikuti margin.
  - "Batas Halaman" dan cover RKS juga mengikuti margin.
- **Zoom** di bilah status bawah:
  - Tombol − / +, pilihan 50–200%, dan **Sesuai lebar**.
  - Ctrl + gulir mouse juga mengubah zoom.
  - Pilihan zoom diingat di browser.
  - Bila belum pernah memilih, layar sempit otomatis memakai **Sesuai lebar**.
  - Zoom hanya tampilan; tidak pernah ikut tersimpan.
- **Pengaturan Halaman** (ikon di toolbar atau klik keterangan halaman di bilah status):
  - Ukuran kertas: A4, F4/Folio, Letter, Legal.
  - Orientasi: Potret / Lanskap.
  - Margin: preset (Standar dokumen 20/15 mm, Normal, Sempit, Sedang, Lebar) atau angka sendiri per sisi (mm), dengan sketsa lembar.
  - **Bawaan template** mengembalikan pengaturan asli.
  - Menggantikan menu "A4 Potret/Lanskap" lama di editor template.
- **Penyimpanan pengaturan halaman:**
  - Disimpan di dokumen/template sebagai satu blok `<style data-page-setup>@page { size; margin }</style>` (`resources/js/lib/page-setup.ts`).
  - Blok ini diletakkan paling akhir sehingga mengalahkan `@page` template.
  - PDF (unduh, pratinjau cetak, dan pembagian halaman di editor) dicetak dengan kertas dan margin itu.
  - Dokumen tanpa blok ini tidak berubah.
  - Dokumen yang dibuat dari template ber-blok ikut membawanya.
- **Footer PDF** (judul, nomor halaman, footer SPK, dan amandemen) kini diukur dari tepi bawah/kanan lembar. Pada A4 posisinya sama seperti sebelumnya; pada F4/Legal tetap di bawah.
- **Area edit lebih luas:**
  - Info dokumen dipadatkan menjadi satu baris.
  - Judul dokumen dibuat sebaris dengan labelnya.
  - Area kertas setinggi layar.
  - Tombol **Layar penuh** (Esc untuk keluar) di kedua editor.
- **Test:** `DocumentPageSetupTest` (baru):
  - Kertas A4/F4/Legal lanskap sampai ke PDF.
  - Blok pengaturan menang atas `@page` template.
  - Margin dan kertas mengubah jumlah halaman.
  - Posisi footer tetap di F4.

#### 54. Garis Tabel Surat Pesanan yang Hilang di PDF
- **Masalah:** kolom **Batas Waktu Penyerahan** pada Surat Pesanan digabung (rowspan) untuk semua baris barang. Bila tabel menyambung ke halaman berikutnya, mesin PDF tidak menggambar garis sel gabungan itu (garis bawah di akhir halaman dan kolomnya di halaman berikut hilang).
- **Perbaikan** (`DocumentPdfRenderer::withRowSpansPerSheet`):
  - Saat PDF dibuat, dokumen dibaca halaman per halaman terlebih dahulu.
  - Sel gabungan yang melewati batas halaman dipotong menjadi satu sel gabungan per halaman, masing-masing dengan isi yang sama (tanggal tampil di setiap halaman), sehingga garis tabel lengkap di tiap halaman.
  - Berlaku untuk semua tabel dengan sel gabungan. Tabel yang muat di satu halaman tidak diubah.
  - Isi dokumen yang tersimpan dan editor tidak berubah.
- **Cache PDF:** `LAYOUT_VERSION` dinaikkan ke 4, sehingga PDF yang sudah ter-cache dibuat ulang.
- **Test:** `MergedCellPageBreakTest`.

#### 55. Checklist Perencanaan sampai Pembayaran sebagai Tabel Langkah (UX Tahap 1)
Hanya tampilan. Database, rute, dan aturan server tidak diubah; semua aksi memakai endpoint yang sudah ada.

- **Tab Perencanaan, Pelaksanaan, Penyerahan, dan Pembayaran** memakai komponen `ChecklistSteps` (`resources/js/components/procurement/checklist-steps.tsx`).
  - `ChecklistPanel` lama tidak dipakai lagi di halaman pengadaan; `ChecklistDocumentActions` di dalamnya tetap dipakai.
  - Pada Penyerahan/Pembayaran, menu ⋯ juga berisi "Unduh template surat (Word)".
- **Pesan penutup banner per tahap:**
  - Perencanaan: siap diajukan ke TL ICC.
  - Pelaksanaan: siap diajukan ke TL Pengadaan.
- **Langkah dengan banyak dokumen** (mis. Proses SMART SCM & Berita Acara, lebih dari 3 dokumen):
  - Di tabel diringkas menjadi "x dari y dokumen lengkap" dengan bilah kemajuan dan nama dokumen berikutnya.
  - Di panel samping, bila kebutuhan lebih dari 6, hanya yang belum lengkap yang didaftar.
- **Isian ditulis dengan bahasa sederhana:** "Tanggal mulai & jumlah hari", "Pelaksana & rekening bank", "Masa garansi (bulan)", "Nomor & tanggal nota dinas", "Nomor kontrak".
- **Banner "Langkah berikutnya"**:
  - Menunjuk langkah wajib pertama yang belum selesai.
  - Menampilkan apa yang masih kurang dan satu tombol aksi.
  - Bila semua langkah wajib selesai, menampilkan pesan bahwa perencanaan siap diajukan.
- **Tabel langkah** dengan kolom No | Langkah | Yang dibutuhkan | Status | Aksi. Di ponsel berubah menjadi daftar bertumpuk.
- **Status dibaca dari data**:
  - Status: Selesai, Siap ditandai selesai, Perlu dilengkapi, Belum mulai, Opsional.
  - Sumber data: isian, berkas, dan dokumen bertanda tangan.
  - Tanda selesai tetap lewat tombol "Tandai selesai" dengan validasi server yang sama.
- **Isian nomor (RKS/HPE/UPB/kontrak) bisa diketik langsung di tabel**; tekan Enter atau ✓ untuk menyimpan.
- **Satu tombol utama per baris**:
  - Isi data / Generate / Unggah TTD / Tandai selesai / Lihat.
  - Aksi lain ada di menu ⋯: buka detail, pratinjau/unduh dokumen, tandai belum selesai.
- **Klik langkah membuka panel samping** berisi:
  - Daftar yang dibutuhkan, lalu bagian bernomor "Isi data", "Unggah berkas", dan "Dokumen" (memakai komponen form/unggah/dokumen yang sudah ada).
  - Tombol Tandai selesai, dinonaktifkan dengan keterangan bila belum lengkap.
  - Tombol "Langkah berikutnya".
- **Panel tetap terbuka setelah menyimpan** (halaman dimuat ulang), dan pesan penolakan dari server ditampilkan.

#### 56. Amandemen & DO sebagai Tabel dengan Panel Samping
Hanya tampilan. Endpoint, aturan persetujuan, dan database tidak diubah.

- **Komponen bersama** di `resources/js/components/procurement/request-board.tsx`:
  - `useRememberedPanel`: panel yang terbuka diingat 60 detik agar muncul lagi setelah halaman dimuat ulang karena menyimpan.
  - `NextActionBanner`, `PanelSection`, dan `StageDots`.
- **Banner "Perlu tindakan Anda"**:
  - Menyebut amandemen/DO pertama yang menunggu pengguna, beserta tugasnya.
  - Contoh tugas: Lengkapi, Perbaiki, Tinjau, Proses (Rendan), Terbitkan; disertai yang masih kurang.
  - Tombolnya langsung membuka panel.
- **Tabel daftar** (terbaru di atas):
  - Amandemen: Amandemen | Nomor & tanggal | Perubahan (jumlah pasal) | Status (label + titik tahap "TL · 2/5") | Aksi.
  - DO: DO | Nomor & tanggal | Item & nilai | Status | Aksi.
  - Satu tombol sesuai tugas; menu ⋯ berisi pratinjau/unduh/edit dokumen.
- **Panel samping per amandemen/DO**:
  - Tahapan (Pengusul › TL › Asman › … › Terbit), "Tugas Anda", dan catatan pengembalian.
  - Bagian bernomor sesuai peran: isi permohonan, unggah dokumen, ajukan / periksa permohonan, keputusan / Nota Dinas DO, teruskan / data DO & pasal, terbitkan.
  - Diakhiri riwayat persetujuan.
  - Form yang dipakai tetap form yang sama seperti sebelumnya.
- **Tombol "Ajukan Amandemen" / "Ajukan DO"** langsung membuka panel draf baru setelah dibuat.
- **Daftar Harga Satuan Kontrak (DO)**:
  - Bila masih kosong, tampil paling atas dengan banner "Langkah pertama: Isi Daftar Harga Satuan Kontrak".
  - Bila sudah terisi, dipindah ke bawah tabel.
- **Tab yang dipilih di halaman pengadaan kini tersimpan di alamat (`?tab=`)**, sehingga setelah menyimpan apa pun halaman kembali ke tab yang sama. Sebelumnya halaman kembali ke tab tahap berjalan.

#### 57. Stepper Tahap dan Hambatan Pengajuan (UX Tahap 2)
Hanya tampilan. Database, rute, aturan pengajuan/persetujuan, dan data yang dikirim server tidak diubah.

- **Stepper tahap menggantikan deretan 8 tab** (`resources/js/components/procurement/stage-stepper.tsx`):
  - Usulan › Perencanaan › Pelaksanaan › Penyerahan › Pembayaran, masing-masing bertanda ✔ selesai, nomor biru sedang berjalan, abu-abu belum, atau 🔒 terkunci.
  - Ringkasan per tahap, mis. "2/2 dokumen", "Disetujui TL ICC", "4/8 langkah", "Menunggu TL Pengadaan", "Dikembalikan", "Lunas", "Terkunci".
  - Tahap terkunci tetap bisa dibuka untuk dilihat.
  - Titik merah menandai tahap yang menunggu tindakan Anda (mengajukan/menyetujui, mencatat lunas).
- **Amandemen, Delivery Order, dan Riwayat Approval** menjadi tombol sekunder di bawah stepper, dengan jumlah dan titik merah bila ada yang menunggu Anda.
- **Kartu Persetujuan Perencanaan, Persetujuan Pelaksanaan, dan Proses Pembayaran** kini menyebut setiap hal yang belum lengkap, bukan hanya jumlahnya:
  - Klik nama langkah → pindah ke tab tahapnya dan langsung membuka panel langkah itu.
  - "(data identitas)" → ke Edit Identitas Pengadaan.
  - "(tab dokumen pengguna)" → ke tab Usulan.
  - Bila tidak ada hambatan, tampil catatan hijau "siap diajukan" di atas tombol Ajukan.
- **Banner selesai di tabel langkah** Perencanaan/Pelaksanaan menampilkan tombol "Ajukan Persetujuan" / "Ajukan ke TL Pengadaan" (endpoint yang sama dengan kartu) bagi yang berhak mengajukan.
- **Di ponsel:**
  - Stepper bisa digeser ke samping dan tahap yang dipilih otomatis terlihat.
  - Bila Anda bisa mengajukan/menyetujui, muncul pintasan di bawah stepper yang menggulir ke kartu persetujuan.

#### 58. Panel Kanan, DO Bertahap, dan Perbandingan Pasal (UX Tahap 3)
Hanya tampilan. Database, rute, aturan, dan pesan server tidak diubah.

**A. Panel kanan halaman pengadaan**
- **Satu kartu "Persetujuan"** (`approval-panel.tsx`) berisi Perencanaan lalu Pelaksanaan:
  - Tahap yang sudah lewat cukup satu baris (mis. "✔ Disetujui 18 Agu · Bastial"), bisa dibuka untuk detail.
  - Tahap terkunci menyebut kapan terbuka.
  - Tahap yang sedang berjalan terbuka penuh.
- **Urutan kolom kanan:** Persetujuan → Status Progres → PIC. Di desktop kolom ini menempel saat halaman digulir.
- **Istilah diseragamkan:**
  - "Ajukan ke TL ICC" / "Ajukan ke TL Pengadaan".
  - "Kembalikan untuk Revisi" (sebelumnya "Tolak").
- **Keputusan dua langkah** di semua persetujuan (perencanaan, pelaksanaan, amandemen, DO; `decision-controls.tsx`):
  - "Setujui" tombol utama, dengan "Tambah catatan" opsional.
  - "Kembalikan untuk Revisi" membuka kotak "Yang harus diperbaiki" yang wajib diisi sebelum "Kirim Pengembalian".
- **Status Progres dipadatkan:** hanya status sebelumnya, sekarang, dan berikutnya, plus "Lihat semua status".
- **"Batalkan Pengadaan" dan "Arsipkan"** pindah ke menu ⋯ di judul halaman.
  - Pembatalan lewat dialog yang meminta alasan.
  - "Cabut Pembatalan" tetap di kartu Status.
- **Kartu PIC tampil sebagai nama**, dengan tombol "Ubah" bagi yang berhak. Bila PIC belum ditunjuk, pilihan langsung terbuka.
- "Tandai Pengadaan Selesai" pindah ke bawah kartu Persetujuan.

**D. Notifikasi:** semua aksi di halaman pengadaan ternyata sudah mengirim notifikasi dari server ("Isian tersimpan", "Checklist diperbarui", "Permohonan DO diajukan", dst.), jadi tidak ditambah agar tidak dobel.

**B. Delivery Order** (`delivery-order-items.tsx`)
- **Ringkasan nilai kontrak** di atas tabel DO: Nilai kontrak (nilai setelah nego), DO terbit, Sedang diproses/draf, dan Sisa, dengan bilah kemajuan dan peringatan bila terlampaui.
- **Pilih item berupa tabel daftar harga:**
  - Cari, filter "hanya yang dipilih", kelompok sebagai baris judul, input volume per item, jumlah per baris, dan total berjalan.
  - Peringatan (bukan blokir) bila total DO melebihi sisa nilai kontrak.
  - Dipakai di permohonan dan di penerbitan Laksdan.
  - Volume kosong atau 0 berarti tidak dipesan; item yang sama tidak terulang (sesuai aturan server).
- **Permohonan DO menjadi wizard 3 langkah:** ① Pilih item → ② Nota Dinas usulan (+ unggah) → ③ Periksa & ajukan.
  - Tiap langkah menyimpan sebelum lanjut.
  - Posisi langkah diingat setelah halaman dimuat ulang.
- **Daftar Harga Kontrak bisa "Tempel dari Excel":**
  - Kolom: Kelompok, Uraian, Part Number, Satuan, Harga (atau 4/3 kolom).
  - Baris judul dilewati; format "Rp 1.234.500,00" terbaca.
- Sisa per item belum ditampilkan karena daftar harga tidak menyimpan kuantitas kontrak; perlu kolom database baru bila diinginkan.

**C. Amandemen:** pasal yang diubah ditampilkan berdampingan **Semula | Menjadi** dengan perbandingan per kata.
- Kata yang dihapus dicoret merah, kata baru ditandai hijau.
- Tanda yang sama juga muncul langsung di editor pasal Laksdan saat mengetik.

**Tab Usulan** (`proposal-documents.tsx`, juga dipakai di halaman Usulan Pekerjaan) kini memakai pola yang sama:
- Banner "Langkah berikutnya" untuk dokumen yang belum terunggah, atau catatan hijau bila keduanya sudah terunggah.
- Tabel TOR dan Nota Dinas Usulan: Yang dibutuhkan, nama berkas, Status, satu tombol (Generate / Unggah TTD / Unggah / Lihat), dan menu ⋯ (pratinjau / unduh / edit).
- Panel samping berisi tombol dan berkas dokumen.
- Hambatan "(tab dokumen pengguna)" di kartu Persetujuan langsung membuka panel dokumennya.

### Header Tabel Tidak Diulang di Setiap Halaman

- **Masalah:** dompdf (dan fitur cetak browser) mengulang `<thead>` di atas setiap halaman yang dilewati tabel. Akibatnya header tabel barang Surat Pesanan tampil lagi di halaman 2 dan seterusnya.
- **Perbaikan:** `DocumentGenerator::withoutRepeatedTableHeaders()` mengubah `<thead>` menjadi `<tbody>` pada keluaran `printableHtml()`. Fungsi itu dipakai untuk PDF, pratinjau, dan cetak semua dokumen, sehingga header hanya tercetak sekali di awal tabel.
  - Gaya header tetap sama karena semua gayanya inline.
  - Template dan dokumen tersimpan tidak diubah, begitu pula editor dan ekspor Word.
- **Cache:** `DocumentPdfRenderer::LAYOUT_VERSION` dinaikkan ke `'5'` supaya PDF lama dibuat ulang.
- **Test:** `TableHeaderOncePerTableTest`. Test ini juga membuktikan perilaku lama: sebelum perbaikan, header tergambar sekali di setiap halaman.

### Sidebar "Portal Saya" dengan Pin & Rincian Item Gaya Excel

- **Sidebar tersembunyi di balik tab "Portal Saya"** (`components/portal-tab.tsx`, dipasang di `app-sidebar-layout.tsx`):
  - **Bentuk tab:** tab vertikal di tepi kiri tengah layar.
  - **Membuka:** didekati kursor (area hover diperlebar) atau diklik membuka sidebar sambil **menggeser konten**, tidak menutupinya. Di ponsel, tab membuka sheet sidebar.
  - **Tidak disematkan:** sidebar menutup sendiri 400ms setelah kursor keluar dari sidebar (`scheduleClose`/`cancelClose` di `ui/sidebar.tsx`).
  - **Disematkan:** tombol pin di pojok atas sidebar (`app-sidebar.tsx`). Sidebar tetap tampil, tidak menutup saat kursor keluar, dan pilihan ini disimpan di cookie baru `sidebar_docked`. Tombol yang sama melepas pin.
  - **Header & Ctrl+B:** tombol sidebar di header dan Ctrl+B ikut menyematkan atau menutup (`setOpen` = pin).
  - **Bawaan untuk semua pengguna:** tidak disematkan. `HandleInertiaRequests` membaca `sidebar_docked` (dulu `sidebar_state`), dan cookie ini dikecualikan dari enkripsi di `bootstrap/app.php`.
  - **Konteks sidebar:** `pinned`, `unpin()`, `openForAWhile()`, `scheduleClose()`, `cancelClose()`. Sidebar memakai `collapsible="offcanvas"` (dulu "icon"). Saat tertutup, konten tetap diberi jarak `ml-2`.
  - **Tablet & ponsel (< 1024px, `useIsCompact()` di `hooks/use-mobile.tsx`):** sidebar dibuka sebagai panel geser di atas halaman dengan latar gelap (Sheet), sehingga konten tidak terdorong dan tidak sesak. Ketuk di luar panel untuk menutup. Tombol pin tidak tampil di mode ini.
  - **Tablet landscape / layar sentuh ≥ 1024px:** mode desktop (menggeser konten). Sidebar yang dibuka tanpa pin juga tertutup saat diketuk atau diklik di luarnya, karena di layar sentuh tidak ada kursor yang "keluar".
  - **Diuji di 768/820px:** tab Portal Saya tidak menutupi isi halaman (ada di margin kiri) dan tidak ada geser halaman ke samping.
- **Rincian Item bergaya lembar Excel** (`item-list-card.tsx`). Hanya tampilan yang berubah; fungsi tidak berubah.
  - Garis sel di semua sisi (`border-collapse`).
  - Kotak isian tanpa bingkai yang mengisi penuh selnya (`h-px` pada sel + `h-full` pada isian).
  - Sel yang sedang diisi bergaris biru tebal (`focus:shadow-[inset_0_0_0_2px_var(--primary)]`), seperti sel aktif Excel.
  - Kolom No abu-abu seperti nomor baris Excel, dan baris yang sedang diedit tersorot.
  - Header dan baris total abu-abu.

### Zoom Touchpad & Daftar Template Berfilter

- **Pinch touchpad di editor template (dan Editor Visual dokumen):**
  - **Penyebab utama:** dropdown persen zoom (`ZoomControls`, Radix Select) mengirim nilai kosong saat zoom berada di antara pilihan bakunya. Nilai kosong itu dibaca sebagai 0 lalu dibulatkan ke batas minimum, sehingga pinch selalu jatuh ke 30%.
  - **Perbaikan dropdown:** nilai kosong atau tidak valid kini diabaikan.
  - **Perbaikan gerakan (`usePinchZoom` di `zoom-controls.tsx`, dipakai `useWheelZoom` dan editor template):**
    - Pinch mengubah zoom sebesar gerakannya (`exp(-deltaY × 0.01)`), dikumpulkan dari nilai terbaru agar tidak hilang karena pembulatan atau render.
    - Satu putaran roda mouse + Ctrl tetap 10%.
- **Daftar Template Dokumen** (`master-data/document-templates`) kini berhalaman, 20 per halaman (`DataPagination`), dengan pencarian dan filter di server (`DocumentTemplateController::filters()` / `filtered()`):
  - **Pencarian (`q`):** nama template atau nama jenis dokumen, dengan jeda 300ms.
  - **Jenis Dokumen (`jenis`).**
  - **Metode (`metode`), Format Kontrak (`format`), Kategori (`kategori`):** pilihan "semua" berarti template yang berlaku untuk semua (nilai kosong).
  - **Status (`status`):** aktif atau nonaktif.
  - **Asal (`asal`):** `bawaan` (`library_key` terisi) atau `buatan` (dibuat di sini).
  - Tombol **Reset**, dan keadaan kosong khusus ketika tidak ada yang cocok.
  - Prop baru: `filters`, `filterOptions`. `templates` kini berbentuk `Paginated`.
- **Test:** `DocumentTemplateListTest`.

### Geser Garis Kolom, Enter di Sel, & Tab Awal Editor

- **Geser garis kolom seperti Word** (`components/document-editor/column-resize.ts`, hook `useColumnResize`). Berlaku di Editor Visual dokumen (`visual-editor.tsx`) dan di editor template Data Master (`template-editor.tsx`, di dalam iframe).
  - **Cara pakai:** arahkan kursor ke garis antara dua kolom sampai berubah menjadi ↔, lalu tarik. Kolom kiri melebar dan kolom kanan menyempit, sedangkan lebar tabel tetap. Garis tepi luar tabel tidak bisa ditarik.
  - **Batas:** lebar minimum kolom 16px. Sel gabungan (`colspan`/`rowspan`) dipetakan dengan benar.
  - **Zoom:** skala dibaca dari rasio ukuran layar dan ukuran tata letak tabel, jadi tepat untuk zoom `transform` (dokumen) maupun CSS `zoom` (template).
  - **Penyimpanan lebar:** lebar ditulis sebagai persen di `style.width` setiap sel satu-kolom pada dua kolom itu (dibaca dompdf). Untuk tabel `table-layout: fixed`, lebar juga ditulis ke `<colgroup>` (dibaca browser).
  - **Setelah dilepas:** perubahan diteruskan ke editor (`emit`); di template dengan event `input`.
  - Sudah dicek: PDF (dompdf) mengikuti lebar baru walau ada `colgroup`.
  - Catatan: tabel Surat Pesanan menulis ulang `thead`-nya sendiri saat item berubah, sehingga lebar di baris judul tabel itu bisa kembali ke bawaan.
- **Enter di dalam sel tabel item kini bertahan:**
  - **Penyebab:** saat BA Negosiasi disimpan, tabel item dibaca menjadi Rincian Item dan `<br>` diubah menjadi spasi, lalu semua tabel item digambar ulang.
  - **Pembacaan:** `DocumentGenerator::cellLines()` menyimpan baris baru sebagai `
`. Pembungkusan teks dari sumber HTML tetap dianggap spasi.
  - **Penggambaran:** uraian digambar dengan `nl2br` di `ItemTableRenderer`, Surat Pesanan, DO, dan Surat Keuangan.
  - **Rincian Item:** kolom uraian kini `Textarea` yang membesar otomatis (Enter = baris baru; nama kelompok tetap satu baris).
  - Test `SpplExecutionTest::test_a_line_break_in_an_item_name_keeps_the_words_apart` disesuaikan: kini mengharapkan baris baru, bukan spasi.
- **Tab awal editor dokumen:** selalu **Editor Visual**, bukan Rincian Item (`document-editor.tsx`).
- **Test:** `ProcurementItemsTest::test_a_line_typed_with_enter_in_a_cell_stays_after_saving` dan `test_the_source_wrapping_of_a_cell_is_no_line_break`.

### Nomor Kontrak Diisi di Identitas Pengadaan

- **Pindah tempat:** nomor kontrak (`procurements.number`) tidak lagi diketik di langkah **Lampiran Surat Pesanan**, tetapi di kartu **Identitas Pengadaan**, pada field **Nomor Kontrak** (`components/procurement/contract-number-field.tsx`).
  - Ada tombol "Pakai nomor otomatis" dari format kontrak.
  - Cara simpan: Enter atau ✓. Esc membatalkan.
  - Untuk yang tidak berhak mengisi, field tampil sebagai teks biasa begitu nomor sudah ada.
- **Yang boleh mengisi:** PIC Pelaksana, TL Pengadaan, atau administrator (policy `updateContractNumber`: perencanaan sudah disetujui dan belum diserahkan ke Keuangan).
  - Rute: `procurements.contract-number.update` (`PUT procurements/{id}/nomor-kontrak`), lewat `ContractNumberController` dan `UpdateContractNumberRequest`.
  - Aturan validasi sama seperti sebelumnya (`numberRules()` dipakai bersama `UpdateChecklistInputRequest`): wajib, unik, dan bukan nomor registrasi PGD/USL.
  - Setiap perubahan tercatat di riwayat aktivitas.
  - Untuk yang berhak mengisi, field mengisi satu baris penuh kartu (maks. `max-w-md`) agar nomor lengkap terlihat saat diketik.
- **Langkah checklist tetap menagih nomor kontrak**, jadi alur tidak berubah:
  - Kebutuhannya kini tertulis "Nomor kontrak (di Identitas Pengadaan)".
  - Tombol **Isi Nomor Kontrak** (di baris langkah dan di banner "Langkah berikutnya") menutup panel, menggulir ke kartu Identitas, dan membuka field-nya (`focusContractNumber()`).
  - Panel langkah menampilkan nomor saat ini dan tombol **Isi/Ubah di Identitas Pengadaan**.
  - Panel samping bisa ditutup dari luar lewat `closeRememberedPanels()` (`request-board.tsx`).
- **Test:** `ContractNumberTest`.

### Nomor Kontrak SPPL Pindah ke Langkah Surat Pesanan

- **Perubahan:** pada SPPL, isian **Nomor kontrak** kini ditagih di langkah **Surat Pesanan**, bukan lagi di **Lampiran Surat Pesanan**. SPK/PJ tetap di langkah **Kontrak**.
- **Isian dibatasi per format kontrak:**
  - Kolom baru `checklist_items.input_contract_number_format_id`: isian sebuah langkah bisa diminta dari satu format kontrak saja. Kosong berarti semua format.
  - Langkah Surat Pesanan dipakai SPK, PJ, dan SPPL, tetapi nomor kontrak hanya diminta dari SPPL. SPK/PJ tetap melewati Surat Pesanan tanpa isian.
  - Lewat `ChecklistItem::inputFor($procurement)`, yang dipakai `ProcurementController::checklistPayload`, `ChecklistController` (isian dan centang), `UpdateChecklistInputRequest`, dan `Procurement::pendingRequiredPlanningChecklists`.
  - Di **Data Master → Item Checklist**, ada isian baru **Isian Hanya untuk Format Kontrak** (pilihan "Semua format" atau satu format).
- **Nilai lama tidak hilang:** nomor kontrak tersimpan di pengadaan (`procurements.number`), bukan di langkah. Jadi nomor yang dulu diisi di Lampiran langsung tampil terisi di langkah Surat Pesanan, dan pekerjaan yang sudah berjalan tidak perlu mengisi ulang.
- **Migrasi `move_sppl_contract_number_input_to_surat_pesanan`:**
  - Langkah Surat Pesanan mendapat isian nomor kontrak khusus SPPL, dan isian itu dilepas dari Lampiran Surat Pesanan.
  - Bila langkah Surat Pesanan sudah dihapus di Data Master, langkah itu dipulihkan **khusus untuk SPPL** beserta dokumen Surat Pesanannya. SPK/PJ diberi pengecualian supaya tidak berubah.
  - Bila langkah itu dinonaktifkan, dilewati SPPL, atau sudah diberi isian lain oleh administrator, pilihan administrator dihormati dan nomor tetap ditagih di Lampiran.
  - Pekerjaan SPPL yang berjalan mendapat langkah ini: sebagai langkah yang harus dikerjakan bila pelaksanaannya masih dikerjakan, atau langsung selesai bila sudah diajukan, disetujui, atau dibayar, supaya tidak ada yang tertahan.
  - `down()` mengembalikan isian ke Lampiran.
- **Seeder:** `MasterDataSeeder` memasang isian di Surat Pesanan (khusus SPPL). Bila langkah Surat Pesanan dihapus pengguna, isian tetap di Lampiran seperti sebelumnya.
- **Test:** `ContractNumberInputTest`.

### Huruf Kelompok (A/a) & Kelompok Tanpa Item

- **Huruf kelompok bisa besar atau kecil:** pilihannya disimpan per pengadaan di kolom baru `procurements.group_letters` (`upper` sebagai bawaan, atau `lower`) lewat migrasi `add_group_letters_to_procurements`.
  - Berlaku di semua tabel item pengadaan itu: BA Negosiasi, SPK, HPE, UPB, Evaluasi Harga, Lampiran, Surat Pesanan (`generateSuratPesananTbody`), dan Delivery Order.
  - Lewat `Procurement::groupLetter()` dan `ItemTableRenderer::apply(..., $lowerLetters)`.
  - **Cara mengubah di Rincian Item editor dokumen:** pilih **Huruf kelompok: A, B, C / a, b, c** di bawah tabel (muncul kalau ada kelompok), atau klik huruf di kolom NO.
  - Pratinjau langsung digambar ulang (`items-preview` menerima `group_letters` dan memakainya di memori saja). Pilihannya tersimpan bersama **Simpan Perubahan** (`group_letters` di `UpdateDocumentRequest`), lalu semua tabel digambar ulang.
- **Kelompok tanpa item kini tetap tampil:**
  - **Masalah sebelumnya:** nama kelompok hanya menempel pada item, sehingga kelompok yang belum punya item hilang dari Editor Visual dan dokumen.
  - **Penyimpanan:** kelompok kosong disimpan sebagai **baris judul**, yaitu baris `procurement_contract_items` tanpa uraian (`ProcurementContractItem::isHeading()`). Kalau kelompok itu kemudian diberi item, baris judulnya otomatis terhapus.
  - **Siapa yang membaca baris judul:** relasi baru `Procurement::itemRows()` memuat baris judul, dan hanya dipakai editor Rincian Item serta penggambar tabel. Relasi `contractItems()` tetap mengabaikannya, jadi DO, Keuangan, nilai setelah nego, dan jumlah item tidak berubah.
- **Draf Rincian Item tidak hilang saat pindah tab:** tab yang tidak aktif dilepas dari halaman. Sebelumnya, isian yang belum disimpan (misalnya kelompok baru) hilang dari tabel isian setelah membuka Editor Visual lalu kembali, padahal drafnya masih ada di belakang layar. Kini `ItemListCard` menerima `draft` (baris yang belum disimpan dari editor dokumen) dan membangun tabel dari draf itu (`rowsFromDraft`).
- **Test:** `ProcurementItemsTest`, yaitu `test_the_groups_can_be_lettered_in_lower_case_in_every_table`, `test_the_draft_table_tries_the_lettering_without_keeping_it`, `test_only_upper_or_lower_lettering_is_taken`, dan `test_a_group_without_items_yet_still_prints_its_heading`.

### Tabel Langkah Menyesuaikan Tablet

- **Masalah:** di tablet (misalnya iPad landscape) tabel langkah checklist berantakan. Kolom Langkah dan Yang Dibutuhkan terjepit dan teksnya saling menimpa. Penyebabnya: tata letak tabel aktif berdasarkan lebar layar (`md:`), padahal kolom utama menyempit karena ada panel kanan (Persetujuan/Status).
- **Perbaikan:** tabel kini memakai container query, yaitu menyesuaikan lebar kartunya sendiri.
  - Kartu tabel diberi `@container`.
  - Checklist semua tahapan dan tab Usulan (`checklist-steps.tsx`, `proposal-documents.tsx`) tampil sebagai tabel mulai lebar kartu `@4xl` (56rem).
  - Tabel Amandemen dan DO (`amendment-tab.tsx`, `delivery-order-tab.tsx`) mulai `@3xl` (48rem).
  - Di bawah lebar itu, tiap langkah tampil bertumpuk (nama → yang dibutuhkan → status → aksi), seperti di ponsel.
- **Hasil pengecekan:** di 1180px kartu selebar 513px tampil bertumpuk dan rapi. Di 1920px tetap tabel lima kolom.
- **Audit seluruh halaman di lebar tablet** (820/1024/1180px, plus 1440px untuk desktop): halaman dipindai otomatis untuk mencari teks yang saling menimpa, teks terpotong, dan halaman yang bisa digeser ke samping.
  - **Halaman bisa digeser ke samping** (sampai 241px) di Approval, Perencanaan, Pelaksanaan, Keuangan, Penunjukan PIC, Pengguna, Hak Akses, dan Laporan. Penyebabnya: `<main>` (`SidebarInset`) adalah flex item tanpa `min-w-0`, sehingga melebar mengikuti tabel lebar.
    - Perbaikan: `components/app-content.tsx` memberi `min-w-0`. Tabel lebar kini bergulir di kotaknya sendiri.
  - **Teks "Semua" terpotong** di filter. Lebar minimum dinaikkan:
    - Filter Tahun 6.5rem dan Bulan 8.5rem (`period-filter.tsx`).
    - Filter pilihan lain `min-w-28` (`procurement-filter-bar.tsx`, `contract-monitoring.tsx`, `monitoring/contracts.tsx`).
  - **Kolom identitas pengadaan** (`identity-panel.tsx`) kini menyesuaikan lebar kartu (2/3/4 kolom lewat `@container`), bukan layar, sehingga nilai panjang tidak terpotong di tablet.
  - **Baris daftar harga kontrak di tab DO** memakai grid 6 kolom mulai lebar kartu `@2xl`.

### Proses Request Penilaian Sekali Klik & Panel Kirim ke Penilai

- **Tombol Proses & Siapkan WhatsApp** ada di setiap request baru (panel Request Penilaian Vendor). Rutenya `vendor-assessments.requests.process` (`POST penilaian-penyedia/permintaan/{id}/proses`). Sekali klik:
  1. Membuat formulir penilaian dari data request, sama dengan isian otomatis form Buat Penilaian. Tgl Formulir memakai `VendorAssessmentRequestController::FORM_DATE` = 2024-06-10, seperti yang diisi form itu.
  2. Menautkan request ke penilaiannya, sehingga request pindah ke folder mitra.
  3. Membuat tautan tanda tangan untuk setiap lembar aktif lewat `AssessmentSigningService::issueForEverySheet()`. Penerimanya ditentukan `AssessmentForm::recipientFor()`:
     - **Lembar dengan pilihan nama:** nama pertama yang berlaku pada Tgl BASTP. Contohnya lembar Pengadaan: FIRMAN.
     - **Direksi Pekerjaan:** nama yang dipilih vendor di request, lengkap dengan nomornya. Kalau request tidak memilih, lembar ini dibuat tanpa penerima.
     - **Lembar tanpa daftar:** nama penilai tetap, tanpa nomor.
  4. Membuka halaman penilaian.
  - Request yang sudah diproses hanya diarahkan ke penilaiannya, tanpa membuat penilaian kedua.
  - Tombol **Buat Penilaian** (cek dan ubah isian dulu) tetap ada.
- **Panel Kirim ke Penilai** (`components/assessment-send-panel.tsx`) ada di halaman penilaian, di atas tab. Isinya satu daftar semua lembar: penerima dan nomornya, status, tombol **Kirim WA**, dan ✎ untuk membuka tab lembar itu (tempat mengganti penerima).
  - **Status:** Sudah ditandatangani / Sudah dinilai / Belum ada tautan / Tautan dibatalkan / Kedaluwarsa / Sudah dibuka penilai / Penerima belum dipilih / Nomor belum ada / Terkirim, belum dibuka / Siap dikirim.
  - **Kirim berikutnya:** membuka WhatsApp untuk lembar berikutnya yang belum dikirim dari browser ini. Tanda "terkirim" disimpan di localStorage `vendor-assessment-sent:{id}`, karena database tidak mencatat pengiriman lewat WhatsApp.
  - **Siapkan Tautan (n):** muncul kalau ada lembar tanpa tautan. Rutenya `vendor-assessments.links.store-all` (`POST penilaian-penyedia/{id}/tautan`). Hanya membuat tautan yang belum ada; tautan yang sudah ada dan lembar yang sudah dinilai penuh tidak disentuh.
  - Lembar yang sudah dinilai penuh dihitung selesai dan tidak dikirimi.
- **Pesan WhatsApp disatukan:** `VendorAssessmentInvitation::whatsappUrl()` kini memuat Tanggal Kontrak, Amandemen, Tanggal BASTP, Denda, dan Lembar. Panel per lembar memakai `whatsapp_url` dari server, bukan lagi menyusun pesan sendiri.
- **Database:** tidak ada perubahan.
- **Test:** `VendorAssessmentRequestProcessTest`.

### Direksi Pekerjaan pada Request Penilaian Vendor

- **Field baru di form request publik** (`/permintaan-penilaian`): vendor wajib memilih **Direksi Pekerjaan**, letaknya tepat di bawah Tgl BASTP.
  - Pilihannya hanya nama (tanpa nomor HP), diambil dari daftar nama lembar **Direksi Pekerjaan** (Data Master → Lembar Penilai, kode `direksi-pekerjaan`).
  - Disimpan di `vendor_assessment_requests.work_director_name`.
  - Tampil di panel Request Penilaian Vendor.
  - Saat dibuat penilaian, nama ini masuk ke **Catatan internal** ("Direksi Pekerjaan: …"), seperti Termin dan Nilai Tagihan.
- **Nama disaring menurut Tgl BASTP:** tiap nama di **Pilihan Nama Penilai** bisa diberi tanggal **Tidak muncul s.d. BASTP**.
  - Disimpan di JSON `assessment_forms.assessor_hidden_until`, dengan kunci nama tanpa nomor HP.
  - Nama tidak ditawarkan bila Tgl BASTP ≤ tanggal itu. Selama Tgl BASTP belum diisi, pilihan Direksi Pekerjaan **terkunci** ("Isi Tgl BASTP terlebih dahulu"), supaya nama yang dibatasi tanggal tidak sempat tampil.
  - Isi awal dari migrasi: WINANDO PANDIANGAN s.d. 1 Jul 2026, TAUHID ALI s.d. 1 Agu 2026, TANWIR s.d. 1 Sep 2026.
  - Saringan yang sama berlaku di dropdown Nama Penilai lembar Direksi Pekerjaan dan halaman tanda tangan WhatsApp.
  - Validasi `App\Rules\OfferedWorkDirector`.
- **Dihapus (salah tangkap maksud):** field Direksi Pekerjaan di form admin Buat/Ubah Penilaian, beserta sinkronisasinya ke lembar dan cetakan.
  - Kolom `vendor_assessments.work_director_name` dibuang lewat migrasi `drop_work_director_from_vendor_assessments`. Migrasi aman dijalankan, baik kolom itu sudah ada maupun belum.
- **Helper dan komponen:** `AssessmentForm::nameOf()`, `optionsFor()`, `namesWithHiding()`, `workDirectorSheet()`; `components/work-director-select.tsx`; field `list` `MasterDataPage` dengan `rowDate`.
- **Test:** `VendorAssessmentRequestTest`, `VendorAssessmentWorkDirectorTest`.

### Pratinjau PDF di Ponsel

- **Masalahnya:** Chrome di Android tidak punya penampil PDF di dalam halaman, dan browser di iOS hanya menampilkan halaman pertama. Desktop Chrome yang disetel "unduh PDF" juga tidak bisa menampilkannya.
- **Perilaku sekarang:** di kondisi tersebut, tab Pratinjau Cetak menggambar PDF memakai **pdf.js** (`pdfjs-dist`, komponen `pdf-canvas-viewer.tsx`).
  - Setiap halaman digambar ke canvas saat mendekati layar, agar ringan di HP.
  - Tombol **Buka PDF** dan **Unduh PDF** tetap tersedia di atas halaman.
  - Bila pdf.js tidak bisa berjalan, misalnya di browser yang sangat lama, yang tampil hanya kedua tombol itu.
  - Di laptop/desktop tetap memakai penampil PDF bawaan browser.
  - pdf.js dimuat terpisah, hanya saat dibutuhkan.

### Halaman Approval Disederhanakan

- **Tujuan:** halaman Approval hanya untuk meninjau lalu memutuskan, jadi tampilannya dibuat ringkas.
- **Header:** satu kalimat, "Pilih pengajuan, periksa berkasnya, lalu Setujui atau Kembalikan".
- **Antrean dan pencarian:**
  - Tab antrean (Perencanaan, Pelaksanaan, Penyerahan, Pembayaran, Amandemen, DO) beserta jumlah yang menunggu, dan tab Menunggu Keputusan / Riwayat Keputusan.
  - Filter lengkap diganti satu kotak pencarian (nomor atau nama).
- **Daftar kartu ringkas** (15 per halaman): nama pekerjaan; nomor dan bidang serta mitra; pengaju dan waktu; nilai; label "Revisi ke-n". Satu tombol **Tinjau & Putuskan** (atau **Lihat** bila bukan keputusan Anda).
- **Panel tinjauan** (panel samping, layar penuh di tablet / ponsel):
  1. Ringkasan dan catatan revisi sebelumnya.
  2. **Periksa berkas:** pratinjau PDF / gambar langsung di panel, beralih per berkas.
     - Perencanaan / Pelaksanaan: unggahan dokumen tervalidasi tahap itu, atau draf bila belum diunggah.
     - Penyerahan / Pembayaran: berkas checklist tab tersebut.
  - **Pratinjau leluasa:**
    - Panel selebar hampir seluruh layar (maks. 1400 px), dengan tombol **Layar penuh / Perkecil**.
    - Daftar berkas berada di kolom kiri (nama terbaca utuh), dan pratinjau mengisi seluruh tinggi panel (1440×900: ±1100×650 px).
    - Ada tombol **Buka di tab baru** untuk berkas yang sedang dilihat.
    - Di tablet / ponsel, daftar berkas menjadi deretan tombol di atas pratinjau.
  3. **Putuskan:** tombol utama Setujui (label sesuai tahap, mis. "Setujui & Teruskan ke Pembayaran", "Setujui: Lunas & Tutup Pengadaan") dan "Kembalikan untuk Revisi" (catatan wajib). Keputusan memakai rute yang sama dengan kartu Persetujuan di detail pengadaan.
- Amandemen dan DO tetap dibuka di tab masing-masing karena isiannya lebih panjang.
- **Antrean Usulan Pekerjaan di menu Approval** (tab pertama):
  - Berisi usulan yang menunggu keputusan pengguna: TL pengusul; Direksi Pekerjaan bidang, termasuk TL K3 KAM / TL Lingkungan; serta TL di bidang tanpa akun Asman.
  - Panel tinjauan menampilkan TOR, Nota Dinas Usulan, dan dokumen pendukung. Label tombol: "Setujui & Masuk Perencanaan" atau "Setujui & Teruskan ke Direksi Pekerjaan".
  - Setelah memutuskan dari menu Approval, pengguna kembali ke menu Approval.
  - Aturan antrean disatukan di `App\Support\ProposalQueue` dan dipakai menu Usulan, menu Approval, dashboard, serta gerbang menu Approval. Dengan begitu Direksi Pekerjaan / TL tetap menemukan usulan meski menu "Usulan Pekerjaan" tidak tampil di sidebarnya.
  - **Test:** `TeamLeaderApprovalTest::test_the_k3_team_leader_finds_the_staff_proposal_in_the_approval_menu`.
- **Teknis:** prop `reviews` (dibangun di `ApprovalQueueController::review()` / `papers()`); komponen `components/approval-review.tsx` (`ReviewList`, panel tinjauan). **Test:** `ApprovalQueueTest::test_each_submission_carries_what_the_reviewer_reads_before_deciding`.

### Tombol Persetujuan Terlihat di Layar Kecil

- **Masalah:** di layar di bawah 1024px (tablet, atau laptop dengan skala tampilan 125–150%), kolom kanan detail pengadaan turun ke bawah semua tab. Kartu Persetujuan beserta tombol Ajukan / Setujui / Kembalikan berada beberapa layar di bawah (mis. 900px: tombol Setujui di y≈2.530).
- **Perbaikan:** di bawah `lg`, kedua kolom dilebur menjadi satu daftar (`max-lg:contents`) dengan urutan:
  1. Identitas Pengadaan
  2. **Persetujuan**
  3. Tab tahapan
  4. Status Progres dan Penunjukan PIC
- Hasilnya, tombol persetujuan langsung terlihat setelah identitas (900px: y≈749; ponsel 375px: y≈952).
- **Desktop (≥ 1024px) tidak berubah:** kolom kanan tetap di samping dan tetap menempel saat digulir.
- **Teknis:** `pages/procurements/show.tsx` (urutan `max-lg:order-*`); `ApprovalPanel` menerima `className`.
- **Kartu tidak lagi terpotong di layar pendek (≥ 1024px):**
  - Kolom kanan yang menempel dibatasi setinggi layar. Sebelumnya kartu di dalamnya ikut menyusut, sehingga tahap Pembayaran dan tombolnya terpotong.
  - Kini setiap kartu memakai tinggi penuhnya (`[&>*]:shrink-0`), dan kolom kanan bisa digulir sendiri.
  - Diuji pada 1920×950, 1280×600, 1024×700, dan ponsel 375px: tidak ada bagian terpotong, dan tombol Setujui / Kembalikan terjangkau.

### Nama Direktur pada Surat Penyerahan & Pembayaran

- **Masalah:** keenam template surat mitra di tab Penyerahan/Pembayaran menulis "( NAMA DIREKTUR )" sebagai teks tetap, sehingga nama direktur mitra tidak pernah terisi. Surat yang terdampak:
  - Surat Jalan
  - Surat Pengantar Penyerahan
  - Berita Acara Pemeriksaan
  - Berita Acara Serah Terima
  - Surat Pernyataan Garansi
  - Surat Permohonan Pembayaran
- **Perbaikan:**
  - Kedelapan tempat nama direktur (tanda tangan, serta baris "Nama" di BAST dan Pernyataan Garansi) kini memakai `<span style="text-transform: uppercase;">{{nama_direktur}}</span>`, sehingga tercetak huruf besar seperti nama penanda tangan lain.
  - `FinanceLetters::values()` mengisi `nama_direktur` dari Nama Direktur calon mitra. Bila belum diisi, ditampilkan garis titik-titik untuk ditulis tangan (sama seperti data mitra lain), bukan "-".
- **Deploy:** jalankan `php artisan templates:sync --group=keuangan`. Template yang sudah diubah admin tidak ditimpa; untuk itu pakai `--force`, atau ganti teksnya manual di Data Master → Template Dokumen.
- **Test:** `FinanceLettersTest::test_every_letter_names_the_director_or_leaves_a_line_for_it`.

### Dokumen Pendukung Usulan

- Selain **TOR** dan **Nota Dinas Usulan** (wajib), pengusul dapat menambah **Dokumen Pendukung** (opsional): spesifikasi, foto kondisi, penawaran, dsb.
- **Format:** PDF, JPG, PNG, Word, Excel; maks. 20 MB per berkas, hingga 10 berkas sekali unggah.
- **Tempat input:**
  - Form usulan baru, bagian Dokumen Usulan (boleh lebih dari satu berkas, seret atau klik).
  - Halaman Tinjau Usulan: panel **Dokumen Pendukung** dengan tombol **Tambah Dokumen** dan hapus per berkas.
  - Tab pengusul di detail pengadaan menampilkan daftar yang sama.
- **Hak:** hanya pembuat usulan yang menambah atau menghapus, selama usulan belum disetujui (policy `reviseProposal`). Pihak lain (TL, Asman, PIC) hanya melihat dan membuka.
- Penyetuju juga melihatnya sebagai tab "Pendukung · nama berkas" di penampil dokumen.
- Tidak memengaruhi kelengkapan usulan: usulan tetap diteruskan begitu TOR dan Nota Dinas Usulan lengkap.
- **Teknis:**
  - Memakai tabel dan rute lampiran yang sudah ada (`procurement_attachments`, `proposals.attachments.*`); tanpa migrasi.
  - Payload bersama `ProposalDocuments::supporting()`; komponen `components/procurement/supporting-documents.tsx`.
- **Test:** `ProposalFlowTest` (`test_the_proposer_files_supporting_documents_beside_the_tor_and_nota_dinas`, `test_supporting_documents_are_optional_limited_and_closed_after_approval`).

### Posisi Teks di Dalam Sel Tabel (Editor Visual)

- Saat kursor berada di tabel, bar **Aksi Tabel** dan menu melayang di sel kini punya tiga tombol: **teks sel di atas / di tengah / di bawah** (perataan vertikal isi sel).
- Berlaku untuk sel tempat kursor berada, atau semua sel yang tersentuh seleksi bila beberapa sel dipilih sekaligus.
- Tombol yang menyala menunjukkan posisi sel saat ini (dibaca dari tampilan sel, termasuk gaya bawaan template).
- Disimpan sebagai `style="vertical-align: top|middle|bottom"` pada `<td>/<th>`, sehingga ikut ke Pratinjau Cetak, PDF, dan unduhan. Tanpa perubahan database.
- Kode: `CellAlignButtons`, `alignCells`, `selectedCells` di `components/document-editor/visual-editor.tsx`. **Test:** `DocumentEditingTest::test_the_position_of_text_in_table_cells_is_kept_through_to_the_print`.

### Usulan Pekerjaan oleh Direksi Pekerjaan

- **Aturan:** Direksi Pekerjaan (Asman Operasi, Engineering, Pemeliharaan, Business Support) **tidak dapat** mengusulkan pekerjaan. Pengecualian: **TL K3 KAM** dan **TL Lingkungan**, yang berperan Direksi Pekerjaan sekaligus memimpin tim staf.
- **Pembeda berbasis data:** Direksi Pekerjaan boleh mengusulkan hanya bila ia punya staf (ada user dengan `team_leader_id` = dirinya). Bila kelak Asman diberi staf, ia otomatis bisa mengusulkan; bila TL K3/Lingkungan tidak lagi punya staf, haknya hilang. Hak `procurement.propose` per peran tetap dapat diatur di Hak Akses.
- **Kode:** `User::mayProposeWork()` (hak `ProposeWork` + syarat di atas) dipakai di `ProcurementPolicy::create`, flag `proposeOnly` (`HandleInertiaRequests`), `ProcurementController::proposalContext`, `ProcurementValidationRules::isProposalRequest`, dan `ProcurementService::create`. Menu/tombol "Usulkan Pekerjaan" tersembunyi untuk Asman.
- **`StoreProcurementRequest::authorize()`** kini memeriksa izin `create`, sehingga yang tidak berhak langsung mendapat 403 sebelum validasi.
- Persetujuan usulan, amandemen, dan DO oleh Asman tidak berubah.
- **Test:** `TeamLeaderApprovalTest::test_only_the_k3_and_lingkungan_team_leaders_may_propose_among_the_direksi_pekerjaan`; `ProposalFlowTest::test_a_director_proposing_for_their_division_is_approved_at_once` disesuaikan (direksi yang memimpin tim).

### Usulan Pekerjaan: Tampilan Seluruh Pengusul (Super Admin)

- **Siapa:** pemegang hak baru **"Lihat seluruh usulan"** (`proposal.view-all`, grup Pengadaan). Bawaan: hanya Super Admin (Administrator). Hak ini dapat diberikan ke peran lain di **Hak Akses**; peran tersebut juga perlu "Menu Usulan Pekerjaan" agar menunya tampil.
- **Halaman:** menu **Usulan Pekerjaan** (`/usulan`) berganti tampilan untuk pemegang hak ini: tiga tab dengan jumlah per tab, kolom cari (nama pekerjaan, nomor, PRK, nama pengusul), dan tabel berhalaman (15 baris).
  - **Menunggu Persetujuan:** semua usulan yang menunggu TL atau Direksi Pekerjaan, termasuk yang "Belum Lengkap"; yang terlama di atas.
  - **Riwayat Usulan:** semua usulan yang pernah diajukan, terbaru di atas.
  - **Riwayat Keputusan:** semua usulan yang sudah diputuskan TL dan/atau Direksi Pekerjaan, dengan nama dan waktu keputusan di tiap tingkat serta catatan pengembalian.
- Klik baris membuka halaman tinjau usulan seperti biasa.
- **Peran lain tidak berubah:** Asman, TL, pengusul, dan peran lain tetap melihat "Menunggu Persetujuan Anda", "Usulan Saya", dan "Riwayat Keputusan Anda" seperti sebelumnya. Prop `overview` hanya dikirim ke pemegang hak.
- Tanpa migrasi: Administrator selalu memegang semua hak.
- **Kode:** `Permission::ViewAllProposals`, `ProposalController::overview()`, `ProposalOverviewView` di `pages/proposals/index.tsx`.
- **Test:** `ProposalFlowTest::test_the_administrator_follows_every_proposer_in_three_tabs`, `test_other_roles_keep_their_own_proposal_page`, `test_seeing_every_proposal_can_be_given_to_another_role`.

### Label BASTP pada Request Penilaian Vendor

- Kata "BAPP" dihapus dari isian rincian tagihan. Labelnya kini **No BASTP** dan **Tgl BASTP**.
- Perubahan berlaku di form publik `/permintaan-penilaian`, petunjuk pilihan Direksi Pekerjaan ("Isi Tgl BASTP terlebih dahulu"), panel Request Penilaian Vendor, catatan internal penilaian ("No BASTP: …"), dan pesan validasi.
- Kolom database (`bastp_number`, `bastp_date`) tidak berubah.
- "Lampiran BAPP" (Berita Acara Pembukaan Penawaran) pada dokumen tender adalah dokumen lain dan tetap memakai namanya.

### Persetujuan Berjenjang Usulan: Staf → TL → Direksi Pekerjaan

**Aturan:**
- Usulan staf **selalu** disetujui TL atasannya dulu, baru Direksi Pekerjaan (Asman) bidangnya. Contoh: Staf Energi Primer → TL Energi Primer → Asman Operasi.
- **Pengecualian:** staf K3 KAM dan staf Lingkungan langsung ke TL K3 / TL Lingkungan, karena merekalah satu-satunya Direksi Pekerjaan di bidangnya. Cukup sekali persetujuan.

**Perbaikan:**
- Usulan baru berhenti di level TL selama bidangnya punya Direksi Pekerjaan lain, **walaupun TL itu diberi hak Direksi Pekerjaan**. Sebelumnya TL yang diberi role/hak Direksi Pekerjaan di bidang yang punya Asman dianggap pimpinan bidang, sehingga usulan stafnya langsung ke Asman.
  - `ProcurementService::firstApprovalLevel()` dan `isSoleDivisionApprover()`.
  - `teamLeaderApprovalIsFinal()` = bidang tidak punya Direksi Pekerjaan lain.
- TL yang sudah menyetujui di level TL tidak bisa memutuskan lagi di level Direksi Pekerjaan, dan usulan itu tidak tampil di antreannya (`ProcurementPolicy::approveProposal`, `ProposalQueue::awaiting`).
- **Atasan diisi dari jabatan:** akun staf yang kolom TL / Atasan Langsung-nya kosong otomatis ditautkan ke TL sesuai jabatan, misalnya "Staf Energi Primer" → akun aktif berjabatan "TL Energi Primer" di bidang yang sama.
  - Berlaku saat akun disimpan (`User::booted`, `User::teamLeaderByPosition()`) dan saat staf mengusulkan.
- **Migrasi `route_staff_proposals_through_their_team_leader`:**
  - Menautkan staf yang belum punya TL berdasarkan jabatan.
  - Mengembalikan usulan staf yang sedang menunggu Direksi Pekerjaan tetapi belum pernah diputuskan TL ke antrean **Menunggu Persetujuan TL**, dengan catatan riwayat "Usulan pekerjaan dialihkan ke TL … untuk disetujui lebih dulu sebelum Direksi Pekerjaan."
  - Usulan yang sudah disetujui TL, usulan TL sendiri, dan usulan staf K3/Lingkungan tidak diubah.
  - Notifikasi tidak dikirim ulang; TL melihatnya di menu Usulan Pekerjaan dan dashboard.
- **Test:** `TeamLeaderApprovalTest` (TL dengan hak Direksi tetap level TL, staf tanpa TL ditautkan lewat jabatan, migrasi pengalihan).

### Gaya Tahapan Detail Pengadaan (Pita Panah)

Baris tahapan di detail pengadaan (Usulan → Perencanaan → Pelaksanaan → Penyerahan → Pembayaran) kini bergaya **pita panah (chevron)**. Isi, urutan, dan fungsinya tidak berubah; hanya tampilannya.

- Setiap tahap berbentuk blok berujung runcing di kanan dan bertakik di kiri, saling menyambung dengan celah tipis. Bentuknya dibuat dengan `clip-path` (`ribbonShape` di `components/procurement/stage-stepper.tsx`).
- **Selesai:** biru tua, centang dalam lingkaran bergaris putih, teks putih.
- **Sedang berjalan:** biru PLN (`primary`), nomor tahap dalam lingkaran putih.
- **Belum / terkunci:** biru sangat muda, teks abu, nomor atau ikon gembok.
- Tahap yang sedang dibuka ditandai garis di bagian bawah pita.
- Titik merah "perlu tindakan" tetap ada.
- Tombol Amandemen, Delivery Order, dan Riwayat Approval tidak berubah.
- Di layar sempit pita bisa digeser ke samping.
- **Ukuran diperbesar:** setiap pita setinggi 80px, nama tahap 16px, keterangan 12px, lingkaran ikon 36–40px, dan ujung panah 22px.
  - Di layar di bawah 1536px jarak dan ikon sedikit lebih ringkas, sehingga pita tetap muat tanpa digeser di laptop 1366px.

### Daftar Pengadaan sebagai Tabel Bertingkat (tanpa Folder)

Halaman **Daftar Pengadaan** tidak lagi menampilkan folder per mitra. Seluruh pengadaan yang cocok dengan filter tampil langsung dalam satu tabel berhalaman (15 per halaman, terbaru di atas). Gayanya meniru contoh aplikasi tagihan; fungsi dari contoh itu tidak ditiru.

- **Kolom:** tombol **+ / −**, Nomor Kontrak, Nama Pengadaan, Mitra, Unit Tujuan, Nilai HPE, Status, Tanggal Buat, dan tombol **Detail** (ikon mata, garis biru) yang membuka halaman pengadaan.
- **Tombol + membuka baris rincian di tempat**, tiga kolom label-nilai:
  - Direksi Pekerjaan, Jenis Kontrak, Metode, Sumber Anggaran, Nomor PRK;
  - Nilai HPE, Nilai Setelah Nego, No. PR/PO, Target Selesai, Tanggal Buat;
  - Tahap Saat Ini, status Perencanaan dan Pelaksanaan, PIC Perencana/Pelaksana.
- Filter yang ada tetap berlaku.
- Tautan `?mitra=` dari halaman lain tetap membuka pengadaan satu mitra, dengan bar mitra di atas tabel. Backend dan prop `folders` tidak diubah.
- **Komponen:** `resources/js/components/procurement-list-table.tsx`.

### Tombol Kembali di Detail Penilaian Penyedia

- Tombol **Kembali** di halaman detail penilaian (`/penilaian-penyedia/{id}`) kini membuka **halaman mitra itu** (`/penilaian-penyedia/mitra?nama=…`), yaitu daftar penilaian mitra beserta sertifikatnya, tempat penilaian tadi dibuka.
- Sebelumnya tombol ini membuka tampilan folder semua mitra.
- File: `resources/js/pages/vendor-assessments/show.tsx`.

### Isian Rentang Waktu pada SPK / PJ

- Langkah pelaksanaan **Rentang Waktu** (format SPK/PJ) sebelumnya hanya centang. Isian tanggal mulai dan jumlah hari hanya ada di langkah **Rentang Waktu Pelaksanaan** milik SPPL.
- Kini **Rentang Waktu** juga meminta **tanggal mulai pelaksanaan + jumlah hari**. Tanggal akhirnya dihitung otomatis, dengan tanggal mulai dihitung sebagai hari pertama.
- Kolomnya sama (`execution_start_date`, `execution_duration_days`), sehingga variabel dokumen seperti `{{tanggal_mulai_pelaksanaan}}` ikut terisi.
- Langkah baru bisa ditandai selesai setelah isiannya lengkap. Langkah yang sudah terlanjur dicentang tetap selesai.
- Migrasi `give_the_contract_period_input_to_rentang_waktu` mengisi "Isian Tahapan" langkah ini hanya bila masih kosong, sehingga pengaturan admin di Data Master tidak tertimpa. `MasterDataSeeder` disamakan.
- Isian tiap langkah tetap dapat diubah di **Data Master → Item Checklist → Isian Tahapan**.
- **Test:** `SpplExecutionTest::test_the_spk_and_pj_rentang_waktu_asks_for_the_start_date_and_days`.

### Langkah Pelaksana: Alamat Pelaksana, Tanpa Nomor Surat

Langkah **Pelaksana** di tahap Pelaksanaan diubah sebagai berikut.

- **Daftar pilihan pelaksana** hanya menampilkan nama calon mitra. Nomor surat penawaran tidak lagi ikut tampil.
  - Nomor surat tetap diisi di langkah Penawaran (Perencanaan) dan tampil di panel Identitas.
- **Kolom baru "Alamat Pelaksana" (wajib):**
  - Terisi otomatis dari alamat calon mitra yang dipilih, dan bisa dikoreksi di sini.
  - Alamat yang disimpan dipakai dokumen kontrak (`partner_address`) dan ikut memperbarui alamat calon mitranya, supaya kedua data sama.
- **Syarat selesai:** langkah Pelaksana baru dianggap lengkap bila alamatnya terisi. Langkah yang sudah dicentang tetap selesai.
- **File:**
  - `ChecklistInput::BankAccount` (field `partner_address`)
  - `UpdateChecklistInputRequest`
  - `ChecklistController::updateInput`
  - `components/procurement/checklist-input-form.tsx`
- **Test:**
  - `SpplExecutionTest::test_the_bank_account_and_warranty_are_saved`
  - `PartnerCandidateTest`
  - `EndToEndFlowTest`

### Nomor HP Mitra, serta Direktur & HP di Langkah Pelaksana

- **Penawaran (Perencanaan):** form calon mitra mendapat kolom **Nomor HP Mitra** (opsional, hanya angka, spasi, `+`, `-`, dan tanda kurung).
  - Nomor ini tampil di kartu calon mitra dan ikut tersimpan ke Data Master Mitra lewat `Partner::remember`.
  - Saat memilih mitra dari Data Master, nomornya ikut terisi.
- **Pelaksana (Pelaksanaan):** di samping Alamat Pelaksana kini ada **Nama Direktur** dan **Nomor HP** (keduanya wajib).
  - Terisi otomatis dari calon mitra yang dipilih, dan bisa dikoreksi.
  - Nilai yang disimpan masuk ke pengadaan (`partner_director_name`, `partner_phone_number`) dan ikut memperbarui data calon mitranya.
  - Langkah yang sudah dicentang tetap selesai.
- **Migrasi:** `2026_11_12_031212_add_phone_number_to_partners_and_candidates` menambah kolom berikut, hanya bila belum ada:
  - `partners.phone_number`
  - `procurement_partner_candidates.phone_number`
  - `procurements.partner_phone_number`
- **File:**
  - `ChecklistInput::BankAccount`
  - `UpdateChecklistInputRequest`
  - `ChecklistController::updateInput`
  - `PartnerCandidateRequest`
  - `ProcurementPartnerCandidate`
  - `Partner`
  - `PartnerSuggestionController`
  - `partner-candidates-card.tsx`
  - `checklist-input-form.tsx`
- **Test:**
  - `PartnerCandidateTest`
  - `SpplExecutionTest::test_the_bank_account_and_warranty_are_saved`
  - `EndToEndFlowTest`

### Nomor & Tanggal BA SMART SCM, Pratinjau Berkas Unggahan di Tab Baru, PRD (18 November 2026)

- **Nomor BA & Tanggal BA** pada tahapan pelaksanaan "Proses SMART SCM & Berita Acara" — spesifikasi di bab 5 (Tahapan Pelaksanaan Khusus SPK → Nomor BA & Tanggal BA).
- **Berkas unggahan dibuka di tab baru** (tanpa modal), dengan tombol **Unduh** dan nama unduhan berawalan `UNGGAHAN - ` — spesifikasi di bab 7 (Berkas Unggahan: Lihat di Tab Baru & Unduh).
- `prompt.md` dirapikan dan diganti nama menjadi **`PRD.md`**: isi lama dipertahankan seluruhnya, disusun ulang ke bab spesifikasi (1–10) dan riwayat (11).
- Migrasi baru: `2026_11_18_020733_add_the_smart_scm_berita_acara_number_and_date`.

### Penyempurnaan BA per Dokumen, Kartu Warna Flat, Pita Panah, & Perapian `prd.md` (18–27 November 2026)

- **Nomor & Tanggal BA SMART SCM per dokumen (layout berdampingan responsif):**
  - Migrasi `2026_11_18_032544_create_procurement_berita_acaras_table` dan model `ProcurementBeritaAcara` menyimpan nomor & tanggal BA untuk tiap `document_type_id` pada langkah "Proses SMART SCM & Berita Acara" (pengisian bertahap diizinkan; fallback ke kolom tunggal jika langkah tanpa dokumen).
  - Input `Nomor Surat / BA`, `Tanggal BA`, dan tombol `Simpan` tampil langsung berdampingan di kanan masing-masing kartu dokumen (`checklist-panel.tsx`, `checklist-steps.tsx`) dengan *container query* (`@container`, 2 baris pada kolom kanan, Sheet `sm:w-[92vw] sm:max-w-4xl`) agar tidak terpotong di desktop, laptop kecil, tablet, maupun mobile.
  - Placeholder `{{nomor_ba_smart_scm}}` dan `{{tanggal_ba_smart_scm}}` di `DocumentGenerator` otomatis memakai nomor & tanggal BA milik dokumen yang sedang dirender/di-refresh.
  - **Test:** `SmartScmBeritaAcaraTest`, `ChecklistDocumentRequirementTest`, `EndToEndFlowTest`.
- **Kartu Dashboard & Perlu Tindakan berwarna flat (tanpa gradien):** kartu KPI (`analytics.tsx`), kartu peran (`role-dashboard.tsx`), dan kartu `Perlu Tindakan Anda` (`dashboard.tsx`) memakai warna solid berbeda per kartu dengan garis aksen atas `3px`, permukaan tinted flat, dan kotak ikon solid berikon putih.
- **Tab tahapan pita panah (`StageStepper`):** menghapus garis kecil di bawah pita aktif; seluruh pita panah kini berubah satu warna solid (`#0f766e` saat dipilih, `#0e7c7b` saat hover) dengan animasi halus `300ms ease-out`.
- **Penyingkatan teks keterangan & konsolidasi Data Master:** menghapus paragraf pengantar panjang di `Dokumen & Template` dan meringkas deskripsi panjang di halaman Data Master, Pengadaan, Monitoring, Anggaran, Penilaian Penyedia, serta Administrasi; menyelaraskan dokumentasi menu Data Master gabungan (`Pejabat Unit & Direksi`, `Metode Pengadaan`, `Dokumen & Template`).
- **Perapian struktur & nama file `prd.md`:** memperbaiki hierarki heading yang melompat, merapikan urutan nomor riwayat, menyelaraskan struktur menu dan spesifikasi bab 1–10 dengan kondisi aplikasi terkini, serta mengganti nama file menjadi `prd.md`.

### Fitur Request COA, Master Data Segmen COA, & Sinkronisasi ke Usulan Pekerjaan (27 November 2026)

- **Data Master Segmen COA (`Data Master → Segmen COA`):** tabel `coa_segment_options`, model `CoaSegmentOption`, controller `MasterData\CoaSegmentOptionController`, dan halaman `master-data/coa-segments.tsx` (lengkap dengan filter per segmen & pencarian) menyimpan seluruh kode & keterangan 8 segmen COA (`Segment 1`–`Segment 7` dan `Expense Element`) beserta data awal UP Kendari (`CoaCatalog::seedDefaults()` / `CoaSegmentOptionSeeder`).
- **Modul Request COA (`Pengadaan → Request COA`):**
  - Staf & TL pengusul dapat menyusun kode COA dari 8 segmen (Segment 2 `District` otomatis terisi `KD — UPDK KENDARI`, pratinjau kode COA gabungan tersusun otomatis seperti `AKD213720002320F102/JBJSLN`), dengan tombol **Simpan** (draft) dan **Request Aktivasi** (kirim ke Keuangan).
  - Bagian Keuangan menerima seluruh usulan COA yang masuk (termasuk muncul di Dashboard *Perlu Tindakan Anda*), dapat **Edit / perbaiki langsung** segmen maupun kode COA final, dan mengklik **Aktivasi** (atau **Simpan & Aktivasi**).
  - Hak akses baru (`coa.request`, `coa.manage`, `menu.coa-requests`) terintegrasi penuh di layar **Administrasi → Hak Akses**.
- **Sinkronisasi ke Usulan Pekerjaan:** COA berstatus **Aktif** otomatis tampil sebagai pilihan cepat pada kolom **Nomor COA** di `ProcurementForm` (`MasterDataOptions::forProcurementForm()`), sambil tetap mengizinkan input manual.
- **Test:** `CoaRequestTest`.

### Request & Aktivasi COA: Hitungan Pemakaian dan Sinkronisasi Kode (27 November 2026)

- Alur request aktivasi COA dari Pengusul/TL ke Keuangan diperiksa dan diuji ulang (Pengusul, Direksi Pekerjaan, TL Pengadaan, TL ICC → antrean Keuangan & Dashboard).
- Kolom **Dipakai** dan daftar pekerjaan pemakai COA di halaman Request COA; jumlah pemakaian juga tampil di dropdown COA aktif pada form usulan.
- Kode COA aktif yang dikoreksi Keuangan otomatis ikut diperbarui di Nomor COA usulan/pengadaan yang memakainya.
- File: `App\Support\CoaUsage` (baru), `CoaRequestController`, `CoaRequest::activeOptions()`, `coa-requests/index.tsx`, `procurement-form.tsx`. Tanpa migrasi baru.
- **Test:** `CoaUsageTest` (baru), `CoaRequestTest`.

### Tanggal Lampiran Surat Pesanan dari Checklist Rentang Waktu (27 November 2026)

- Judul **Syarat Umum** pada **Lampiran SP Barang dan Jasa** (SPPL) — "Surat Pesanan (SP) Nomor … tanggal …" — kini memakai `{{tanggal_mulai_pelaksanaan}}`, yaitu **tanggal mulai** yang diisi pada tahapan **Rentang Waktu Pelaksanaan**, sama seperti dokumen Surat Pesanan. Sebelumnya memakai `{{tanggal_dokumen}}` (tanggal generate).
- Template library `sppl/lampiran-sp.html` diperbarui. Migrasi `2026_11_27_134939_date_the_lampiran_sp_on_the_execution_start`:
  - mengganti placeholder tanggal di judul pada seluruh template Lampiran SP di database, tanpa mengubah suntingan lain (template bawaan tetap dikenali sebagai bawaan);
  - Lampiran SP yang belum diedit otomatis mengikuti template baru saat dibuka;
  - Lampiran SP yang sudah diedit dan belum diunggah hasil TTD-nya: tanggal di judul diganti menjadi tanggal mulai (field otomatis);
  - Lampiran SP yang sudah diunggah hasil TTD-nya tidak diubah.
- Bila tanggal mulai belum diisi, tanggal tampil "-".
- **Test:** `LampiranSpDateTest`.

### Akun Keuangan Masih Berperan Pengusul: Request COA Tidak Masuk ke TL Keuangan (28 November 2026)

- **Masalah (production):** akun TL Keuangan (Nova Sang Jaya) tampil sebagai **Pengusul (Staf/TL Bidang)**, sehingga menunya "Request COA" dengan tombol *Buat Request COA* dan tidak melihat request pengusul lain untuk diverifikasi.
- **Penyebab:** akun keuangan dulu dibuat sebagai Pengusul. `DivisionUserSeeder` sudah memperbaikinya ke peran Keuangan, tetapi seeder tidak dijalankan saat deploy, sehingga database lama tetap Pengusul.
- **Perbaikan:** migrasi `2026_11_28_063158_give_the_finance_accounts_their_keuangan_role` mengubah akun keuangan (email akun keuangan bawaan atau jabatan *TL Keuangan* / *Staf Keuangan*) yang **masih berperan Pengusul** menjadi **Keuangan**, dan menautkan staf keuangan ke TL Keuangan bila belum. Peran lain yang sengaja diatur Administrator tidak diubah.
- **Hasil:** TL Keuangan hanya melihat menu **Aktivasi COA** (tanpa tombol Request COA), menerima seluruh request berstatus *Menunggu Aktivasi* dari pengusul/TL, dan dapat mengaktifkannya.
- **Test:** `FinanceAccountRoleTest`.

### Nilai (Sebelum Nego) di Identitas Pengadaan dari Checklist Penawaran (28 November 2026)

- **Sumber nilai:** field **Nilai (Sebelum Nego)** pada panel **Identitas Pengadaan** (`resources/js/components/procurement/identity-panel.tsx`) kini diambil dari **Nilai Total Penawaran Sebelum Nego** pada checklist **Penawaran** (`procurement_partner_candidates.quotation_value`), menggantikan pembacaan `procurement.hpe_value` pada tampilan tersebut.
- **Aturan tampilan:**
  - Jika **Pelaksana** sudah terpilih (termasuk SPPL tunjuk langsung): menampilkan `quotation_value` milik calon mitra terpilih (atau `—` bila belum diisi).
  - Jika pelaksana belum dipilih: menampilkan nilai tunggal bila semua penawaran bernilai sama, rentang `min – max` bila terdapat beberapa calon mitra dengan nilai berbeda, atau `—` bila belum ada nilai penawaran.
- **Tidak mengubah fungsi lain:** kolom database dan nilai `procurement.hpe_value` untuk **Nilai HPE** (form, daftar pengadaan, dashboard/analitik, laporan, Rincian Item, dan placeholder dokumen `{{nilai_hpe}}`) tetap utuh tidak berubah.
- **File:** `ProcurementController::show()`, `ProcurementResource`, `resources/js/types/procurement.ts`, `resources/js/pages/procurements/show.tsx`, `resources/js/components/procurement/identity-panel.tsx`.
- **Test:** `PlanningInputsTest::test_identity_quotation_value_comes_from_penawaran_candidates_without_changing_hpe`.

### Form Buat Perencanaan Pengadaan Super Admin Menyamai Form Pengusul (28 November 2026)

- **Form identik dengan Pengusul:** halaman **Buat Perencanaan Pengadaan** (`/procurements/create`) untuk **Administrator (Super Admin)** kini menampilkan struktur isian, penanda wajib, dan bagian **Dokumen Usulan** (`TOR bertanda tangan`, `Nota Dinas Usulan`, dan `Dokumen Pendukung`) yang sama persis dengan form **Pengusul**, beserta pembuatan draf TOR otomatis dari template saat disimpan.
- **Perbedaan wajar lintas bidang:** pilihan **Direksi Pekerjaan** tetap berupa dropdown agar Super Admin dapat memilih bidang mana saja; alur pengadaan langsung (`PGD/...`), redirect ke `procurements.show`, serta form **Ubah Data Pengadaan** (`procurements/edit`) tetap utuh tidak berubah.
- **File:** `ProcurementController` (`create`, `store`, `usesProposalCreateForm`), `ProcurementValidationRules::normaliseReferenceNumbers()`, `resources/js/pages/procurements/create.tsx`.
- **Test:** `ProposalFlowTest::test_administrator_create_form_matches_proposer_form_and_files_proposal_documents`.

### Tombol Tutup pada Alert Notifikasi Pojok Kanan Atas (28 November 2026)

- Komponen toast (`resources/js/components/ui/sonner.tsx`) kini mengaktifkan `closeButton` beserta label aksesibilitas `closeButtonAriaLabel="Tutup notifikasi"`, sehingga setiap alert flash maupun notifikasi *real-time* di sudut kanan atas memiliki tombol tutup (`×`) yang dapat diklik langsung.

### Pencarian Otomatis Info COA Aktif di Form Pengadaan (28 November 2026)

- Menghapus dropdown pilihan COA pada kolom **Nomor COA** di `ProcurementForm` (`resources/js/components/procurement-form.tsx`): saat pengguna mengetikkan atau menempelkan nomor COA, sistem otomatis menarik dan menampilkan detail COA aktif di bawah input (status aktif, jumlah pemakaian, deskripsi, rincian segmen, bidang, dan pengaktif Keuangan) dari `CoaRequest::activeOptions()` tanpa memblokir input nomor COA manual.

### Pembatalan Request Aktivasi COA oleh Pengusul (28 November 2026)

- Pengusul pemilik request (serta Administrator) kini dapat membatalkan request aktivasi COA yang masih berstatus `Menunggu Aktivasi` sebelum diaktifkan oleh bagian Keuangan lewat tombol **Batalkan Request** (`POST /request-coa/{coaRequest}/batalkan`).
- Request yang dibatalkan ditarik dari antrean Keuangan & Dashboard *Perlu Tindakan Anda*, lalu dikembalikan ke status `Draft` (`requested_at = null`) sehingga dapat diubah, diajukan kembali, atau dihapus. Setelah COA berstatus `Aktif`, pembatalan tidak diperbolehkan.
- **Test:** `CoaRequestTest::test_requester_can_cancel_pending_request_before_finance_activates_it`.

### Kolom Nilai HPE Tabel Pengadaan Mengambil dari Nilai Sebelum Nego Checklist Penawaran (28 November 2026)

- Kolom **Nilai HPE** pada tabel **Pelaksanaan Pengadaan** (`/execution`), **Perencanaan** (`/planning`), **Daftar Pengadaan** (`/procurements`), **Monitoring**, dan **Laporan** (`ProcurementTable` & `ProcurementListTable`) kini mengambil nilai dari **Nilai Total Penawaran Sebelum Nego** (`procurement_partner_candidates.quotation_value`, atau rentang `min – max` bila terdapat beberapa calon mitra dengan nilai berbeda sebelum pelaksana dipilih).
- Untuk pengadaan lama atau yang belum memiliki nilai penawaran calon mitra, tampilan tetap memakai `hpe_value` sebagai *fallback*; kolom database `procurements.hpe_value`, dashboard/analitik, laporan CSV, dan dokumen tidak diubah.
- **File:** `ProcurementResource` (`quotation_value_range`), `ExecutionController`, `PlanningController`, `ProcurementController::index()`, `MonitoringController::index()`, `ReportController::index()`, `resources/js/types/procurement.ts`, `resources/js/components/procurement-table.tsx`, `resources/js/components/procurement-list-table.tsx`.
- **Test:** `PlanningInputsTest::test_execution_and_list_tables_expose_quotation_value_from_penawaran_without_changing_hpe`.

### Nomor HP di Data Master Mitra dan Tarik Otomatis Detail Mitra pada Checklist Penawaran (28 November 2026)

- **Data Master Mitra (`Data Master → Mitra`):** menambahkan kolom dan isian **Nomor HP** (`phone_number`) pada `PartnerController`, `MasterDataPage`, dan `resources/js/pages/master-data/partners.tsx` agar administrator dapat melihat, mengisi, dan memperbarui nomor HP mitra secara langsung di Data Master.
- **Pembersihan placeholder dan backfill data:** `Partner::cleanDetail()`, `Partner::remember()`, `PartnerSuggestionController`, `PartnerController::prepare()`, serta migrasi `2026_11_28_085707_backfill_partner_master_details` menormalkan nilai placeholder strip (`"-"`) menjadi kosong (`null`) serta melengkapi `vendor_code`, `director_name`, `phone_number`, dan `address` yang masih kosong di tabel `partners` dari riwayat calon mitra/pengadaan terbaru tanpa menimpa data master yang sudah diisi.
- **Tarik otomatis saat pilih rekomendasi mitra:**
  - `PartnerNameInput` (`resources/js/components/partner-name-input.tsx`) menampilkan kode rekanan, nama direktur, dan nomor HP pada daftar rekomendasi, memanggil `onPick(partner)` secara atomik, dan memakai kombinasi `onMouseDown` + `onClick` agar pemilihan rekomendasi akurat di mouse maupun layar sentuh.
  - `CandidateForm` (`resources/js/components/procurement/partner-candidates-card.tsx`) mengisi `name`, `vendor_code`, `director_name`, `phone_number`, dan `address` langsung dari data rekomendasi mitra yang dipilih (tanpa menyisakan nomor HP dari pilihan sebelumnya).
- **Test:** `PartnerTest`.

### Perbaikan Copy-Paste Kolom dari Excel pada Editor Rincian Item (28 November 2026)

- **Masalah sebelumnya:** hanya kolom `Uraian Barang/Jasa` yang menangani `onPaste`, penempelan 1 kolom menganggap baris sebagai judul kelompok (`kind: 'group'` dengan `colSpan` penuh) sehingga baris seolah bergabung/menghilangkan kolom lain, penempelan sebagian kolom menimpa kolom lain menjadi kosong, dan kolom harga calon mitra (`rab`) tidak ikut terpetakan.
- **Perbaikan (`resources/js/lib/item-grid-paste.ts`, `resources/js/components/procurement/item-list-card.tsx`, `resources/js/components/procurement/delivery-order-tab.tsx`, `resources/js/components/procurement/delivery-order-items.tsx`):**
  - Seluruh kolom edit pada grid Rincian Item (`ItemListCard` untuk 11 jenis dokumen: `Uraian Barang/Jasa`, `Volume`/`Qty`, `Satuan`/`Stn`, `Stock Code`, `No PO`, `Tgl PO`, `Supplier`, `Harga Lalu`, kolom harga calon mitra, `Harga Sblm Nego`, `Harga Stlh Nego`/`Harga Satuan`/`Harga HPE`), editor **Daftar Harga Satuan Kontrak** (`ContractItemsSection` & `PriceListPaste`), serta kolom **Volume** pada pemilihan item DO (`ItemPicker`) kini mendukung tempel langsung dari Excel.
  - Menempel 1 kolom maupun rentang beberapa kolom hanya mengisi sel pada kolom yang ditempel mulai dari sel yang fokus ke bawah (membuat baris item baru bila melebihi baris yang ada, melewati baris judul kelompok tanpa menimpanya, menjaga sel kosong di tengah agar tidak bergeser, mendukung sel multi-baris kutipan Excel serta format angka/rupiah Indonesia & Inggris), tanpa pernah mengubah baris menjadi kelompok gabungan atau menghapus nilai kolom lain.

### Unggah Dokumen Amandemen Final (TTD / Tervalidasi) & Lihat Draft (28 November 2026)

- **Draf sebelum terbit:** ketika Laksdan menyimpan data nomor, tanggal, dan perubahan pasal (`AmendmentController::saveIssue`), sistem langsung men-generate draf dokumen Amandemen (`AmendmentService::generateDraft`). Seluruh tombol pratinjau draf di panel Amandemen maupun dropdown baris diganti labelnya menjadi **Lihat Draft** (`RequestDocumentActions` prop `previewLabel="Lihat Draft"`).
- **Wajib unggah dokumen final tervalidasi sebelum terbit:**
  - Menambahkan jenis berkas `AmendmentFileKind::DokumenTervalidasi` (`dokumen_tervalidasi` — *Dokumen Amandemen Final (TTD / Tervalidasi)*).
  - Laksdan wajib mengunggah hasil TTD / validasi sebelum tombol **Terbitkan Amandemen** aktif (`ProcurementAmendment::missingIssue()`, `AmendmentController::upload()`).
  - Tautan **Lihat Amandemen Tervalidasi** (di panel detail Amandemen, menu aksi baris, dan **Monitoring Amandemen** `MonitoringController::amendments`) hanya tampil setelah berkas final tervalidasi diunggah.
- **Test:** `AmendmentTest`.

### Perbaikan Kontras Teks Merah Menu Dropdown (30 November 2026)

- Memperbaiki item `DropdownMenuItem` dengan `variant="destructive"` (`resources/js/components/ui/dropdown-menu.tsx`) dari `text-destructive-foreground` (putih di atas latar popover putih, sehingga menu **Batalkan Pengadaan** dan **Arsipkan** pada tombol `⋯` tidak terbaca) menjadi `text-destructive` (merah kontras dengan ikon senada, baik kondisi normal maupun fokus/hover).

### Halaman Tersendiri Pengadaan Dibatalkan & Dihapus (30 November 2026)

- Menambahkan menu sidebar **Dibatalkan & Dihapus** (`ArchiveX`, rute `/pengadaan-dibatalkan-dihapus` / `procurements.archived.index`) dan halaman tersendiri [archived.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/pages/procurements/archived.tsx) yang terkelola lewat `ProcurementArchiveController`.
- Menampilkan kartu tab ringkasan (**Semua**, **Dibatalkan**, **Dihapus / Diarsipkan**) beserta jumlah masing-masing tanpa penghitungan ganda, filter pencarian/direksi/periode, alasan pembatalan dari riwayat `StatusDiubah`, tombol **Detail** dan **Cabut Pembatalan** untuk pengadaan berstatus `Batal`, serta tombol **Pulihkan** (`POST /pengadaan-dibatalkan-dihapus/{procurement}/pulihkan`) untuk mengembalikan pengadaan yang telah dihapus (diarsipkan).
- **Test:** `ArchivedProcurementTest`.

### Dialog Konfirmasi Korporat Terpusat (30 November 2026)

- Menggantikan seluruh 26 dialog konfirmasi bawaan browser (`window.confirm`) di 21 file komponen dan halaman dengan modal konfirmasi korporat terpusat (`ConfirmDialogHost` yang terpasang pada root di [app.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/app.tsx), helper `confirmAction` pada [confirm-dialog.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/components/confirm-dialog.tsx), dan antrean state FIFO murni pada [confirm-store.ts](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/lib/confirm-store.ts)).
- Tampilan mengacu pada Bab 9 *Panduan Desain & UI* dan [DESIGN.md](file:///d:/PROJECT_GROUP/Pengadaanv3/DESIGN.md): permukaan kartu putih `bg-card border-border`, strip aksen 2px di atas (`bg-destructive` untuk tindakan hapus/arsip/nonaktifkan/batalkan dan `bg-primary` untuk pemulihan), lencana ikon Lucide (`AlertTriangle` / `CircleHelp`), micro-label `.section-label`, judul dan deskripsi formal, serta bar footer `bg-muted/35 border-t` yang menempatkan fokus awal pada tombol **Batal** untuk aksi destruktif.

### Penataan Gaya Korporat Dashboard Manager (7 Desember 2026)

- Menghilangkan banner gelap dengan efek grid, cahaya kabur (`blur-3xl`), oranye/cyan keras, dan kaca transparan di panel selamat datang [dashboard.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/pages/manager/dashboard.tsx), menggantinya dengan `PageHeader` standar korporat dan 4 kartu KPI teratas (`HeadlineKpiCard`) bermuatan strip aksen 2px, lencana ikon Lucide, serta latar putih `bg-card` sesuai Bab 9 dan [DESIGN.md](file:///d:/PROJECT_GROUP/Pengadaanv3/DESIGN.md).
- Membersihkan warna pastel pelangi pada kartu **Alur Proses Pengadaan** (`ProcessFlow` kini menggunakan `bg-card` dengan garis kiri tipis `border-l-2` memakai token `--viz-*`) serta mengganti class warna di luar palet (`amber-*`, `emerald-*`, `indigo-*`, `sky-*`) menjadi token semantik `status-berjalan`, `status-selesai`, dan `status-batal`.

### Migrasi Login & Identitas Pengguna ke NID (19 Desember 2026)

- Mengubah autentikasi login (`config/fortify.php` & `FortifyServiceProvider::authenticateUsing`) agar khusus menggunakan **NID** (tidak sensitif huruf besar/kecil, spasi tepi dipangkas, angka nol di depan seperti `0024045ZJY` tetap utuh). Email tidak lagi diterima untuk login.
- Menambahkan kolom `nid` (unik, `string(50)`, nullable di level DB untuk akun soft-deleted) dan menjadikan `email` nullable pada tabel `users` melalui migrasi `2026_12_19_041622_add_nid_to_users_table.php` beserta pengisian otomatis lewat [UserNidCatalog.php](file:///d:/PROJECT_GROUP/Pengadaanv3/app/Support/UserNidCatalog.php) (daftar 67 NID pegawai, 19 alias ejaan, akun jabatan 4 Asman + Manager UP `8410392Z` + 4 Manager UL: Bau Bau `8306062F`, Poasia `7494051F`, Kolaka `8709015E`, Wua Wua `8908060F`, serta kode default `ADMIN` dan `PENGUSUL.UL.*`).
- Mengganti input dan tampilan Email menjadi **NID** di halaman Login ([login.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/pages/auth/login.tsx)), Manajemen Pengguna ([users/index.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/pages/users/index.tsx)), Pengaturan Profil ([profile.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/pages/settings/profile.tsx)), menu pengguna ([user-info.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/components/user-info.tsx)), dan dialog **Pindah Akun** ([impersonation-switcher.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/components/impersonation-switcher.tsx)), termasuk dukungan pencarian berdasarkan NID di `UserController` dan `ImpersonationController`.
- Memperbarui mode pemeliharaan (`MaintenanceMode::admitsLogin`), `UserSeeder`, `DivisionUserSeeder`, `UserFactory`, dan pengujian terkait.

### Peran & Halaman Pemantau Pengadaan UL (19 Desember 2026)

- Menambahkan peran baru `UserRole::PemantauUl` (`pemantau_ul` — **Pemantau Pengadaan UL**) yang dikaitkan ke satu Unit Layanan (`users.ul_group`) dan dibatasi ketat oleh middleware [ConfineUlMonitorRoles.php](file:///d:/PROJECT_GROUP/Pengadaanv3/app/Http/Middleware/ConfineUlMonitorRoles.php) sehingga hanya dapat membuka halaman `/pantau-ul` (`ul-monitoring.*`) serta pengaturan akun pribadinya; seluruh rute pengadaan penuh, berkas/unduhan, pratinjau dokumen, cash card, anggaran, dan administrasi mengembalikan `403`.
- Membangun [UlMonitoringController.php](file:///d:/PROJECT_GROUP/Pengadaanv3/app/Http/Controllers/UlMonitoringController.php) beserta tampilan [index.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/pages/ul-monitoring/index.tsx) dan [show.tsx](file:///d:/PROJECT_GROUP/Pengadaanv3/resources/js/pages/ul-monitoring/show.tsx) yang hanya menampilkan progres tahapan (`Usulan`, `Perencanaan`, `Pelaksanaan`, `Penyerahan`, `Pembayaran`), status checklist, dan status kelengkapan dokumen (`Tervalidasi`, `Sudah diunggah`, `Draft`, `Belum dilengkapi`) **tanpa** nama berkas, tautan pratinjau/unduh, maupun nilai finansial.
- Menambahkan [UlMonitorUserSeeder.php](file:///d:/PROJECT_GROUP/Pengadaanv3/database/seeders/UlMonitorUserSeeder.php) dan migrasi `2026_12_19_050125_create_ul_monitor_user_accounts.php` yang membuat **41 akun Pemantau Pengadaan UL** (25 `AKTIF`, 16 `NON AKTIF`; 12 Bau-Bau, 11 Kolaka, 6 Poasia, 12 Wua-Wua) dengan login NID.
- **Test:** `UlMonitoringTest`.

### Reset Password Default Akun ke `password` (19 Desember 2026)

- Menambahkan migrasi sekali jalan [2026_12_19_060520_reset_all_user_passwords_to_default.php](file:///d:/PROJECT_GROUP/Pengadaanv3/database/migrations/2026_12_19_060520_reset_all_user_passwords_to_default.php) yang menyetel ulang kata sandi seluruh akun pada tabel `users` menjadi `password` (di-hash via `Hash::make('password')`) dan mengosongkan `remember_token` saat `php artisan migrate --force` dijalankan di production. Migrasi hanya berjalan satu kali sehingga perubahan password selanjutnya oleh pengguna tidak akan tertimpa.
- **Test:** `AuthenticationTest::test_password_reset_migration_sets_all_existing_user_passwords_to_password`.

### PIC Pelaksana Amandemen & Hapus DO / Amandemen yang Belum Terbit (28 November 2026)

**Penunjukan PIC Pelaksana Amandemen**
- TL Pengadaan (pemegang hak *Tunjuk PIC pelaksana*) dan Administrator dapat menunjuk **PIC Pelaksana** yang melanjutkan pekerjaan amandemen di Laksdan: mengisi nomor, tanggal, dan perubahan pasal, mengunggah dokumen final tervalidasi, lalu menerbitkan.
- Penunjukan dilakukan di panel amandemen (kartu **PIC Pelaksana Amandemen**). Dapat diubah atau dikembalikan ke *PIC Pelaksana pengadaan* selama amandemen belum terbit. Kandidat sama dengan menu Penunjukan PIC (PIC Pelaksana dan TL Pengadaan aktif, beserta beban kerja aktif).
- Bila PIC ditunjuk:
  - PIC tersebut dapat membuka pengadaannya, amandemen muncul di antrean **Approval** miliknya, dan ia menerima notifikasi penunjukan serta notifikasi saat amandemen masuk Laksdan;
  - PIC Pelaksana pengadaan semula tidak lagi mengerjakan amandemen tersebut. TL Pengadaan dan Administrator tetap dapat mengerjakannya.
- Bila tidak ada PIC yang ditunjuk, amandemen dikerjakan **PIC Pelaksana pengadaan** seperti sebelumnya.
- Setiap penunjukan dicatat di riwayat aktivitas (*PIC Ditunjuk*).
- Data: kolom `pic_id`, `pic_assigned_by`, `pic_assigned_at` pada `procurement_amendments` (migrasi `2026_11_28_131718_add_pic_to_procurement_amendments`). Rute `PUT procurements/{procurement}/amandemen/{amendment}/pic` (`procurements.amendments.pic`), kebijakan `assignAmendmentPic`.

**Hapus DO dan Amandemen yang belum terbit**
- Menu **Hapus amandemen** / **Hapus DO** pada menu titik tiga di baris tab Amandemen / DO, dengan konfirmasi.
- Hanya untuk yang **belum terbit** (amandemen selain *Amandemen Terbit*, DO selain *Terbit*). Yang sudah terbit adalah bagian kontrak dan tidak dapat dihapus.
- Dapat dihapus oleh pembuat permohonan, TL Pengadaan, dan Administrator.
- Ikut terhapus: rincian DO, berkas unggahan (Nota Dinas, Notulen, dokumen final, dll.), draf dokumen yang digenerate untuknya, beserta scan TTD-nya. Penghapusan dicatat di riwayat aktivitas.
- Rute `DELETE .../amandemen/{amendment}` (`procurements.amendments.destroy`) dan `DELETE .../do/{order}` (`procurements.delivery-orders.destroy`), kebijakan `deleteAmendment` / `deleteDeliveryOrder`.
- **Test:** `AmendmentPicTest`, `AmendmentDeleteTest`, `DeliveryOrderTest::test_a_do_not_issued_yet_can_be_deleted_by_its_requester_tl_pengadaan_or_admin`.

### Lampiran Pendukung Wajib Sebelum DO & Amandemen Terbit (28 November 2026)

> **Diperbarui:** Lampiran Pendukung kemudian dipindah menjadi syarat **pengajuan oleh pengusul** (lihat *Alur DO & Amandemen Disamakan*).

- Sebelum **DO** maupun **amandemen** diterbitkan, Laksdan wajib mengunggah **Lampiran Pendukung** (PDF/JPG/PNG, maks. 20 MB, satu berkas yang dapat diganti), seperti syarat dokumen saat pengajuan.
- **Amandemen:** jenis berkas baru `lampiran_pendukung` (`AmendmentFileKind::LampiranPendukung`). Diunggah di panel amandemen tahap Laksdan, bagian **Lampiran Pendukung**, di bawah Dokumen Amandemen Final. Masuk daftar *Lengkapi dulu* (`missingIssue`), sehingga tombol **Terbitkan Amandemen** baru aktif setelah Dokumen Final **dan** Lampiran Pendukung terunggah.
- **DO:** kolom `supporting_file_*` pada `procurement_delivery_orders` (migrasi `2026_11_28_133601_add_supporting_file_to_procurement_delivery_orders`). Diunggah di panel DO tahap Laksdan, bagian **Lampiran Pendukung**. Masuk syarat terbit (`missingIssue`). Rute `POST/GET .../do/{order}/lampiran-pendukung` (`procurements.delivery-orders.upload-supporting` / `supporting-file`).
- Yang dapat mengunggah: Laksdan, yaitu pihak yang berwenang menerbitkan (PIC Pelaksana / PIC amandemen yang ditunjuk, TL Pengadaan, Administrator). Pengusul tidak dapat.
- Setelah terunggah, lampiran dapat dilihat (tab baru) dan diunduh (nama berawalan `UNGGAHAN - `) oleh yang dapat melihat pengadaan, termasuk di ringkasan setelah terbit. Ikut terhapus saat DO/amandemen yang belum terbit dihapus.
- DO/amandemen yang sedang di tahap Laksdan saat fitur ini dipasang perlu mengunggah lampirannya sebelum diterbitkan.
- **Test:** `AmendmentTest` (alur penerbitan), `DeliveryOrderTest::test_a_do_runs_from_the_request_to_its_issue`.

### Alur DO & Amandemen Disamakan (28 November 2026)

DO dan amandemen kini berjalan dengan alur yang **sama**:

| No | Tahap (status) | Pelaku | Yang dilakukan |
|----|----------------|--------|----------------|
| 1 | Draft / Dikembalikan | Pengusul | Isi & unggah **Nota Dinas Usulan** dan **Lampiran Pendukung** (wajib). DO: pilih item dari daftar harga kontrak. Amandemen: tanggal Notulen + unggah Notulen (Surat Permohonan Mitra opsional). Lalu ajukan |
| 2 | Menunggu Persetujuan TL | TL pengusul | Setujui / kembalikan |
| 3 | Menunggu Persetujuan Direksi Pekerjaan | Asman bidang | Setujui / kembalikan (K3/Lingkungan atau bidang tanpa Asman: TL sekali) |
| 4 | **Di Rendan** | **PIC Perencana** (otomatis PIC Perencana pengadaan; **TL ICC dapat menunjuk PIC lain**), atau Team Leader | Isi **nomor & tanggal Nota Dinas**, **unggah dokumen Nota Dinas**, lalu **Teruskan ke Laksdan**. Nomor DO/amandemen dibuat saat diteruskan |
| 5 | **Di Laksdan** | **PIC Pelaksana** (otomatis PIC Pelaksana pengadaan; **TL Pengadaan dapat menunjuk PIC lain**), TL Pengadaan, Admin | Lengkapi data (DO: tanggal, uraian, tempat & waktu penyerahan, item; amandemen: tanggal, pasal yang berubah, draf dokumen, unggah Dokumen Amandemen Final TTD), lalu **Ajukan ke TL Pengadaan** |
| 6 | **Menunggu Terbit (TL Pengadaan)** | TL Pengadaan / Admin | **Terbitkan**, atau **Kembalikan ke PIC Pelaksana** dengan catatan (kembali ke tahap 5, catatan tampil di panel PIC) |
| 7 | Terbit | – | Selesai; pengusul & PIC Pelaksana diberi notifikasi |

- **Lampiran Pendukung** pindah dari tahap Laksdan ke **pengusul** (syarat pengajuan). Untuk amandemen menjadi berkas permohonan wajib (`lampiran_pendukung`); untuk DO memakai kolom `supporting_file_*` yang diunggah pengusul.
- **Amandemen mendapat tahap Rendan** (sebelumnya langsung ke Laksdan): kolom `rendan_memo_number`, `rendan_memo_date`, berkas `nota_dinas_rendan`. **Nota Dinas DO kini wajib diunggah** (kolom `do_memo_file_*`).
- **Penunjukan PIC per permohonan:** kartu *PIC Perencana (Rendan)* dan *PIC Pelaksana (Laksdan)* di panel DO/amandemen. PIC yang ditunjuk menggantikan PIC pengadaan untuk tahap itu (antrean Approval, notifikasi, hak akses). Team Leader/Admin tetap dapat mengerjakan. Bisa dikembalikan ke PIC pengadaan selama belum terbit. Tercatat di riwayat (*PIC Ditunjuk*).
- **Antrean Approval:** Di Rendan → PIC Perencana (ditunjuk/pengadaan) & Team Leader; Di Laksdan → PIC Pelaksana (ditunjuk/pengadaan), TL Pengadaan, Admin; Menunggu Terbit → TL Pengadaan & Admin. TL ICC kini juga melihat antrean Amandemen (sebagai Rendan).
- Dokumen DO digenerate saat PIC mengajukan ke TL Pengadaan (untuk diperiksa) dan diperbarui saat terbit.
- **Data berjalan:** amandemen yang sudah di Laksdan tetap di Laksdan (tidak melewati Rendan); DO yang sudah lewat tahap pengajuan tidak diminta Lampiran Pendukung.
- **Riwayat aktivitas baru:** Nota Dinas Amandemen Diteruskan ke Laksdan, Amandemen/DO Diajukan ke TL Pengadaan, Amandemen/DO Dikembalikan ke PIC Pelaksana.
- **Rute baru:** amandemen `nodis-rendan` (`amendments.memo`), `teruskan` (`amendments.forward`), `ajukan-terbit` (`amendments.submit-issue`), `kembalikan-penerbitan` (`amendments.return-issue`), `pic-rendan` (`amendments.rendan-pic`); DO `nodis-do/berkas` (`delivery-orders.upload-memo` / `memo-file`), `ajukan-terbit`, `kembalikan-penerbitan`, `pic` (`delivery-orders.pic`, `rendan=true|false`). `terbitkan` kini hanya untuk TL Pengadaan / Admin.
- **Migrasi:** `2026_11_28_144617_align_the_do_and_amendment_flows`.
- **Test:** `RequestFlowTest` (baru), `AmendmentTest`, `DeliveryOrderTest`, `ApprovalQueueTest`, `AmendmentPicTest`, `AmendmentDeleteTest`.


### Akun & Dashboard Manager UP (4 Desember 2026)

- **Peran baru Manager UP** (`manager`): hanya memantau seluruh proses pengadaan, tanpa aksi apa pun. Rincian ada di Bab 3 → *Manager UP* dan Bab 8 → *Dashboard Manager UP*.
- **Layout khusus:** halaman `resources/js/pages/manager/dashboard.tsx` berisi banner navy, tab Ringkasan, Seluruh Pengadaan, Anggaran, dan Per Bidang. Datanya dari `App\Support\ManagerOverview`.
- **Hak bawaan:** lihat seluruh pengadaan, serta menu Monitoring, Laporan, Arsip Dokumen, Perencanaan Anggaran, dan Monitoring Publik. Menu kerja (Perencanaan, Pelaksanaan, Approval, Penunjukan PIC) dan seluruh aksi tetap tertutup.
- **Akun:** Administrator membuat akun lewat **Pengguna** dengan peran *Manager UP*. Seeder menambah akun uji `manager.up@upkendari.test`.
- **Migrasi:** `2026_12_04_010829_grant_the_manager_up_role_its_monitoring_rights`.
- **Test:** `ManagerDashboardTest` (baru).

### Cash Card & Akun Manager UL (4 Desember 2026)

- **Peran baru:** *Manager UL* (`manager_ul`, 4 akun, satu per UL) dan *Pengusul Cash Card (UL)* (`pengusul_ul`, di bawah Manager UL). Keduanya hanya bisa membuka fitur Cash Card. Rincian ada di Bab 3.
- **Fitur Cash Card:** alur Pengusul → Manager UL → PIC Keuangan (isi PRK + COA) → TL Keuangan (selesai). Rincian ada di Bab 8 → *Cash Card UL*.
- **Pengguna:** form pengguna menampilkan pilihan *UL yang Dipimpin* untuk Manager UL. Untuk Pengusul UL, TL wajib berupa Manager UL.
- **Seeder:** `UserSeeder` menambah 4 akun Manager UL `manager.ul.*@upkendari.test`.
- **Migrasi:** `2026_12_04_014514_create_cash_cards_table` (tabel `cash_cards` + kolom `users.ul_group`).
- **Test:** `CashCardTest` (baru).

### Akun Pengusul Cash Card per UL (4 Desember 2026)

- `UserSeeder` menambah 4 akun *Pengusul Cash Card (UL)*, satu di bawah setiap Manager UL: `pengusul.ul.{wuawua,poasia,kolaka,baubau}@upkendari.test`. Kolom TL langsung terisi Manager UL yang sesuai, sehingga pilihan Unit / Central mengikuti UL tersebut. Kata sandi akun lama tidak diubah saat seeder dijalankan ulang.
- **Test:** `CashCardTest::test_the_seeder_creates_a_pengusul_cash_card_under_each_manager_ul`.

### Rincian Pekerjaan pada Cash Card (4 Desember 2026)

- Form cash card kini punya **Rincian Pekerjaan opsional**: poin-poin pekerjaan dengan volume, satuan, dan harga satuan masing-masing, tampil seperti tabel Rincian Item di editor dokumen (tempel dari Excel, total otomatis), tanpa kelompok, hanya tombol Tambah Item.
- Tabel rincian baru tampil setelah tombol **Tambah Rincian Pekerjaan** ditekan (atau otomatis untuk cash card yang sudah punya rincian).
- Dengan rincian, Nilai = total rincian, dan Volume/Satuan cash card tidak diisi. Tanpa rincian, Nilai, Volume, dan Satuan tetap diisi seperti sebelumnya.
- Detail cash card menampilkan tabel rincian, dan kolom daftar menjadi *Volume / Rincian*.
- `ItemListCard` mendapat prop `descriptionLabel` (bawaan "Uraian Barang/Jasa") dan `allowGroups` (bawaan `true`; cash card memakai `false`), sehingga editor dokumen tidak berubah. Server menolak baris kelompok pada cash card.
- **Migrasi:** `2026_12_04_023940_create_cash_card_items_table` dan `2026_12_04_025312_make_the_cash_card_volume_and_unit_optional` (kolom `volume` / `unit_of_measure` boleh kosong).
- **Test:** `CashCardTest::test_the_rincian_pekerjaan_sets_the_value_and_is_kept_in_order` dan `test_a_card_without_rincian_takes_its_own_value_volume_and_unit` (baru); test alur ikut memakai rincian.

### Ekspor Excel Cash Card (4 Desember 2026)

- Tombol **Ekspor Excel** di halaman Cash Card untuk Pengusul UL, Manager UL, staf Keuangan, TL Keuangan, dan Administrator. Isinya cash card yang terlihat oleh masing-masing peran, sesuai filter di layar, dalam dua sheet tabel: *Cash Card* dan *Rincian Pekerjaan*. Rincian ada di Bab 8 → *Cash Card UL*.
- **Rute:** `GET /cash-card/excel` (`cash-cards.export`).
- **Test:** `CashCardTest::test_each_role_exports_the_cards_it_sees_as_an_excel_table`.

### Periode Cash Card, Ekspor per Periode, & Modal Persetujuan Tanpa Gulir (4 Desember 2026)

- **Periode:** isian Tahun dan Bulan (wajib) pada form cash card. Periode tampil di daftar, detail, dan Excel. Cash card lama tidak punya periode ("—").
- **Filter & ekspor per periode:** baris *Periode* (Semua tahun / Semua bulan) menyaring daftar sekaligus Excel. Tombol **Ekspor Excel** dipindah ke baris ini (hijau, di sisi kanan) dan menampilkan periode terpilih.
- **Modal persetujuan:** tata letak dua kolom yang muat di layar laptop 1366×768 tanpa gulir samping/bawah. Panel aksi ada di kanan atas, dan Rincian memakai tabel ringkas selebar kolom.
- **Migrasi:** `2026_12_04_031756_add_the_period_to_cash_cards`.
- **Test:** `CashCardTest::test_a_card_is_raised_for_a_period` (baru); test ekspor diperluas untuk filter periode dan kolom PERIODE.

### Cash Card: TL Keuangan Mengembalikan ke Pengusul, Termasuk Setelah Selesai (5 Desember 2026)

- Setelah disetujui Manager UL, fitur kembalikan **hanya ada di TL Keuangan** (dan Administrator), dan cash card dikembalikan ke **pengusul** untuk diperbaiki, saat *Menunggu TL Keuangan* maupun **setelah Selesai diproses**. Panelnya berjudul *Koreksi TL Keuangan* bila sudah selesai.
- Pengusul memperbaiki lalu mengajukan ulang; alurnya mulai lagi dari Manager UL.
- Pengembalian lama TL Keuangan ke Staf Keuangan (rute `cash-cards.return-finance`) **dihapus**; semua pengembalian lewat `cash-cards.return`.
- **Migrasi:** `2026_12_04_033514_record_who_returned_a_cash_card` (`returned_by`, `returned_at`, `returned_from`, `return_note`).
- **Test:** `CashCardTest::test_only_tl_keuangan_returns_an_approved_card_to_its_pengusul_to_be_fixed_even_once_processed` (baru); alur utama di `test_a_card_goes_from_the_pengusul_through_the_manager_and_keuangan_to_tl_keuangan` disesuaikan (TL Keuangan mengembalikan ke pengusul).

### Pagu Anggaran Bulanan & Sisa Anggaran Cash Card (7 Desember 2026)

- Bagian **Anggaran** menginput **satu pagu per bulan** di Perencanaan Anggaran. Halaman itu menampilkan sisa anggaran per bulan dan per tahun, serta kartu kecil akumulasi tahunan.
- Pagu yang sama dipakai **Cash Card**: berkurang otomatis setiap cash card **Selesai diproses** TL Keuangan, sesuai periode cash card. Halaman Cash Card menampilkan kartu kecil Pagu, Terpakai, Sisa Anggaran tahun itu, Sisa bulan itu, dan rincian per bulan.
- **Migrasi:** `2026_12_06_192833_create_monthly_budgets_table`.
- **Test:** `MonthlyBudgetTest` (baru, 7 test). `CashCardTest` dan `BudgetPlanTest` tetap lulus.

### Pagu Hanya Diinput Anggaran, Dipakai Juga oleh Pengadaan (7 Desember 2026)

- Pagu bulanan **hanya bisa diinput peran Anggaran**. Administrator dan peran lain hanya melihat.
- Pagu yang sama kini juga **dipakai pengadaan**: setiap pengadaan yang **pembayarannya lunas** mengurangi pagu pada bulan pelunasannya, dengan nilai setelah nego atau HPE.
- Tabel pagu memisahkan kolom *Cash Card Selesai*, *Pengadaan Lunas*, dan *Total Terpakai*. Kartu Terpakai menampilkan rincian keduanya.
- **Test:** `MonthlyBudgetTest`, dengan test baru `test_procurements_paid_in_full_spend_the_pagu_of_the_month_they_were_paid` dan `test_only_the_anggaran_role_sets_the_pagu`.

### Bagikan Sertifikat Penilaian per Tahun lewat Chat (18 Desember 2026)

- Panel baru **Sertifikat Penilaian per Tahun** di daftar Penilaian Penyedia: semua sertifikat akumulasi satu tahun digabung dalam satu PDF dan dibagikan lewat WhatsApp dengan format pesan yang sama seperti "Kirim ke Pengadaan", plus tombol Salin Pesan.
- Rute publik bertanda tangan `vendor-assessments.download-yearly-certificates`; renderer sertifikat dipecah menjadi `certificateContent()` agar sertifikat tunggal dan gabungan memakai tampilan yang sama (`certificatesPdf()`).
- **Test:** `VendorAssessmentTest::test_every_certificate_of_a_year_is_shared_as_one_signed_pdf` dan `test_the_yearly_certificates_render_one_page_each` (baru); seluruh test penilaian penyedia tetap lulus.
- **Pilihan lengkap/semua:** panel kini memberi pilihan *Semua penilaian* atau *Hanya yang lengkap*; tautan kedua memakai `?lengkap=1`. Test baru `test_the_yearly_certificates_can_be_limited_to_the_complete_ones`.

### Daftar Pengadaan Review Manager UL & Pembatasan Unit Spesifik TL UL (19 Desember 2026)

- **Manager UL (`manager_ul`):** kini mendapat menu **Daftar Pengadaan** (`/pantau-ul`) di samping **Cash Card** untuk meninjau seluruh pengadaan pada unit pembangkit di bawah UL-nya secara *read-only*. Halaman hanya menampilkan tahap proses, identitas utama, dan status kelengkapan checklist (tanpa berkas, tautan unduh/pratinjau, maupun nilai finansial HPE/nego). Dashboard Manager UL tetap mengarah ke Cash Card, dan akun Pengusul Cash Card (`pengusul_ul`) tetap diblokir dari `/pantau-ul`.
- **TL / Admin UL (`pemantau_ul`):** cakupan akses kini dibatasi per unit pembangkit yang ditandai secara spesifik melalui tabel pivot `target_unit_user` (mis. TL Operasi PLTD Bau Bau hanya melihat PLTD Bau Bau; Admin UL ditandai seluruh unit UL-nya). Akun tanpa unit yang ditandai bersifat *fail-closed* (0 data pada daftar dan HTTP 403 pada detail).
- **Manajemen Pengguna:** Administrator wajib memilih minimal satu unit pembangkit yang dipantau saat membuat atau mengubah akun `pemantau_ul` dengan tombol cepat *Pilih semua unit UL ini* dan *Kosongkan*. Kolom *Bidang* menampilkan daftar unit yang ditandai untuk `pemantau_ul` dan keterangan *Seluruh unit cakupan* untuk `manager_ul`.
- **Seeder & Migrasi:** `2026_12_19_061518_create_target_unit_user_table` membuat tabel pivot dan memanggil `UlMonitorUserSeeder::syncMonitoredUnits()` untuk menandai seluruh 41 akun `pemantau_ul` eksisting tanpa menimpa pengaturan manual berikutnya.
- **Test:** `UlMonitoringTest`, `CashCardTest`, `UserManagementTest`.

### Filter Metode Pengadaan (SPK, SPPL, PJ) di Daftar Pengadaan (19 Desember 2026)

- Menambahkan dropdown filter **Metode Pengadaan** yang bersumber dari data master `ContractNumberFormat` (`MasterDataOptions::contractFormats()`: SPK, SPPL, PJ; tanpa Amd dan DO) pada halaman **Daftar Pengadaan** (`/procurements`) melalui `extraSelects` di `ProcurementFilterBar` dan pada **Daftar Pengadaan UL** (`/pantau-ul`) agar konsisten dengan menu Manager UL & Pemantau UL.
- Query parameter yang dipakai adalah `contract_number_format_id`, selaras dengan halaman Perencanaan dan Pelaksanaan.
- **Test:** `ContractFormatFilterTest::test_the_procurement_list_is_filtered_by_contract_format_and_excludes_amd_and_do`, `UlMonitoringTest::test_ul_monitoring_list_filters_by_contract_format_and_excludes_amd_and_do`.

### Penyederhanaan Daftar Pengadaan & Unduhan Kontrak untuk Manager UL dan TL UL (19 Desember 2026)

- Halaman `/pantau-ul` untuk **Manager UL** (`manager_ul`) dan **TL / Admin UL** (`pemantau_ul`) disederhanakan: seluruh halaman **Detail Progres** (`/pantau-ul/{procurement}`, `show.tsx`), status progres rinci, tahapan pipeline, progres checklist, PIC, dan data detail lainnya dihapus/tidak ditampilkan.
- Daftar hanya menampilkan **Pengadaan** (nama, nomor, lencana format kontrak SPK/SPPL/PJ), **Unit Tujuan**, **Status** (lencana *Terkontrak* hanya bila sudah terkontrak dan tidak batal), serta tombol **Unduh Kontrak** untuk berkas kontrak bertanda tangan (`spk`, `spk-pasal`, `purchase-order`, `lampiran-sp`).
- Rute baru `GET /pantau-ul/{procurement}/kontrak/{upload}` (`ul-monitoring.contract`) memvalidasi cakupan unit, status terkontrak, kepemilikan pengadaan, dan jenis dokumen kontrak; dokumen non-kontrak (mis. RKS/TOR/HPE) ditolak (`404`). Role lain tidak terpengaruh.
- **Test:** `UlMonitoringTest` diperbarui (menghapus asersi halaman detail dan menambah pengujian keamanan status terkontrak serta unduhan kontrak).

### Tanggal Mulai/Berakhir, Sisa Hari, & Notifikasi Kontrak Akan Berakhir untuk Manager UL & TL UL (19 Desember 2026)

- Halaman `/pantau-ul` kini menampilkan kolom **Mulai Kontrak**, **Berakhir Kontrak**, dan **Sisa Hari** untuk pengadaan yang sudah terkontrak (lencana merah bila lewat/hari ini, kuning bila ≤ 14 hari, netral bila > 14 hari, atau `Selesai` bila sudah tuntas).
- Menambahkan kartu ringkasan klik-filter **Kontrak Akan Berakhir**, filter status `Akan Berakhir (≤ 14 Hari)` (`?expiring=1`), dan banner peringatan di bagian atas halaman bila terdapat kontrak aktif yang mendekati atau melewati tanggal berakhir.
- Menambahkan notifikasi database `ContractExpiringNotification` (tautan diarahkan ke `/pantau-ul?search=...`) yang dikelola oleh `UlContractExpiryNotifier` dengan deduplikasi per `(procurement_id, end_date, milestone: h_14/h_7/h_3/h_1/h_0/expired)`.
- Notifikasi dikirim saat Manager UL / TL UL membuka `/pantau-ul` atau `/notifications/feed`, serta melalui perintah terjadwal harian `contracts:notify-ul-expiring` (pukul 08:00). Akun nonaktif dan role lain tidak menerima notifikasi ini.
- **Test:** `UlMonitoringTest::test_contract_dates_remaining_days_and_expiring_filter_work_for_ul_users`, `UlMonitoringTest::test_expiring_contract_notifications_are_scoped_deduplicated_and_point_to_ul_monitoring`.
