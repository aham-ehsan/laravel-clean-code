<?php

use App\Models\Library\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create(['organization_id' => 1]);
    $this->actingAs($this->user);
});

test('the owner is told when someone else lends the book', function (): void {
    $book = Book::factory()->create();

    $book->lendTo('Sara');

    $data = $book->owner->notifications()->sole()->data;
    expect(__($data['text'], $data['params']))->toBe(__('library.notifications.lent', ['title' => 'Clean Code', 'borrower' => 'Sara']));
});

test('no one is told about their own action or a refused one', function (): void {
    Notification::fake();

    Book::factory()->create(['created_by' => $this->user->id])->lendTo('Sara');
    rescue(fn () => Book::factory()->borrowed()->create()->lendTo('Sara'), report: false);

    Notification::assertNothingSent();
});

test('a failed notification does not undo the loan', function (): void {
    $book = Book::factory()->create();
    Notification::shouldReceive('send')->andThrow(new RuntimeException('Mail server down'));

    $book->lendTo('Sara');

    expect($book->refresh()->isBorrowed())->toBeTrue();
});
