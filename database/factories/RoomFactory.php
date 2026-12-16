<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Room> */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => 'Ruang '.fake()->unique()->bothify('??-###'),
            'lokasi' => 'Gedung '.fake()->randomElement(['A', 'B', 'C']).' Lantai '.fake()->numberBetween(1, 3),
            'kapasitas' => 30,
            'fasilitas' => 'Proyektor, AC, Papan tulis',
            'is_active' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
