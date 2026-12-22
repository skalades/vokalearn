const SVG_NS = 'http://www.w3.org/2000/svg';

function createSvgElement(tag, attrs = {}, textContent = null) {
    const el = document.createElementNS(SVG_NS, tag);
    Object.entries(attrs).forEach(([key, val]) => {
        if (val !== null && val !== undefined) {
            el.setAttribute(key, String(val));
        }
    });
    if (textContent !== null && textContent !== undefined) {
        el.textContent = String(textContent);
    }
    return el;
}

const registerGradeTrendChart = () => {
    if (!window.Alpine || window.__vokaGradeTrendChartRegistered) {
        return;
    }
    window.__vokaGradeTrendChartRegistered = true;

    window.Alpine.data('gradeTrendChart', (config = {}) => ({
        mode: 'overall',
        subjectKey: config.defaultSubjectKey || '',
        overall: Array.isArray(config.overall) ? config.overall : [],
        subjects: Array.isArray(config.subjects) ? config.subjects : [],
        bestSemesterLabel: config.bestSemesterLabel || 'Semua Mapel',
        selectedIndex: null,
        pointMarkerCircles: [],

        init() {
            this.$nextTick(() => this.rebuildSeriesSvg());
            this.$watch('mode', () => this.$nextTick(() => this.rebuildSeriesSvg()));
            this.$watch('subjectKey', () => this.$nextTick(() => this.rebuildSeriesSvg()));
            this.$watch('selectedIndex', () => this.syncFocusedPointStyles());
        },

        get activeSeries() {
            if (this.mode === 'overall') {
                return { name: 'Rata-rata Keseluruhan', category: 'all', points: this.overall, kktp: null };
            }
            const found = this.subjects.find((s) => s.key === this.subjectKey) || this.subjects[0];
            if (!found) {
                return { name: 'Mata Pelajaran', category: 'umum', points: [], kktp: null };
            }
            const kktp = found.points.length ? found.points[found.points.length - 1].kktp : null;
            return { name: found.name, category: found.category, points: found.points, kktp };
        },

        get chartPoints() {
            const pts = this.activeSeries.points || [];
            if (!pts.length) return [];
            const w = 640;
            const h = 230;
            const padL = 44;
            const padR = 26;
            const padT = 24;
            const padB = 40;
            const plotW = w - padL - padR;
            const plotH = h - padT - padB;
            const vals = pts.map((p) => Number(p.score));
            const rawMin = Math.min(...vals, this.activeSeries.kktp ?? 65);
            const minVal = Math.max(0, Math.floor((rawMin - 6) / 5) * 5);
            const maxVal = Math.min(100, Math.ceil((Math.max(...vals, 90) + 4) / 5) * 5);
            const span = Math.max(10, maxVal - minVal);

            return pts.map((p, i) => {
                const x = pts.length === 1 ? padL + plotW / 2 : padL + (i / (pts.length - 1)) * plotW;
                const y = padT + (1 - (Number(p.score) - minVal) / span) * plotH;
                return {
                    ...p,
                    x: Math.round(x * 10) / 10,
                    y: Math.round(y * 10) / 10,
                    minVal,
                    maxVal,
                };
            });
        },

        get yTicks() {
            const pts = this.chartPoints;
            if (!pts.length) return [];
            const minVal = pts[0].minVal;
            const maxVal = pts[0].maxVal;
            const h = 230;
            const padT = 24;
            const padB = 40;
            const plotH = h - padT - padB;
            const ticks = [];

            for (let i = 0; i <= 4; i++) {
                const val = Math.round(minVal + ((maxVal - minVal) * i) / 4);
                const y = padT + (1 - i / 4) * plotH;
                ticks.push({ val, y: Math.round(y * 10) / 10 });
            }
            return ticks;
        },

        get kktpY() {
            const kktp = this.activeSeries.kktp;
            const pts = this.chartPoints;
            if (kktp === null || kktp === undefined || !pts.length) return null;
            const minVal = pts[0].minVal;
            const maxVal = pts[0].maxVal;
            if (kktp < minVal || kktp > maxVal) return null;
            const padT = 24;
            const plotH = 230 - padT - 40;
            return Math.round((padT + (1 - (kktp - minVal) / Math.max(10, maxVal - minVal)) * plotH) * 10) / 10;
        },

        get linePath() {
            const pts = this.chartPoints;
            if (!pts.length) return '';
            return pts.map((p, i) => `${i === 0 ? 'M' : 'L'}${p.x},${p.y}`).join(' ');
        },

        get areaPath() {
            const pts = this.chartPoints;
            if (pts.length < 2) return '';
            const baseline = 230 - 40;
            return `${this.linePath} L${pts[pts.length - 1].x},${baseline} L${pts[0].x},${baseline} Z`;
        },

        get activeDelta() {
            const pts = this.activeSeries.points || [];
            if (pts.length < 2) return null;
            return Math.round((Number(pts[pts.length - 1].score) - Number(pts[0].score)) * 100) / 100;
        },

        get activeLatest() {
            const pts = this.activeSeries.points || [];
            return pts.length ? pts[pts.length - 1] : null;
        },

        get activeFocusedIndex() {
            const pts = this.chartPoints;
            if (!pts.length) return -1;
            if (this.selectedIndex !== null && pts[this.selectedIndex]) {
                return this.selectedIndex;
            }
            return pts.length - 1;
        },

        get focusedPoint() {
            const idx = this.activeFocusedIndex;
            return idx >= 0 ? this.chartPoints[idx] : null;
        },

        get missingSemestersText() {
            const pts = this.activeSeries.points || [];
            const nums = pts
                .map((p) => {
                    const m = String(p.short_label || '').match(/(\d+)/);
                    return m ? parseInt(m[1], 10) : null;
                })
                .filter((n) => n !== null);
            if (nums.length < 2) return '';
            const minN = Math.min(...nums);
            const maxN = Math.max(...nums);
            const present = new Set(nums);
            const missing = [];
            for (let s = minN; s <= maxN; s++) {
                if (!present.has(s)) missing.push(`Semester ${s}`);
            }
            return missing.join(', ');
        },

        rebuildSeriesSvg() {
            const gridLayer = this.$refs.gridLayer;
            const kktpLayer = this.$refs.kktpLayer;
            const areaLayer = this.$refs.areaLayer;
            const lineLayer = this.$refs.lineLayer;
            const pointsLayer = this.$refs.pointsLayer;

            if (!gridLayer || !kktpLayer || !areaLayer || !lineLayer || !pointsLayer) {
                return;
            }

            // 1. Horizontal Y-axis guide lines & labels
            gridLayer.replaceChildren();
            this.yTicks.forEach((tick) => {
                const g = createSvgElement('g');
                g.appendChild(createSvgElement('line', {
                    x1: 44,
                    y1: tick.y,
                    x2: 614,
                    y2: tick.y,
                    stroke: '#CBD5E1',
                    'stroke-width': 1,
                    'stroke-dasharray': '3 3',
                }));
                g.appendChild(createSvgElement('text', {
                    x: 36,
                    y: tick.y + 4,
                    'text-anchor': 'end',
                    'font-size': 11,
                    fill: '#475569',
                    'font-family': 'Plus Jakarta Sans, sans-serif',
                }, tick.val));
                gridLayer.appendChild(g);
            });

            // 2. KKTP threshold line (subject mode)
            kktpLayer.replaceChildren();
            if (this.kktpY !== null) {
                const g = createSvgElement('g');
                g.appendChild(createSvgElement('line', {
                    x1: 44,
                    y1: this.kktpY,
                    x2: 614,
                    y2: this.kktpY,
                    stroke: '#D97706',
                    'stroke-width': 1.5,
                    'stroke-dasharray': '6 4',
                }));
                g.appendChild(createSvgElement('text', {
                    x: 614,
                    y: this.kktpY - 5,
                    'text-anchor': 'end',
                    'font-size': 10,
                    'font-weight': 700,
                    fill: '#B45309',
                    'font-family': 'Plus Jakarta Sans, sans-serif',
                }, `KKTP ${this.activeSeries.kktp}`));
                kktpLayer.appendChild(g);
            }

            // 3. Area & Main Line Paths
            const areaD = this.areaPath;
            if (areaD) {
                areaLayer.setAttribute('d', areaD);
                areaLayer.classList.remove('hidden');
            } else {
                areaLayer.removeAttribute('d');
                areaLayer.classList.add('hidden');
            }

            const lineD = this.linePath;
            if (this.chartPoints.length > 1 && lineD) {
                lineLayer.setAttribute('d', lineD);
                lineLayer.classList.remove('hidden');
            } else {
                lineLayer.removeAttribute('d');
                lineLayer.classList.add('hidden');
            }

            // 4. Interactive Data Points
            pointsLayer.replaceChildren();
            this.pointMarkerCircles = [];

            this.chartPoints.forEach((pt, idx) => {
                const g = createSvgElement('g', {
                    class: 'cursor-pointer focus-visible:outline-2 focus-visible:outline-[#0B2D5C]',
                    tabindex: 0,
                    role: 'button',
                    'aria-label': `${pt.label}: nilai ${pt.score}`,
                });

                const selectPoint = () => {
                    this.selectedIndex = idx;
                };

                g.addEventListener('mouseenter', selectPoint);
                g.addEventListener('click', selectPoint);
                g.addEventListener('focus', selectPoint);
                g.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        selectPoint();
                    }
                });

                // Hit target circle (>= 28px diameter in SVG coordinates)
                g.appendChild(createSvgElement('circle', {
                    cx: pt.x,
                    cy: pt.y,
                    r: 14,
                    fill: 'transparent',
                }));

                const marker = createSvgElement('circle', {
                    cx: pt.x,
                    cy: pt.y,
                    r: 5,
                    fill: '#FFFFFF',
                    stroke: '#0B2D5C',
                    'stroke-width': 2.5,
                });
                this.pointMarkerCircles.push(marker);
                g.appendChild(marker);

                g.appendChild(createSvgElement('text', {
                    x: pt.x,
                    y: pt.y - 12,
                    'text-anchor': 'middle',
                    'font-size': 11,
                    'font-weight': 700,
                    fill: '#0B2D5C',
                    'font-family': 'Space Grotesk, sans-serif',
                }, Number(pt.score).toFixed(1)));

                g.appendChild(createSvgElement('text', {
                    x: pt.x,
                    y: 210,
                    'text-anchor': 'middle',
                    'font-size': 11,
                    'font-weight': 600,
                    fill: '#334155',
                    'font-family': 'Plus Jakarta Sans, sans-serif',
                }, pt.short_label || ''));

                g.appendChild(createSvgElement('text', {
                    x: pt.x,
                    y: 224,
                    'text-anchor': 'middle',
                    'font-size': 9.5,
                    fill: '#64748B',
                    'font-family': 'Plus Jakarta Sans, sans-serif',
                }, pt.class_name || ''));

                pointsLayer.appendChild(g);
            });

            this.syncFocusedPointStyles();
        },

        syncFocusedPointStyles() {
            const focusedIdx = this.activeFocusedIndex;
            this.pointMarkerCircles.forEach((circle, idx) => {
                const isFocused = idx === focusedIdx;
                circle.setAttribute('r', isFocused ? '7' : '5');
                circle.setAttribute('fill', isFocused ? '#FBBF24' : '#FFFFFF');
            });
        },
    }));
};

if (window.Alpine) {
    registerGradeTrendChart();
} else {
    document.addEventListener('alpine:init', registerGradeTrendChart);
}
