<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Setting;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices) {}

    public function index(Request $request): View
    {
        $invoices = Invoice::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->where(fn ($query) => $query
                    ->where('number', 'like', $search)
                    ->orWhere('customer_name', 'like', $search));
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $outstanding = Invoice::query()
            ->whereIn('status', [Invoice::STATUS_POSTED])
            ->sum('gross');

        return view('invoices.index', [
            'invoices' => $invoices,
            'outstanding' => number_format((float) $outstanding, 2, '.', ''),
        ]);
    }

    public function create(): View
    {
        return view('invoices.create', [
            'incomeAccounts' => Account::query()
                ->active()
                ->where('type', Account::TYPE_INCOME)
                ->orderBy('code')
                ->get(),
            'nextNumber' => Setting::invoiceNumberPrefix().str_pad((string) (Invoice::query()->count() + 1), 4, '0', STR_PAD_LEFT),
            'defaultCurrency' => Setting::currencyCode(),
            'defaultTaxRate' => Setting::taxRegistered() ? Setting::defaultTaxRate() : '0.00',
            'defaultPaymentTerms' => Setting::defaultPaymentTerms(),
            'taxLabel' => Setting::taxLabel(),
        ]);
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $invoice = $this->invoices->create($request->validated(), $request->string('action') === 'post');

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', $invoice->isPosted() ? 'invoice-posted' : 'invoice-drafted');
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['lines.account', 'journalEntry.lines.account']);

        return view('invoices.show', ['invoice' => $invoice]);
    }

    public function post(Invoice $invoice): RedirectResponse
    {
        $this->invoices->post($invoice);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'invoice-posted');
    }

    public function void(Invoice $invoice): RedirectResponse
    {
        $this->invoices->void($invoice);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'invoice-voided');
    }

    public function markPaid(Invoice $invoice): RedirectResponse
    {
        $this->invoices->markPaid($invoice);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'invoice-paid');
    }
}
