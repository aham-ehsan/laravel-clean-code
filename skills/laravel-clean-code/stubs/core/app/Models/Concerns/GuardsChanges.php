<?php

namespace App\Models\Concerns;

use App\Exceptions\ActionRefused;
use Illuminate\Database\Eloquent\Model;

trait GuardsChanges
{
    protected static function bootGuardsChanges(): void
    {
        static::updating(fn (Model $row) => $row->refuseIf($row->updateBlockedReason()));
        static::deleting(fn (Model $row) => $row->refuseIf($row->deleteBlockedReason()));
    }

    public function updateBlockedReason(): ?string
    {
        return null;
    }

    public function deleteBlockedReason(): ?string
    {
        return null;
    }

    protected function refuseIf(?string $reason, string $error = 'rejected'): void
    {
        throw_if($reason, ActionRefused::class, $reason, $error);
    }
}
