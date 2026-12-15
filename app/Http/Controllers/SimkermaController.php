<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\DocumentEvaluation;
use App\Models\AuditTrail;
use App\Models\Activity;
use App\Models\ActivityEvidence;
use App\Models\Partner;
use App\Models\AppNotification;
use App\Models\User;
use App\Models\CampusUnit;
use App\Models\DocumentTemplate;
use App\Models\SystemSetting;
use App\Services\FSMWorkflowEngineService;
use App\Services\DocxQrStampService;
use App\Services\ReportAnalyticsService;
use App\Services\TemplateDocxBuilderService;
use App\Exceptions\IllegalTransitionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SimkermaController extends Controller
{
    protected FSMWorkflowEngineService $fsmService;
    protected DocxQrStampService $docxStampService;
    protected ReportAnalyticsService $reportService;

    public function __construct(
        FSMWorkflowEngineService $fsmService,
        DocxQrStampService $docxStampService,
        ReportAnalyticsService $reportService
    ) {
        $this->fsmService = $fsmService;
        $this->docxStampService = $docxStampService;
        $this->reportService = $reportService;
    }

    /**
     * Resolusi peran aktif terotentikasi; akun non-Admin/Master terkunci pada peran akunnya.
     */
    private function resolveActiveRole(): string
    {
        if (auth()->check()) {
            $userRole = strtoupper((string) auth()->user()->role);
            if (!in_array($userRole, ['MASTER', 'ADMIN'], true)) {
                return $userRole;
            }
            return strtoupper((string) session('active_role', $userRole));
        }

        return strtoupper((string) session('active_role', 'GUEST'));
    }

    /**
     * Penjaga tunggal aksi operasional: hanya ADMIN / MASTER yang diizinkan mengelola menu.
     */
    private function requireAdminOrMaster(int $menu = 1, string $actionDesc = 'mengelola menu ini'): ?\Illuminate\Http\RedirectResponse
    {
        if (!in_array($this->resolveActiveRole(), ['MASTER', 'ADMIN'], true)) {
            return redirect()->route('simkerma.index', ['menu' => $menu])->with('flash', [
                'type' => 'danger',
                'msg' => "Akses dibatasi: Hanya Admin (Master) yang dapat {$actionDesc}. Peran lain hanya dapat melihat data dan mengajukan draf."
            ]);
        }
        return null;
    }

    /**
     * Halaman Utama SIMKERMA (Mendukung Menu 1 s.d. 9)
     */
    public function index(Request $request)
    {
        $activeMenu = (int)$request->query('menu', 1);
        if ($activeMenu < 1 || $activeMenu > 9) {
            $activeMenu = 1;
        }

        if (auth()->check() && !session()->has('active_role')) {
            session(['active_role' => strtoupper((string) auth()->user()->role)]);
        }
        $activeRole = $this->resolveActiveRole();
        $isAdminMaster = in_array($activeRole, ['MASTER', 'ADMIN'], true);

        if ($activeMenu === 9 && !$isAdminMaster) {
            return redirect()->route('simkerma.index', ['menu' => 1])->with('flash', [
                'type' => 'danger',
                'msg' => 'Akses dibatasi: Menu Konfigurasi & Pengguna hanya dapat diakses oleh Admin (Master).'
            ]);
        }

        // Sinkronisasi otomatis dokumen yang menyentuh ambang H-N (WARNING) atau melewati tanggal akhir (EXPIRED)
        try {
            $this->fsmService->syncExpirationStatuses();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Auto-sync masa berlaku gagal: ' . $e->getMessage());
        }

        // Data untuk Menu 4 & lintas menu (sinkron relasi lengkap)
        $documents = Document::with(['auditTrails', 'activities.evidences', 'attachments', 'evaluations', 'partner'])->orderBy('id', 'desc')->get();
        
        $selectedDocId = $request->query('doc');
        if (!$selectedDocId) {
            $selectedDocId = session('selected_doc_id');
        }

        $currentDoc = null;
        if ($selectedDocId) {
            $currentDoc = $documents->firstWhere('doc_id', $selectedDocId) ?: $documents->firstWhere('id', $selectedDocId);
        }
        if (!$currentDoc && $documents->isNotEmpty()) {
            $currentDoc = $documents->first();
            $selectedDocId = $currentDoc->doc_id;
        }

        if ($currentDoc) {
            session(['selected_doc_id' => $currentDoc->doc_id]);
        }

        // Mode Tampilan & Sub-menu Menu 4 (Pengajuan, Tindak Lanjut, Kerja Sama)
        $authUser = auth()->user();
        $canCreateSubmission4 = in_array($activeRole, ['UNIT', 'ADMIN', 'MASTER'], true);
        $menu4FollowUpDocs = Document::filterFollowUpForRole($documents, $activeRole, $authUser);
        $menu4FollowUpCount = $menu4FollowUpDocs->count();
        $menu4CooperationDocs = Document::filterCooperationAllSubmitted($documents);

        $viewMode = $request->query('view', 'list');
        $requestedSub4 = strtolower(trim((string) $request->query('sub', '')));
        if ($requestedSub4 === 'pengajuan' && $viewMode === 'list') {
            $viewMode = 'new_mou';
        }

        $isCreatingNew = ($viewMode === 'new' || $viewMode === 'new_mou');
        $isCreatingDerive = ($viewMode === 'new_derive');
        $isCreatingLegacy = ($viewMode === 'legacy' || $viewMode === 'new_legacy');
        $isViewingDetail = ($viewMode === 'detail' && $currentDoc !== null);

        // Proteksi akses sub-menu Pengajuan baru: khusus Unit Pengusul & Administrator
        if ($activeMenu === 4 && ($isCreatingNew || $isCreatingDerive || $requestedSub4 === 'pengajuan') && !$canCreateSubmission4) {
            return redirect()->route('simkerma.index', ['menu' => 4, 'sub' => 'tindak_lanjut'])
                ->with('flash', [
                    'type' => 'warning',
                    'msg' => 'Sub-menu Pengajuan usulan baru khusus bagi Unit Pengusul dan Administrator. Peran Anda dialihkan ke Tindak Lanjut.'
                ]);
        }

        // Konsolidasi Detail Dokumen Kerja Sama hanya pada Menu 3 (Repositori)
        if ($activeMenu === 4 && $isViewingDetail) {
            $detailQuery = ['menu' => 3, 'view' => 'detail', 'doc' => $currentDoc->doc_id];
            if ($request->filled('tab')) {
                $detailQuery['tab'] = $request->query('tab');
            }
            return redirect()->route('simkerma.index', $detailQuery);
        }

        $activeSubMenu4 = 'tindak_lanjut';
        if ($isCreatingNew || $isCreatingDerive) {
            $activeSubMenu4 = 'pengajuan';
        } elseif ($isCreatingLegacy) {
            $activeSubMenu4 = 'kerja_sama';
        } elseif (in_array($requestedSub4, ['pengajuan', 'tindak_lanjut', 'kerja_sama'], true)) {
            $activeSubMenu4 = $requestedSub4;
        } elseif ($activeMenu === 4 && ($request->filled('open_modal') || $request->filled('pin_doc') || $request->filled('doc'))) {
            $targetDocKey4 = trim((string) ($request->query('open_modal') ?: ($request->query('pin_doc') ?: $request->query('doc'))));
            $targetDocObj4 = $documents->firstWhere('doc_id', $targetDocKey4);
            if ($targetDocObj4 && !$menu4FollowUpDocs->contains('id', $targetDocObj4->id) && $menu4CooperationDocs->contains('id', $targetDocObj4->id)) {
                $activeSubMenu4 = 'kerja_sama';
            }
        }
        $menu4SubDocuments = ($activeSubMenu4 === 'kerja_sama') ? $menu4CooperationDocs : $menu4FollowUpDocs;

        // Pre-fill Turunan Dokumen (Hierarki IKU 6)
        $prefillParentId = $request->query('parent_id', '');
        $prefillDeriveType = $request->query('derive_type', 'MoA / PKS');
        $parentDocForDerive = null;
        $prefillPartnerName = '';
        $prefillCategory = 'DUDI / Swasta';
        $prefillParentDocNumber = '-';

        if (!empty($prefillParentId)) {
            $parentDocForDerive = Document::where('doc_id', $prefillParentId)
                ->orWhere('doc_number', $prefillParentId)
                ->first();
            if ($parentDocForDerive) {
                $prefillPartnerName = $parentDocForDerive->partner_name;
                $prefillCategory = $parentDocForDerive->partner_category;
                $prefillParentDocNumber = (!empty($parentDocForDerive->doc_number) && $parentDocForDerive->doc_number !== '-')
                    ? $parentDocForDerive->doc_number
                    : $parentDocForDerive->doc_id;
            }
        }

        // Validasi akses formulir turunan (new_derive): Induk wajib ada, bukan IA, dan harus Aktif Berlaku
        if ($activeMenu === 4 && $isCreatingDerive) {
            if (!$parentDocForDerive) {
                return redirect()->route('simkerma.index', ['menu' => 4, 'sub' => 'kerja_sama'])
                    ->with('flash', [
                        'type' => 'danger',
                        'msg' => 'Tidak dapat membuat dokumen turunan: Dokumen induk tidak ditemukan atau belum dipilih.'
                    ]);
            }
            if ($parentDocForDerive->doc_type === 'IA') {
                return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $parentDocForDerive->doc_id])
                    ->with('flash', [
                        'type' => 'warning',
                        'msg' => "Dokumen {$parentDocForDerive->doc_id} bertipe IA (tingkat operasional terakhir) dan tidak dapat menurunkan dokumen hukum baru."
                    ]);
            }
            if (!$parentDocForDerive->hasActiveParentCoverage()) {
                $pStLabel = FSMWorkflowEngineService::getStatusLabel($parentDocForDerive->status);
                return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $parentDocForDerive->doc_id])
                    ->with('flash', [
                        'type' => 'danger',
                        'msg' => "Tidak dapat membuat dokumen turunan: Dokumen induk {$parentDocForDerive->doc_id} masih berstatus {$pStLabel} dan belum Aktif Berlaku."
                    ]);
            }
        }

        // Autocomplete list untuk Dokumen Induk (MoU / MoA / Naskah Payung Sah)
        // Hanya menyertakan dokumen berstatus AKTIF (ACTIVE / WARNING) atau dalam siklus Adendum dari kontrak aktif
        $registeredMous = Document::where(function ($q) {
                $q->where('doc_type', 'like', '%MoU%')
                  ->orWhere('doc_type', 'like', '%MoA%')
                  ->orWhere('doc_number', 'like', '%MoU%')
                  ->orWhere('doc_number', 'like', '%MoA%');
            })
            ->where(function ($q) {
                $q->whereIn('status', ['ACTIVE', 'WARNING', 'WARNING_EXPIRY'])
                  ->orWhereNotNull('active_snapshot');
            })
            ->orderBy('id', 'desc')
            ->get()
            ->filter(fn($d) => $d->hasActiveParentCoverage())
            ->values();

        // Relasi Parent & Child untuk Dokumen yang Sedang Diperiksa
        $parentDoc = null;
        $childDocs = collect();
        if ($currentDoc) {
            if (!empty($currentDoc->parent_mou) && $currentDoc->parent_mou !== '-') {
                $parentDoc = Document::where('doc_number', $currentDoc->parent_mou)
                    ->orWhere('doc_id', $currentDoc->parent_mou)
                    ->first();
            }

            $curNum = trim((string)$currentDoc->doc_number);
            $curId = trim((string)$currentDoc->doc_id);
            $childDocs = Document::where('id', '!=', $currentDoc->id)
                ->where(function ($q) use ($curNum, $curId) {
                    $q->where('parent_mou', $curId);
                    if (!empty($curNum) && $curNum !== '-') {
                        $q->orWhere('parent_mou', $curNum);
                    }
                })->get();
        }

        // Matriks FSM untuk dokumen saat ini & seluruh status
        $availEvents = $currentDoc ? $this->fsmService->getAvailableEvents($currentDoc->status) : [];
        $fullFsmMatrix = $this->fsmService->getFullMatrix();

        // Data Kegiatan Pemantauan Pelaksanaan Kerja Sama (Menu 5 - Sinkron dengan Menu 4)
        $activities = Activity::with(['document', 'evidences'])->orderBy('id', 'desc')->get();

        // Master Data Mitra (Menu 2 - Sinkron dengan seluruh menu)
        $partners = Partner::with('documents')->orderBy('name', 'asc')->get();

        $features = self::getFeatures();
        $current = $features[$activeMenu];
        $analyticsDataset = in_array($activeMenu, [1, 7], true)
            ? $this->reportService->buildMenu7Dataset($documents, $activities, $partners)
            : null;
        $menu7Dataset = $activeMenu === 7 ? $analyticsDataset : null;
        $menu1Summary = $activeMenu === 1 ? ($analyticsDataset['summary'] ?? []) : [];
        $recentAudits = $activeMenu === 1
            ? AuditTrail::with('document')->orderByDesc('id')->limit(5)->get()
            : collect();

        $systemSettings = SystemSetting::getAllKeyed();
        $campusUnits = collect();
        try {
            CampusUnit::ensureDefaultsPopulated();
            $campusUnits = CampusUnit::where('is_active', true)->orderBy('name')->get();
        } catch (\Throwable $e) {
            // fallback aman bila tabel belum ada
        }

        $templates = collect();
        if ($activeMenu === 8) {
            try {
                DocumentTemplate::ensureDefaultsPopulated();
                $templates = DocumentTemplate::orderBy('id', 'asc')->get();
            } catch (\Throwable $e) {
                $templates = collect();
            }
        }

        $menu9Users = collect();
        $menu9Units = collect();
        $globalAudits = collect();
        if ($activeMenu === 9) {
            $menu9Users = User::orderBy('id', 'asc')->get();
            try {
                CampusUnit::ensureDefaultsPopulated();
                $menu9Units = CampusUnit::orderBy('level')->orderBy('name')->get();
            } catch (\Throwable $e) {
                $menu9Units = collect();
            }
            $globalAudits = AuditTrail::with('document')->orderByDesc('id')->limit(250)->get();
        }

        return view('simkerma.index', compact(
            'features',
            'current',
            'activeMenu',
            'activeRole',
            'isAdminMaster',
            'documents',
            'activities',
            'partners',
            'currentDoc',
            'selectedDocId',
            'viewMode',
            'isCreatingNew',
            'isCreatingDerive',
            'isCreatingLegacy',
            'isViewingDetail',
            'prefillParentId',
            'prefillDeriveType',
            'parentDocForDerive',
            'prefillPartnerName',
            'prefillCategory',
            'prefillParentDocNumber',
            'registeredMous',
            'parentDoc',
            'childDocs',
            'availEvents',
            'fullFsmMatrix',
            'menu7Dataset',
            'menu1Summary',
            'recentAudits',
            'systemSettings',
            'campusUnits',
            'templates',
            'menu9Users',
            'menu9Units',
            'globalAudits',
            'activeSubMenu4',
            'canCreateSubmission4',
            'menu4FollowUpCount',
            'menu4CooperationDocs',
            'menu4SubDocuments'
        ));
    }

    /**
     * Definisi 7 Fitur Utama Sistem Informasi Kerja Sama Sesuai Dokumen Resmi Institusi
     */
    public static function getFeatures(): array
    {
        return [
            1 => [
                'id'          => 1,
                'title'       => 'Dashboard Kerja Sama',
                'subtitle'    => 'Menampilkan ringkasan kondisi kerja sama perguruan tinggi secara cepat.',
                'tag'         => 'WF-01',
                'icon'        => 'bi-speedometer2',
                'subfeatures' => [
                    'Jumlah kerja sama aktif, berakhir, dan dalam proses.',
                    'Jumlah mitra berdasarkan kategori.',
                    'Kerja sama berdasarkan fakultas, UPPS, program studi, dan unit pengusul.',
                    'Kerja sama yang segera berakhir.',
                    'Realisasi kegiatan, luaran, dan capaian kerja sama.'
                ]
            ],
            2 => [
                'id'          => 2,
                'title'       => 'Pengelolaan Data Mitra',
                'subtitle'    => 'Menyimpan identitas dan riwayat mitra kerja sama secara terpusat.',
                'tag'         => 'WF-02',
                'icon'        => 'bi-building',
                'subfeatures' => [
                    'Nama dan profil mitra.',
                    'Jenis mitra: perguruan tinggi, pemerintah, industri, rumah sakit, sekolah, lembaga penelitian, dan organisasi lainnya.',
                    'Alamat, kontak, serta penanggung jawab mitra.',
                    'Lingkup kerja sama.',
                    'Riwayat kerja sama sebelumnya.',
                    'Status verifikasi dan kelengkapan data mitra.'
                ]
            ],
            3 => [
                'id'          => 3,
                'title'       => 'Pengelolaan Dokumen Kerja Sama',
                'subtitle'    => 'Menjadi repositori dokumen resmi yang terorganisasi dan mudah ditelusuri.',
                'tag'         => 'WF-03',
                'icon'        => 'bi-file-earmark-text',
                'subfeatures' => [
                    'MoU atau nota kesepahaman.',
                    'PKS atau perjanjian kerja sama.',
                    'IA (Implementation Agreement) atau dokumen implementasi, sesuai nomenklatur kampus.',
                    'Proposal dan rencana kegiatan.',
                    'Dokumen pendukung serta laporan pelaksanaan.',
                    'Nomor dokumen, tanggal penandatanganan, masa berlaku, dan pihak penandatangan.',
                    'Unggah, unduh, pencarian, serta riwayat perubahan dokumen.'
                ]
            ],
            4 => [
                'id'          => 4,
                'title'       => 'Pengajuan dan Persetujuan Kerja Sama',
                'subtitle'    => 'Mengelola alur pengajuan dari unit pengusul hingga persetujuan pejabat yang berwenang.',
                'tag'         => 'WF-04',
                'icon'        => 'bi-check2-circle',
                'subfeatures' => [
                    'Pengajuan kerja sama oleh fakultas, prodi, atau unit.',
                    'Pemeriksaan kelengkapan administrasi.',
                    'Penelaahan substansi dan manfaat kerja sama.',
                    'Persetujuan atau penolakan dengan alasan yang tercatat.',
                    'Status pengajuan dan notifikasi kepada pengusul.',
                    'Riwayat persetujuan dan catatan revisi.'
                ]
            ],
            5 => [
                'id'          => 5,
                'title'       => 'Pemantauan Pelaksanaan Kerja Sama',
                'subtitle'    => 'Bidang Kerja Sama dapat mengetahui apakah perjanjian benar-benar dilaksanakan.',
                'tag'         => 'WF-05',
                'icon'        => 'bi-calendar-check',
                'subfeatures' => [
                    'Daftar kegiatan berdasarkan dokumen kerja sama.',
                    'Unit penanggung jawab dan jadwal kegiatan.',
                    'Target dan realisasi kegiatan.',
                    'Peserta atau pihak yang terlibat.',
                    'Luaran dan manfaat yang dihasilkan.',
                    'Anggaran atau kontribusi mitra jika relevan.',
                    'Unggah bukti kegiatan, seperti laporan, foto, sertifikat, atau publikasi.',
                    'Status kegiatan: belum dimulai, berjalan, selesai, atau tertunda.'
                ]
            ],
            6 => [
                'id'          => 6,
                'title'       => 'Monitoring Masa Berlaku dan Evaluasi',
                'subtitle'    => 'Membantu Biro Kerja Sama mengidentifikasi perjanjian yang perlu ditindaklanjuti.',
                'tag'         => 'WF-06',
                'icon'        => 'bi-clock-history',
                'subfeatures' => [
                    'Pengingat sebelum masa berlaku berakhir.',
                    'Daftar kerja sama tanpa realisasi kegiatan.',
                    'Evaluasi capaian terhadap target.',
                    'Catatan kendala dan rencana tindak lanjut.',
                    'Rekomendasi perpanjangan, revisi, atau penghentian.',
                    'Riwayat evaluasi setiap kerja sama.'
                ]
            ],
            7 => [
                'id'          => 7,
                'title'       => 'Laporan dan Analitik',
                'subtitle'    => 'Menghasilkan informasi yang dapat digunakan pimpinan untuk mengambil keputusan dan mendukung pelaporan institusi.',
                'tag'         => 'WF-07',
                'icon'        => 'bi-graph-up',
                'subfeatures' => [
                    'Rekapitulasi kerja sama aktif dan tidak aktif.',
                    'Laporan berdasarkan tahun, mitra, unit, dan jenis kerja sama.',
                    'Laporan rencana dan realisasi kegiatan.',
                    'Laporan luaran kerja sama.',
                    'Ekspor laporan ke Excel atau PDF.',
                    'Rekapitulasi data.'
                ]
            ],
            8 => [
                'id'          => 8,
                'title'       => 'Template & Panduan SOP',
                'subtitle'    => 'Pusat unduhan draf standar naskah UNIPAR (MoU, MoA/PKS, IA, Adendum) dan panduan pengajuan kerja sama internal.',
                'tag'         => 'WF-08',
                'icon'        => 'bi-file-earmark-richtext',
                'subfeatures' => [
                    'Bank template baku MoU Dalam/Luar Negeri, MoA/PKS, IA, dan Adendum.',
                    'Pengelolaan versi template oleh Biro Kerja Sama & Tim Legal.',
                    'Panduan alur pengusulan hingga pelaporan IKU 6.'
                ]
            ],
            9 => [
                'id'          => 9,
                'title'       => 'Konfigurasi & Tata Kelola',
                'subtitle'    => 'Pengelolaan akun pengguna internal, master unit pengusul, parameter tata kelola BKUI, dan log audit global.',
                'tag'         => 'WF-09',
                'icon'        => 'bi-gear-wide-connected',
                'subfeatures' => [
                    'Manajemen akun pengguna internal dan peran akses (RBAC).',
                    'Master data Unit, Fakultas, dan Program Studi terpadu.',
                    'Konfigurasi parameter institusi dan pengesah laporan.',
                    'Log jejak audit aktivitas sistem lintas dokumen.'
                ]
            ]
        ];
    }

    /**
     * Ganti Peran Aktor Aktif (UNIT, LEGAL, LEADER, SYSTEM, MASTER)
     */
    public function changeRole(Request $request)
    {
        if (auth()->check() && !in_array(strtoupper((string) auth()->user()->role), ['MASTER', 'ADMIN'], true)) {
            $lockedRole = strtoupper((string) auth()->user()->role);
            session(['active_role' => $lockedRole]);
            return redirect()->route('simkerma.index', ['menu' => 4])->with('flash', [
                'type' => 'danger',
                'msg' => 'Akses dibatasi: Pengalihan peran simulasi hanya tersedia bagi Admin (Master).'
            ]);
        }

        $allowed = ['UNIT', 'LEGAL', 'LEADER', 'SYSTEM', 'MASTER', 'ADMIN'];
        $role = strtoupper((string) $request->input('role', 'ADMIN'));
        if (in_array($role, $allowed, true)) {
            session(['active_role' => $role]);
        }

        $roleLabel = FSMWorkflowEngineService::getRoleLabel(session('active_role'));
        return redirect()->route('simkerma.index', ['menu' => 4])
            ->with('flash', [
                'type' => 'info',
                'msg' => 'Peran pengguna aktif dialihkan menjadi: ' . $roleLabel
            ]);
    }

    /**
     * Pilih Dokumen yang Sedang Ditinjau
     */
    public function selectDocument(Request $request)
    {
        $docId = $request->input('doc_id');
        session(['selected_doc_id' => $docId]);
        return redirect()->route('simkerma.index', ['menu' => 4, 'doc' => $docId]);
    }

    /**
     * Generate ID Dokumen dan Registrasi Unik Bebas Tabrakan (Collision-Proof)
     */
    private function generateUniqueDocId(): array
    {
        $existingDocIds = Document::pluck('doc_id');
        $maxNum = 0;
        foreach ($existingDocIds as $idStr) {
            if (preg_match('/UNIPAR-2026-(\d+)/', $idStr, $m)) {
                $num = (int)$m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $nextNum = max($maxNum + 1, Document::count() + 1);
        do {
            $newId = sprintf('UNIPAR-2026-%03d', $nextNum);
            $regId = 'REG-' . $newId;
            $nextNum++;
        } while (Document::where('doc_id', $newId)->orWhere('reg_id', $regId)->exists());

        return [$newId, $regId];
    }

    /**
     * Simpan Pengajuan Baru Jalur 1 (Kemitraan Bertahap)
     */
    public function storeJalur1(Request $request)
    {
        $request->validate([
            'partner_name' => 'required|string|max:255',
            'doc_type' => 'required|string|max:50',
            'draft_file' => 'nullable|file|mimes:pdf,docx|max:15360',
        ], [
            'partner_name.required' => 'Nama mitra kerja sama wajib diisi.',
            'draft_file.mimes' => 'Format berkas draf harus berupa PDF (.pdf) atau Word (.docx).',
            'draft_file.max' => 'Ukuran berkas draf maksimal 15 MB.',
        ]);

        $docType = $request->input('doc_type', 'MoU');
        $rawParentMou = trim((string)$request->input('parent_mou', ''));

        // Validasi: Jika jenis dokumen adalah MoA / PKS atau IA, dokumen induk wajib dipilih dan harus Aktif Berlaku
        if ($docType !== 'MoU') {
            if (empty($rawParentMou) || $rawParentMou === '-') {
                return redirect()->back()
                    ->withInput()
                    ->with('flash', [
                        'type' => 'danger',
                        'msg' => 'Untuk pengajuan dokumen ' . $docType . ', wajib memilih Dokumen Induk (MoU / MoA) yang berstatus Aktif Berlaku.'
                    ])
                    ->with('error', 'Untuk pengajuan dokumen ' . $docType . ', wajib memilih Dokumen Induk (MoU / MoA)!');
            }

            $parentDoc = Document::where('doc_id', $rawParentMou)
                ->orWhere('doc_number', $rawParentMou)
                ->first();
            if (!$parentDoc) {
                return redirect()->back()
                    ->withInput()
                    ->with('flash', [
                        'type' => 'danger',
                        'msg' => "Dokumen induk ({$rawParentMou}) tidak ditemukan di repositori kerja sama."
                    ]);
            }
            if ($parentDoc->doc_type === 'IA') {
                return redirect()->back()
                    ->withInput()
                    ->with('flash', [
                        'type' => 'danger',
                        'msg' => "Dokumen {$parentDoc->doc_id} bertipe IA (tingkat operasional akhir) sehingga tidak dapat dijadikan induk turunan."
                    ]);
            }
            if (!$parentDoc->hasActiveParentCoverage()) {
                $pStatusLabel = FSMWorkflowEngineService::getStatusLabel($parentDoc->status);
                return redirect()->back()
                    ->withInput()
                    ->with('flash', [
                        'type' => 'danger',
                        'msg' => "Pengajuan turunan ditolak: Dokumen induk {$parentDoc->doc_id} masih berstatus {$pStatusLabel} dan belum Aktif Berlaku. Selesaikan pengesahan dokumen induk terlebih dahulu."
                    ]);
            }
        }

        [$newId, $regId] = $this->generateUniqueDocId();
        $typePrefix = ($docType === 'MoU') ? 'MoU' : (($docType === 'IA') ? 'IA' : 'MoA');
        $partnerName = preg_replace('/\s+/', ' ', trim((string)$request->input('partner_name', 'Mitra Baru'))) ?: 'Mitra Baru';
        $inputDocNumber = trim((string)$request->input('doc_number', ''));
        $inputPartnerDocNumber = trim((string)$request->input('partner_doc_number', ''));

        // Jika nomor pihak tidak diisi, gunakan tanda "-" (jangan mengisi nomor naskah acak/asal-asalan)
        $docNumber = ($inputDocNumber !== '') ? $inputDocNumber : '-';
        $partnerDocNumber = ($inputPartnerDocNumber !== '') ? $inputPartnerDocNumber : '-';

        $parentMou = ($docType === 'MoU' || empty($rawParentMou)) ? '-' : $rawParentMou;
        $activeRole = $this->resolveActiveRole();

        $title = $request->input('title', 'Kerja Sama ' . $docType . ' dengan ' . $partnerName);

        $firstPartySigner = $request->input('first_party_signer');
        $firstPartyPosition = $request->input('first_party_position');
        $secondPartySigner = $request->input('second_party_signer');
        $secondPartyPosition = $request->input('second_party_position');
        $picFirstParty = $request->input('pic_first_party');
        $picSecondParty = $request->input('pic_second_party');
        $startDate = $request->input('start_date') ?: null;
        $endDate = $request->input('end_date') ?: null;
        $nominalValue = $request->input('nominal_value');
        $description = $request->input('description');

        // Normalisasi Masa Berlaku (Tahun) & Tanggal Berakhir Otomatis
        $validityYears = $request->input('validity_years');
        $validity = $request->input('validity');
        if (!empty($validityYears)) {
            $validity = ((int)$validityYears) . ' Tahun';
            if ($startDate && empty($endDate)) {
                try {
                    $endDate = \Carbon\Carbon::parse($startDate)->addYears((int)$validityYears)->format('Y-m-d');
                } catch (\Exception $e) {}
            }
        } elseif (empty($validity)) {
            if ($startDate && $endDate) {
                try {
                    $start = \Carbon\Carbon::parse($startDate);
                    $end = \Carbon\Carbon::parse($endDate);
                    $years = $start->diffInYears($end);
                    if ($years >= 1) {
                        $validity = $years . ' Tahun';
                    } else {
                        $months = $start->diffInMonths($end);
                        $validity = ($months > 0 ? $months : 1) . ' Bulan';
                    }
                } catch (\Exception $e) {
                    $validity = null;
                }
            } else {
                $validity = null;
            }
        }

        // Ruang Lingkup Tridharma / Kemitraan (Multi-select Checkbox)
        $rawScope = $request->input('scope');
        if (is_array($rawScope) && count($rawScope) > 0) {
            $scope = implode(', ', $rawScope);
        } elseif (is_string($rawScope) && trim($rawScope) !== '') {
            $scope = trim($rawScope);
        } else {
            $scope = 'Pendidikan, Penelitian, Pengabdian kepada Masyarakat, Pengembangan SDM';
        }

        // Default Ukuran Kertas Dokumen (A4) dan Ambang Batas Peringatan Dini (H-90)
        $paperSize = $request->input('paper_size', 'A4') ?: 'A4';
        $warningThreshold = 'H-90 Hari (3 Bulan)';

        $doc = DB::transaction(function () use (
            $request, $newId, $regId, $typePrefix, $docType, $partnerName,
            $docNumber, $partnerDocNumber, $parentMou, $activeRole, $title,
            $firstPartySigner, $firstPartyPosition, $secondPartySigner, $secondPartyPosition, $picFirstParty,
            $picSecondParty, $startDate, $endDate, $nominalValue,
            $description, $validity, $scope, $paperSize, $warningThreshold
        ) {
            // Selesaikan/cocokkan mitra ke Master Data terlebih dahulu agar nama & kategori kanonis
            $resolvedPartner = Partner::syncFromDocument(
                $partnerName,
                $request->input('category', 'DUDI / Swasta'),
                $picSecondParty,
                $scope
            );

            $document = Document::create([
                'doc_id' => $newId,
                'reg_id' => $regId,
                'doc_number' => $docNumber,
                'partner_doc_number' => $partnerDocNumber,
                'track' => 'Jalur 1: Kemitraan Bertahap',
                'title' => $title,
                'unit' => $request->input('unit') ?: 'Program Studi Teknik Informatika',
                'created_by' => auth()->id(),
                'first_party_signer' => $firstPartySigner,
                'first_party_position' => $firstPartyPosition,
                'collab_unit' => null,
                'partner_name' => $resolvedPartner->name,
                'partner_category' => $resolvedPartner->category,
                'second_party_signer' => $secondPartySigner,
                'second_party_position' => $secondPartyPosition,
                'pic_first_party' => $picFirstParty,
                'pic_second_party' => $picSecondParty,
                'doc_type' => $docType,
                'paper_size' => $paperSize,
                'parent_mou' => $parentMou ?: '-',
                'scope' => $scope,
                'description' => $description,
                'validity' => $validity,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'nominal_value' => $nominalValue,
                'warning_threshold' => $warningThreshold,
                'status' => 'DRAFT',
                'draft_file' => null,
                'notes' => 'Penyusunan naskah draf awal oleh unit pengusul.',
            ]);

            // Handle Berkas Upload Draf Pengusul (PDF / DOCX)
            if ($request->hasFile('draft_file')) {
                $uploadedDraft = $request->file('draft_file');
                $ext = strtolower($uploadedDraft->getClientOriginalExtension());
                $dest = public_path('uploads/documents');
                if (!file_exists($dest)) {
                    mkdir($dest, 0777, true);
                }
                $filename = 'draf_' . strtolower(str_replace([' ', '/', '-'], '_', $newId)) . '_' . time() . '.' . $ext;
                $uploadedDraft->move($dest, $filename);
                if ($ext === 'docx') {
                    $document->docx_path = 'uploads/documents/' . $filename;
                } else {
                    $document->draft_file = 'uploads/documents/' . $filename;
                }
                $document->save();
            }

            // Handle Lampiran Opsional (Proposal, Rencana Kegiatan, & Dokumen Pendukung)
            if ($request->hasFile('proposal_file')) {
                $this->saveDocumentAttachment($document, $request->file('proposal_file'), 'PROPOSAL', 'Proposal Pengajuan Kerja Sama', $activeRole);
            }
            if ($request->hasFile('rencana_file')) {
                $this->saveDocumentAttachment($document, $request->file('rencana_file'), 'RENCANA_KEGIATAN', 'Rencana Kegiatan / TOR', $activeRole);
            }
            if ($request->hasFile('supporting_files')) {
                foreach ((array) $request->file('supporting_files') as $supFile) {
                    if ($supFile && $supFile->isValid()) {
                        $this->saveDocumentAttachment($document, $supFile, 'DOKUMEN_PENDUKUNG', null, $activeRole);
                    }
                }
            }

            AuditTrail::create([
                'document_id' => $document->id,
                'actor' => 'Unit Pengusul (' . $document->unit . ')',
                'role' => $activeRole,
                'event' => 'CREATE_DRAFT',
                'from_status' => '-',
                'to_status' => 'DRAFT',
                'notes' => 'Penyusunan naskah draf baru ' . $docType . ' bersama ' . $resolvedPartner->name . ($parentMou !== '-' ? ' (Menginduk ke: ' . $parentMou . ')' : '') . '. Berkas draf siap diajukan untuk penelaahan legal.',
                'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
            ]);

            return $document;
        });

        session(['selected_doc_id' => $doc->doc_id]);

        $submitAction = $request->input('submit_action', 'draft');
        if ($submitAction === 'submit_review') {
            $actorTitle = 'Unit Pengusul (' . $doc->unit . ')';
            $this->fsmService->transition(
                $doc,
                'SUBMIT',
                $activeRole,
                $actorTitle,
                'Naskah baru dibuat dan langsung diajukan ke tahap Pemeriksaan Legal.'
            );

            $this->createNotification(
                $doc,
                'Pengajuan Draf Baru ke Pemeriksaan',
                "Naskah {$doc->doc_type} baru ({$doc->doc_id}) bersama mitra {$doc->partner_name} berhasil dibuat oleh {$doc->unit} dan langsung diajukan ke Pemeriksaan Legal.",
                'info',
                'bi-send-fill'
            );

            $targetSubAfterSubmit = in_array($activeRole, ['MASTER', 'ADMIN'], true) ? 'tindak_lanjut' : 'kerja_sama';
            return redirect()->route('simkerma.index', ['menu' => 4, 'sub' => $targetSubAfterSubmit, 'doc' => $doc->doc_id])
                ->with('flash', [
                    'type' => 'success',
                    'msg' => 'Dokumen ' . $docType . ' baru ' . $doc->doc_id . ' berhasil dibuat dan langsung diajukan ke tahap Pemeriksaan Legal.'
                ]);
        }

        $this->createNotification(
            $doc,
            'Pengajuan Dokumen Baru',
            "Draf {$doc->doc_type} baru ({$doc->doc_id}) bersama mitra {$doc->partner_name} berhasil dibuat oleh {$doc->unit}.",
            'info',
            'bi-file-earmark-plus'
        );

        return redirect()->route('simkerma.index', ['menu' => 4, 'sub' => 'tindak_lanjut', 'doc' => $doc->doc_id])
            ->with('flash', [
                'type' => 'success',
                'msg' => 'Dokumen ' . $docType . ' baru ' . $doc->doc_id . ' berhasil disimpan sebagai Draf Usulan di Tindak Lanjut. Klik tombol "Ajukan" / "Proses" bila naskah sudah siap dikirim ke Pemeriksaan Legal.'
            ]);
    }

    /**
     * Simpan Pengajuan Baru Dokumen Lampau (Legacy / Jalur Terpadu Historis)
     */
    public function storeJalur2(Request $request)
    {
        if ($resp = $this->requireAdminOrMaster(4, 'mencatat dokumen kerja sama lampau')) {
            return $resp;
        }
        $request->validate([
            'partner_name' => 'required|string|max:255',
            'signed_file' => 'nullable|file|mimes:pdf|max:15360',
            'draft_file' => 'nullable|file|mimes:pdf,docx|max:15360',
        ], [
            'partner_name.required' => 'Nama mitra kerja sama lampau wajib diisi.',
            'signed_file.mimes' => 'Format berkas scan naskah asli harus berupa PDF (.pdf).',
            'signed_file.max' => 'Ukuran berkas scan naskah asli maksimal 15 MB.',
            'draft_file.mimes' => 'Format berkas draf harus berupa PDF (.pdf) atau Word (.docx).',
            'draft_file.max' => 'Ukuran berkas draf maksimal 15 MB.',
        ]);

        [$newId, $regId] = $this->generateUniqueDocId();
        $partnerName = preg_replace('/\s+/', ' ', trim((string)$request->input('partner_name', 'Mitra Kerja Sama Lampau'))) ?: 'Mitra Kerja Sama Lampau';
        $rawPartnerDocNumber = trim((string)$request->input('partner_doc_number', ''));
        $partnerDocNumber = ($rawPartnerDocNumber !== '') ? $rawPartnerDocNumber : '-';
        $unitMain = $request->input('unit_main', 'Fakultas Ilmu Komputer');
        $unitCollab = $request->input('unit_collab', 'Fakultas Ekonomi dan Bisnis');
        $topic = $request->input('topic', 'Pelaksanaan Program Kerja Sama');
        $duration = $request->input('duration', '1 Tahun');
        $activeRole = session('active_role', 'MASTER');

        $title = $request->input('title', 'Dokumen Lampau: ' . $topic);
        $firstPartySigner = $request->input('first_party_signer');
        $firstPartyPosition = $request->input('first_party_position');
        $secondPartySigner = $request->input('second_party_signer');
        $secondPartyPosition = $request->input('second_party_position');
        $picFirstParty = $request->input('pic_first_party');
        $picSecondParty = $request->input('pic_second_party');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $nominalValue = $request->input('nominal_value');
        $description = $request->input('description');

        $doc = DB::transaction(function () use (
            $request, $newId, $regId, $partnerName, $partnerDocNumber,
            $unitMain, $unitCollab, $topic, $duration, $activeRole,
            $title, $firstPartySigner, $firstPartyPosition, $secondPartySigner, $secondPartyPosition, $picFirstParty,
            $picSecondParty, $startDate, $endDate, $nominalValue, $description
        ) {
            do {
                $docNumber = sprintf('%03d/UNIPAR/IA/X/2026', rand(360, 499));
            } while (Document::where('doc_number', $docNumber)->exists());

            $resolvedPartner = Partner::syncFromDocument(
                $partnerName,
                $request->input('category', 'DUDI / Swasta'),
                $picSecondParty,
                $topic
            );

            $document = Document::create([
                'doc_id' => $newId,
                'reg_id' => $regId,
                'doc_number' => $docNumber,
                'partner_doc_number' => $partnerDocNumber,
                'track' => 'Dokumen Lampau (Legacy)',
                'is_legacy' => true,
                'title' => $title,
                'unit' => $unitMain,
                'first_party_signer' => $firstPartySigner,
                'first_party_position' => $firstPartyPosition,
                'collab_unit' => $unitCollab,
                'partner_name' => $resolvedPartner->name,
                'partner_category' => $resolvedPartner->category,
                'second_party_signer' => $secondPartySigner,
                'second_party_position' => $secondPartyPosition,
                'pic_first_party' => $picFirstParty,
                'pic_second_party' => $picSecondParty,
                'doc_type' => $request->input('doc_type', 'IA'),
                'paper_size' => $request->input('paper_size') ?: 'A4',
                'parent_mou' => '-',
                'scope' => $topic,
                'description' => $description,
                'students_data' => $request->input('students_data') ?: 'Mahasiswa UNIPAR',
                'validity' => ($duration ?: '1 Tahun'),
                'start_date' => $startDate ?: null,
                'end_date' => $endDate ?: null,
                'nominal_value' => $nominalValue,
                'warning_threshold' => $request->input('warning_threshold') ?: 'H-90 Hari (3 Bulan)',
                'status' => 'DRAFT',
                'draft_file' => 'legacy_' . strtolower(str_replace(' ', '_', $newId)) . '.pdf',
                'notes' => 'Pencatatan berkas dokumen lampau (legacy) oleh unit pengusul.',
            ]);

            // Handle Berkas Upload Draf Pengusul (PDF / DOCX)
            if ($request->hasFile('draft_file')) {
                $uploadedDraft = $request->file('draft_file');
                $ext = strtolower($uploadedDraft->getClientOriginalExtension());
                $dest = public_path('uploads/documents');
                if (!file_exists($dest)) {
                    mkdir($dest, 0777, true);
                }
                $filename = 'draf_' . strtolower(str_replace([' ', '/', '-'], '_', $newId)) . '_' . time() . '.' . $ext;
                $uploadedDraft->move($dest, $filename);
                if ($ext === 'docx') {
                    $document->docx_path = 'uploads/documents/' . $filename;
                } else {
                    $document->draft_file = 'uploads/documents/' . $filename;
                }
                $document->save();
            }

            // Handle Lampiran Opsional (Proposal, Rencana Kegiatan, & Dokumen Pendukung)
            if ($request->hasFile('proposal_file')) {
                $this->saveDocumentAttachment($document, $request->file('proposal_file'), 'PROPOSAL', 'Proposal Pengajuan Kerja Sama', $activeRole);
            }
            if ($request->hasFile('rencana_file')) {
                $this->saveDocumentAttachment($document, $request->file('rencana_file'), 'RENCANA_KEGIATAN', 'Rencana Kegiatan / TOR', $activeRole);
            }
            if ($request->hasFile('supporting_files')) {
                foreach ((array) $request->file('supporting_files') as $supFile) {
                    if ($supFile && $supFile->isValid()) {
                        $this->saveDocumentAttachment($document, $supFile, 'DOKUMEN_PENDUKUNG', null, $activeRole);
                    }
                }
            }

            AuditTrail::create([
                'document_id' => $document->id,
                'actor' => 'Unit Pengusul Utama (' . $unitMain . ')',
                'role' => $activeRole,
                'event' => 'CREATE_DRAFT',
                'from_status' => '-',
                'to_status' => 'DRAFT',
                'notes' => 'Penyusunan dokumen lampau (legacy) bersama ' . $resolvedPartner->name . '. QR Code registrasi resmi diterbitkan dalam status DRAFT.',
                'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
            ]);

            return $document;
        });

        session(['selected_doc_id' => $doc->doc_id]);

        return redirect()->route('simkerma.index', ['menu' => 4, 'doc' => $doc->doc_id])
            ->with('flash', [
                'type' => 'success',
                'msg' => 'Dokumen lama ' . $doc->doc_id . ' berhasil dicatat sebagai Draf Usulan dengan QR Code registrasi aktif.'
            ]);
    }

    /**
     * Eksekusi Transisi Status FSM Formal
     */
    public function transition(Request $request)
    {
        $request->validate([
            'signed_scan_file' => 'nullable|file|mimes:pdf|max:15360',
            'draft_file' => 'nullable|file|mimes:pdf,docx|max:15360',
            'draft_docx_file' => 'nullable|file|mimes:docx|max:15360',
        ], [
            'signed_scan_file.mimes' => 'Format naskah fisik hasil scan harus berupa PDF (.pdf).',
            'signed_scan_file.max' => 'Ukuran berkas scan fisik maksimal 15 MB.',
            'draft_file.mimes' => 'Format berkas draf harus berupa PDF (.pdf) atau Word (.docx).',
            'draft_file.max' => 'Ukuran berkas draf maksimal 15 MB.',
            'draft_docx_file.mimes' => 'Format draf naskah harus berupa DOCX (.docx).',
            'draft_docx_file.max' => 'Ukuran berkas DOCX maksimal 15 MB.',
        ]);

        $docId = $request->input('doc_id');
        $event = $request->input('event');
        $rawNotes = trim((string) $request->input('notes', ''));
        $notes = $rawNotes !== '' ? $rawNotes : 'Keputusan persetujuan diproses oleh pejabat berwenang';
        $activeRole = $this->resolveActiveRole();

        $document = Document::where('doc_id', $docId)->orWhere('id', $docId)->firstOrFail();

        if ($activeRole === 'UNIT' && auth()->check() && !$document->belongsToUnitUser(auth()->user())) {
            $errSub4 = in_array($request->input('sub'), ['tindak_lanjut', 'kerja_sama'], true) ? $request->input('sub') : 'kerja_sama';
            return redirect()->route('simkerma.index', ['menu' => 4, 'sub' => $errSub4, 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => "Akses ditolak: Dokumen {$document->doc_id} berasal dari unit pengusul '{$document->unit}'. Hanya Unit Pengusul pemilik naskah atau Administrator yang berwenang mengajukan adendum, reaktivasi, atau perubahan siklus dokumen ini."
                ]);
        }

        if ($event === 'RETURN_TO_DRAFT') {
            $request->validate([
                'notes' => 'required|string|min:10|max:500',
            ], [
                'notes.required' => 'Alasan pengembalian atau poin revisi wajib diisi agar Unit Pengusul mengetahui bagian yang perlu diperbaiki.',
                'notes.min' => 'Tuliskan catatan revisi minimal 10 karakter agar jelas bagi Unit Pengusul.',
                'notes.max' => 'Catatan revisi maksimal 500 karakter.',
            ]);
            $notes = trim((string) $request->input('notes'));
        }

        if ($event === 'ACTIVATE') {
            $request->validate([
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'date_signed' => 'nullable|date',
            ], [
                'start_date.date' => 'Format Tanggal Mulai tidak valid.',
                'end_date.date' => 'Format Tanggal Berakhir tidak valid.',
                'end_date.after_or_equal' => 'Tanggal Berakhir tidak boleh lebih awal dari Tanggal Mulai berlaku.',
                'date_signed.date' => 'Format Tanggal Penandatanganan tidak valid.',
            ]);
        }

        if ($event === 'RENEW' && $request->has('enforce_addendum_reason')) {
            $request->validate([
                'notes' => 'required|string|min:5|max:500',
                'addendum_type' => 'nullable|string|max:120',
                'addendum_duration' => 'nullable|in:keep,1,2,3,5,custom_date',
                'proposed_end_date' => 'nullable|date',
                'addendum_aspects' => 'nullable|array',
                'addendum_aspects.*' => 'string|max:80',
            ], [
                'notes.required' => 'Alasan dan ringkasan poin perubahan adendum wajib diisi.',
                'notes.min' => 'Alasan dan ringkasan poin perubahan adendum minimal 5 karakter.',
                'proposed_end_date.date' => 'Format tanggal berakhir usulan tidak valid.',
            ]);
            $addendumTypeIn = trim((string) $request->input('addendum_type', ''));
            $addendumDurIn = trim((string) $request->input('addendum_duration', ''));
            if (in_array($addendumTypeIn, ['Perpanjangan Masa Berlaku', 'Perpanjangan & Perubahan Klausul'], true) && $addendumDurIn === 'keep') {
                $errSub4 = in_array($request->input('sub'), ['tindak_lanjut', 'kerja_sama'], true) ? $request->input('sub') : 'kerja_sama';
                return redirect()->route('simkerma.index', ['menu' => 4, 'sub' => $errSub4, 'doc' => $document->doc_id, 'open_modal' => $document->doc_id, 'intent' => 'renew'])
                    ->with('flash', [
                        'type' => 'danger',
                        'msg' => "Validasi Adendum: Jenis '{$addendumTypeIn}' memerlukan pilihan perpanjangan durasi atau tanggal berakhir baru (tidak dapat menggunakan opsi 'Tetap')."
                    ]);
            }
            $notes = trim((string) $request->input('notes'));
        }

        $actorTitle = match ($activeRole) {
            'LEGAL' => 'Tim Telaah Legal',
            'LEADER' => 'Pimpinan Rektorat',
            'SYSTEM' => 'Scheduler Otomasi',
            'MASTER' => 'Role Master (Super Admin)',
            'ADMIN' => 'Administrator SIMKERMA',
            default => 'Unit Pengusul (' . $document->unit . ')',
        };

        try {
            $oldStatus = $document->status;
            $additionalData = [];

            if ($event === 'RENEW') {
                $additionalData['old_draft_file'] = $document->draft_file;
                $additionalData['old_docx_path'] = $document->docx_path;
                if ($request->filled('addendum_type')) {
                    $additionalData['addendum_type'] = trim((string) $request->input('addendum_type'));
                }
                $allowedAspects = [
                    'Masa Berlaku',
                    'Ruang Lingkup / Kegiatan',
                    'Pejabat Penandatangan / PIC',
                    'Nilai / Pendanaan',
                    'Pasal / Ketentuan Lainnya',
                ];
                $rawAspects = array_values(array_intersect(
                    $allowedAspects,
                    array_map('strval', (array) $request->input('addendum_aspects', []))
                ));
                if (!empty($rawAspects)) {
                    $additionalData['addendum_aspects'] = $rawAspects;
                    $aspectsTag = implode(', ', $rawAspects);
                    if (!str_contains($notes, 'Aspek diubah:')) {
                        $notes .= ' [Aspek diubah: ' . $aspectsTag . ']';
                    }
                }
            }
            
            // Catat nomor Pihak I jika diperbarui
            if ($request->filled('doc_number')) {
                $additionalData['doc_number'] = $request->input('doc_number');
            }
            
            // Catat nomor Pihak II (Mitra)
            if ($request->filled('partner_doc_number')) {
                $additionalData['partner_doc_number'] = $request->input('partner_doc_number');
            }

            // Catat masa berlaku terstruktur saat RENEW atau aktivasi
            if ($event === 'RENEW' && $request->filled('addendum_duration')) {
                $durOpt = $request->input('addendum_duration');
                if ($durOpt === 'keep') {
                    if ($document->end_date) {
                        $additionalData['proposed_end_date'] = $document->end_date->format('Y-m-d');
                    }
                } elseif (in_array($durOpt, ['1', '2', '3', '5'], true)) {
                    $yrs = (int) $durOpt;
                    $baseEnd = ($document->end_date && $document->end_date->isFuture()) ? $document->end_date : now();
                    $additionalData['duration_years'] = $yrs;
                    $additionalData['validity'] = "{$yrs} Tahun (Perpanjangan Adendum)";
                    $additionalData['proposed_end_date'] = $baseEnd->copy()->addYears($yrs)->format('Y-m-d');
                } elseif ($durOpt === 'custom_date' && $request->filled('proposed_end_date')) {
                    $pEnd = \Carbon\Carbon::parse($request->input('proposed_end_date'));
                    $additionalData['proposed_end_date'] = $pEnd->format('Y-m-d');
                    $additionalData['validity'] = 'Berlaku s.d. ' . $pEnd->translatedFormat('d M Y');
                }
            } elseif ($request->filled('new_validity')) {
                $additionalData['validity'] = $request->input('new_validity');
            } elseif ($request->filled('validity')) {
                $additionalData['validity'] = $request->input('validity');
            }
            if ($request->filled('start_date')) {
                $additionalData['start_date'] = $request->input('start_date');
            }
            if ($request->filled('end_date')) {
                $additionalData['end_date'] = $request->input('end_date');
            } elseif ($request->filled('start_date') && ($request->filled('validity') || $request->filled('new_validity'))) {
                $vVal = $request->input('validity') ?: $request->input('new_validity');
                $calcEnd = FSMWorkflowEngineService::calculateEndDateFromValidity($request->input('start_date'), (string) $vVal);
                if ($calcEnd) {
                    $additionalData['end_date'] = $calcEnd;
                }
            }
            if ($request->filled('date_signed')) {
                $additionalData['date_signed'] = $request->input('date_signed');
            }

            // Handle Berkas Upload Dokumen (PDF)
            if ($request->hasFile('signed_scan_file')) {
                $uploaded = $request->file('signed_scan_file');
                $dest = public_path('uploads/documents');
                if (!file_exists($dest)) {
                    mkdir($dest, 0777, true);
                }
                $filename = 'naskah_' . strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id)) . '_' . time() . '.' . $uploaded->getClientOriginalExtension();
                $uploaded->move($dest, $filename);
                $additionalData['signed_file'] = 'uploads/documents/' . $filename;
            }

            // Handle Berkas Upload Draf (PDF/DOCX) pada Inisiasi Adendum / Reaktivasi (RENEW)
            if ($event === 'RENEW' && $request->hasFile('draft_file')) {
                $uploadedDraft = $request->file('draft_file');
                $ext = strtolower($uploadedDraft->getClientOriginalExtension());
                $dest = public_path('uploads/documents');
                if (!file_exists($dest)) {
                    mkdir($dest, 0777, true);
                }
                $filename = 'draf_adendum_' . strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id)) . '_' . time() . '.' . $ext;
                $uploadedDraft->move($dest, $filename);
                if ($ext === 'docx') {
                    $document->docx_path = 'uploads/documents/' . $filename;
                } else {
                    $document->draft_file = 'uploads/documents/' . $filename;
                }
                $document->save();
            }

            // Pengolahan khusus untuk event VERIFY (Persetujuan Pemeriksaan Kelengkapan & Kejelasan)
            if ($event === 'VERIFY') {
                $customNotes = trim((string)$request->input('notes', ''));
                if ($customNotes !== '' && $customNotes !== 'Keputusan persetujuan diproses oleh pejabat berwenang' && $customNotes !== 'Disposisi keputusan FSM dieksekusi oleh pejabat berwenang') {
                    $notes = $customNotes;
                } else {
                    $notes = 'Data pengajuan dan kelengkapan berkas kerja sama telah diperiksa serta dinyatakan jelas dan lengkap; siap dicetak untuk penandatanganan fisik.';
                }
            }

            // Pengolahan khusus untuk event ACTIVATE (Pengesahan Fisik & Pengaktifan Naskah)
            if ($event === 'ACTIVATE') {
                $hasSigned = $request->has('physical_signed');
                $hasStamp = $request->has('physical_stamp_meterai');

                $physicalItems = [];
                $physicalItems[] = 'TTD Basah: ' . ($hasSigned ? '✓ Lengkap' : '-');
                $physicalItems[] = 'Meterai & Stempel: ' . ($hasStamp ? '✓ Sah Bermeterai' : '-');
                $physSummary = '[Legalitas Fisik: ' . implode(', ', $physicalItems) . ']';

                $customNotes = trim((string)$request->input('notes', ''));
                if ($customNotes !== '' && $customNotes !== 'Keputusan persetujuan diproses oleh pejabat berwenang' && $customNotes !== 'Disposisi keputusan FSM dieksekusi oleh pejabat berwenang') {
                    $notes = $physSummary . ' ' . $customNotes;
                } else {
                    $partnerNum = !empty($additionalData['partner_doc_number']) ? $additionalData['partner_doc_number'] : $document->partner_doc_number;
                    $notes = $physSummary . ' Naskah sah bertanda tangan basah & bermeterai aktif. Nomor Pihak I (UNIPAR): ' . ($document->doc_number ?: $document->doc_id) . (!empty($partnerNum) ? ', Nomor Pihak II (Mitra): ' . $partnerNum : '');
                }
            }

            $this->fsmService->transition($document, $event, $activeRole, $actorTitle, $notes, $additionalData);

            // Jika transisi SUBMIT (Pengajuan Draf ke Meja Pemeriksaan REVIEW Pimpinan):
            // Simpan berkas draf (PDF/DOCX) yang diunggah pengusul apa adanya sesuai format asli.
            $stampSuccessMsg = '';
            if ($event === 'SUBMIT') {
                $uploadedFile = $request->file('draft_file') ?: $request->file('draft_docx_file');
                if ($uploadedFile) {
                    $ext = strtolower($uploadedFile->getClientOriginalExtension());
                    $dest = public_path('uploads/documents');
                    if (!file_exists($dest)) {
                        mkdir($dest, 0777, true);
                    }
                    $filename = 'draf_' . strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id)) . '_' . time() . '.' . $ext;
                    $uploadedFile->move($dest, $filename);
                    if ($ext === 'docx') {
                        $document->docx_path = 'uploads/documents/' . $filename;
                    } else {
                        $document->draft_file = 'uploads/documents/' . $filename;
                    }
                    $document->save();
                    $stampSuccessMsg = ' Berkas draf naskah terbaru telah disimpan apa adanya dan siap ditelaah pimpinan.';
                }
            }

            // Kirim notifikasi sistem in-app
            $notifTitle = match($event) {
                'SUBMIT' => 'Pengajuan Draf ke Pemeriksaan',
                'VERIFY' => 'Draf Disetujui Pimpinan / Legal',
                'RETURN_TO_DRAFT' => 'Draf Dikembalikan untuk Revisi',
                'ACTIVATE' => 'Pengesahan Naskah Aktif Sah',
                'CANCEL' => 'Pengusulan Naskah Dibatalkan',
                'RENEW' => 'Inisiasi Perpanjangan Adendum',
                default => 'Pembaruan Status Dokumen'
            };
            $notifType = match($event) {
                'VERIFY', 'ACTIVATE' => 'success',
                'RETURN_TO_DRAFT' => 'warning',
                'CANCEL' => 'danger',
                default => 'primary'
            };
            $notifIcon = match($event) {
                'SUBMIT' => 'bi-send-fill',
                'VERIFY' => 'bi-patch-check-fill',
                'RETURN_TO_DRAFT' => 'bi-arrow-return-left',
                'ACTIVATE' => 'bi-check-circle-fill',
                'CANCEL' => 'bi-x-octagon-fill',
                'RENEW' => 'bi-arrow-repeat',
                default => 'bi-bell-fill'
            };
            $notifMsg = "Naskah {$document->doc_id} ({$document->partner_name}) beralih status: {$oldStatus} → {$document->status} oleh {$actorTitle}.";
            if ($event === 'RETURN_TO_DRAFT' && $request->filled('notes')) {
                $notifMsg .= " Catatan revisi: " . Str::limit($request->input('notes'), 120);
            }
            $this->createNotification($document, $notifTitle, $notifMsg, $notifType, $notifIcon);

            $targetSub4 = match($event) {
                'SUBMIT' => in_array($activeRole, ['MASTER', 'ADMIN'], true) ? 'tindak_lanjut' : 'kerja_sama',
                'ACTIVATE' => 'kerja_sama',
                default => 'tindak_lanjut',
            };
            $routeParams = ['menu' => 4, 'sub' => $targetSub4, 'doc' => $document->doc_id];
            if ($event === 'RENEW') {
                $routeParams['pin_doc'] = $document->doc_id;
            }
            if ($request->filled('redirect_view')) {
                $rv = $request->input('redirect_view');
                $routeParams['view'] = $rv;
                if ($rv === 'detail') {
                    $routeParams['menu'] = 3;
                    unset($routeParams['sub']);
                }
            }

            $oldLabel = FSMWorkflowEngineService::getStatusLabel($oldStatus);
            $newLabel = FSMWorkflowEngineService::getStatusLabel($document->status);

            return redirect()->route('simkerma.index', $routeParams)
                ->with('flash', [
                    'type' => 'success',
                    'msg' => "Status dokumen {$document->doc_id} berhasil diperbarui dari {$oldLabel} menjadi {$newLabel}.{$stampSuccessMsg}"
                ]);
        } catch (IllegalTransitionException $e) {
            $errSub4 = in_array($request->input('sub'), ['tindak_lanjut', 'kerja_sama'], true) ? $request->input('sub') : 'tindak_lanjut';
            $errParams = ['menu' => 4, 'sub' => $errSub4, 'doc' => $document->doc_id, 'open_modal' => $document->doc_id];
            if ($request->filled('redirect_view')) {
                $rv = $request->input('redirect_view');
                $errParams['view'] = $rv;
                if ($rv === 'detail') {
                    $errParams['menu'] = 3;
                    unset($errParams['open_modal']);
                }
            }
            return redirect()->route('simkerma.index', $errParams)
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => $e->getMessage()
                ]);
        }
    }

    /**
     * Reset Status Dokumen ke DRAFT (Khusus Role Master & Administrator)
     */
    public function resetDraft(Request $request)
    {
        $activeRole = session('active_role', auth()->check() ? auth()->user()->role : 'GUEST');
        if (!in_array($activeRole, ['MASTER', 'ADMIN'])) {
            return redirect()->route('simkerma.index', ['menu' => 4])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Fitur atur ulang dokumen ke Draf Usulan hanya dapat dilakukan oleh Administrator.'
                ]);
        }

        $docId = $request->input('doc_id');
        $document = Document::where('doc_id', $docId)->orWhere('id', $docId)->firstOrFail();

        $prevStatus = $document->status;
        $document->status = 'DRAFT';
        $document->signed_file = null;
        $document->date_signed = null;
        $document->date_approved = null;
        $document->save();

        AuditTrail::create([
            'document_id' => $document->id,
            'actor' => 'Pejabat Berwenang (' . $activeRole . ')',
            'role' => $activeRole,
            'event' => 'RESET_TO_DRAFT',
            'from_status' => $prevStatus,
            'to_status' => 'DRAFT',
            'notes' => 'Pengaturan ulang status dokumen kembali ke Draf Usulan dari awal.',
            'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
        ]);

        return redirect()->route('simkerma.index', ['menu' => 4, 'doc' => $document->doc_id])
            ->with('flash', [
                'type' => 'warning',
                'msg' => "Status dokumen {$document->doc_id} berhasil dikembalikan ke tahap Draf Usulan."
            ]);
    }

    /**
     * Hapus Naskah Dokumen (Role MASTER diizinkan menghapus pada semua status)
     */
    public function deleteDraft(Request $request)
    {
        $docId = $request->input('doc_id');
        $document = Document::where('doc_id', $docId)->orWhere('id', $docId)->firstOrFail();
        $activeRole = $this->resolveActiveRole();

        // Aturan Integritas FSM: DRAFT murni boleh dihapus oleh pengusul/pemilik,
        // namun dokumen dalam siklus Adendum atau yang sudah melewati DRAFT hanya bisa dihapus ADMIN/MASTER.
        if (!in_array($activeRole, ['MASTER', 'ADMIN', 'UNIT'], true)) {
            return redirect()->route('simkerma.index', ['menu' => 4, 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => "Penghapusan ditolak: Peran aktif tidak berwenang menghapus naskah dokumen {$document->doc_id}."
                ]);
        }

        if ($activeRole === 'UNIT' && auth()->check() && !$document->belongsToUnitUser(auth()->user())) {
            return redirect()->route('simkerma.index', ['menu' => 4, 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => "Penghapusan ditolak: Hanya Unit Pengusul pemilik naskah ({$document->unit}) atau Administrator yang dapat menghapus draf ini."
                ]);
        }
        if ($document->isInAddendumCycle() && $activeRole !== 'MASTER' && $activeRole !== 'ADMIN') {
            return redirect()->route('simkerma.index', ['menu' => 4, 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => "Penghapusan ditolak: Dokumen {$document->doc_id} sedang dalam siklus Adendum dari kontrak aktif. Gunakan tombol \"Batalkan Adendum (Pulihkan ke Aktif)\" di jendela proses jika ingin membatalkan adendum."
                ]);
        }

        if ($document->status !== 'DRAFT' && $activeRole !== 'MASTER' && $activeRole !== 'ADMIN') {
            $statusLabel = FSMWorkflowEngineService::getStatusLabel($document->status);
            return redirect()->route('simkerma.index', ['menu' => 4, 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => "Penghapusan ditolak: Dokumen {$document->doc_id} saat ini berstatus {$statusLabel}. Sesuai tata kelola dokumen, naskah yang sudah melewati tahap Draf Usulan hanya dapat dihapus oleh Administrator."
                ]);
        }

        $deletedDocId = $document->doc_id;
        $partnerName = $document->partner_name;
        $statusBeforeDelete = $document->status;

        // Bersihkan data terkait dalam transaksi aman
        DB::transaction(function () use ($document) {
            // Hapus file draft fisik jika ada
            // Catatan: draft_file/signed_file/docx_path disimpan sebagai 'uploads/documents/xxx.pdf'
            // atau hanya 'xxx.pdf', jadi perlu penanganan kedua kasus
            $filesToDelete = [$document->draft_file, $document->signed_file, $document->docx_path];
            foreach ($filesToDelete as $filePath) {
                if (!$filePath) continue;
                // Jika path sudah mengandung 'uploads/documents/', gunakan langsung
                if (str_starts_with($filePath, 'uploads/')) {
                    $fullPath = public_path($filePath);
                } else {
                    $fullPath = public_path('uploads/documents/' . $filePath);
                }
                if (file_exists($fullPath)) {
                    @unlink($fullPath);
                }
            }
            // Hapus aktivitas terkait jika ada
            if (method_exists($document, 'activities')) {
                $document->activities()->delete();
            }
            // Hapus audit trails terkait
            $document->auditTrails()->delete();
            // Hapus dokumen dari basis data
            $document->delete();
        });

        // Hapus session selected_doc_id jika dokumen ini sedang dipilih
        if (session('selected_doc_id') === $deletedDocId) {
            session()->forget('selected_doc_id');
        }

        $successMsg = ($statusBeforeDelete === 'DRAFT')
            ? "Draf dokumen {$deletedDocId} bersama mitra {$partnerName} berhasil dihapus permanen dari sistem."
            : "Dokumen {$deletedDocId} (" . FSMWorkflowEngineService::getStatusLabel($statusBeforeDelete) . ") bersama mitra {$partnerName} berhasil dihapus oleh Administrator.";

        return redirect()->route('simkerma.index', ['menu' => 4])
            ->with('flash', [
                'type' => 'success',
                'msg' => $successMsg
            ]);
    }

    /**
     * Hapus Semua Pengajuan dan Persetujuan Dokumen Kerja Sama (Fitur Mode Pengembangan - Khusus MASTER)
     */
    public function resetAllDocuments(Request $request)
    {
        $activeRole = session('active_role', auth()->check() ? auth()->user()->role : 'GUEST');
        if (!in_array($activeRole, ['MASTER', 'ADMIN'])) {
            return redirect()->route('simkerma.index', ['menu' => 4])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Fitur pembersihan semua dokumen hanya dapat dilakukan oleh Administrator.'
                ]);
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Activity::truncate();
        AuditTrail::truncate();
        Document::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // Bersihkan berkas fisik yang pernah diunggah/dibuat di public/uploads/documents (kecuali .gitkeep)
        $docDir = public_path('uploads/documents');
        if (is_dir($docDir)) {
            $files = glob($docDir . '/*');
            foreach ($files as $file) {
                if (is_file($file) && basename($file) !== '.gitkeep') {
                    @unlink($file);
                }
            }
        }

        session()->forget('selected_doc_id');

        return redirect()->route('simkerma.index', ['menu' => 4])
            ->with('flash', [
                'type' => 'success',
                'msg' => 'Semua data pengajuan dan persetujuan kerja sama beserta log jejak audit berhasil dibersihkan (Mode Pengembangan).'
            ]);
    }

    /**
     * Halaman Verifikasi Publik QR Code
     */
    public function verify(Request $request, $reg_id = null)
    {
        $reg = $reg_id ?: $request->query('reg');
        $document = Document::with('auditTrails')
            ->where('reg_id', $reg)
            ->orWhere('doc_id', $reg)
            ->first();

        // Cari turunan jika dokumen ini adalah induk
        $childDerivatives = collect();
        if ($document) {
            $curNum = $document->doc_number;
            $curId = $document->doc_id;
            $childDerivatives = Document::where('id', '!=', $document->id)
                ->where(function ($q) use ($curNum, $curId) {
                    $q->where('parent_mou', $curNum)
                      ->orWhere('parent_mou', $curId);
                })->get();
        }

        return view('simkerma.verify', compact('document', 'childDerivatives', 'reg'));
    }

    /**
     * Unduh Gambar QR Code Verifikasi Publik (.png) untuk Penggunaan Manual
     */
    public function downloadQrPng(string $reg_id)
    {
        $document = Document::where('reg_id', $reg_id)
            ->orWhere('doc_id', $reg_id)
            ->firstOrFail();

        $regId = $document->reg_id ?: ('REG-' . $document->doc_id);
        $cleanRegId = preg_replace('/[^A-Za-z0-9_\-]/', '_', $regId);
        $verifyUrl = route('simkerma.verify', ['reg_id' => $regId]);
        $pngBinary = $this->docxStampService->generateQrCodePng($verifyUrl, 420, $regId);

        return response($pngBinary, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="QR_Verifikasi_' . $cleanRegId . '.png"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Pencatatan Realisasi Kegiatan Pelaksanaan Kerja Sama (Menu 5 & Tab Pelaksanaan Menu 3)
     */
    public function storeActivity(Request $request)
    {
        $request->validate([
            'document_id' => 'required|exists:documents,id',
            'activity_name' => 'required|string|max:255',
            'activity_category' => 'nullable|string|max:120',
            'pic_unit' => 'nullable|string|max:191',
            'schedule_start' => 'nullable|date',
            'schedule_end' => 'nullable|date|after_or_equal:schedule_start',
            'execution_status' => 'required|in:BELUM_DIMULAI,SEDANG_BERJALAN,SELESAI,TERTUNDA',
            'evidence_file_upload' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:15360',
            'evidence_photos_upload' => 'nullable',
            'evidence_photos_upload.*' => 'file|mimes:jpg,jpeg,png,gif,webp,pdf,zip|max:15360',
            'evidence_uploads' => 'nullable|array',
            'evidence_uploads.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif,webp,zip|max:15360',
            'evidence_category' => 'nullable|in:LAPORAN,FOTO,SERTIFIKAT,PUBLIKASI,LAINNYA',
        ], [
            'schedule_end.after_or_equal' => 'Jadwal selesai tidak boleh lebih awal dari jadwal mulai.',
        ]);

        $document = Document::findOrFail($request->input('document_id'));
        $activeRole = $this->resolveActiveRole();

        if (!in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return redirect()->back()->with('flash', [
                'type' => 'danger',
                'msg' => 'Akses dibatasi: Hanya Admin (Master) yang dapat mencatat kegiatan pelaksanaan.'
            ]);
        }

        if ($document->status === 'CANCELLED') {
            return redirect()->back()->with('flash', [
                'type' => 'danger',
                'msg' => "Penolakan sistem: Dokumen {$document->doc_id} berstatus Dibatalkan dan tidak dapat menerima catatan kegiatan baru."
            ]);
        }

        $activity = new Activity([
            'document_id' => $document->id,
            'activity_name' => trim((string) $request->input('activity_name')),
            'activity_category' => $request->input('activity_category') ?: null,
            'pic_unit' => trim((string) $request->input('pic_unit')) ?: $document->unit,
            'schedule_start' => $request->input('schedule_start') ?: now()->format('Y-m-d'),
            'schedule_end' => $request->input('schedule_end') ?: null,
            'target_qty' => $request->input('target_qty'),
            'realized_qty' => $request->input('realized_qty'),
            'parties_involved' => $request->input('parties_involved') ?: '-',
            'outputs' => $request->input('outputs') ?: '-',
            'budget_info' => $request->input('budget_info') ?: '-',
            'evidence_file' => null,
            'evidence_photos' => null,
            'execution_status' => $request->input('execution_status', 'SEDANG_BERJALAN'),
            'notes' => $request->input('notes'),
        ]);

        $activity->save();
        $this->handleActivityEvidenceUploads($request, $document, $activity, $activeRole);
        $activity->save();

        AuditTrail::create([
            'document_id' => $document->id,
            'actor' => 'Bidang Kerja Sama (' . $activeRole . ')',
            'role' => $activeRole,
            'event' => 'RECORD_ACTIVITY',
            'from_status' => $document->status,
            'to_status' => $document->status,
            'notes' => 'Pencatatan realisasi kegiatan pelaksanaan: ' . $activity->activity_name . ' (' . $activity->execution_status . ').',
            'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
        ]);

        if ($request->boolean('redirect_to_detail')) {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'act'])
                ->with('flash', [
                    'type' => 'success',
                    'msg' => "Kegiatan '{$activity->activity_name}' berhasil dicatat pada naskah {$document->doc_id} ({$document->partner_name})."
                ]);
        }

        return redirect()->route('simkerma.index', ['menu' => 5])
            ->with('flash', [
                'type' => 'success',
                'msg' => "Kegiatan '{$activity->activity_name}' berhasil dicatat dan disinkronkan dengan dokumen {$document->doc_id} ({$document->partner_name})."
            ]);
    }

    /**
     * Pembaruan Progres, Status, Realisasi, & Bukti Kegiatan (Menu 5 & Detail Tab 4)
     */
    public function updateActivity(Request $request)
    {
        $request->validate([
            'activity_id' => 'required|exists:activities,id',
            'activity_name' => 'required|string|max:255',
            'activity_category' => 'nullable|string|max:120',
            'pic_unit' => 'nullable|string|max:191',
            'schedule_start' => 'nullable|date',
            'schedule_end' => 'nullable|date|after_or_equal:schedule_start',
            'execution_status' => 'required|in:BELUM_DIMULAI,SEDANG_BERJALAN,SELESAI,TERTUNDA',
            'evidence_file_upload' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:15360',
            'evidence_photos_upload' => 'nullable',
            'evidence_photos_upload.*' => 'file|mimes:jpg,jpeg,png,gif,webp,pdf,zip|max:15360',
            'evidence_uploads' => 'nullable|array',
            'evidence_uploads.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif,webp,zip|max:15360',
            'evidence_category' => 'nullable|in:LAPORAN,FOTO,SERTIFIKAT,PUBLIKASI,LAINNYA',
        ], [
            'schedule_end.after_or_equal' => 'Jadwal selesai tidak boleh lebih awal dari jadwal mulai.',
        ]);

        $activity = Activity::with(['document', 'evidences'])->findOrFail($request->input('activity_id'));
        $document = $activity->document;
        $activeRole = $this->resolveActiveRole();

        if (!in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return redirect()->back()->with('flash', [
                'type' => 'danger',
                'msg' => 'Akses dibatasi: Hanya Admin (Master) yang dapat memperbarui catatan kegiatan.'
            ]);
        }

        $oldStatus = $activity->execution_status;
        $activity->activity_name = trim((string) $request->input('activity_name'));
        $activity->activity_category = $request->has('activity_category')
            ? ($request->input('activity_category') ?: null)
            : $activity->activity_category;
        $activity->pic_unit = trim((string) $request->input('pic_unit')) ?: ($document ? $document->unit : $activity->pic_unit);
        $activity->schedule_start = $request->input('schedule_start') ?: $activity->schedule_start;
        $activity->schedule_end = $request->input('schedule_end') ?: null;
        $activity->target_qty = $request->input('target_qty');
        $activity->realized_qty = $request->input('realized_qty');
        $activity->parties_involved = $request->input('parties_involved') ?: '-';
        $activity->outputs = $request->input('outputs') ?: '-';
        $activity->budget_info = $request->input('budget_info') ?: '-';
        $activity->execution_status = $request->input('execution_status');
        $activity->notes = $request->input('notes');

        if ($document) {
            $this->handleActivityEvidenceUploads($request, $document, $activity, $activeRole);
        }
        $activity->save();

        if ($document) {
            AuditTrail::create([
                'document_id' => $document->id,
                'actor' => 'Bidang Kerja Sama (' . $activeRole . ')',
                'role' => $activeRole,
                'event' => 'UPDATE_ACTIVITY',
                'from_status' => $document->status,
                'to_status' => $document->status,
                'notes' => "Pembaruan kegiatan '{$activity->activity_name}': status {$oldStatus} → {$activity->execution_status}" . ($activity->realized_qty ? " (Realisasi: {$activity->realized_qty})" : '') . '.',
                'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
            ]);
        }

        if ($request->boolean('redirect_to_detail') && $document) {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'act'])
                ->with('flash', [
                    'type' => 'success',
                    'msg' => "Progres kegiatan '{$activity->activity_name}' berhasil diperbarui."
                ]);
        }

        return redirect()->route('simkerma.index', ['menu' => 5])
            ->with('flash', [
                'type' => 'success',
                'msg' => "Progres & bukti kegiatan '{$activity->activity_name}' berhasil diperbarui."
            ]);
    }

    /**
     * Penghapusan Catatan Kegiatan Pelaksanaan (Menu 5 & Detail Tab 4)
     */
    public function deleteActivity(Request $request)
    {
        $request->validate([
            'activity_id' => 'required|exists:activities,id',
        ]);

        $activeRole = $this->resolveActiveRole();
        if (!in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return redirect()->back()->with('flash', [
                'type' => 'danger',
                'msg' => 'Akses dibatasi: Hanya Admin (Master) yang dapat menghapus catatan kegiatan.'
            ]);
        }

        $activity = Activity::with(['document', 'evidences'])->findOrFail($request->input('activity_id'));
        $document = $activity->document;
        $actName = $activity->activity_name;

        DB::transaction(function () use ($activity, $document, $activeRole, $actName) {
            $pathsToDelete = [$activity->evidence_file, $activity->evidence_photos];
            foreach ($activity->evidences as $evItem) {
                $pathsToDelete[] = $evItem->file_path;
            }
            foreach (array_unique(array_filter($pathsToDelete)) as $path) {
                $path = trim((string) $path);
                if ($path === '' || $path === 'laporan_kegiatan.pdf') {
                    continue;
                }
                if ($document) {
                    DocumentAttachment::where('document_id', $document->id)->where('file_path', $path)->delete();
                }
                if (str_starts_with($path, 'uploads/activities/')) {
                    $full = public_path($path);
                    if (file_exists($full) && is_file($full)) {
                        @unlink($full);
                    }
                }
            }

            if ($document) {
                AuditTrail::create([
                    'document_id' => $document->id,
                    'actor' => 'Bidang Kerja Sama (' . $activeRole . ')',
                    'role' => $activeRole,
                    'event' => 'DELETE_ACTIVITY',
                    'from_status' => $document->status,
                    'to_status' => $document->status,
                    'notes' => "Menghapus catatan kegiatan pelaksanaan: {$actName}.",
                    'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
                ]);
            }

            $activity->delete();
        });

        if ($request->boolean('redirect_to_detail') && $document) {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'act'])
                ->with('flash', [
                    'type' => 'warning',
                    'msg' => "Kegiatan '{$actName}' telah dihapus dari catatan pelaksanaan."
                ]);
        }

        return redirect()->route('simkerma.index', ['menu' => 5])
            ->with('flash', [
                'type' => 'warning',
                'msg' => "Catatan kegiatan '{$actName}' telah dihapus."
            ]);
    }

    /**
     * Unggah multi-bukti langsung dari Modal Galeri Bukti Kegiatan (tanpa menimpa file lama).
     */
    public function uploadActivityEvidences(Request $request)
    {
        $request->validate([
            'activity_id' => 'required|exists:activities,id',
            'evidence_category' => 'required|in:LAPORAN,FOTO,SERTIFIKAT,PUBLIKASI,LAINNYA',
            'evidence_title' => 'nullable|string|max:191',
            'evidence_uploads' => 'required|array|min:1',
            'evidence_uploads.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif,webp,zip|max:15360',
        ]);

        $activeRole = $this->resolveActiveRole();
        if (!in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return redirect()->back()->with('flash', [
                'type' => 'danger',
                'msg' => 'Akses dibatasi: Hanya Admin (Master) yang dapat mengunggah bukti kegiatan.'
            ]);
        }

        $activity = Activity::with('document')->findOrFail($request->input('activity_id'));
        $document = $activity->document;
        $uploadedCount = $this->handleActivityEvidenceUploads($request, $document, $activity, $activeRole);
        $activity->save();

        if ($document && $uploadedCount > 0) {
            $catLabel = ActivityEvidence::CATEGORIES[$request->input('evidence_category')] ?? $request->input('evidence_category');
            AuditTrail::create([
                'document_id' => $document->id,
                'actor' => 'Bidang Kerja Sama (' . $activeRole . ')',
                'role' => $activeRole,
                'event' => 'UPLOAD_ACTIVITY_EVIDENCE',
                'from_status' => $document->status,
                'to_status' => $document->status,
                'notes' => "Mengunggah {$uploadedCount} berkas bukti ({$catLabel}) untuk kegiatan '{$activity->activity_name}'.",
                'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
            ]);
        }

        $routeArgs = $request->boolean('redirect_to_detail') && $document
            ? ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'act']
            : ['menu' => 5];

        return redirect()->route('simkerma.index', $routeArgs)->with('flash', [
            'type' => 'success',
            'msg' => "{$uploadedCount} berkas bukti baru berhasil ditambahkan ke '{$activity->activity_name}'."
        ]);
    }

    /**
     * Hapus satu berkas bukti tertentu tanpa menghapus kegiatan atau berkas bukti lainnya.
     */
    public function deleteActivityEvidence(Request $request)
    {
        $request->validate([
            'activity_id' => 'required|exists:activities,id',
            'evidence_id' => 'nullable|exists:activity_evidences,id',
            'legacy_field' => 'nullable|in:evidence_file,evidence_photos',
        ]);

        $activeRole = $this->resolveActiveRole();
        if (!in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return redirect()->back()->with('flash', [
                'type' => 'danger',
                'msg' => 'Akses dibatasi: Hanya Admin (Master) yang dapat menghapus berkas bukti.'
            ]);
        }

        $activity = Activity::with(['document', 'evidences'])->findOrFail($request->input('activity_id'));
        $document = $activity->document;
        $deletedName = 'berkas bukti';

        DB::transaction(function () use ($request, $activity, $document, $activeRole, &$deletedName) {
            $removedPath = null;
            if ($request->filled('evidence_id')) {
                $ev = ActivityEvidence::where('activity_id', $activity->id)->findOrFail($request->input('evidence_id'));
                $removedPath = trim((string) $ev->file_path);
                $deletedName = $ev->original_name ?: basename($removedPath);
                $ev->delete();

                if ($activity->evidence_file === $removedPath) {
                    $activity->evidence_file = null;
                }
                if ($activity->evidence_photos === $removedPath) {
                    $activity->evidence_photos = null;
                }
                $activity->save();
            } elseif ($request->filled('legacy_field')) {
                $field = $request->input('legacy_field');
                $removedPath = trim((string) $activity->{$field});
                $deletedName = $removedPath ? basename($removedPath) : 'berkas bukti';
                $activity->{$field} = null;
                $activity->save();
            }

            if ($removedPath && $removedPath !== 'laporan_kegiatan.pdf') {
                if ($document) {
                    DocumentAttachment::where('document_id', $document->id)->where('file_path', $removedPath)->delete();
                }
                if (str_starts_with($removedPath, 'uploads/activities/')) {
                    $full = public_path($removedPath);
                    if (file_exists($full) && is_file($full)) {
                        @unlink($full);
                    }
                }
            }

            if ($document) {
                AuditTrail::create([
                    'document_id' => $document->id,
                    'actor' => 'Bidang Kerja Sama (' . $activeRole . ')',
                    'role' => $activeRole,
                    'event' => 'DELETE_ACTIVITY_EVIDENCE',
                    'from_status' => $document->status,
                    'to_status' => $document->status,
                    'notes' => "Menghapus berkas bukti '{$deletedName}' dari kegiatan '{$activity->activity_name}'.",
                    'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
                ]);
            }
        });

        $routeArgs = $request->boolean('redirect_to_detail') && $document
            ? ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'act']
            : ['menu' => 5];

        return redirect()->route('simkerma.index', $routeArgs)->with('flash', [
            'type' => 'warning',
            'msg' => "Berkas bukti '{$deletedName}' berhasil dihapus dari kegiatan."
        ]);
    }

    /**
     * Helper terpadu unggah bukti multi-file (mode append, tidak menimpa) & sinkronisasi ke DocumentAttachment (Menu 3).
     */
    protected function handleActivityEvidenceUploads(Request $request, ?Document $document, Activity $activity, string $activeRole): int
    {
        $actDest = public_path('uploads/activities');
        if (!file_exists($actDest)) {
            mkdir($actDest, 0777, true);
        }

        $docSlug = $document ? strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id)) : ('act_' . $activity->id);
        $uploadedCount = 0;

        $storeSingleFile = function ($fileObj, string $category, ?string $customTitle = null) use ($actDest, $docSlug, $document, $activity, $activeRole, &$uploadedCount) {
            if (!$fileObj) {
                return null;
            }
            $ext = strtolower($fileObj->getClientOriginalExtension());
            $prefix = strtolower($category);
            $newName = $prefix . '_' . $docSlug . '_' . time() . '_' . Str::random(4) . '.' . $ext;
            $origName = $fileObj->getClientOriginalName();
            $mimeType = $fileObj->getClientMimeType();
            $fileObj->move($actDest, $newName);
            $relPath = 'uploads/activities/' . $newName;
            $sizeBytes = @filesize($actDest . '/' . $newName) ?: null;

            $catLabel = ActivityEvidence::CATEGORIES[$category] ?? $category;
            $titleText = trim((string) $customTitle) !== ''
                ? trim((string) $customTitle)
                : ($catLabel . ': ' . $activity->activity_name);

            ActivityEvidence::create([
                'activity_id' => $activity->id,
                'category' => $category,
                'title' => $titleText,
                'file_path' => $relPath,
                'original_name' => $origName,
                'mime_type' => $mimeType,
                'file_size' => $sizeBytes,
                'uploaded_by' => $activeRole,
            ]);

            if ($document) {
                DocumentAttachment::create([
                    'document_id' => $document->id,
                    'category' => $category === 'LAPORAN' ? 'LAPORAN_PELAKSANAAN' : 'DOKUMEN_PENDUKUNG',
                    'title' => $titleText,
                    'file_path' => $relPath,
                    'original_name' => $origName,
                    'file_size' => $sizeBytes,
                    'uploaded_by' => $activeRole,
                ]);
            }

            if ($category === 'LAPORAN' && empty($activity->evidence_file)) {
                $activity->evidence_file = $relPath;
            } elseif ($category !== 'LAPORAN' && empty($activity->evidence_photos)) {
                $activity->evidence_photos = $relPath;
            }

            $uploadedCount++;
            return $relPath;
        };

        if ($request->hasFile('evidence_file_upload')) {
            $storeSingleFile($request->file('evidence_file_upload'), 'LAPORAN');
        }

        if ($request->hasFile('evidence_photos_upload')) {
            $phFiles = $request->file('evidence_photos_upload');
            foreach (is_array($phFiles) ? $phFiles : [$phFiles] as $phFile) {
                $storeSingleFile($phFile, 'FOTO');
            }
        }

        if ($request->hasFile('evidence_uploads')) {
            $multiCat = $request->input('evidence_category', 'FOTO');
            $customTitle = $request->input('evidence_title');
            $multiFiles = $request->file('evidence_uploads');
            foreach (is_array($multiFiles) ? $multiFiles : [$multiFiles] as $mFile) {
                $storeSingleFile($mFile, $multiCat, $customTitle);
            }
        }

        return $uploadedCount;
    }

    /**
     * Periksa otorisasi peran pengelola Menu 6 (Biro Kerja Sama / Admin / Pimpinan / Legal).
     */
    private function currentMenu6Actor(): array
    {
        $activeRole = $this->resolveActiveRole();
        $actorName = auth()->check() ? auth()->user()->name : FSMWorkflowEngineService::getRoleLabel($activeRole);
        $allowed = in_array($activeRole, DocumentEvaluation::EVALUATOR_ROLES, true);

        return [$activeRole, $actorName, $allowed];
    }

    /**
     * Simpan berkas bukti kuesioner / Berita Acara Monev (Menu 6).
     */
    private function saveEvaluationEvidence($file, Document $document): string
    {
        $dest = public_path('uploads/evaluations');
        if (!file_exists($dest)) {
            mkdir($dest, 0777, true);
        }
        $ext = strtolower($file->getClientOriginalExtension());
        $filename = 'monev_' . strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id)) . '_' . time() . '_' . Str::random(4) . '.' . $ext;
        $file->move($dest, $filename);

        return 'uploads/evaluations/' . $filename;
    }

    /**
     * Validasi & hitung payload evaluasi 3 dimensi Skala Likert + kepuasan mitra.
     */
    private function parseEvaluationPayload(Request $request, bool $requireDocumentId = true): array
    {
        $rules = [
            'evaluation_period' => 'nullable|string|max:100',
            'score_realization' => 'required|integer|min:1|max:5',
            'score_benefit' => 'required|integer|min:1|max:5',
            'score_partner' => 'required|integer|min:1|max:5',
            'partner_satisfaction_score' => 'nullable|integer|min:1|max:5',
            'partner_feedback_notes' => 'nullable|string|max:2000',
            'recommendation' => 'required|string|max:191',
            'constraints_notes' => 'nullable|string|max:2000',
            'follow_up_plan' => 'nullable|string|max:2000',
            'evidence_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];
        if ($requireDocumentId) {
            $rules['document_id'] = 'required|exists:documents,id';
        } else {
            $rules['evaluation_id'] = 'required|exists:document_evaluations,id';
        }

        $request->validate($rules, [
            'document_id.required' => 'Pilih dokumen kerja sama yang akan dievaluasi.',
            'score_realization.required' => 'Skor realisasi kegiatan (1-5) wajib dipilih.',
            'score_benefit.required' => 'Skor manfaat Tridharma/IKU 6 (1-5) wajib dipilih.',
            'score_partner.required' => 'Skor komitmen mitra (1-5) wajib dipilih.',
            'recommendation.required' => 'Keputusan rekomendasi tindak lanjut wajib dipilih.',
            'evidence_file.mimes' => 'Berkas bukti Monev harus berformat PDF, JPG, atau PNG.',
            'evidence_file.max' => 'Ukuran berkas bukti Monev maksimal 10 MB.',
        ]);

        $s1 = (int) $request->input('score_realization');
        $s2 = (int) $request->input('score_benefit');
        $s3 = (int) $request->input('score_partner');
        $avg = round(($s1 + $s2 + $s3) / 3, 2);
        $gradeMeta = DocumentEvaluation::resolveGradeMeta($avg);

        $partnerScore = $request->filled('partner_satisfaction_score') ? (int) $request->input('partner_satisfaction_score') : null;
        $partnerFeedback = trim((string) $request->input('partner_feedback_notes', ''));
        $period = trim((string) $request->input('evaluation_period', '')) ?: DocumentEvaluation::evaluationPeriodOptions()[0];
        $constraints = trim((string) ($request->input('constraints_notes') ?? $request->input('notes', '')));
        $followUp = trim((string) $request->input('follow_up_plan', ''));
        $recommendation = trim((string) $request->input('recommendation'));

        return [
            'evaluation_period' => $period,
            'score_realization' => $s1,
            'score_benefit' => $s2,
            'score_partner' => $s3,
            'average_score' => $avg,
            'grade_label' => $gradeMeta['label'],
            'partner_satisfaction_score' => $partnerScore,
            'partner_feedback_notes' => $partnerFeedback !== '' ? $partnerFeedback : null,
            'constraints_notes' => $constraints !== '' ? $constraints : null,
            'follow_up_plan' => $followUp !== '' ? $followUp : null,
            'recommendation' => $recommendation,
        ];
    }

    /**
     * Pencatatan Hasil Evaluasi 3 Dimensi (Skala Likert 5 Poin), Kepuasan Mitra & Rekomendasi Dokumen (Menu 6)
     */
    public function storeEvaluation(Request $request)
    {
        [$activeRole, $actorName, $allowed] = $this->currentMenu6Actor();
        if (!$allowed) {
            return redirect()->route('simkerma.index', ['menu' => 6])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Penilaian & keputusan evaluasi kinerja hanya dapat dicatat oleh Biro Kerja Sama / Admin, Tim Legal, atau Pimpinan Rektorat.'
                ]);
        }

        $data = $this->parseEvaluationPayload($request, true);
        $document = Document::findOrFail($request->input('document_id'));

        if (!in_array($document->status, ['ACTIVE', 'WARNING', 'EXPIRED'], true)) {
            return redirect()->route('simkerma.index', ['menu' => 6])
                ->with('flash', [
                    'type' => 'warning',
                    'msg' => "Dokumen {$document->doc_id} masih berstatus " . FSMWorkflowEngineService::getStatusLabel($document->status) . " sehingga belum dapat dievaluasi kinerjanya."
                ]);
        }

        if ($request->hasFile('evidence_file')) {
            $data['evidence_file'] = $this->saveEvaluationEvidence($request->file('evidence_file'), $document);
        }

        $data['document_id'] = $document->id;
        $data['evaluator_name'] = $actorName;
        $data['evaluator_role'] = $activeRole;

        DB::transaction(function () use ($document, $data, $actorName, $activeRole) {
            DocumentEvaluation::create($data);

            $summary = "[{$data['evaluation_period']}] Skor Likert {$data['average_score']}/5 ({$data['grade_label']}) [Realisasi:{$data['score_realization']}, Manfaat:{$data['score_benefit']}, Mitra:{$data['score_partner']}]"
                . ($data['partner_satisfaction_score'] ? " | Kepuasan Mitra: {$data['partner_satisfaction_score']}/5" : '')
                . ". Rekomendasi: {$data['recommendation']}.";
            if (!empty($data['constraints_notes'])) {
                $summary .= " Kendala: " . Str::limit($data['constraints_notes'], 140) . ".";
            }
            if (!empty($data['follow_up_plan'])) {
                $summary .= " Tindak Lanjut: " . Str::limit($data['follow_up_plan'], 140) . ".";
            }

            AuditTrail::create([
                'document_id' => $document->id,
                'actor' => $actorName . ' (' . FSMWorkflowEngineService::getRoleLabel($activeRole) . ')',
                'role' => $activeRole,
                'event' => 'EVALUATION_RECORDED',
                'from_status' => $document->status,
                'to_status' => $document->status,
                'notes' => $summary,
                'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
            ]);
        });

        $rec = $data['recommendation'];
        if (str_contains($rec, 'Penghentian') || str_contains($rec, 'Pembinaan') || str_contains($rec, 'Perpanjangan')) {
            $this->createNotification(
                $document,
                'Hasil Evaluasi Kinerja Kemitraan',
                "Evaluasi {$document->doc_id} ({$document->partner_name}) mencatat skor {$data['average_score']}/5 ({$data['grade_label']}) dengan rekomendasi: {$rec}.",
                str_contains($rec, 'Perpanjangan') ? 'info' : 'warning',
                'bi-clipboard-data',
                'UNIT'
            );
        }

        if ($request->boolean('redirect_to_detail')) {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'success',
                    'msg' => "Evaluasi Skala Likert ({$data['average_score']}/5 — {$data['grade_label']}) untuk {$document->doc_id} berhasil disimpan."
                ]);
        }

        return redirect()->route('simkerma.index', ['menu' => 6])
            ->with('flash', [
                'type' => 'success',
                'msg' => "Hasil evaluasi {$document->doc_id} ({$document->partner_name}) tersimpan dengan skor {$data['average_score']}/5 ({$data['grade_label']})."
            ]);
    }

    /**
     * Pembaruan Catatan Evaluasi Kinerja Kemitraan (Menu 6 - Edit Riwayat Evaluasi)
     */
    public function updateEvaluation(Request $request)
    {
        [$activeRole, $actorName, $allowed] = $this->currentMenu6Actor();
        if (!$allowed) {
            return redirect()->route('simkerma.index', ['menu' => 6])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Pembaruan evaluasi hanya dapat dilakukan oleh Biro Kerja Sama / Admin, Tim Legal, atau Pimpinan Rektorat.'
                ]);
        }

        $data = $this->parseEvaluationPayload($request, false);
        $evaluation = DocumentEvaluation::with('document')->findOrFail($request->input('evaluation_id'));
        $document = $evaluation->document;

        if (trim((string) $request->input('evaluation_period', '')) === '' && !empty($evaluation->evaluation_period)) {
            $data['evaluation_period'] = $evaluation->evaluation_period;
        }

        if ($request->hasFile('evidence_file') && $document) {
            $data['evidence_file'] = $this->saveEvaluationEvidence($request->file('evidence_file'), $document);
        }

        $data['evaluator_name'] = $actorName;
        $data['evaluator_role'] = $activeRole;

        DB::transaction(function () use ($evaluation, $document, $data, $actorName, $activeRole) {
            $evaluation->update($data);

            if ($document) {
                AuditTrail::create([
                    'document_id' => $document->id,
                    'actor' => $actorName . ' (' . FSMWorkflowEngineService::getRoleLabel($activeRole) . ')',
                    'role' => $activeRole,
                    'event' => 'EVALUATION_UPDATED',
                    'from_status' => $document->status,
                    'to_status' => $document->status,
                    'notes' => "Pembaruan evaluasi [{$data['evaluation_period']}]: Skor Likert {$data['average_score']}/5 ({$data['grade_label']}). Rekomendasi: {$data['recommendation']}.",
                    'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
                ]);
            }
        });

        $docCode = $document ? $document->doc_id : ('#' . $evaluation->document_id);

        return redirect()->route('simkerma.index', ['menu' => 6])
            ->with('flash', [
                'type' => 'success',
                'msg' => "Catatan evaluasi {$docCode} berhasil diperbarui ({$data['average_score']}/5 — {$data['grade_label']})."
            ]);
    }

    /**
     * Ekspor Rekapitulasi Evaluasi Kinerja (Monev) ke Format CSV (Menu 6)
     */
    public function exportEvaluationsCsv()
    {
        $rows = DocumentEvaluation::with('document')->orderBy('id', 'desc')->get();
        $filename = 'Rekap_Evaluasi_Monev_SIMKERMA_' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Tanggal Evaluasi',
                'Periode',
                'ID Dokumen',
                'Nomor Naskah',
                'Mitra Kerja Sama',
                'Jenis Dokumen',
                'Skor Realisasi (1-5)',
                'Skor Manfaat IKU 6 (1-5)',
                'Skor Komitmen Mitra (1-5)',
                'Rata-Rata Likert',
                'Predikat Mutu',
                'Skor Kepuasan Mitra (1-5)',
                'Umpan Balik Mitra',
                'Kendala Lapangan',
                'Rencana Tindak Lanjut',
                'Rekomendasi Keputusan',
                'Penilai',
            ]);

            foreach ($rows as $ev) {
                $doc = $ev->document;
                fputcsv($out, [
                    $ev->created_at ? $ev->created_at->format('Y-m-d H:i') : '-',
                    $ev->evaluation_period ?: '-',
                    $doc->doc_id ?? ('#' . $ev->document_id),
                    $doc->doc_number ?? '-',
                    $doc->partner_name ?? '-',
                    $doc->doc_type ?? '-',
                    $ev->score_realization,
                    $ev->score_benefit,
                    $ev->score_partner,
                    number_format((float) $ev->average_score, 2),
                    $ev->grade_label,
                    $ev->partner_satisfaction_score ?? '-',
                    $ev->partner_feedback_notes ?? '-',
                    $ev->constraints_notes ?? '-',
                    $ev->follow_up_plan ?? '-',
                    $ev->recommendation,
                    $ev->evaluator_name . ' (' . FSMWorkflowEngineService::getRoleLabel($ev->evaluator_role) . ')',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Pencatatan & Pengiriman Pengingat Resmi Masa Berlaku / Komitmen ke Unit & Mitra (Menu 6)
     */
    public function sendPartnerReminder(Request $request)
    {
        [$activeRole, $actorName, $allowed] = $this->currentMenu6Actor();
        if (!$allowed) {
            return redirect()->route('simkerma.index', ['menu' => 6])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Pengiriman pengingat resmi hanya dapat dilakukan oleh Biro Kerja Sama / Admin, Tim Legal, atau Pimpinan.'
                ]);
        }

        $request->validate([
            'document_id' => 'required|exists:documents,id',
            'reminder_channel' => 'nullable|string|max:80',
            'custom_message' => 'nullable|string|max:500',
        ]);

        $document = Document::with('partner')->findOrFail($request->input('document_id'));
        $partner = $document->partner;
        $hasEmail = $partner && trim((string) $partner->email) !== '';
        $waBase = preg_split('/\b(?:ext|eks|x)\.?\b/i', (string) ($partner->pic_contact ?? ''))[0] ?? '';
        $waDigits = preg_replace('/[^0-9]/', '', $waBase);
        $hasWhatsapp = strlen((string) $waDigits) >= 9;

        $requestedChannel = trim((string) ($request->input('reminder_channel') ?: 'Notifikasi Sistem & Unit Pelaksana'));
        $fallbackReason = null;
        if (str_contains($requestedChannel, 'Email') && !$hasEmail) {
            $channel = 'Notifikasi Sistem & Unit Pelaksana';
            $fallbackReason = 'email mitra belum tersedia di Menu 02';
        } elseif (str_contains($requestedChannel, 'WhatsApp') && !$hasWhatsapp) {
            $channel = 'Notifikasi Sistem & Unit Pelaksana';
            $fallbackReason = 'nomor WA/HP PIC mitra belum tersedia di Menu 02';
        } else {
            $channel = $requestedChannel;
        }

        $endTxt = $document->end_date ? $document->end_date->translatedFormat('d M Y') : 'akhir masa berlaku';
        $msgNote = trim((string) $request->input('custom_message'))
            ?: "Pengingat resmi masa berlaku & tindak lanjut kemitraan ({$channel}) untuk naskah {$document->doc_id} bersama {$document->partner_name} (berakhir {$endTxt}).";
        $auditNotes = "[{$channel}] {$msgNote}"
            . ($fallbackReason ? " (Catatan: dialihkan ke internal Unit karena {$fallbackReason}.)" : '');

        AuditTrail::create([
            'document_id' => $document->id,
            'actor' => $actorName . ' (' . FSMWorkflowEngineService::getRoleLabel($activeRole) . ')',
            'role' => $activeRole,
            'event' => 'SEND_REMINDER',
            'from_status' => $document->status,
            'to_status' => $document->status,
            'notes' => $auditNotes,
            'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
        ]);

        $this->createNotification(
            $document,
            'Pengingat Tindak Lanjut Kerja Sama',
            $msgNote,
            'warning',
            'bi-envelope-exclamation-fill',
            'UNIT'
        );

        $flashMsg = $fallbackReason
            ? "Pengingat untuk {$document->doc_id} ({$document->partner_name}) dialihkan ke {$channel}, dicatat ke jejak audit, dan dikirim ke notifikasi Unit Pelaksana karena {$fallbackReason}."
            : "Pengingat resmi untuk {$document->doc_id} ({$document->partner_name}) melalui {$channel} telah dicatat ke jejak audit dan dikirimkan notifikasinya ke Unit Pelaksana.";

        return redirect()->route('simkerma.index', ['menu' => 6])
            ->with('flash', [
                'type' => 'success',
                'msg' => $flashMsg,
            ]);
    }

    /**
     * Penghapusan Catatan Evaluasi oleh Administrator (Menu 6)
     */
    public function deleteEvaluation(Request $request)
    {
        $request->validate([
            'evaluation_id' => 'required|exists:document_evaluations,id',
        ]);

        $activeRole = session('active_role', auth()->check() ? auth()->user()->role : 'ADMIN');
        if (!in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return redirect()->route('simkerma.index', ['menu' => 6])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Penghapusan riwayat evaluasi hanya dapat dilakukan oleh Administrator.'
                ]);
        }

        $eval = DocumentEvaluation::with('document')->findOrFail($request->input('evaluation_id'));
        $docCode = $eval->document->doc_id ?? ('#' . $eval->document_id);
        $eval->delete();

        return redirect()->route('simkerma.index', ['menu' => 6])
            ->with('flash', [
                'type' => 'warning',
                'msg' => "Catatan evaluasi untuk dokumen {$docCode} berhasil dihapus oleh Administrator."
            ]);
    }

    /**
     * Input Mandiri Data Mitra Baru (Menu 02)
     */
    public function storePartner(Request $request)
    {
        $isAjax = $request->ajax() || $request->wantsJson() || $request->input('is_ajax');
        if (!in_array($this->resolveActiveRole(), ['MASTER', 'ADMIN'], true)) {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => 'Hanya Admin (Master) yang dapat menambah data mitra.'], 403);
            }
            return $this->requireAdminOrMaster(2, 'menambah data mitra');
        }
        $cleanOrNull = fn(string $key): ?string => trim((string)$request->input($key, '')) !== '' ? trim((string)$request->input($key)) : null;

        $normalizedName = preg_replace('/\s+/', ' ', trim((string)$request->input('name', '')));
        $request->merge(['name' => $normalizedName]);

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'category' => 'required|string|in:' . implode(',', array_keys(Partner::OFFICIAL_CATEGORIES)),
            'scope_coverage' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:120',
            'address' => 'nullable|string|max:1000',
            'phone' => 'nullable|string|max:60',
            'email' => 'nullable|email|max:255',
            'pic_name' => 'nullable|string|max:150',
            'pic_title' => 'nullable|string|max:150',
            'pic_contact' => 'nullable|string|max:100',
            'profile_desc' => 'nullable|string|max:2000',
            'status_verification' => 'nullable|string|in:' . implode(',', Partner::VERIFICATION_STATUSES),
        ], [
            'name.required' => 'Nama lembaga / instansi mitra wajib diisi.',
            'name.max' => 'Nama mitra maksimal 255 karakter.',
            'category.required' => 'Kategori mitra wajib dipilih.',
            'category.in' => 'Kategori mitra tidak valid.',
            'email.email' => 'Format email resmi kemitraan tidak valid.',
        ]);

        if ($validator->fails()) {
            $firstError = $validator->errors()->first();
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => $firstError,
                    'errors' => $validator->errors(),
                ], 422);
            }
            return redirect()->route('simkerma.index', ['menu' => 2])
                ->withInput()
                ->withErrors($validator)
                ->with('open_create_partner_modal', true)
                ->with('flash', ['type' => 'danger', 'msg' => $firstError]);
        }

        $name = $normalizedName;
        $category = $request->input('category', 'DUDI / Swasta');

        // Cek jika nama mitra sudah pernah terdaftar (case-insensitive & normalisasi spasi)
        $existing = Partner::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])->first();
        if ($existing) {
            if ($isAjax) {
                return response()->json([
                    'success' => true,
                    'message' => "Mitra '{$existing->name}' sudah terdaftar di Master Data Mitra (Menu 02).",
                    'partner' => $existing,
                    'is_existing' => true
                ]);
            }
            return redirect()->route('simkerma.index', ['menu' => 2])
                ->with('flash', [
                    'type' => 'info',
                    'msg' => "Mitra '{$existing->name}' sudah terdaftar di Master Data Mitra."
                ]);
        }

        $activeRole = session('active_role', auth()->check() ? auth()->user()->role : 'ADMIN');
        $canVerify = in_array($activeRole, ['MASTER', 'ADMIN', 'LEGAL'], true);

        $scopeCoverage = $cleanOrNull('scope_coverage')
            ?: ((stripos($name, 'international') !== false || stripos($category, 'luar') !== false)
                ? 'Internasional'
                : 'Dalam Negeri (Nasional/Lokal)');

        $requestedVerification = $cleanOrNull('status_verification');
        $statusVerification = ($canVerify && in_array($requestedVerification, Partner::VERIFICATION_STATUSES, true))
            ? $requestedVerification
            : 'Belum Diverifikasi';

        $partner = Partner::create([
            'name' => $name,
            'category' => $category,
            'scope_coverage' => $scopeCoverage,
            'city' => $cleanOrNull('city'),
            'address' => $cleanOrNull('address'),
            'phone' => $cleanOrNull('phone'),
            'email' => $cleanOrNull('email'),
            'pic_name' => $cleanOrNull('pic_name'),
            'pic_title' => $cleanOrNull('pic_title'),
            'pic_contact' => $cleanOrNull('pic_contact'),
            'profile_desc' => $cleanOrNull('profile_desc'),
            'status_verification' => $statusVerification,
        ]);

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => "Data mitra baru '{$partner->name}' berhasil didaftarkan ke Master Data Mitra (Menu 02).",
                'partner' => $partner,
                'is_existing' => false
            ]);
        }

        return redirect()->route('simkerma.index', ['menu' => 2])
            ->with('flash', [
                'type' => 'success',
                'msg' => "Data mitra baru '{$partner->name}' berhasil didaftarkan ke Master Data Mitra."
            ]);
    }

    /**
     * Perbarui Profil & Data Mitra serta Sinkronkan ke Seluruh Dokumen Terkait
     */
    public function updatePartner(Request $request)
    {
        if ($resp = $this->requireAdminOrMaster(2, 'mengubah data mitra')) {
            return $resp;
        }
        $request->validate([
            'id' => 'required|exists:partners,id',
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'email' => 'nullable|email|max:255',
            'status_verification' => 'nullable|string|in:' . implode(',', Partner::VERIFICATION_STATUSES),
        ]);

        $activeRole = session('active_role', auth()->check() ? auth()->user()->role : 'ADMIN');
        $partner = Partner::findOrFail($request->input('id'));
        $oldName = $partner->name;
        $newName = trim((string)$request->input('name'));
        $newCategory = trim((string)$request->input('category'));
        $cleanOrNull = fn(string $key): ?string => trim((string)$request->input($key, '')) !== '' ? trim((string)$request->input($key)) : null;

        $nextVerification = $partner->status_verification ?: 'Belum Diverifikasi';
        if ($request->filled('status_verification') && in_array($activeRole, ['MASTER', 'ADMIN', 'LEGAL'], true)) {
            $nextVerification = $request->input('status_verification');
        }

        $partner->update([
            'name' => $newName,
            'category' => $newCategory,
            'scope_coverage' => $cleanOrNull('scope_coverage') ?: $partner->scope_coverage,
            'city' => $request->has('city') ? $cleanOrNull('city') : $partner->city,
            'address' => $request->has('address') ? $cleanOrNull('address') : $partner->address,
            'phone' => $request->has('phone') ? $cleanOrNull('phone') : $partner->phone,
            'email' => $request->has('email') ? $cleanOrNull('email') : $partner->email,
            'pic_name' => $request->has('pic_name') ? $cleanOrNull('pic_name') : $partner->pic_name,
            'pic_title' => $request->has('pic_title') ? $cleanOrNull('pic_title') : $partner->pic_title,
            'pic_contact' => $request->has('pic_contact') ? $cleanOrNull('pic_contact') : $partner->pic_contact,
            'profile_desc' => $request->has('profile_desc') ? $cleanOrNull('profile_desc') : $partner->profile_desc,
            'status_verification' => $nextVerification,
        ]);

        // Sinkronisasi ke seluruh dokumen di MySQL jika nama atau kategori mitra berubah
        $affectedCount = 0;
        if ($oldName !== $newName || $partner->wasChanged('category')) {
            $affectedDocs = Document::where('partner_name', $oldName)->get();
            $affectedCount = $affectedDocs->count();

            Document::where('partner_name', $oldName)->update([
                'partner_name' => $newName,
                'partner_category' => $newCategory,
            ]);

            // Catat ke Audit Trail dokumen terkait
            $activeRole = session('active_role', 'MASTER');
            foreach ($affectedDocs as $doc) {
                AuditTrail::create([
                    'document_id' => $doc->id,
                    'actor' => 'Pengelola Data Mitra (' . $activeRole . ')',
                    'role' => $activeRole,
                    'event' => 'PARTNER_DATA_UPDATED',
                    'from_status' => $doc->status,
                    'to_status' => $doc->status,
                    'notes' => "Pembaruan profil master mitra: Nama '{$oldName}' -> '{$newName}', Kategori '{$newCategory}'. Tersinkron otomatis ke seluruh dokumen.",
                    'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
                ]);
            }
        }

        $syncMsg = $affectedCount > 0 ? " dan berhasil disinkronkan ke {$affectedCount} naskah dokumen terkait di SIMKERMA." : ".";

        return redirect()->route('simkerma.index', ['menu' => 2])
            ->with('flash', [
                'type' => 'success',
                'msg' => "Profil data mitra '{$partner->name}' berhasil diperbarui{$syncMsg}"
            ]);
    }

    /**
     * Hapus Data Mitra dari Master Data (Menu 2)
     */
    public function deletePartner(Request $request)
    {
        $activeRole = session('active_role', auth()->check() ? auth()->user()->role : 'ADMIN');
        if (!in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return redirect()->route('simkerma.index', ['menu' => 2])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Hanya Administrator yang diizinkan menghapus data mitra.'
                ]);
        }

        $request->validate([
            'id' => 'required|exists:partners,id',
        ]);

        $partner = Partner::findOrFail($request->input('id'));
        $partnerName = $partner->name;

        // Cek apakah mitra memiliki dokumen kerja sama aktif
        $docCount = Document::where('partner_name', $partnerName)->count();
        if ($docCount > 0) {
            return redirect()->route('simkerma.index', ['menu' => 2])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => "Gagal menghapus: Mitra '{$partnerName}' masih terhubung dengan {$docCount} dokumen kerja sama di Menu 04. Hapus atau pindahkan dokumen terkait terlebih dahulu."
                ]);
        }

        $partner->delete();

        return redirect()->route('simkerma.index', ['menu' => 2])
            ->with('flash', [
                'type' => 'success',
                'msg' => "Data mitra '{$partnerName}' berhasil dihapus dari direktori master data."
            ]);
    }

    /**
     * Perbarui Informasi Dokumen Kerja Sama dari Menu Detail
     */
    public function updateDocument(Request $request)
    {
        $docId = $request->input('doc_id');
        $document = Document::where('doc_id', $docId)->orWhere('id', $docId)->firstOrFail();
        $activeRole = $this->resolveActiveRole();
        $isAdminMaster = in_array($activeRole, ['MASTER', 'ADMIN'], true);

        $isInReviewOrSignLock = in_array($document->status, ['REVIEW', 'VERIFIED', 'LEGAL_REVIEW', 'APPROVED'], true);
        if ($isInReviewOrSignLock) {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dikunci: Dokumen ' . $document->doc_id . ' sedang berada pada tahap Pemeriksaan / Siap Tanda Tangan sehingga informasi dan detailnya tidak dapat diubah. Gunakan tombol "Kembalikan ke Draf" di Menu Pengajuan jika perlu melakukan perbaikan.'
                ]);
        }

        $isOwningUnitDraft = $activeRole === 'UNIT'
            && $document->status === 'DRAFT'
            && (!auth()->check() || $document->belongsToUnitUser(auth()->user()));

        if (!$isAdminMaster && !$isOwningUnitDraft) {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Hanya Unit Pengusul pemilik naskah (saat berstatus DRAFT) atau Administrator yang dapat mengubah data dokumen ini.'
                ]);
        }

        // Freeze Text Protection: Dokumen berstatus VERIFIED atau ACTIVE tidak diperkenankan
        // mengubah identitas legal (Nomor Dokumen, Mitra, Jenis Dokumen) kecuali oleh Role MASTER / ADMIN.
        $isFrozen = in_array($document->status, ['VERIFIED', 'ACTIVE']) && !$isAdminMaster;

        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ], [
            'start_date.date' => 'Format Tanggal Mulai berlaku tidak valid.',
            'end_date.date' => 'Format Tanggal Berakhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal Berakhir tidak boleh lebih awal dari Tanggal Mulai berlaku.',
        ]);

        $startDate = $request->has('start_date') ? ($request->input('start_date') ?: null) : $document->start_date;
        $endDate = $request->has('end_date') ? ($request->input('end_date') ?: null) : $document->end_date;
        $validityYears = $request->input('validity_years');
        $validity = $request->input('validity', $document->validity);

        if (!empty($validityYears)) {
            $validity = ((int)$validityYears) . ' Tahun';
            if ($startDate && empty($request->input('end_date'))) {
                try {
                    $endDate = \Carbon\Carbon::parse($startDate)->addYears((int)$validityYears)->format('Y-m-d');
                } catch (\Exception $e) {}
            }
        } elseif ($startDate && $endDate) {
            $sStr = $startDate instanceof \Carbon\CarbonInterface ? $startDate->format('Y-m-d') : (string) $startDate;
            $eStr = $endDate instanceof \Carbon\CarbonInterface ? $endDate->format('Y-m-d') : (string) $endDate;
            $computedVal = FSMWorkflowEngineService::formatValidityFromDates($sStr, $eStr);
            if ($computedVal) {
                $validity = $computedVal;
            }
        }

        // Normalisasi Ruang Lingkup Tridharma (mendukung checkbox array scope[] maupun string teks)
        $rawScope = $request->input('scope');
        $scopeExtra = trim((string) $request->input('scope_extra', ''));
        if (is_array($rawScope)) {
            $scopeParts = array_values(array_filter(array_map('trim', $rawScope), fn($v) => $v !== ''));
            if ($scopeExtra !== '') {
                $scopeParts[] = $scopeExtra;
            }
            $scope = count($scopeParts) > 0 ? implode(', ', $scopeParts) : $document->scope;
        } elseif (is_string($rawScope) && trim($rawScope) !== '') {
            $scope = trim($rawScope);
        } else {
            $scope = $document->scope;
        }

        $category = $request->input('category') ?: $request->input('partner_category', $document->partner_category);
        $nominalValue = $request->has('nominal_value')
            ? (trim((string) $request->input('nominal_value', '')) ?: null)
            : $document->nominal_value;

        $updateData = [
            'title' => $request->input('title', $document->title),
            'unit' => $request->input('unit', $document->unit),
            'first_party_signer' => $request->input('first_party_signer', $document->first_party_signer),
            'first_party_position' => $request->input('first_party_position', $document->first_party_position),
            'partner_name' => $isFrozen ? $document->partner_name : $request->input('partner_name', $document->partner_name),
            'partner_category' => $category,
            'second_party_signer' => $request->input('second_party_signer', $document->second_party_signer),
            'second_party_position' => $request->input('second_party_position', $document->second_party_position),
            'pic_first_party' => $request->input('pic_first_party', $document->pic_first_party),
            'pic_second_party' => $request->input('pic_second_party', $document->pic_second_party),
            'scope' => $scope,
            'nominal_value' => $nominalValue,
            'description' => $request->input('description', $document->description),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'validity' => $validity,
            'warning_threshold' => $request->input('warning_threshold', $document->warning_threshold),
        ];

        if (!$isFrozen && $request->has('doc_number')) {
            $val = trim((string)$request->input('doc_number', ''));
            $updateData['doc_number'] = ($val !== '') ? $val : '-';
        }
        if (!$isFrozen && $request->has('partner_doc_number')) {
            $val = trim((string)$request->input('partner_doc_number', ''));
            $updateData['partner_doc_number'] = ($val !== '') ? $val : '-';
        }

        $targetDocType = (!$isFrozen && $request->has('doc_type'))
            ? $request->input('doc_type')
            : $document->doc_type;

        if ($request->has('parent_mou')) {
            $pVal = trim((string)$request->input('parent_mou', ''));
            if ($targetDocType !== 'MoU' && !$document->is_legacy && ($pVal === '' || $pVal === '-')) {
                return redirect()->back()
                    ->with('flash', [
                        'type' => 'danger',
                        'msg' => "Pembaruan ditolak: Untuk dokumen {$targetDocType}, wajib memilih Dokumen Induk rujukan yang berstatus Aktif Berlaku."
                    ]);
            }
            if ($pVal !== '' && $pVal !== '-' && $pVal !== $document->parent_mou) {
                $newParent = Document::where('doc_id', $pVal)->orWhere('doc_number', $pVal)->first();
                if (!$newParent || $newParent->doc_type === 'IA' || !$newParent->hasActiveParentCoverage()) {
                    return redirect()->back()
                        ->with('flash', [
                            'type' => 'danger',
                            'msg' => 'Pembaruan ditolak: Dokumen Induk rujukan yang dipilih harus berstatus Aktif Berlaku (dan bukan bertipe IA).'
                        ]);
                }
            }
            $updateData['parent_mou'] = ($targetDocType === 'MoU') ? '-' : (($pVal !== '') ? $pVal : '-');
        } elseif ($targetDocType === 'MoU') {
            $updateData['parent_mou'] = '-';
        }
        if (!$isFrozen && $request->has('doc_type')) {
            $updateData['doc_type'] = $targetDocType;
        }

        $fieldLabels = [
            'title' => 'Judul',
            'doc_type' => 'Jenis',
            'parent_mou' => 'Induk',
            'doc_number' => 'No. UNIPAR',
            'partner_doc_number' => 'No. Mitra',
            'unit' => 'Unit',
            'partner_name' => 'Mitra',
            'first_party_signer' => 'Penandatangan UNIPAR',
            'first_party_position' => 'Jabatan UNIPAR',
            'pic_first_party' => 'PIC UNIPAR',
            'second_party_signer' => 'Penandatangan Mitra',
            'second_party_position' => 'Jabatan Mitra',
            'pic_second_party' => 'PIC Mitra',
            'scope' => 'Ruang Lingkup',
            'nominal_value' => 'Perkiraan Nilai',
            'description' => 'Deskripsi',
            'validity' => 'Masa Berlaku',
            'start_date' => 'Tgl Mulai',
            'end_date' => 'Tgl Akhir',
        ];
        $diffItems = [];
        foreach ($fieldLabels as $key => $label) {
            if (!array_key_exists($key, $updateData)) {
                continue;
            }
            $oldRaw = $document->{$key};
            $oldStr = ($oldRaw instanceof \Carbon\CarbonInterface) ? $oldRaw->format('Y-m-d') : trim((string)($oldRaw ?? ''));
            $newStr = trim((string)($updateData[$key] ?? ''));
            if ($oldStr !== $newStr) {
                $diffItems[] = $label . ': "' . ($oldStr ?: '-') . '" → "' . ($newStr ?: '-') . '"';
            }
        }

        // Sinkronisasi aman ke Master Data Mitra sebelum menyimpan dokumen agar nama & kategori kanonis
        if (!$isFrozen && $request->filled('partner_name')) {
            $resolvedPartner = Partner::syncFromDocument(
                preg_replace('/\s+/', ' ', trim((string)$request->input('partner_name'))),
                $category,
                $updateData['pic_second_party'] ?? null,
                $updateData['scope'] ?? null
            );
            $updateData['partner_name'] = $resolvedPartner->name;
            $updateData['partner_category'] = $resolvedPartner->category;
        }

        $document->update($updateData);

        $changeSummary = count($diffItems) > 0
            ? ' Perubahan: [' . implode('; ', $diffItems) . '].'
            : ' (Tidak ada perubahan nilai field).';

        AuditTrail::create([
            'document_id' => $document->id,
            'actor' => 'Pengguna (' . $activeRole . ')',
            'role' => $activeRole,
            'event' => 'UPDATE_INFO',
            'from_status' => $document->status,
            'to_status' => $document->status,
            'notes' => 'Pembaruan informasi dokumen kerja sama.' . $changeSummary . ($isFrozen ? ' (Data pokok perjanjian dikunci setelah disetujui)' : ''),
            'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
        ]);

        return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id])
            ->with('flash', [
                'type' => 'success',
                'msg' => 'Informasi umum dokumen ' . $document->doc_id . ' berhasil diperbarui.'
            ]);
    }

    /**
     * Unggah Berkas Dokumen (Draf, Naskah Asli, Proposal, Rencana Kegiatan, Pendukung, atau Laporan Pelaksanaan)
     */
    public function uploadDocumentFile(Request $request)
    {
        $docId = $request->input('doc_id');
        $document = Document::where('doc_id', $docId)->orWhere('id', $docId)->firstOrFail();
        $activeRole = $this->resolveActiveRole();
        $isAdminMaster = in_array($activeRole, ['MASTER', 'ADMIN'], true);

        $isInReviewOrSignLockUpload = in_array($document->status, ['REVIEW', 'VERIFIED', 'LEGAL_REVIEW', 'APPROVED'], true);
        if ($isInReviewOrSignLockUpload) {
            $errFlash = [
                'type' => 'danger',
                'msg' => 'Akses dikunci: Dokumen ' . $document->doc_id . ' sedang dalam tahap Pemeriksaan / Siap Tanda Tangan. Unggah atau perubahan berkas melalui halaman detail dibekukan untuk mencegah ketidaksinkronan naskah.'
            ];
            if ((int) $request->input('redirect_menu') === 3) {
                return redirect()->route('simkerma.index', ['menu' => 3, 'open_attachments' => $document->doc_id])->with('flash', $errFlash);
            }
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'docs'])->with('flash', $errFlash);
        }

        $isOwningUnitDraftUpload = $activeRole === 'UNIT'
            && $document->status === 'DRAFT'
            && (!auth()->check() || $document->belongsToUnitUser(auth()->user()));

        if (!$isAdminMaster && !$isOwningUnitDraftUpload) {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'docs'])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Hanya Unit Pengusul pemilik naskah (saat berstatus DRAFT) atau Administrator yang dapat mengunggah atau merevisi berkas draf.'
                ]);
        }

        $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:15360',
            'file_type' => 'required|in:draft,signed,proposal,rencana_kegiatan,dokumen_pendukung,laporan_pelaksanaan',
        ], [
            'file.required' => 'Silakan pilih berkas yang akan diunggah.',
            'file.mimes' => 'Format berkas diperbolehkan: PDF, Word, Excel, atau JPG/PNG.',
            'file.max' => 'Ukuran berkas maksimal 15 MB.',
        ]);

        $fileType = $request->input('file_type', 'draft');
        if (!$isAdminMaster && $fileType === 'signed') {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'docs'])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Unggah naskah asli bertandatangan hanya dilakukan pada tahap pengesahan oleh Pimpinan/Admin.'
                ]);
        }

        $dest = public_path('uploads/documents');
        if (!file_exists($dest)) {
            mkdir($dest, 0777, true);
        }

        $uploadedFile = $request->file('file');
        $typeLabel = 'Berkas';

        if ($fileType === 'draft' && $uploadedFile) {
            $ext = strtolower($uploadedFile->getClientOriginalExtension());
            $filename = 'draf_' . strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id)) . '_' . time() . '.' . $ext;
            $uploadedFile->move($dest, $filename);
            if ($ext === 'docx' || $ext === 'doc') {
                $document->docx_path = 'uploads/documents/' . $filename;
            } else {
                $document->draft_file = 'uploads/documents/' . $filename;
            }
            $document->save();
            $typeLabel = 'Naskah Draf Pengusul';
        } elseif ($fileType === 'signed' && $uploadedFile) {
            $ext = strtolower($uploadedFile->getClientOriginalExtension());
            $filename = 'signed_' . strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id)) . '_' . time() . '.' . $ext;
            $uploadedFile->move($dest, $filename);
            $document->signed_file = 'uploads/documents/' . $filename;
            $document->save();
            $typeLabel = 'Naskah Asli Bertandatangan';
        } elseif ($uploadedFile) {
            $categoryMap = [
                'proposal' => ['PROPOSAL', 'Proposal Kerja Sama'],
                'rencana_kegiatan' => ['RENCANA_KEGIATAN', 'Rencana Kegiatan / TOR'],
                'dokumen_pendukung' => ['DOKUMEN_PENDUKUNG', 'Dokumen Pendukung'],
                'laporan_pelaksanaan' => ['LAPORAN_PELAKSANAAN', 'Laporan Pelaksanaan'],
            ];
            [$categoryEnum, $typeLabel] = $categoryMap[$fileType] ?? ['DOKUMEN_PENDUKUNG', 'Dokumen Pendukung'];
            $customTitle = trim((string)$request->input('attachment_title', ''));
            $this->saveDocumentAttachment($document, $uploadedFile, $categoryEnum, $customTitle ?: null, $activeRole);
        }

        AuditTrail::create([
            'document_id' => $document->id,
            'actor' => 'Pengguna (' . $activeRole . ')',
            'role' => $activeRole,
            'event' => 'UPLOAD_FILE',
            'from_status' => $document->status,
            'to_status' => $document->status,
            'notes' => 'Pengunggahan berkas ' . $typeLabel . ' (' . $uploadedFile->getClientOriginalName() . ') berhasil.',
            'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
        ]);

        if ((int)$request->input('redirect_menu') === 3) {
            return redirect()->route('simkerma.index', [
                    'menu' => 3,
                    'open_attachments' => $document->doc_id,
                ])
                ->with('flash', [
                    'type' => 'success',
                    'msg' => $typeLabel . ' untuk ' . $document->doc_id . ' berhasil diunggah.'
                ]);
        }

        return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'docs'])
            ->with('flash', [
                'type' => 'success',
                'msg' => $typeLabel . ' berhasil diunggah.'
            ]);
    }

    /**
     * Hapus Lampiran Pendukung / Proposal / Rencana Kegiatan dari Repositori
     */
    public function deleteDocumentAttachment(Request $request)
    {
        $request->validate([
            'attachment_id' => 'required|exists:document_attachments,id',
        ]);

        $attachment = DocumentAttachment::with('document')->findOrFail($request->input('attachment_id'));
        $document = $attachment->document;
        $activeRole = $this->resolveActiveRole();
        $isAdminMaster = in_array($activeRole, ['MASTER', 'ADMIN'], true);

        $isInReviewOrSignLockAtt = $document && in_array($document->status, ['REVIEW', 'VERIFIED', 'LEGAL_REVIEW', 'APPROVED'], true);
        if ($isInReviewOrSignLockAtt) {
            $errFlash = [
                'type' => 'danger',
                'msg' => 'Akses dikunci: Lampiran pada dokumen ' . $document->doc_id . ' tidak dapat dihapus ketika sedang dalam tahap Pemeriksaan / Siap Tanda Tangan.'
            ];
            if ((int) $request->input('redirect_menu') === 3) {
                return redirect()->route('simkerma.index', ['menu' => 3, 'open_attachments' => $document->doc_id])->with('flash', $errFlash);
            }
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id, 'tab' => 'docs'])->with('flash', $errFlash);
        }

        $isOwningUnitDraftAttachment = $activeRole === 'UNIT'
            && $document
            && $document->status === 'DRAFT'
            && (!auth()->check() || $document->belongsToUnitUser(auth()->user()));

        if (!$isAdminMaster && !$isOwningUnitDraftAttachment) {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document ? $document->doc_id : null, 'tab' => 'docs'])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Akses dibatasi: Hanya Unit Pengusul pemilik naskah (saat berstatus DRAFT) atau Administrator yang dapat menghapus lampiran dokumen.'
                ]);
        }

        if ($attachment->file_path) {
            $fullPath = public_path($attachment->file_path);
            if (file_exists($fullPath) && is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        $deletedTitle = $attachment->title ?: $attachment->original_name ?: $attachment->category_label;
        $attachment->delete();

        if ($document) {
            AuditTrail::create([
                'document_id' => $document->id,
                'actor' => 'Pengguna (' . $activeRole . ')',
                'role' => $activeRole,
                'event' => 'DELETE_ATTACHMENT',
                'from_status' => $document->status,
                'to_status' => $document->status,
                'notes' => 'Penghapusan lampiran: ' . $deletedTitle . '.',
                'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
            ]);
        }

        if ((int)$request->input('redirect_menu') === 3) {
            return redirect()->route('simkerma.index', [
                    'menu' => 3,
                    'open_attachments' => $document ? $document->doc_id : null,
                ])
                ->with('flash', ['type' => 'warning', 'msg' => "Lampiran '{$deletedTitle}' berhasil dihapus."]);
        }

        return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document ? $document->doc_id : null, 'tab' => 'docs'])
            ->with('flash', ['type' => 'warning', 'msg' => "Lampiran '{$deletedTitle}' berhasil dihapus."]);
    }

    /**
     * Helper terpusat untuk menyimpan berkas lampiran multi-kategori (Proposal, Rencana, Pendukung)
     */
    private function saveDocumentAttachment(Document $document, \Illuminate\Http\UploadedFile $file, string $category, ?string $title, string $actor): DocumentAttachment
    {
        $dest = public_path('uploads/attachments');
        if (!file_exists($dest)) {
            mkdir($dest, 0777, true);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $origName = $file->getClientOriginalName();
        $size = $file->getSize();
        $safePrefix = strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id . '_' . $category));
        $filename = $safePrefix . '_' . time() . '_' . Str::random(4) . '.' . $ext;
        $file->move($dest, $filename);

        return DocumentAttachment::create([
            'document_id' => $document->id,
            'category' => $category,
            'title' => $title ?: pathinfo($origName, PATHINFO_FILENAME),
            'file_path' => 'uploads/attachments/' . $filename,
            'original_name' => $origName,
            'file_size' => $size,
            'uploaded_by' => $actor,
        ]);
    }

    /**
     * Simpan Pencatatan Dokumen Kerja Sama Lampau (Legacy / Pra-Sistem)
     */
    public function storeLegacy(Request $request)
    {
        if ($resp = $this->requireAdminOrMaster(4, 'mencatat dokumen kerja sama lampau')) {
            return $resp;
        }
        // Validasi field wajib pencatatan kerja sama lampau
        $firstPartySigner = trim((string)$request->input('first_party_signer'));
        $secondPartySigner = trim((string)$request->input('second_party_signer'));

        if (empty($firstPartySigner) || empty($secondPartySigner)) {
            return redirect()->back()->with('flash', [
                'type' => 'danger',
                'msg' => 'Gagal menyimpan: Penandatangan Pihak I dan Penandatangan Pihak II wajib diisi.'
            ]);
        }

        if (!$request->hasFile('signed_file')) {
            return redirect()->back()->with('flash', [
                'type' => 'danger',
                'msg' => 'Gagal menyimpan: Berkas Scan Naskah Asli (PDF) wajib diunggah untuk pencatatan kerja sama lampau.'
            ]);
        }

        $uploadedFile = $request->file('signed_file');
        $ext = strtolower($uploadedFile->getClientOriginalExtension());
        if ($ext !== 'pdf') {
            return redirect()->back()->with('flash', [
                'type' => 'danger',
                'msg' => 'Gagal menyimpan: Berkas Scan Naskah Asli harus berformat PDF.'
            ]);
        }

        [$newId, $regId] = $this->generateUniqueDocId();
        $docType = $request->input('doc_type', 'MoU');
        $partnerName = preg_replace('/\s+/', ' ', trim((string)$request->input('partner_name', 'Mitra Lampau'))) ?: 'Mitra Lampau';
        $rawDocNumber = trim((string)$request->input('doc_number', ''));
        $docNumber = ($rawDocNumber !== '') ? $rawDocNumber : '-';
        $rawPartnerDocNumber = trim((string)$request->input('partner_doc_number', ''));
        $partnerDocNumber = ($rawPartnerDocNumber !== '') ? $rawPartnerDocNumber : '-';
        $title = $request->input('title', 'Kerja Sama ' . $docType . ' dengan ' . $partnerName);
        $activeRole = session('active_role', 'MASTER');

        $startDate = $request->input('start_date') ?: null;
        $endDate = $request->input('end_date') ?: null;
        $validityYears = $request->input('validity_years');
        $validity = $request->input('validity');

        if (!empty($validityYears)) {
            $validity = ((int)$validityYears) . ' Tahun';
            if ($startDate && empty($endDate)) {
                try {
                    $endDate = \Carbon\Carbon::parse($startDate)->addYears((int)$validityYears)->format('Y-m-d');
                } catch (\Exception $e) {}
            }
        } elseif (empty($validity)) {
            if ($startDate && $endDate) {
                try {
                    $start = \Carbon\Carbon::parse($startDate);
                    $end = \Carbon\Carbon::parse($endDate);
                    $years = $start->diffInYears($end);
                    if ($years >= 1) {
                        $validity = $years . ' Tahun';
                    } else {
                        $months = $start->diffInMonths($end);
                        $validity = ($months > 0 ? $months : 1) . ' Bulan';
                    }
                } catch (\Exception $e) {
                    $validity = '3 Tahun';
                }
            } else {
                $validity = '3 Tahun';
            }
        }

        // Tentukan Status Awal Dokumen Lampau:
        // Jika tanggal berakhir sudah lewat -> EXPIRED, jika masih berlaku -> ACTIVE
        $today = now()->format('Y-m-d');
        $initialStatus = 'ACTIVE';
        if ($endDate && $endDate < $today) {
            $initialStatus = 'EXPIRED';
        }

        // Ruang Lingkup Tridharma / Kemitraan (Multi-select Checkbox)
        $rawScope = $request->input('scope');
        if (is_array($rawScope) && count($rawScope) > 0) {
            $scope = implode(', ', $rawScope);
        } elseif (is_string($rawScope) && trim($rawScope) !== '') {
            $scope = trim($rawScope);
        } else {
            $scope = 'Pendidikan, Penelitian, Pengabdian kepada Masyarakat, Pengembangan SDM';
        }

        $paperSize = $request->input('paper_size', 'A4') ?: 'A4';
        $warningThreshold = 'H-90 Hari (3 Bulan)';
        $unit = $request->input('unit') ?: 'Biro Kerja Sama & Urusan Internasional (BKUI)';
        $category = $request->input('category') ?: 'DUDI / Swasta';
        $parentMou = $request->input('parent_mou') ?: '-';

        $doc = DB::transaction(function () use (
            $request, $newId, $regId, $docType, $partnerName, $docNumber,
            $partnerDocNumber, $parentMou, $activeRole, $title,
            $firstPartySigner, $secondPartySigner, $startDate, $endDate,
            $validity, $scope, $paperSize, $warningThreshold, $initialStatus,
            $unit, $category
        ) {
            $resolvedPartner = Partner::syncFromDocument(
                $partnerName,
                $category,
                $request->input('pic_second_party'),
                $scope
            );

            $document = Document::create([
                'doc_id' => $newId,
                'reg_id' => $regId,
                'doc_number' => $docNumber,
                'partner_doc_number' => $partnerDocNumber,
                'track' => 'Dokumen Lampau (Legacy)',
                'title' => $title,
                'unit' => $unit,
                'first_party_signer' => $firstPartySigner,
                'collab_unit' => null,
                'partner_name' => $resolvedPartner->name,
                'partner_category' => $resolvedPartner->category,
                'second_party_signer' => $secondPartySigner,
                'pic_first_party' => $request->input('pic_first_party'),
                'pic_second_party' => $request->input('pic_second_party'),
                'doc_type' => $docType,
                'paper_size' => $paperSize,
                'parent_mou' => $parentMou ?: '-',
                'scope' => $scope,
                'description' => $request->input('description') ?: 'Dokumen kerja sama lampau yang telah ditandatangani sebelum implementasi SIMKERMA UNIPAR.',
                'validity' => $validity,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'date_approved' => $startDate,
                'date_signed' => $startDate,
                'nominal_value' => $request->input('nominal_value'),
                'warning_threshold' => $warningThreshold,
                'status' => $initialStatus,
                'is_legacy' => true,
                'draft_file' => 'legacy_' . strtolower(str_replace([' ', '/', '-'], '_', $newId)) . '.pdf',
                'signed_file' => null,
                'notes' => 'Pencatatan arsip kerja sama lampau (pra-sistem).',
            ]);

            // Handle Berkas Upload Scan Asli (PDF)
            if ($request->hasFile('signed_file')) {
                $uploaded = $request->file('signed_file');
                $ext = strtolower($uploaded->getClientOriginalExtension());
                $dest = public_path('uploads/documents');
                if (!file_exists($dest)) {
                    mkdir($dest, 0777, true);
                }
                $filename = 'signed_legacy_' . strtolower(str_replace([' ', '/', '-'], '_', $newId)) . '_' . time() . '.' . $ext;
                $uploaded->move($dest, $filename);
                $document->signed_file = 'uploads/documents/' . $filename;
                $document->save();
            }

            // Handle Lampiran Opsional (Proposal, Rencana Kegiatan, & Dokumen Pendukung)
            if ($request->hasFile('proposal_file')) {
                $this->saveDocumentAttachment($document, $request->file('proposal_file'), 'PROPOSAL', 'Proposal Pengajuan Kerja Sama', $activeRole);
            }
            if ($request->hasFile('rencana_file')) {
                $this->saveDocumentAttachment($document, $request->file('rencana_file'), 'RENCANA_KEGIATAN', 'Rencana Kegiatan / TOR', $activeRole);
            }
            if ($request->hasFile('supporting_files')) {
                foreach ((array) $request->file('supporting_files') as $supFile) {
                    if ($supFile && $supFile->isValid()) {
                        $this->saveDocumentAttachment($document, $supFile, 'DOKUMEN_PENDUKUNG', null, $activeRole);
                    }
                }
            }

            AuditTrail::create([
                'document_id' => $document->id,
                'actor' => 'Pencatatan Dokumen Lampau (' . $activeRole . ')',
                'role' => $activeRole,
                'event' => 'RECORD_HISTORICAL_DATA',
                'from_status' => '-',
                'to_status' => $initialStatus,
                'notes' => 'Pencatatan naskah kerja sama lampau (pra-sistem) ' . $docType . ' bersama ' . $resolvedPartner->name . ' (' . $docNumber . '). Status awal ditetapkan: ' . $initialStatus . '.',
                'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
            ]);

            return $document;
        });

        session(['selected_doc_id' => $doc->doc_id]);

        $this->createNotification(
            $doc,
            'Pengajuan Dokumen Baru',
            "Draf {$doc->doc_type} baru ({$doc->doc_id}) bersama mitra {$doc->partner_name} berhasil dibuat oleh {$doc->unit}.",
            'info',
            'bi-file-earmark-plus'
        );

        return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id])
            ->with('flash', [
                'type' => 'success',
                'msg' => 'Kerja sama lama ' . $doc->doc_id . ' (' . $doc->doc_number . ') berhasil dicatat dengan status ' . FSMWorkflowEngineService::getStatusLabel($doc->status) . '.'
            ]);
    }

    /**
     * Reaktivasi / Perpanjangan Dokumen Kembali ke Status DRAFT
     */
    public function renewDraft(Request $request)
    {
        if ($resp = $this->requireAdminOrMaster(4, 'mengajukan perpanjangan atau adendum')) {
            return $resp;
        }
        $docId = $request->input('doc_id');
        $document = Document::where('doc_id', $docId)->orWhere('id', $docId)->firstOrFail();
        $activeRole = $this->resolveActiveRole();
        $actorTitle = match ($activeRole) {
            'LEGAL' => 'Tim Telaah Legal',
            'LEADER' => 'Pimpinan Rektorat',
            'SYSTEM' => 'Scheduler Otomasi',
            'MASTER' => 'Role Master (Super Admin)',
            'ADMIN' => 'Administrator SIMKERMA',
            default => 'Unit Pengusul (' . $document->unit . ')',
        };

        $notes = $request->input('notes', 'Inisiasi perpanjangan / reaktivasi naskah kerja sama kembali ke status DRAFT.');

        try {
            $this->fsmService->transition($document, 'RENEW', $activeRole, $actorTitle, $notes);

            $this->createNotification(
                $document,
                'Inisiasi Perpanjangan / Reaktivasi',
                "Dokumen {$document->doc_id} berhasil diperpanjang / direaktivasi kembali ke status DRAFT oleh {$actorTitle}.",
                'info',
                'bi-arrow-repeat'
            );

            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'success',
                    'msg' => 'Dokumen ' . $document->doc_id . ' berhasil diperpanjang / diaktifkan kembali ke tahap Draf Usulan. Anda dapat memperbarui draf dan ketentuan naskah.'
                ]);
        } catch (\Exception $e) {
            return redirect()->route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => 'Gagal memperbarui status: ' . $e->getMessage()
                ]);
        }
    }

    /**
     * Safe Exit: Batalkan siklus Adendum dan pulihkan naskah ke status aktif semula
     */
    public function cancelAddendum(Request $request)
    {
        if ($resp = $this->requireAdminOrMaster(4, 'membatalkan siklus adendum')) {
            return $resp;
        }
        $docId = $request->input('doc_id');
        $document = Document::where('doc_id', $docId)->orWhere('id', $docId)->firstOrFail();
        $activeRole = $this->resolveActiveRole();
        $actorTitle = match ($activeRole) {
            'LEGAL' => 'Tim Telaah Legal',
            'LEADER' => 'Pimpinan Rektorat',
            'SYSTEM' => 'Scheduler Otomasi',
            'MASTER' => 'Role Master (Super Admin)',
            'ADMIN' => 'Administrator SIMKERMA',
            default => 'Unit Pengusul (' . $document->unit . ')',
        };

        $reason = $request->input('notes');

        try {
            $oldStatus = $document->status;
            $this->fsmService->cancelAddendum($document, $activeRole, $actorTitle, $reason);

            $restoredLabel = FSMWorkflowEngineService::getStatusLabel($document->status);
            $this->createNotification(
                $document,
                'Siklus Adendum Dibatalkan',
                "Proses adendum untuk {$document->doc_id} dibatalkan oleh {$actorTitle}. Status dokumen dipulihkan ke {$restoredLabel}.",
                'info',
                'bi-arrow-counterclockwise'
            );

            $redirectMenu = $request->input('redirect_view') === 'detail' ? 3 : 4;
            $routeParams = ['menu' => $redirectMenu, 'doc' => $document->doc_id];
            if ($redirectMenu === 3) {
                $routeParams['view'] = 'detail';
            }

            return redirect()->route('simkerma.index', $routeParams)
                ->with('flash', [
                    'type' => 'success',
                    'msg' => "Proses adendum untuk {$document->doc_id} berhasil dibatalkan. Naskah dipulihkan utuh ke status {$restoredLabel}."
                ]);
        } catch (IllegalTransitionException $e) {
            return redirect()->route('simkerma.index', ['menu' => 4, 'doc' => $document->doc_id])
                ->with('flash', [
                    'type' => 'danger',
                    'msg' => $e->getMessage()
                ]);
        }
    }

    /**
     * API Pencarian Direktori Perguruan Tinggi (PDDikti) untuk Hybrid Smart Combobox
     */
    public function searchUniversities(Request $request)
    {
        $query = strtolower(trim($request->query('q', '')));
        $limit = (int)$request->query('limit', 25);
        if ($limit < 1 || $limit > 100) {
            $limit = 25;
        }

        $phpPath = database_path('data/perguruan_tinggi.php');
        if (!file_exists($phpPath)) {
            $phpPath = storage_path('app/perguruan_tinggi.php');
        }

        if (file_exists($phpPath)) {
            $allPt = require $phpPath;
        } else {
            $jsonPath = storage_path('app/perguruan_tinggi.json');
            $allPt = file_exists($jsonPath) ? (json_decode(file_get_contents($jsonPath), true) ?: []) : [];
        }

        if (empty($allPt)) {
            return response()->json([]);
        }

        $registeredByNorm = Partner::all(['id', 'name', 'category', 'status_verification'])
            ->keyBy(fn($p) => Partner::normalizeNameForMatch($p->name));

        $formatPt = function(array $pt) use ($registeredByNorm): array {
            $name = $pt['nama'] ?? '';
            $reg = $registeredByNorm->get(Partner::normalizeNameForMatch($name));
            return [
                'id' => $name,
                'text' => $name,
                'nama' => $name,
                'kode' => $pt['kode'] ?? '',
                'bentuk' => $pt['bentuk'] ?? 'Universitas',
                'kota' => $pt['kabupatenKota'] ?? 'Kota Manado',
                'provinsi' => $pt['provinsi'] ?? 'Sulawesi Utara',
                'kelompok' => $pt['kelompok'] ?? 'PTS',
                'is_registered' => (bool) $reg,
                'source' => $reg ? 'DATABASE_MASTER' : 'PDDIKTI',
                'category' => $reg ? $reg->category : 'Perguruan Tinggi Dalam Negeri',
                'status_verification' => $reg ? ($reg->status_verification ?: 'Belum Diverifikasi') : null,
            ];
        };

        if (empty($query)) {
            // Berikan saran prioritas: Kampus lokal Sulawesi Utara & mitra populer
            $priorities = [
                'universitas sam ratulangi',
                'universitas negeri manado',
                'universitas parna raya',
                'universitas katolik de la salle',
                'universitas pembangunan indonesia',
                'universitas prisma',
                'universitas sariputra indonesia tomohon',
                'politeknik negeri manado',
                'universitas bina mandiri gorontalo',
                'universitas ichsan gorontalo',
                'universitas indonesia',
                'institut teknologi bandung',
                'universitas gadjah mada',
                'universitas telkom',
            ];

            $results = [];
            foreach ($allPt as $pt) {
                $nameLower = strtolower($pt['nama'] ?? '');
                $provLower = strtolower($pt['provinsi'] ?? '');
                if (in_array($nameLower, $priorities) || str_contains($provLower, 'sulawesi utara')) {
                    $results[] = $formatPt($pt);
                    if (count($results) >= $limit) {
                        break;
                    }
                }
            }
            return response()->json($results);
        }

        $results = [];
        $words = array_filter(explode(' ', $query));

        foreach ($allPt as $pt) {
            $name = $pt['nama'] ?? '';
            $kota = $pt['kabupatenKota'] ?? '';
            $prov = $pt['provinsi'] ?? '';
            $kode = $pt['kode'] ?? '';
            $singkatan = $pt['singkatan'] ?? '';

            $searchStr = strtolower($name . ' ' . $kota . ' ' . $prov . ' ' . $kode . ' ' . $singkatan);

            $matched = true;
            foreach ($words as $w) {
                if (!str_contains($searchStr, $w)) {
                    $matched = false;
                    break;
                }
            }

            if ($matched) {
                $results[] = $formatPt($pt);
                if (count($results) >= $limit) {
                    break;
                }
            }
        }

        return response()->json($results);
    }

    /**
     * API Pencarian Master Data Mitra (Menu 02) untuk Mitra Non-PT / Swasta / Pemda / Luar Negeri
     */
    public function searchPartners(Request $request)
    {
        $query = trim((string)$request->query('q', ''));
        $category = trim((string)$request->query('category', ''));
        $limit = (int)$request->query('limit', 25);
        if ($limit < 1 || $limit > 100) $limit = 25;

        $dbQuery = Partner::query();

        if (!empty($query)) {
            $dbQuery->where(function($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('city', 'like', "%{$query}%")
                  ->orWhere('category', 'like', "%{$query}%");
            });
        }

        $partners = $dbQuery->orderBy('name', 'asc')->get();

        if (!empty($category) && stripos($category, 'semua') === false) {
            $targetGroup = Partner::normalizeCategoryGroup($category);
            $partners = $partners->filter(function($p) use ($category, $targetGroup) {
                return strcasecmp((string)$p->category, $category) === 0
                    || Partner::normalizeCategoryGroup($p->category) === $targetGroup;
            })->values();
        }

        $results = $partners->take($limit)->map(function($p) {
            return [
                'id' => $p->name,
                'text' => $p->name,
                'nama' => $p->name,
                'kode' => 'ID-' . str_pad($p->id, 4, '0', STR_PAD_LEFT),
                'bentuk' => $p->category,
                'category' => $p->category,
                'kota' => $p->city ?: 'Kota Manado',
                'provinsi' => $p->scope_coverage,
                'status_verification' => $p->status_verification ?: 'Belum Diverifikasi',
                'kelompok' => 'MITRA-UNIPAR',
                'source' => 'DATABASE_MASTER'
            ];
        })->values();

        return response()->json($results);
    }

    /**
     * Helper untuk membuat notifikasi sistem in-app
     */
    protected function createNotification($document, string $title, string $message, string $type = 'info', string $icon = 'bi-bell-fill', string $targetRole = 'ALL'): AppNotification
    {
        return AppNotification::create([
            'document_id' => $document?->id,
            'doc_id' => $document?->doc_id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'icon' => $icon,
            'link' => $document ? route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $document->doc_id]) : null,
            'target_role' => $targetRole,
            'is_read' => false,
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai dibaca dan redirect ke dokumen terkait
     */
    public function markNotificationAsRead(Request $request, $id = null)
    {
        if ($id) {
            $notif = AppNotification::find($id);
            if ($notif) {
                $notif->update(['is_read' => true]);
                if ($notif->link) {
                    return redirect($notif->link);
                }
            }
        }
        return back();
    }

    /**
     * Tandai seluruh notifikasi sebagai telah dibaca
     */
    public function markAllNotificationsAsRead()
    {
        AppNotification::where('is_read', false)->update(['is_read' => true]);
        return back()->with('flash', [
            'type' => 'success',
            'msg' => 'Seluruh pemberitahuan sistem telah ditandai sebagai dibaca.'
        ]);
    }

    // =========================================================================
    // 8. PUSAT TEMPLATE NASKAH & PANDUAN SOP (WF-08)
    // =========================================================================

    public function storeTemplate(Request $request)
    {
        if ($resp = $this->requireAdminOrMaster(8, 'menambah template resmi')) {
            return $resp;
        }
        $activeRole = $this->resolveActiveRole();

        $request->validate([
            'title' => 'required|string|max:255',
            'doc_type' => 'required|string|max:40',
            'scope_tier' => 'required|string|max:40',
            'version' => 'nullable|string|max:40',
            'description' => 'nullable|string|max:1000',
            'template_file' => 'nullable|file|mimes:docx,doc,pdf|max:15360',
        ]);

        $filePath = null;
        $origName = null;
        if ($request->hasFile('template_file')) {
            $file = $request->file('template_file');
            $dest = public_path('uploads/templates');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $ext = strtolower($file->getClientOriginalExtension());
            $fname = 'tpl_' . Str::slug($request->input('title'), '_') . '_' . time() . '.' . $ext;
            $file->move($dest, $fname);
            $filePath = 'uploads/templates/' . $fname;
            $origName = $file->getClientOriginalName();
        }

        $actorName = auth()->check() ? auth()->user()->name : FSMWorkflowEngineService::getRoleLabel($activeRole);
        DocumentTemplate::create([
            'title' => trim((string) $request->input('title')),
            'doc_type' => $request->input('doc_type'),
            'scope_tier' => $request->input('scope_tier'),
            'version' => trim((string) $request->input('version')) ?: 'v1.0 Resmi',
            'description' => trim((string) $request->input('description')) ?: null,
            'file_path' => $filePath,
            'original_name' => $origName,
            'uploaded_by' => $actorName,
            'is_active' => true,
        ]);

        return redirect()->route('simkerma.index', ['menu' => 8])->with('flash', [
            'type' => 'success',
            'msg' => 'Template naskah "' . $request->input('title') . '" berhasil ditambahkan ke Pusat Template.'
        ]);
    }

    public function downloadTemplate(int $id, TemplateDocxBuilderService $builder)
    {
        $template = DocumentTemplate::findOrFail($id);
        $template->increment('download_count');

        if ($template->hasUploadedFile()) {
            $downloadName = $template->original_name ?: basename((string) $template->file_path);
            return response()->download(public_path($template->file_path), $downloadName);
        }

        $binary = $builder->buildDocxBinary($template, SystemSetting::getAllKeyed());
        $filename = TemplateDocxBuilderService::cleanDownloadName($template);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function deleteTemplate(Request $request)
    {
        $activeRole = session('active_role', auth()->check() ? auth()->user()->role : 'ADMIN');
        if (!in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return redirect()->route('simkerma.index', ['menu' => 8])->with('flash', [
                'type' => 'danger',
                'msg' => 'Akses dibatasi: Hanya Administrator yang dapat menghapus template naskah.'
            ]);
        }

        $request->validate(['template_id' => 'required|exists:document_templates,id']);
        $tpl = DocumentTemplate::findOrFail($request->input('template_id'));
        $title = $tpl->title;
        if ($tpl->hasUploadedFile()) {
            @unlink(public_path($tpl->file_path));
        }
        $tpl->delete();

        return redirect()->route('simkerma.index', ['menu' => 8])->with('flash', [
            'type' => 'warning',
            'msg' => "Template '{$title}' telah dihapus dari repositori."
        ]);
    }

    // =========================================================================
    // 9. KONFIGURASI SISTEM, PENGGUNA & MASTER UNIT (WF-09)
    // =========================================================================

    private function guardMenu9Admin(): ?\Illuminate\Http\RedirectResponse
    {
        return $this->requireAdminOrMaster(9, 'mengelola akun, unit, dan parameter sistem');
    }

    public function storeUser(Request $request)
    {
        if ($resp = $this->guardMenu9Admin()) {
            return $resp;
        }

        $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email',
            'role' => 'required|in:ADMIN,UNIT,LEGAL,LEADER',
            'unit' => 'nullable|string|max:191',
            'phone' => 'nullable|string|max:40',
            'password' => 'required|string|min:6|max:100',
        ]);

        User::create([
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'role' => $request->input('role'),
            'unit' => trim((string) $request->input('unit')) ?: null,
            'phone' => trim((string) $request->input('phone')) ?: null,
            'password' => Hash::make($request->input('password')),
        ]);

        return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'users'])->with('flash', [
            'type' => 'success',
            'msg' => 'Akun pengguna internal "' . $request->input('name') . '" berhasil dibuat.'
        ]);
    }

    public function updateUser(Request $request)
    {
        if ($resp = $this->guardMenu9Admin()) {
            return $resp;
        }

        $userId = (int) $request->input('user_id');
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email,' . $userId,
            'role' => 'required|in:ADMIN,UNIT,LEGAL,LEADER',
            'unit' => 'nullable|string|max:191',
            'phone' => 'nullable|string|max:40',
            'password' => 'nullable|string|min:6|max:100',
        ]);

        $user = User::findOrFail($userId);
        if ($user->role === 'ADMIN' && $request->input('role') !== 'ADMIN' && User::where('role', 'ADMIN')->count() <= 1) {
            return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'users'])->with('flash', [
                'type' => 'danger',
                'msg' => 'Penolakan sistem: Minimal 1 akun Administrator harus tetap aktif.'
            ]);
        }

        $payload = [
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'role' => $request->input('role'),
            'unit' => trim((string) $request->input('unit')) ?: null,
            'phone' => trim((string) $request->input('phone')) ?: null,
        ];
        if ($request->filled('password')) {
            $payload['password'] = Hash::make($request->input('password'));
        }
        $user->update($payload);

        return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'users'])->with('flash', [
            'type' => 'success',
            'msg' => 'Data pengguna "' . $user->name . '" berhasil diperbarui.'
        ]);
    }

    public function deleteUser(Request $request)
    {
        if ($resp = $this->guardMenu9Admin()) {
            return $resp;
        }

        $request->validate(['user_id' => 'required|exists:users,id']);
        $user = User::findOrFail($request->input('user_id'));

        if (auth()->check() && (int) auth()->id() === (int) $user->id) {
            return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'users'])->with('flash', [
                'type' => 'danger',
                'msg' => 'Akun yang sedang aktif login tidak dapat dihapus sendiri.'
            ]);
        }
        if ($user->role === 'ADMIN' && User::where('role', 'ADMIN')->count() <= 1) {
            return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'users'])->with('flash', [
                'type' => 'danger',
                'msg' => 'Penolakan sistem: Minimal 1 akun Administrator harus tetap tersedia.'
            ]);
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'users'])->with('flash', [
            'type' => 'warning',
            'msg' => "Akun pengguna '{$name}' telah dihapus."
        ]);
    }

    public function storeUnit(Request $request)
    {
        if ($resp = $this->guardMenu9Admin()) {
            return $resp;
        }

        $request->validate([
            'code' => 'nullable|string|max:30',
            'name' => 'required|string|max:191|unique:campus_units,name',
            'level' => 'required|string|max:60',
        ], [
            'name.unique' => 'Nama unit tersebut sudah terdaftar dalam Master Unit.',
        ]);

        CampusUnit::create([
            'code' => strtoupper(trim((string) $request->input('code'))) ?: null,
            'name' => trim((string) $request->input('name')),
            'level' => $request->input('level'),
            'is_active' => true,
        ]);

        return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'units'])->with('flash', [
            'type' => 'success',
            'msg' => 'Unit "' . $request->input('name') . '" berhasil ditambahkan dan tersedia di seluruh form pengajuan.'
        ]);
    }

    public function toggleUnit(Request $request)
    {
        if ($resp = $this->guardMenu9Admin()) {
            return $resp;
        }

        $request->validate(['unit_id' => 'required|exists:campus_units,id']);
        $unit = CampusUnit::findOrFail($request->input('unit_id'));
        $unit->update(['is_active' => !$unit->is_active]);

        return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'units'])->with('flash', [
            'type' => 'info',
            'msg' => "Status unit '{$unit->name}' diubah menjadi " . ($unit->is_active ? 'Aktif' : 'Nonaktif') . '.'
        ]);
    }

    public function deleteUnit(Request $request)
    {
        if ($resp = $this->guardMenu9Admin()) {
            return $resp;
        }

        $request->validate(['unit_id' => 'required|exists:campus_units,id']);
        $unit = CampusUnit::findOrFail($request->input('unit_id'));
        $usedCount = Document::where('unit', $unit->name)->count();
        if ($usedCount > 0) {
            return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'units'])->with('flash', [
                'type' => 'danger',
                'msg' => "Unit '{$unit->name}' terhubung ke {$usedCount} dokumen kerja sama sehingga tidak dapat dihapus (gunakan tombol Nonaktifkan bila sudah tidak dipakai)."
            ]);
        }

        $name = $unit->name;
        $unit->delete();

        return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'units'])->with('flash', [
            'type' => 'warning',
            'msg' => "Master unit '{$name}' telah dihapus."
        ]);
    }

    public function saveSystemSettings(Request $request)
    {
        if ($resp = $this->guardMenu9Admin()) {
            return $resp;
        }

        $request->validate([
            'institution_name' => 'required|string|max:191',
            'bureau_name' => 'required|string|max:191',
            'bureau_email' => 'required|email|max:191',
            'doc_number_prefix' => 'required|string|max:30',
            'warning_days_threshold' => 'required|integer|min:7|max:365',
            'default_print_signatory' => 'required|in:BOTH,BKUI,REKTOR,UNIT',
        ]);

        foreach (array_keys(SystemSetting::defaults()) as $key) {
            SystemSetting::setValue($key, trim((string) $request->input($key)));
        }

        return redirect()->route('simkerma.index', ['menu' => 9, 'tab' => 'settings'])->with('flash', [
            'type' => 'success',
            'msg' => 'Konfigurasi parameter sistem SIM-KERMA berhasil disimpan.'
        ]);
    }
}
