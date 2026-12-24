<?php

namespace App\Enums;

enum BookStatus: string
{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Lost = 'lost';

    public function label(): string
    {
        return __("library.statuses.{$this->value}");
    }
}
