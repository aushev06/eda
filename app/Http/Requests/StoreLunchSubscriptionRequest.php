<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLunchSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'distinct', Rule::in(array_keys(config('lunch.weekdays')))],
            'slot' => ['required', Rule::in(array_keys(config('lunch.slots')))],
            'portions' => ['required', 'integer', 'min:1', 'max:20'],
            'street' => ['required', 'string', 'max:255'],
            'apartment' => ['nullable', 'string', 'max:32'],
            'entrance' => ['nullable', 'string', 'max:32'],
            'floor' => ['nullable', 'string', 'max:32'],
            'intercom' => ['nullable', 'string', 'max:32'],
            'instructions' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Укажите имя.',
            'weekdays.required' => 'Выберите хотя бы один день.',
            'slot.required' => 'Выберите время доставки.',
            'street.required' => 'Укажите улицу и дом.',
        ];
    }
}
