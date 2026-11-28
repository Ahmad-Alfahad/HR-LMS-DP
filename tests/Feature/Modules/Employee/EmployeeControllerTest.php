<?php

namespace Tests\Feature\Modules\Employee;

use App\Modules\Identity\Models\User;
use App\Modules\Employee\Models\Employee;
use App\Modules\Organization\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $authenticatedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authenticatedUser = User::factory()->create();

        Sanctum::actingAs($this->authenticatedUser);
    }

    /**
     * Generate valid employee data.
     */
    private function employeePayload(array $overrides = []): array
    {
        return array_merge([
            'company_id' => Company::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
            'employee_number' => 'EMP-' . fake()->unique()->numerify('#####'),
            'first_name' => fake()->firstName(),
            'middle_name' => fake()->optional()->firstName(),
            'last_name' => fake()->lastName(),
            'date_of_birth' => '1995-05-15',
        ], $overrides);
    }

    public function test_it_returns_paginated_employees(): void
    {
        Employee::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/employees');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'employee_number',
                        'first_name',
                        'last_name',
                        'full_name',
                        'company',
                        'user',
                    ],
                ],
                'links',
                'meta',
            ]);
    }

    public function test_it_returns_a_single_employee(): void
    {
        $employee = Employee::factory()->create();

        $response = $this->getJson(
            "/api/v1/employees/{$employee->id}"
        );

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $employee->id)
            ->assertJsonPath(
                'data.employee_number',
                $employee->employee_number
            );
    }

    public function test_it_returns_404_for_nonexistent_employee(): void
    {
        $response = $this->getJson('/api/v1/employees/999999');

        $response->assertNotFound();
    }

    public function test_it_creates_an_employee(): void
    {
        $payload = $this->employeePayload();

        $response = $this->postJson('/api/v1/employees', $payload);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'data.employee_number',
                $payload['employee_number']
            );

        $this->assertDatabaseHas('employees', [
            'company_id' => $payload['company_id'],
            'user_id' => $payload['user_id'],
            'employee_number' => $payload['employee_number'],
        ]);
    }

    public function test_it_rejects_duplicate_user_assignment(): void
    {
        $employee = Employee::factory()->create();

        $payload = $this->employeePayload([
            'user_id' => $employee->user_id,
        ]);

        $response = $this->postJson('/api/v1/employees', $payload);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');
    }

    public function test_it_rejects_duplicate_employee_number_within_company(): void
    {
        $employee = Employee::factory()->create();

        $payload = $this->employeePayload([
            'company_id' => $employee->company_id,
            'employee_number' => $employee->employee_number,
        ]);

        $response = $this->postJson('/api/v1/employees', $payload);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('employee_number');
    }

    public function test_it_allows_same_employee_number_in_different_companies(): void
    {
        $employee = Employee::factory()->create();

        $payload = $this->employeePayload([
            'employee_number' => $employee->employee_number,
        ]);

        $response = $this->postJson('/api/v1/employees', $payload);

        $response->assertCreated();

        $this->assertDatabaseHas('employees', [
            'company_id' => $payload['company_id'],
            'employee_number' => $employee->employee_number,
        ]);
    }

    public function test_it_updates_employee_personal_information(): void
    {
        $employee = Employee::factory()->create();

        $response = $this->putJson(
            "/api/v1/employees/{$employee->id}",
            [
                'first_name' => 'Updated',
                'last_name' => 'Employee',
            ]
        );

        $response
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Updated')
            ->assertJsonPath('data.last_name', 'Employee');

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'first_name' => 'Updated',
            'last_name' => 'Employee',
        ]);
    }

    public function test_it_does_not_allow_changing_company_or_user(): void
    {
        $employee = Employee::factory()->create();

        $originalCompanyId = $employee->company_id;
        $originalUserId = $employee->user_id;

        $newCompany = Company::factory()->create();
        $newUser = User::factory()->create();

        $response = $this->putJson(
            "/api/v1/employees/{$employee->id}",
            [
                'company_id' => $newCompany->id,
                'user_id' => $newUser->id,
                'first_name' => 'Updated',
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'company_id' => $originalCompanyId,
            'user_id' => $originalUserId,
            'first_name' => 'Updated',
        ]);
    }

    public function test_it_rejects_unauthenticated_requests(): void
    {
        Auth::forgetGuards();

        $response = $this->getJson('/api/v1/employees');

        $response->assertUnauthorized();
    }
}
