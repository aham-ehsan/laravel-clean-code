<?php

namespace App\Models\Library;

use App\Enums\BookStatus;
use App\Http\Resources\Library\BookResource;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\GuardsChanges;
use App\Models\Library\Concerns\Lending;
use App\Models\User;
use Database\Factories\Library\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'code'])]
#[UseFactory(BookFactory::class)]
#[UseResource(BookResource::class)]
class Book extends Model
{
    use BelongsToOrganization, GuardsChanges, HasFactory, Lending;

    const TITLE_MAX = 150;

    protected $attributes = [
        'status' => BookStatus::Available->value,
    ];

    protected static function booted(): void
    {
        static::deleting(fn (self $book) => $book->files->each->delete());
    }

    protected function casts(): array
    {
        return [
            'status' => BookStatus::class,
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(BookFile::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    #[Scope]
    protected function listing(Builder $query): void
    {
        $query->withCount('loans')->latest('id');
    }

    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $query->when($term, fn (Builder $query, string $term) => $query->whereAny(['title', 'code'], 'like', "%{$term}%"));
    }

    public function isMine(): bool
    {
        return $this->created_by === auth()->id();
    }

    public function deleteBlockedReason(): ?string
    {
        return $this->isBorrowed() ? __('library.refused.borrowed') : null;
    }
}
