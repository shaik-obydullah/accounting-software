<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Models\BankTransaction;
use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBankTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::MANAGE_BANK);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'date' => $this->input('date') ?: now()->toDateString(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bank_account_id' => ['required', 'integer', Rule::exists('bank_accounts', 'id')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'direction' => ['required', Rule::in([BankTransaction::DIRECTION_RECEIPT, BankTransaction::DIRECTION_PAYMENT])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'contra_account_id' => [
                'required', 'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query->where('is_active', true)
                    ->whereIn('type', [Account::TYPE_ASSET, Account::TYPE_LIABILITY, Account::TYPE_EQUITY, Account::TYPE_INCOME, Account::TYPE_EXPENSE])),
            ],
            'reference' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:500'],
        ];
    }
}
