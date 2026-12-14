<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Document;
use App\Models\DocumentEvaluation;
use App\Models\Partner;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Layanan Agregasi Laporan dan Analitik Eksekutif (Menu 7 / WF-07).
 *
 * Mengonsolidasikan data dari Master Mitra (Menu 2), Dokumen & Status FSM
 * termasuk perlindungan siklus Adendum (Menu 3 & 4), Realisasi Kegiatan & Luaran
 * IKU 6 (Menu 5), serta Evaluasi Skala Likert (Menu 6) menjadi dataset tunggal
 * yang sinkron untuk filter interaktif, KPI, grafik ApexCharts, ekspor Excel/CSV,
 * dan pencetakan laporan resmi akreditasi BAN-PT / LAM.
 */
class ReportAnalyticsService
{
    /**
     * Membangun dataset lengkap Menu 7 beserta metadata filter & ringkasan dasar.
     */
    public function buildMenu7Dataset(Collection $documents, Collection $activities, Collection $partners): array
    {
        $partnersByKey = $this->indexPartnersByName($partners);
        $currentYear = (int) date('Y');
        $accredStartYear = $currentYear - 2; // Rentang TS-2 s.d. TS (3 Tahun Akreditasi)

        $docRows = [];
        $docMapById = [];

        foreach ($documents as $doc) {
            $row = $this->transformDocument($doc, $partnersByKey, $currentYear);
            $docRows[] = $row;
            $docMapById[$doc->id] = $row;
        }

        $activityRows = [];
        foreach ($activities as $act) {
            $activityRows[] = $this->transformActivity($act, $docMapById[$act->document_id] ?? null, $currentYear);
        }

        // Kumpulkan opsi filter dari data aktual (terurut rapi & bebas duplikasi)
        $yearsFromDocs = collect($docRows)->pluck('year');
        $yearsFromActs = collect($activityRows)->pluck('act_year');
        $allYears = $yearsFromDocs
            ->merge($yearsFromActs)
            ->filter(fn($y) => (int) $y > 0)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $allUnits = collect($docRows)
            ->pluck('unit')
            ->merge(collect($activityRows)->pluck('pic_unit'))
            ->filter(fn($u) => trim((string) $u) !== '' && $u !== '-')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $allCategories = collect($docRows)
            ->pluck('category_group')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'docs' => $docRows,
            'activities' => $activityRows,
            'filters' => [
                'years' => $allYears,
                'units' => $allUnits,
                'categories' => $allCategories,
                'types' => ['MoU', 'MoA', 'IA'],
                'current_year' => $currentYear,
                'accred_start_year' => $accredStartYear,
            ],
            'summary' => $this->computeSummaryMetrics($docRows, $activityRows),
        ];
    }

    /**
     * Mengindeks daftar mitra menggunakan normalisasi nama agar pencarian relasi toleran terhadap variasi tanda baca.
     */
    private function indexPartnersByName(Collection $partners): array
    {
        $map = [];
        foreach ($partners as $partner) {
            $exactKey = mb_strtolower(trim((string) $partner->name));
            $normKey = Partner::normalizeNameForMatch($partner->name);
            if ($exactKey !== '') {
                $map[$exactKey] = $partner;
            }
            if ($normKey !== '' && !isset($map[$normKey])) {
                $map[$normKey] = $partner;
            }
        }
        return $map;
    }

    /**
     * Mencari model Partner dari relasi Eloquent atau indeks nama ternormalisasi.
     */
    private function resolvePartner(Document $doc, array $partnersByKey): ?Partner
    {
        if ($doc->relationLoaded('partner') && $doc->partner) {
            return $doc->partner;
        }
        $exactKey = mb_strtolower(trim((string) $doc->partner_name));
        if ($exactKey !== '' && isset($partnersByKey[$exactKey])) {
            return $partnersByKey[$exactKey];
        }
        $normKey = Partner::normalizeNameForMatch($doc->partner_name);
        return $partnersByKey[$normKey] ?? null;
    }

    /**
     * Menyeragamkan tahun dokumen (start_date -> date_signed -> created_at) agar konsisten dengan HomeController.
     */
    public function resolveDocumentYear(Document $doc, int $fallbackYear): int
    {
        foreach ([$doc->start_date, $doc->date_signed, $doc->created_at] as $candidate) {
            if (!empty($candidate)) {
                try {
                    return (int) Carbon::parse($candidate)->format('Y');
                } catch (\Throwable $e) {
                    continue;
                }
            }
        }
        return $fallbackYear;
    }

    /**
     * Memetakan jenis dokumen menjadi kelompok standar MoU / MoA / IA.
     */
    public static function resolveTypeGroup(?string $docType): string
    {
        $upper = strtoupper((string) $docType);
        return match (true) {
            str_contains($upper, 'MOU') => 'MoU',
            str_contains($upper, 'MOA') || str_contains($upper, 'PKS') => 'MoA',
            str_contains($upper, 'IA') => 'IA',
            default => 'Lainnya',
        };
    }

    /**
     * Menentukan tingkat cakupan kerja sama (Internasional atau Dalam Negeri).
     */
    private function resolveScopeTier(Document $doc, ?Partner $partner): string
    {
        $coverage = trim((string) ($partner?->scope_coverage ?? ''));
        if ($coverage !== '') {
            $isIntl = stripos($coverage, 'internasional') !== false || stripos($coverage, 'luar') !== false;
            return $isIntl ? 'Internasional' : 'Dalam Negeri';
        }
        $nameLow = mb_strtolower((string) $doc->partner_name);
        $catLow = mb_strtolower((string) $doc->partner_category);
        if (str_contains($catLow, 'luar') || str_contains($catLow, 'international') || str_contains($nameLow, 'international')) {
            return 'Internasional';
        }
        return 'Dalam Negeri';
    }

    /**
     * Mengelompokkan status keaktifan secara menyeluruh (sum 100%) & melindungi siklus Adendum.
     */
    private function resolveStatusMeta(Document $doc): array
    {
        $isAddendumCycle = $doc->isInAddendumCycle();
        $hasActiveUmbrella = $doc->hasActiveParentCoverage();

        if ($doc->status === 'ACTIVE') {
            return [
                'group' => 'ACTIVE_GROUP',
                'group_label' => 'Aktif Berlaku',
                'detail_label' => 'Aktif Sah',
                'sub_key' => 'ACTIVE',
                'is_addendum_cycle' => false,
            ];
        }
        if ($doc->status === 'WARNING') {
            return [
                'group' => 'ACTIVE_GROUP',
                'group_label' => 'Aktif Berlaku',
                'detail_label' => 'Segera Berakhir (H-90)',
                'sub_key' => 'WARNING',
                'is_addendum_cycle' => false,
            ];
        }
        if ($hasActiveUmbrella && $isAddendumCycle) {
            return [
                'group' => 'ACTIVE_GROUP',
                'group_label' => 'Aktif Berlaku',
                'detail_label' => 'Aktif (Siklus Adendum)',
                'sub_key' => 'ADDENDUM',
                'is_addendum_cycle' => true,
            ];
        }
        if (in_array($doc->status, ['EXPIRED', 'CANCELLED'], true)) {
            return [
                'group' => 'INACTIVE_GROUP',
                'group_label' => 'Tidak Aktif',
                'detail_label' => $doc->status === 'EXPIRED' ? 'Kedaluwarsa' : 'Dibatalkan',
                'sub_key' => $doc->status,
                'is_addendum_cycle' => false,
            ];
        }

        // DRAFT, REVIEW, VERIFIED (yang bukan siklus adendum aktif)
        $detailLabel = match ($doc->status) {
            'DRAFT' => 'Draf Awal',
            'REVIEW' => 'Pemeriksaan Legal',
            'VERIFIED' => 'Terverifikasi Legal',
            default => FSMWorkflowEngineService::getStatusLabel($doc->status),
        };

        return [
            'group' => 'PROCESS_GROUP',
            'group_label' => 'Tahap Pengajuan / Verifikasi',
            'detail_label' => $detailLabel,
            'sub_key' => 'PROCESS',
            'is_addendum_cycle' => $isAddendumCycle,
        ];
    }

    /**
     * Mengubah satu model Document menjadi struktur siap analitik.
     */
    private function transformDocument(Document $doc, array $partnersByKey, int $currentYear): array
    {
        $partner = $this->resolvePartner($doc, $partnersByKey);
        $year = $this->resolveDocumentYear($doc, $currentYear);
        $endYear = null;
        if ($doc->end_date) {
            $endYear = (int) $doc->end_date->format('Y');
        }

        $acts = $doc->activities ?? collect();
        $actTotal = $acts->count();
        $actDone = $acts->where('execution_status', 'SELESAI')->count();
        $actRunning = $acts->where('execution_status', 'SEDANG_BERJALAN')->count();
        $actPending = $acts->whereIn('execution_status', ['BELUM_DIMULAI', 'TERTUNDA', 'TERKENDALA'])->count();

        $outputEntries = [];
        $actOutputCount = 0;
        $actSearchParts = [];
        foreach ($acts as $a) {
            $actSearchParts[] = $a->activity_name;
            $actSearchParts[] = $a->activity_category;
            $outTrim = trim((string) $a->outputs);
            if ($outTrim !== '' && $outTrim !== '-') {
                $outputEntries[] = $outTrim;
                $actSearchParts[] = $outTrim;
                if ($a->execution_status === 'SELESAI' || $a->hasValidEvidenceFile() || $a->hasValidPhotoFile()) {
                    $actOutputCount++;
                }
            }
        }
        $outputsSummary = implode('; ', $outputEntries);

        $latestEval = $doc->evaluations?->first();
        $statusMeta = $this->resolveStatusMeta($doc);
        $rawCategory = $partner?->category ?: ($doc->partner_category ?: 'DUDI / Swasta');
        $categoryGroup = Partner::normalizeCategoryGroup($rawCategory);
        $scopeTier = $this->resolveScopeTier($doc, $partner);
        $unit = trim((string) $doc->unit) !== '' ? trim((string) $doc->unit) : 'Unit Belum Ditentukan';
        $typeGroup = self::resolveTypeGroup($doc->doc_type);

        $searchBlob = mb_strtolower(implode(' ', array_filter([
            $doc->doc_id,
            $doc->doc_number,
            $doc->title,
            $doc->partner_name,
            $rawCategory,
            $categoryGroup,
            $unit,
            $doc->doc_type,
            implode(' ', $actSearchParts),
        ])));

        return [
            'id' => $doc->id,
            'doc_id' => $doc->doc_id,
            'reg_id' => $doc->reg_id,
            'doc_number' => $doc->doc_number ?: $doc->doc_id,
            'title' => $doc->title ?: ('Kerja Sama ' . $doc->partner_name),
            'year' => $year,
            'end_year' => $endYear,
            'start_date_text' => $doc->start_date ? $doc->start_date->translatedFormat('d M Y') : ($doc->date_signed ? $doc->date_signed->translatedFormat('d M Y') : '-'),
            'end_date_text' => $doc->end_date ? $doc->end_date->translatedFormat('d M Y') : '-',
            'validity' => $doc->validity ?: '-',
            'partner_name' => $doc->partner_name,
            'partner_category' => $rawCategory,
            'category_group' => $categoryGroup,
            'scope_tier' => $scopeTier,
            'unit' => $unit,
            'doc_type' => $doc->doc_type,
            'type_group' => $typeGroup,
            'status' => $doc->status,
            'status_group' => $statusMeta['group'],
            'status_group_label' => $statusMeta['group_label'],
            'status_detail' => $statusMeta['detail_label'],
            'status_sub_key' => $statusMeta['sub_key'],
            'is_addendum_cycle' => $statusMeta['is_addendum_cycle'],
            'addendum_label' => $doc->addendum_badge_label,
            'act_total' => $actTotal,
            'act_done' => $actDone,
            'act_running' => $actRunning,
            'act_pending' => $actPending,
            'act_output_count' => $actOutputCount,
            'outputs_summary' => $outputsSummary,
            'has_activity' => $actTotal > 0,
            'eval_score' => $latestEval ? round((float) $latestEval->average_score, 2) : null,
            'eval_grade' => $latestEval?->grade_label,
            'eval_recommendation' => $latestEval?->recommendation,
            'eval_date_text' => $latestEval?->created_at?->format('d M Y'),
            'detail_url' => route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id]),
            'menu5_url' => route('simkerma.index', ['menu' => 5, 'create_for' => $doc->doc_id]),
            'menu6_url' => route('simkerma.index', ['menu' => 6, 'evaluate' => $doc->doc_id]),
            'search_blob' => $searchBlob,
        ];
    }

    /**
     * Mengubah satu model Activity menjadi baris terstruktur LKPS & IKU 6.
     */
    private function transformActivity(Activity $act, ?array $docRow, int $currentYear): array
    {
        $actYear = $docRow['year'] ?? $currentYear;
        if (!empty($act->schedule_start)) {
            $rawStart = trim((string) $act->schedule_start);
            if (preg_match('/(20\d{2}|19\d{2})/', $rawStart, $m)) {
                $actYear = (int) $m[1];
            } else {
                try {
                    $actYear = (int) Carbon::parse($rawStart)->format('Y');
                } catch (\Throwable $e) {
                    // gunakan tahun dokumen induk sebagai fallback aman
                }
            }
        }

        $startTxt = Activity::formatScheduleDate($act->schedule_start);
        $endTxt = Activity::formatScheduleDate($act->schedule_end);
        $scheduleText = $startTxt;
        if ($endTxt !== '-' && $endTxt !== $startTxt) {
            $scheduleText .= ' s.d. ' . $endTxt;
        }

        $evidences = $act->allEvidencesList();
        $evCount = count($evidences);
        $hasEvidence = $act->hasValidEvidenceFile();
        $hasPhoto = $act->hasValidPhotoFile();

        $firstDocItem = collect($evidences)->first(fn($e) => in_array($e['category'] ?? '', ['LAPORAN', 'SERTIFIKAT', 'PUBLIKASI'], true));
        $firstPhotoItem = collect($evidences)->first(fn($e) => in_array($e['category'] ?? '', ['FOTO', 'LAINNYA'], true));
        $evidenceUrl = $firstDocItem['url'] ?? ($act->evidence_file && file_exists(public_path((string) $act->evidence_file)) ? asset($act->evidence_file) : null);
        $photoUrl = $firstPhotoItem['url'] ?? ($act->evidence_photos && file_exists(public_path((string) $act->evidence_photos)) ? asset($act->evidence_photos) : null);

        if ($evCount > 0) {
            $catShortNames = [
                'LAPORAN' => 'Laporan',
                'FOTO' => 'Foto',
                'SERTIFIKAT' => 'Sertifikat',
                'PUBLIKASI' => 'Publikasi',
                'LAINNYA' => 'Lainnya',
            ];
            $catCounts = [];
            foreach ($evidences as $evItem) {
                $catKey = strtoupper((string) ($evItem['category'] ?? 'LAINNYA'));
                $label = $catShortNames[$catKey] ?? 'Lainnya';
                $catCounts[$label] = ($catCounts[$label] ?? 0) + 1;
            }
            $parts = [];
            foreach ($catCounts as $lbl => $cnt) {
                $parts[] = $cnt . ' ' . $lbl;
            }
            $evidenceSummary = $evCount . ' Berkas (' . implode(', ', $parts) . ')';
        } elseif ($hasEvidence && $hasPhoto) {
            $evidenceSummary = 'Laporan & Foto';
        } elseif ($hasEvidence && $evidenceUrl) {
            $evidenceSummary = 'Laporan PDF';
        } elseif ($hasPhoto && $photoUrl) {
            $evidenceSummary = 'Dokumentasi Foto';
        } else {
            $evidenceSummary = 'Belum Diunggah';
        }

        $stMeta = $act->status_meta;
        $picUnit = trim((string) $act->pic_unit) !== '' ? trim((string) $act->pic_unit) : ($docRow['unit'] ?? '-');
        $outputsClean = trim((string) $act->outputs);
        $hasOutputText = $outputsClean !== '' && $outputsClean !== '-';
        $ikuCat = trim((string) $act->activity_category) !== '' ? trim((string) $act->activity_category) : 'Kegiatan Tridharma Lainnya';

        $searchBlob = mb_strtolower(implode(' ', array_filter([
            $act->activity_name,
            $ikuCat,
            $picUnit,
            $act->parties_involved,
            $outputsClean,
            $act->budget_info,
            $docRow['partner_name'] ?? '',
            $docRow['doc_number'] ?? '',
            $docRow['doc_id'] ?? '',
            $docRow['unit'] ?? '',
        ])));

        return [
            'id' => $act->id,
            'doc_db_id' => $act->document_id,
            'doc_id' => $docRow['doc_id'] ?? '-',
            'doc_number' => $docRow['doc_number'] ?? '-',
            'doc_type' => $docRow['doc_type'] ?? '-',
            'type_group' => $docRow['type_group'] ?? 'Lainnya',
            'doc_title' => $docRow['title'] ?? '-',
            'year' => $docRow['year'] ?? $actYear,
            'end_year' => $docRow['end_year'] ?? null,
            'act_year' => $actYear,
            'partner_name' => $docRow['partner_name'] ?? '-',
            'category_group' => $docRow['category_group'] ?? 'Organisasi / Lainnya',
            'scope_tier' => $docRow['scope_tier'] ?? 'Dalam Negeri',
            'doc_unit' => $docRow['unit'] ?? $picUnit,
            'pic_unit' => $picUnit,
            'status_group' => $docRow['status_group'] ?? 'PROCESS_GROUP',
            'doc_status_detail' => $docRow['status_detail'] ?? '-',
            'activity_name' => $act->activity_name,
            'activity_category' => $ikuCat,
            'target_qty' => $act->target_qty ?: '-',
            'realized_qty' => $act->realized_qty ?: '-',
            'parties_involved' => $act->parties_involved ?: '-',
            'schedule_text' => $scheduleText,
            'execution_status' => $act->execution_status,
            'execution_label' => $stMeta['label'],
            'is_overdue' => $act->isOverdue(),
            'outputs' => $hasOutputText ? $outputsClean : '-',
            'has_output_text' => $hasOutputText,
            'has_verified_output' => $hasOutputText && ($act->execution_status === 'SELESAI' || $evCount > 0 || $hasEvidence || $hasPhoto),
            'budget_info' => trim((string) $act->budget_info) !== '' ? trim((string) $act->budget_info) : '-',
            'has_evidence' => $evidenceUrl !== null,
            'evidence_url' => $evidenceUrl,
            'has_photo' => $photoUrl !== null,
            'photo_url' => $photoUrl,
            'evidences' => $evidences,
            'evidence_count' => $evCount,
            'evidence_summary' => $evidenceSummary,
            'detail_url' => $docRow['detail_url'] ?? route('simkerma.index', ['menu' => 3]),
            'menu5_url' => route('simkerma.index', ['menu' => 5]),
            'search_blob' => $searchBlob,
        ];
    }

    /**
     * Menghitung ringkasan metrik dasar untuk verifikasi konsistensi server & initial state.
     */
    public function computeSummaryMetrics(array $docRows, array $activityRows): array
    {
        $totalDocs = count($docRows);
        $activeDocs = 0;
        $inactiveDocs = 0;
        $processDocs = 0;
        $activeWithActs = 0;
        $evalScores = [];

        foreach ($docRows as $d) {
            if ($d['status_group'] === 'ACTIVE_GROUP') {
                $activeDocs++;
                if ($d['has_activity']) {
                    $activeWithActs++;
                }
            } elseif ($d['status_group'] === 'INACTIVE_GROUP') {
                $inactiveDocs++;
            } else {
                $processDocs++;
            }

            if ($d['eval_score'] !== null) {
                $evalScores[] = (float) $d['eval_score'];
            }
        }

        $totalActs = count($activityRows);
        $doneActs = 0;
        $runningActs = 0;
        $verifiedOutputActs = 0;
        $evidenceFilesCount = 0;

        foreach ($activityRows as $a) {
            if ($a['execution_status'] === 'SELESAI') {
                $doneActs++;
            } elseif ($a['execution_status'] === 'SEDANG_BERJALAN') {
                $runningActs++;
            }
            if ($a['has_verified_output']) {
                $verifiedOutputActs++;
            }
            $actEvCnt = (int) ($a['evidence_count'] ?? (($a['has_evidence'] || $a['has_photo']) ? 1 : 0));
            $evidenceFilesCount += $actEvCnt;
        }

        $avgEval = count($evalScores) > 0 ? round(array_sum($evalScores) / count($evalScores), 2) : null;

        return [
            'total_docs' => $totalDocs,
            'active_docs' => $activeDocs,
            'inactive_docs' => $inactiveDocs,
            'process_docs' => $processDocs,
            'active_with_acts' => $activeWithActs,
            'utilization_pct' => $activeDocs > 0 ? round(($activeWithActs / $activeDocs) * 100, 1) : 0.0,
            'total_acts' => $totalActs,
            'done_acts' => $doneActs,
            'running_acts' => $runningActs,
            'verified_output_acts' => $verifiedOutputActs,
            'evidence_files_count' => $evidenceFilesCount,
            'evaluated_docs_count' => count($evalScores),
            'avg_eval_score' => $avgEval,
            'avg_eval_grade' => $avgEval !== null ? DocumentEvaluation::resolveGradeMeta($avgEval)['label'] : 'Belum Dinilai',
        ];
    }
}
