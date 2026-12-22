// Interactive Excel-style workbook controller for Homeroom Leger (keyboard grid nav, TSV paste, live SUM/AVG/RANK)
const registerHomeroomLegerWorkbook = () => {
    if (!window.Alpine || window.__vokaHomeroomLegerRegistered) {
        return;
    }
    window.__vokaHomeroomLegerRegistered = true;

    window.Alpine.data('homeroomLegerWorkbook', (config) => ({
        columns: config.columns || [],
        students: config.students || [],
        origScores: config.origScores || {},
        scores: JSON.parse(JSON.stringify(config.initialScores || config.origScores || {})),
        origDescs: config.origDescs || {},
        descs: JSON.parse(JSON.stringify(config.initialDescs || config.origDescs || {})),
        origAtt: config.origAtt || {},
        att: JSON.parse(JSON.stringify(config.initialAtt || config.origAtt || {})),
        origDec: config.origDec || {},
        dec: JSON.parse(JSON.stringify(config.initialDec || config.origDec || {})),

        search: '',
        rowFilter: 'all',
        categoryFilter: 'all',
        showAttendanceCols: false,
        showFullSubjectNames: false,
        wideMode: false,
        viewMode: typeof window !== 'undefined' && window.innerWidth < 768 ? 'cards' : 'sheet',
        auditReason: config.initialReason || 'Penyesuaian buku leger wali kelas',
        pasteNotice: '',
        isSubmitting: false,

        activeCell: {
            stuId: null,
            ccId: null,
            coord: 'D4',
            studentName: '',
            nisn: '',
            subjectName: '',
            shortLabel: '',
            kktp: 75,
            teacherName: '',
        },

        descModal: {
            open: false,
            stuId: null,
            ccId: null,
            coord: '',
            studentName: '',
            subjectName: '',
            strength: '',
            guidance: '',
            returnSelector: null,
        },

        init() {
            if (this.students.length > 0 && this.columns.length > 0) {
                this.selectActiveCell(this.students[0], this.columns[0]);
            }

            window.addEventListener('beforeunload', (e) => {
                if (!this.isSubmitting && this.dirtySummary.total > 0) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        },

        get visibleColumns() {
            if (this.categoryFilter === 'all') {
                return this.columns;
            }
            return this.columns.filter((c) => c.category === this.categoryFilter);
        },

        get umumCount() {
            return this.visibleColumns.filter((c) => c.category === 'umum').length;
        },

        get kejuruanCount() {
            return this.visibleColumns.filter((c) => c.category === 'kejuruan').length;
        },

        normalizeScoreStr(val) {
            if (val === null || val === undefined) return '';
            const trimmed = String(val).trim().replace(',', '.');
            if (trimmed === '') return '';
            const num = Number(trimmed);
            if (Number.isNaN(num)) return trimmed;
            return String(Math.round(num * 100) / 100);
        },

        numericVal(stuId, ccId) {
            const raw = this.scores[stuId]?.[ccId];
            if (raw === null || raw === undefined) return null;
            const trimmed = String(raw).trim().replace(',', '.');
            if (trimmed === '') return null;
            const num = Number(trimmed);
            if (Number.isNaN(num)) return null;
            return Math.round(num * 100) / 100;
        },

        isScoreInvalid(stuId, ccId) {
            const raw = this.scores[stuId]?.[ccId];
            if (raw === null || raw === undefined || String(raw).trim() === '') {
                const orig = this.origScores[stuId]?.[ccId];
                // Existing locked score cannot be saved as empty because numeric_score is non-null in schema
                return orig !== undefined && orig !== null && String(orig).trim() !== '';
            }
            const trimmed = String(raw).trim().replace(',', '.');
            const num = Number(trimmed);
            return Number.isNaN(num) || num < 0 || num > 100;
        },

        isScoreDirty(stuId, ccId) {
            const cur = this.normalizeScoreStr(this.scores[stuId]?.[ccId]);
            const orig = this.normalizeScoreStr(this.origScores[stuId]?.[ccId]);
            return cur !== orig;
        },

        isDescDirty(stuId, ccId) {
            const curS = String(this.descs[stuId]?.[ccId]?.strength ?? '').trim();
            const curG = String(this.descs[stuId]?.[ccId]?.guidance ?? '').trim();
            const origS = String(this.origDescs[stuId]?.[ccId]?.strength ?? '').trim();
            const origG = String(this.origDescs[stuId]?.[ccId]?.guidance ?? '').trim();
            return curS !== origS || curG !== origG;
        },

        isAttDirty(stuId, field) {
            const cur = Number(this.att[stuId]?.[field] ?? 0);
            const orig = Number(this.origAtt[stuId]?.[field] ?? 0);
            return cur !== orig;
        },

        isRowAttDirty(stuId) {
            return this.isAttDirty(stuId, 'sick_days')
                || this.isAttDirty(stuId, 'permission_days')
                || this.isAttDirty(stuId, 'absent_days');
        },

        isDecDirty(stuId) {
            return String(this.dec[stuId] ?? '') !== String(this.origDec[stuId] ?? '');
        },

        isRowDirty(stuId) {
            const hasScore = this.columns.some((c) => this.isScoreDirty(stuId, c.course_class_id) || this.isDescDirty(stuId, c.course_class_id));
            return hasScore || this.isRowAttDirty(stuId) || this.isDecDirty(stuId);
        },

        isBelowKktp(stuId, ccId, kktp) {
            const num = this.numericVal(stuId, ccId);
            return num !== null && num >= 0 && num <= 100 && num < Number(kktp || 75);
        },

        isScoreEmpty(stuId, ccId) {
            const raw = this.scores[stuId]?.[ccId];
            return raw === null || raw === undefined || String(raw).trim() === '';
        },

        rowStats(stuId) {
            let sum = 0;
            let count = 0;
            let belowKktp = 0;
            let emptyCount = 0;

            for (const col of this.columns) {
                if (this.isScoreEmpty(stuId, col.course_class_id)) {
                    emptyCount++;
                    continue;
                }
                const v = this.numericVal(stuId, col.course_class_id);
                if (v !== null && v >= 0 && v <= 100) {
                    sum += v;
                    count++;
                    if (v < Number(col.kktp || 75)) {
                        belowKktp++;
                    }
                }
            }

            const roundedSum = Math.round(sum * 100) / 100;
            const avg = count > 0 ? Math.round((sum / count) * 100) / 100 : null;

            return {
                sum: count > 0 ? roundedSum : null,
                avg,
                scoredCount: count,
                belowKktpCount: belowKktp,
                emptyCount,
                isIncomplete: emptyCount > 0,
            };
        },

        get rankMap() {
            const entries = [];
            for (const stu of this.students) {
                const st = this.rowStats(stu.student_id);
                if (st.sum !== null) {
                    entries.push({ id: stu.student_id, sum: st.sum });
                }
            }
            entries.sort((a, b) => b.sum - a.sum);

            const map = {};
            let pos = 0;
            let prev = null;
            let prevRank = 0;
            for (const item of entries) {
                pos++;
                const rk = prev !== null && Math.abs(item.sum - prev) < 0.0001 ? prevRank : pos;
                map[item.id] = rk;
                prev = item.sum;
                prevRank = rk;
            }
            return map;
        },

        formatNumber(val, decimals = 2) {
            if (val === null || val === undefined || Number.isNaN(Number(val))) return '-';
            const num = Number(val);
            if (Math.abs(num - Math.round(num)) < 0.001) {
                return String(Math.round(num));
            }
            return num.toFixed(decimals);
        },

        colStats(ccId, kktp) {
            let sum = 0;
            let count = 0;
            let below = 0;
            let empty = 0;
            let min = null;
            let max = null;

            for (const stu of this.students) {
                if (this.isScoreEmpty(stu.student_id, ccId)) {
                    empty++;
                    continue;
                }
                const v = this.numericVal(stu.student_id, ccId);
                if (v !== null && v >= 0 && v <= 100) {
                    sum += v;
                    count++;
                    if (v < Number(kktp || 75)) below++;
                    if (min === null || v < min) min = v;
                    if (max === null || v > max) max = v;
                }
            }

            return {
                avg: count > 0 ? Math.round((sum / count) * 100) / 100 : null,
                count,
                below,
                empty,
                min,
                max,
            };
        },

        get sheetTotalEmptyCells() {
            let total = 0;
            for (const stu of this.students) {
                for (const col of this.visibleColumns) {
                    if (this.isScoreEmpty(stu.student_id, col.course_class_id)) {
                        total++;
                    }
                }
            }
            return total;
        },

        get classOverallAvg() {
            let sum = 0;
            let count = 0;
            for (const stu of this.students) {
                const st = this.rowStats(stu.student_id);
                if (st.avg !== null) {
                    sum += st.avg;
                    count++;
                }
            }
            return count > 0 ? Math.round((sum / count) * 100) / 100 : null;
        },

        matchesStudent(stu) {
            const q = this.search.trim().toLowerCase();
            if (q !== '') {
                const hay = `${stu.name} ${stu.nis} ${stu.nisn}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }

            if (this.rowFilter === 'attention') {
                const st = this.rowStats(stu.student_id);
                return st.belowKktpCount > 0 || st.isIncomplete;
            }
            if (this.rowFilter === 'remedial') {
                return this.rowStats(stu.student_id).belowKktpCount > 0;
            }
            if (this.rowFilter === 'incomplete') {
                return this.rowStats(stu.student_id).isIncomplete;
            }
            if (this.rowFilter === 'dirty') {
                return this.isRowDirty(stu.student_id);
            }
            return true;
        },

        get visibleStudents() {
            return this.students.filter((s) => this.matchesStudent(s));
        },

        get dirtySummary() {
            let scoreCount = 0;
            let descCount = 0;
            let raporCount = 0;
            let invalidCount = 0;

            for (const stu of this.students) {
                const sid = stu.student_id;
                for (const col of this.columns) {
                    const cid = col.course_class_id;
                    if (this.isScoreDirty(sid, cid)) {
                        scoreCount++;
                        if (this.isScoreInvalid(sid, cid)) {
                            invalidCount++;
                        }
                    }
                    if (this.isDescDirty(sid, cid)) {
                        descCount++;
                    }
                }
                if (this.isRowAttDirty(sid)) raporCount++;
                if (this.isDecDirty(sid)) raporCount++;
            }

            return {
                scoreCount,
                descCount,
                raporCount,
                invalidCount,
                total: scoreCount + descCount + raporCount,
            };
        },

        selectActiveCell(stu, col) {
            if (!stu || !col) return;
            this.activeCell = {
                stuId: stu.student_id,
                ccId: col.course_class_id,
                coord: `${col.excel_col}${stu.excel_row}`,
                studentName: stu.name,
                nisn: stu.nisn,
                subjectName: col.name,
                shortLabel: col.short_label,
                kktp: col.kktp,
                teacherName: col.teacher_name,
            };
        },

        focusGridCell(stuId, ccId) {
            const el = this.$root.querySelector(`input[data-leger-cell="${stuId}-${ccId}"]`);
            if (el instanceof HTMLInputElement) {
                el.focus();
                el.select();
            }
        },

        handleCellKeydown(event, stu, col) {
            if (event.altKey && event.key === 'Enter') {
                event.preventDefault();
                this.openDescModal(stu.student_id, col.course_class_id, `input[data-leger-cell="${stu.student_id}-${col.course_class_id}"]`);
                return;
            }

            const visRows = this.visibleStudents;
            const visCols = this.visibleColumns;
            const rIdx = visRows.findIndex((s) => s.student_id === stu.student_id);
            const cIdx = visCols.findIndex((c) => c.course_class_id === col.course_class_id);
            if (rIdx === -1 || cIdx === -1) return;

            if (event.key === 'Enter' || event.key === 'ArrowDown') {
                event.preventDefault();
                const nextRow = visRows[rIdx + 1];
                if (nextRow) {
                    this.focusGridCell(nextRow.student_id, col.course_class_id);
                }
                return;
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                const prevRow = visRows[rIdx - 1];
                if (prevRow) {
                    this.focusGridCell(prevRow.student_id, col.course_class_id);
                }
                return;
            }

            const input = event.target;
            const isInput = input instanceof HTMLInputElement;
            const allSelected = isInput
                && input.value.length > 0
                && input.selectionStart === 0
                && input.selectionEnd === input.value.length;
            const atEnd = isInput && input.selectionStart === input.value.length && input.selectionEnd === input.value.length;
            const atStart = isInput && input.selectionStart === 0 && input.selectionEnd === 0;

            if (event.key === 'ArrowRight' && (event.altKey || allSelected || atEnd)) {
                const nextCol = visCols[cIdx + 1];
                if (nextCol) {
                    event.preventDefault();
                    this.focusGridCell(stu.student_id, nextCol.course_class_id);
                }
                return;
            }

            if (event.key === 'ArrowLeft' && (event.altKey || allSelected || atStart)) {
                const prevCol = visCols[cIdx - 1];
                if (prevCol) {
                    event.preventDefault();
                    this.focusGridCell(stu.student_id, prevCol.course_class_id);
                }
            }
        },

        handleCellPaste(event, stu, col) {
            const text = event.clipboardData?.getData('text/plain') || '';
            if (!text.includes('\n') && !text.includes('\t')) {
                return;
            }

            event.preventDefault();
            const visRows = this.visibleStudents;
            const visCols = this.visibleColumns;
            const startR = visRows.findIndex((s) => s.student_id === stu.student_id);
            const startC = visCols.findIndex((c) => c.course_class_id === col.course_class_id);
            if (startR === -1 || startC === -1) return;

            const lines = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n');
            if (lines.length > 1 && lines[lines.length - 1] === '') {
                lines.pop();
            }

            let filled = 0;
            lines.forEach((line, rOffset) => {
                const targetStu = visRows[startR + rOffset];
                if (!targetStu) return;

                const cells = line.split('\t');
                cells.forEach((rawCell, cOffset) => {
                    const targetCol = visCols[startC + cOffset];
                    if (!targetCol) return;

                    const cleaned = rawCell.trim().replace(',', '.');
                    if (cleaned === '') return;
                    const num = Number(cleaned);
                    if (!Number.isNaN(num) && num >= 0 && num <= 100) {
                        if (!this.scores[targetStu.student_id]) {
                            this.scores[targetStu.student_id] = {};
                        }
                        this.scores[targetStu.student_id][targetCol.course_class_id] = String(Math.round(num * 100) / 100);
                        filled++;
                    }
                });
            });

            if (filled > 0) {
                this.pasteNotice = `${filled} sel nilai ditempel dari papan klip. Periksa lalu klik Simpan Perubahan Leger.`;
                setTimeout(() => {
                    this.pasteNotice = '';
                }, 4500);
            }
        },

        openDescModal(stuId = null, ccId = null, returnSelector = null) {
            const resolvedStuId = stuId ?? this.activeCell.stuId ?? this.visibleStudents[0]?.student_id ?? this.students[0]?.student_id;
            const resolvedCcId = ccId ?? this.activeCell.ccId ?? this.visibleColumns[0]?.course_class_id ?? this.columns[0]?.course_class_id;

            const stu = this.students.find((s) => Number(s.student_id) === Number(resolvedStuId));
            const col = this.columns.find((c) => Number(c.course_class_id) === Number(resolvedCcId));
            if (!stu || !col) return;

            const finalStuId = stu.student_id;
            const finalCcId = col.course_class_id;

            this.descModal = {
                open: true,
                stuId: finalStuId,
                ccId: finalCcId,
                coord: `${col.excel_col}${stu.excel_row}`,
                studentName: stu.name,
                subjectName: col.name,
                strength: this.descs[finalStuId]?.[finalCcId]?.strength ?? '',
                guidance: this.descs[finalStuId]?.[finalCcId]?.guidance ?? '',
                returnSelector: returnSelector || `input[data-leger-cell="${finalStuId}-${finalCcId}"]`,
            };

            this.$nextTick(() => {
                const dialogEl = document.getElementById('leger-desc-dialog');
                if (dialogEl) dialogEl.classList.remove('hidden');
                const textarea = document.getElementById('leger-desc-strength');
                if (textarea) textarea.focus();
            });
        },

        saveDescModal() {
            const { stuId, ccId, strength, guidance } = this.descModal;
            if (stuId && ccId) {
                if (!this.descs[stuId]) this.descs[stuId] = {};
                this.descs[stuId][ccId] = {
                    strength: String(strength ?? '').trim(),
                    guidance: String(guidance ?? '').trim(),
                };
            }
            this.closeDescModal();
        },

        closeDescModal() {
            const selector = this.descModal.returnSelector;
            this.descModal.open = false;
            if (selector) {
                this.$nextTick(() => {
                    const el = this.$root.querySelector(selector);
                    if (el instanceof HTMLElement) el.focus();
                });
            }
        },

        resetCell(stuId, ccId) {
            if (this.scores[stuId]) {
                this.scores[stuId][ccId] = this.origScores[stuId]?.[ccId] ?? '';
            }
            if (this.descs[stuId] && this.origDescs[stuId]?.[ccId]) {
                this.descs[stuId][ccId] = {
                    strength: this.origDescs[stuId][ccId].strength ?? '',
                    guidance: this.origDescs[stuId][ccId].guidance ?? '',
                };
            }
        },

        resetAllChanges() {
            this.scores = JSON.parse(JSON.stringify(this.origScores));
            this.descs = JSON.parse(JSON.stringify(this.origDescs));
            this.att = JSON.parse(JSON.stringify(this.origAtt));
            this.dec = JSON.parse(JSON.stringify(this.origDec));
            if (this.rowFilter === 'dirty') {
                this.rowFilter = 'all';
            }
            this.pasteNotice = '';
        },
    }));
};

if (window.Alpine) {
    registerHomeroomLegerWorkbook();
} else {
    document.addEventListener('alpine:init', registerHomeroomLegerWorkbook);
}
