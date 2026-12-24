<?php

use App\Enums\BookStatus;
use App\Models\Library\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create(['organization_id' => 1]);
    $this->actingAs($this->user)->from(route('library.books.index'));
});

test('the list shows my organization only and escapes titles', function (): void {
    Book::factory()->create(['title' => '<b>Mine</b>']);
    Book::factory()->create(['title' => 'Theirs', 'organization_id' => 2]);

    $this->get(route('library.books.index'))->assertOk()->assertSee('<b>Mine</b>')->assertDontSee('Theirs');
});

test('the add and edit pages open', function (): void {
    $this->get(route('library.books.create'))->assertOk();
    $this->get(route('library.books.edit', Book::factory()->create(['title' => 'Refactoring'])))->assertOk()->assertSee('Refactoring');
});

test('a book is added for the signed-in user', function (): void {
    $this->post(route('library.books.store'), ['title' => 'Refactoring', 'code' => 'R-1', 'organization_id' => 2, 'status' => 'lost'])
        ->assertRedirectToRoute('library.books.index')->assertSessionHas('success', __('library.created'));

    $this->assertDatabaseHas('books', ['code' => 'R-1', 'organization_id' => 1, 'created_by' => $this->user->id, 'status' => 'available']);
});

test('invalid input is refused', function (array $input, string $field): void {
    Book::factory()->create(['code' => 'TAKEN']);

    $this->post(route('library.books.store'), $input)->assertSessionHasErrors($field);

    $this->assertDatabaseCount('books', 1);
})->with([
    'no title'   => [['code' => 'A'], 'title'],
    'long title' => [['title' => str_repeat('a', 151), 'code' => 'A'], 'title'],
    'taken code' => [['title' => 'Copy', 'code' => 'TAKEN'], 'code'],
]);

test('a book keeps its own code when it is updated', function (): void {
    $book = Book::factory()->create(['code' => 'KEEP']);

    $this->put(route('library.books.update', $book), ['title' => 'New title', 'code' => 'KEEP'])->assertSessionHasNoErrors();

    expect($book->refresh()->title)->toBe('New title');
});

test('a book of another organization is not found', function (): void {
    $this->get(route('library.books.edit', Book::factory()->create(['organization_id' => 2])))->assertNotFound();
});

test('only the person who added a book deletes it', function (): void {
    $mine = Book::factory()->create(['created_by' => $this->user->id]);
    $other = Book::factory()->create();

    $this->delete(route('library.books.destroy', $mine))->assertSessionHas('success');
    $this->delete(route('library.books.destroy', $other))->assertForbidden();

    $this->assertModelMissing($mine)->assertModelExists($other);
});

test('a borrowed book is not deleted', function (): void {
    $book = Book::factory()->borrowed()->create(['created_by' => $this->user->id]);

    $this->delete(route('library.books.destroy', $book))->assertRedirect()->assertSessionHas('warning', __('library.refused.borrowed'));

    $this->assertModelExists($book);
});

test('a book is lent and taken back', function (): void {
    $book = Book::factory()->create();

    $this->post(route('library.books.loan.store', $book), ['borrower' => 'Sara'])->assertSessionHas('success', __('library.lent'));
    expect($book->refresh()->status)->toBe(BookStatus::Borrowed);

    $this->delete(route('library.books.loan.destroy', $book))->assertSessionHas('success', __('library.returned'));
    expect($book->refresh()->status)->toBe(BookStatus::Available)
        ->and($book->loans()->whereNull('returned_at')->exists())->toBeFalse();
});

test('extra spaces in the borrower name are not stored', function (): void {
    $book = Book::factory()->create();

    $book->lendTo('  Sara   Ali ');

    expect($book->loans()->sole()->borrower)->toBe('Sara Ali');
});
