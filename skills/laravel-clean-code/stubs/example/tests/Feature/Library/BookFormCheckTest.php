<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs(User::factory()->create(['organization_id' => 1])));

test('a check of valid input saves nothing', function (): void {
    $this->withPrecognition()->postJson(route('library.books.store'), ['title' => 'Refactoring', 'code' => 'R-1'])->assertSuccessfulPrecognition();

    $this->assertDatabaseCount('books', 0);
});

test('a check of invalid input lists the errors', function (): void {
    $this->withPrecognition()->postJson(route('library.books.store'), ['code' => 'R-1'])->assertUnprocessable()->assertJsonValidationErrorFor('title');
});
