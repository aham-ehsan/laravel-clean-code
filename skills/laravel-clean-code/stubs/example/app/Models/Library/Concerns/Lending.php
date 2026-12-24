<?php

namespace App\Models\Library\Concerns;

use App\Enums\BookStatus;
use Illuminate\Support\Facades\DB;

trait Lending
{
    public function isBorrowed(): bool
    {
        return $this->status === BookStatus::Borrowed;
    }

    public function lendTo(string $borrower): void
    {
        DB::transaction(function () use ($borrower): void {
            $this->lockRow();
            $this->refuseIf($this->status === BookStatus::Available ? null : __('library.refused.not_available'), 'not_available');

            $this->loans()->create(['borrower' => $borrower]);
            $this->moveTo(BookStatus::Borrowed);
        });
    }

    public function takeBack(): void
    {
        DB::transaction(function (): void {
            $this->lockRow();
            $this->refuseIf($this->isBorrowed() ? null : __('library.refused.not_borrowed'), 'not_borrowed');

            $this->loans()->whereNull('returned_at')->update(['returned_at' => now()]);
            $this->moveTo(BookStatus::Available);
        });
    }

    private function lockRow(): void
    {
        $this->setRawAttributes(static::query()->lockForUpdate()->findOrFail($this->getKey())->getAttributes(), sync: true);
    }

    private function moveTo(BookStatus $status): void
    {
        $this->forceFill(['status' => $status])->save();
    }
}
