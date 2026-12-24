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
    'fields'   => [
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
