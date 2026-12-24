<?php

namespace App\Models\Library;

use App\Models\Concerns\StoredFile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['path', 'name', 'size'])]
class BookFile extends Model
{
    use StoredFile;

    const EXTENSIONS = ['pdf', 'png', 'jpg'];

    const MAX_SIZE = '5mb';

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
