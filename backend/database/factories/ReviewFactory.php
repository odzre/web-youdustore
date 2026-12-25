<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Faker\Factory as FakerFactory;

class ReviewFactory extends Factory
{
    protected $fakerInstance;

    public function __construct(...$args)
    {
        parent::__construct(...$args);
        $this->fakerInstance = FakerFactory::create('id_ID');
    }

    public function definition(): array
    {
        $faker = $this->fakerInstance;

        return [
            'order_id'     => 'NPTTRX' . now()->format('dmyHis') . rand(100, 999),
            'user_id'      => null,
            'whatsapp'     => '08' . $faker->numberBetween(1000000000, 9999999999),

            // ⛔ diisi oleh Seeder
            'product_name' => null,
            'product'      => null,
            'rating'       => null,
            'comment'      => null,

            'created_at'   => $faker->dateTimeBetween('-30 days', 'now'),
            'updated_at'   => now(),
        ];
    }
}
