<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Adjustment;
use App\Models\ApprovalSetting;
use App\Models\CashTransaction;
use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->get('status', 'submitted');

        $cashTransactions = CashTransaction::with(['account', 'creator', 'approver', 'branch'])
            ->when($statusFilter !== 'all', fn($q) => $q->where('status', $statusFilter))
            ->latest('transaction_date')
            ->get();

        $journals = Journal::with(['details.account', 'creator', 'approver', 'branch'])
            ->when($statusFilter !== 'all', fn($q) => $q->where('status', $statusFilter))
            ->latest('journal_date')
            ->get();

        $adjustments = class_exists(Adjustment::class)
            ? Adjustment::with(['creator', 'approver', 'branch'])
                ->when($statusFilter !== 'all', fn($q) => $q->where('status', $statusFilter))
                ->latest()
                ->get()
            : collect();

        $settings = ApprovalSetting::with('updater')->orderBy('module_key')->get();

        $counts = [
            'submitted' => CashTransaction::where('status', 'submitted')->count()
                + Journal::where('status', 'submitted')->count(),
            'approved'  => CashTransaction::where('status', 'approved')->count()
                + Journal::where('status', 'approved')->count(),
            'rejected'  => CashTransaction::where('status', 'rejected')->count()
                + Journal::where('status', 'rejected')->count(),
        ];

        return view('admin.approvals.index', compact(
            'cashTransactions',
            'journals',
            'adjustments',
            'settings',
            'statusFilter',
            'counts'
        ));
    }

    public function approve(Request $request, string $type, int $id): RedirectResponse
    {
        $record = $this->resolveModel($type, $id);
        $record->approveRecord();

        return back()->with('success', 'Transaksi berhasil disetujui dan diposting ke buku besar.');
    }

    public function reject(Request $request, string $type, int $id): RedirectResponse
    {
        $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $record = $this->resolveModel($type, $id);
        $record->rejectRecord($request->input('rejection_reason'));

        return back()->with('success', 'Transaksi telah ditolak dan dikembalikan ke pengaju.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        if (!Auth::user()->hasRole('superadmin')) {
            abort(403, 'Hanya Superadmin yang dapat mengubah konfigurasi batas approval.');
        }

        $validated = $request->validate([
            'settings'              => ['required', 'array'],
            'settings.*.id'         => ['required', 'exists:approval_settings,id'],
            'settings.*.min_amount' => ['required', 'numeric', 'min:0'],
            'settings.*.is_active'  => ['nullable', 'boolean'],
        ]);

        foreach ($validated['settings'] as $item) {
            ApprovalSetting::where('id', $item['id'])->update([
                'min_amount' => $item['min_amount'],
                'is_active'  => isset($item['is_active']),
                'updated_by' => Auth::id(),
            ]);
        }

        Cache::forget('approval_settings_all');

        return back()->with('success', 'Konfigurasi batas nominal approval berhasil diperbarui.');
    }

    private function resolveModel(string $type, int $id)
    {
        return match ($type) {
            'cash'       => CashTransaction::findOrFail($id),
            'journal'    => Journal::findOrFail($id),
            'adjustment' => Adjustment::findOrFail($id),
            default      => abort(404, 'Tipe modul transaksi tidak dikenali.'),
        };
    }
}
