<?php

use App\Listeners\StartOrganizationSession;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

test('signing in puts the organization in the session', function (): void {
    auth()->login(User::factory()->create(['organization_id' => 7]));

    expect(session('organization_id'))->toBe(7);
});

test('the listener is registered once', function (): void {
    expect(collect(Event::getRawListeners()[Login::class])->filter(fn (mixed $listener) => str(is_string($listener) ? $listener : '')->startsWith(StartOrganizationSession::class)))->toHaveCount(1);
});
