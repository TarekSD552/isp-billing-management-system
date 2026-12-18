<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FundTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FundTransferController extends Controller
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

        abort(403, 'Unauthorized access to internal fund transfers.');
    }

    /**
     * Authorize finance management permission.
     */
    protected function authorizeFinanceManage(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('finance.manage'))) {
            return;
        }

        abort(403, 'Unauthorized access to record fund transfers.');
    }

    /**
     * Display a listing of fund transfers.
     */
    public function index(Request $request): View
    {
        $this->authorizeFinanceView();

        $query = FundTransfer::with(['creator'])->orderByDesc('transfer_date')->orderByDesc('id');

        // Filters
        if ($request->filled('from_account')) {
            $query->where('from_account', $request->from_account);
        }

        if ($request->filled('to_account')) {
            $query->where('to_account', $request->to_account);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('transfer_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('transfer_date', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $totalTransferredFiltered = (float) (clone $query)->sum('amount');
        $transfers = $query->paginate(20)->withQueryString();

        $supportedAccounts = FundTransfer::supportedAccounts();

        // Metrics for transfers
        $todayTransferTotal = (float) FundTransfer::whereDate('transfer_date', today())->sum('amount');
        $monthTransferTotal = (float) FundTransfer::whereMonth('transfer_date', now()->month)
            ->whereYear('transfer_date', now()->year)
            ->sum('amount');

        return view('admin.finance.transfers.index', compact(
            'transfers',
            'supportedAccounts',
            'todayTransferTotal',
            'monthTransferTotal',
            'totalTransferredFiltered'
        ));
    }

    /**
     * Store a newly created fund transfer.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeFinanceManage();

        $validAccounts = array_keys(FundTransfer::supportedAccounts());

        $validated = $request->validate([
            'from_account' => ['required', 'string', 'in:'.implode(',', $validAccounts)],
            'to_account' => ['required', 'string', 'in:'.implode(',', $validAccounts), 'different:from_account'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transfer_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
        ], [
            'to_account.different' => 'The destination account must be different from the source account.',
            'amount.min' => 'Transfer amount must be a positive number greater than 0.00.',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('transfers/attachments', 'public');
        }

        $transfer = DB::transaction(function () use ($validated, $attachmentPath) {
            $transfer = FundTransfer::create([
                'transfer_number' => FundTransfer::generateTransferNumber(),
                'from_account' => $validated['from_account'],
                'to_account' => $validated['to_account'],
                'amount' => $validated['amount'],
                'transfer_date' => $validated['transfer_date'],
                'reference_no' => $validated['reference_no'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'attachment_path' => $attachmentPath,
                'created_by' => auth()->id(),
            ]);

            AuditLog::log(
                'create_fund_transfer',
                'FundTransfer',
                $transfer->id,
                null,
                [
                    'transfer_number' => $transfer->transfer_number,
                    'from_account' => $transfer->from_account,
                    'to_account' => $transfer->to_account,
                    'amount' => $transfer->amount,
                ],
                "Transferred ৳{$transfer->amount} from {$transfer->from_account} to {$transfer->to_account} (Ref: #{$transfer->transfer_number})",
                auth()->id()
            );

            return $transfer;
        });

        return back()->with('success', "Fund transfer #{$transfer->transfer_number} of ৳".number_format($transfer->amount, 2).' recorded successfully.');
    }

    /**
     * Download or view transfer attachment.
     */
    public function attachment(FundTransfer $transfer)
    {
        $this->authorizeFinanceView();

        if (! $transfer->attachment_path || ! Storage::disk('public')->exists($transfer->attachment_path)) {
            abort(404, 'Attachment file not found.');
        }

        return response()->file(Storage::disk('public')->path($transfer->attachment_path));
    }
}
