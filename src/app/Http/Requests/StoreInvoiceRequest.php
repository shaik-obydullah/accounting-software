<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Models\Setting;
use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::CREATE_INVOICES);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'date' => $this->input('date') ?: now()->toDateString(),
            'currency' => $this->input('currency') ?: Setting::currencyCode(),
            'fx_rate' => $this->input('fx_rate') ?: 1,
            'channel' => $this->input('channel') ?: 'direct',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:50', Rule::unique('invoices', 'number')],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
            'channel' => ['required', 'string', 'max:50'],
            'currency' => ['required', 'string', 'size:3'],
            'fx_rate' => ['required', 'numeric', 'gt:0'],
            'external_id' => [
                'nullable', 'string', 'max:100',
                Rule::unique('invoices', 'external_id')->where(fn ($query) => $query->where('channel', $this->input('channel'))),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'action' => ['required', Rule::in(['draft', 'post'])],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'lines.*.account_id' => [
                'required', 'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query->where('is_active', true)->where('type', Account::TYPE_INCOME)),
            ],
        ];
    }
}
