<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToOrganization
{
    protected static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', fn (Builder $query) => $query->where($query->qualifyColumn('organization_id'), auth()->user()?->organization_id));

        static::creating(function (Model $row): void {
            $row->organization_id ??= auth()->user()?->organization_id;
            $row->created_by ??= auth()->id();
        });
    }
}
