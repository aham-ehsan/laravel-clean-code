<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActionRefused extends Exception implements ShouldntReport
{
    const HIDDEN_INPUT = ['password', 'password_confirmation', 'current_password'];

    public function __construct(
        string $message,
        public readonly string $error = 'rejected',
        public readonly ?string $field = null,
        public readonly int $status = 422,
    ) {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        return match (true) {
            $request->is('api/*')   => response()->apiError($this->error, $this->getMessage(), $this->status, $this->field === null ? [] : ['field' => $this->field]),
            $request->expectsJson() => response()->json(['message' => $this->getMessage()], $this->status),
            default                 => back()->withInput($request->except(self::HIDDEN_INPUT))->with('warning', $this->getMessage()),
        };
    }
}
