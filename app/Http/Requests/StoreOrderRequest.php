<?php

namespace App\Http\Requests;

use App\Enums\HotelApproval;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public const EMIRATES = ['Dubai', 'Sharjah', 'Abu Dhabi', 'Ajman', 'Ras Al Khaimah', 'Fujairah', 'Umm Al Quwain'];

    public const EVENT_TYPES = ['Hotel room', 'Romantic setup', 'Birthday', 'Private villa', 'Condolence majlis', 'Wedding', 'Corporate'];

    public function authorize(): bool
    {
        return $this->user()->can('create', Order::class);
    }

    protected function prepareForValidation(): void
    {
        // Rows left empty in the form are not mistakes, just unused.
        $this->merge([
            'items' => collect($this->input('items', []))
                ->filter(fn ($row) => filled($row['service_id'] ?? null))
                ->values()
                ->all(),
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{7,30}$/'],
            'event_type' => ['required', Rule::in(self::EVENT_TYPES)],
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'setup_time' => ['nullable', 'date_format:H:i'],
            'emirate' => ['required', Rule::in(self::EMIRATES)],
            'venue' => ['required', 'string', 'max:160'],
            'maps_url' => ['nullable', 'url:https', 'max:500'],
            'hotel_approval' => ['required', Rule::enum(HotelApproval::class)],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return ['items.required' => 'Add at least one service to the order.'];
    }
}
