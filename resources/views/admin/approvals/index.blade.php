@extends('layouts.app')

@section('title', 'Pusat Approval - Sistem Keuangan CTC')

@section('content')
<div class="feature-page min-w-0 p-3 sm:p-6 lg:p-8 space-y-6">
    <main class="mx-auto max-w-7xl space-y-6">

        {{-- Header Banner --}}
        <section class="dashboard-enter relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#104B35] via-[#176B45] to-[#248052] px-4 py-6 text-white shadow-lg shadow-[#104B35]/10 sm:px-8 sm:py-8">
            <div class="pointer-events-none absolute -right-12 -top-24 -z-10 h-72 w-72 rounded-full border border-white/10"></div>
            <div class="pointer-events-none absolute -right-2 -top-14 -z-10 h-52 w-52 rounded-full border border-white/10"></div>

            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#C6E4D0]">Kontrol Internal &amp; Otorisasi</p>
                        @php
                            $roleName = auth()->user()->getRoleNames()->first();
                            $roleText = match($roleName) {
                                'superadmin'    => 'Superadmin (Approver Lintas Cabang)',
                                'kepala_cabang' => 'Kepala Cabang (Approver Cabang)',
                                default         => 'Akuntan (Maker / Pengaju)',
                            };
                        @endphp
                        <span class="rounded-full bg-white/15 border border-white/25 px-3 py-0.5 text-[11px] font-bold text-white">
                            {{ $roleText }}
                        </span>
                    </div>
                    <h1 class="mt-2 text-xl font-bold tracking-tight text-white sm:text-2xl">
                        Pusat Persetujuan Transaksi (Approval)
                    </h1>
                    <p class="mt-1 text-xs text-[#E8F4EC] sm:text-sm">
                        Verifikasi berjenjang untuk transaksi kas &amp; jurnal yang melampaui ambang batas nominal persetujuan.
                    </p>
                </div>

                {{-- Filter Tab Status --}}
                <div class="inline-flex flex-wrap gap-1 rounded-2xl bg-black/20 p-1.5 backdrop-blur-xs">
                    <a href="{{ route('admin.approvals.index', ['status' => 'submitted']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $statusFilter === 'submitted' ? 'bg-amber-400 text-slate-950 shadow-sm' : 'text-white/90 hover:bg-white/10' }}">
                        Menunggu ({{ $counts['submitted'] }})
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'approved']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $statusFilter === 'approved' ? 'bg-white text-[#104B35] shadow-sm' : 'text-white/90 hover:bg-white/10' }}">
                        Disetujui ({{ $counts['approved'] }})
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'rejected']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $statusFilter === 'rejected' ? 'bg-rose-500 text-white shadow-sm' : 'text-white/90 hover:bg-white/10' }}">
                        Ditolak ({{ $counts['rejected'] }})
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'all']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $statusFilter === 'all' ? 'bg-slate-900 text-white shadow-sm' : 'text-white/90 hover:bg-white/10' }}">
                        Semua
                    </a>
                </div>
            </div>
        </section>

        {{-- Alert Notifikasi --}}
        @if(session('success'))
            <div class="flex items-center gap-3 rounded-xl border border-[#C6E4D0] bg-[#E8F4EC] p-4 text-xs font-medium text-[#104B35] shadow-sm sm:text-sm dark:border-emerald-800/60 dark:bg-emerald-950/50 dark:text-emerald-200">
                <i class="fa-solid fa-circle-check text-[#176B45] dark:text-emerald-400 text-base"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-xs font-medium text-red-800 shadow-sm sm:text-sm dark:border-rose-800/60 dark:bg-rose-950/50 dark:text-rose-200">
                <i class="fa-solid fa-triangle-exclamation text-red-600 dark:text-rose-400 text-base"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        {{-- Konfigurasi Ambang Batas Persetujuan (Khusus Superadmin) --}}
        @role('superadmin')
        <div class="rounded-2xl border border-[#E1E8E2] bg-white shadow-sm overflow-hidden dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-[#E1E8E2] bg-[#F6F8F6] px-6 py-4 dark:border-slate-800 dark:bg-slate-800/60">
                <h2 class="text-sm font-bold text-[#202B25] dark:text-slate-100">Konfigurasi Ambang Batas Persetujuan (Khusus Superadmin)</h2>
                <p class="text-xs text-[#68756D] mt-0.5 dark:text-slate-400">
                    Transaksi dengan nominal &ge; batas minimum otomatis berstatus <span class="font-bold text-amber-700 dark:text-amber-400">submitted</span> dan memerlukan persetujuan Kepala Cabang / Superadmin.
                </p>
            </div>
            <form action="{{ route('admin.approvals.settings.update') }}" method="POST" class="p-6">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach($settings as $index => $setting)
                        <div class="rounded-xl border border-[#E1E8E2] bg-[#F6F8F6]/60 p-4 space-y-2.5 dark:border-slate-700 dark:bg-slate-800/50">
                            <input type="hidden" name="settings[{{ $index }}][id]" value="{{ $setting->id }}">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-[#104B35] dark:text-emerald-400">
                                    {{ str_replace('_', ' ', $setting->module) }}
                                </span>
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#202B25] dark:text-slate-200 cursor-pointer">
                                    <input type="checkbox" name="settings[{{ $index }}][is_active]" value="1"
                                           {{ $setting->is_active ? 'checked' : '' }}
                                           class="rounded border-[#E1E8E2] text-[#176B45] focus:ring-[#176B45] dark:border-slate-600 dark:bg-slate-900">
                                    Aktif
                                </label>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#68756D] dark:text-slate-400 mb-1">Batas Minimum Nominal (Rp)</label>
                                <input type="number" step="1000" min="0"
                                       name="settings[{{ $index }}][min_amount]"
                                       value="{{ (int) $setting->min_amount }}"
                                       class="w-full rounded-xl border border-[#E1E8E2] bg-white px-3 py-2 font-mono text-sm font-bold text-[#202B25] focus:border-[#176B45] focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            </div>
                            <p class="text-[11px] text-[#68756D] dark:text-slate-400">
                                Terakhir diubah: {{ $setting->updater->name ?? 'Sistem' }}
                            </p>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 flex justify-end">
                    <button type="submit" class="rounded-xl bg-[#176B45] px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#104B35] cursor-pointer">
                        Simpan Pengaturan Batas
                    </button>
                </div>
            </form>
        </div>
        @endrole

        {{-- Tabel 1: Antrean Transaksi Kas & Bank --}}
        <div class="rounded-2xl border border-[#E1E8E2] bg-white shadow-sm overflow-hidden dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-[#E1E8E2] bg-[#F6F8F6] px-6 py-4 flex items-center justify-between dark:border-slate-800 dark:bg-slate-800/60">
                <h2 class="text-sm font-bold text-[#202B25] dark:text-slate-100">1. Antrean Transaksi Kas &amp; Bank</h2>
                <span class="text-xs font-semibold text-[#68756D] dark:text-slate-400">{{ $cashTransactions->count() }} transaksi</span>
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                    <thead class="bg-[#F6F8F6]/70 border-b border-[#E1E8E2] dark:bg-slate-800/40 dark:border-slate-800">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-[#68756D] dark:text-slate-400">
                            <th class="py-3.5 px-5">Tanggal &amp; Cabang</th>
                            <th class="py-3.5 px-4">Jenis &amp; Keterangan</th>
                            <th class="py-3.5 px-4 text-right">Nominal</th>
                            <th class="py-3.5 px-4">Pengaju (Maker)</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-5 text-right">Aksi Persetujuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E1E8E2] text-sm dark:divide-slate-800">
                        @forelse($cashTransactions as $trx)
                            @php $isSelf = (int) $trx->created_by === (int) auth()->id(); @endphp
                            <tr class="hover:bg-[#F6F8F6] dark:hover:bg-slate-800/50">
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <div class="font-semibold text-[#202B25] dark:text-slate-100">{{ \Carbon\Carbon::parse($trx->transaction_date)->format('d M Y') }}</div>
                                    <div class="text-xs text-[#68756D] dark:text-slate-400">{{ $trx->branch->name ?? 'Semua Cabang' }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-block rounded-md px-2 py-0.5 text-[10px] font-bold uppercase {{ $trx->type === 'in' ? 'bg-[#E8F4EC] text-[#176B45] dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' }}">
                                        {{ $trx->type === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}
                                    </span>
                                    <div class="font-semibold text-[#202B25] dark:text-slate-100 mt-0.5">{{ $trx->account->name ?? '-' }}</div>
                                    <div class="text-xs text-[#68756D] dark:text-slate-400">{{ $trx->description }}</div>
                                    @if($trx->status === 'rejected' && $trx->rejection_reason)
                                        <div class="mt-1 text-[11px] font-medium text-red-600 dark:text-rose-400">
                                            Alasan: {{ $trx->rejection_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-xs font-bold tabular-nums text-[#202B25] dark:text-slate-100 whitespace-nowrap">
                                    Rp {{ number_format($trx->amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-[#202B25] dark:text-slate-100 text-xs">{{ $trx->creator->name ?? '-' }}</div>
                                    <div class="text-[11px] text-[#68756D] dark:text-slate-400">{{ $trx->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($trx->status === 'submitted')
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">Menunggu Approval</span>
                                    @elseif($trx->status === 'approved')
                                        <span class="rounded-full bg-[#E8F4EC] px-2.5 py-1 text-[11px] font-bold text-[#176B45] dark:bg-emerald-500/20 dark:text-emerald-300">Disetujui</span>
                                        <div class="text-[10px] text-[#68756D] dark:text-slate-400 mt-0.5">oleh {{ $trx->approver->name ?? '-' }}</div>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2.5 py-1 text-[11px] font-bold text-red-700 dark:bg-rose-500/20 dark:text-rose-300">Ditolak</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    @if($trx->status === 'submitted')
                                        @hasanyrole('superadmin|kepala_cabang')
                                            @if($isSelf)
                                                <span class="rounded-lg bg-[#F6F8F6] px-2.5 py-1 text-[11px] font-semibold text-[#68756D] border border-[#E1E8E2] dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700" title="Pembuat tidak boleh menyetujui transaksi sendiri">
                                                    Menunggu Approver Lain
                                                </span>
                                            @else
                                                <div class="inline-flex items-center gap-2">
                                                    <form action="{{ route('admin.approvals.approve', ['type' => 'cash', 'id' => $trx->id]) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" onclick="return confirm('Setujui transaksi kas ini?')"
                                                                class="rounded-lg bg-[#176B45] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#104B35] cursor-pointer">
                                                            Setujui
                                                        </button>
                                                    </form>
                                                    <button type="button"
                                                            data-type="cash"
                                                            data-id="{{ $trx->id }}"
                                                            onclick="openRejectModal(this.dataset.type, this.dataset.id)"
                                                            class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600 border border-red-200 transition hover:bg-red-100 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30 dark:hover:bg-rose-500/25 cursor-pointer">
                                                        Tolak
                                                    </button>
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-xs italic text-[#68756D] dark:text-slate-400">Menunggu Kepala Cabang</span>
                                        @endhasanyrole
                                    @else
                                        <span class="text-xs text-[#68756D] dark:text-slate-500">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-xs text-[#68756D] dark:text-slate-400">
                                    Tidak ada transaksi kas &amp; bank pada filter status ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Tabel 2: Antrean Jurnal Umum & Penyesuaian --}}
        <div class="rounded-2xl border border-[#E1E8E2] bg-white shadow-sm overflow-hidden dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-[#E1E8E2] bg-[#F6F8F6] px-6 py-4 flex items-center justify-between dark:border-slate-800 dark:bg-slate-800/60">
                <h2 class="text-sm font-bold text-[#202B25] dark:text-slate-100">2. Antrean Jurnal Umum &amp; Penyesuaian</h2>
                <span class="text-xs font-semibold text-[#68756D] dark:text-slate-400">{{ $journals->count() }} jurnal</span>
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                    <thead class="bg-[#F6F8F6]/70 border-b border-[#E1E8E2] dark:bg-slate-800/40 dark:border-slate-800">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-[#68756D] dark:text-slate-400">
                            <th class="py-3.5 px-5">No. Jurnal &amp; Tanggal</th>
                            <th class="py-3.5 px-4">Deskripsi &amp; Akun</th>
                            <th class="py-3.5 px-4 text-right">Total Nominal</th>
                            <th class="py-3.5 px-4">Pengaju (Maker)</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-5 text-right">Aksi Persetujuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E1E8E2] text-sm dark:divide-slate-800">
                        @forelse($journals as $journal)
                            @php
                                $isSelf = (int) $journal->created_by === (int) auth()->id();
                                $totalDebit = $journal->details->sum('debit');
                            @endphp
                            <tr class="hover:bg-[#F6F8F6] dark:hover:bg-slate-800/50">
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <div class="font-bold text-[#202B25] dark:text-slate-100">{{ $journal->journal_number ?? 'JRN-' . $journal->id }}</div>
                                    <div class="text-xs text-[#68756D] dark:text-slate-400">{{ \Carbon\Carbon::parse($journal->journal_date)->format('d M Y') }} &bull; {{ $journal->branch->name ?? 'Pusat' }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-[#202B25] dark:text-slate-100">{{ $journal->description }}</div>
                                    <div class="mt-1 space-y-0.5 text-xs text-[#68756D] dark:text-slate-400">
                                        @foreach($journal->details as $detail)
                                            <div>
                                                {{ $detail->account->code ?? '' }} {{ $detail->account->name ?? '' }}:
                                                @if($detail->debit > 0)
                                                    <span class="font-semibold text-[#176B45] dark:text-emerald-400">D Rp {{ number_format($detail->debit, 0, ',', '.') }}</span>
                                                @else
                                                    <span class="font-semibold text-blue-700 dark:text-sky-400">K Rp {{ number_format($detail->credit, 0, ',', '.') }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                    @if($journal->status === 'rejected' && $journal->rejection_reason)
                                        <div class="mt-1 text-[11px] font-medium text-red-600 dark:text-rose-400">
                                            Alasan: {{ $journal->rejection_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-xs font-bold tabular-nums text-[#202B25] dark:text-slate-100 whitespace-nowrap">
                                    Rp {{ number_format($totalDebit, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-[#202B25] dark:text-slate-100 text-xs">{{ $journal->creator->name ?? '-' }}</div>
                                    <div class="text-[11px] text-[#68756D] dark:text-slate-400">{{ $journal->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($journal->status === 'submitted')
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">Menunggu Approval</span>
                                    @elseif($journal->status === 'approved')
                                        <span class="rounded-full bg-[#E8F4EC] px-2.5 py-1 text-[11px] font-bold text-[#176B45] dark:bg-emerald-500/20 dark:text-emerald-300">Disetujui</span>
                                        <div class="text-[10px] text-[#68756D] dark:text-slate-400 mt-0.5">oleh {{ $journal->approver->name ?? '-' }}</div>
                                    @else
                                        <span class="rounded-full bg-red-100 px-2.5 py-1 text-[11px] font-bold text-red-700 dark:bg-rose-500/20 dark:text-rose-300">Ditolak</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    @if($journal->status === 'submitted')
                                        @hasanyrole('superadmin|kepala_cabang')
                                            @if($isSelf)
                                                <span class="rounded-lg bg-[#F6F8F6] px-2.5 py-1 text-[11px] font-semibold text-[#68756D] border border-[#E1E8E2] dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700">
                                                    Menunggu Approver Lain
                                                </span>
                                            @else
                                                <div class="inline-flex items-center gap-2">
                                                    <form action="{{ route('admin.approvals.approve', ['type' => 'journal', 'id' => $journal->id]) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" onclick="return confirm('Setujui jurnal ini?')"
                                                                class="rounded-lg bg-[#176B45] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#104B35] cursor-pointer">
                                                            Setujui
                                                        </button>
                                                    </form>
                                                    <button type="button"
                                                            data-type="journal"
                                                            data-id="{{ $journal->id }}"
                                                            onclick="openRejectModal(this.dataset.type, this.dataset.id)"
                                                            class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600 border border-red-200 transition hover:bg-red-100 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30 dark:hover:bg-rose-500/25 cursor-pointer">
                                                        Tolak
                                                    </button>
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-xs italic text-[#68756D] dark:text-slate-400">Menunggu Kepala Cabang</span>
                                        @endhasanyrole
                                    @else
                                        <span class="text-xs text-[#68756D] dark:text-slate-500">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-xs text-[#68756D] dark:text-slate-400">
                                    Tidak ada jurnal pada filter status ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

{{-- Modal Alasan Penolakan --}}
<div id="rejectModal" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/60 backdrop-blur-md p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-[#E1E8E2] space-y-4 dark:bg-slate-900 dark:border-slate-700">
        <div class="pb-3 border-b border-[#E1E8E2] dark:border-slate-800">
            <h3 class="text-base font-bold text-[#202B25] dark:text-slate-100">Tolak Pengajuan Transaksi</h3>
        </div>
        <form id="rejectForm" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#68756D] dark:text-slate-400 mb-1">Alasan Penolakan</label>
                <textarea name="rejection_reason" rows="3" required
                          placeholder="Tuliskan alasan penolakan agar pengaju dapat memperbaiki transaksi..."
                          class="w-full rounded-xl border border-[#E1E8E2] px-3 py-2 text-sm focus:border-red-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-[#E1E8E2] dark:border-slate-800">
                <button type="button" onclick="closeRejectModal()"
                        class="rounded-xl bg-[#F6F8F6] px-4 py-2 text-xs font-semibold text-[#68756D] hover:bg-[#E1E8E2] dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-xl bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700 cursor-pointer">
                    Konfirmasi Tolak
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRejectModal(type, id) {
        const modal = document.getElementById('rejectModal');
        const form = document.getElementById('rejectForm');
        form.action = `/admin/approvals/${type}/${id}/reject`;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeRejectModal() {
        const modal = document.getElementById('rejectModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endsection
