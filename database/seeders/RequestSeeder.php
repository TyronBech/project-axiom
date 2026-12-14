<?php

namespace Database\Seeders;

use App\Models\Request;
use Database\Factories\RequestFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RequestSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        RequestFactory::new()->count(10)->create();
    }
}
