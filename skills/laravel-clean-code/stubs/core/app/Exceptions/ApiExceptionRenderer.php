<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ApiExceptionRenderer
{
    const ERRORS = [
        400 => 'bad_request',
        401 => 'unauthorized',
        403 => 'forbidden',
        404 => 'not_found',
        405 => 'method_not_allowed',
        409 => 'conflict',
        422 => 'rejected',
        429 => 'too_many_attempts',
    ];

    const DEFAULT_DENIAL = 'This action is unauthorized.';

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        return match (true) {
            !$request->is('api/*')                => null,
            $e instanceof HttpResponseException   => null,
            $e instanceof ValidationException     => $this->invalid($e),
            $e instanceof AuthenticationException => $this->respond(401),
            $e instanceof HttpExceptionInterface  => $this->respond($e->getStatusCode(), $this->safeMessage($e, $request), $e->getHeaders()),
            default                               => $this->respond(500),
        };
    }

    protected function invalid(ValidationException $e): JsonResponse
    {
        $errors = $e->errors();
        $field = array_key_first($errors);

        return response()->apiError('validation_failed', $errors[$field][0] ?? $e->getMessage(), $e->status, ['field' => $field, 'errors' => $errors]);
    }

    protected function respond(int $status, ?string $message = null, array $headers = []): JsonResponse
    {
        $error = self::ERRORS[$status] ?? ($status >= 500 ? 'internal_error' : 'rejected');

        return response()->apiError($error, $message ?? __("api.errors.{$error}"), $status)->withHeaders($headers);
    }

    protected function safeMessage(HttpExceptionInterface $e, Request $request): ?string
    {
        $message = $e->getMessage();
        $status = $e->getStatusCode();

        return match (true) {
            $message === '', $status >= 500, $status === 405    => null,
            $status === 404 && $request->route() === null       => null,
            $e->getPrevious() instanceof AuthorizationException => $message === self::DEFAULT_DENIAL ? null : $message,
            $e->getPrevious() !== null                          => null,
            default                                             => $message,
        };
    }
}
