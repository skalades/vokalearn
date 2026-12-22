<form action="{{ route('homeroom.leger.update') }}"
      method="POST"
      @submit="isSubmitting = true"
      class="space-y-4"
      :class="dirtySummary.total > 0 ? 'pb-6' : ''">
    @csrf
    <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
    <input type="hidden" name="academic_year_id" value="{{ $selectedYear->id }}">
    <input type="hidden" name="grade_level" value="{{ (int) $activeSheet }}">

    {{-- Hidden inputs untuk deskripsi capaian yang diubah melalui modal --}}
    @foreach($rows as $row)
        @php $stuId = $row['student_id']; @endphp
        @foreach($columns as $col)
            @php $ccId = $col['course_class_id']; @endphp
            <template x-if="isDescDirty({{ $stuId }}, {{ $ccId }})">
                <div>
                    <input type="hidden" name="descriptions[{{ $stuId }}][{{ $ccId }}][strength]" :value="descs[{{ $stuId }}]?.[{{ $ccId }}]?.strength ?? ''">
                    <input type="hidden" name="descriptions[{{ $stuId }}][{{ $ccId }}][guidance]" :value="descs[{{ $stuId }}]?.[{{ $ccId }}]?.guidance ?? ''">
                </div>
            </template>
        @endforeach
    @endforeach

    {{-- Legenda Status Sel (Bukan warna semata, dilengkapi simbol, pola garis, & teks kontras tinggi) --}}
    <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-xs text-slate-700">
        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-1.5">
                <span class="w-3.5 h-3.5 rounded bg-[#FEF9E7] border border-amber-700 inline-block" aria-hidden="true"></span>
                <span><strong>*</strong> Diubah (belum disimpan)</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-3.5 h-3.5 rounded bg-rose-50 border border-rose-600 inline-block" aria-hidden="true"></span>
                <span><strong>!</strong> Di bawah KKTP</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-3.5 h-3.5 rounded bg-sky-50 border border-dashed border-sky-700 inline-block" aria-hidden="true"></span>
                <span><strong>?</strong> Nilai mapel kosong</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="px-1.5 py-0.5 rounded bg-[#EBF2FA] text-[#0B2D5C] border border-[#0B2D5C]/30 text-[10px] font-bold">K</span>
                <span>Deskripsi capaian telah diisi</span>
            </span>
        </div>
        <div class="flex flex-wrap items-center gap-3 font-semibold text-[#0B2D5C]">
            <span x-show="sheetTotalEmptyCells > 0" x-cloak class="px-2 py-0.5 rounded-md bg-sky-50 border border-dashed border-sky-700 text-sky-900 text-[11px] font-bold tabular-nums">
                <span x-text="sheetTotalEmptyCells"></span> sel nilai kosong
            </span>
            <span>
                Rata-rata Kelas: <strong class="font-space tabular-nums" x-text="formatNumber(classOverallAvg)"></strong>
            </span>
        </div>
    </div>

    {{-- MODE 1: TABEL SPREADSHEET LEGER EXCEL --}}
    <div x-show="viewMode === 'sheet'" class="bg-white rounded-2xl border border-[#0B2D5C]/20 shadow-xs overflow-hidden">
        <div class="overflow-auto max-h-[74dvh] max-w-full custom-scrollbar">
            <table class="min-w-full border-collapse text-xs">
                <thead class="sticky top-0 z-30">
                    {{-- Baris Header 1: Pengelompokan Kolom --}}
                    <tr class="bg-[#0B2D5C] text-white">
                        <th rowspan="2" scope="col" class="w-11 min-w-[44px] max-w-[44px] px-2 py-2.5 text-center font-space font-bold border-r border-white/15 sm:sticky sm:left-0 sm:z-40 bg-[#0B2D5C]">
                            No
                        </th>
                        <th rowspan="2" scope="col" class="min-w-[168px] sm:min-w-[215px] px-3 py-2.5 text-left font-bold border-r border-white/20 sm:sticky sm:left-11 sm:z-40 bg-[#0B2D5C] sm:shadow-[2px_0_0_0_rgba(11,45,92,0.3)]">
                            Peserta Didik (NIS / NISN)
                        </th>

                        <th x-show="umumCount > 0"
                            :colspan="umumCount"
                            scope="colgroup"
                            title="Kelompok A Mata Pelajaran Umum Kurikulum Merdeka SMK"
                            class="px-3 py-2 text-center font-extrabold tracking-tight bg-[#123E7A] text-[#FBBF24] border-b border-r border-white/15">
                            Kelompok A &middot; Mata Pelajaran Umum
                        </th>

                        <th x-show="kejuruanCount > 0"
                            :colspan="kejuruanCount"
                            scope="colgroup"
                            title="Kelompok B Mata Pelajaran Kejuruan & Pendukung SMK (mencakup Matematika, Bahasa Inggris, Informatika, IPAS, Dasar & Konsentrasi Keahlian, PKK, PKL, dan Mapel Pilihan)"
                            class="px-3 py-2 text-center font-extrabold tracking-tight bg-[#071E3D] text-[#FBBF24] border-b border-r border-white/15">
                            Kelompok B &middot; Mata Pelajaran Kejuruan
                        </th>

                        <th colspan="3" scope="colgroup" class="px-3 py-2 text-center font-extrabold bg-[#0B2D5C] text-[#DAE7F7] border-b border-r border-white/15">
                            Rekapitulasi Otomatis
                        </th>

                        <th x-show="showAttendanceCols" x-cloak colspan="4" scope="colgroup" class="px-3 py-2 text-center font-extrabold bg-[#123E7A] text-[#DAE7F7] border-b border-white/15">
                            Kehadiran &amp; Keputusan Rapor
                        </th>
                    </tr>

                    {{-- Baris Header 2: Nama/Kode Mapel + KKTP --}}
                    <tr class="bg-[#F3F6FB] text-[#0B2D5C] border-b border-slate-300">
                        @foreach($columns as $col)
                            <th x-show="categoryFilter === 'all' || categoryFilter === '{{ $col['category'] }}'"
                                scope="col"
                                title="{{ $col['name'] }} (Guru: {{ $col['teacher_name'] }} | KKTP: {{ $col['kktp'] }})"
                                class="px-1.5 py-2 text-center border-r border-slate-300 align-top"
                                :class="showFullSubjectNames ? 'min-w-[138px]' : 'min-w-[78px]'">
                                <div class="flex flex-col items-center gap-0.5">
                                    <span class="text-[11px] font-space font-bold text-slate-700">{{ $col['excel_col'] }}</span>
                                    <span class="font-extrabold text-[#0B2D5C] leading-tight" x-show="!showFullSubjectNames">{{ $col['short_label'] }}</span>
                                    <span class="font-bold text-[#0B2D5C] text-[11px] leading-snug line-clamp-2" x-show="showFullSubjectNames" x-cloak>{{ $col['name'] }}</span>
                                    <span class="text-[11px] font-semibold text-slate-700 tabular-nums">KKTP {{ (int) $col['kktp'] }}</span>
                                </div>
                            </th>
                        @endforeach

                        <th scope="col" class="min-w-[72px] px-2.5 py-2 text-right font-extrabold text-[#0B2D5C] border-r border-slate-300 bg-[#EBF2FA]">
                            Jumlah
                        </th>
                        <th scope="col" class="min-w-[72px] px-2.5 py-2 text-right font-extrabold text-[#0B2D5C] border-r border-slate-300 bg-[#EBF2FA]">
                            Rata2
                        </th>
                        <th scope="col" class="min-w-[64px] px-2 py-2 text-center font-extrabold text-[#0B2D5C] border-r border-slate-300 bg-[#EBF2FA]">
                            Rank
                        </th>

                        <th x-show="showAttendanceCols" x-cloak scope="col" class="min-w-[58px] px-1.5 py-2 text-center font-bold text-slate-700 border-r border-slate-300">Sakit</th>
                        <th x-show="showAttendanceCols" x-cloak scope="col" class="min-w-[58px] px-1.5 py-2 text-center font-bold text-slate-700 border-r border-slate-300">Izin</th>
                        <th x-show="showAttendanceCols" x-cloak scope="col" class="min-w-[58px] px-1.5 py-2 text-center font-bold text-slate-700 border-r border-slate-300">Alfa</th>
                        <th x-show="showAttendanceCols" x-cloak scope="col" class="min-w-[148px] px-2 py-2 text-left font-bold text-slate-700">Keputusan</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-200 bg-white">
                    @foreach($rows as $rowIdx => $row)
                        @php
                            $stuId = $row['student_id'];
                            $stuObjJs = [
                                'student_id' => $stuId,
                                'row_number' => $row['row_number'],
                                'excel_row' => $row['excel_row'],
                                'name' => $row['name'],
                                'nis' => $row['nis'],
                                'nisn' => $row['nisn'],
                            ];
                        @endphp
                        <tr x-show="matchesStudent(@js($stuObjJs))"
                            class="transition-colors hover:bg-[#F3F6FB]/75"
                            :class="activeCell.stuId === {{ $stuId }} ? 'bg-[#EBF2FA]/45' : ''">
                            {{-- Nomor Urut Baris --}}
                            <td class="w-11 min-w-[44px] max-w-[44px] px-2 py-1.5 text-center font-space font-bold text-slate-700 tabular-nums border-r border-slate-200 sm:sticky sm:left-0 sm:z-10 bg-[#F3F6FB]">
                                {{ $row['row_number'] }}
                            </td>

                            {{-- Identitas Siswa (Sticky Kiri pada Tablet/Desktop) --}}
                            <td class="px-3 py-1.5 border-r border-slate-300 sm:sticky sm:left-11 sm:z-10 sm:shadow-[2px_0_0_0_rgba(100,120,148,0.28)]"
                                :class="activeCell.stuId === {{ $stuId }} ? 'bg-[#EBF2FA]' : 'bg-white'">
                                <div class="flex items-center justify-between gap-2 min-w-0">
                                    <div class="min-w-0">
                                        <a href="{{ $row['history_url'] }}"
                                           class="font-bold text-[#0B2D5C] hover:underline truncate block max-w-[150px] sm:max-w-[195px] py-0.5 focus-visible:outline-2 focus-visible:outline-[#0B2D5C] rounded-xs"
                                           title="Buka riwayat akademik {{ $row['name'] }}">
                                            {{ $row['name'] }}
                                        </a>
                                        <p class="text-[11px] font-mono text-slate-600 tabular-nums">
                                            {{ $row['nis'] }} &bull; {{ $row['nisn'] }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <span x-show="rowStats({{ $stuId }}).emptyCount > 0" x-cloak
                                              class="px-1.5 py-0.5 rounded bg-sky-50 border border-dashed border-sky-700 text-sky-900 text-[10px] font-extrabold tabular-nums"
                                              :title="rowStats({{ $stuId }}).emptyCount + ' nilai mapel masih kosong'">
                                            ?<span x-text="rowStats({{ $stuId }}).emptyCount"></span>
                                        </span>
                                        <span x-show="isRowDirty({{ $stuId }})" x-cloak
                                              class="px-1.5 py-0.5 rounded bg-[#FEF9E7] border border-amber-700 text-amber-950 text-[10px] font-extrabold"
                                              title="Baris ini memiliki perubahan yang belum disimpan">
                                            *
                                        </span>
                                    </div>
                                </div>
                            </td>

                            {{-- Sel Nilai per Mata Pelajaran --}}
                            @foreach($columns as $col)
                                @php
                                    $ccId = $col['course_class_id'];
                                    $colObjJs = [
                                        'course_class_id' => $ccId,
                                        'excel_col' => $col['excel_col'],
                                        'short_label' => $col['short_label'],
                                        'name' => $col['name'],
                                        'kktp' => $col['kktp'],
                                        'teacher_name' => $col['teacher_name'],
                                    ];
                                @endphp
                                <td x-show="categoryFilter === 'all' || categoryFilter === '{{ $col['category'] }}'"
                                    class="p-1 border-r border-slate-200 align-middle">
                                    <div class="relative">
                                        <input type="text"
                                               inputmode="decimal"
                                               data-leger-cell="{{ $stuId }}-{{ $ccId }}"
                                               aria-label="Nilai {{ $col['name'] }} untuk {{ $row['name'] }}"
                                               placeholder="Kosong"
                                               x-model="scores[{{ $stuId }}][{{ $ccId }}]"
                                               :name="isScoreDirty({{ $stuId }}, {{ $ccId }}) ? 'grades[{{ $stuId }}][{{ $ccId }}]' : null"
                                               @focus="selectActiveCell(@js($stuObjJs), @js($colObjJs))"
                                               @click="$el.select()"
                                               @keydown="handleCellKeydown($event, @js($stuObjJs), @js($colObjJs))"
                                               @paste="handleCellPaste($event, @js($stuObjJs), @js($colObjJs))"
                                               class="w-full min-h-[44px] pl-4 pr-2 py-1.5 rounded-lg border text-right font-space font-bold text-xs tabular-nums transition-colors placeholder:text-[11px] placeholder:font-sans focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-[#0B2D5C]"
                                               :class="{
                                                   'bg-rose-100 border-rose-700 text-rose-950 placeholder:text-rose-900': isScoreDirty({{ $stuId }}, {{ $ccId }}) && isScoreInvalid({{ $stuId }}, {{ $ccId }}),
                                                   'bg-[#FEF9E7] border-amber-700 text-amber-950 placeholder:text-amber-900': (isScoreDirty({{ $stuId }}, {{ $ccId }}) || isDescDirty({{ $stuId }}, {{ $ccId }})) && !isScoreInvalid({{ $stuId }}, {{ $ccId }}),
                                                   'bg-rose-50 border-rose-600 text-rose-900': !isScoreDirty({{ $stuId }}, {{ $ccId }}) && !isDescDirty({{ $stuId }}, {{ $ccId }}) && isBelowKktp({{ $stuId }}, {{ $ccId }}, {{ $col['kktp'] }}),
                                                   'bg-sky-50 border-dashed border-sky-700 text-sky-900 placeholder:text-sky-800 placeholder:font-bold hover:border-[#0B2D5C]': !isScoreDirty({{ $stuId }}, {{ $ccId }}) && !isDescDirty({{ $stuId }}, {{ $ccId }}) && isScoreEmpty({{ $stuId }}, {{ $ccId }}),
                                                   'bg-white border-[#647894] text-slate-900 hover:border-[#0B2D5C]': !isScoreDirty({{ $stuId }}, {{ $ccId }}) && !isDescDirty({{ $stuId }}, {{ $ccId }}) && !isBelowKktp({{ $stuId }}, {{ $ccId }}, {{ $col['kktp'] }}) && !isScoreEmpty({{ $stuId }}, {{ $ccId }})
                                               }">

                                        {{-- Penanda Non-Warna: ! untuk < KKTP, ? untuk nilai kosong, * untuk diubah --}}
                                        <span x-show="isScoreDirty({{ $stuId }}, {{ $ccId }}) || isDescDirty({{ $stuId }}, {{ $ccId }})" x-cloak
                                              aria-hidden="true"
                                              class="pointer-events-none absolute top-1 left-1.5 text-[10px] font-extrabold text-amber-900 leading-none">*</span>
                                        <span x-show="!isScoreDirty({{ $stuId }}, {{ $ccId }}) && isBelowKktp({{ $stuId }}, {{ $ccId }}, {{ $col['kktp'] }})" x-cloak
                                              aria-hidden="true"
                                              title="Di bawah KKTP {{ (int) $col['kktp'] }}"
                                              class="pointer-events-none absolute top-1 left-1.5 text-[10px] font-extrabold text-rose-800 leading-none">!</span>
                                        <span x-show="!isScoreDirty({{ $stuId }}, {{ $ccId }}) && !isDescDirty({{ $stuId }}, {{ $ccId }}) && isScoreEmpty({{ $stuId }}, {{ $ccId }})" x-cloak
                                              aria-hidden="true"
                                              title="Nilai {{ $col['name'] }} belum diisi"
                                              class="pointer-events-none absolute top-1 left-1.5 text-[10px] font-extrabold text-sky-800 leading-none">?</span>
                                        <span x-show="(descs[{{ $stuId }}]?.[{{ $ccId }}]?.strength || descs[{{ $stuId }}]?.[{{ $ccId }}]?.guidance)" x-cloak
                                              aria-hidden="true"
                                              class="pointer-events-none absolute bottom-1 left-1.5 text-[10px] font-extrabold text-[#0B2D5C] leading-none">K</span>
                                    </div>
                                </td>
                            @endforeach

                            {{-- Kolom Formula Otomatis: Jumlah, Rata-rata, Peringkat --}}
                            <td class="px-2.5 py-1.5 text-right font-space font-bold text-slate-900 tabular-nums border-r border-slate-200 bg-[#F3F6FB]/70"
                                x-text="formatNumber(rowStats({{ $stuId }}).sum)">
                            </td>
                            <td class="px-2.5 py-1.5 text-right font-space font-extrabold tabular-nums border-r border-slate-200 bg-[#F3F6FB]/70"
                                :class="rowStats({{ $stuId }}).belowKktpCount > 0 ? 'text-rose-800' : 'text-[#0B2D5C]'"
                                x-text="formatNumber(rowStats({{ $stuId }}).avg)">
                            </td>
                            <td class="px-2 py-1.5 text-center font-space font-extrabold text-[#0B2D5C] tabular-nums border-r border-slate-200 bg-[#F3F6FB]/70">
                                <span x-text="rankMap[{{ $stuId }}] ?? '-'"></span>
                            </td>

                            {{-- Kolom Opsional: Kehadiran (S/I/A) & Keputusan Rapor --}}
                            <td x-show="showAttendanceCols" x-cloak class="p-1 border-r border-slate-200">
                                <input type="number" min="0" max="365"
                                       aria-label="Hari sakit {{ $row['name'] }}"
                                       x-model.number="att[{{ $stuId }}].sick_days"
                                       :name="isRowAttDirty({{ $stuId }}) ? 'attendance[{{ $stuId }}][sick_days]' : null"
                                       class="w-full min-h-[44px] px-1.5 py-1.5 rounded-lg border text-center font-space font-bold text-xs tabular-nums focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                                       :class="isAttDirty({{ $stuId }}, 'sick_days') ? 'bg-[#FEF9E7] border-amber-700 text-amber-950' : 'bg-white border-[#647894] text-slate-900'">
                            </td>
                            <td x-show="showAttendanceCols" x-cloak class="p-1 border-r border-slate-200">
                                <input type="number" min="0" max="365"
                                       aria-label="Hari izin {{ $row['name'] }}"
                                       x-model.number="att[{{ $stuId }}].permission_days"
                                       :name="isRowAttDirty({{ $stuId }}) ? 'attendance[{{ $stuId }}][permission_days]' : null"
                                       class="w-full min-h-[44px] px-1.5 py-1.5 rounded-lg border text-center font-space font-bold text-xs tabular-nums focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                                       :class="isAttDirty({{ $stuId }}, 'permission_days') ? 'bg-[#FEF9E7] border-amber-700 text-amber-950' : 'bg-white border-[#647894] text-slate-900'">
                            </td>
                            <td x-show="showAttendanceCols" x-cloak class="p-1 border-r border-slate-200">
                                <input type="number" min="0" max="365"
                                       aria-label="Hari tanpa keterangan {{ $row['name'] }}"
                                       x-model.number="att[{{ $stuId }}].absent_days"
                                       :name="isRowAttDirty({{ $stuId }}) ? 'attendance[{{ $stuId }}][absent_days]' : null"
                                       class="w-full min-h-[44px] px-1.5 py-1.5 rounded-lg border text-center font-space font-bold text-xs tabular-nums focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                                       :class="isAttDirty({{ $stuId }}, 'absent_days') ? 'bg-[#FEF9E7] border-amber-700 text-amber-950' : 'bg-white border-[#647894] text-slate-900'">
                            </td>
                            <td x-show="showAttendanceCols" x-cloak class="p-1">
                                <select aria-label="Keputusan rapor {{ $row['name'] }}"
                                        x-model="dec[{{ $stuId }}]"
                                        :name="isDecDirty({{ $stuId }}) ? 'decisions[{{ $stuId }}]' : null"
                                        class="cursor-pointer w-full min-h-[44px] px-2 py-1.5 rounded-lg border text-xs font-bold focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                                        :class="isDecDirty({{ $stuId }}) ? 'bg-[#FEF9E7] border-amber-700 text-amber-950' : 'bg-white border-[#647894] text-slate-800'">
                                    <option value="lanjut_semester">Lanjut Semester</option>
                                    <option value="naik_kelas">Naik Kelas</option>
                                    <option value="tinggal_kelas">Tinggal Kelas</option>
                                    <option value="lulus">Lulus</option>
                                </select>
                            </td>
                        </tr>
                    @endforeach

                    {{-- Baris Kosong Saat Filter Pencarian Tidak Menemukan Siswa --}}
                    <tr x-show="visibleStudents.length === 0" x-cloak>
                        <td colspan="40" class="px-6 py-8 text-center text-slate-700">
                            <p class="font-extrabold text-[#0B2D5C] text-sm">Tidak ada siswa yang cocok dengan filter aktif</p>
                            <p class="text-xs text-slate-600 mt-1">Ubah kata kunci pencarian atau kembalikan filter baris ke Semua Siswa.</p>
                            <button type="button" @click="search = ''; rowFilter = 'all'"
                                    class="mt-3 min-h-[44px] px-4 py-2 rounded-xl bg-[#0B2D5C] text-[#FBBF24] font-extrabold text-xs">
                                Reset Filter Pencarian
                            </button>
                        </td>
                    </tr>
                </tbody>

                {{-- Footer Statistik Kelas per Mata Pelajaran --}}
                <tfoot class="bg-[#F3F6FB] border-t-2 border-[#0B2D5C]/25 text-xs font-bold text-[#0B2D5C]">
                    <tr>
                        <td colspan="2" class="px-3 py-2.5 text-left border-r border-slate-300 sm:sticky sm:left-0 sm:z-10 bg-[#F3F6FB]">
                            Rata-rata Kelas per Mapel
                        </td>
                        @foreach($columns as $col)
                            <td x-show="categoryFilter === 'all' || categoryFilter === '{{ $col['category'] }}'"
                                class="px-2 py-2.5 text-right font-space tabular-nums border-r border-slate-300"
                                x-text="formatNumber(colStats({{ $col['course_class_id'] }}, {{ $col['kktp'] }}).avg)">
                            </td>
                        @endforeach
                        <td class="px-2.5 py-2.5 text-right text-slate-700 border-r border-slate-300">-</td>
                        <td class="px-2.5 py-2.5 text-right font-space font-extrabold tabular-nums border-r border-slate-300"
                            x-text="formatNumber(classOverallAvg)"></td>
                        <td class="px-2 py-2.5 text-center text-slate-700 border-r border-slate-300">-</td>
                        <td x-show="showAttendanceCols" x-cloak colspan="4" class="px-2 py-2.5 text-slate-700"></td>
                    </tr>
                    <tr class="border-t border-slate-200 text-[11px] text-slate-700">
                        <td colspan="2" class="px-3 py-2 text-left border-r border-slate-300 sm:sticky sm:left-0 sm:z-10 bg-[#F3F6FB]">
                            Jumlah Siswa di Bawah KKTP
                        </td>
                        @foreach($columns as $col)
                            <td x-show="categoryFilter === 'all' || categoryFilter === '{{ $col['category'] }}'"
                                class="px-2 py-2 text-right font-space tabular-nums border-r border-slate-300"
                                :class="colStats({{ $col['course_class_id'] }}, {{ $col['kktp'] }}).below > 0 ? 'text-rose-800 bg-rose-50/70 font-extrabold' : 'text-emerald-800'"
                                x-text="colStats({{ $col['course_class_id'] }}, {{ $col['kktp'] }}).below">
                            </td>
                        @endforeach
                        <td colspan="3" class="px-2.5 py-2 border-r border-slate-300"></td>
                        <td x-show="showAttendanceCols" x-cloak colspan="4"></td>
                    </tr>
                    <tr class="border-t border-slate-200 text-[11px] text-slate-700">
                        <td colspan="2" class="px-3 py-2 text-left border-r border-slate-300 sm:sticky sm:left-0 sm:z-10 bg-[#F3F6FB]">
                            Jumlah Nilai Mapel Kosong
                        </td>
                        @foreach($columns as $col)
                            <td x-show="categoryFilter === 'all' || categoryFilter === '{{ $col['category'] }}'"
                                class="px-2 py-2 text-right font-space tabular-nums border-r border-slate-300"
                                :class="colStats({{ $col['course_class_id'] }}, {{ $col['kktp'] }}).empty > 0 ? 'text-sky-900 bg-sky-50/80 font-extrabold' : 'text-emerald-800'"
                                x-text="colStats({{ $col['course_class_id'] }}, {{ $col['kktp'] }}).empty">
                            </td>
                        @endforeach
                        <td colspan="3" class="px-2.5 py-2 text-right font-space tabular-nums border-r border-slate-300"
                            :class="sheetTotalEmptyCells > 0 ? 'text-sky-900 font-extrabold' : 'text-emerald-800'"
                            x-text="sheetTotalEmptyCells > 0 ? (sheetTotalEmptyCells + ' kosong') : 'Lengkap'"></td>
                        <td x-show="showAttendanceCols" x-cloak colspan="4"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- MODE 2: TAMPILAN KARTU PER SISWA (NYAMAN UNTUK LAYAR SEMPIT / MOBILE) --}}
    <div x-show="viewMode === 'cards'" x-cloak class="space-y-3">
        @foreach($rows as $row)
            @php
                $stuId = $row['student_id'];
                $stuObjJs = [
                    'student_id' => $stuId,
                    'row_number' => $row['row_number'],
                    'excel_row' => $row['excel_row'],
                    'name' => $row['name'],
                    'nis' => $row['nis'],
                    'nisn' => $row['nisn'],
                ];
            @endphp
            <div x-show="matchesStudent(@js($stuObjJs))"
                 x-data="{ expanded: {{ $loop->index < 2 ? 'true' : 'false' }} }"
                 class="bg-white rounded-2xl border border-[#0B2D5C]/15 shadow-xs overflow-hidden text-xs">
                <button type="button"
                        @click="expanded = !expanded"
                        :aria-expanded="expanded.toString()"
                        class="w-full min-h-[52px] px-4 py-3 bg-[#F3F6FB] flex items-center justify-between gap-3 text-left focus-visible:outline-2 focus-visible:outline-[#0B2D5C]">
                    <div class="min-w-0">
                        <p class="font-extrabold text-[#0B2D5C] text-sm truncate">
                            {{ $row['row_number'] }}. {{ $row['name'] }}
                        </p>
                        <p class="text-[11px] font-mono text-slate-600 mt-0.5">
                            NISN {{ $row['nisn'] }} &bull; Rata2: <strong class="text-[#0B2D5C]" x-text="formatNumber(rowStats({{ $stuId }}).avg)"></strong> &bull; Rank #<span x-text="rankMap[{{ $stuId }}] ?? '-'"></span>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                        <span x-show="rowStats({{ $stuId }}).belowKktpCount > 0" x-cloak class="px-2 py-0.5 rounded-md bg-rose-50 border border-rose-600 text-rose-900 font-extrabold text-[11px] tabular-nums">
                            !<span x-text="rowStats({{ $stuId }}).belowKktpCount"></span> &lt; KKTP
                        </span>
                        <span x-show="rowStats({{ $stuId }}).emptyCount > 0" x-cloak class="px-2 py-0.5 rounded-md bg-sky-50 border border-dashed border-sky-700 text-sky-900 font-extrabold text-[11px] tabular-nums">
                            ?<span x-text="rowStats({{ $stuId }}).emptyCount"></span> kosong
                        </span>
                        <span x-show="isRowDirty({{ $stuId }})" x-cloak class="px-2 py-0.5 rounded-md bg-[#FEF9E7] border border-amber-700 text-amber-950 font-extrabold text-[11px]">
                            Diubah
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-white border border-[#647894] text-[#0B2D5C] font-bold text-[11px]"
                              x-text="expanded ? 'Tutup' : 'Edit Nilai'"></span>
                    </div>
                </button>

                <div x-show="expanded" x-cloak class="p-4 border-t border-slate-200 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($columns as $col)
                            @php $ccId = $col['course_class_id']; @endphp
                            <div x-show="categoryFilter === 'all' || categoryFilter === '{{ $col['category'] }}'"
                                 class="p-2.5 rounded-xl border flex items-center justify-between gap-2"
                                 :class="isScoreEmpty({{ $stuId }}, {{ $ccId }}) && !isScoreDirty({{ $stuId }}, {{ $ccId }})
                                     ? 'border-dashed border-sky-700 bg-sky-50/60'
                                     : 'border-slate-200 bg-[#F3F6FB]/50'">
                                <label for="mobile-cell-{{ $stuId }}-{{ $ccId }}" class="min-w-0 flex-1">
                                    <span class="block font-bold text-[#0B2D5C] truncate">{{ $col['name'] }}</span>
                                    <span class="block text-[11px] text-slate-600">
                                        KKTP {{ (int) $col['kktp'] }}
                                        <span x-show="isScoreEmpty({{ $stuId }}, {{ $ccId }})" x-cloak class="font-bold text-sky-800">&bull; ? Kosong</span>
                                        <span x-show="isBelowKktp({{ $stuId }}, {{ $ccId }}, {{ $col['kktp'] }})" x-cloak class="font-bold text-rose-800">&bull; ! Di bawah KKTP</span>
                                    </span>
                                </label>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <input id="mobile-cell-{{ $stuId }}-{{ $ccId }}"
                                           type="text"
                                           inputmode="decimal"
                                           placeholder="Kosong"
                                           x-model="scores[{{ $stuId }}][{{ $ccId }}]"
                                           class="w-20 min-h-[44px] px-2.5 py-2 rounded-xl border text-right font-space font-bold text-base sm:text-xs tabular-nums placeholder:text-[11px] placeholder:font-sans focus-visible:outline-2 focus-visible:outline-[#0B2D5C]"
                                           :class="isScoreDirty({{ $stuId }}, {{ $ccId }})
                                               ? 'bg-[#FEF9E7] border-amber-700 text-amber-950'
                                               : (isBelowKktp({{ $stuId }}, {{ $ccId }}, {{ $col['kktp'] }})
                                                   ? 'bg-rose-50 border-rose-600 text-rose-900'
                                                   : (isScoreEmpty({{ $stuId }}, {{ $ccId }})
                                                       ? 'bg-sky-50 border-dashed border-sky-700 text-sky-900 placeholder:text-sky-800 placeholder:font-bold'
                                                       : 'bg-white border-[#647894] text-slate-900'))">
                                    <button type="button"
                                            aria-label="Edit deskripsi capaian {{ $col['name'] }} untuk {{ $row['name'] }}"
                                            @click="openDescModal({{ $stuId }}, {{ $ccId }}, '#mobile-cell-{{ $stuId }}-{{ $ccId }}')"
                                            class="min-w-[44px] min-h-[44px] rounded-xl bg-white border border-[#647894] text-[#0B2D5C] inline-flex items-center justify-center hover:bg-[#EBF2FA]">
                                        <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Batch Action & Audit Reason Bar (Sticky hanya saat ada perubahan agar tidak menutupi baris/kartu di mobile) --}}
    <div class="rounded-2xl border p-3.5 sm:px-5 sm:py-3.5 transition-colors"
         :class="dirtySummary.total > 0
             ? 'sticky bottom-3 z-30 bg-[#0B2D5C] border-[#0B2D5C] text-white shadow-md'
             : 'relative bg-white border-[#647894] text-slate-800 shadow-xs'">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs">
            <div class="space-y-1">
                <template x-if="dirtySummary.total === 0">
                    <p class="font-bold text-[#0B2D5C]">
                        Semua data leger pada sheet ini sudah tersimpan. Klik sel nilai mana pun untuk mengedit langsung.
                    </p>
                </template>
                <template x-if="dirtySummary.total > 0">
                    <div>
                        <p class="font-extrabold text-[#FBBF24] text-sm">
                            <span x-text="dirtySummary.total"></span> perubahan siap disimpan ke database &amp; Audit Log
                        </p>
                        <p class="text-[#DAE7F7] text-[11px]">
                            Nilai mapel: <strong x-text="dirtySummary.scoreCount"></strong> &bull;
                            Deskripsi capaian: <strong x-text="dirtySummary.descCount"></strong> &bull;
                            Kehadiran/keputusan: <strong x-text="dirtySummary.raporCount"></strong>
                            <span x-show="dirtySummary.invalidCount > 0" class="text-rose-300 font-extrabold ml-1">
                                (<span x-text="dirtySummary.invalidCount"></span> nilai tidak valid: wajib angka 0-100)
                            </span>
                        </p>
                    </div>
                </template>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <div class="w-full sm:w-72">
                    <label for="leger-audit-reason" class="sr-only">Alasan perubahan leger untuk Audit Log</label>
                    <input id="leger-audit-reason"
                           type="text"
                           name="reason"
                           required
                           maxlength="500"
                           x-model="auditReason"
                           placeholder="Alasan perubahan (tercatat di Audit Log)"
                           class="w-full min-h-[44px] rounded-xl border px-3 py-2 text-base sm:text-xs font-semibold focus-visible:outline-2 focus-visible:outline-[#FBBF24]"
                           :class="dirtySummary.total > 0 ? 'bg-white text-slate-900 border-white' : 'bg-[#F3F6FB] text-slate-800 border-[#647894]'">
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            x-show="dirtySummary.total > 0"
                            x-cloak
                            @click="resetAllChanges()"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/30 text-white font-bold focus-visible:outline-2 focus-visible:outline-[#FBBF24]">
                        Reset
                    </button>

                    <button type="submit"
                            :disabled="dirtySummary.total === 0 || dirtySummary.invalidCount > 0 || auditReason.trim() === ''"
                            class="min-h-[44px] px-5 py-2.5 rounded-xl font-extrabold transition-colors focus-visible:outline-2 focus-visible:outline-[#FBBF24]"
                            :class="(dirtySummary.total > 0 && dirtySummary.invalidCount === 0 && auditReason.trim() !== '')
                                ? 'bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] cursor-pointer shadow-xs'
                                : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                        Simpan Perubahan Leger
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
