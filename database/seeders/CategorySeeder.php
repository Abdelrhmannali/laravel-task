<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        Category::create(['name' => 'تصنيف 1']);
        Category::create(['name' => 'تصنيف 2']);
        Category::create(['name' => 'تصنيف 3']);
    }
}
