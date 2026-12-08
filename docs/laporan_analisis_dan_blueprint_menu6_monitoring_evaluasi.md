# Analisis Mendalam & Blueprint Pengembangan Tuntas Menu 6 (Monitoring Masa Berlaku dan Evaluasi)

Dokumen ini menjelaskan secara menyeluruh **konsep dan cara kerja Menu 6 (`WF-06`)**, hasil **audit kode aktual SIM-KERMA UNIPAR**, **rujukan standar eksternal**, serta **peta jalan pengembangan langkah demi langkah sampai selesai** agar Menu 6 berfungsi akurat, objektif, dan sangat mudah digunakan.

---

## 1. Memahami Esensi & Cara Kerja Menu 6 (Mental Model)

### Mengapa Menu 6 Ada?
Jika kita melihat siklus hidup kerja sama kampus secara utuh:
- **Menu 3 & Menu 4** = *Tahap Penetapan Hukum* (menyusun, memeriksa, dan mengesahkan naskah MoU / MoA / IA hingga **Aktif Berlaku**).
- **Menu 5** = *Tahap Pelaksanaan Lapangan* (mencatat agenda kegiatan nyata seperti magang, praktisi mengajar, riset, beserta buktinya).
- **Menu 6 (`Monitoring Masa Berlaku dan Evaluasi`)** = **Pusat Kendali Keputusan Akhir Masa Berlaku & Evaluasi Mutu (*Renewal Triage & Partnership Scorecard*)**.

Masalah nyata di Biro Kerja Sama kampus bukan hanya *"MoU lupa diperpanjang sampai kedaluwarsa"*, tetapi juga kebalikannya: *"MoU yang mati suri (0 kegiatan selama 3 tahun) malah diperpanjang terus tanpa evaluasi."* Menu 6 hadir agar Biro Kerja Sama dan Pimpinan dapat menjawab **3 pertanyaan manajerial** secara cepat:
1. **Perjanjian mana yang segera habis masa berlakunya (`H-90`) atau sudah lewat (`Kedaluwarsa`)?**
2. **Selama masa berlaku tersebut, seberapa produktif perjanjian ini?** *(Apakah target kegiatan di Menu 5 tercapai? Apakah ada kendala dengan mitra?)*
3. **Apa keputusan tindak lanjut resmi kampus?** *(Diperpanjang melalui Adendum, Direvisi/Diturunkan ke MoA-IA, Diberi Surat Konfirmasi Komitmen, atau Dihentikan/Tidak Diperpanjang?)*.

> [!IMPORTANT]
> Dalam kerangka **Sistem Penjaminan Mutu Internal (SPMI)** perguruan tinggi yang menggunakan siklus **PPEPP** (*Penetapan, Pelaksanaan, Evaluasi, Pengendalian, Peningkatan*), Menu 6 merupakan wujud digital dari tiga tahap terakhir (**Evaluasi, Pengendalian, dan Peningkatan**) yang menjadi bukti wajib saat Audit Mutu Internal (AMI) maupun akreditasi BAN-PT / LAM.

### Alur Kerja Menu 6 dalam Ekosistem SIM-KERMA UNIPAR

```mermaid
flowchart LR
    AUTO["Deteksi Otomatis Masa Berlaku (H-90 & Kedaluwarsa) + Data Realisasi Menu 5"] --> M6["Menu 6: Meja Pengawasan & Evaluasi"]
    M6 --> T1["1. Pengawasan Tenggat & Kirim Pengingat Resmi"]
    M6 --> T2["2. Evaluasi Berbasis Data (Skala Likert 5 Poin + Kendala + Rencana)"]
    T1 & T2 --> DEC["Keputusan Rekomendasi Tindak Lanjut"]
    DEC --> A1["Layak Diperpanjang / Revisi -> 1-Klik Buka Adendum di Menu 4"]
    DEC --> A2["Masih Aktif tapi 0 Kegiatan -> 1-Klik Catat Kegiatan di Menu 5"]
    DEC --> A3["Tidak Produktif -> Rekomendasi Penghentian Tercatat di Riwayat Resmi"]
```

---

## 2. Audit Spesifikasi `WF-06` vs Kondisi Kode Saat Ini

Berdasarkan spesifikasi resmi institusi pada [SimkermaController.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Http/Controllers/SimkermaController.php#L271-L285), terdapat **6 sub-fitur wajib `WF-06`**. Berikut hasil audit kepatuhan terhadap kode pada [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5478-L5685):

| No | Spesifikasi Resmi `WF-06` | Status di Kode Saat Ini | Celah / Masalah yang Harus Diselesaikan |
|---:|---|---|---|
| 1 | Pengingat sebelum masa berlaku berakhir | **Parsial & Ada Dummy** | Kartu pengingat muncul untuk `WARNING`/`EXPIRED`, tetapi **tidak menampilkan tanggal berakhir (`end_date`) maupun hitung mundur sisa hari**, serta tombol *Kirim Pengingat Mitra* hanya memunculkan `alert()` palsu di browser. |
| 2 | Daftar kerja sama tanpa realisasi kegiatan | **Bug Logika** | Query `$noActivityDocs` belum memfilter status, sehingga dokumen `DRAFT` dan `CANCELLED` ikut dianggap kerja sama mati suri; selain itu daftar terpotong paksa `take(5)` tanpa akses melihat sisanya. |
| 3 | Evaluasi capaian terhadap target | **Penilaian Buta (*Blind Form*)** | Saat memilih dokumen, penilai **tidak diberi info jumlah kegiatan/capaian riil dokumen tersebut**, dan form masih memakai 4 pilihan teks biasa (belum menggunakan instrumen **Skala Likert 5 Poin** sebagaimana tertulis di dokumen konteks Bab IV). |
| 4 | Catatan kendala dan rencana tindak lanjut | **Digabung Teks Mentah** | Hanya ada 1 kotak `notes` umum yang digabung menjadi satu kalimat panjang di `audit_trails`, tanpa pemisahan jelas antara *Kendala Lapangan* dan *Rencana Tindak Lanjut*. |
| 5 | Rekomendasi perpanjangan, revisi, atau penghentian | **Berakhir Buntu (*Dead-End*)** | Radio button rekomendasi ada, tetapi setelah disimpan **tidak ada tombol eksekusi tindak lanjut** (misal langsung menuju proses Adendum Menu 4) dan tidak bisa difilter. |
| 6 | Riwayat evaluasi setiap kerja sama | **Terbatas (`220px`)** | Hanya membaca log teks mentah dari `audit_trails` di kotak sempit `220px`, belum punya tabel/model terstruktur, belum punya pencarian, dan belum tampil di Detail Dokumen Menu 3. |

---

### 8 Temuan Bug Logika & Kelemahan UX Aktual di Kode Sumber

> [!WARNING]
> Saat ini Menu 6 masih menggunakan struktur purwarupa awal (`card-wireframe`, `tag-wireframe`, dan popup `alert()`), serta mengandung beberapa celah logika yang dapat membingungkan penguji maupun pengguna operasional bila tidak disempurnakan.

1. **Bug Filter `$noActivityDocs` Mencampur Draf Mentah & Dokumen Batal ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5481)):**
   Kode `$noActivityDocs = $documents->filter(fn($d) => $d->activities->isEmpty());` menghitung dokumen `DRAFT`, `REVIEW`, `VERIFIED`, hingga `CANCELLED` ke dalam daftar merah *"Daftar Kerja Sama Tanpa Realisasi Kegiatan"* yang direkomendasikan untuk terminasi. Secara aturan bisnis, hanya dokumen yang sudah sah berlaku (`ACTIVE` / `WARNING`) atau berakhir tanpa realisasi (`EXPIRED`) yang relevan dievaluasi keterlaksanaannya. Selain itu pemotongan `@foreach ($noActivityDocs->take(5))` di [L5566](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5566) menyembunyikan dokumen lainnya tanpa fitur *lihat semua*.
2. **Ketidaksinkronan Instrumen Skala Likert 5 Poin dengan Dokumen Bab IV Skripsi:**
   Pada [KONTEKS_SKRIPSI_BAB4_HASIL_DAN_PEMBAHASAN.md](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/docs/KONTEKS_SKRIPSI_BAB4_HASIL_DAN_PEMBAHASAN.md#L206), Menu 6 dideskripsikan memiliki *"modul evaluasi kerja sama berbasis Skala Likert 5 Poin"*. Namun pada kode [index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5621-L5626), input `evaluation_score` hanya memiliki **4 opsi dropdown** tanpa skor numerik 1–5.
3. **Tidak Ada Tanggal Berakhir (`end_date`) & Hitung Mundur Sisa Hari pada Kartu Pengingat ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5517-L5527)):**
   Kartu pengingat hanya mencantumkan durasi teks (mis. `3 Tahun`) dan tanggal tanda tangan, tanpa menampilkan tanggal jatuh tempo berakhir (`end_date`) maupun badge urgensi sisa hari (misal: `Sisa 22 Hari` atau `Lewat 14 Hari`), serta belum memisahkan tab antara *Segera Berakhir (Warning)*, *Pantauan Dini (< 180 Hari)*, dan *Sudah Kedaluwarsa*.
4. **Tombol "Kirim Pengingat Mitra" Masih Dummy `alert()` ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5540)):**
   Mengklik tombol hanya memunculkan popup browser statis tanpa mencatat riwayat pengingat ke basis data, tanpa memberi notifikasi in-app ke Unit Pengusul, dan tanpa memanfaatkan data email/telepon PIC Mitra yang sudah tersimpan di tabel `partners` (Menu 2).
5. **Penilaian Tanpa Konteks Data (*Blind Evaluation*) ([index.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/index.blade.php#L5609-L5627)):**
   Saat memilih dokumen di dropdown evaluasi, pengguna tidak melihat ringkasan fakta pelaksanaan dokumen tersebut (berapa kegiatan di Menu 5 yang sudah `Selesai`/`Berjalan`, berapa dokumen turunan MoA/IA, apa ruang lingkup awalnya, dan kapan berakhirnya).
6. **Penyimpanan Evaluasi Hanya Berupa Teks Digabung di `audit_trails` ([SimkermaController.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Http/Controllers/SimkermaController.php#L1442-L1451)):**
   Karena tidak memiliki tabel terstruktur `document_evaluations`, sistem tidak dapat menampilkan lencana skor rata-rata Likert, tidak dapat menandai dokumen mana yang *Sudah Dievaluasi* vs *Belum Dievaluasi*, dan kode event `'EVALUATION_RECORDED'` bahkan belum memiliki label Bahasa Indonesia di [FSMWorkflowEngineService.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Services/FSMWorkflowEngineService.php#L170-L183).
7. **Tidak Ada Jembatan 1-Klik dari Kartu Pengingat ke Form Evaluasi, maupun dari Hasil Evaluasi ke Eksekusi Tindak Lanjut:**
   Kartu pengingat di kiri tidak punya tombol `Evaluasi Naskah Ini` untuk otomatis memilih dokumen di form kanan; dan setelah evaluasi disimpan dengan rekomendasi *Perpanjangan*, tidak ada tombol langsung untuk mengeksekusi Adendum di Menu 4.
8. **Tidak Ada Kartu Ringkasan KPI (*Scorecard*) di Atas Halaman Menu 6:**
   Berbeda dengan Menu 1, 2, 3, dan 5 yang memiliki ringkasan metrik di bagian atas, Menu 6 langsung menampilkan 2 kotak form bergaya wireframe lama.

---

## 3. Referensi Eksternal untuk Menyempurnakan Menu 6

1. **Standar Monev Kerja Sama Perguruan Tinggi Berbasis SPMI — Siklus PPEPP & Permendikbud No. 14 Tahun 2014:**
   - Instrumen evaluasi kerja sama perguruan tinggi mengukur efektivitas kemitraan menggunakan **Skala Likert 1–5** (*1 = Sangat Kurang, 2 = Kurang, 3 = Cukup, 4 = Baik, 5 = Sangat Baik*) pada tiga dimensi inti:
     1. **Ketercapaian Realisasi Program & Kegiatan** (kesesuaian pelaksanaan dengan ruang lingkup kesepakatan).
     2. **Kebermanfaatan & Kontribusi Tridharma / IKU 6** (dampak nyata bagi mahasiswa, dosen, dan institusi).
     3. **Komitmen, Komunikasi & Responsivitas Mitra** (kemudahan koordinasi dan kontribusi sumber daya mitra).
   - Memisahkan secara eksplisit **Identifikasi Kendala** dan **Rencana Tindak Lanjut Perbaikan** (*Corrective Action*), lalu menguncinya dengan **Keputusan Rekomendasi Keberlanjutan** (*Perpanjangan/Adendum*, *Revisi/Pengembangan Turunan MoA-IA*, *Pembinaan/Konfirmasi Komitmen*, atau *Penghentian/Tidak Diperpanjang*).
2. **Enterprise CLM Renewal Triage & Performance Scorecard (Ironclad, Icertis, DocuSign CLM):**
   - **Triage Coverage & Countdown Urgency:** Menampilkan berapa persen kontrak kritis yang **sudah dievaluasi (*Triaged*)** vs **belum dievaluasi (*Untriaged*)**, dilengkapi hitung mundur hari menuju `end_date` dengan kode warna semantik (`Kedaluwarsa`, `Kritis <= 30 Hari`, `Peringatan 31–90 Hari`, `Pantauan Dini 91–180 Hari`).
   - **Human-in-the-Loop Auto-Fact Card:** Sistem otomatis menarik metrik pelaksanaan aktual kontrak (jumlah kegiatan selesai, bukti luaran, dokumen turunan) tepat di atas formulir penilaian agar penilai memberi skor secara objektif berbasis bukti, bukan perkiraan subjektif.
   - **Closed-Loop Actionability:** Setiap keputusan evaluasi maupun pengingat langsung terhubung ke tindakan nyata berikutnya dalam 1 klik.
3. **Nielsen Norman Group (NN/g) Usability Heuristics (#1 Visibility of System Status, #5 Error Prevention, #6 Recognition Rather Than Recall):**
   - Mengelompokkan pilihan dokumen evaluasi berdasarkan prioritas (mengecualikan dokumen `CANCELLED` dan `DRAFT` mentah yang belum berjalan), menampilkan tanda `Sudah Dievaluasi` pada kartu dokumen, serta mengganti popup `alert()` semu dengan pencatatan log pengingat nyata + integrasi komunikasi kontak mitra.

---

## 4. Rancangan Desain & Fitur Target Menu 6 (*To-Be Architecture*)

### A. Tata Letak Baru Menu 6 yang Terstruktur & Mempermudah User

1. **Baris Atas — 4 Kartu KPI Scorecard Pengawasan & Evaluasi:**
   - **Kartu 1 — Segera Berakhir (`Warning H-90`):** Jumlah naskah dalam masa kritis perpanjangan.
   - **Kartu 2 — Telah Kedaluwarsa (`Expired`):** Jumlah naskah lewat masa berlaku yang butuh keputusan reaktivasi atau penutupan.
   - **Kartu 3 — Aktif Tanpa Realisasi (`0 Kegiatan`):** Jumlah naskah aktif/peringatan yang belum punya kegiatan di Menu 5.
   - **Kartu 4 — Cakupan Evaluasi (`Terevaluasi`):** Jumlah evaluasi resmi tercatat & rasio naskah prioritas yang sudah dievaluasi.

2. **Kolom Kiri — Pusat Triage Masa Berlaku & Kontrak Tanpa Realisasi (2 Sub-Tab Bersih):**
   - **Sub-Tab 1: Pengawasan Masa Berlaku** (dilengkapi filter cepat: *Semua Perlu Atensi*, *Akan Berakhir H-90*, *Sudah Kedaluwarsa*, dan *Pantauan Dini H-180*):
     - Setiap kartu dokumen menampilkan: Mitra, Jenis & Nomor Naskah, **Tanggal Berakhir Pasti (`end_date`)**, **Badge Hitung Mundur (`Sisa X Hari` / `Lewat X Hari`)**, ringkasan mini *Realisasi: N Kegiatan*, serta badge *Sudah Dievaluasi (Skor X/5)* atau *Belum Dievaluasi*.
     - **Tombol Aksi Kontekstual Nyata:**
       1. **`Evaluasi`** (1-klik langsung memilih dokumen tersebut di Formulir Evaluasi kanan & menampilkan rapor datanya!).
       2. **`Proses Adendum`** (1-klik membuka modal Adendum di Menu 4).
       3. **`Catat & Kirim Pengingat`** (mencatat event resmi `SEND_REMINDER` ke jejak audit + notifikasi sistem ke Unit Pengusul, serta menyediakan tombol opsional *Buka Draf Email / WhatsApp* otomatis ke kontak PIC Mitra jika email/telepon tersedia di Master Mitra!).
   - **Sub-Tab 2: Kontrak Aktif Tanpa Realisasi (`Sleeping Agreement`):**
     - Hanya memuat dokumen sah (`ACTIVE` / `WARNING`) yang masih `0 kegiatan` (tidak mencampur `DRAFT`/`CANCELLED`), dilengkapi pencarian penuh (tanpa terpotong 5 item), tombol **`+ Catat Kegiatan (Menu 05)`**, dan tombol **`Evaluasi`**.

3. **Kolom Kanan — Formulir Evaluasi Kemitraan Berbasis Bukti (Skala Likert 5 Poin):**
   - **Dropdown Dokumen Cerdas Terkelompok (`<optgroup>`):** *Prioritas Evaluasi (Warning / Kedaluwarsa / Tanpa Kegiatan)* di urutan atas, lalu *Dokumen Aktif Berjalan* (dokumen `CANCELLED` & `DRAFT` awal dikecualikan agar bebas salah pilih). Mendukung parameter URL `?menu=6&evaluate={doc_id}`.
   - **Kartu Rapor Fakta Otomatis (*Auto-Performance Fact Card*):** Begitu dokumen dipilih, langsung tampil kotak ringkasan real-time:
     - *Status & Jatuh Tempo:* `end_date` & sisa hari.
     - *Realisasi Menu 5:* `X Kegiatan Selesai`, `Y Sedang Berjalan`, `Z Bukti Laporan`.
     - *Turunan Hukum:* `N Dokumen MoA/IA`.
     - *Saran Indikator Otomatis:* Membantu penilai memilih skor secara cepat dan objektif.
   - **Instrumen Penilaian 3 Dimensi Skala Likert (1 s.d. 5):**
     1. *Capaian Realisasi Kegiatan terhadap Target* (`1 = Sangat Kurang` s.d. `5 = Sangat Baik`)
     2. *Dampak & Manfaat Tridharma / IKU 6* (`1` s.d. `5`)
     3. *Komitmen & Responsivitas Mitra* (`1` s.d. `5`)
     *(Menampilkan kalkulasi **Rata-Rata Skor X.XX / 5.00** beserta badge predikat mutu otomatis secara langsung saat dipilih!)*
   - **Pemisahan Kolom Sesuai `WF-06` Poin 4 & 5:**
     - Field 1: *Catatan Kendala / Hambatan Pelaksanaan*
     - Field 2: *Rencana Tindak Lanjut (Corrective Action)*
     - Pilihan *Rekomendasi Keputusan Akhir*: `Perpanjangan / Adendum`, `Revisi Klausul / Turunkan MoA-IA`, `Pembinaan & Konfirmasi Komitmen Mitra`, atau `Penghentian / Tidak Diperpanjang`.

4. **Bagian Bawah Penuh — Tabel Riwayat Evaluasi Kerja Sama & Eksekusi Tindak Lanjut:**
   - Menggantikan kotak sempit `220px` menjadi daftar/tabel riwayat evaluasi yang lega, lengkap dengan pencarian, skor Likert (`4.67 / 5.0 — Sangat Baik`), kendala & rencana tindak lanjut, penilai & waktu WITA, tombol **Hapus** (khusus Admin), serta **Tombol Tindak Lanjut 1-Klik sesuai rekomendasi** (*Buka Adendum Menu 04* / *Catat Kegiatan Menu 05* / *Lihat Detail Menu 03*).

---

## 5. Peta Jalan Pengembangan Sampai Selesai (4 Fase Implementasi)

### Fase 1: Migrasi Tabel `document_evaluations` & Pemodelan Relasi
- Buat migrasi tabel baru `document_evaluations` (tanpa merusak tabel eksisting) dengan kolom:
  `id`, `document_id` (FK cascade), `score_realization` (tinyInteger 1–5), `score_benefit` (tinyInteger 1–5), `score_partner` (tinyInteger 1–5), `average_score` (decimal 3,2), `grade_label` (string), `constraints_notes` (text nullable), `follow_up_plan` (text nullable), `recommendation` (string), `evaluator_name` (string), `evaluator_role` (string), `timestamps`.
- Buat model `DocumentEvaluation.php` beserta helper warna predikat & aksi tindak lanjut, serta tambahkan relasi `evaluations()` dan `latestEvaluation()` pada [Document.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/app/Models/Document.php).
- Tambahkan pemetaan label Bahasa Indonesia untuk `'EVALUATION_RECORDED'`, `'SEND_REMINDER'`, `'RECORD_ACTIVITY'`, `'UPDATE_ACTIVITY'`, dan `'DELETE_ACTIVITY'` pada `FSMWorkflowEngineService::getEventLabel()`.

### Fase 2: Penyempurnaan Backend Evaluasi & Pengingat Resmi (`SimkermaController` & `routes/web.php`)
1. **Perbarui `storeEvaluation()`:**
   - Validasi 3 skor Likert (`1..5`), hitung `average_score` dan `grade_label` secara akurat di server, simpan ke `document_evaluations`, catat ringkasan ke `audit_trails` (`EVALUATION_RECORDED`), dan buat `AppNotification` jika rekomendasinya memerlukan tindak lanjut segera.
2. **Tambahkan `sendPartnerReminder()` (`POST /simkerma/send-reminder`):**
   - Menggantikan `alert()` dummy: mencatat log pengiriman pengingat masa berlaku/komitmen ke `audit_trails` (`SEND_REMINDER`), mengirimkan `AppNotification` in-app ke `UNIT` pengusul terkait, dan menampilkan pesan konfirmasi resmi.
3. **Tambahkan `deleteEvaluation()` (`POST /simkerma/delete-evaluation`):**
   - Memungkinkan `ADMIN`/`MASTER` menghapus catatan evaluasi salah input secara bersih.

### Fase 3: Transformasi Antarmuka Menu 6 (`index.blade.php`)
- Terapkan **4 Kartu KPI Scorecard**, **2 Sub-Tab Pengawasan Kiri** (dengan `end_date`, badge hitung mundur sisa/lewat hari, kontak Email/WA Mitra dari relasi `partner`, dan perbaikan filter `$noActivityDocs` khusus dokumen aktif/peringatan dengan pencarian penuh), **Form Evaluasi Skala Likert 5 Poin + Auto-Performance Fact Card** di kanan, serta **Tabel Riwayat Evaluasi & Tombol Eksekusi Tindak Lanjut 1-Klik** di bagian bawah.

### Fase 4: Integrasi Lintas Menu (Detail Dokumen Menu 3) & Verifikasi Menyeluruh
- Tampilkan ringkasan **Hasil Evaluasi Terakhir** (skor Likert & rekomendasi) beserta tombol pintas **`Evaluasi di Menu 06`** (`?menu=6&evaluate={doc_id}`) pada Halaman Detail Dokumen Menu 3 ([document-detail.blade.php](file:///storage/emulated/0/Antigravity/skripsi/SIM-KERMA-UNIPAR/resources/views/simkerma/partials/document-detail.blade.php)).
- Jalankan migrasi, pemeriksaan sintaks PHP, kompilasi Blade, pengujian transaksional penuh (simpan evaluasi Likert, kirim pengingat resmi, hapus evaluasi), dan uji HTTP 200 di `http://localhost:8000`.
