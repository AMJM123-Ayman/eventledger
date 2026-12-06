<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-finance');
    }

    public function rules(): array
    {
        return [
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'supplier' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:255'],
            'spent_on' => ['required', 'date', 'before_or_equal:today'],
            'net_amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'not_in:0,0.0,0.00'],
            'vat_amount' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
        ];
    }
}
