<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClassroomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => ucfirst(fake()->word()),
            'emoji' => fake()->randomElement(Classroom::EMOJIS),
            'colour' => fake()->randomElement(Classroom::COLOURS),
        ];
    }
}
