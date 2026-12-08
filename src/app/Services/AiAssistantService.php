<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiAssistantService
{
    public function __construct(private readonly ReportService $reports) {}

    /**
     * Ask the local Ollama model a question about the books.
     *
     * @return array{answer: string, model: string}
     */
    public function ask(string $question): array
    {
        $question = trim($question);
        if ($question === '') {
            throw new RuntimeException('Please enter a question.');
        }

        $snapshot = $this->snapshot();
        $quick = $this->quickReply($question, $snapshot);
        if ($quick !== null) {
            return [
                'answer' => $quick,
                'model' => (string) config('ai.ollama_model'),
            ];
        }

        $baseUrl = rtrim((string) config('ai.ollama_base_url'), '/');
        $model = (string) config('ai.ollama_model');
        $timeout = (int) config('ai.timeout', 60);

        $context = $this->formatSnapshot($snapshot);
        $system = 'You are an accounting assistant. Use only the snapshot. Be brief and factual. Do not invent numbers.';

        $prompt = "Snapshot:\n{$context}\n\nQuestion: {$question}\nAnswer in 1-3 short sentences:";

        $response = Http::baseUrl($baseUrl)
            ->timeout($timeout)
            ->acceptJson()
            ->post('/api/chat', [
                'model' => $model,
                'stream' => false,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'options' => [
                    'temperature' => 0.1,
                    'num_predict' => 140,
                ],
            ]);

        if (! $response->successful()) {
            $message = $response->json('error') ?: $response->body();
            throw new RuntimeException('AI service error: '.trim((string) $message));
        }

        $answer = trim((string) data_get($response->json(), 'message.content', ''));
        $answer = $this->cleanAnswer($answer, $question);

        if ($answer === '' || $this->looksBad($answer)) {
            $answer = $this->fallbackSummary($snapshot);
        }

        return [
            'answer' => $answer,
            'model' => $model,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function quickReply(string $question, array $snapshot): ?string
    {
        $q = strtolower(trim(preg_replace('/\s+/', ' ', $question) ?? $question));
        $greetings = ['hi', 'hello', 'hey', 'yo', 'salam', 'assalamualaikum', 'good morning', 'good afternoon', 'good evening'];

        if (in_array($q, $greetings, true)) {
            return "Hi! I can help with your accounting data. Try asking: \"What is my net profit this month?\", \"How many invoices are outstanding?\", or \"Summarize my cash position.\"";
        }

        if (in_array($q, ['thanks', 'thank you', 'thx', 'ok', 'okay'], true)) {
            return "You're welcome. If you need anything else about your books, just ask.";
        }

        $asksSummary = str_contains($q, 'summary') || str_contains($q, 'overview') || str_contains($q, 'snapshot') || str_contains($q, 'how are my books');
        $asksProfit = str_contains($q, 'profit') || str_contains($q, 'loss');
        $asksRevenue = str_contains($q, 'revenue') || str_contains($q, 'sales');
        $asksExpense = str_contains($q, 'expense');
        $asksCash = str_contains($q, 'cash') || str_contains($q, 'bank balance');
        $asksInvoice = str_contains($q, 'invoice') || str_contains($q, 'outstanding') || str_contains($q, 'unpaid');

        if ($asksSummary) {
            return $this->fallbackSummary($snapshot);
        }

        $parts = [];
        if ($asksRevenue) {
            $parts[] = "Revenue (MTD): {$snapshot['revenue']}.";
        }
        if ($asksExpense) {
            $parts[] = "Operating expenses (MTD): {$snapshot['expenses']}.";
        }
        if ($asksProfit) {
            $parts[] = "Net profit (MTD): {$snapshot['netProfit']}.";
        }
        if ($asksCash) {
            $parts[] = "Cash & bank balance: {$snapshot['cashBalance']}.";
        }
        if ($asksInvoice) {
            $parts[] = "Invoices: {$snapshot['invoiceCount']} total ({$snapshot['draftInvoiceCount']} draft, {$snapshot['postedInvoiceCount']} posted, {$snapshot['paidInvoiceCount']} paid). Outstanding posted total: {$snapshot['outstanding']}.";
        }

        if ($parts !== []) {
            return "For {$snapshot['from']} to {$snapshot['to']}:\n- ".implode("\n- ", $parts);
        }

        return null;
    }

    private function cleanAnswer(string $answer, string $question): string
    {
        if ($answer === '') {
            return '';
        }

        // Small models sometimes echo the prompt; strip common echoed prefixes.
        $answer = preg_replace('/^.*?\bAnswer\s*:\s*/is', '', $answer) ?? $answer;
        $answer = preg_replace('/^.*?\bUser question\s*:\s*.*$/im', '', $answer) ?? $answer;
        $answer = preg_replace('/^.*?\bAccounting snapshot provided\s*:.*$/im', '', $answer) ?? $answer;
        $answer = trim($answer);

        // Remove common markdown formatting the small model may emit.
        $answer = str_replace('**', '', $answer);
        $answer = str_replace('```', '', $answer);
        $answer = preg_replace('/^#{1,6}\s+/m', '', $answer) ?? $answer;
        $answer = preg_replace('/`([^`]+)`/', '$1', $answer) ?? $answer;

        // If the model echoed the question as the answer, ignore it.
        if (strtolower(trim($answer)) === strtolower(trim($question))) {
            return '';
        }

        // If the answer is just a copy of snapshot lines, provide a fallback.
        if (str_contains($answer, 'Period 20') && str_contains($answer, 'Revenue:') && mb_strlen($answer) > 300) {
            return '';
        }

        return trim($answer);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function looksBad(string $answer): bool
    {
        $lower = strtolower($answer);
        $badMarkers = ['pd.dataframe', 'import ', 'datetime.date', '```', 'def ', 'print(', 'traceback'];
        foreach ($badMarkers as $marker) {
            if (str_contains($lower, $marker)) {
                return true;
            }
        }

        // Repetitive / mostly symbols.
        $letters = preg_match_all('/[a-zA-Z]/', $answer);
        return $letters < 10 && mb_strlen($answer) > 40;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function fallbackSummary(array $snapshot): string
    {
        return implode("\n", [
            "Here's your accounting snapshot ({$snapshot['from']} to {$snapshot['to']}):",
            "- Revenue (MTD): {$snapshot['revenue']}",
            "- Operating expenses (MTD): {$snapshot['expenses']}",
            "- Net profit (MTD): {$snapshot['netProfit']}",
            "- Cash & bank balance: {$snapshot['cashBalance']}",
            "- Outstanding posted invoices: {$snapshot['outstanding']}",
            "- Invoices: {$snapshot['invoiceCount']} total ({$snapshot['draftInvoiceCount']} draft, {$snapshot['postedInvoiceCount']} posted, {$snapshot['paidInvoiceCount']} paid)",
            "- Posted journal entries: {$snapshot['journalCount']}",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(): array
    {
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();

        $income = $this->reports->incomeStatement($from, $to);
        $cash = $this->reports->cashFlow($from, $to);

        $recentInvoices = Invoice::query()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['number', 'customer_name', 'date', 'status', 'gross', 'currency']);

        return [
            'from' => $from,
            'to' => $to,
            'revenue' => $income[Account::GROUP_REVENUE]['total'] ?? '0.00',
            'expenses' => $income[Account::GROUP_OPERATING_EXPENSES]['total'] ?? '0.00',
            'netProfit' => $this->reports->netProfit($from, $to),
            'cashBalance' => $cash['closing'] ?? '0.00',
            'outstanding' => number_format((float) Invoice::query()->where('status', Invoice::STATUS_POSTED)->sum('gross'), 2, '.', ''),
            'invoiceCount' => Invoice::query()->count(),
            'postedInvoiceCount' => Invoice::query()->where('status', Invoice::STATUS_POSTED)->count(),
            'paidInvoiceCount' => Invoice::query()->where('status', Invoice::STATUS_PAID)->count(),
            'draftInvoiceCount' => Invoice::query()->where('status', Invoice::STATUS_DRAFT)->count(),
            'journalCount' => JournalEntry::query()->posted()->count(),
            'recentInvoices' => $recentInvoices,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function formatSnapshot(array $snapshot): string
    {
        $invoiceLines = $snapshot['recentInvoices']->map(function (Invoice $invoice): string {
            return "- {$invoice->number} | {$invoice->customer_name} | {$invoice->date?->toDateString()} | {$invoice->status} | {$invoice->currency} {$invoice->gross}";
        })->implode("\n");

        return implode("\n", [
            "Period (month to date): {$snapshot['from']} to {$snapshot['to']}",
            "Revenue (MTD): {$snapshot['revenue']}",
            "Operating expenses (MTD): {$snapshot['expenses']}",
            "Net profit (MTD): {$snapshot['netProfit']}",
            "Cash & bank balance: {$snapshot['cashBalance']}",
            "Outstanding posted invoices total: {$snapshot['outstanding']}",
            "Invoices: {$snapshot['invoiceCount']} total ({$snapshot['draftInvoiceCount']} draft, {$snapshot['postedInvoiceCount']} posted, {$snapshot['paidInvoiceCount']} paid)",
            "Posted journal entries: {$snapshot['journalCount']}",
            "Recent invoices:",
            $invoiceLines !== '' ? $invoiceLines : '- none',
        ]);
    }
}
