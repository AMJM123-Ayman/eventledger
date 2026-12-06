<?php

namespace App\Http\Requests;

use App\Enums\Team;
use App\Enums\VatTreatment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-catalog');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'revenue_category' => ['required', 'string', 'max:60'],
            'unit_price' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'vat_treatment' => ['required', Rule::enum(VatTreatment::class)],
            'task_team' => ['nullable', Rule::enum(Team::class), 'required_with:task_title'],
            'task_title' => ['nullable', 'string', 'max:160', 'required_with:task_team'],
            'is_active' => ['boolean'],
        ];
    }
}
