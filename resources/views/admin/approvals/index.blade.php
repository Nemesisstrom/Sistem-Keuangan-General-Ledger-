@extends('layouts.app')

@section('title', 'Pusat Approval - Sistem Keuangan CTC')

@section('content')
@php
    $activeStatusFilter = $statusFilter ?? request()->query('status', 'all');
    $statusCounts = array_merge([
        'submitted' => 0,
        'approved'  => 0,
        'rejected'  => 0,
    ], is_array($counts ?? null) ? $counts : []);

    $approvalSettings = $settings ?? collect();
    $pendingCashTransactions = $cashTransactions ?? collect();
    $pendingJournals = $journals ?? collect();

    $currentUser = auth()->user();
    $currentUserId = (int) auth()->id();
    $roleName = $currentUser?->getRoleNames()->first() ?? $currentUser?->role;

    $roleText = match ($roleName) {
        'superadmin'    => 'Superadmin (Approver Lintas Cabang)',
        'kepala_cabang' => 'Kepala Cabang (Approver Cabang)',
        default         => 'Akuntan (Maker / Pengaju)',
    };

    $canApprove = in_array($roleName, ['superadmin', 'kepala_cabang'], true);
@endphp

<div class="feature-page min-w-0 p-3 sm:p-6 lg:p-8 space-y-6 bg-[#F6F8F6] text-[#202B25] transition-colors duration-200 dark:bg-slate-950 dark:text-slate-100">
    <div class="mx-auto max-w-7xl space-y-6">

        {{-- Header Banner Tema CTC --}}
        <section class="dashboard-enter relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#104B35] via-[#176B45] to-[#248052] px-4 py-6 text-white shadow-lg shadow-[#104B35]/15 ring-1 ring-white/10 sm:px-8 sm:py-8 dark:from-emerald-950 dark:via-[#104B35] dark:to-[#176B45] dark:shadow-black/30">
            <div class="pointer-events-none absolute -right-12 -top-24 -z-10 h-72 w-72 rounded-full border border-white/10"></div>
            <div class="pointer-events-none absolute -right-2 -top-14 -z-10 h-52 w-52 rounded-full border border-white/10"></div>

            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#C6E4D0]">
                            Kontrol Internal &amp; Otorisasi
                        </p>
                        <span class="rounded-full border border-white/25 bg-white/15 px-3 py-0.5 text-[11px] font-bold text-white backdrop-blur-xs">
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
                <div class="inline-flex flex-wrap gap-1 rounded-2xl bg-black/25 p-1.5 backdrop-blur-xs dark:bg-slate-950/50">
                    <a href="{{ route('admin.approvals.index', ['status' => 'submitted']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $activeStatusFilter === 'submitted' ? 'bg-amber-400 text-slate-950 shadow-sm' : 'text-white/90 hover:bg-white/10' }}">
                        Menunggu ({{ $statusCounts['submitted'] }})
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'approved']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $activeStatusFilter === 'approved' ? 'bg-white text-[#104B35] shadow-sm dark:bg-emerald-400 dark:text-slate-950' : 'text-white/90 hover:bg-white/10' }}">
                        Disetujui ({{ $statusCounts['approved'] }})
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'rejected']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $activeStatusFilter === 'rejected' ? 'bg-rose-500 text-white shadow-sm' : 'text-white/90 hover:bg-white/10' }}">
                        Ditolak ({{ $statusCounts['rejected'] }})
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'all']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $activeStatusFilter === 'all' ? 'bg-slate-900 text-white shadow-sm dark:bg-white dark:text-slate-950' : 'text-white/90 hover:bg-white/10' }}">
                        Semua
                    </a>
                </div>
            </div>
        </section>

        {{-- Alert Notifikasi --}}
        @if(session('success'))
            <div class="flex items-center gap-3 rounded-xl border border-[#C6E4D0] bg-[#E8F4EC] p-4 text-xs font-medium text-[#104B35] shadow-sm sm:text-sm dark:border-emerald-800/70 dark:bg-emerald-950/60 dark:text-emerald-200">
                <i class="fa-solid fa-circle-check text-base text-[#176B45] dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs font-medium text-rose-800 shadow-sm sm:text-sm dark:border-rose-800/70 dark:bg-rose-950/60 dark:text-rose-200">
                <i class="fa-solid fa-triangle-exclamation text-base text-rose-600 dark:text-rose-400"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        {{-- Konfigurasi Ambang Batas Persetujuan (Khusus Superadmin) --}}
        @if($roleName === 'superadmin')
        <div class="overflow-hidden rounded-2xl border border-[#E1E8E2] bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-[#E1E8E2] bg-[#F6F8F6] px-6 py-4 dark:border-slate-800 dark:bg-slate-800/60">
                <h2 class="text-sm font-bold text-[#202B25] dark:text-slate-100">
                    Konfigurasi Ambang Batas Persetujuan (Khusus Superadmin)
                </h2>
                <p class="mt-0.5 text-xs text-[#68756D] dark:text-slate-400">
                    Transaksi dengan nominal &ge; batas minimum otomatis berstatus
                    <span class="font-bold text-amber-700 dark:text-amber-400">submitted</span>
                    dan memerlukan persetujuan Kepala Cabang / Superadmin.
                </p>
            </div>
            <form action="{{ route('admin.approvals.settings.update') }}" method="POST" class="p-6">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    @forelse($approvalSettings as $index => $setting)
                        @php
                            $moduleLabel = $setting->label
                                ?? str_replace('_', ' ', (string) ($setting->module_key ?? $setting->module ?? 'modul'));
                        @endphp
                        <div class="space-y-2.5 rounded-xl border border-[#E1E8E2] bg-[#F6F8F6]/70 p-4 dark:border-slate-700/80 dark:bg-slate-800/50">
                            <input type="hidden" name="settings[{{ $index }}][id]" value="{{ $setting->id }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-[#104B35] dark:text-emerald-400">
                                    {{ $moduleLabel }}
                                </span>
                                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-[#202B25] dark:text-slate-200">
                                    <input type="checkbox" name="settings[{{ $index }}][is_active]" value="1"
                                           {{ $setting->is_active ? 'checked' : '' }}
                                           class="rounded border-[#E1E8E2] text-[#176B45] focus:ring-[#176B45] dark:border-slate-600 dark:bg-slate-900 dark:text-emerald-500">
                                    Aktif
                                </label>
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-[#68756D] dark:text-slate-400">
                                    Batas Minimum Nominal (Rp)
                                </label>
                                <input type="number" step="1000" min="0"
                                       name="settings[{{ $index }}][min_amount]"
                                       value="{{ (int) ($setting->min_amount ?? 0) }}"
                                       class="w-full rounded-xl border border-[#E1E8E2] bg-white px-3 py-2 font-mono text-sm font-bold text-[#202B25] transition focus:border-[#176B45] focus:outline-none focus:ring-2 focus:ring-[#176B45]/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-emerald-500 dark:focus:ring-emerald-500/20">
                            </div>
                            <p class="text-[11px] text-[#68756D] dark:text-slate-400">
                                Terakhir diubah: {{ $setting->updater->name ?? 'Sistem' }}
                            </p>
                        </div>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-[#E1E8E2] p-6 text-center text-xs text-[#68756D] dark:border-slate-700 dark:text-slate-400">
                            Belum ada pengaturan ambang batas approval yang terdaftar.
                        </div>
                    @endforelse
                </div>
                @if($approvalSettings->isNotEmpty())
                    <div class="mt-4 flex justify-end">
                        <button type="submit" class="cursor-pointer rounded-xl bg-[#176B45] px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#104B35] dark:bg-emerald-600 dark:hover:bg-emerald-500">
                            Simpan Pengaturan Batas
                        </button>
                    </div>
                @endif
            </form>
        </div>
        @endif

        {{-- Tabel 1: Antrean Transaksi Kas & Bank --}}
        <div class="overflow-hidden rounded-2xl border border-[#E1E8E2] bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-[#E1E8E2] bg-[#F6F8F6] px-6 py-4 dark:border-slate-800 dark:bg-slate-800/60">
                <h2 class="text-sm font-bold text-[#202B25] dark:text-slate-100">1. Antrean Transaksi Kas &amp; Bank</h2>
                <span class="rounded-full bg-[#E8F4EC] px-2.5 py-0.5 text-xs font-semibold text-[#104B35] dark:bg-emerald-500/15 dark:text-emerald-300">
                    {{ $pendingCashTransactions->count() }} transaksi
                </span>
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                    <thead class="border-b border-[#E1E8E2] bg-[#F6F8F6]/70 dark:border-slate-800 dark:bg-slate-800/40">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-[#68756D] dark:text-slate-400">
                            <th class="px-5 py-3.5">Tanggal &amp; Cabang</th>
                            <th class="px-4 py-3.5">Jenis &amp; Keterangan</th>
                            <th class="px-4 py-3.5 text-right">Nominal</th>
                            <th class="px-4 py-3.5">Pengaju (Maker)</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi Persetujuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E1E8E2] text-sm dark:divide-slate-800">
                        @forelse($pendingCashTransactions as $trx)
                            @php $isSelf = (int) ($trx->created_by ?? 0) === $currentUserId; @endphp
                            <tr class="transition-colors hover:bg-[#F6F8F6] dark:hover:bg-slate-800/50">
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <div class="font-semibold text-[#202B25] dark:text-slate-100">
                                        {{ $trx->transaction_date ? \Carbon\Carbon::parse($trx->transaction_date)->format('d M Y') : '-' }}
                                    </div>
                                    <div class="text-xs text-[#68756D] dark:text-slate-400">{{ $trx->branch->name ?? 'Semua Cabang' }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-block rounded-md px-2 py-0.5 text-[10px] font-bold uppercase {{ ($trx->type ?? 'in') === 'in' ? 'bg-[#E8F4EC] text-[#176B45] dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' }}">
                                        {{ ($trx->type ?? 'in') === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}
                                    </span>
                                    <div class="mt-0.5 font-semibold text-[#202B25] dark:text-slate-100">{{ $trx->account->name ?? '-' }}</div>
                                    <div class="text-xs text-[#68756D] dark:text-slate-400">{{ $trx->description }}</div>
                                    @if(($trx->status ?? null) === 'rejected' && !empty($trx->rejection_reason))
                                        <div class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400">
                                            Alasan: {{ $trx->rejection_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-mono text-xs font-bold tabular-nums text-[#202B25] dark:text-slate-100">
                                    Rp {{ number_format((float) ($trx->amount ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="text-xs font-semibold text-[#202B25] dark:text-slate-100">{{ $trx->creator->name ?? '-' }}</div>
                                    <div class="text-[11px] text-[#68756D] dark:text-slate-400">{{ $trx->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                    @if(($trx->status ?? null) === 'submitted')
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                                            Menunggu Approval
                                        </span>
                                    @elseif(($trx->status ?? null) === 'approved')
                                        <span class="rounded-full bg-[#E8F4EC] px-2.5 py-1 text-[11px] font-bold text-[#176B45] dark:bg-emerald-500/20 dark:text-emerald-300">
                                            Disetujui
                                        </span>
                                        <div class="mt-0.5 text-[10px] text-[#68756D] dark:text-slate-400">oleh {{ $trx->approver->name ?? '-' }}</div>
                                    @else
                                        <span class="rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    @if(($trx->status ?? null) === 'submitted')
                                        @if($canApprove)
                                            @if($isSelf)
                                                <span class="rounded-lg border border-[#E1E8E2] bg-[#F6F8F6] px-2.5 py-1 text-[11px] font-semibold text-[#68756D] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400" title="Pembuat tidak boleh menyetujui transaksi sendiri">
                                                    Menunggu Approver Lain
                                                </span>
                                            @else
                                                <div class="inline-flex items-center gap-2">
                                                    <form action="{{ route('admin.approvals.approve', ['type' => 'cash', 'id' => $trx->id]) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" onclick="return confirm('Setujui transaksi kas ini?')"
                                                                class="cursor-pointer rounded-lg bg-[#176B45] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#104B35] dark:bg-emerald-600 dark:hover:bg-emerald-500">
                                                            Setujui
                                                        </button>
                                                    </form>
                                                    <button type="button"
                                                            data-reject-url="{{ route('admin.approvals.reject', ['type' => 'cash', 'id' => $trx->id]) }}"
                                                            onclick="openRejectModal(this.dataset.rejectUrl)"
                                                            class="cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-600 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/25">
                                                        Tolak
                                                    </button>
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-xs italic text-[#68756D] dark:text-slate-400">Menunggu Kepala Cabang</span>
                                        @endif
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
        <div class="overflow-hidden rounded-2xl border border-[#E1E8E2] bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-[#E1E8E2] bg-[#F6F8F6] px-6 py-4 dark:border-slate-800 dark:bg-slate-800/60">
                <h2 class="text-sm font-bold text-[#202B25] dark:text-slate-100">2. Antrean Jurnal Umum &amp; Penyesuaian</h2>
                <span class="rounded-full bg-[#E8F4EC] px-2.5 py-0.5 text-xs font-semibold text-[#104B35] dark:bg-emerald-500/15 dark:text-emerald-300">
                    {{ $pendingJournals->count() }} jurnal
                </span>
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                    <thead class="border-b border-[#E1E8E2] bg-[#F6F8F6]/70 dark:border-slate-800 dark:bg-slate-800/40">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-[#68756D] dark:text-slate-400">
                            <th class="px-5 py-3.5">No. Jurnal &amp; Tanggal</th>
                            <th class="px-4 py-3.5">Deskripsi &amp; Akun</th>
                            <th class="px-4 py-3.5 text-right">Total Nominal</th>
                            <th class="px-4 py-3.5">Pengaju (Maker)</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi Persetujuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E1E8E2] text-sm dark:divide-slate-800">
                        @forelse($pendingJournals as $journal)
                            @php
                                $isSelf = (int) ($journal->created_by ?? 0) === $currentUserId;
                                $details = $journal->details ?? collect();
                                $totalDebit = (float) $details->sum('debit');
                            @endphp
                            <tr class="transition-colors hover:bg-[#F6F8F6] dark:hover:bg-slate-800/50">
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <div class="font-bold text-[#202B25] dark:text-slate-100">{{ $journal->journal_number ?? 'JRN-' . $journal->id }}</div>
                                    <div class="text-xs text-[#68756D] dark:text-slate-400">
                                        {{ $journal->journal_date ? \Carbon\Carbon::parse($journal->journal_date)->format('d M Y') : '-' }} &bull; {{ $journal->branch->name ?? 'Pusat' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-[#202B25] dark:text-slate-100">{{ $journal->description }}</div>
                                    <div class="mt-1 space-y-0.5 text-xs text-[#68756D] dark:text-slate-400">
                                        @foreach($details as $detail)
                                            <div>
                                                {{ $detail->account->code ?? '' }} {{ $detail->account->name ?? '' }}:
                                                @if((float) ($detail->debit ?? 0) > 0)
                                                    <span class="font-semibold text-[#176B45] dark:text-emerald-400">
                                                        D Rp {{ number_format((float) $detail->debit, 0, ',', '.') }}
                                                    </span>
                                                @else
                                                    <span class="font-semibold text-sky-700 dark:text-sky-400">
                                                        K Rp {{ number_format((float) ($detail->credit ?? 0), 0, ',', '.') }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                    @if(($journal->status ?? null) === 'rejected' && !empty($journal->rejection_reason))
                                        <div class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400">
                                            Alasan: {{ $journal->rejection_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-mono text-xs font-bold tabular-nums text-[#202B25] dark:text-slate-100">
                                    Rp {{ number_format($totalDebit, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="text-xs font-semibold text-[#202B25] dark:text-slate-100">{{ $journal->creator->name ?? '-' }}</div>
                                    <div class="text-[11px] text-[#68756D] dark:text-slate-400">{{ $journal->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                    @if(($journal->status ?? null) === 'submitted')
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                                            Menunggu Approval
                                        </span>
                                    @elseif(($journal->status ?? null) === 'approved')
                                        <span class="rounded-full bg-[#E8F4EC] px-2.5 py-1 text-[11px] font-bold text-[#176B45] dark:bg-emerald-500/20 dark:text-emerald-300">
                                            Disetujui
                                        </span>
                                        <div class="mt-0.5 text-[10px] text-[#68756D] dark:text-slate-400">oleh {{ $journal->approver->name ?? '-' }}</div>
                                    @else
                                        <span class="rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    @if(($journal->status ?? null) === 'submitted')
                                        @if($canApprove)
                                            @if($isSelf)
                                                <span class="rounded-lg border border-[#E1E8E2] bg-[#F6F8F6] px-2.5 py-1 text-[11px] font-semibold text-[#68756D] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                                                    Menunggu Approver Lain
                                                </span>
                                            @else
                                                <div class="inline-flex items-center gap-2">
                                                    <form action="{{ route('admin.approvals.approve', ['type' => 'journal', 'id' => $journal->id]) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" onclick="return confirm('Setujui jurnal ini?')"
                                                                class="cursor-pointer rounded-lg bg-[#176B45] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#104B35] dark:bg-emerald-600 dark:hover:bg-emerald-500">
                                                            Setujui
                                                        </button>
                                                    </form>
                                                    <button type="button"
                                                            data-reject-url="{{ route('admin.approvals.reject', ['type' => 'journal', 'id' => $journal->id]) }}"
                                                            onclick="openRejectModal(this.dataset.rejectUrl)"
                                                            class="cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-600 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/25">
                                                        Tolak
                                                    </button>
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-xs italic text-[#68756D] dark:text-slate-400">Menunggu Kepala Cabang</span>
                                        @endif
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

    </div>
</div>

{{-- Modal Alasan Penolakan --}}
<div id="rejectModal" onclick="if (event.target === this) closeRejectModal();" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md space-y-4 rounded-2xl border border-[#E1E8E2] bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900">
        <div class="border-b border-[#E1E8E2] pb-3 dark:border-slate-800">
            <h3 class="text-base font-bold text-[#202B25] dark:text-slate-100">Tolak Pengajuan Transaksi</h3>
        </div>
        <form id="rejectForm" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-xs font-semibold text-[#68756D] dark:text-slate-400">Alasan Penolakan</label>
                <textarea name="rejection_reason" rows="3" required
                          placeholder="Tuliskan alasan penolakan agar pengaju dapat memperbaiki transaksi..."
                          class="w-full rounded-xl border border-[#E1E8E2] bg-white px-3 py-2 text-sm text-[#202B25] transition focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
            </div>
            <div class="flex justify-end gap-2 border-t border-[#E1E8E2] pt-3 dark:border-slate-800">
                <button type="button" onclick="closeRejectModal()"
                        class="cursor-pointer rounded-xl bg-[#F6F8F6] px-4 py-2 text-xs font-semibold text-[#68756D] transition hover:bg-[#E1E8E2] dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit"
                        class="cursor-pointer rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-700">
                    Konfirmasi Tolak
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRejectModal(rejectUrl) {
        const modal = document.getElementById('rejectModal');
        const form = document.getElementById('rejectForm');
        if (rejectUrl && form) {
            form.action = rejectUrl;
        }
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeRejectModal() {
        const modal = document.getElementById('rejectModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeRejectModal();
        }
    });
</script>
@endsection
