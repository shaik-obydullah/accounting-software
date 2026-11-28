<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Models\CashbookTransaction;
use App\Support\Permissions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCashbookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::CREATE_CASHBOOK_TRANSACTIONS);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'date' => $this->input('date') ?: now()->toDateString(),
            'number' => trim((string) $this->input('number')),
            'description' => trim((string) $this->input('description')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'number' => ['required', 'string', 'max:50', Rule::unique('cashbook_transactions', 'number')],
            'direction' => ['required', 'string', Rule::in(CashbookTransaction::DIRECTIONS)],
            'cash_account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(function ($query) {
                    $query->where('type', Account::TYPE_ASSET)->where('is_active', true);
                }),
            ],
            'counter_account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(function ($query) {
                    $query->where('is_active', true);
                }),
                Rule::notIn([$this->input('cash_account_id')]),
            ],
            'amount' => ['required', 'numeric', 'min:0.01', 'decimal:0,2'],
            'description' => ['required', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $direction = $this->input('direction');
            $counterAccount = Account::find($this->input('counter_account_id'));

            if (! $counterAccount) {
                return;
            }

            $allowedTypes = $direction === CashbookTransaction::DIRECTION_RECEIPT
                ? [Account::TYPE_INCOME, Account::TYPE_EQUITY, Account::TYPE_LIABILITY, Account::TYPE_ASSET]
                : [Account::TYPE_EXPENSE, Account::TYPE_LIABILITY, Account::TYPE_EQUITY, Account::TYPE_ASSET];

            if (! in_array($counterAccount->type, $allowedTypes, true)) {
                $validator->errors()->add(
                    'counter_account_id',
                    $direction === CashbookTransaction::DIRECTION_RECEIPT
                        ? __('The selected account cannot be used as the source of a receipt.')
                        : __('The selected account cannot be used as the destination of a payment.'),
                );
            }
        });
    }
}
