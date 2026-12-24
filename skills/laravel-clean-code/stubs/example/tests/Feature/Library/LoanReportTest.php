<?php

use App\Models\Library\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-03-15 10:00:00');
    $this->actingAs(User::factory()->create(['organization_id' => 1]));
    $this->book = Book::factory()->create();
});

test('the report counts this month in my organization only', function (): void {
    $this->book->loans()->create(['borrower' => 'Sara']);
    $this->book->loans()->create(['borrower' => 'Omar'])->forceFill(['returned_at' => now()])->save();
    $this->book->loans()->create(['borrower' => 'Early'])->forceFill(['created_at' => '2026-02-28 23:00:00'])->save();
    Book::factory()->create(['organization_id' => 2])->loans()->create(['borrower' => 'Theirs']);

    $this->get(route('library.reports.loans'))->assertOk()
        ->assertViewHas('summary', ['total' => 2, 'open' => 1, 'returned' => 1])
        ->assertSee('Sara')->assertDontSee('Early')->assertDontSee('Theirs');

    $this->get(route('library.reports.loans', ['open_only' => 1]))->assertSee('Sara')->assertDontSee('Omar');
});

test('a period that ends before it starts is refused', function (): void {
    $this->get(route('library.reports.loans', ['from' => '2026-03-10', 'to' => '2026-03-01']))->assertSessionHasErrors('to');
});

test('the export disarms formulas', function (): void {
    $this->book->loans()->create(['borrower' => '=HYPERLINK("x")']);

    $content = $this->get(route('library.reports.loans.export'))->assertDownload('loans-20260315-100000.csv')->streamedContent();

    expect($content)->toStartWith("\u{FEFF}")->toContain('Clean Code')->toContain("'=HYPERLINK");
});
