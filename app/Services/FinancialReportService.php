<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    /**
     * Ringkasan mutasi debit & kredit per akun (hanya jurnal berstatus posted).
     *
     * @return Collection<int, object>
     */
    public function getAccountMutationSummary(
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $branchId = null
    ): Collection {
        $query = DB::table('journal_details as jd')
            ->join('journals as j', 'j.id', '=', 'jd.journal_id')
            ->where('j.status', 'posted')
            ->whereNull('j.deleted_at');

        if ($startDate) {
            $query->whereDate('j.journal_date', '>=', Carbon::parse($startDate)->toDateString());
        }

        if ($endDate) {
            $query->whereDate('j.journal_date', '<=', Carbon::parse($endDate)->toDateString());
        }

        if ($branchId) {
            $query->where('j.branch_id', $branchId);
        }

        return $query
            ->select([
                'jd.account_id',
                DB::raw('COALESCE(SUM(jd.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(jd.credit), 0) as total_credit'),
            ])
            ->groupBy('jd.account_id')
            ->get()
            ->keyBy('account_id');
    }

    /**
     * Data Laba Rugi (Revenue vs Expense) berbasis agregasi SQL.
     */
    public function getProfitLossData(string $startDate, string $endDate, ?int $branchId = null): array
    {
        $mutations = $this->getAccountMutationSummary($startDate, $endDate, $branchId);

        $accounts = ChartOfAccount::query()
            ->select(['id', 'code', 'name', 'type', 'normal_balance', 'parent_id'])
            ->whereIn('type', ['revenue', 'expense'])
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $revenues = [];
        $expenses = [];
        $totalRevenue = 0.0;
        $totalExpense = 0.0;

        foreach ($accounts as $account) {
            $row = $mutations->get($account->id);
            $debit = (float) ($row->total_debit ?? 0);
            $credit = (float) ($row->total_credit ?? 0);

            if ($account->type === 'revenue') {
                $amount = $credit - $debit;
                $totalRevenue += $amount;
                $revenues[] = [
                    'account' => $account,
                    'debit'   => $debit,
                    'credit'  => $credit,
                    'amount'  => $amount,
                ];
            } else {
                $amount = $debit - $credit;
                $totalExpense += $amount;
                $expenses[] = [
                    'account' => $account,
                    'debit'   => $debit,
                    'credit'  => $credit,
                    'amount'  => $amount,
                ];
            }
        }

        return [
            'revenues'     => $revenues,
            'expenses'     => $expenses,
            'totalRevenue' => round($totalRevenue, 2),
            'totalExpense' => round($totalExpense, 2),
            'netIncome'    => round($totalRevenue - $totalExpense, 2),
        ];
    }

    /**
     * Data Neraca (Asset, Liability, Equity) sampai tanggal tertentu.
     */
    public function getBalanceSheetData(string $asOfDate, ?int $branchId = null): array
    {
        $mutations = $this->getAccountMutationSummary(null, $asOfDate, $branchId);

        $accounts = ChartOfAccount::query()
            ->select(['id', 'code', 'name', 'type', 'normal_balance', 'parent_id'])
            ->whereIn('type', ['asset', 'liability', 'equity'])
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $assets = [];
        $liabilities = [];
        $equities = [];

        $totalAsset = 0.0;
        $totalLiability = 0.0;
        $totalEquity = 0.0;

        foreach ($accounts as $account) {
            $row = $mutations->get($account->id);
            $debit = (float) ($row->total_debit ?? 0);
            $credit = (float) ($row->total_credit ?? 0);

            $balance = $account->normal_balance === 'credit'
                ? ($credit - $debit)
                : ($debit - $credit);

            $item = [
                'account' => $account,
                'balance' => round($balance, 2),
            ];

            match ($account->type) {
                'asset'     => [$assets[] = $item, $totalAsset += $balance],
                'liability' => [$liabilities[] = $item, $totalLiability += $balance],
                'equity'    => [$equities[] = $item, $totalEquity += $balance],
                default     => null,
            };
        }

        return [
            'assets'          => $assets,
            'liabilities'     => $liabilities,
            'equities'        => $equities,
            'totalAsset'      => round($totalAsset, 2),
            'totalLiability'  => round($totalLiability, 2),
            'totalEquity'     => round($totalEquity, 2),
            'totalLiabEquity' => round($totalLiability + $totalEquity, 2),
        ];
    }
}
