<?php

namespace App\Notifications\Library;

use App\Models\Library\Book;
use Illuminate\Notifications\Notification;

class BookLent extends Notification
{
    public function __construct(private readonly Book $book, private readonly string $borrower)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'text'   => 'library.notifications.lent',
            'params' => ['title' => $this->book->title, 'borrower' => $this->borrower],
            'url'    => route('library.books.edit', $this->book, absolute: false),
        ];
    }
}
