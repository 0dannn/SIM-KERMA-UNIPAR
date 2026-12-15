/**
 * SIMKERMA UNIPAR - Professional Native OOXML (.xlsx) Exporter using ExcelJS
 * Offline-ready client-side generator supporting institutional header, freeze panes,
 * auto-filter, dynamic column widths, text-wrapping, status pills, and multi-sheet workbooks.
 */
(function (global) {
    'use strict';

    function sanitizeSheetName(raw, fallback) {
        const cleaned = String(raw || fallback || 'Sheet')
            .replace(/[\[\]:*?/\\]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        return (cleaned || fallback || 'Sheet').slice(0, 31);
    }

    function getStatusStyle(val) {
        const s = String(val || '').trim().toLowerCase();
        if (!s) return null;
        if (s === 'aktif berlaku' || s === 'aktif' || s === 'selesai' || s === 'terverifikasi sah' || s === 'layak dilanjutkan') {
            return { fill: 'FFDCFCE7', font: 'FF166534' };
        }
        if (s.includes('akan berakhir') || s.includes('peringatan') || s === 'sedang berjalan' || s === 'pemeriksaan legal' || s === 'perlu pembaruan') {
            return { fill: 'FFFEF3C7', font: 'FF92400E' };
        }
        if (s === 'kedaluwarsa' || s === 'expired' || s === 'dibatalkan' || s === 'tertunda' || s.includes('penghentian')) {
            return { fill: 'FFFEE2E2', font: 'FF991B1B' };
        }
        if (s === 'siap tanda tangan' || s.includes('adendum') || s === 'lengkap' || s.includes('revisi')) {
            return { fill: 'FFDBEAFE', font: 'FF1E40AF' };
        }
        if (s === 'draf usulan' || s === 'belum dimulai' || s.includes('belum')) {
            return { fill: 'FFF1F5F9', font: 'FF334155' };
        }
        return null;
    }

    function normalizeCell(val, forceText) {
        if (val === null || val === undefined || val === '') {
            return { value: '-', isNumeric: false };
        }
        if (typeof val === 'number' && Number.isFinite(val)) {
            return { value: val, isNumeric: true };
        }
        const str = String(val).replace(/\r\n/g, '\n').trim();
        if (!forceText && /^[1-9]\d{0,5}$/.test(str)) {
            return { value: Number(str), isNumeric: true };
        }
        if (!forceText && /^\d{1,3}(\.\d{1,2})?$/.test(str) && !str.startsWith('0')) {
            return { value: Number(str), isNumeric: true };
        }
        return { value: str, isNumeric: false };
    }

    function computeRowHeight(cells, colWidths) {
        let maxLines = 1;
        cells.forEach(function (val, idx) {
            const w = Math.max(8, (colWidths[idx] || 18) - 3);
            const str = String(val === null || val === undefined ? '-' : val);
            const explicitLines = str.split('\n');
            let lines = 0;
            explicitLines.forEach(function (ln) {
                lines += Math.max(1, Math.ceil((ln.length || 1) / w));
            });
            if (lines > maxLines) maxLines = lines;
        });
        return Math.min(130, Math.max(20, maxLines * 14.5 + 7));
    }

    function addStyledTable(ws, startRow, headers, rows, options) {
        const colCount = Math.max(1, headers.length);
        const colWidths = options.colWidths || [];
        const forceTextSet = new Set(options.forceTextCols || []);
        const borderThin = {
            top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
            left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
            bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
            right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
        };
        const headerFillColor = options.headerColor || 'FF1E293B';

        const headerRow = ws.getRow(startRow);
        headers.forEach(function (h, i) {
            const cell = headerRow.getCell(i + 1);
            cell.value = String(h);
            cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: headerFillColor } };
            cell.alignment = { vertical: 'middle', horizontal: i === 0 ? 'center' : 'left', wrapText: true };
            cell.border = {
                top: { style: 'thin', color: { argb: 'FF334155' } },
                left: { style: 'thin', color: { argb: 'FF334155' } },
                bottom: { style: 'medium', color: { argb: 'FF0F172A' } },
                right: { style: 'thin', color: { argb: 'FF334155' } }
            };
        });
        headerRow.height = 26;

        let curRowIdx = startRow + 1;
        if (!rows || !rows.length) {
            const emptyRow = ws.getRow(curRowIdx);
            emptyRow.getCell(1).value = 'Tidak ada data yang sesuai filter.';
            emptyRow.getCell(1).font = { name: 'Calibri', size: 10, italic: true, color: { argb: 'FF64748B' } };
            emptyRow.getCell(1).alignment = { vertical: 'middle', horizontal: 'center' };
            emptyRow.getCell(1).border = borderThin;
            if (colCount > 1) {
                ws.mergeCells(curRowIdx, 1, curRowIdx, colCount);
            }
            emptyRow.height = 24;
            return { headerRow: startRow, lastRow: curRowIdx };
        }

        rows.forEach(function (rawRow, rIdx) {
            const row = ws.getRow(curRowIdx);
            const zebra = rIdx % 2 === 1;
            const normValues = [];

            for (let cIdx = 0; cIdx < colCount; cIdx++) {
                const rawVal = rawRow[cIdx];
                const cell = row.getCell(cIdx + 1);
                const headerLower = String(headers[cIdx] || '').toLowerCase();
                const isCodeCol = forceTextSet.has(cIdx)
                    || headerLower.includes('nomor')
                    || headerLower.includes('no.')
                    || headerLower.includes('kode')
                    || headerLower.includes('telepon')
                    || headerLower.includes('kontak');

                const norm = normalizeCell(rawVal, isCodeCol && cIdx !== 0);
                cell.value = norm.value;
                normValues.push(norm.value);

                if (!norm.isNumeric) {
                    cell.numFmt = '@';
                }

                const statusMeta = getStatusStyle(norm.value);
                cell.font = {
                    name: 'Calibri',
                    size: 10,
                    bold: Boolean(statusMeta),
                    color: { argb: statusMeta ? statusMeta.font : 'FF1E293B' }
                };
                cell.fill = {
                    type: 'pattern',
                    pattern: 'solid',
                    fgColor: { argb: statusMeta ? statusMeta.fill : (zebra ? 'FFF8FAFC' : 'FFFFFFFF') }
                };
                cell.alignment = {
                    vertical: 'top',
                    horizontal: (cIdx === 0 || norm.isNumeric || statusMeta) ? 'center' : 'left',
                    wrapText: true
                };
                cell.border = borderThin;
            }
            row.height = computeRowHeight(normValues, colWidths);
            curRowIdx++;
        });

        return { headerRow: startRow, lastRow: curRowIdx - 1 };
    }

    function calculateColumnWidths(headers, rows, extraSection) {
        const colCount = headers.length;
        const widths = headers.map(function (h, i) {
            const len = String(h || '').length;
            return i === 0 ? Math.max(6, len + 2) : Math.max(12, len + 4);
        });
        (rows || []).forEach(function (r) {
            for (let i = 0; i < colCount; i++) {
                const s = String(r[i] ?? '');
                const maxLine = s.split('\n').reduce((acc, ln) => Math.max(acc, ln.length), 0);
                const cap = i === 0 ? 8 : 44;
                widths[i] = Math.min(cap, Math.max(widths[i], maxLine + 3));
            }
        });
        if (extraSection && extraSection.headers) {
            extraSection.headers.forEach(function (h, i) {
                if (i < colCount) {
                    widths[i] = Math.min(44, Math.max(widths[i], String(h || '').length + 4));
                }
            });
            (extraSection.rows || []).forEach(function (r) {
                for (let i = 0; i < Math.min(colCount, r.length); i++) {
                    const s = String(r[i] ?? '');
                    widths[i] = Math.min(44, Math.max(widths[i], s.length + 3));
                }
            });
        }
        return widths;
    }

    function populateSheet(workbook, sheetCfg, existingNames) {
        const headers = sheetCfg.headers || [];
        const rows = sheetCfg.rows || [];
        const colCount = Math.max(1, headers.length);

        let baseName = sanitizeSheetName(sheetCfg.name, 'Laporan');
        let uniqueName = baseName;
        let suffix = 2;
        while (existingNames.has(uniqueName)) {
            const tag = ' ' + suffix++;
            uniqueName = baseName.slice(0, 31 - tag.length) + tag;
        }
        existingNames.add(uniqueName);

        const colWidths = calculateColumnWidths(headers, rows, sheetCfg.extraSection);

        const ws = workbook.addWorksheet(uniqueName, {
            pageSetup: {
                paperSize: 9,
                orientation: 'landscape',
                fitToPage: true,
                fitToWidth: 1,
                fitToHeight: 0,
                margins: { left: 0.35, right: 0.35, top: 0.45, bottom: 0.45, header: 0.25, footer: 0.25 }
            }
        });

        colWidths.forEach(function (w, idx) {
            ws.getColumn(idx + 1).width = w;
        });

        // Baris 1: Kop Institusi UNIPAR
        const r1 = ws.getRow(1);
        r1.getCell(1).value = 'UNIVERSITAS PARNA RAYA (UNIPAR) — SISTEM INFORMASI DOKUMEN KERJA SAMA (SIM-KERMA)';
        r1.getCell(1).font = { name: 'Calibri', size: 12, bold: true, color: { argb: 'FFFFFFFF' } };
        r1.getCell(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0F294A' } };
        r1.getCell(1).alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
        if (colCount > 1) ws.mergeCells(1, 1, 1, colCount);
        r1.height = 28;

        // Baris 2: Judul Laporan
        const r2 = ws.getRow(2);
        r2.getCell(1).value = String(sheetCfg.title || 'LAPORAN DATA KERJA SAMA');
        r2.getCell(1).font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF1E293B' } };
        r2.getCell(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFEEF2FF' } };
        r2.getCell(1).alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
        if (colCount > 1) ws.mergeCells(2, 1, 2, colCount);
        r2.height = 22;

        // Baris 3: Filter & Waktu Unduh WITA
        const stamp = new Date().toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' });
        const metaParts = [];
        if (sheetCfg.subtitle) metaParts.push(sheetCfg.subtitle);
        metaParts.push('Total Baris: ' + rows.length);
        metaParts.push('Diunduh: ' + stamp + ' WITA');

        const r3 = ws.getRow(3);
        r3.getCell(1).value = metaParts.join('  |  ');
        r3.getCell(1).font = { name: 'Calibri', size: 9.5, italic: true, color: { argb: 'FF475569' } };
        r3.getCell(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
        r3.getCell(1).alignment = { vertical: 'middle', horizontal: 'left', indent: 1, wrapText: true };
        r3.getCell(1).border = { bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } } };
        if (colCount > 1) ws.mergeCells(3, 1, 3, colCount);
        r3.height = 20;

        let tableStartRow = 5;
        if (sheetCfg.summary) {
            const r4 = ws.getRow(4);
            r4.getCell(1).value = String(sheetCfg.summary);
            r4.getCell(1).font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF065F46' } };
            r4.getCell(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFECFDF5' } };
            r4.getCell(1).alignment = { vertical: 'middle', horizontal: 'left', indent: 1, wrapText: true };
            r4.getCell(1).border = { bottom: { style: 'thin', color: { argb: 'FFA7F3D0' } } };
            if (colCount > 1) ws.mergeCells(4, 1, 4, colCount);
            r4.height = 20;
            ws.getRow(5).height = 8;
            tableStartRow = 6;
        } else {
            ws.getRow(4).height = 8;
        }

        const tblInfo = addStyledTable(ws, tableStartRow, headers, rows, {
            colWidths: colWidths,
            forceTextCols: sheetCfg.forceTextCols || []
        });

        // Freeze header & aktifkan AutoFilter otomatis
        ws.views = [{ state: 'frozen', ySplit: tblInfo.headerRow, showGridLines: true }];
        if (colCount >= 1 && tblInfo.lastRow >= tblInfo.headerRow) {
            ws.autoFilter = {
                from: { row: tblInfo.headerRow, column: 1 },
                to: { row: tblInfo.lastRow, column: colCount }
            };
        }

        // Section tabel kedua jika ada (mis. Rekap Kategori Mitra pada Menu 7 Tab Ringkasan)
        if (sheetCfg.extraSection && sheetCfg.extraSection.headers && sheetCfg.extraSection.headers.length) {
            const ex = sheetCfg.extraSection;
            const exTitleRowIdx = tblInfo.lastRow + 2;
            const exColCount = ex.headers.length;
            const exTitleRow = ws.getRow(exTitleRowIdx);
            exTitleRow.getCell(1).value = String(ex.title || 'Bagian Tambahan');
            exTitleRow.getCell(1).font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF0F766E' } };
            exTitleRow.getCell(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF0FDFA' } };
            exTitleRow.getCell(1).alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
            if (exColCount > 1) ws.mergeCells(exTitleRowIdx, 1, exTitleRowIdx, exColCount);
            exTitleRow.height = 22;

            addStyledTable(ws, exTitleRowIdx + 1, ex.headers, ex.rows || [], {
                colWidths: colWidths,
                headerColor: 'FF0F766E'
            });
        }
    }

    async function exportWorkbook(config) {
        if (typeof global.ExcelJS === 'undefined') {
            alert('Komponen ExcelJS belum termuat. Muat ulang halaman lalu coba kembali.');
            return;
        }
        const workbook = new global.ExcelJS.Workbook();
        workbook.creator = 'SIM-KERMA UNIPAR';
        workbook.created = new Date();
        workbook.modified = new Date();

        const sheets = Array.isArray(config.sheets) && config.sheets.length
            ? config.sheets
            : [config];

        const existingNames = new Set();
        sheets.forEach(function (sCfg) {
            populateSheet(workbook, sCfg, existingNames);
        });

        const buffer = await workbook.xlsx.writeBuffer();
        const blob = new Blob([buffer], {
            type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        });

        let fname = String(config.filename || 'Laporan_SIMKERMA_UNIPAR.xlsx').trim();
        if (!fname.toLowerCase().endsWith('.xlsx')) {
            fname = fname.replace(/\.xls$/i, '') + '.xlsx';
        }

        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = fname;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
    }

    global.SimkermaXlsxExporter = {
        exportWorkbook: exportWorkbook
    };
})(window);
