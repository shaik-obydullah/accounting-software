<?php

namespace App\Http\Requests;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::CREATE_JOURNALS);
    }

    protected function prepareForValidation(): void
    {
        $lines = collect($this->input('lines', []))
            ->map(fn ($line) => [
                'account_id' => $line['account_id'] ?? null,
                'debit' => ($line['debit'] ?? '') === '' ? 0 : $line['debit'],
                'credit' => ($line['credit'] ?? '') === '' ? 0 : $line['credit'],
                'description' => $line['description'] ?? null,
                'cost_centre' => $line['cost_centre'] ?? null,
            ])
            ->all();

        $this->merge([
            'date' => $this->input('date') ?: now()->toDateString(),
            'action' => $this->input('action') ?: 'post',
            'lines' => $lines,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'description' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:50'],
            'action' => ['required', Rule::in(['draft', 'post'])],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where(fn ($query) => $query->where('is_active', true))],
            'lines.*.debit' => ['required', 'numeric', 'min:0'],
            'lines.*.credit' => ['required', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.cost_centre' => ['nullable', 'string', 'max:100'],
        ];
    }
}
