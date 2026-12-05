<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::CREATE_EXPENSES);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'date' => $this->input('date') ?: now()->toDateString(),
            'tax' => $this->input('tax') ?: 0,
            'tax_recoverable' => $this->boolean('tax_recoverable'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:50', Rule::unique('expenses', 'reference')],
            'date' => ['required', 'date_format:Y-m-d'],
            'vendor' => ['required', 'string', 'max:255'],
            'category_account_id' => [
                'required', 'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query->where('is_active', true)->where('type', Account::TYPE_EXPENSE)),
            ],
            'payment_account_id' => [
                'required', 'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query->where('is_active', true)
                    ->whereIn('type', [Account::TYPE_ASSET, Account::TYPE_LIABILITY])),
            ],
            'net' => ['required', 'numeric', 'min:0'],
            'tax' => ['required', 'numeric', 'min:0'],
            'gross' => ['required', 'numeric', 'gt:0'],
            'tax_recoverable' => ['boolean'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
