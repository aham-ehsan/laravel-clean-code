<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApiResourceCollection extends AnonymousResourceCollection
{
    public function with(Request $request): array
    {
        return ['success' => true];
    }

    public function paginationInformation(Request $request, array $paginated): array
    {
        return [
            'pagination' => [
                'page'        => $paginated['current_page'],
                'per_page'    => $paginated['per_page'],
                'total'       => $paginated['total'],
                'total_pages' => $paginated['total'] ? $paginated['last_page'] : 0,
            ],
        ];
    }
}
