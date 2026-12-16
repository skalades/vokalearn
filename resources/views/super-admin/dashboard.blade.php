@php
    $totalStorageUsed = $schools->sum('used_storage_mb');
    $totalStorageQuota = $schools->sum('storage_quota_mb');
    $totalStudentQuota = $schools->sum('max_students');
    $activeRate = $stats['total_schools'] > 0
        ? round(($stats['active_schools'] / $stats['total_schools']) * 100)
        : 0;
@endphp

<x-app-layout title="Dashboard Super Admin — VokaLearn">
    <x-page-header
        title="Dashboard Platform VokaLearn"
        subtitle="Monitoring multi-tenant sekolah SMK, utilisasi kuota penyimpanan, dan jejak audit sistem secara terpusat."
    >
        <a href="{{ route('super-admin.schools.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#FBBF24] hover:bg-[#F59E0B] text-[#0B2D5C] text-xs font-extrabold transition-colors shadow-xs">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>Kelola Tenant Sekolah</span>
        </a>
        <a href="{{ route('super-admin.audit') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white text-xs font-bold transition-colors">
            <span>Audit Log Platform</span>
        </a>
    </x-page-header>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card
            title="Total Sekolah"
            :value="$stats['total_schools']"
            subtitle="Tenant SMK terdaftar"
            color="forest"
            iconName="building"
            :href="route('super-admin.schools.index')"
        />
        <x-stat-card
            title="Sekolah Aktif"
            :value="$stats['active_schools']"
            :subtitle="$activeRate . '% beroperasi normal'"
            color="lime"
            iconName="check-circle"
            :progress="$activeRate"
        />
        <x-stat-card
            title="Total Siswa"
            :value="number_format($stats['total_students'])"
            :subtitle="'Kapasitas ' . number_format($totalStudentQuota) . ' kursi'"
            color="blue"
            iconName="academic-cap"
            :progress="$totalStudentQuota > 0 ? round(($stats['total_students'] / $totalStudentQuota) * 100) : 0"
        />
        <x-stat-card
            title="Total Guru"
            :value="number_format($stats['total_teachers'])"
            subtitle="Pendidik & Kajur aktif"
            color="amber"
            iconName="users"
        />
    </div>

    <div class="grid lg:grid-cols-12 gap-6" x-data="{ search: '' }">
        <x-card title="Daftar Tenant SMK" subtitle="Monitoring kapasitas siswa, kuota storage, dan akses impersonasi dukungan teknis" class="lg:col-span-8" :noPadding="true">
            <x-slot:headerActions>
                <div class="relative">
                    <input
                        type="search"
                        x-model="search"
                        placeholder="Cari nama / NPSN..."
                        class="w-48 sm:w-56 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0B2D5C] focus:ring-0 pl-8 pr-3 py-1.5 text-xs transition-colors"
                    >
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/></svg>
                </div>
            </x-slot:headerActions>

            <x-table-container>
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Sekolah</th>
                            <th class="px-4 py-3">Kapasitas Siswa</th>
                            <th class="px-4 py-3">Utilisasi Storage</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($schools as $school)
                            @php
                                $studentPct = $school->max_students > 0 ? min(100, round(($school->students_count / $school->max_students) * 100)) : 0;
                                $storagePct = $school->storage_quota_mb > 0 ? min(100, round(($school->used_storage_mb / $school->storage_quota_mb) * 100)) : 0;
                                $searchKey = strtolower($school->name . ' ' . $school->npsn);
                            @endphp
                            <tr class="hover:bg-[#F8FAF6] transition-colors" data-search="{{ $searchKey }}" x-show="search === '' || $el.dataset.search.includes(search.toLowerCase())">
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-900">{{ $school->name }}</p>
                                    <p class="text-[11px] font-mono text-slate-500 mt-0.5">NPSN: {{ $school->npsn }} &bull; {{ $school->timezone }}</p>
                                </td>
                                <td class="px-4 py-3.5 min-w-[140px]">
                                    <div class="flex items-center justify-between text-[11px] font-semibold mb-1">
                                        <span class="text-slate-700">{{ $school->students_count }} / {{ $school->max_students }}</span>
                                        <span class="font-mono text-slate-400">{{ $studentPct }}%</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-[#0B2D5C]" style="width: {{ $studentPct }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 min-w-[150px]">
                                    <div class="flex items-center justify-between text-[11px] font-mono mb-1">
                                        <span class="text-slate-700">{{ $school->used_storage_mb }} / {{ $school->storage_quota_mb }} MB</span>
                                        <span class="{{ $storagePct >= 85 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">{{ $storagePct }}%</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full {{ $storagePct >= 85 ? 'bg-rose-500' : 'bg-[#D97706]' }}" style="width: {{ $storagePct }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-badge :variant="$school->is_active ? 'aktif' : 'nonaktif'">
                                        {{ $school->is_active ? 'Aktif' : 'Non-Aktif' }}
                                    </x-badge>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <form action="{{ route('super-admin.schools.impersonate', $school) }}" method="POST" class="inline">
                                        @csrf
                                        <x-button type="submit" size="xs" variant="secondary">Impersonasi</x-button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty-state /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-table-container>

            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span>Total utilisasi storage cloud: <strong class="font-mono text-[#0B2D5C]">{{ $totalStorageUsed }} / {{ $totalStorageQuota }} MB</strong></span>
                    <a href="{{ route('super-admin.schools.index') }}" class="font-bold text-[#0B2D5C] hover:underline">Lihat pengaturan kuota lengkap &rarr;</a>
                </div>
            </x-slot:footer>
        </x-card>

        <div class="lg:col-span-4 space-y-5">
            <x-card title="Jejak Audit Terbaru" subtitle="Aktivitas sensitif lintas tenant">
                <x-slot:headerActions>
                    <a href="{{ route('super-admin.audit') }}" class="text-[11px] font-bold text-[#0B2D5C] hover:underline">Semua &rarr;</a>
                </x-slot:headerActions>
                <div class="space-y-2.5">
                    @forelse($recentAudits as $log)
                        <div class="p-3 rounded-xl bg-[#F8FAF6] border border-slate-200/70 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0B2D5C] truncate">{{ $log->action }}</span>
                                <span class="text-[10px] font-mono text-slate-400 shrink-0">{{ $log->created_at?->diffForHumans() }}</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-1 truncate">
                                {{ $log->actor?->name ?? 'System' }} &bull; {{ $log->school?->name ?? 'Platform' }}
                            </p>
                        </div>
                    @empty
                        <x-empty-state title="Belum ada log audit" />
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
