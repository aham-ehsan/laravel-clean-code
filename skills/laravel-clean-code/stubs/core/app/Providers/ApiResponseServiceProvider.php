<?php

namespace App\Providers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Support\ServiceProvider;

class ApiResponseServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        ResponseFactory::macro('api', function (mixed $data = null, array $extra = [], int $status = 200): JsonResponse {
            return $this->json(['success' => true] + ($data === null ? [] : ['data' => $data]) + $extra, $status);
        });

        ResponseFactory::macro('apiError', function (string $error, ?string $message = null, int $status = 422, array $extra = []): JsonResponse {
            return $this->json(['success' => false, 'error' => $error] + ($message === null ? [] : ['message' => $message]) + $extra, $status);
        });
    }
}
