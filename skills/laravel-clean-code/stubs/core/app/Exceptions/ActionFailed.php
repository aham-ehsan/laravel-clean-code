<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class ActionFailed extends Exception
{
    public function __construct(
        string $message,
        Throwable $previous,
        public readonly string $error = 'internal_error',
        public readonly int $status = 500,
    ) {
        parent::__construct($message, previous: $previous);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        return match (true) {
            $request->is('api/*')   => response()->apiError($this->error, $this->getMessage(), $this->status),
            $request->expectsJson() => response()->json(['message' => $this->getMessage()], $this->status),
            default                 => back()->withInput($request->except(ActionRefused::HIDDEN_INPUT))->with('warning', $this->getMessage()),
        };
    }
}
