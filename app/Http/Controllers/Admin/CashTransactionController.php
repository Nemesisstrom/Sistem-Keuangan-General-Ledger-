<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCashTransactionRequest;
use App\Models\CashTransaction;
use App\Models\ChartOfAccount;
use App\Models\Journal;
use App\Models\JournalDetail;
use App\Traits\ChecksClosedPeriod;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CashTransactionController extends Controller
{
    use ChecksClosedPeriod;

    public function index(Request $request)
    {
        $transactions = CashTransaction::with([
            'account:id,code,name',
            'oppositeAccount:id,code,name',
        ])
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(15);

        $baseAccounts = ChartOfAccount::query()
            ->select(['id', 'code', 'name'])
            ->where('is_active', true)
            ->whereNotNull('parent_id')
            ->orderBy('code');

        $cashAccounts = (clone $baseAccounts)
            ->where('code', 'like', '1-11%')
            ->get();

        $contraAccounts = (clone $baseAccounts)
            ->where('code', 'not like', '1-11%')
            ->get();

        return view('admin.cash.index', compact(
            'transactions',
            'cashAccounts',
            'contraAccounts'
        ));
    }

    public function store(StoreCashTransactionRequest $request)
    {
        if ($this->isPeriodClosed($request->transaction_date)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => $this->closedPeriodMessage($request->transaction_date),
                ], 422);
            }

            return back()
                ->with('error', $this->closedPeriodMessage($request->transaction_date))
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $trxTimestamp = strtotime($request->transaction_date);
            $ymCode = date('Ym', $trxTimestamp);
            $prefix = $request->type === 'in' ? 'TRX-IN-' : 'TRX-OUT-';

            $lastTrx = CashTransaction::where('transaction_number', 'like', "{$prefix}{$ymCode}-%")
                ->lockForUpdate()
                ->orderByDesc('transaction_number')
                ->first();

            $lastSequence = 0;
            if ($lastTrx) {
                $parts = explode('-', $lastTrx->transaction_number);
                $lastSequence = (int) end($parts);
            }

            $transactionNumber = $prefix . $ymCode . '-' . sprintf('%04d', $lastSequence + 1);
            $amount = round((float) $request->amount, 2);
            $branchId = $request->input('branch_id')
                ?? session('active_branch_id')
                ?? auth()->user()?->branch_id;

            $trxPayload = [
                'transaction_number'  => $transactionNumber,
                'transaction_date'    => $request->transaction_date,
                'type'                => $request->type,
                'account_id'          => $request->account_id,
                'opposite_account_id' => $request->opposite_account_id,
                'amount'              => $amount,
                'description'         => $request->description,
                'created_by'          => auth()->id(),
            ];

            if ($branchId) {
                $trxPayload['branch_id'] = $branchId;
            }

            $trx = CashTransaction::create($trxPayload);

            $oppositeAccount = ChartOfAccount::select(['id', 'name'])->find($request->opposite_account_id);
            $oppositeAccountName = $oppositeAccount ? $oppositeAccount->name : 'Akun Lawan';

            $journalPayload = [
                'journal_number'   => 'JRN-' . $transactionNumber,
                'journal_date'     => $request->transaction_date,
                'reference_number' => $transactionNumber,
                'description'      => ($request->type === 'in' ? '[Kas Masuk] ' : '[Kas Keluar] ')
                    . ($request->description ?? 'Transaksi Kas'),
                'status'           => 'posted',
                'created_by'       => auth()->id(),
            ];

            if ($branchId) {
                $journalPayload['branch_id'] = $branchId;
            }

            $journal = Journal::create($journalPayload);

            if ($request->type === 'in') {
                JournalDetail::create([
                    'journal_id' => $journal->id,
                    'account_id' => $request->account_id,
                    'debit'      => $amount,
                    'credit'     => 0,
                    'memo'       => 'Pemasukan Kas/Bank',
                ]);
                JournalDetail::create([
                    'journal_id' => $journal->id,
                    'account_id' => $request->opposite_account_id,
                    'debit'      => 0,
                    'credit'     => $amount,
                    'memo'       => 'Penerimaan dari ' . $oppositeAccountName,
                ]);
            } else {
                JournalDetail::create([
                    'journal_id' => $journal->id,
                    'account_id' => $request->opposite_account_id,
                    'debit'      => $amount,
                    'credit'     => 0,
                    'memo'       => 'Pengeluaran untuk ' . $oppositeAccountName,
                ]);
                JournalDetail::create([
                    'journal_id' => $journal->id,
                    'account_id' => $request->account_id,
                    'debit'      => 0,
                    'credit'     => $amount,
                    'memo'       => 'Pengeluaran Kas/Bank',
                ]);
            }

            DB::commit();

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Transaksi kas berhasil disimpan & di-jurnal',
                    'data'    => $trx,
                ], 201);
            }

            return redirect()
                ->route('admin.cash-transactions.index')
                ->with('success', 'Transaksi kas berhasil dicatat dan diposting ke jurnal.');
        } catch (Exception $e) {
            DB::rollBack();

            if ($request->wantsJson()) {
                return response()->json([
                    'error' => 'Gagal memproses transaksi: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Gagal memproses transaksi: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy($id)
    {
        $user = auth()->user();

        if (! $user || ! $user->hasRole('superadmin')) {
            abort(403, 'Hanya Superadmin yang memiliki otoritas menghapus transaksi secara permanen.');
        }

        DB::beginTransaction();

        try {
            $cashTransaction = CashTransaction::findOrFail($id);

            if ($this->isPeriodClosed($cashTransaction->transaction_date)) {
                return back()->with('error', $this->closedPeriodMessage($cashTransaction->transaction_date));
            }

            Log::warning('HARD DELETE TRANSAKSI KAS', [
                'transaction_number' => $cashTransaction->transaction_number,
                'transaction_date'   => $cashTransaction->transaction_date,
                'type'               => $cashTransaction->type,
                'amount'             => $cashTransaction->amount,
                'description'        => $cashTransaction->description,
                'deleted_by_id'      => $user->id,
                'deleted_by_name'    => $user->name ?? 'Superadmin',
            ]);

            $journal = Journal::where('reference_number', $cashTransaction->transaction_number)
                ->orWhere('journal_number', 'JRN-' . $cashTransaction->transaction_number)
                ->first();

            if ($journal) {
                JournalDetail::where('journal_id', $journal->id)->delete();
                $journal->delete();
            }

            $cashTransaction->delete();

            DB::commit();

            return redirect()
                ->route('admin.cash-transactions.index')
                ->with('success', 'Transaksi kas beserta jurnal terkait berhasil dihapus permanen.');
        } catch (Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', 'Gagal menghapus transaksi kas: ' . $e->getMessage());
        }
    }
}
