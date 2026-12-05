<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreJournalRequest;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\AuditLogger;
use App\Services\JournalPostingService;
use App\Services\ReversalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JournalEntryController extends Controller
{
    public function __construct(
        private readonly JournalPostingService $posting,
        private readonly ReversalService $reversals,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        $journals = JournalEntry::query()
            ->with(['creator', 'lines'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('kind'), fn ($query) => $query->where('kind', $request->string('kind')))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('journal-entries.index', ['journals' => $journals]);
    }

    public function create(): View
    {
        return view('journal-entries.create', [
            'accounts' => Account::query()->active()->orderBy('code')->get(),
        ]);
    }

    public function store(StoreJournalRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($data['action'] === 'draft') {
            $journal = DB::transaction(function () use ($data) {
                $journal = JournalEntry::create([
                    'date' => $data['date'],
                    'description' => $data['description'],
                    'reference' => $data['reference'] ?? null,
                    'kind' => JournalEntry::KIND_POSTING,
                    'status' => JournalEntry::STATUS_DRAFT,
                    'created_by' => auth()->id(),
                ]);

                foreach ($data['lines'] as $line) {
                    $journal->lines()->create([
                        'account_id' => $line['account_id'],
                        'debit' => number_format((float) $line['debit'], 2, '.', ''),
                        'credit' => number_format((float) $line['credit'], 2, '.', ''),
                        'description' => $line['description'] ?? null,
                        'cost_centre' => $line['cost_centre'] ?? null,
                    ]);
                }

                $this->audit->record('journal.drafted', $journal, null, ['date' => $data['date']]);

                return $journal;
            }, 3);

            return redirect()
                ->route('journal-entries.show', $journal)
                ->with('status', 'journal-drafted');
        }

        $journal = $this->posting->post($data);

        return redirect()
            ->route('journal-entries.show', $journal)
            ->with('status', 'journal-posted');
    }

    public function show(JournalEntry $journalEntry): View
    {
        $journalEntry->load(['lines.account', 'creator', 'approver', 'reverses', 'reversedBy', 'source']);

        return view('journal-entries.show', ['journal' => $journalEntry]);
    }

    public function post(JournalEntry $journalEntry): RedirectResponse
    {
        $this->posting->postDraft($journalEntry);

        return redirect()
            ->route('journal-entries.show', $journalEntry)
            ->with('status', 'journal-posted');
    }

    public function reverse(JournalEntry $journalEntry): RedirectResponse
    {
        $reversal = $this->reversals->reverse($journalEntry);

        return redirect()
            ->route('journal-entries.show', $reversal)
            ->with('status', 'journal-reversed');
    }
}
