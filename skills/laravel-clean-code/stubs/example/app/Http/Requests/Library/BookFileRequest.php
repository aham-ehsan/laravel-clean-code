<?php

namespace App\Http\Requests\Library;

use App\Models\Library\BookFile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class BookFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', File::types(BookFile::EXTENSIONS)->max(BookFile::MAX_SIZE)],
        ];
    }
}
