<?php

namespace App\Http\Requests\Library;

use App\Models\Library\Book;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:' . Book::TITLE_MAX],
            'code'  => ['required', 'string', 'max:30', $this->uniqueCode()],
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => __('library.invalid.code_taken'),
        ];
    }

    private function uniqueCode(): object
    {
        return Rule::unique('books', 'code')->where('organization_id', $this->user()->organization_id)->ignore($this->route('book'));
    }
}
