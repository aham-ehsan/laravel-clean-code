<?php

use App\Models\Library\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create(['organization_id' => 1]);
    $this->actingAs($this->user);
});

test('the list is paginated inside the envelope', function (): void {
    $book = Book::factory()->create();
    Book::factory()->create(['organization_id' => 2]);

    $this->getJson(route('api.library.books.index'))->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $book->id)
        ->assertJsonPath('data.0.loans_count', 0)
        ->assertJsonPath('pagination', ['page' => 1, 'per_page' => 15, 'total' => 1, 'total_pages' => 1])
        ->assertJsonMissingPath('links')
        ->assertJsonMissingPath('meta');
});

test('an empty list keeps the envelope', function (): void {
    $this->getJson(route('api.library.books.index'))->assertOk()
        ->assertExactJson(['success' => true, 'data' => [], 'pagination' => ['page' => 1, 'per_page' => 15, 'total' => 0, 'total_pages' => 0]]);
});

test('a book is added and shown', function (): void {
    $this->postJson(route('api.library.books.store'), ['title' => 'Refactoring', 'code' => 'R-1'])->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'available')
        ->assertJsonMissingPath('data.loans_count');

    $this->getJson(route('api.library.books.show', Book::where('code', 'R-1')->sole()))->assertOk()->assertJsonPath('data.title', 'Refactoring');
});

test('a book is updated and deleted', function (): void {
    $book = Book::factory()->create(['created_by' => $this->user->id]);

    $this->putJson(route('api.library.books.update', $book), ['title' => 'New', 'code' => 'N-1'])->assertOk()->assertJsonPath('data.title', 'New');
    $this->deleteJson(route('api.library.books.destroy', $book))->assertOk()->assertExactJson(['success' => true]);

    $this->assertModelMissing($book);
});

test('invalid input is explained by field', function (): void {
    $this->postJson(route('api.library.books.store'), ['code' => 'R-1'])->assertUnprocessable()
        ->assertJsonPath('error', 'validation_failed')->assertJsonPath('field', 'title');
});

test('a refusal has a stable code', function (): void {
    $book = Book::factory()->borrowed()->create();

    $this->postJson(route('api.library.books.loan.store', $book), ['borrower' => 'Sara'])->assertUnprocessable()
        ->assertExactJson(['success' => false, 'error' => 'not_available', 'message' => __('library.refused.not_available')]);

    $this->assertDatabaseCount('loans', 0);
});

test('a book is lent and taken back', function (): void {
    $book = Book::factory()->create();

    $this->postJson(route('api.library.books.loan.store', $book), ['borrower' => 'Sara'])->assertOk()->assertJsonPath('data.status', 'borrowed');
    $this->deleteJson(route('api.library.books.loan.destroy', $book))->assertOk()->assertJsonPath('data.status', 'available');
});

test('another person\'s book is not deleted', function (): void {
    $book = Book::factory()->create();

    $this->deleteJson(route('api.library.books.destroy', $book))->assertForbidden()
        ->assertJsonPath('error', 'forbidden')->assertJsonPath('message', __('library.refused.not_yours'));

    $this->assertModelExists($book);
});

test('a guest is asked to sign in', function (): void {
    auth()->logout();

    $this->getJson(route('api.library.books.index'))->assertUnauthorized()->assertJsonPath('error', 'unauthorized');
});
