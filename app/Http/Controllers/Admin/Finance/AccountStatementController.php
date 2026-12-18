<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\FundTransfer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountStatementController extends Controller
{
    /**
     * Authorize finance view permission.
     */
    protected function authorizeFinanceView(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('finance.view'))) {
            return;
        }

        abort(403, 'Unauthorized access to account statements.');
    }

    /**
     * Build financial statement records and balances.
     */
    protected function getStatementData(Request $request): array
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->endOfDay()
            : now()->endOfMonth()->endOfDay();

        $method = $request->query('method');
        $type = $request->query('type', 'all'); // all, customer_payment, recharge, installation, income, expense, transfer
        $search = trim($request->query('search', ''));
        $perPage = in_array((int) $request->get('per_page'), [25, 50, 100], true) ? (int) $request->get('per_page') : 25;

        // 1. Calculate Opening Balance before $startDate
        $priorIncomeQuery = FinancialTransaction::income()->where('transaction_date', '<', $startDate->toDateString());
        $priorExpenseQuery = FinancialTransaction::expense()->where('transaction_date', '<', $startDate->toDateString());

        if ($method) {
            $priorIncomeQuery->where('payment_method', $method);
            $priorExpenseQuery->where('payment_method', $method);

            $priorTransferIn = (float) FundTransfer::where('to_account', $method)
                ->where('transfer_date', '<', $startDate->toDateString())
                ->sum('amount');

            $priorTransferOut = (float) FundTransfer::where('from_account', $method)
                ->where('transfer_date', '<', $startDate->toDateString())
                ->sum('amount');
        } else {
            $priorTransferIn = 0.00;
            $priorTransferOut = 0.00;
        }

        $priorIncome = (float) $priorIncomeQuery->sum('amount');
        $priorExpense = (float) $priorExpenseQuery->sum('amount');

        $openingBalance = round(($priorIncome + $priorTransferIn) - ($priorExpense + $priorTransferOut), 2);

        // Permissions for Source Traceability
        $user = auth()->user();
        $canViewCustomers = $user && ($user->isSuperAdmin() || $user->hasPermission('customers.view'));
        $canViewPayments = $user && ($user->isSuperAdmin() || $user->hasPermission('billing.view'));
        $canViewRecharges = $user && ($user->isSuperAdmin() || $user->hasPermission('recharge.view'));
        $canViewFinance = $user && ($user->isSuperAdmin() || $user->hasPermission('finance.view'));
        $canViewInstallations = $user && ($user->isSuperAdmin() || $user->hasPermission('installations.manage') || $user->isTechnician());

        // 2. Fetch Transactions in the period
        $transactions = collect();

        // Income entries
        if (in_array($type, ['all', 'income', 'customer_payment', 'recharge', 'installation'])) {
            $incomeQuery = FinancialTransaction::income()
                ->with(['category', 'customer', 'creator', 'payment.recharge'])
                ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()]);

            if ($method) {
                $incomeQuery->where('payment_method', $method);
            }

            // Sub-type filtering
            if ($type === 'customer_payment') {
                $incomeQuery->where(function ($q) {
                    $q->where(function ($sq) {
                        $sq->whereNotNull('payment_id')
                            ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', '%Subscription%')->orWhere('name', 'like', '%Bill%'));
                    })->where('description', 'not like', '%Recharge%')
                        ->whereDoesntHave('payment.recharge')
                        ->whereDoesntHave('category', fn ($cq) => $cq->where('name', 'like', '%Installation%'));
                });
            } elseif ($type === 'recharge') {
                $incomeQuery->where(function ($q) {
                    $q->where('description', 'like', '%Recharge%')
                        ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', '%Recharge%'))
                        ->orWhereHas('payment.recharge');
                });
            } elseif ($type === 'installation') {
                $incomeQuery->where(function ($q) {
                    $q->where('description', 'like', '%Installation%')
                        ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', '%Installation%'));
                });
            }

            if ($search) {
                $incomeQuery->where(function ($q) use ($search) {
                    $q->where('transaction_number', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search) {
                            $cq->where('full_name', 'like', "%{$search}%")
                                ->orWhere('customer_code', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        })
                        ->orWhereHas('category', function ($cq) use ($search) {
                            $cq->where('name', 'like', "%{$search}%");
                        });
                });
            }

            foreach ($incomeQuery->get() as $item) {
                $isRecharge = str_contains(strtolower($item->description ?? ''), 'recharge')
                    || ($item->category && str_contains(strtolower($item->category->name), 'recharge'))
                    || ($item->payment && $item->payment->recharge);

                $isInstallation = str_contains(strtolower($item->description ?? ''), 'installation')
                    || ($item->category && str_contains(strtolower($item->category->name), 'installation'));

                $sourceUrl = null;
                $sourceLabel = null;

                if ($isRecharge && $item->payment && $item->payment->recharge && $canViewRecharges) {
                    $sourceUrl = route('admin.recharges.show', $item->payment->recharge->id);
                    $sourceLabel = 'Recharge';
                } elseif ($item->payment_id && $canViewPayments) {
                    $sourceUrl = route('admin.payments.show', $item->payment_id);
                    $sourceLabel = 'Payment';
                } elseif ($isInstallation && $canViewInstallations) {
                    if (preg_match('/\[Order:\s*([^\]]+)\]/i', $item->description ?? '', $m)) {
                        $sourceUrl = route('admin.installations.index', ['search' => trim($m[1])]);
                    } else {
                        $sourceUrl = route('admin.installations.index');
                    }
                    $sourceLabel = 'Installation';
                } elseif ($canViewFinance) {
                    $sourceUrl = route('admin.income.index', ['search' => $item->transaction_number]);
                    $sourceLabel = 'Income';
                }

                $customerUrl = ($item->customer_id && $canViewCustomers)
                    ? route('admin.customers.show', $item->customer_id)
                    : null;

                $typeLabel = $isRecharge ? 'recharge' : ($isInstallation ? 'installation' : 'income');

                $transactions->push([
                    'id' => 'INC-'.$item->id,
                    'record_id' => $item->id,
                    'date' => $item->transaction_date->format('Y-m-d'),
                    'transaction_number' => $item->transaction_number,
                    'type' => $typeLabel,
                    'category' => $item->category?->name ?? 'General Income',
                    'party' => $item->customer ? "{$item->customer->full_name} ({$item->customer->customer_code})" : ($item->vendor ?: 'N/A'),
                    'customer_id' => $item->customer_id,
                    'customer_url' => $customerUrl,
                    'source_url' => $sourceUrl,
                    'source_label' => $sourceLabel,
                    'method' => $item->payment_method,
                    'reference' => $item->reference ?: ($item->customer ? $item->customer->customer_code : '—'),
                    'description' => $item->description ?: 'Operating Revenue',
                    'debit' => 0.00,
                    'credit' => (float) $item->amount,
                    'created_by' => $item->creator?->name ?? 'System',
                    'raw_date' => $item->transaction_date->timestamp,
                    'created_timestamp' => $item->created_at ? $item->created_at->timestamp : $item->transaction_date->timestamp,
                ]);
            }
        }

        // Expense entries
        if (in_array($type, ['all', 'expense'])) {
            $expenseQuery = FinancialTransaction::expense()
                ->with(['category', 'creator'])
                ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()]);

            if ($method) {
                $expenseQuery->where('payment_method', $method);
            }

            if ($search) {
                $expenseQuery->where(function ($q) use ($search) {
                    $q->where('transaction_number', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('category', function ($cq) use ($search) {
                            $cq->where('name', 'like', "%{$search}%");
                        });
                });
            }

            foreach ($expenseQuery->get() as $item) {
                $sourceUrl = $canViewFinance
                    ? route('admin.expense.index', ['search' => $item->transaction_number])
                    : null;

                $transactions->push([
                    'id' => 'EXP-'.$item->id,
                    'record_id' => $item->id,
                    'date' => $item->transaction_date->format('Y-m-d'),
                    'transaction_number' => $item->transaction_number,
                    'type' => 'expense',
                    'category' => $item->category?->name ?? 'Operating Expense',
                    'party' => $item->vendor ?: 'Vendor / Payee',
                    'customer_id' => null,
                    'customer_url' => null,
                    'source_url' => $sourceUrl,
                    'source_label' => 'Expense',
                    'method' => $item->payment_method,
                    'reference' => $item->reference ?: '—',
                    'description' => $item->description ?: 'Operational Expense',
                    'debit' => (float) $item->amount,
                    'credit' => 0.00,
                    'created_by' => $item->creator?->name ?? 'System',
                    'raw_date' => $item->transaction_date->timestamp,
                    'created_timestamp' => $item->created_at ? $item->created_at->timestamp : $item->transaction_date->timestamp,
                ]);
            }
        }

        // Fund Transfers
        if (in_array($type, ['all', 'transfer'])) {
            $transferQuery = FundTransfer::with(['creator'])
                ->whereBetween('transfer_date', [$startDate->toDateString(), $endDate->toDateString()]);

            if ($method) {
                $transferQuery->where(function ($q) use ($method) {
                    $q->where('from_account', $method)->orWhere('to_account', $method);
                });
            }

            if ($search) {
                $transferQuery->where(function ($q) use ($search) {
                    $q->where('transfer_number', 'like', "%{$search}%")
                        ->orWhere('reference_no', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhere('from_account', 'like', "%{$search}%")
                        ->orWhere('to_account', 'like', "%{$search}%");
                });
            }

            foreach ($transferQuery->get() as $item) {
                $sourceUrl = $canViewFinance
                    ? route('admin.finance.transfers.index', ['search' => $item->transfer_number])
                    : null;

                if ($method) {
                    $isOut = ($item->from_account === $method);
                    $transactions->push([
                        'id' => 'TRF-'.$item->id,
                        'record_id' => $item->id,
                        'date' => $item->transfer_date->format('Y-m-d'),
                        'transaction_number' => $item->transfer_number,
                        'type' => 'transfer',
                        'category' => 'Internal Transfer',
                        'party' => $isOut ? "To: {$item->to_account}" : "From: {$item->from_account}",
                        'customer_id' => null,
                        'customer_url' => null,
                        'source_url' => $sourceUrl,
                        'source_label' => 'Transfer',
                        'method' => "{$item->from_account} → {$item->to_account}",
                        'reference' => $item->reference_no ?: '—',
                        'description' => $item->notes ?: "Transfer between internal accounts ({$item->from_account} to {$item->to_account})",
                        'debit' => $isOut ? (float) $item->amount : 0.00,
                        'credit' => $isOut ? 0.00 : (float) $item->amount,
                        'created_by' => $item->creator?->name ?? 'System',
                        'raw_date' => $item->transfer_date->timestamp,
                        'created_timestamp' => $item->created_at ? $item->created_at->timestamp : $item->transfer_date->timestamp,
                    ]);
                } else {
                    // Global view: internal movement
                    $transactions->push([
                        'id' => 'TRF-'.$item->id,
                        'record_id' => $item->id,
                        'date' => $item->transfer_date->format('Y-m-d'),
                        'transaction_number' => $item->transfer_number,
                        'type' => 'transfer',
                        'category' => 'Internal Transfer',
                        'party' => "{$item->from_account} → {$item->to_account}",
                        'customer_id' => null,
                        'customer_url' => null,
                        'source_url' => $sourceUrl,
                        'source_label' => 'Transfer',
                        'method' => 'Transfer',
                        'reference' => $item->reference_no ?: '—',
                        'description' => $item->notes ?: "Transfer from {$item->from_account} to {$item->to_account}",
                        'debit' => 0.00,
                        'credit' => 0.00,
                        'created_by' => $item->creator?->name ?? 'System',
                        'raw_date' => $item->transfer_date->timestamp,
                        'created_timestamp' => $item->created_at ? $item->created_at->timestamp : $item->transfer_date->timestamp,
                    ]);
                }
            }
        }

        // Sort chronologically ascending to calculate running balance deterministically
        $sorted = $transactions->sort(function ($a, $b) {
            if ($a['raw_date'] === $b['raw_date']) {
                if ($a['created_timestamp'] === $b['created_timestamp']) {
                    return strcmp($a['id'], $b['id']);
                }

                return $a['created_timestamp'] <=> $b['created_timestamp'];
            }

            return $a['raw_date'] <=> $b['raw_date'];
        })->values();

        $runningBalance = $openingBalance;
        $totalDebit = 0.00;
        $totalCredit = 0.00;

        $computedTransactions = $sorted->map(function ($item) use (&$runningBalance, &$totalDebit, &$totalCredit) {
            $totalDebit += $item['debit'];
            $totalCredit += $item['credit'];
            $runningBalance = round($runningBalance + $item['credit'] - $item['debit'], 2);
            $item['balance'] = $runningBalance;

            return $item;
        });

        $closingBalance = $runningBalance;

        return [
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'method' => $method,
            'type' => $type,
            'search' => $search,
            'perPage' => $perPage,
            'openingBalance' => $openingBalance,
            'totalDebit' => round($totalDebit, 2),
            'totalCredit' => round($totalCredit, 2),
            'closingBalance' => $closingBalance,
            'transactions' => $computedTransactions->reverse()->values(), // show newest first in table
            'rawChronological' => $computedTransactions,
        ];
    }

    /**
     * Display Account Statement view.
     */
    public function index(Request $request): View
    {
        $this->authorizeFinanceView();

        $data = $this->getStatementData($request);

        // Paginate in-memory collection preserving query parameters
        $page = (int) $request->get('page', 1);
        $perPage = $data['perPage'];
        $items = $data['transactions']->forPage($page, $perPage);
        $paginated = new LengthAwarePaginator(
            $items,
            $data['transactions']->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $supportedAccounts = FundTransfer::supportedAccounts();
        $dbMethods = FinancialTransaction::distinct()->pluck('payment_method')->filter()->all();
        foreach ($dbMethods as $dbm) {
            $key = strtolower($dbm);
            if (! isset($supportedAccounts[$key])) {
                $supportedAccounts[$key] = ucwords(str_replace('_', ' ', $dbm));
            }
        }

        return view('admin.finance.statements', array_merge($data, [
            'paginatedTransactions' => $paginated,
            'supportedAccounts' => $supportedAccounts,
        ]));
    }

    /**
     * Stream CSV export of account statement.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorizeFinanceView();

        $data = $this->getStatementData($request);
        $filename = 'account_statement_'.date('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Rongdhonu.net Financial Account Statement']);
            fputcsv($handle, ['Period:', $data['startDate'].' to '.$data['endDate']]);
            fputcsv($handle, ['Account / Channel:', $data['method'] ? strtoupper($data['method']) : 'All Accounts']);
            fputcsv($handle, ['Transaction Type:', ucwords(str_replace('_', ' ', $data['type']))]);
            if (! empty($data['search'])) {
                fputcsv($handle, ['Search Filter:', $data['search']]);
            }
            fputcsv($handle, ['Opening Balance:', number_format($data['openingBalance'], 2, '.', '')]);
            fputcsv($handle, ['Total Credit (Inflow):', number_format($data['totalCredit'], 2, '.', '')]);
            fputcsv($handle, ['Total Debit (Outflow):', number_format($data['totalDebit'], 2, '.', '')]);
            fputcsv($handle, ['Closing Balance:', number_format($data['closingBalance'], 2, '.', '')]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Date',
                'Transaction #',
                'Type',
                'Category',
                'Party / Customer',
                'Channel',
                'Reference',
                'Description',
                'Debit (৳)',
                'Credit (৳)',
                'Running Balance (৳)',
                'Recorded By',
            ]);

            foreach ($data['rawChronological'] as $tx) {
                fputcsv($handle, [
                    $tx['date'],
                    $tx['transaction_number'],
                    strtoupper($tx['type']),
                    $tx['category'],
                    $tx['party'],
                    $tx['method'],
                    $tx['reference'],
                    $tx['description'],
                    $tx['debit'] > 0 ? number_format($tx['debit'], 2, '.', '') : '0.00',
                    $tx['credit'] > 0 ? number_format($tx['credit'], 2, '.', '') : '0.00',
                    number_format($tx['balance'], 2, '.', ''),
                    $tx['created_by'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Print statement view.
     */
    public function print(Request $request): View
    {
        $this->authorizeFinanceView();

        $data = $this->getStatementData($request);

        return view('admin.finance.statements_print', $data);
    }
}
