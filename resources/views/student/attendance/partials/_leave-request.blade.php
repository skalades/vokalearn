<div class="space-y-3 h-full">
    <div class="flex items-center justify-between px-0.5">
        <h2 class="text-base sm:text-lg font-extrabold font-space text-[#0B2D5C]">Pengajuan izin / sakit</h2>
        <span class="text-xs font-semibold text-slate-600">Persetujuan Wali Kelas</span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-300/80 p-4 sm:p-5 shadow-xs">
        <form action="{{ route('student.attendance.leave') }}" method="POST" enctype="multipart/form-data" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-3.5 text-xs">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="leave-date" class="block text-xs font-bold text-[#0B2D5C] mb-1.5">Tanggal</label>
                    <input type="date" id="leave-date" name="attendance_date" value="{{ now()->toDateString() }}" required
                           class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-sm font-medium text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                </div>
                <div>
                    <label for="leave-type" class="block text-xs font-bold text-[#0B2D5C] mb-1.5">Jenis Pengajuan</label>
                    <select id="leave-type" name="gate_status"
                            class="w-full min-h-[44px] rounded-xl border border-[#647894] bg-white px-3 py-2 text-sm font-semibold text-[#0B2D5C] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]">
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="leave-reason" class="block text-xs font-bold text-[#0B2D5C] mb-1.5">Alasan Lengkap</label>
                <textarea id="leave-reason" name="request_reason" rows="2" placeholder="Tuliskan alasan izin atau keterangan sakit..." required
                          class="w-full rounded-xl border border-[#647894] bg-white px-3 py-2.5 text-sm text-[#0B2D5C] placeholder:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#0B2D5C]"></textarea>
            </div>

            <x-file-picker
                id="leave-attachment-input"
                name="attachment"
                accept=".pdf,image/*"
                :compress="true"
                label="Lampiran Surat / Bukti (Opsional)"
                buttonText="Pilih Lampiran"
                emptyText="Belum ada lampiran dipilih"
                buttonVariant="secondary"
                hint="Format JPG, PNG, atau PDF maksimal 5 MB."
            />

            <x-button type="submit" variant="outline" size="md" x-bind:disabled="submitting" class="w-full min-h-[44px] py-2.5 rounded-xl">
                <span x-show="!submitting">Kirim Pengajuan Izin / Sakit</span>
                <span x-show="submitting" x-cloak>Mengirim pengajuan...</span>
            </x-button>
        </form>
    </div>
</div>
