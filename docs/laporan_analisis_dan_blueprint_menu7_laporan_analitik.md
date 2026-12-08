# Analisis Mendalam & Blueprint Pengembangan Tuntas Menu 7 (Laporan dan Analitik)

Dokumen ini menjelaskan secara menyeluruh **konsep dan cara kerja Menu 7 (`WF-07`)**, hasil **audit kode aktual SIM-KERMA UNIPAR**, **rujukan standar eksternal**, serta **peta jalan pengembangan langkah demi langkah sampai selesai** agar Menu 7 benar-benar menjadi pusat keputusan pimpinan dan pelaporan akreditasi yang akurat serta mudah digunakan.

---

## 1. Memahami Esensi & Cara Kerja Menu 7 (Mental Model)

### Mengapa Menu 7 Ada dan Apa Bedanya dengan Menu 1 (Dashboard)?
Banyak pengembang awalnya bingung membedakan **Menu 1 (`Dashboard`)** dengan **Menu 7 (`Laporan dan Analitik`)**. Perbedaannya sangat tegas dalam praktik tata kelola kampus:
- **Menu 1 (`Dashboard`)** adalah *Layar Pantau Harian Operasional* — menjawab pertanyaan staf hari ini: *"Dokumen apa yang baru masuk antrean verifikasi? Perjanjian apa yang minggu ini hampir habis?"*
- **Menu 7 (`Laporan dan Analitik`)** adalah **Pusat Pelaporan Resmi, Analitik Eksekutif, & Bukti Akreditasi (*Executive Decision & Institutional Reporting Hub*)** — muara akhir yang menggabungkan seluruh data dari **Menu 2 (Mitra)**, **Menu 3 & 4 (Dokumen & Status FSM)**, **Menu 5 (Realisasi Kegiatan & Luaran IKU 6)**, dan **Menu 6 (Skor Evaluasi Skala Likert)** menjadi informasi matang yang siap disaring, dianalisis, diekspor ke Excel, dan dicetak sebagai dokumen resmi.

Dalam dunia nyata di kampus, Menu 7 digunakan oleh **3 kelompok pengguna** untuk kebutuhan yang sangat spesifik:
1. **Rektorat & Pimpinan Fakultas (Rapat Tinjauan Manajemen / RTM):**
   Melihat tren pertumbuhan kerja sama antar-tahun, membandingkan **Program Studi / Unit mana yang produktif** vs **mana yang pasif (`0 kerja sama` atau `0 kegiatan`)**, serta meninjau rata-rata mutu kemitraan dari hasil evaluasi Menu 6 untuk menentukan arah kebijakan kampus.
2. **Tim Akreditasi Prodi & Institusi (Penyusun Borang LKPS BAN-PT / LAM):**
   Menyaring laporan khusus **1 Prodi/Unit** pada rentang **3 tahun terakhir (`TS-2 s.d. TS`)**, lalu langsung mengunduh tabel **Rencana, Realisasi Kegiatan, Tingkat Mitra (Internasional/Nasional/Lokal), dan Bukti Luaran** ke Excel tanpa perlu mengetik ulang satu per satu dari map arsip.
3. **Staf Biro Kerja Sama (BKUI) untuk Pelaporan LaporKerma Kemdiktisaintek & Laporan Tahunan:**
   Mencetak laporan rekapitulasi kerja sama aktif dan tidak aktif lengkap dengan **Kop Resmi Universitas Parna Raya**, keterangan filter periode aktif, dan blok tanda tangan pejabat berwenang untuk arsip fisik maupun PDF resmi.

> [!IMPORTANT]
> Secara arsitektur data, Menu 7 **tidak meminta pengguna menginput ulang data baru**. Menu 7 bekerja sebagai *Mesin Agregasi & Penyaji Cerdas (Read-Only Analytical Engine)*: begitu staf mencatat mitra di Menu 2, mengesahkan naskah/adendum di Menu 4, mengunggah bukti kegiatan di Menu 5, atau mengisi skor evaluasi Likert di Menu 6, seluruh grafik dan tabel laporan di Menu 7 otomatis terbarui saat itu juga (*Single Source of Truth*).

### Alur Kerja Menu 7 dalam Ekosistem SIM-KERMA UNIPAR

```mermaid
flowchart LR
    M2["Menu 2: Master Mitra (Kategori & Cakupan)"] --> ENGINE["Mesin Agregasi & Filter Multi-Dimensi Menu 7"]
    M34["Menu 3 & 4: Dokumen MoU/MoA/IA & Status FSM"] --> ENGINE
    M5["Menu 5: Realisasi Kegiatan & Bukti Luaran IKU 6"] --> ENGINE
    M6["Menu 6: Skor Evaluasi Likert & Rekomendasi"] --> ENGINE
    ENGINE --> V1["1. Kartu KPI & Grafik Analitik (Ikut Berubah Sesuai Filter)"]
    ENGINE --> V2["2. Tiga Mode Tabel Laporan (Dokumen, Kegiatan/LKPS, Rekap Unit)"]
    V1 & V2 --> OUT1["Ekspor Excel Terformat (.xls) & Data Mentah (.csv)"]
    V1 & V2 --> OUT2["Cetak PDF Resmi Berkop UNIPAR & Blok Tanda Tangan"]
```

---

## 2. Audit Spesifikasi `WF-07` vs Kondisi Kode Saat Ini

Berdasarkan spesifikasi resmi institusi pada [SimkermaController.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Http/Controllers/SimkermaController.php#L288-L301), terdapat **6 sub-fitur wajib `WF-07`**. Berikut hasil audit kepatuhan terhadap implementasi saat ini pada [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6166-L6491):

| No | Spesifikasi Resmi `WF-07` | Status di Kode Saat Ini | Celah / Masalah yang Harus Diselesaikan |
|---:|---|---|---|
| 1 | Rekapitulasi kerja sama aktif dan tidak aktif | **Parsial & Ada Bug Hitung** | Dokumen berstatus `DRAFT` **hilang dari rincian**, sehingga penjumlahan baris rincian tidak sama dengan total dokumen; dokumen aktif yang sedang proses Adendum juga belum dihitung sebagai cakupan aktif; dan angka kartu **tidak ikut berubah** saat filter dipilih. |
| 2 | Laporan berdasarkan tahun, mitra, unit, dan jenis kerja sama | **Belum Lengkap** | Baru ada 3 dropdown (`Tahun`, `Unit`, `Jenis`). **Filter berdasarkan Mitra / Kategori Mitra** (yang tertulis eksplisit di spesifikasi!), **Status Keaktifan**, dan **Pencarian Mitra** belum tersedia. Logika tahun juga mengabaikan `start_date`. |
| 3 | Laporan rencana dan realisasi kegiatan | **Terpotong (`.first()`)** | Tabel hanya menampilkan 1 baris per dokumen dan memotong nama kegiatan dengan `$docActs->first()->activity_name`, sehingga jika 1 MoU punya 4 kegiatan, **3 kegiatan lainnya tersembunyi** dari laporan dan ekspor. |
| 4 | Laporan luaran kerja sama | **Teks Digabung Mentah** | Semua luaran digabung dengan titik-koma (`;`) di 1 sel sempit `200px` yang terpotong `text-truncate`, tanpa informasi **Bentuk Kegiatan IKU 6**, peserta/manfaat, maupun status kelengkapan **Bukti Sahih** (PDF laporan / foto). |
| 5 | Ekspor laporan ke Excel atau PDF | **Sangat Dasar** | Tombol ekspor hanya menghasilkan `.csv` mentah dari `td.innerText` (teks badge dan ID menumpuk jadi satu), belum ada ekspor `.xls` terformat rapi. Tombol cetak hanya memanggil `window.print()` mentah tanpa `@media print`, tanpa Kop Kampus UNIPAR, dan tanpa tanda tangan pejabat. |
| 6 | Rekapitulasi data | **Belum Ada Tabel Agregat & Grafik** | Belum ada tabel matriks rekapitulasi agregat per **Unit/Prodi** maupun per **Kategori Mitra**, serta belum ada **1 pun grafik visual analitik** walaupun menu ini bernama *Laporan dan Analitik*. |

---

### 9 Temuan Bug Logika & Celah UX Aktual di Kode Sumber

> [!WARNING]
> Temuan berikut diidentifikasi langsung dari pembacaan kode [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6166-L6491) dan akan terlihat jelas apabila diuji oleh dosen penguji, pimpinan kampus, maupun tim akreditasi.

1. **Kartu Rekapitulasi Berlabel "Real-Time" Membeku Saat Filter Digunakan ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6242-L6303) & [L6418-L6438](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6418-L6438)):**
   Saat pengguna menyaring laporan ke `Tahun 2026` atau `Prodi Teknik Informatika`, fungsi JavaScript `applyReportFilters()` hanya menyembunyikan baris `<tr>` pada tabel bawah, sementara angka pada 2 Kartu Rekapitulasi di atasnya **tetap menampilkan total seluruh universitas**. Hal ini membingungkan pimpinan karena angka ringkasan dan isi tabel menjadi tidak sinkron.
2. **Bug Selisih Matematika Total Dokumen (`DRAFT` Tercecer & Siklus Adendum) ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6168-L6173)):**
   Variabel `$totalAllDocs` menghitung seluruh dokumen di database, tetapi rincian di bawahnya hanya menampilkan `ACTIVE`, `WARNING`, `EXPIRED + CANCELLED`, `REVIEW`, dan `VERIFIED`. Dokumen berstatus `DRAFT` tidak dihitung sama sekali di dalam rincian, sehingga jumlah kelima baris tidak genap 100%. Selain itu, dokumen aktif yang sedang menjalani pembaruan Adendum (`hasActiveSnapshot()`) belum dikelompokkan sebagai kemitraan yang masih memiliki payung hukum aktif.
3. **Ketidaklengkapan Filter `WF-07` Poin 2 & Inkonsistensi Penentuan Tahun dengan Portal Depan ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6181-L6183) & [L6207-L6239](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6207-L6239)):**
   - Spesifikasi `WF-07` Poin 2 mewajibkan *"Laporan berdasarkan tahun, mitra, unit, dan jenis kerja sama"*, tetapi filter **Mitra / Kategori Mitra** belum dibuat.
   - Penentuan tahun di Menu 7 hanya memakai `date_signed` lalu `created_at` (mengabaikan `start_date`), berbeda dengan [HomeController.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Http/Controllers/HomeController.php#L77) yang menggunakan `COALESCE(YEAR(start_date), YEAR(date_signed), YEAR(created_at))`. Akibatnya, jumlah dokumen per tahun di Menu 7 bisa berbeda dengan grafik di halaman depan portal!
4. **Nol Visualisasi Grafik Analitik Padahal Pustaka `ApexCharts` Sudah Tersedia Offline:**
   Menu 7 bertajuk **Laporan dan Analitik**, namun saat ini 100% hanya berisi teks dan 1 tabel. Padahal proyek SIM-KERMA sudah memiliki pustaka lokal `public/partial/libs/apexcharts/apexcharts.min.js` (digunakan pada [home.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/home.blade.php#L950)) yang bekerja cepat secara offline tanpa bergantung koneksi internet.
5. **Pemotongan Multi-Kegiatan per Dokumen (`$docActs->first()`) ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6346-L6350)):**
   Karena hanya ada 1 tabel berbasis dokumen (`1 baris = 1 dokumen`), kontrak MoU/MoA yang memiliki banyak kegiatan di Menu 5 hanya ditampilkan judul kegiatan pertamanya saja. Tim akreditasi tidak bisa mendapatkan daftar rinci per kegiatan beserta kategori IKU 6, jadwal, PIC pelaksana, dan bukti luarannya.
6. **Tidak Ada Tabel Rekapitulasi Agregat Per Unit / Prodi & Kategori Mitra (`WF-07` Poin 6):**
   Ketika Rektor bertanya *"Berapa jumlah kerja sama aktif dan persentase realisasi kegiatan di masing-masing Prodi?"*, pengguna saat ini harus menghitung manual satu per satu menggunakan filter, karena belum ada mode tabel agregat per Unit/Prodi dan per Kategori Mitra.
7. **Terputus dari Data Evaluasi Mutu Menu 6 (`DocumentEvaluation`) & Cakupan Mitra Menu 2 (`Partner`):**
   Padahal pada [SimkermaController.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Http/Controllers/SimkermaController.php#L54), query `$documents` sudah melakukan *eager loading* relasi `evaluations` dan `partner`. Namun Menu 7 sama sekali belum menampilkan **Skor Evaluasi Likert & Rekomendasi Menu 6** maupun **Tingkat Cakupan Mitra (`Internasional` vs `Dalam Negeri`)** yang sangat dibutuhkan dalam tabel akreditasi.
8. **Tidak Ada Pesan Kosong (*Empty Filter State*) Saat Hasil Saringan 0 Data ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6423-L6438)):**
   Jika kombinasi filter yang dipilih menghasilkan 0 baris, seluruh isi `<tbody>` menghilang begitu saja menyisakan header tabel kosong tanpa pesan penjelasan kepada pengguna.
9. **Ekspor `.csv` Mentah & `window.print()` Tanpa Tata Letak Dokumen Resmi ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6195-L6200) & [L6453-L6486](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L6453-L6486)):**
   - Hasil unduhan CSV menggabungkan nama mitra, kategori, simbol `•`, dan kode `UNIPAR-2026-XXX` ke dalam satu sel teks mentah, serta tidak mencantumkan judul laporan maupun filter yang sedang digunakan.
   - Menekan *Cetak Dokumen Resmi* hanya memanggil dialog cetak browser apa adanya tanpa Kop Resmi Universitas Parna Raya, tanpa ringkasan filter aktif, dan tanpa kolom pengesahan pejabat.

---

## 3. Referensi Eksternal untuk Menyempurnakan Menu 7

1. **Standar Instrumen Akreditasi BAN-PT / LAM (Format Tabel 1 LKPS — Kerja Sama Tridharma) & Pelaporan IKU 6 / LaporKerma Kemdiktisaintek (Kepmendikbudristek No. 210/M/2023):**
   - Dalam penyusunan Laporan Kinerja Program Studi (LKPS) BAN-PT maupun LAM (LAM INFOKOM, LAMEMBA, LAMDIK, LAM-PTKes), tabel kerja sama mewajibkan struktur informasi yang spesifik: **Lembaga Mitra**, **Tingkat (`Internasional`, `Nasional`, atau `Wilayah/Lokal`)**, **Judul & Bentuk Kegiatan Kerja Sama (IKU 6)**, **Manfaat/Luaran bagi Prodi yang Diakreditasi**, **Waktu & Durasi**, serta **Bukti Kerja Sama & Bukti Sahih Pelaksanaan** pada rentang waktu penilaian (`TS-2 s.d. TS` / 3 tahun terakhir).
   - Dengan menyediakan preset filter **"3 Tahun Terakhir (Periode Akreditasi)"** dan tab khusus **Laporan Kegiatan & Luaran (Format LKPS & IKU 6)** di Menu 7, SIM-KERMA langsung memangkas waktu kerja tim akreditasi kampus dari berhari-hari menjadi hitungan detik.
2. **Arsitektur Dashboard Analitik Eksekutif — *Inverted Pyramid & Cross-Filtered Views* (Stephen Few, *Information Dashboard Design* & Nielsen Norman Group):**
   - Tata letak analitik yang mudah dipahami pimpinan mengikuti struktur **Piramida Terbalik 3 Lapis yang Saling Tersinkronisasi (*Cross-Filtered*)**:
     1. *Lapisan 1 (Atas — Konteks & KPI Ringkas):* Baris filter global + 6 kartu KPI utama yang **angkanya langsung berubah mengikuti filter** (bukan statis).
     2. *Lapisan 2 (Tengah — Pola Visual Cepat):* 2–3 grafik ringkas (tren tahunan, proporsi status/cakupan mitra, perbandingan realisasi unit/bentuk kegiatan IKU 6) untuk menangkap pola dan ketimpangan dalam 5 detik.
     3. *Lapisan 3 (Bawah — Rincian Bukti & Tindak Lanjut):* Tabel multi-mode dengan tautan *drill-down* langsung ke Detail Dokumen (Menu 3), Kegiatan (Menu 5), atau Evaluasi (Menu 6).
3. **Standar Pelaporan Resmi & Ekspor Sistem Informasi Perguruan Tinggi (*Official Print Media & Clean Spreadsheet Export*):**
   - Memisahkan tampilan layar interaktif dari tampilan cetak resmi menggunakan aturan CSS `@media print` orientasi A4/Landscape: menyembunyikan seluruh navigasi aplikasi, tombol, dan input dropdown, lalu menampilkan **Kop Surat Resmi Institusi**, **Judul Mode Laporan Aktif**, **Metadata Kriteria Filter & Tanggal Cetak (WITA)**, tabel bergaris tegas bebas potongan (`text-truncate` dilepas saat cetak agar luaran terbaca utuh!), serta **Blok Tanda Tangan Pejabat Pengesah**.
   - Menyediakan **2 opsi unduhan spreadsheet**: **Excel Terformat (`.xls`)** lengkap dengan kop judul & ringkasan KPI untuk lampiran laporan pimpinan, serta **CSV Bersih (`.csv` UTF-8)** dengan kolom terpisah rapi untuk pengolahan statistik lanjutan.

---

## 4. Rancangan Desain & Fitur Target Menu 7 (*To-Be Architecture*)

### A. Panel Filter Multi-Dimensi Lengkap + Preset Akreditasi (`WF-07` Poin 2)
Melengkapi bar filter lama (3 filter) menjadi **Panel Kriteria Laporan Lengkap** yang responsif dan sangat mudah dipakai:
1. **Periode / Tahun:** `Semua Tahun`, **Preset Cepat: `3 Tahun Terakhir (TS-2 s.d. TS Akreditasi)`**, serta pilihan tahun individual (dihitung seragam memakai `COALESCE(start_date, date_signed, created_at)` agar 100% sinkron dengan Portal Depan).
2. **Unit / Fakultas / Prodi:** `Semua Unit` + daftar seluruh unit pengusul.
3. **Kategori & Tingkat Mitra (`WF-07` Poin 2):** Kelompok sektor mitra (`Semua Kategori`, `Perguruan Tinggi`, `Pemerintah`, `Industri / DUDI`, `BUMN / BUMD`, `Rumah Sakit`, `Sekolah`, `Lembaga Penelitian`, `Organisasi / Lainnya`) + filter **Tingkat Cakupan (`Semua Tingkat`, `Internasional / Luar Negeri`, `Dalam Negeri`)**.
4. **Jenis Naskah:** `Semua Jenis`, `MoU`, `MoA / PKS`, `IA`.
5. **Status Keaktifan (`WF-07` Poin 1):** `Semua Status`, `Aktif Berlaku (Aktif, Warning H-90, & Siklus Adendum)`, `Tidak Aktif (Kedaluwarsa & Dibatalkan)`, `Tahap Pengajuan / Verifikasi (Draf, Review, Verified)`.
6. **Pencarian Cepat Mitra / Judul / Nomor** + tombol **Reset** + **Banner Indikator Kriteria Aktif** (menampilkan filter apa saja yang sedang diterapkan secara jelas di layar maupun di hasil cetak/ekspor).

### B. 6 Kartu KPI Eksekutif Tersinkronisasi Filter (*Live Cross-Filtered KPIs*)
Setiap kali pengguna mengubah filter apa pun di atas, keenam kartu KPI ini **otomatis dihitung ulang secara instan**:
1. **Total Dokumen Kerja Sama:** Jumlah naskah sesuai filter + rincian mini `MoU • MoA • IA`.
2. **Kerja Sama Aktif vs Tidak Aktif:** Jumlah naskah `Aktif Berlaku` vs `Tidak Aktif` + persentase rasio aktif (memperhitungkan perlindungan snapshot siklus Adendum dan menyertakan rincian dokumen tahap draf/verifikasi sehingga total 100% akurat tanpa selisih).
3. **Utilisasi Dokumen Aktif:** Persentase naskah aktif yang sudah memiliki realisasi kegiatan nyata (indikator kunci kepatuhan akreditasi & anti-*sleeping MoU*).
4. **Realisasi Agenda Kegiatan:** Jumlah kegiatan `Selesai` dibanding total rencana agenda + persentase keterlaksanaan.
5. **Bukti Luaran Sahih:** Jumlah kegiatan yang menghasilkan luaran nyata & berkas bukti terverifikasi.
6. **Indeks Mutu Evaluasi (Integrasi Menu 6):** Rata-rata skor Skala Likert (`X.XX / 5.00`) dari dokumen terfilter yang telah dievaluasi beserta predikat mutunya.

### C. Panel Visualisasi Grafik Analitik Interaktif (ApexCharts Lokal Offline)
Panel grafik analitik ringkas (dapat disembunyikan/ditampilkan dengan 1 klik) yang **juga otomatis ikut terbarui mengikuti filter aktif**:
- **Grafik 1 — Tren & Komposisi Kerja Sama per Tahun (Stacked Column Chart):** Memperlihatkan pertumbuhan `MoU`, `MoA`, dan `IA` dari tahun ke tahun.
- **Grafik 2 — Proporsi Status Keaktifan & Cakupan Mitra (Donut Chart):** Memperlihatkan porsi *Aktif Sah*, *Segera Berakhir (H-90)*, *Tahap Verifikasi/Draf*, dan *Tidak Aktif/Kedaluwarsa*, dilengkapi ringkasan badge *Internasional vs Dalam Negeri*.
- **Grafik 3 — Distribusi Bentuk Kegiatan IKU 6 / Produktivitas Unit (Horizontal Bar Chart):** Memperlihatkan bentuk kegiatan IKU 6 mana yang paling banyak terealisasi (Magang, Praktisi Mengajar, Riset Bersama, dll.) dan peringkat unit teraktif.

### D. 3 Sub-Tab Mode Laporan Siap Pakai (Menjawab Tuntas 6 Sub-Fitur `WF-07`)

> [!TIP]
> Daripada memaksakan seluruh informasi ke dalam 1 tabel sempit yang memotong data kegiatan, penggunaan **3 Sub-Tab Mode Laporan** membuat tampilan tetap bersih sekaligus memenuhi kebutuhan Pimpinan, Staf BKUI, dan Tim Akreditasi Prodi secara spesifik.

1. **Sub-Tab 1: Rekapitulasi Dokumen Kerja Sama (`WF-07` Poin 1 & 2)**
   - **1 baris = 1 Dokumen Kerja Sama.**
   - Kolom: *No*, *Tahun & Masa Berlaku (`start_date` – `end_date`)*, *Mitra, Kategori & Tingkat (`Internasional`/`Dalam Negeri`)*, *Nomor & Jenis Naskah*, *Unit Pengusul*, *Rencana vs Realisasi Kegiatan (`X Selesai / Y Agenda`)*, *Evaluasi Mutu Menu 6 (Skor Likert & Rekomendasi)*, *Status Dokumen (termasuk lencana Siklus Adendum)*, serta tombol *Detail* (khusus di layar).
2. **Sub-Tab 2: Laporan Rencana, Realisasi Kegiatan & Luaran — Format LKPS Akreditasi & IKU 6 (`WF-07` Poin 3 & 4)**
   - **1 baris = 1 Agenda Kegiatan Utuh** (tidak ada lagi kegiatan ke-2, ke-3, dst. yang terpotong `.first()`!).
   - Kolom selaras Tabel 1 LKPS BAN-PT/LAM: *No*, *Tahun*, *Lembaga Mitra & Tingkat (`Internasional`/`Nasional-Dalam Negeri`)*, *Payung Hukum (`Jenis & Nomor Naskah`)*, *Unit / PIC Pelaksana*, *Bentuk Kegiatan (IKU 6)*, *Judul Kegiatan & Peserta/Sasaran*, *Waktu Pelaksanaan & Status*, serta *Deskripsi Luaran & Bukti Sahih (`Laporan PDF` / `Dokumentasi Foto`)*.
3. **Sub-Tab 3: Rekapitulasi Data Agregat per Unit & Kategori Mitra (`WF-07` Poin 6)**
   - **Tabel Matriks Kinerja Per Unit / Fakultas / Prodi** (dilengkapi ringkasan pendamping per **Kategori Sektor Mitra**):
   - Kolom: *Unit / Prodi*, *MoU*, *MoA*, *IA*, *Total Dokumen*, *Aktif Berlaku*, *Tidak Aktif*, *Jumlah Agenda Kegiatan (Selesai / Total)*, *Bukti Luaran*, *Rasio Utilisasi Kontrak Aktif (%)*, dan *Rata-Rata Skor Evaluasi Likert*.
   - Pimpinan dapat langsung melihat perbandingan rapor kinerja antar-unit dalam satu pandangan.

### E. Ekspor Multi-Format Bersih (`.xls` + `.csv`) & Cetak PDF Resmi (`@media print`) (`WF-07` Poin 5)
- **Kontekstual Mengikuti Tab & Filter Aktif:** Menekan tombol ekspor ketika sedang membuka *Sub-Tab 2 (Kegiatan & Luaran)* akan mengekspor tabel kegiatan & luaran LKPS sesuai filter yang sedang aktif; menekan ekspor di *Sub-Tab 3* akan mengekspor matriks rekapitulasi unit, dan seterusnya.
- **Unduh Excel Terformat (`.xls`):** Berkas spreadsheet rapi berisi Kop Judul Laporan SIM-KERMA UNIPAR, Keterangan Filter Aktif, Tanggal Unduh WITA, Ringkasan KPI, dan Tabel Data Bersih dengan pemisahan kolom tegas (nama mitra, kategori, tingkat, nomor dokumen berada di kolom/format bersih, tanpa ikut menyertakan kolom tombol aksi).
- **Unduh CSV Data Bersih (`.csv` UTF-8 BOM):** Data murni terstruktur per kolom siap diimpor ke Excel Pivot, Google Sheets, atau pengolahan pelaporan kementerian.
- **Cetak Dokumen Resmi / Simpan PDF (`@media print` A4 Landscape):**
  - Otomatis menyembunyikan sidebar aplikasi, topbar, kotak filter input, area kontrol tombol, dan tautan aksi layar.
  - Otomatis menampilkan **Kop Resmi Universitas Parna Raya (Logo UNIPAR + Biro Kerja Sama & Urusan Internasional, Manado)**, **Judul Resmi sesuai Sub-Tab Aktif**, **Ringkasan Kriteria Filter & Statistik Eksekutif**, tabel penuh tanpa terpotong `text-truncate`, serta **Blok Pengesahan & Tanda Tangan Pejabat** di bagian bawah halaman terakhir.

---

## 5. Peta Jalan Pengembangan Sampai Selesai (3 Fase Implementasi)

Keunggulan besar pada tahap ini adalah fondasi basis data dari Menu 2 (`partners`), Menu 3 & 4 (`documents` + snapshot Adendum), Menu 5 (`activities` + `activity_category` + validasi berkas bukti), dan Menu 6 (`document_evaluations` Skala Likert) **sudah lengkap dan sudah di-*eager-load* pada `SimkermaController::index()`**. Dengan demikian, pengembangan Menu 7 sampai tuntas **tidak memerlukan migrasi skema tabel baru** dan bebas risiko merusak data menu sebelumnya.

### Fase 1: Penyiapan Dataset Analitik Terpadu & Konsistensi Aturan Bisnis
- Menyeragamkan perhitungan tahun dokumen menggunakan prioritas `start_date -> date_signed -> created_at` agar 100% konsisten dengan statistik Portal Depan ([HomeController.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Http/Controllers/HomeController.php#L77)).
- Menyusun pemetaan klasifikasi mitra (`Partner::normalizeCategoryGroup()`), tingkat cakupan mitra (`Internasional` vs `Dalam Negeri` dari relasi `partner->scope_coverage` & kategori mitra), pengelompokan status keaktifan yang akurat 100% (termasuk status `DRAFT` dan deteksi perlindungan cakupan aktif pada siklus Adendum `hasActiveSnapshot()`), serta integrasi nilai `latestEvaluation` dari Menu 6.

### Fase 2: Transformasi Antarmuka Analitik Eksekutif & 3 Sub-Tab Laporan (`index.blade.php`)
- Membangun **Panel Filter 6 Kriteria + Preset 3 Tahun Akreditasi (`TS-2 s.d. TS`) + Pencarian Cepat + Active Filter Banner**.
- Membangun **6 Kartu KPI Eksekutif *Live Cross-Filtered*** dan **3 Grafik Analitik Interaktif (`ApexCharts` lokal)** yang langsung memperbarui angka dan visualnya secara *real-time* saat filter diubah tanpa perlu *reload* halaman.
- Membangun **3 Sub-Tab Mode Laporan** (*Tab 1: Rekapitulasi Dokumen*, *Tab 2: Rencana, Realisasi Kegiatan & Luaran Format LKPS/IKU 6*, dan *Tab 3: Matriks Rekapitulasi Agregat per Unit & Kategori Mitra*) lengkap dengan penanganan *Empty Filter State* yang informatif dan tautan *drill-down* ke Menu 3, 5, dan 6.

### Fase 3: Mesin Ekspor Excel (`.xls`) & CSV Bersih + Tata Letak Cetak Resmi `@media print` & Verifikasi
- Mengimplementasikan fungsi ekspor ganda (**Excel `.xls` Terformat Berkop Metadata** & **CSV `.csv` Kolom Murni**) yang otomatis menyesuaikan dengan Sub-Tab laporan dan filter yang sedang aktif.
- Mengimplementasikan lembar gaya **`@media print` A4 Landscape Resmi** lengkap dengan Kop Universitas Parna Raya, pelepasan `text-truncate` agar seluruh deskripsi luaran tercetak utuh, dan Blok Tanda Tangan Pejabat di akhir laporan.
- Menjalankan verifikasi menyeluruh: pemeriksaan sintaks PHP & kompilasi Blade, uji konsistensi penjumlahan status dokumen 100%, uji sinkronisasi filter terhadap KPI–Grafik–3 Tabel, serta uji respons `HTTP 200 OK` pada `http://localhost:8000/simkerma?menu=7`.
