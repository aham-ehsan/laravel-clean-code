<?php

namespace App\Models\Library;

use Illuminate\Database\Eloquent\Collection;

class LoanCollection extends Collection
{
    public function summary(): array
    {
        [$returned, $open] = $this->partition(fn (Loan $loan) => $loan->isReturned());

        return [
            'total'    => $this->count(),
            'open'     => $open->count(),
            'returned' => $returned->count(),
        ];
    }

    public function exportRows(): array
    {
        return $this->map(fn (Loan $loan) => [
            $loan->book->title,
            $loan->borrower,
            $loan->created_at->toDateString(),
            $loan->returned_at?->toDateString() ?? '',
        ])->all();
    }
}
