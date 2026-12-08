<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Miss Teacher',
            'email' => 'teacher@example.com',
        ]);

        $pandas = $user->classrooms()->create(['name' => 'Pandas', 'emoji' => '🐼', 'colour' => 'pink']);
        $pandas->pupils()->createMany(
            collect(['Amelia', 'Oliver', 'Isla', 'Noah', 'Ava', 'George', 'Lily', 'Freddie'])
                ->map(fn ($name) => ['name' => $name])->all()
        );
    }
}
