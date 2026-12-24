<?php

use App\Models\Library\Book;
use App\Models\Library\BookFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake();
    $this->user = User::factory()->create(['organization_id' => 1]);
    $this->actingAs($this->user);
    $this->book = Book::factory()->create(['created_by' => $this->user->id]);
});

function storedBookFile(Book $book, string $name = 'summary.pdf', string $content = '%PDF-1.4'): BookFile
{
    return $book->files()->create(BookFile::stored(UploadedFile::fake()->createWithContent($name, $content), 'books'));
}

test('a file is added and listed', function (): void {
    $this->post(route('library.books.files.store', $this->book), ['file' => UploadedFile::fake()->image('cover.jpg')])
        ->assertRedirectToRoute('library.books.edit', $this->book);

    Storage::assertExists($this->book->files()->sole()->path);
    $this->get(route('library.books.edit', $this->book))->assertSee('cover.jpg');
});

test('a file type outside the list is refused', function (): void {
    $this->post(route('library.books.files.store', $this->book), ['file' => UploadedFile::fake()->createWithContent('page.html', '<script></script>')])
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('book_files', 0);
});

test('a pdf opens in the browser and other content is downloaded', function (): void {
    $this->get(route('library.books.files.show', [$this->book, storedBookFile($this->book)]))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename=summary.pdf');

    $this->get(route('library.books.files.show', [$this->book, storedBookFile($this->book, 'page.html', '<html><script></script></html>')]))
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('Content-Disposition', 'attachment; filename=page.html')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('a file is not opened under another book', function (): void {
    $this->get(route('library.books.files.show', [Book::factory()->create(), storedBookFile($this->book)]))->assertNotFound();
});

test('deleting a book deletes its files, and a refused delete keeps them', function (): void {
    $file = storedBookFile($this->book);
    $borrowed = Book::factory()->borrowed()->create(['created_by' => $this->user->id]);
    $kept = storedBookFile($borrowed);

    $this->delete(route('library.books.destroy', $this->book))->assertSessionHas('success');
    $this->delete(route('library.books.destroy', $borrowed))->assertSessionHas('warning');

    Storage::assertMissing($file->path)->assertExists($kept->path);
});

test('deleting the row deletes the file', function (): void {
    $file = storedBookFile($this->book);

    $this->delete(route('library.books.files.destroy', [$this->book, $file]))->assertSessionHas('success');

    $this->assertModelMissing($file);
    Storage::assertMissing($file->path);
});
