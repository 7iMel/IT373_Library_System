<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(function (Book $book) {
            BookCopy::create([
                'book_id' => $book->id,
                'barcode' => 'BC-'.Str::upper(Str::random(10)),
                'status' => 'available',
            ]);
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    // database/factories/BookFactory.php - it starts EMPTY
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'isbn' => fake()->isbn13(),
            'publisher' => fake()->company(),
            'synopsis' => fake()->paragraph(),
            'year' => fake()->numberBetween(1900, 2026),
            'category_id' => Category::inRandomOrder()->value('id'),
        ];
    }
}
