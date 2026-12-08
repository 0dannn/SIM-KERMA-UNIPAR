# Analisis Mendalam & Blueprint Pengembangan Tuntas Menu 5 (Pemantauan Pelaksanaan Kerja Sama)

Dokumen ini menjelaskan secara menyeluruh **konsep dan cara kerja Menu 5 (`WF-05`)**, hasil **audit kode aktual SIM-KERMA UNIPAR**, **rujukan standar eksternal**, serta **peta jalan pengembangan langkah demi langkah sampai selesai** agar Menu 5 tepat spesifikasi dan mudah digunakan oleh sivitas akademika.

---

## 1. Memahami Esensi & Cara Kerja Menu 5 (Mental Model)

### Mengapa Menu 5 Ada?
Dalam tata kelola perguruan tinggi, **Menu 3 & Menu 4** mengurus **naskah hukum di atas kertas** (MoU, MoA/PKS, dan IA hingga berstatus *Aktif Berlaku*). Namun, masalah terbesar kampus di seluruh Indonesia adalah fenomena **"Sleeping MoU" (MoU Tidur)**: dokumen sudah ditandatangani Rektor dan mitra, tetapi tidak pernah ada kegiatan nyata setelahnya.

**Menu 5 (`Pemantauan Pelaksanaan Kerja Sama`) adalah jembatan dari "Dokumen Hukum" menjadi "Kegiatan Nyata di Lapangan".**

> [!IMPORTANT]
> Berdasarkan pedoman **LaporKerma Kemdiktisaintek** dan **IKU 6 Perguruan Tinggi**, dokumen MoU/MoA yang aktif **belum dihitung sebagai capaian kinerja** apabila tidak memiliki bukti pelaksanaan kegiatan nyata (seperti magang mahasiswa, praktisi mengajar, riset bersama, atau penyusunan kurikulum) beserta berkas laporan dan dokumentasinya.

### Alur Kerja Menu 5 dalam Ekosistem 7 Menu SIM-KERMA UNIPAR

```mermaid
flowchart LR
    M4["Menu 4 & Menu 3: Naskah Sah Berlaku (MoU / MoA / IA)"] --> M5["Menu 5: Catat & Pantau Kegiatan Lapangan"]
    M5 --> S1["1. Rencana Agenda (Belum Dimulai)"]
    S1 --> S2["2. Pelaksanaan (Sedang Berjalan / Tertunda)"]
    S2 --> S3["3. Tuntas + Unggah Laporan & Foto (Selesai)"]
    S3 --> OUT3["Otomatis Masuk Lampiran Resmi di Detail Menu 3"]
    S3 --> OUT6["Otomatis Keluar dari Daftar MoU Tidur di Menu 6"]
    S3 --> OUT7["Otomatis Mengisi Capaian Realisasi & Luaran IKU 6 di Menu 7"]
```

### Siapa Melakukan Apa di Menu 5?
1. **Unit Pengusul / Prodi / Fakultas (`UNIT`):** Mencatat agenda kegiatan yang merujuk pada MoU/MoA/IA aktif, memperbarui progres pelaksanaan di lapangan, mengisi jumlah peserta (mahasiswa/dosen), dan mengunggah bukti laporan PDF/foto/sertifikat.
2. **Admin Biro Kerja Sama (`ADMIN`):** Memantau naskah aktif mana saja yang **belum memiliki kegiatan sama sekali**, menindaklanjuti kegiatan yang **tertunda/melewati jadwal**, dan memastikan kelengkapan bukti luaran sebelum pelaporan LaporKerma.
3. **Pimpinan / Rektorat (`LEADER`):** Memantau rasio keterlaksanaan kerja sama secara makro sebagai dasar evaluasi perpanjangan (Adendum) atau penghentian kemitraan.

---

## 2. Audit Spesifikasi `WF-05` vs Kondisi Kode Saat Ini

Berdasarkan spesifikasi resmi institusi pada [SimkermaController.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Http/Controllers/SimkermaController.php#L254-L270), terdapat **8 sub-fitur wajib `WF-05`**. Berikut hasil audit kepatuhan dan temuan bug pada kode saat ini:

| No | Spesifikasi Resmi `WF-05` | Status di Kode Saat Ini | Celah / Masalah yang Harus Diselesaikan |
|---:|---|---|---|
| 1 | Daftar kegiatan berdasarkan dokumen kerja sama | **Parsial** | Tabel menampilkan kegiatan yang ada, tetapi belum bisa difilter per dokumen/jenis naskah, dan **belum menampilkan dokumen aktif yang masih 0 kegiatan**. |
| 2 | Unit penanggung jawab dan jadwal kegiatan | **Parsial** | Unit PJ hanya mengambil `$doc->unit` milik dokumen induk (belum bisa mencatat unit/PIC pelaksana lapangan spesifik); input jadwal masih teks bebas (`input type="text"`), bukan kalender tanggal (`date`). |
| 3 | Target dan realisasi kegiatan | **Parsial** | Hanya teks bebas; belum ada indikator persentase ketercapaian visual dan **tidak bisa di-update** ketika realisasi bertambah. |
| 4 | Peserta atau pihak yang terlibat | **Ada (Statis)** | Tersedia kolom `parties_involved`, namun sempit di tabel (`max-width: 95px`) dan tidak dapat diedit ulang. |
| 5 | Luaran dan manfaat yang dihasilkan | **Parsial** | Tersedia kolom `outputs`, tetapi belum memiliki **klasifikasi bentuk kegiatan baku IKU 6** sehingga user harus mengetik manual dari nol. |
| 6 | Anggaran atau kontribusi mitra jika relevan | **Ada (Statis)** | Tersedia kolom `budget_info`, namun terpotong sempit di tabel dan tidak dapat diperbarui. |
| 7 | Unggah bukti kegiatan (laporan, foto, sertifikat, publikasi) | **Bermasalah (Bug)** | Jika user tidak mengunggah file, sistem mengisi nama file palsu `laporan_kegiatan.pdf` (404 saat diklik); badge `Foto` di tabel tidak memiliki tautan klik; dan tidak bisa menyusulkan bukti setelah kegiatan dibuat. |
| 8 | Status kegiatan: belum dimulai, berjalan, selesai, tertunda | **Lumpuh Separuh** | Hanya bisa dipilih saat *pertama kali membuat* kegiatan. **Belum ada fitur Edit / Update Status**, sehingga kegiatan `Belum Dimulai` tidak pernah bisa diubah menjadi `Berjalan` atau `Selesai`! |

---

### 8 Temuan Bug Teknis & Friksi UX Aktual yang Ditemukan

> [!WARNING]
> Empat dari delapan temuan di bawah ini merupakan **bug fungsional dan visual nyata** pada [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L4759-L5215) dan [SimkermaController.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Http/Controllers/SimkermaController.php#L1187-L1275) yang wajib diperbaiki agar Menu 5 layak digunakan dan didemokan.

1. **Tidak Ada Fitur Edit, Update Progres, maupun Hapus Kegiatan (*Create-Only Trap*):**
   Pada [web.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/routes/web.php#L32) hanya terdapat rute `POST /simkerma/store-activity`. Ketiadaan `update-activity` dan `delete-activity` membuat siklus hidup status kegiatan (`BELUM_DIMULAI` $\rightarrow$ `SEDANG_BERJALAN` $\rightarrow$ `SELESAI`) tidak dapat dijalankan tanpa menduplikasi data.
2. **Bug Warna Badge Status Tidak Terbaca (`bg-success text-success`):**
   Pada [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L4916-L4922), status `SEDANG_BERJALAN` dan `SELESAI` keduanya diberi kelas `bg-success text-success` (teks hijau di atas latar hijau yang sama), sehingga label status di kolom ke-8 **tidak terbaca sama sekali**. Selain itu warna status di tabel tidak konsisten dengan warna 5 kartu KPI di atasnya.
3. **Bug Tombol Filter JavaScript (`btn-primary` Tertinggal):**
   Pada [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L4870) tombol `Semua` memakai `btn-primary active`, tetapi script filter di [L5199-L5206](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5199-L5206) hanya menghapus `btn-dark`, sehingga tombol `Semua` tetap menyala biru saat filter lain dipilih.
4. **Bug Berkas Palsu `laporan_kegiatan.pdf` & Foto Tidak Bisa Dibuka:**
   Pada [SimkermaController.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Http/Controllers/SimkermaController.php#L1205), kode `$evidenceFile = $request->input('evidence_file') ?: 'laporan_kegiatan.pdf';` memalsukan nama file meskipun pengguna belum mengunggah laporan. Akibatnya muncul tautan PDF rusak (HTTP 404) di tabel Menu 5 dan menggelembungkan statistik bukti luaran di Menu 7. Sebaliknya, `evidence_photos` yang benar-benar diunggah hanya dirender sebagai teks `<span>Foto</span>` tanpa tautan `<a href>` di [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5018-L5022).
5. **Variabel `$totalActiveDocs` Sudah Dihitung tapi Terlupakan (*Zero Contract Utilization Visibility*):**
   Baris [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L4761) menghitung `$totalActiveDocs`, namun tidak menampilkannya sama sekali. Pengguna tidak tahu berapa persen dari dokumen kerja sama aktif yang sudah benar-benar memiliki kegiatan.
6. **Dropdown Dokumen Mengizinkan Dokumen `CANCELLED` & Tanpa Pengelompokan:**
   Pada [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5081-L5085), seluruh dokumen (termasuk yang sudah `Dibatalkan`) masuk ke pilihan rujukan kegiatan tanpa pengelompokan status dan tanpa pratinjau masa berlaku/ruang lingkup dokumen.
7. **Tautan Lintas Menu Putus Konteks (Menu 6 $\rightarrow$ Menu 5 & Menu 5 $\rightarrow$ Menu 3):**
   - Di Menu 6 ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5314)), klik `[ + Catat Realisasi ]` pada dokumen tanpa kegiatan hanya melempar user ke `?menu=5` tanpa membuka modal dan tanpa memilihkan dokumennya.
   - Di tabel Menu 5 ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L4960)), tautan dokumen masih mengarah ke `Kelola di Menu 04`, padahal halaman **Detail Dokumen** sudah dikonsolidasikan ke **Menu 03 (`?menu=3&view=detail&doc=...&tab=act`)**.
8. **Tabel 8 Kolom Terlalu Sempit & Sulit Dibaca:**
   Pemaksaan 8 kolom membuat informasi peserta, luaran, anggaran, dan file terhimpit di lebar `85px–100px`.

---

## 3. Referensi Eksternal untuk Menyempurnakan Menu 5

Agar pengembangan Menu 5 berstandar tinggi dan benar-benar mempermudah pengguna kampus, rancangan mengadopsi 3 referensi eksternal berikut:

### A. Regulasi Nasional: Kepmendikbudristek No. 210/M/2023 (IKU 6) & Portal LaporKerma Kemdiktisaintek
- **Standar Klasifikasi Bentuk Kegiatan:** Dalam pelaporan LaporKerma & penilaian IKU 6, pengguna tidak mengetik bentuk kegiatan secara liar, melainkan memilih dari **taksonomi bentuk kegiatan Tridharma/MBKM** (seperti: *Magang Mahasiswa / MBKM*, *Praktisi Mengajar / Kuliah Tamu*, *Pengembangan Kurikulum Bersama*, *Penelitian / Riset Kolaboratif*, *Pengabdian kepada Masyarakat (PkM)*, *Pembelajaran Berbasis Proyek (PBL)*, *Penempatan Kerja Lulusan*, atau *Pelatihan / Sertifikasi Kompetensi*).
- **Keterlacakan Bukti (*Evidence Traceability*):** Setiap klaim pelaksanaan wajib menyertakan dokumen bukti pelaksanaan (Laporan/TOR/Sertifikat/Dokumentasi) yang otomatis terarsip di bawah naskah MoU/MoA/IA induknya.

### B. Enterprise CLM Post-Award Deliverable Tracking (Ironclad, DocuSign CLM, Malbek, ContractSafe)
- **Contract Utilization & Exception-Based Tracking:** Sistem CLM modern tidak hanya mendaftar kegiatan yang sudah ada, tetapi menonjolkan **rasio pemanfaatan kontrak aktif** (*Active Contract Utilization*) dan menyajikan daftar khusus **"Kontrak Aktif Belum Terealisasi"** agar Biro Kerja Sama bisa langsung menagih atau mendampingi unit pengusul.
- **Deliverable Lifecycle & Single Owner:** Setiap kegiatan memiliki unit/PIC penanggung jawab lapangan yang jelas, tenggat jadwal terukur (dengan penanda *Melewati Jadwal / Overdue* otomatis jika belum selesai melewati tanggal akhir), serta pembaruan progres bertahap yang tercatat ke *Immutable Audit Trail* dokumen.

### C. Usability Heuristics (Nielsen Norman Group — NN/g) & Modern Task Management UX (Linear / Asana)
- **Recognition Rather Than Recall (NN/g #6):** Saat pengguna memilih Dokumen Rujukan di formulir kegiatan, sistem langsung menampilkan **kartu ringkasan otomatis** (Nama Mitra, Ruang Lingkup Naskah, Masa Berlaku, dan otomatis mengisi Unit Penanggung Jawab), plus menyediakan *chip* klik-cepat untuk contoh luaran IKU 6.
- **Low-Friction Quick Update (Kemudahan Pengguna Sibuk):** Dosen/staf dapat mengklik tombol **`Update Progres / Bukti`** pada baris kegiatan untuk langsung mengubah status (`Belum Dimulai` $\rightarrow$ `Berjalan` $\rightarrow$ `Selesai`), memperbarui angka realisasi, dan mengunggah file laporan susulan dalam satu modal ringkas tanpa mengetik ulang seluruh data.

---

## 4. Rancangan Desain & Fitur Target Menu 5 (*To-Be Architecture*)

### A. Tata Letak Halaman Menu 5 yang Baru & Intuitif

1. **Banner Ringkasan Keterlaksanaan Kontrak Aktif (*Utilization Strip*) + 5 Kartu KPI:**
   - Menampilkan 5 kartu KPI status kegiatan (*Total Kegiatan, Sedang Berjalan, Belum Dimulai, Selesai, Tertunda*) dengan kode warna yang **100% konsisten** antara kartu, tombol filter, dan badge tabel.
   - Menambahkan **Progress Strip Keterlaksanaan Kontrak Aktif**: *"X dari Y Dokumen Kerja Sama Aktif telah memiliki realisasi kegiatan (Z%) — Sisa N dokumen aktif belum memiliki agenda kegiatan."*
2. **2 Sub-Tab Kerja yang Mempermudah Pengguna:**
   - **Tab 1 — Daftar Pelaksanaan Kegiatan (`Semua Kegiatan`):** Dilengkapi filter Status, filter Unit/Kategori Bentuk Kegiatan IKU 6, dan kolom pencarian cepat.
   - **Tab 2 — Dokumen Aktif Belum Ada Kegiatan (`Perlu Realisasi / Sleeping MoU`):** Menampilkan daftar MoU/MoA/IA berstatus `ACTIVE` / `WARNING` yang jumlah kegiatannya masih `0`, lengkap dengan tombol 1-klik **`+ Catat Kegiatan Pertama`** yang langsung membuka modal dengan dokumen tersebut sudah terpilih otomatis!
3. **Konsolidasi Tabel Menjadi 6 Kolom Proporsional (Readability Tinggi):**
   - **Kolom 1 — Kegiatan, Bentuk IKU 6 & Dokumen Rujukan:** Judul kegiatan, badge *Bentuk Kegiatan IKU 6*, dan kartu ringkas dokumen rujukan (tautan langsung ke **Detail Dokumen Menu 3 Tab Pelaksanaan**).
   - **Kolom 2 — Mitra, Unit PJ & Jadwal:** Nama mitra, Unit/PIC Pelaksana Lapangan, rentang tanggal pelaksanaan rapi, serta badge peringatan otomatis jika jadwal terlampaui (*Overdue*).
   - **Kolom 3 — Capaian (Target vs Realisasi) & Peserta:** Perbandingan target vs realisasi disertai visualisasi singkat & ringkasan peserta terlibat.
   - **Kolom 4 — Luaran IKU 6 & Kontribusi/Anggaran:** Ringkasan luaran konkret dan nilai kontribusi/anggaran mitra (bila ada).
   - **Kolom 5 — Bukti Pelaksanaan:** Tautan klik-langsung yang terverifikasi keberadaannya di server (`file_exists`) untuk **Laporan PDF** dan **Foto/Sertifikat**, atau indikator jujur *"Belum Unggah Bukti"* (tanpa file palsu 404).
   - **Kolom 6 — Status & Aksi Cepat:** Badge status kontras tinggi + tombol **`Update / Edit`**, **`QR Verifikasi`**, dan **`Hapus`** (terproteksi RBAC).

### B. Siklus Hidup Status Kegiatan di Menu 5

```mermaid
stateDiagram-v2
    [*] --> BELUM_DIMULAI : Catat Rencana Kegiatan
    [*] --> SEDANG_BERJALAN : Catat Kegiatan Langsung Jalan
    [*] --> SELESAI : Catat Kegiatan Lampau + Bukti

    BELUM_DIMULAI --> SEDANG_BERJALAN : Mulai Pelaksanaan
    BELUM_DIMULAI --> TERTUNDA : Kendala Jadwal / Mitra
    SEDANG_BERJALAN --> TERTUNDA : Kendala Lapangan
    TERTUNDA --> SEDANG_BERJALAN : Lanjutkan Kembali
    SEDANG_BERJALAN --> SELESAI : Isi Realisasi & Unggah Bukti Laporan
    TERTUNDA --> SELESAI : Diselesaikan + Bukti Laporan
```

---

## 5. Peta Jalan Pengembangan Sampai Selesai (4 Fase Implementasi)

Berikut urutan pengerjaan teknis dari awal hingga tuntas tanpa merusak 14 data kegiatan riil yang sudah ada di basis data:

### Fase 1: Penyempurnaan Skema Tabel `activities` & Model `Activity`
- Buat 1 migrasi penambahan kolom *nullable* yang aman (backward-compatible penuh dengan 14 data lama):
  - `activity_category` (`string`, nullable) — menyimpan klasifikasi resmi Bentuk Kegiatan IKU 6 (mis. *Magang MBKM*, *Praktisi Mengajar*, *Riset Kolaboratif*, dll.).
  - `pic_unit` (`string`, nullable) — menyimpan Unit / Dosen PIC Penanggung Jawab Pelaksana Lapangan (fallback otomatis ke `$document->unit` jika kosong).
- Tambahkan helper pada model [Activity.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Models/Activity.php) untuk:
  - Pemeriksaan eksistensi fisik file bukti (`hasValidEvidenceFile()`, `hasValidPhotoFile()`) agar file dummy lama `laporan_kegiatan.pdf` yang tidak ada fisiknya tidak memunculkan link 404.
  - Pemetaan warna badge status yang konsisten dan kontras tinggi (WCAG AA).
  - Format tanggal jadwal yang mendukung baik data teks lama (`"01 Feb 2026"`) maupun input `Y-m-d` dari kalender `<input type="date">`.

### Fase 2: Penyelesaian Backend CRUD & Sinkronisasi Lintas Menu (`SimkermaController` & `routes/web.php`)
1. **Perbaiki `storeActivity()`:**
   - Hapus fallback palsu `'laporan_kegiatan.pdf'` (simpan `null` jika user belum mengunggah file laporan).
   - Tolak pencatatan kegiatan baru pada dokumen berstatus `CANCELLED`.
   - Simpan `activity_category` dan `pic_unit`, serta sinkronkan file laporan maupun sertifikat/dokumentasi secara rapi.
2. **Tambahkan `updateActivity()` (`POST /simkerma/update-activity`):**
   - Mengizinkan pembaruan status (`BELUM_DIMULAI` $\rightarrow$ `SEDANG_BERJALAN` $\rightarrow$ `SELESAI` / `TERTUNDA`), penambahan angka realisasi, pembaruan luaran/peserta/catatan kendala, serta unggah bukti laporan/foto susulan.
   - Jika bukti laporan PDF baru diunggah saat update ke `SELESAI`, otomatis daftarkan ke `document_attachments` (`LAPORAN_PELAKSANAAN`) di Menu 3 dan catat event `UPDATE_ACTIVITY` ke `audit_trails` dokumen rujukan.
3. **Tambahkan `deleteActivity()` (`POST /simkerma/delete-activity`):**
   - Mengizinkan penghapusan catatan kegiatan yang salah input (terproteksi RBAC `ADMIN`/`MASTER`/`UNIT`), membersihkan file bukti terkait secara aman, dan mencatat ke `audit_trails`.

### Fase 3: Pembaruan UI/UX Menu 5, Tab Pelaksanaan Menu 3, & Deep-Link Menu 6
1. **Di Menu 5 ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L4759-L5215)):**
   - Tambahkan **Utilization Progress Strip** (% dokumen aktif yang sudah memiliki kegiatan) + **Sub-Tab "Daftar Kegiatan"** vs **"Dokumen Aktif Belum Ada Kegiatan"**.
   - Perbaiki bug badge `bg-success text-success`, bug tombol filter JS `btn-primary`, rapikan tabel menjadi 6 kolom proporsional, aktifkan link pratinjau foto/sertifikat, dan arahkan tautan dokumen ke Detail Menu 3 (`?menu=3&view=detail&doc=...&tab=act`).
   - Bangun **Smart Modal Create & Update Kegiatan**:
     - Dropdown dokumen rujukan dikelompokkan (`<optgroup>`: *Dokumen Aktif & Peringatan H-90* di atas, tanpa dokumen `CANCELLED`), dilengkapi **Auto-Preview Card** saat dokumen dipilih (menampilkan Mitra, Masa Berlaku, Ruang Lingkup, dan auto-fill Unit PJ).
     - Dropdown **Bentuk Kegiatan IKU 6** + tombol *Quick-Fill Contoh Luaran*, input kalender `<input type="date">`, dan mode cepat **Update Progres & Unggah Bukti**.
2. **Di Detail Dokumen Menu 3 ([document-detail.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/partials/document-detail.blade.php)):**
   - Selaraskan Tab 4 (*Pelaksanaan*) dan modal tambah kegiatan per dokumen agar juga menampilkan kategori IKU 6, tombol *Edit/Update Progres*, dan bebas dari link 404 `laporan_kegiatan.pdf`.
3. **Di Menu 6 Evaluasi ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5314)):**
   - Ubah tombol `[ + Catat Realisasi ]` pada daftar *Kerja Sama Tanpa Realisasi Kegiatan* menjadi deep-link `?menu=5&create_for={doc_id}` sehingga saat diklik, halaman Menu 5 otomatis membuka modal pencatatan dengan dokumen tersebut langsung terpilih!

### Fase 4: Verifikasi Data, Uji End-to-End, & Kesiapan Pelaporan Menu 7
- Pastikan perhitungan bukti luaran `$outputActs` di **Menu 7 (`Laporan & Analitik`)** hanya menghitung bukti kegiatan yang valid (atau kegiatan berstatus `SELESAI` dengan luaran riil), bukan string dummy.
- Verifikasi seluruh alur HTTP 200, validasi form, upload bukti, update status progres, hingga sinkronisasi ke Menu 3, Menu 6, dan Menu 7 pada server lokal `http://localhost:8000`.
