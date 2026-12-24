<?php

use App\Exceptions\ActionRefused;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

function apiRoute(Closure $action): void
{
    Route::middleware('api')->any('api/_errors', $action);
}

test('a refusal carries its own code, field and message', function (): void {
    apiRoute(fn () => throw new ActionRefused('Already returned', 'already_returned', 'book'));

    $this->getJson('api/_errors')->assertStatus(422)
        ->assertExactJson(['success' => false, 'error' => 'already_returned', 'message' => 'Already returned', 'field' => 'book']);
});

test('invalid input names the first field and lists every error', function (): void {
    apiRoute(fn (Request $request) => $request->validate(['title' => 'required', 'code' => 'required']));

    $this->postJson('api/_errors')->assertStatus(422)
        ->assertJsonPath('error', 'validation_failed')
        ->assertJsonPath('field', 'title')
        ->assertJsonStructure(['message', 'errors' => ['title', 'code']]);
});

test('an abort keeps its message and headers', function (): void {
    apiRoute(fn () => abort(429, 'Wait a minute', ['Retry-After' => 60]));

    $this->getJson('api/_errors')->assertStatus(429)->assertHeader('Retry-After', 60)
        ->assertExactJson(['success' => false, 'error' => 'too_many_attempts', 'message' => 'Wait a minute']);
});

test('a ready response passes through abort untouched', function (): void {
    apiRoute(fn () => abort(response()->apiError('locked_out', 'Locked', 429, ['minutes' => 5])));

    $this->getJson('api/_errors')->assertStatus(429)->assertJsonPath('error', 'locked_out')->assertJsonPath('minutes', 5);
});

test('a missing record does not reveal its class', function (): void {
    apiRoute(fn () => throw (new ModelNotFoundException())->setModel(User::class, [999]));

    $this->getJson('api/_errors')->assertNotFound()
        ->assertExactJson(['success' => false, 'error' => 'not_found', 'message' => __('api.errors.not_found')]);
});

test('an unknown address and a wrong method use the same envelope', function (): void {
    Route::middleware('api')->get('api/_only-get', fn () => response()->api());

    $this->getJson('api/_nothing')->assertNotFound()->assertJsonPath('message', __('api.errors.not_found'));
    $this->postJson('api/_only-get')->assertStatus(405)->assertJsonPath('error', 'method_not_allowed');
});

test('a server error hides its details even in debug mode', function (): void {
    config(['app.debug' => true]);
    apiRoute(fn () => throw new RuntimeException('SQLSTATE secret'));

    $this->getJson('api/_errors')->assertStatus(500)
        ->assertExactJson(['success' => false, 'error' => 'internal_error', 'message' => __('api.errors.internal_error')]);
});

test('a web page keeps the default error rendering', function (): void {
    Route::middleware('web')->get('_web-errors', fn () => abort(404, 'No page'));

    $this->get('_web-errors')->assertNotFound()->assertHeader('Content-Type', 'text/html; charset=utf-8');
});
