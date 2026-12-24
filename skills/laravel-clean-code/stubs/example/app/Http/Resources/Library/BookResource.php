<?php

namespace App\Http\Resources\Library;

use App\Http\Resources\ApiResource;
use Illuminate\Http\Request;

class BookResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'code'         => $this->code,
            'status'       => $this->status->value,
            'status_label' => $this->status->label(),
            'loans_count'  => $this->whenCounted('loans'),
            'created_at'   => $this->created_at->toDateString(),
        ];
    }
}
