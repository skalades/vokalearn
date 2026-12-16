@php
    $school = $student->school;
    $geofenceEnabled = ($school?->setting('geofence_enabled', '1') ?? '1') === '1';
    $faceEnabled = ($school?->setting('face_recognition_enabled', '0') ?? '0') === '1';
    $lateCutoff = $school?->setting('checkin_late', '07:15') ?? '07:15';
    $radiusMeters = (int) ($school?->geofence_radius_meters ?: 150);
    $schoolLat = $school?->latitude;
    $schoolLng = $school?->longitude;

    $hasCheckin = (bool) $todayAttendance?->checkin_at;
    $hasCheckout = (bool) $todayAttendance?->checkout_at;
    $isLeaveToday = in_array($todayAttendance?->final_status, ['izin', 'sakit'], true);
    $attendedSessionsCount = $sessionAttMap->whereIn('status', ['hadir', 'dispen'])->count();
    $totalSessionsCount = $todaySessions->count();
    $allSessionsDone = $totalSessionsCount > 0 && $attendedSessionsCount >= $totalSessionsCount;

    $statusHeadline = 'Belum check-in';
    if ($student->is_on_pkl) {
        $statusHeadline = 'Sedang PKL';
    } elseif ($isLeaveToday) {
        $statusHeadline = ucfirst($todayAttendance->final_status);
    } elseif ($hasCheckin && $hasCheckout) {
        $statusHeadline = 'Presensi lengkap';
    } elseif ($hasCheckin) {
        $statusHeadline = 'Sudah masuk · ' . $todayAttendance->checkin_at->format('H.i');
    }

    $focusSection = null;
    if ($errors->hasAny(['attendance_date', 'gate_status', 'request_reason', 'attachment'])) {
        $focusSection = 'izin-section';
    } elseif ($errors->has('qr_token') || request('tab') === 'qr') {
        $focusSection = 'qr-section';
    } elseif (request('tab') === 'riwayat') {
        $focusSection = 'riwayat-section';
    }
@endphp

<x-student-mobile-layout title="Presensi | VokaLearn">
    <div
        x-data="{
            focusTarget: @js($focusSection),
            init() {
                if (this.focusTarget) {
                    this.$nextTick(() => {
                        document.getElementById(this.focusTarget)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                }
            }
        }"
    >
        <!-- Forest Hero with 3-Step Daily Stepper (High-contrast #7CA5D6 connector >= 5.64:1) -->
        <x-student.page-hero
            :backHref="route('student.home')"
            backLabel="Kembali"
            title="Presensi"
        >
            <div class="space-y-4">
                <div class="space-y-0.5">
                    <p class="text-xs text-[#C4D8F0] font-medium">
                        {{ now()->isoFormat('dddd, D MMMM Y') }} &bull; {{ now()->format('H.i') }} {{ $student->school?->timezoneAbbreviation() ?? 'WIB' }}
                    </p>
                    <p class="text-xs text-[#C4D8F0] font-medium pt-1">Status hari ini</p>
                    <p class="text-2xl sm:text-3xl font-extrabold font-space text-white tracking-tight leading-tight">
                        {{ $statusHeadline }}
                    </p>
                </div>

                <!-- 3-Step Horizontal Stepper: Masuk, Mapel, Pulang -->
                <div class="pt-1 flex items-start justify-between">
                    <div class="flex flex-col items-center text-center min-w-[72px]">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-extrabold font-space bg-[#FBBF24] text-[#0B2D5C]">
                            @if($hasCheckin || $student->is_on_pkl)
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @else
                                1
                            @endif
                        </div>
                        <span class="text-xs font-extrabold text-white mt-1.5 leading-none">Masuk</span>
                        <span class="text-xs text-[#C4D8F0] font-medium mt-1 tabular-nums">
                            {{ $hasCheckin ? $todayAttendance->checkin_at->format('H.i') : ($student->is_on_pkl ? 'PKL' : 'Belum') }}
                        </span>
                    </div>

                    <div class="h-0.5 flex-1 mt-5 mx-1.5 rounded-full {{ ($hasCheckin || $student->is_on_pkl) ? 'bg-[#FBBF24]' : 'bg-[#7CA5D6]/70' }}" aria-hidden="true"></div>

                    <div class="flex flex-col items-center text-center min-w-[72px]">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-extrabold font-space {{ ($allSessionsDone || $hasCheckin || $student->is_on_pkl) ? 'bg-[#FBBF24] text-[#0B2D5C]' : 'bg-[#123E7A] border border-[#7CA5D6] text-[#C4D8F0]' }}">
                            @if($allSessionsDone)
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @else
                                2
                            @endif
                        </div>
                        <span class="text-xs font-extrabold {{ ($hasCheckin || $student->is_on_pkl) ? 'text-white' : 'text-[#C4D8F0]' }} mt-1.5 leading-none">Mapel</span>
                        <span class="text-xs text-[#C4D8F0] font-medium mt-1 tabular-nums">
                            {{ $totalSessionsCount > 0 ? $attendedSessionsCount . '/' . $totalSessionsCount . ' sesi' : '0 sesi' }}
                        </span>
                    </div>

                    <div class="h-0.5 flex-1 mt-5 mx-1.5 rounded-full {{ $hasCheckout ? 'bg-[#FBBF24]' : 'bg-[#7CA5D6]/70' }}" aria-hidden="true"></div>

                    <div class="flex flex-col items-center text-center min-w-[72px]">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-extrabold font-space {{ $hasCheckout ? 'bg-[#FBBF24] text-[#0B2D5C]' : (($hasCheckin && !$student->is_on_pkl) ? 'bg-[#123E7A] border border-[#FBBF24] text-[#FBBF24]' : 'bg-[#123E7A] border border-[#7CA5D6] text-[#C4D8F0]') }}">
                            @if($hasCheckout)
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @else
                                3
                            @endif
                        </div>
                        <span class="text-xs font-extrabold {{ $hasCheckout ? 'text-white' : 'text-[#C4D8F0]' }} mt-1.5 leading-none">Pulang</span>
                        <span class="text-xs text-[#C4D8F0] font-medium mt-1 tabular-nums">
                            {{ $hasCheckout ? $todayAttendance->checkout_at->format('H.i') : 'Belum' }}
                        </span>
                    </div>
                </div>
            </div>
        </x-student.page-hero>

        <!-- Main Body -->
        <div class="px-4 py-5 sm:px-0 space-y-5">
            @if($student->isAlumni())
                <div class="rounded-2xl bg-white border border-[#0B2D5C]/15 p-5 space-y-2">
                    <p class="text-sm font-extrabold font-space text-[#0B2D5C]">Mode Alumni (Read-Only)</p>
                    <p class="text-xs text-slate-600">Akun alumni tidak dapat melakukan presensi gerbang, scan QR sesi kelas, atau pengajuan izin baru. Riwayat presensi tetap tersimpan di bawah ini.</p>
                </div>
                <div id="riwayat-section" class="vl-stu-enter vl-stu-d1 scroll-mt-4">
                    @include('student.attendance.partials._history')
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <div class="vl-stu-enter vl-stu-d1 lg:col-span-6 space-y-4">
                        @include('student.attendance.partials._gate-layer')
                    </div>

                    <div id="qr-section" class="vl-stu-enter vl-stu-d2 lg:col-span-6 space-y-2.5 scroll-mt-4">
                        @include('student.attendance.partials._session-layer')
                    </div>

                    <div id="izin-section" class="vl-stu-enter vl-stu-d3 lg:col-span-6 scroll-mt-4">
                        @include('student.attendance.partials._leave-request')
                    </div>

                    <div id="riwayat-section" class="vl-stu-enter vl-stu-d4 lg:col-span-6 scroll-mt-4">
                        @include('student.attendance.partials._history')
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script>
        (() => {
            const schoolLat = @json($schoolLat);
            const schoolLng = @json($schoolLng);
            const geofenceEnabled = @json($geofenceEnabled);
            const radiusMeters = @json($radiusMeters);

            const haversineMeters = (lat1, lon1, lat2, lon2) => {
                const R = 6371000;
                const toRad = (d) => (d * Math.PI) / 180;
                const dLat = toRad(lat2 - lat1);
                const dLon = toRad(lon2 - lon1);
                const a = Math.sin(dLat / 2) ** 2 +
                    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * (Math.sin(dLon / 2) ** 2);
                return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
            };

            const gpsPill = document.getElementById('gps-inline-pill');

            const setPill = (text, tone) => {
                if (!gpsPill) return;
                gpsPill.textContent = text;
                gpsPill.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold mt-1.5 ' + tone;
            };

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((pos) => {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;

                    ['gps-lat', 'gps-out-lat'].forEach((id) => {
                        const el = document.getElementById(id);
                        if (el) el.value = lat;
                    });
                    ['gps-lng', 'gps-out-lng'].forEach((id) => {
                        const el = document.getElementById(id);
                        if (el) el.value = lng;
                    });

                    window.dispatchEvent(new CustomEvent('voka:gps-locked', { detail: { lat, lng } }));

                    if (geofenceEnabled && schoolLat !== null && schoolLng !== null) {
                        const dist = haversineMeters(Number(schoolLat), Number(schoolLng), lat, lng);
                        const inRadius = dist <= radiusMeters;
                        const distLabel = dist >= 1000 ? `${(dist / 1000).toFixed(1)} km` : `${dist} m`;
                        setPill(
                            inRadius ? `Dalam radius (${distLabel})` : `Luar radius (${distLabel})`,
                            inRadius ? 'bg-emerald-50 text-emerald-800 border border-emerald-700/40' : 'bg-amber-50 text-amber-900 border border-amber-700/45'
                        );
                    } else {
                        setPill(`Lokasi aktif (${lat.toFixed(4)}, ${lng.toFixed(4)})`, 'bg-emerald-50 text-emerald-800 border border-emerald-700/40');
                    }
                }, () => {
                    setPill('Aktifkan izin lokasi browser', 'bg-rose-50 text-rose-800 border border-rose-700/45');
                });
            } else {
                setPill('Browser tanpa GPS', 'bg-rose-50 text-rose-800 border border-rose-700/45');
            }
        })();
    </script>
</x-student-mobile-layout>
