<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(
        private readonly JournalPostingService $posting,
        private readonly ReversalService $reversal,
        private readonly AuditLogger $audit,
        private readonly LedgerAccounts $ledger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, bool $post): Invoice
    {
        $lines = $this->normaliseLines($data['lines'] ?? []);

        if ($lines === []) {
            throw ValidationException::withMessages([
                'lines' => __('An invoice needs at least one line.'),
            ]);
        }

        return DB::transaction(function () use ($data, $lines, $post) {
            $totals = $this->totals($lines);

            $invoice = Invoice::create([
                'number' => $data['number'],
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'date' => $data['date'],
                'due_date' => $data['due_date'] ?? null,
                'status' => Invoice::STATUS_DRAFT,
                'channel' => $data['channel'] ?? 'direct',
                'currency' => $data['currency'] ?? Setting::currencyCode(),
                'fx_rate' => $data['fx_rate'] ?? 1,
                'net' => $totals['net'],
                'tax' => $totals['tax'],
                'gross' => $totals['gross'],
                'external_id' => $data['external_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($lines as $line) {
                $invoice->lines()->create($line);
            }

            $this->audit->record('invoice.created', $invoice, null, $invoice->only([
                'number', 'customer_name', 'date', 'net', 'tax', 'gross',
            ]));

            if ($post) {
                return $this->post($invoice);
            }

            return $invoice->fresh('lines');
        }, 3);
    }

    public function post(Invoice $invoice): Invoice
    {
        if ($invoice->isPosted()) {
            throw ValidationException::withMessages([
                'invoice' => __('This invoice has already been posted.'),
            ]);
        }

        if ($invoice->status === Invoice::STATUS_VOID) {
            throw ValidationException::withMessages([
                'invoice' => __('A void invoice cannot be posted.'),
            ]);
        }

        return DB::transaction(function () use ($invoice) {
            $invoice->load('lines');
            $rate = (string) $invoice->fx_rate;
            $journalLines = [];
            $totalNet = '0.00';
            $totalTax = '0.00';

            foreach ($invoice->lines as $line) {
                $net = $this->functional($line->net, $rate);
                $tax = $this->functional($line->tax, $rate);

                $totalNet = bcadd($totalNet, $net, 2);
                $totalTax = bcadd($totalTax, $tax, 2);

                $journalLines[] = [
                    'account_id' => $line->account_id,
                    'debit' => '0.00',
                    'credit' => $net,
                    'description' => $line->description,
                ];

                if (bccomp($tax, '0.00', 2) === 1) {
                    $journalLines[] = [
                        'account_id' => $this->ledger->outputVat()->id,
                        'debit' => '0.00',
                        'credit' => $tax,
                        'description' => __('Output VAT'),
                    ];
                }
            }

            $gross = bcadd($totalNet, $totalTax, 2);

            array_unshift($journalLines, [
                'account_id' => $this->ledger->receivable()->id,
                'debit' => $gross,
                'credit' => '0.00',
                'description' => __('Invoice :number', ['number' => $invoice->number]),
            ]);

            $journal = $this->posting->post([
                'date' => $invoice->date->toDateString(),
                'description' => __('Sales invoice :number - :customer', [
                    'number' => $invoice->number,
                    'customer' => $invoice->customer_name,
                ]),
                'reference' => $invoice->number,
                'lines' => $journalLines,
            ], $invoice);

            $invoice->update([
                'status' => Invoice::STATUS_POSTED,
                'journal_entry_id' => $journal->id,
                'posted_at' => now(),
            ]);

            $this->audit->record('invoice.posted', $invoice, null, [
                'journal_entry_id' => $journal->id,
                'gross' => $gross,
            ]);

            return $invoice->fresh('lines');
        }, 3);
    }

    public function void(Invoice $invoice): Invoice
    {
        if (! $invoice->isPosted()) {
            $invoice->update(['status' => Invoice::STATUS_VOID]);

            return $invoice;
        }

        if ($invoice->journalEntry) {
            $this->reversal->reverse($invoice->journalEntry);
        }

        $invoice->update(['status' => Invoice::STATUS_VOID]);

        $this->audit->record('invoice.voided', $invoice, null, ['journal_entry_id' => $invoice->journal_entry_id]);

        return $invoice;
    }

    public function markPaid(Invoice $invoice): Invoice
    {
        if (! $invoice->isPosted()) {
            throw ValidationException::withMessages([
                'invoice' => __('Only posted invoices can be marked as paid.'),
            ]);
        }

        $invoice->update(['status' => Invoice::STATUS_PAID, 'paid_at' => now()]);

        $this->audit->record('invoice.paid', $invoice, null, ['paid_at' => $invoice->paid_at?->toIso8601String()]);

        return $invoice;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array<string, mixed>>
     */
    private function normaliseLines(array $lines): array
    {
        $normalised = [];

        foreach ($lines as $index => $line) {
            if (blank($line['description'] ?? null) || blank($line['account_id'] ?? null)) {
                continue;
            }

            $quantity = (string) ($line['quantity'] ?? 1);
            $unitPrice = (string) ($line['unit_price'] ?? 0);
            $taxRate = (string) ($line['tax_rate'] ?? 0);

            $net = number_format((float) bcmul($quantity, $unitPrice, 4), 2, '.', '');
            $tax = number_format((float) bcmul($net, bcdiv($taxRate, '100', 6), 4), 2, '.', '');

            $normalised[] = [
                'description' => $line['description'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'tax_rate' => $taxRate,
                'account_id' => (int) $line['account_id'],
                'net' => $net,
                'tax' => $tax,
                'gross' => bcadd($net, $tax, 2),
            ];
        }

        return $normalised;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array{net: string, tax: string, gross: string}
     */
    private function totals(array $lines): array
    {
        $net = '0.00';
        $tax = '0.00';

        foreach ($lines as $line) {
            $net = bcadd($net, (string) $line['net'], 2);
            $tax = bcadd($tax, (string) $line['tax'], 2);
        }

        return ['net' => $net, 'tax' => $tax, 'gross' => bcadd($net, $tax, 2)];
    }

    private function functional(mixed $amount, string $rate): string
    {
        return number_format((float) bcmul((string) $amount, $rate, 4), 2, '.', '');
    }
}
