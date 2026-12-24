<?php

return [
    'add'      => 'Add a book',
    'save'     => 'Save',
    'empty'    => 'No books yet.',
    'created'  => 'The book was added.',
    'updated'  => 'The book was updated.',
    'deleted'  => 'The book was deleted.',
    'lent'     => 'The book was lent.',
    'returned' => 'The book was returned.',
    'failed'   => 'The form could not be checked. Try again.',
    'files'    => [
        'title'   => 'Files',
        'add'     => 'Add a file',
        'delete'  => 'Delete',
        'added'   => 'The file was added.',
        'deleted' => 'The file was deleted.',
    ],
    'notifications' => [
        'lent' => '“:title” was lent to :borrower.',
    ],
    'report' => [
        'title'     => 'Loans',
        'open_only' => 'Not returned only',
        'show'      => 'Show',
        'export'    => 'Export',
        'summary'   => ':total loans, :open not returned',
        'columns'   => ['Book', 'Borrower', 'Lent on', 'Returned on'],
    ],
    'fields' => [
        'title' => 'Title',
        'code'  => 'Code',
    ],
    'statuses' => [
        'available' => 'Available',
        'borrowed'  => 'Borrowed',
        'lost'      => 'Lost',
    ],
    'invalid' => [
        'code_taken' => 'Another book already has this code.',
    ],
    'refused' => [
        'borrowed'      => 'The book is borrowed. Take it back before deleting it.',
        'not_available' => 'The book is not available for lending.',
        'not_borrowed'  => 'The book is not borrowed.',
        'not_yours'     => 'Only the person who added the book can delete it.',
    ],
];
