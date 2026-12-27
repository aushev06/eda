<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SelectLunchRequest extends FormRequest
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
            'combo_id' => ['nullable', 'integer'],
            'is_skipped' => ['boolean'],
        ];
    }

    public function comboId(): ?int
    {
        return $this->filled('combo_id') ? $this->integer('combo_id') : null;
    }
}
