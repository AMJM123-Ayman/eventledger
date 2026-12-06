<?php

namespace App\Http\Requests;

use App\Enums\VatTreatment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveInvoiceRequest extends FormRequest
{
    private const AMOUNT = ['regex:/^\d{1,10}(\.\d{1,2})?$/'];

    public function authorize(): bool
    {
        return $this->user()->can('manage-finance');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'lines' => collect($this->input('lines', []))
                ->filter(fn ($line) => filled($line['description'] ?? null) || filled($line['unit_price'] ?? null))
                ->values()
                ->all(),
        ]);
    }

    public function rules(): array
    {
        return [
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_trn' => ['nullable', 'digits:15'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.service_id' => ['nullable', 'integer', 'exists:services,id'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.revenue_category' => ['nullable', 'string', 'max:60'],
            'lines.*.quantity' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/', 'not_in:0,0.0,0.00'],
            'lines.*.unit_price' => ['required', ...self::AMOUNT],
            'lines.*.discount' => ['nullable', ...self::AMOUNT],
            'lines.*.vat_treatment' => ['required', Rule::enum(VatTreatment::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'lines.required' => 'Add at least one line.',
            'lines.*.unit_price.regex' => 'Prices take up to two decimal places.',
            'lines.*.discount.regex' => 'Discounts take up to two decimal places.',
            'lines.*.quantity.regex' => 'Quantity takes up to two decimal places.',
        ];
    }
}
