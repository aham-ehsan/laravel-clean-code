<?php

namespace Database\Factories\Library;

use App\Enums\BookStatus;
use App\Models\Library\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;

#[UseModel(Book::class)]
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => 1,
            'created_by'      => User::factory(),
            'title'           => 'Clean Code',
            'code'            => str()->random(12),
        ];
    }

    public function borrowed(): static
    {
        return $this->state(['status' => BookStatus::Borrowed]);
    }
}
