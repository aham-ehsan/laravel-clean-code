<?php

namespace App\Http\Requests\Library;

use Illuminate\Foundation\Http\FormRequest;

class LoanReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'from' => $this->query('from') ?: today()->startOfMonth()->toDateString(),
            'to'   => $this->query('to') ?: today()->toDateString(),
        ]);
    }

    public function rules(): array
    {
        return [
            'from'      => ['required', 'date_format:Y-m-d'],
            'to'        => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'open_only' => ['nullable', 'boolean'],
        ];
    }

    public function filters(): array
    {
        return [
            'from'      => $this->validated('from'),
            'to'        => $this->validated('to'),
            'open_only' => $this->boolean('open_only'),
        ];
    }
}
