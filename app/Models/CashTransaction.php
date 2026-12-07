<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use App\Traits\HasApprovalAndAuditTrail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashTransaction extends Model
{
    use HasFactory, BelongsToBranch, HasApprovalAndAuditTrail;

    protected $fillable = [
        'branch_id',
        'transaction_number',
        'account_id',
        'contra_account_id',
        'transaction_date',
        'type',
        'amount',
        'description',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'amount'           => 'decimal:2',
        'approved_at'      => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (CashTransaction $trx) {
            if (empty($trx->transaction_number)) {$trx->transaction_number = 'TRX-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_id');
    }

    public function contraAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'contra_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
