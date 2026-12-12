<?php

namespace App\Http\Requests;

use App\Models\Account;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChartOfAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(\App\Support\Permissions::MANAGE_CHART_OF_ACCOUNTS);
    }

    protected function prepareForValidation(): void
    {
        $type = $this->input('type');

        if (is_string($type) && in_array($type, Account::TYPES, true)) {
            $this->merge([
                'normal_balance' => $this->filled('normal_balance')
                    ? $this->input('normal_balance')
                    : Account::normalBalanceForType($type),
                'financial_statement_classification' => Account::classificationForType($type),
                'report_group' => $this->filled('report_group')
                    ? $this->input('report_group')
                    : Account::defaultReportGroupForType($type),
            ]);
        }

        $this->merge([
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $type = $this->input('type');
        $reportGroups = is_string($type) ? Account::reportGroupsForType($type) : [];

        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('accounts', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(Account::TYPES)],
            'normal_balance' => ['required', 'string', Rule::in([Account::NORMAL_DEBIT, Account::NORMAL_CREDIT])],
            'report_group' => ['required', 'string', Rule::in($reportGroups)],
            'parent_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')],
            'financial_statement_classification' => ['required', 'string', Rule::in([Account::CLASSIFICATION_BALANCE_SHEET, Account::CLASSIFICATION_INCOME_STATEMENT])],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
