# KONSOLIDASI KONTEKS HASIL & PEMBAHASAN SKRIPSI (BAB IV & V)
## Rancang Bangun Sistem Informasi Dokumen Kerja Sama Berbasis Finite State Machine di Universitas Parna Raya (SIM-KERMA UNIPAR)

> **Tujuan Dokumen:** Menghimpun seluruh konteks teknis, matematis, skema basis data, arsitektur antarmuka pengguna (UI/UX), penjagaan aturan alur & wewenang pengguna, riwayat perbaikan (*changelog*), serta hasil pengujian aktual dari repositori `SIM-KERMA-UNIPAR` pada kondisi kode terkini (**4 Desember 2026**) sebagai sumber rujukan utama penulisan **Bab IV (Hasil dan Pembahasan)** dan **Bab V (Kesimpulan dan Saran)**.

---

## 1. Identitas Penelitian & Spesifikasi Lingkungan Aktual

| Komponen | Nilai Terverifikasi di Proyek |
|---|---|
| **Judul Skripsi** | Rancang Bangun Sistem Informasi Dokumen Kerja Sama Berbasis *Finite State Machine* di Universitas Parna Raya |
| **Penulis / NIM** | Jordan Immanuel Pusung / `2355201011` (S1 Teknik Informatika UNIPAR Manado) |
| **Pembimbing I** | Victor B.C. Tuilan, S.Pd., M.Pd. *(Tata kelola kelembagaan, IKU 6, penjaminan mutu)* |
| **Pembimbing II** | Franky G.C. Manoppo, ST., M.Kom. *(Rekayasa perangkat lunak, FSM, basis data, keamanan)* |
| **Framework & Bahasa** | Laravel `11.57.1`, PHP `8.4.18` (minimum PHP `^8.2` di `composer.json`) |
| **Dependensi PDF/Stamping** | `setasign/fpdf` (`^1.9`), `setasign/fpdi` (`^2.6`), ekstensi PHP `gd`, `zip`, `pdo_mysql`, plus Microsoft Word COM (*optional export*) |
| **Basis Data** | MySQL / MariaDB (`simkerma_db`, port `3306`) |
| **Antarmuka Frontend** | Blade Template, Tema Minia (Bootstrap `5.0.2`), Bootstrap Icons `1.11.3`, Boxicons/MDI/Feather, ApexCharts, SweetAlert2, `qrcode.min.js`, Google Fonts (`IBM Plex Sans`, `Public Sans`, `Instrument Sans`, `Mulish`, `Spline Sans Mono`) |
| **Portal Verifikasi Publik** | Halaman `/verify/{reg_id}` (Bootstrap `5.3.3` CDN + `Public Sans`, dapat diakses publik tanpa login) |
| **Repositori Git** | `https://github.com/0dannn/SIM-KERMA-UNIPAR.git` (Branch `main`) |

---

## 2. Arsitektur Aplikasi & Pemetaan Berkas Utama

```text
SIM-KERMA-UNIPAR/
├── app/
│   ├── Exceptions/IllegalTransitionException.php   # Exception khusus pelanggaran alur FSM / RBAC / Guard
│   ├── Http/Controllers/
│   │   ├── AuthController.php                      # Login (/login), role session, logout (/logout)
│   │   ├── HomeController.php                      # Portal publik (/): statistik MoU/MoA/IA, grafik, tabel publik
│   │   └── SimkermaController.php                  # Controller inti 7 menu, CRUD dokumen/mitra/kegiatan/lampiran, FSM, notifikasi
│   ├── Models/
│   │   ├── User.php                                # Akun multi-peran (ADMIN, UNIT, LEGAL, LEADER)
│   │   ├── Partner.php                             # Master data mitra (10 kategori resmi, skor kelengkapan profil)
│   │   ├── Document.php                            # Naskah kerja sama & relasi hierarki children() / parent
│   │   ├── DocumentAttachment.php                  # Multi-lampiran (PROPOSAL, RENCANA_KEGIATAN, DOKUMEN_PENDUKUNG, LAPORAN_PELAKSANAAN)
│   │   ├── Activity.php                            # Realisasi pelaksanaan kegiatan Tridharma / IKU 6
│   │   ├── AuditTrail.php                          # Rekam jejak transisi status FSM berstempel WITA
│   │   └── AppNotification.php                     # Notifikasi in-app terarah per peran (target_role)
│   └── Services/
│       ├── FSMWorkflowEngineService.php            # Mesin FSM formal: matriks transisi, RBAC, Guard Condition, DB transaction
│       ├── DocxQrStampService.php                  # Pembuatan PNG QR 300–500px berlabel & penyematan stempel PDF/DOCX (A4/F4)
│       └── QRCode.php                              # Generator matriks QR Code native PHP
├── database/
│   ├── migrations/                                 # 16 migrasi tabel aplikasi (2026_10_31 s.d. 2026_11_25) + 3 migrasi sistem Laravel
│   └── seeders/                                    # DatabaseSeeder, UserSeeder, RealMouDataSeeder, DocumentSeeder, ActivitySeeder
├── resources/views/
│   ├── home.blade.php                              # Landing page portal publik statistik & direktori kerja sama
│   ├── auth/login.blade.php                        # Halaman login modern + quick-fill demo + flash auto-dismiss
│   ├── layouts/app.blade.php                       # Shell UI tema Minia (sidebar 7 menu, header notifikasi, role switcher)
│   └── simkerma/
│       ├── index.blade.php                         # Konten utama Menu 1–7, form Jalur 1 / Turunan / Legacy, tabel antrean
│       ├── verify.blade.php                        # Halaman publik verifikasi QR Code (/verify/{reg_id})
│       └── partials/
│           ├── document-detail.blade.php           # Halaman tunggal Detail Dokumen Kerja Sama (eksklusif di Menu 3)
│           └── fsm_modal.blade.php                 # Modal pop-up konsol transisi FSM & berkas (Menu 4)
├── routes/web.php                                  # 24 definisi rute HTTP GET/POST aplikasi
└── tests/Feature/
    ├── FSMComprehensiveWorkflowTest.php            # 10 skenario uji FSM & RBAC
    └── VerticalSubmissionFormTest.php              # 7 skenario uji form pengajuan & stempel QR PDF (A4/F4)
```

---

## 3. Formalisasi Matematis & Implementasi Finite State Machine (FSM)

Implementasi kode pada `app/Services/FSMWorkflowEngineService.php` memodelkan siklus hidup dokumen sebagai otomata 6-tuple:

$$M = (Q, \Sigma, \delta, q_0, F, G)$$

### 3.1 Himpunan Status ($Q$), Simbol Masukan ($\Sigma$), Status Awal ($q_0$), dan Status Akhir ($F$)
- **$Q$ (7 Status Diskret Operasional pada kolom `documents.status`):**
  `{ DRAFT, REVIEW, VERIFIED, ACTIVE, WARNING, EXPIRED, CANCELLED }`
- **$\Sigma$ (8 Event Pemicu pada `$matrix`):**
  `{ SUBMIT, CANCEL, VERIFY, RETURN_TO_DRAFT, ACTIVATE, TRIGGER_WARNING, RENEW, EXPIRE }`
- **$q_0$ (Status Awal):** `DRAFT` *(kecuali pencatatan `storeLegacy` yang langsung mencatat dokumen historis sesuai status/berlaku historis)*.
- **$F$ (Terminal / Akhir Siklus):**
  - `CANCELLED` merupakan **terminal absolut** (`'CANCELLED' => []`, tidak memiliki transisi keluar).
  - `EXPIRED` merupakan status berakhir masa berlaku yang masih dapat dipulihkan ke `DRAFT` melalui event `RENEW` (*Inisiasi Draf Reaktivasi*).

### 3.2 Matriks Lengkap Fungsi Transisi ($\delta$) Aktual (7 Status, 11 Aturan Transisi)

| No | Status Asal | Event Pemicu ($\Sigma$) | Status Tujuan | Peran Berwenang (RBAC) | Makna Bisnis pada Aplikasi |
|---:|---|---|---|---|---|
| 1 | `DRAFT` | `SUBMIT` | `REVIEW` | `UNIT`, `ADMIN`, `MASTER` | Pengusul mengirim draf ke meja telaah; menempel stempel QR dinamis pada naskah. |
| 2 | `DRAFT` | `CANCEL` | `CANCELLED` | `UNIT`, `ADMIN`, `MASTER` | Pembatalan pengajuan draf secara permanen. |
| 3 | `REVIEW` | `VERIFY` | `VERIFIED` | `LEADER`, `LEGAL`, `ADMIN`, `MASTER` | Persetujuan telaah legal & pimpinan; membekukan teks naskah (*Freeze Text*) & mengisi `date_approved`. |
| 4 | `REVIEW` | `RETURN_TO_DRAFT` | `DRAFT` | `LEADER`, `LEGAL`, `ADMIN`, `MASTER` | Pengembalian draf ke pengusul untuk perbaikan redaksi/klausul (*Zero-Field Reject*). |
| 5 | `VERIFIED` | `ACTIVATE` | `ACTIVE` | `LEADER`, `ADMIN`, `MASTER` | Pengesahan resmi Rektorat setelah tanda tangan basah & meterai; wajib memenuhi Guard Condition. |
| 6 | `VERIFIED` | `RETURN_TO_DRAFT` | `DRAFT` | `LEADER`, `LEGAL`, `ADMIN`, `MASTER` | Pembatalan verifikasi dan pengembalian ke draf sebelum pengesahan aktif. |
| 7 | `ACTIVE` | `TRIGGER_WARNING` | `WARNING` | `SYSTEM`, `ADMIN`, `MASTER` | Peringatan dini masa berlaku hampir habis (ambang default H-90). |
| 8 | `ACTIVE` | `RENEW` | `DRAFT` | `UNIT`, `LEADER`, `LEGAL`, `ADMIN`, `MASTER` | Inisiasi draf adendum / perpanjangan dini kembali ke tahap `DRAFT`. |
| 9 | `WARNING` | `RENEW` | `DRAFT` | `UNIT`, `LEADER`, `LEGAL`, `ADMIN`, `MASTER` | Inisiasi draf adendum masa aktif kembali ke tahap `DRAFT`. |
| 10 | `WARNING` | `EXPIRE` | `EXPIRED` | `SYSTEM`, `ADMIN`, `MASTER` | Pencatatan berakhirnya masa berlaku dokumen secara alami. |
| 11 | `EXPIRED` | `RENEW` | `DRAFT` | `UNIT`, `LEADER`, `LEGAL`, `ADMIN`, `MASTER` | Inisiasi draf reaktivasi/perpanjangan naskah kedaluwarsa kembali ke `DRAFT`. |

```mermaid
stateDiagram-v2
    [*] --> DRAFT
    DRAFT --> REVIEW : SUBMIT [UNIT]
    DRAFT --> CANCELLED : CANCEL [UNIT]
    CANCELLED --> [*]

    REVIEW --> VERIFIED : VERIFY [LEGAL/LEADER]
    REVIEW --> DRAFT : RETURN_TO_DRAFT [LEGAL/LEADER]

    VERIFIED --> ACTIVE : ACTIVATE [LEADER + Guard]
    VERIFIED --> DRAFT : RETURN_TO_DRAFT [LEGAL/LEADER]

    ACTIVE --> WARNING : TRIGGER_WARNING [SYSTEM]
    ACTIVE --> DRAFT : RENEW [UNIT/LEGAL/LEADER]

    WARNING --> DRAFT : RENEW [UNIT/LEGAL/LEADER]
    WARNING --> EXPIRED : EXPIRE [SYSTEM]

    EXPIRED --> DRAFT : RENEW [UNIT/LEGAL/LEADER]
```

### 3.3 Penjagaan Alur Status (*Anti-Bypass*), Wewenang Peran, dan Riwayat Perubahan

Dalam implementasi operasional di kampus, aturan penjagaan *Finite State Machine* diterjemahkan menjadi **aturan urutan SOP dan kelengkapan syarat berkas** agar mudah dipahami pengguna:

1. **Penjagaan Urutan Tahap (*Anti-Bypass Alur Status*):** Jika terdapat permintaan tindakan yang melompati urutan tabel transisi `matrix[$currentStatus][$event]` (misalnya dokumen berstatus *Draf Usulan* langsung dipaksa *Aktif Berlaku*), sistem menolak dengan pesan ramah *"Tahap tidak sesuai urutan..."* melalui `IllegalTransitionException`.
2. **Pembatasan Wewenang Peran (*RBAC*) yang Fleksibel bagi Tim Kecil:** Akun peran `UNIT`, `LEGAL`, dan `LEADER` dibatasi hanya pada wewenangnya masing-masing, sedangkan peran `ADMIN` (`Administrator`) diberi keleluasaan mengawal seluruh alur sah untuk menyesuaikan kondisi tim pengelola internal UNIPAR yang ramping (< 5 orang termasuk Rektor) — namun **tetap wajib mengikuti urutan status dan syarat kelengkapan berkas**.
3. **Syarat Kelengkapan Pengesahan (*Aktif Berlaku* / `VERIFIED -> ACTIVE`):** Dokumen belum dapat diaktifkan apabila **Nomor Naskah Mitra (Pihak II)**, **Tanggal Mulai**, atau **Masa Berlaku** masih kosong (`end_date` otomatis dihitung dari `start_date + validity` jika belum diisi), sekaligus mencatat `date_approved`, `date_signed`, dan `signed_file`.
4. **Penguncian Data Pokok Naskah (`VERIFIED` & `ACTIVE`):** Setelah naskah lolos pemeriksaan, identitas utama (jenis dokumen, nomor surat, dan nama mitra) otomatis dikunci bagi pengguna non-Administrator agar isi naskah cetak tidak berubah sepihak.
5. **Pencatatan Riwayat Permanen (`audit_trails`) & Perlindungan Hapus (`deleteDraft`):** Setiap perpindahan tahap berjalan di dalam transaksi basis data (`DB::transaction()`) bersama pencatatan ke `audit_trails` berstempel waktu WITA, dan dokumen yang sudah melewati tahap *Draf Usulan* hanya dapat dihapus oleh `Administrator`.

### 3.4 Padanan Istilah Teknis FSM dengan Bahasa Operasional di Layar Website

Untuk menjaga kenyamanan pengguna (*humanized UI*) serta memudahkan penyajian tangkapan layar pada Bab IV, istilah teknis FSM di kode sumber ditampilkan dalam Bahasa Indonesia operasional sebagai berikut:

| Istilah Kode / Teori FSM | Tampilan Bahasa Indonesia di Website | Keterangan untuk Pembahasan Bab IV |
|---|---|---|
| `DRAFT` | **Draf Usulan** | Status awal ($q_0$) saat naskah baru disusun unit pengusul. |
| `REVIEW` | **Pemeriksaan Legal** | Naskah masuk antrean penelaahan Tim Legal / Pimpinan dan mendapat QR verifikasi. |
| `VERIFIED` | **Siap Tanda Tangan** | Naskah lolos telaah dan **data pokoknya dikunci** untuk pencetakan & TTD basah. |
| `ACTIVE` | **Aktif Berlaku** | Naskah resmi berlaku setelah syarat nomor mitra, tanggal mulai, & masa berlaku terpenuhi. |
| `WARNING` | **Akan Berakhir** | Status peringatan dini ambang H-90 sebelum masa berlaku habis. |
| `EXPIRED` | **Kedaluwarsa** | Masa berlaku naskah berakhir; masih dapat diperpanjang kembali ke *Draf Usulan*. |
| `CANCELLED` | **Dibatalkan** | Status akhir ($F$) pembatalan usulan secara permanen. |
| *Freeze Text* | **Data Inti Naskah Dikunci** | Penguncian field legal saat status `VERIFIED` / `ACTIVE`. |
| *Pelanggaran RBAC / Event Illegal* | **Akses dibatasi / Tahap tidak sesuai urutan** | Pesan error humanis ketika user mencoba aksi di luar tahap atau wewenang. |
| *Immutable Audit Trail* | **Riwayat & Jejak Perubahan Dokumen** | Tabel catatan historis keputusan di Detail Menu 3 dan Modal Proses Menu 4. |

---

## 4. Rancangan & Realisasi Skema Basis Data (`simkerma_db`)

Selain 3 tabel bawaan Laravel (`users`, `cache`, `jobs`), sistem mengoperasikan **7 tabel domain aplikasi**:

1. **`users`** *(4 akun peran ter-seed via `UserSeeder`)*:
   - Kolom inti: `id`, `name`, `email`, `role` (`ADMIN`, `UNIT`, `LEGAL`, `LEADER`), `unit`, `phone`, `password` (Bcrypt).
   - Akun demo resmi: `admin@unipar.ac.id` (`ADMIN`), `unit@unipar.ac.id` (`UNIT`), `legal@unipar.ac.id` (`LEGAL`), `rektor@unipar.ac.id` (`LEADER` — Dr. Rosdiana Simbolon, SE., S.Kom., M.Si).
2. **`partners`** *(Master Data Mitra, 48 entitas riil saat ini)*:
   - Kolom inti: `id`, `name`, `category` (10 `OFFICIAL_CATEGORIES` pada `Partner.php`), `scope_coverage`, `address`, `city`, `phone`, `email`, `pic_name`, `pic_title`, `pic_contact`, `profile_desc`, `status_verification` (`Terverifikasi Sah`, `Belum Diverifikasi`, `Perlu Pembaruan`).
   - Fitur model `Partner.php`: normalisasi kategori (`normalizeCategoryGroup`), deteksi nilai placeholder, serta perhitungan skor kelengkapan profil (`getCompletenessInfoAttribute`).
3. **`documents`** *(Inti repositori naskah, 55 dokumen riil saat ini)*:
   - Kolom kunci: `id`, `doc_id` (unik, mis. `UNIPAR-2026-042`), `reg_id` (unik, mis. `REG-UNIPAR-2026-042`), `doc_number`, `partner_doc_number`, `track`, `is_legacy` (boolean), `doc_type` (`MoU`, `MoA` / `MoA / PKS`, `IA`), `paper_size` (`A4`/`F4`), `parent_mou`, `title`, `unit`, `collab_unit`, `partner_name`, `partner_category`, `first_party_signer`, `first_party_position`, `second_party_signer`, `second_party_position`, `pic_first_party`, `pic_second_party`, `scope`, `description`, `students_data`, `validity`, `start_date`, `end_date`, `nominal_value`, `warning_threshold`, `status` (enum 7 status FSM + kompatibilitas label migrasi), `date_approved`, `date_signed`, `draft_file`, `signed_file`, `docx_path`, `notes`.
4. **`audit_trails`** *(174 catatan historis & FSM)*:
   - `id`, `document_id` (FK cascade ke `documents`), `actor`, `role`, `event`, `from_status`, `to_status`, `notes`, `timestamp_wita`.
5. **`activities`** *(14 catatan kegiatan realisasi berstatus `SELESAI`)*:
   - `id`, `document_id` (FK cascade), `activity_name`, `schedule_start`, `schedule_end`, `target_qty`, `realized_qty`, `parties_involved`, `outputs`, `budget_info`, `evidence_file`, `evidence_photos`, `execution_status`, `notes`.
6. **`document_attachments`** *(Ditambahkan pada migrasi `2026_11_25_102000`)*:
   - `id`, `document_id` (FK cascade), `category` (`PROPOSAL`, `RENCANA_KEGIATAN`, `DOKUMEN_PENDUKUNG`, `LAPORAN_PELAKSANAAN`), `title`, `file_path`, `original_name`, `uploaded_by`.
7. **`app_notifications`** *(Ditambahkan pada migrasi `2026_11_22_132734`)*:
   - `id`, `document_id`, `doc_id`, `title`, `message`, `type`, `icon`, `link`, `target_role`, `is_read`.

### Snapshot Data Riil pada Basis Data Lokal (`simkerma_db`)

| Entitas / Dimensi | Jumlah Tercatat | Rincian Komposisi |
|---|---:|---|
| **Akun Pengguna (`users`)** | **4** | `ADMIN`: 1, `UNIT`: 1, `LEGAL`: 1, `LEADER`: 1 |
| **Mitra Kerja Sama (`partners`)** | **48** | Perguruan Tinggi Dalam Negeri: 25, Pemerintah/Instansi Daerah: 11, DUDI/Swasta: 6, Sekolah/Madrasah: 3, Perguruan Tinggi Luar Negeri: 2, Organisasi Profesi/Asosiasi: 1 |
| **Dokumen Kerja Sama (`documents`)** | **55** | Berdasarkan status: `ACTIVE` = 49, `EXPIRED` = 6; Berdasarkan jenis: `MoU` = 33, `IA` = 12, `MoA` = 9, `MoA / PKS` = 1; Asal data awal: `Dokumen Lampau (Legacy)` = 55 |
| **Kegiatan Pelaksanaan (`activities`)** | **14** | Seluruhnya berstatus `SELESAI` (14) |
| **Rekam Audit (`audit_trails`)** | **174** | Mencakup seluruh riwayat pencatatan & perpindahan status |

---

## 5. Implementasi Fitur Kunci & Keputusan Desain Final

### 5.1 Pengajuan Multi-Jalur & Hierarki Dokumen (IKU 6)
- **Jalur 1 (Kemitraan Bertahap / `storeJalur1`):** Pengusulan naskah berjenjang `MoU` (Payung Hukum Institusi) $\rightarrow$ `MoA / PKS` (Fakultas) $\rightarrow$ `IA` (Program Studi/Implementasi Lapangan) lengkap dengan informasi pihak I/II, PIC, periode berlaku, nilai/manfaat (`nominal_value`), dan dukungan kertas `A4` atau `F4`.
- **Jalur 2 (Paket Terpadu PKM / `storeJalur2`):** Pengajuan paket terpadu tridharma/PKM kolaboratif multi-unit beserta pencatatan data peserta mahasiswa (`students_data`).
- **Pencatatan Lampau (`storeLegacy`):** Perekaman dokumen historis pra-sistem untuk mengonsolidasikan arsip eksisting universitas beserta tahun dokumennya.
- **Pencatatan Turunan Langsung:** Pembuatan `MoA / PKS` atau `IA` langsung dari halaman Detail Dokumen Induk (`new_derive`) dengan *pre-fill* mitra dan nomor rujukan `parent_mou`.

### 5.2 Stempel QR Code Dinamis & Verifikasi Publik (Tanpa Hash SHA-256)
- Pendekatan kriptografi SHA-256 terhadap pindaian dokumen fisik **dieliminasi** karena sensitivitas hash terhadap variasi DPI scanner dan *noise* gambar fisik.
- Sebagai gantinya, keaslian naskah dijamin melalui kombinasi **Guard Condition FSM** (validasi berkas scan bermeterai & nomor surat mitra) dan penyematan **QR Code Dinamis** pada `DocxQrStampService.php` menuju tautan unik `/verify/{reg_id}`.
- QR Code berbingkai label `"SIMKERMA UNIPAR / VERIFIKASI SAH DOKUMEN"` dan `reg_id` dapat disematkan ke berkas PDF pengusul pada pojok kanan bawah halaman terakhir (A4/F4 via FPDI) maupun ke draf DOCX berbasis template `public/templates/Template_MoU_UNIPAR.docx`.

### 5.3 Antarmuka Pengguna (UI/UX) & Konsolidasi Arsitektur Menu
1. **Portal Publik `/` (`HomeController@index`):** Menampilkan jumlah MoU/MoA/IA, grafik komposisi & distribusi 5 tahun terakhir, filter tahun dinamis (berdasarkan Unit, Klasifikasi Mitra, Kewarganegaraan Dalam/Luar Negeri), serta daftar dokumen kerja sama interaktif untuk publik.
2. **Autentikasi & Halaman Utama Pasca-Login:** Pasca-login melalui `/login`, pengguna langsung diarahkan ke **Menu 1 (`Dashboard`, `?menu=1`)**. Notifikasi flash *Konfirmasi Sistem* dikonfigurasi menutup otomatis (*auto-dismiss*) dalam **3.5 detik (`3500 ms`)** yang kompatibel dengan Bootstrap `5.0.2`.
3. **Navigasi Sidebar 7 Menu (`layouts/app.blade.php`):**
   - **Menu 1 (`?menu=1`):** *Dashboard* — Ringkasan metrik KPI, grafik/statistik, dan tabel peringatan/kedaluwarsa dengan tautan **Kelola** ke Detail Menu 3.
   - **Menu 2 (`?menu=2`):** *Data Master Mitra* — Manajemen mitra dengan 8 grup filter kategori resmi WF-02, skor kelengkapan profil, modal detail/edit scrollable dengan footer tetap (*sticky*), dan sinkronisasi perubahan nama/kategori mitra ke tabel dokumen terkait.
   - **Menu 3 (`?menu=3`):** *Dokumen Kerja Sama* — Repositori arsip seluruh naskah sekaligus **satu-satunya pusat Halaman Detail Dokumen Kerja Sama** (`partials/document-detail.blade.php` dengan `?menu=3&view=detail&doc=...`). Memuat chip **Payung Hukum Induk** ringkas pada banner untuk MoA/IA, Info Umum & Edit, Alur Proses FSM read-only + tombol **Proses di Menu Pengajuan**, Multi-Lampiran (`document_attachments`), daftar Dokumen Turunan, Riwayat Kegiatan, dan Audit Trail.
   - **Menu 4 (`?menu=4`):** *Pengajuan & Persetujuan* — Difokuskan sebagai antrean kerja transaksi FSM. Klik **judul dokumen** di tabel membuka Detail Dokumen tunggal di Menu 3, sedangkan tombol aksi **Proses / Status** membuka **pop-up `#fsmModal_`** (`partials/fsm_modal.blade.php`) untuk memproses transisi status tanpa berpindah halaman. Permintaan lama ke `?menu=4&view=detail&doc=...` otomatis dialihkan (*redirect*) ke Menu 3, dan tautan *Proses di Menu Pengajuan* dari Detail Menu 3 otomatis membuka `#fsmModal_` terkait melalui parameter `?open_modal=`.
   - **Menu 5 (`?menu=5`):** *Pemantauan Kegiatan* — Pencatatan aktivitas lapangan beserta 5 ringkasan metrik status kegiatan.
   - **Menu 6 (`?menu=6`):** *Masa Berlaku & Evaluasi* — Pemantauan ambang kedaluwarsa, adendum, dan modul evaluasi kerja sama berbasis Skala Likert 5 Poin.
   - **Menu 7 (`?menu=7`):** *Laporan & Analitik* — Rekapitulasi persentase status kerja sama aktif/tidak aktif, rencana vs realisasi kegiatan IKU 6, filter laporan dinamis (tahun, unit, jenis), cetak resmi, dan ekspor CSV.

---

## 6. Rute HTTP Terdaftar (`routes/web.php`)

- **Publik & Autentikasi:**
  `GET /` (`home`), `GET /login` (`login`), `POST /login` (`login.post`), `GET|POST /logout` (`logout`), `GET /verify/{reg_id?}` (`simkerma.verify`).
- **Navigasi & Pengelolaan Utama (`SimkermaController`):**
  `GET /simkerma` (`simkerma.index`), `GET /dashboard` (redirect ke `menu=1`), `POST /simkerma/change-role`, `POST /simkerma/select-doc`, `POST /simkerma/store-jalur1`, `POST /simkerma/store-jalur2`, `POST /simkerma/store-legacy`, `POST /simkerma/renew-draft`, `POST /simkerma/transition`, `POST /simkerma/reset-draft`, `POST /simkerma/delete-draft`, `POST /simkerma/reset-all-documents`, `POST /simkerma/store-activity`, `POST /simkerma/store-evaluation`, `POST /simkerma/store-partner`, `POST /simkerma/update-partner`, `POST /simkerma/delete-partner`, `POST /simkerma/update-document`, `POST /simkerma/upload-document-file`, `POST /simkerma/delete-attachment`.
- **Notifikasi & API Pencarian Direktori:**
  `POST /simkerma/notifications/mark-read/{id?}`, `POST /simkerma/notifications/mark-all-read`, `GET /simkerma/api/universities`, `GET /simkerma/api/partners`.

---

## 7. Hasil Verifikasi & Pengujian Terkini (3 Desember 2026)

1. **Pemeriksaan Sintaks & Kompilasi View (Lulus):**
   - `php -l SIM-KERMA-UNIPAR\app\Http\Controllers\SimkermaController.php` &rarr; *No syntax errors detected*.
   - `php artisan view:clear` & `php artisan view:cache` &rarr; seluruh template Blade terkompilasi tanpa error.
2. **Pengujian Browser End-to-End (Playwright, Lulus dengan 0 Error Konsol):**
   - Login menuju dashboard default `/simkerma?menu=1` dan *auto-dismiss* flash banner dalam 3,5 detik berjalan sesuai rancangan.
   - Menu 2 modal & empty state, halaman Detail `MoA` (single Parent Document chip), serta konsolidasi Detail tunggal Menu 3 $\leftrightarrow$ Modal Pop-up Menu 4 teruji langsung pada `http://127.0.0.1:8000` (`?menu=4` klik judul menuju `?menu=3&view=detail`, redirect otomatis `?menu=4&view=detail` ke `menu=3`, dan `?menu=4&open_modal=UNIPAR-2025-002` otomatis membuka `#fsmModal_2`) dengan **0 console errors & 0 warnings**.
3. **Catatan Pengujian Otomatis PHPUnit (`php artisan test --filter '/^(?!.*kasus_9).*$/'`):**
   - Dari **18 skenario** yang dijalankan (mengecualikan `kasus_9` reset database agar data lokal 55 dokumen tetap terjaga): **10 Lulus, 8 Gagal**.
   - Kegagalan pada suite uji `FSMComprehensiveWorkflowTest` dan `VerticalSubmissionFormTest` bukan disebabkan error server, melainkan karena skrip test lama belum diperbarui terhadap *guard* dan aturan terbaru aplikasi:
     - `FSMWorkflowEngineService::transition()` kini mewajibkan `start_date` dan `validity` saat aktivasi (`ACTIVATE` ke `ACTIVE`),
     - Event `RENEW` kini mengembalikan dokumen ke `DRAFT` (bukan langsung `ACTIVE`),
     - `storeJalur1` kini mengalihkan halaman detail ke `menu=3` (terkonfirmasi pada diff `kasus_10`: aktual `menu=3&view=detail`, test lama mengharapkan `menu=4`), serta pengetatan validasi input pada `storeJalur1`.
   - Temuan ini menjadi catatan penting bagi penyusunan **Bab IV (Uji Regresi & Penyelarasan Test Case)** maupun perbaikan skrip PHPUnit lanjutan.

---

## 8. Ringkasan Linimasa Commit Utama (Referensi Bab IV Implementasi)

- `fe046e7` & `d37b4d5` & `93cd6ac` & `99f2d22`: Eliminasi horizontal overflow tabel, perataan standar header/filter Menu 2–5, responsivitas mobile stepper, modal scrollable ber-footer tetap, serta empty state filter.
- `b72b1da`: Penguatan guard FSM, keamanan unggah berkas/RBAC, serta refactor repositori & sortir header tabel Menu 3.
- `d427548`: Refactor detail dokumen kerja sama, modal FSM, dukungan multi-lampiran (`document_attachments`), dan styling komponen.
- `7dea654` & `f946567`: Rekonstruksi homepage publik bergaya portal universitas resmi, modernisasi halaman login dengan foto kampus UNIPAR, serta safeguard pendaftaran mitra.
- `eace298` & `feb2c66`: Pemisahan partial `document-detail.blade.php` & `fsm_modal.blade.php`, perbaikan kontras baca WCAG, dan perapihan tampilan rujukan MoA/IA.
- `f2b8880`: Konsolidasi penuh halaman **Detail Dokumen Kerja Sama tunggal di Menu 3**, fokus Menu 4 pada antrean & pop-up `#fsmModal_`, default landing `Menu 1 Dashboard`, serta auto-dismiss flash 3,5 detik.
- *Humanization Bahasa Sistem (4 Desember 2026):* Penyelerasan seluruh pesan validasi, notifikasi flash, catatan audit, modal proses, dan label status di antarmuka web dari istilah teknis kaku (*Freeze Text*, *Pelanggaran RBAC*, *Event Illegal*, *Status FSM*) menjadi Bahasa Indonesia operasional kampus yang mudah dipahami untuk demonstrasi sidang dan tangkapan layar Bab IV, tanpa mengubah struktur 7 status dan 11 aturan FSM pada `FSMWorkflowEngineService.php`.
