<div class="space-y-3">
    <div class="flex items-center justify-between px-0.5">
        <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Presensi mapel</h2>
        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-[#0B2D5C] text-xs font-extrabold tabular-nums">
            {{ $todaySessions->count() }} sesi
        </span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs space-y-4">
        <div
            x-data="{
                qrState: 'idle',
                qrFeedback: '',
                detectedToken: '',
                supportsBarcode: typeof window !== 'undefined' && ('BarcodeDetector' in window),
                submittingQr: false,
                async startScan() {
                    this.qrFeedback = '';
                    await window.VokaQrScanner.start('qr-video', 'qr-token-input', 'qr-scan-status');
                },
                stopScan() {
                    window.VokaQrScanner.stop('qr-video');
                    this.qrState = 'idle';
                },
                async pasteToken() {
                    try {
                        const text = await navigator.clipboard.readText();
                        const input = document.getElementById('qr-token-input');
                        if (input && text) {
                            input.value = text.trim().toUpperCase();
                            input.focus();
                        }
                    } catch {
                        document.getElementById('qr-token-input')?.focus();
                    }
                }
            }"
            @voka:qr-started.window="qrState = 'scanning'"
            @voka:qr-detected.window="qrState = 'detected'; detectedToken = $event.detail?.token || ''"
            @voka:qr-error.window="qrState = 'error'; qrFeedback = $event.detail?.message || 'Kamera QR tidak tersedia.'"
            class="space-y-3.5"
        >
            <div>
                <button
                    type="button"
                    x-show="supportsBarcode && qrState !== 'scanning'"
                    @click="startScan()"
                    class="vl-tile w-full min-h-[56px] p-3.5 rounded-2xl border-2 border-dashed border-[#0B2D5C]/35 bg-[#F3F6FB] hover:bg-[#EBF2FA]/80 hover:border-[#0B2D5C]/60 flex items-center gap-3 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]"
                >
                    <div class="vl-tile-icon w-10 h-10 rounded-xl bg-[#0B2D5C] text-[#FBBF24] flex items-center justify-center shrink-0">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7V5a1 1 0 011-1h2m10 0h2a1 1 0 011 1v2m0 10v2a1 1 0 01-1 1h-2M7 20H5a1 1 0 01-1-1v-2M7 12h10"/>
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-extrabold text-[#0B2D5C]">Scan QR kelas dari layar guru</p>
                        <p id="qr-scan-status" class="text-xs text-slate-600 mt-0.5 leading-snug">Ketuk untuk membuka kamera pemindai QR sesi.</p>
                    </div>
                    <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-extrabold text-[#0B2D5C] shrink-0">
                        Scan
                    </span>
                </button>

                <div x-show="!supportsBarcode" x-cloak class="px-3.5 py-2.5 rounded-xl bg-[#F3F6FB] border border-slate-300 text-xs text-slate-700 font-medium flex items-center gap-2">
                    <svg width="16" height="16" class="text-[#0B2D5C] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Masukkan atau tempel kode token QR sesi mapel dari guru di bawah.</span>
                </div>

                <div x-show="qrState === 'scanning'" x-cloak class="rounded-2xl overflow-hidden bg-slate-950 border border-[#0B2D5C]">
                    <div class="relative aspect-video w-full bg-slate-950">
                        <video id="qr-video" autoplay playsinline muted class="w-full h-full object-cover"></video>
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <div class="w-40 h-40 rounded-2xl border-2 border-[#FBBF24] shadow-[0_0_0_9999px_rgba(7,30,61,0.355)]"></div>
                        </div>
                    </div>
                    <div class="p-3 bg-[#0B2D5C] flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-[#FBBF24]">Memindai QR Code...</span>
                        <button type="button" @click="stopScan()"
                                class="min-h-[44px] px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FBBF24]">
                            Stop Scan
                        </button>
                    </div>
                </div>

                <div x-show="qrState === 'detected'" x-cloak class="mt-2 px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-700/40 text-xs font-bold text-emerald-900 flex items-center justify-between gap-2">
                    <span>QR terdeteksi: <strong class="font-mono" x-text="detectedToken"></strong></span>
                    <span>Klik Absen Sesi</span>
                </div>

                <div x-show="qrState === 'error'" x-cloak class="mt-2 px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-700/50 text-xs font-semibold text-amber-900" x-text="qrFeedback"></div>
            </div>

            <!-- Token Input Form -->
            <form action="{{ route('student.attendance.scan-qr') }}" method="POST" @submit="submittingQr = true" class="space-y-2 text-xs">
                @csrf
                <label for="qr-token-input" class="block text-xs font-bold text-[#0B2D5C]">Kode token QR sesi mapel</label>
                <div class="flex flex-col sm:flex-row items-stretch gap-2">
                    <div class="flex flex-1 items-stretch gap-1.5">
                        <input type="text" name="qr_token" id="qr-token-input" placeholder="Contoh: QRVOKA" required
                               autocomplete="off" autocapitalize="characters"
                               class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3.5 py-2.5 font-mono font-bold uppercase tracking-widest text-sm text-[#0B2D5C] placeholder:font-sans placeholder:font-medium placeholder:normal-case placeholder:tracking-normal placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                        <button type="button" @click="pasteToken()"
                                class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#F3F6FB] hover:bg-[#E6EEF8] border border-[#647894] text-[#0B2D5C] text-xs font-extrabold shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2D5C]">
                            Tempel
                        </button>
                    </div>
                    <x-button type="submit" size="md" class="w-full sm:w-auto shrink-0 min-h-[44px] px-5" x-bind:disabled="submittingQr">
                        <span x-text="submittingQr ? 'Memverifikasi...' : 'Absen Sesi'"></span>
                    </x-button>
                </div>
            </form>

            <!-- Today's Sessions List (Hairline-divided) -->
            <div class="divide-y divide-slate-200/80 border-t border-slate-200/80 pt-1">
                @forelse($todaySessions as $ses)
                    @php $att = $sessionAttMap->get($ses->id); @endphp
                    <div class="py-3 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($ses->start_time)
                                <div class="px-2.5 py-1.5 rounded-xl bg-[#0B2D5C] text-[#FBBF24] text-center shrink-0">
                                    <p class="text-xs font-mono font-bold leading-none tabular-nums">{{ substr($ses->start_time, 0, 5) }}</p>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="font-bold text-sm text-[#0B2D5C] truncate">{{ $ses->courseClass->subject->name }}</p>
                                @if($ses->topic)
                                    <p class="text-xs text-slate-600 truncate mt-0.5">{{ $ses->topic }}</p>
                                @endif
                            </div>
                        </div>
                        <x-badge :variant="$att?->status ?? 'pending'" size="xs">
                            {{ ucfirst(str_replace('_', ' ', $att?->status ?? 'Belum Verifikasi')) }}
                        </x-badge>
                    </div>
                @empty
                    <div class="pt-3 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-[#F3F6FB] text-[#0B2D5C] flex items-center justify-center shrink-0">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-[#0B2D5C]">Belum ada sesi kelas dibuka guru hari ini</p>
                            <p class="text-xs text-slate-600 mt-0.5">Daftar mapel muncul otomatis saat guru membuka sesi QR.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
