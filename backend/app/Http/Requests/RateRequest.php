<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RateRequest extends FormRequest
{
    /**
     * Разрешает выполнение запроса.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила валидации данных для оценки жилья.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'address' => ['required', 'string', 'max:500'],
            'work_address' => ['nullable', 'string', 'max:500'],
            'study_address' => ['nullable', 'string', 'max:500'],
            'has_children' => ['sometimes', 'boolean'],
            'has_pets' => ['sometimes', 'boolean'],
            'has_car' => ['sometimes', 'boolean'],
        ];
    }
}
