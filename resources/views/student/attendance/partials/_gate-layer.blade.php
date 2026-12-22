@php
    $hasCheckin = (bool) $todayAttendance?->checkin_at;
    $hasCheckout = (bool) $todayAttendance?->checkout_at;
@endphp

@if($student->is_on_pkl)
    <div class="bg-white rounded-2xl border border-teal-700/40 p-5 shadow-xs flex items-start gap-3.5 text-xs">
        <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-800 flex items-center justify-center shrink-0">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>
        <div class="min-w-0">
            <p class="text-sm font-extrabold font-space text-teal-950">Anda berstatus Sedang PKL</p>
            <p class="text-xs text-teal-900 mt-1 leading-relaxed">
                Lokasi: <strong>{{ $student->pkl_company_name ?: 'Mitra DUDI' }}</strong>. Presensi gerbang sekolah otomatis dibebaskan selama periode PKL.
            </p>
        </div>
    </div>
@else
    <div
        x-data="{
            camState: 'idle',
            camError: '',
            gpsReady: false,
            submittingGate: false,
            confirmMode: null,
            async openCamera() {
                this.camError = '';
                await window.VokaCamera.start('selfie-video', 'selfie-status');
            },
            async takeSelfie() {
                await window.VokaCamera.capture('selfie-video', 'selfie-file-input', 'selfie-preview', 'face-descriptor-input', 'selfie-status');
            },
            closeCamera() {
                window.VokaCamera.stop('selfie-video');
                if (this.camState === 'live') {
                    this.camState = 'idle';
                }
            },
            async retake() {
                this.camState = 'idle';
                await this.openCamera();
            }
        }"
        @voka:camera-started.window="camState = 'live'; camError = ''"
        @voka:camera-captured.window="camState = 'captured'"
        @voka:camera-error.window="camState = 'error'; camError = $event.detail?.message || 'Kamera gagal dibuka.'"
        @voka:gps-locked.window="gpsReady = true"
        class="space-y-4"
    >
        <!-- Hidden Gate Forms -->
        <form id="checkin-form" action="{{ route('student.attendance.checkin') }}" method="POST" enctype="multipart/form-data" class="hidden" @submit="submittingGate = true">
            @csrf
            <input type="hidden" name="latitude" id="gps-lat" value="">
            <input type="hidden" name="longitude" id="gps-lng" value="">
            <input type="hidden" name="face_descriptor" id="face-descriptor-input">
            <input type="file" name="selfie" id="selfie-file-input" accept="image/*" class="hidden">
        </form>

        <form id="checkout-form" action="{{ route('student.attendance.checkout') }}" method="POST" enctype="multipart/form-data" class="hidden" @submit="submittingGate = true">
            @csrf
            <input type="hidden" name="latitude" id="gps-out-lat" value="">
            <input type="hidden" name="longitude" id="gps-out-lng" value="">
            <input type="hidden" name="face_descriptor" id="checkout-face-descriptor">
            <input type="file" name="selfie" id="checkout-selfie-input" accept="image/*" class="hidden">
        </form>

        <!-- Card 1: Check-In Masuk Sekolah -->
        <div class="bg-white rounded-2xl border border-slate-300/80 p-5 shadow-xs space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C] leading-snug">
                        Check-in masuk sekolah
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        @if(!$hasCheckin)
                            Selesaikan tiga langkah ini agar presensi sah.
                        @else
                            Sudah tercatat masuk pukul <strong class="font-mono text-[#0B2D5C]">{{ $todayAttendance->checkin_at->format('H.i') }} {{ $student->school?->timezoneAbbreviation() ?? 'WIB' }}</strong> (batas {{ $lateCutoff }}).
                        @endif
                    </p>
                </div>

                @if($hasCheckin)
                    <span class="px-3 py-1 rounded-lg bg-[#EBF2FA] text-[#0B2D5C] border border-[#0B2D5C]/25 text-xs font-extrabold shrink-0">
                        Tercatat
                    </span>
                @endif
            </div>

            @if($hasCheckin)
                <div x-show="confirmMode !== 'checkin'" class="p-3.5 rounded-xl bg-[#F3F6FB] border border-slate-300/80 flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <p class="font-bold text-[#0B2D5C]">Check-in masuk tercatat</p>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Pukul {{ $todayAttendance->checkin_at->format('H.i') }} {{ $student->school?->timezoneAbbreviation() ?? 'WIB' }}
                            @if($todayAttendance->face_match_score !== null)
                                &bull; Kemiripan wajah {{ number_format($todayAttendance->face_match_score, 0) }}%
                            @endif
                        </p>
                    </div>
                    <button type="button" @click="confirmMode = 'checkin'"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl bg-white border border-[#647894] text-[#0B2D5C] text-xs font-extrabold hover:bg-slate-50 shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                        Perbarui
                    </button>
                </div>
            @endif

            <div @if($hasCheckin) x-show="confirmMode === 'checkin'" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" @endif class="space-y-4">
                <!-- 3-Step Checklist -->
                <div class="space-y-3.5 pt-1">
                    <!-- Step 1: Ambil Selfie -->
                    <div class="flex items-start gap-3">
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-extrabold shrink-0 mt-0.5 transition-colors"
                              :class="camState === 'captured' ? 'bg-emerald-700 text-white' : 'bg-[#E6EEF8] text-[#0B2D5C]'">
                            <template x-if="camState === 'captured'">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </template>
                            <template x-if="camState !== 'captured'">
                                <span>1</span>
                            </template>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-[#0B2D5C] leading-snug">Ambil selfie</p>
                            <p class="text-xs text-slate-600 mt-0.5">Hadap kamera dengan wajah terlihat jelas.</p>
                        </div>
                    </div>

                    <!-- Step 2: Aktifkan Lokasi -->
                    <div class="flex items-start gap-3">
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-extrabold shrink-0 mt-0.5 transition-colors"
                              :class="gpsReady ? 'bg-emerald-700 text-white' : 'bg-[#E6EEF8] text-[#0B2D5C]'">
                            <template x-if="gpsReady">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </template>
                            <template x-if="!gpsReady">
                                <span>2</span>
                            </template>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-[#0B2D5C] leading-snug">Aktifkan lokasi</p>
                            <p class="text-xs text-slate-600 mt-0.5">
                                {{ $geofenceEnabled ? "Check-in hanya sah di area sekolah (radius {$radiusMeters} m)." : 'Lokasi GPS dicatat untuk validasi kehadiran.' }}
                            </p>
                            <span id="gps-inline-pill" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold mt-1.5 bg-[#F3F6FB] text-slate-700 border border-slate-300">
                                Mendeteksi lokasi...
                            </span>
                        </div>
                    </div>

                    <!-- Step 3: Verifikasi Wajah -->
                    <div class="flex items-start gap-3">
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-extrabold shrink-0 mt-0.5 transition-colors"
                              :class="camState === 'captured' ? 'bg-emerald-700 text-white' : 'bg-[#E6EEF8] text-[#0B2D5C]'">
                            <template x-if="camState === 'captured'">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </template>
                            <template x-if="camState !== 'captured'">
                                <span>3</span>
                            </template>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-[#0B2D5C] leading-snug">Verifikasi wajah</p>
                            <p class="text-xs text-slate-600 mt-0.5">
                                {{ $faceEnabled ? 'Dicocokkan otomatis untuk mencegah titip absen.' : 'Dicocokkan otomatis saat foto selfie diambil.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Live Camera Viewfinder (static live dot, no perpetual animate-pulse per R-19/R-39) -->
                <div x-show="camState === 'live'" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-98"
                     x-transition:enter-end="opacity-100 scale-100"
                     class="rounded-2xl overflow-hidden bg-slate-950 border border-[#0B2D5C]">
                    <div class="relative aspect-[4/3] sm:aspect-video w-full bg-slate-950">
                        <video id="selfie-video" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1]"></video>
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <div class="w-36 h-44 sm:w-40 sm:h-48 rounded-full border-2 border-dashed border-[#FBBF24] shadow-[0_0_0_9999px_rgba(7,30,61,0.35)]"></div>
                        </div>
                        <div class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-[#071E3D]/85 text-white text-xs font-bold flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#FBBF24]" aria-hidden="true"></span>
                            <span>Kamera Aktif</span>
                        </div>
                    </div>

                    <div class="p-3 bg-[#0B2D5C] flex items-center gap-2">
                        <button type="button" @click="takeSelfie()"
                                class="flex-1 min-h-[44px] px-4 py-2.5 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] active:scale-[0.98] text-[#0B2D5C] text-xs font-extrabold flex items-center justify-center gap-2 transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/></svg>
                            <span>Ambil Foto Selfie</span>
                        </button>
                        <button type="button" @click="closeCamera()"
                                class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                            Tutup
                        </button>
                    </div>
                </div>

                <!-- Captured Selfie Preview -->
                <div x-show="camState === 'captured'" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="p-3.5 rounded-xl bg-[#EBF2FA] border border-[#0B2D5C]/35 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <img id="selfie-preview" alt="Preview Selfie" width="56" height="56" class="w-14 h-14 rounded-xl object-cover border-2 border-[#0B2D5C] shrink-0 scale-x-[-1]">
                        <div class="min-w-0">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#0B2D5C] text-[#FBBF24] text-xs font-extrabold">
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                Selfie Siap
                            </span>
                            <p id="selfie-status" class="text-xs font-semibold text-[#0B2D5C] mt-1 truncate">Foto wajah siap dikirim.</p>
                        </div>
                    </div>
                    <button type="button" @click="retake()"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-[#647894] text-[#0B2D5C] text-xs font-extrabold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                        Foto Ulang
                    </button>
                </div>

                <!-- Camera Error -->
                <div x-show="camState === 'error'" x-cloak class="p-3.5 rounded-xl bg-rose-50 border border-rose-700 flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <p class="font-extrabold text-rose-950">Kamera Tidak Dapat Dibuka</p>
                        <p class="text-xs text-rose-800 mt-0.5" x-text="camError"></p>
                    </div>
                    <button type="button" @click="openCamera()"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-900">
                        Coba Lagi
                    </button>
                </div>

                <!-- Primary CTA Button -->
                <div class="pt-1 space-y-2">
                    <button
                        type="button"
                        x-show="camState === 'idle' || camState === 'error'"
                        @click="openCamera()"
                        class="w-full min-h-[48px] px-5 py-3 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] active:scale-[0.99] text-[#FBBF24] text-sm font-extrabold font-space flex items-center justify-center gap-2.5 shadow-xs transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                    >
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.1" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <circle cx="12" cy="13" r="3"/>
                        </svg>
                        <span>Mulai check-in</span>
                    </button>

                    <button
                        type="submit"
                        form="checkin-form"
                        x-show="camState === 'captured'"
                        x-cloak
                        :disabled="submittingGate"
                        class="w-full min-h-[48px] px-5 py-3 rounded-xl bg-[#0B2D5C] hover:bg-[#15488A] active:scale-[0.99] text-[#FBBF24] text-sm font-extrabold font-space flex items-center justify-center gap-2 shadow-xs transition-all disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                    >
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.3" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span x-text="submittingGate ? 'Mengirim Check-in...' : 'Kirim check-in sekarang'"></span>
                    </button>

                    @if(!$faceEnabled)
                        <div x-show="camState !== 'captured'" class="text-center">
                            <button type="submit" form="checkin-form" :disabled="submittingGate"
                                    class="min-h-[44px] inline-flex items-center px-3 text-xs font-bold text-slate-600 hover:text-[#0B2D5C] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] rounded-lg">
                                Kirim check-in tanpa foto selfie
                            </button>
                        </div>
                    @endif

                    @if($hasCheckin)
                        <div class="text-center">
                            <button type="button" @click="confirmMode = null" class="min-h-[44px] inline-flex items-center px-3 text-xs font-bold text-slate-600 hover:text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C] rounded-lg">
                                Batal perbarui check-in
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Card 2: Check-out Pulang -->
        <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-3"
             x-data="{
                 outCamOpen: false,
                 outCaptured: false,
                 async startOutCam() {
                     this.outCamOpen = true;
                     await this.$nextTick();
                     await window.VokaCamera.start('checkout-video', 'checkout-selfie-status');
                 },
                 async captureOut() {
                     const ok = await window.VokaCamera.capture('checkout-video', 'checkout-selfie-input', 'checkout-selfie-preview', 'checkout-face-descriptor', 'checkout-selfie-status');
                     if (ok) { this.outCamOpen = false; this.outCaptured = true; }
                 },
                 closeOutCam() {
                     window.VokaCamera.stop('checkout-video');
                     this.outCamOpen = false;
                 }
             }">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-xl bg-[#E6EEF8] text-[#0B2D5C] flex items-center justify-center shrink-0">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16 17 5-5-5-5M21 12H9"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold font-space text-[#0B2D5C] leading-snug">Check-out pulang</p>
                        <p class="text-xs text-slate-600 mt-0.5 truncate">
                            @if(!$hasCheckin)
                                Aktif setelah check-in masuk.
                            @elseif(!$hasCheckout)
                                Masuk {{ $todayAttendance->checkin_at->format('H.i') }} &bull; {{ $faceEnabled ? 'Ambil selfie & check-out.' : 'Siap check-out.' }}
                            @else
                                Tercatat pulang pukul {{ $todayAttendance->checkout_at->format('H.i') }} {{ $student->school?->timezoneAbbreviation() ?? 'WIB' }}.
                            @endif
                        </p>
                    </div>
                </div>

                @if(!$hasCheckin)
                    <span class="px-3 py-1.5 rounded-lg bg-[#F3F6FB] text-slate-600 text-xs font-bold shrink-0">
                        Belum aktif
                    </span>
                @elseif(!$hasCheckout)
                    <div class="flex items-center gap-2 shrink-0">
                        @if($faceEnabled)
                            <button type="button" @click="startOutCam()" x-show="!outCaptured"
                                    class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#0B2D5C] text-white text-xs font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                                Selfie Pulang
                            </button>
                        @endif
                        <button type="submit" form="checkout-form" :disabled="submittingGate || ({{ $faceEnabled ? 'true' : 'false' }} && !outCaptured)"
                                class="min-h-[44px] px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] text-xs font-extrabold transition-colors disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            <span x-text="submittingGate ? 'Mengirim...' : 'Check-out'"></span>
                        </button>
                    </div>
                @else
                    <span class="inline-flex items-center min-h-[44px] px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-700/35 text-xs font-extrabold shrink-0">
                        Selesai
                    </span>
                @endif
            </div>

            <div x-show="outCamOpen" x-cloak class="rounded-xl overflow-hidden bg-slate-950 border border-[#0B2D5C]">
                <video id="checkout-video" autoplay playsinline muted class="w-full aspect-video object-cover scale-x-[-1]"></video>
                <div class="p-3 bg-[#0B2D5C] flex items-center gap-2">
                    <button type="button" @click="captureOut()" class="flex-1 min-h-[44px] py-2 rounded-xl bg-[#FBBF24] text-[#0B2D5C] text-xs font-extrabold">Ambil Selfie Pulang</button>
                    <button type="button" @click="closeOutCam()" class="min-h-[44px] px-4 py-2 rounded-xl bg-white/10 text-white text-xs font-bold">Tutup</button>
                </div>
            </div>

            <div x-show="outCaptured" x-cloak class="p-3 rounded-xl bg-[#EBF2FA] border border-[#0B2D5C]/35 flex items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2.5 min-w-0">
                    <img id="checkout-selfie-preview" alt="Preview Selfie Pulang" width="40" height="40" class="w-10 h-10 rounded-lg object-cover border border-[#0B2D5C] scale-x-[-1]">
                    <span id="checkout-selfie-status" class="font-bold text-[#0B2D5C] truncate">Selfie pulang siap dikirim.</span>
                </div>
                <button type="button" @click="startOutCam()" class="min-h-[44px] px-2 text-xs font-bold text-[#0B2D5C] underline shrink-0">Ulang</button>
            </div>
        </div>
    </div>
@endif
