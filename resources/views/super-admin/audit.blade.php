<x-app-layout title="Audit Log Platform — VokaLearn">
    <x-page-header title="Immutable Audit Trail" subtitle="Rekaman seluruh aksi sensitif (kunci nilai, izin gerbang, impersonasi, promosi kelas)." />

    <x-card :noPadding="true">
        <x-table-container>
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Sekolah</th>
                        <th class="px-4 py-3">Aktor</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-4 py-3 font-mono text-[11px]">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-3">{{ $log->school?->name ?? 'Platform' }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $log->actor?->name ?? 'System' }}</td>
                            <td class="px-4 py-3"><x-badge variant="forest" :dot="false">{{ $log->action }}</x-badge></td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500">{{ json_encode($log->new_values) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-table-container>
        <div class="p-4">{{ $logs->links() }}</div>
    </x-card>
</x-app-layout>
