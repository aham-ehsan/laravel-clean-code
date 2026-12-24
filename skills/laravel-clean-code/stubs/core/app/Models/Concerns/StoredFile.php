<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait StoredFile
{
    const INLINE_TYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'application/pdf'];

    protected static function bootStoredFile(): void
    {
        static::deleted(fn (Model $row) => DB::afterCommit(fn () => Storage::delete($row->path)));
    }

    public static function stored(UploadedFile $file, string $directory): array
    {
        return [
            'path' => $file->store($directory),
            'name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
        ];
    }

    public function download(): StreamedResponse
    {
        abort_unless(Storage::exists($this->path), 404);

        $type = Storage::mimeType($this->path) ?: '';
        $isInline = in_array($type, self::INLINE_TYPES, true);

        return Storage::response($this->path, $this->name, [
            'Content-Type'           => $isInline ? $type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], $isInline ? 'inline' : 'attachment');
    }
}
