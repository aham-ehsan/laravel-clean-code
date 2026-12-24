<?php

namespace App\Models\Library;

use App\Casts\SquishedText;
use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['borrower'])]
#[CollectedBy(LoanCollection::class)]
class Loan extends Model
{
    protected function casts(): array
    {
        return [
            'borrower'    => SquishedText::class,
            'returned_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    #[Scope]
    protected function report(Builder $query, array $filters): void
    {
        $query->whereHas('book')
            ->with('book')
            ->whereDate('created_at', '>=', $filters['from'])
            ->whereDate('created_at', '<=', $filters['to'])
            ->when($filters['open_only'], fn (Builder $query) => $query->whereNull('returned_at'))
            ->oldest('id');
    }

    public function isReturned(): bool
    {
        return $this->returned_at !== null;
    }
}
