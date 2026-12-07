<?php

namespace App\Traits;

use App\Models\ApprovalSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

trait HasApprovalAndAuditTrail
{
    public function evaluateApprovalStatus(string $module, float $amount): string
    {
        $minAmount = ApprovalSetting::getMinAmount($module);

        if ($minAmount !== null && $amount >= $minAmount) {
            return 'submitted';
        }

        return 'approved';
    }

    public function approveRecord(): void
    {
        $user = Auth::user();

        if (!$user || !$user->hasAnyRole(['superadmin', 'kepala_cabang'])) {
            abort(403, 'Hanya Superadmin atau Kepala Cabang yang berwenang menyetujui transaksi.');
        }

        if ((int) $this->created_by === (int) $user->id) {
            throw ValidationException::withMessages([
                'approval' => 'Kontrol Internal: Pembuat transaksi tidak dapat menyetujui transaksinya sendiri (Self-Approval dilarang).',
            ]);
        }

        $this->update([
            'status'      => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);
    }

    public function rejectRecord(?string $reason = null): void
    {
        $user = Auth::user();

        if (!$user || !$user->hasAnyRole(['superadmin', 'kepala_cabang'])) {
            abort(403, 'Hanya Superadmin atau Kepala Cabang yang berwenang menolak transaksi.');
        }

        $this->update([
            'status'           => 'rejected',
            'approved_by'      => $user->id,
            'approved_at'      => now(),
            'rejection_reason' => $reason,
        ]);
    }
}
