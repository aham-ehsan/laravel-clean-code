<?php

use App\Exceptions\ActionFailed;
use App\Exceptions\ActionRefused;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;

function answerWith(Closure $action): void
{
    Route::middleware('api')->get('api/_answer', $action);
}

test('a success answer holds only what it was given', function (Closure $answer, int $status, array $json): void {
    answerWith($answer);

    $this->getJson('api/_answer')->assertStatus($status)->assertExactJson($json);
})->with([
    'nothing' => [fn () => response()->api(), 200, ['success' => true]],
    'values'  => [fn () => response()->api(['count' => 3]), 200, ['success' => true, 'data' => ['count' => 3]]],
    'empty'   => [fn () => response()->api([]), 200, ['success' => true, 'data' => []]],
    'extra'   => [fn () => response()->api(['id' => 1], ['message' => 'Queued'], 202), 202, ['success' => true, 'data' => ['id' => 1], 'message' => 'Queued']],
]);

test('a failure answer without a message leaves the key out', function (): void {
    answerWith(fn () => response()->apiError('step_changed', status: 409));

    $this->getJson('api/_answer')->assertConflict()->assertExactJson(['success' => false, 'error' => 'step_changed']);
});

test('a refusal is not logged', function (): void {
    Exceptions::fake();
    answerWith(fn () => throw new ActionRefused('Already returned', 'already_returned'));

    $this->getJson('api/_answer')->assertUnprocessable();

    Exceptions::assertNotReported(ActionRefused::class);
});

test('a failure is logged with its cause and answered with a safe sentence', function (): void {
    Exceptions::fake();
    answerWith(fn () => throw new ActionFailed('The message was not sent.', new RuntimeException('smtp secret'), 'delivery_failed', 502));

    $this->getJson('api/_answer')->assertStatus(502)
        ->assertExactJson(['success' => false, 'error' => 'delivery_failed', 'message' => 'The message was not sent.']);

    Exceptions::assertReported(fn (ActionFailed $e) => $e->getPrevious()->getMessage() === 'smtp secret');
});
