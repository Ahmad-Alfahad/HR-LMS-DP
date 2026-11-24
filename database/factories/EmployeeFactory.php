<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Employee\Models\Employee;
use App\Modules\Organization\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'company_id' => CompanyFactory::new(),
            'user_id' => User::factory(),

            'employee_number' => fake()->unique()->bothify('EMP-#####'),

            'first_name' => fake()->firstName(),
            'middle_name' => fake()->optional()->firstName(),
            'last_name' => fake()->lastName(),

            'date_of_birth' => fake()->dateTimeBetween('-60 years', '-20 years')
                ->format('Y-m-d'),
        ];
    }
}