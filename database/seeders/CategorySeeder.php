<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Gothic', 'Romance', 'Adventure', 'Drama', 'Classic', 'Poetry',
            'Mystery', 'Horror', 'Coming-of-Age', "Children's Fiction",
            'Fantasy', 'Fairy Tale', 'Sci-Fi', 'Psychological Fiction',
            'Short Stories', 'Politics & Strategy', 'Philosophy', 'Science',
        ];
        foreach ($categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
