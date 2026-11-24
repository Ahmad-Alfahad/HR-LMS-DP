<?php

namespace Database\Factories;

use App\Modules\Organization\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'code' => fake()->unique()->bothify('COMP-#####'),
            'registration_number' => fake()->optional()->numerify('##########'),
            'status' => 'active',
        ];
    }
}