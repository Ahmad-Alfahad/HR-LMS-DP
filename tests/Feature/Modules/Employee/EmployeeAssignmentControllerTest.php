<?php

namespace Tests\Feature\Modules\Employee;

use App\Modules\Identity\Models\User;
use App\Modules\Employee\Models\Employee;
use App\Modules\Employee\Models\EmployeeAssignment;
use App\Modules\Organization\Models\Company;
use App\Modules\Organization\Models\OrganizationalPosition;
use App\Modules\Organization\Models\OrganizationalUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeAssignmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createEmployeeContext(): array
    {
        $company = Company::factory()->create([
            'status' => 'active',
        ]);

        $user = User::factory()->create();

        $employee = Employee::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'employee_number' => 'EMP-001',
            'first_name' => 'Ahmed',
            'last_name' => 'Ali',
        ]);

        $unit = OrganizationalUnit::create([
            'company_id' => $company->id,
            'parent_id' => null,
            'name' => 'Human Resources',
            'code' => 'HR-001',
            'type' => 'department',
            'status' => 'active',
            'start_date' => '2026-01-01',
            'end_date' => null,
        ]);

        $position = OrganizationalPosition::create([
            'organizational_unit_id' => $unit->id,
            'title' => 'HR Manager',
            'code' => 'HR-MGR',
            'status' => 'active',
        ]);

        return compact(
            'company',
            'user',
            'employee',
            'unit',
            'position'
        );
    }

    private function authenticate(User $user): void
    {
        Sanctum::actingAs($user);
    }

    public function test_it_creates_employee_assignment(): void
    {
        $context = $this->createEmployeeContext();

        $this->authenticate($context['user']);

        $response = $this->postJson(
            "/api/v1/employees/{$context['employee']->id}/assignments",
            [
                'organizational_unit_id' => $context['unit']->id,
                'organizational_position_id' => $context['position']->id,
                'start_date' => '2026-11-01',
            ]
        );

        $response->assertCreated();

        $this->assertDatabaseHas('employee_assignments', [
            'company_id' => $context['company']->id,
            'employee_id' => $context['employee']->id,
            'organizational_unit_id' => $context['unit']->id,
            'organizational_position_id' => $context['position']->id,
            'start_date' => '2026-11-01',
            'end_date' => null,
        ]);
    }

    public function test_it_creates_employee_assignment_without_position(): void
    {
        $context = $this->createEmployeeContext();

        $this->authenticate($context['user']);

        $response = $this->postJson(
            "/api/v1/employees/{$context['employee']->id}/assignments",
            [
                'organizational_unit_id' => $context['unit']->id,
                'start_date' => '2026-11-01',
            ]
        );

        $response->assertCreated();

        $this->assertDatabaseHas('employee_assignments', [
            'employee_id' => $context['employee']->id,
            'organizational_unit_id' => $context['unit']->id,
            'organizational_position_id' => null,
            'start_date' => '2026-11-01',
        ]);
    }

    public function test_it_rejects_unauthenticated_requests(): void
    {
        $context = $this->createEmployeeContext();

        $response = $this->postJson(
            "/api/v1/employees/{$context['employee']->id}/assignments",
            [
                'organizational_unit_id' => $context['unit']->id,
                'start_date' => '2026-11-01',
            ]
        );

        $response->assertUnauthorized();
    }

    public function test_it_rejects_assigning_employee_to_unit_from_another_company(): void
    {
        $context = $this->createEmployeeContext();

        $anotherCompany = Company::factory()->create([
            'status' => 'active',
        ]);

        $anotherUnit = OrganizationalUnit::create([
            'company_id' => $anotherCompany->id,
            'parent_id' => null,
            'name' => 'Finance',
            'code' => 'FIN-001',
            'type' => 'department',
            'status' => 'active',
            'start_date' => '2026-01-01',
        ]);

        $this->authenticate($context['user']);

        $response = $this->postJson(
            "/api/v1/employees/{$context['employee']->id}/assignments",
            [
                'organizational_unit_id' => $anotherUnit->id,
                'start_date' => '2026-11-01',
            ]
        );
        $response->dump();
        $response->assertUnprocessable();

        $this->assertDatabaseMissing('employee_assignments', [
            'employee_id' => $context['employee']->id,
            'organizational_unit_id' => $anotherUnit->id,
        ]);
    }

    public function test_it_rejects_position_from_another_unit(): void
    {
        $context = $this->createEmployeeContext();

        $anotherUnit = OrganizationalUnit::create([
            'company_id' => $context['company']->id,
            'parent_id' => null,
            'name' => 'Finance',
            'code' => 'FIN-001',
            'type' => 'department',
            'status' => 'active',
            'start_date' => '2026-01-01',
        ]);

        $anotherPosition = OrganizationalPosition::create([
            'organizational_unit_id' => $anotherUnit->id,
            'title' => 'Financial Manager',
            'code' => 'FIN-MGR',
            'status' => 'active',
        ]);

        $this->authenticate($context['user']);

        $response = $this->postJson(
            "/api/v1/employees/{$context['employee']->id}/assignments",
            [
                'organizational_unit_id' => $context['unit']->id,
                'organizational_position_id' => $anotherPosition->id,
                'start_date' => '2026-11-01',
            ]
        );
        $response->dump();
        $response->assertUnprocessable();

        $this->assertDatabaseMissing('employee_assignments', [
            'employee_id' => $context['employee']->id,
            'organizational_position_id' => $anotherPosition->id,
        ]);
    }

    public function test_it_rejects_assignment_to_inactive_unit(): void
    {
        $context = $this->createEmployeeContext();

        $context['unit']->update([
            'status' => 'inactive',
        ]);

        $this->authenticate($context['user']);

        $response = $this->postJson(
            "/api/v1/employees/{$context['employee']->id}/assignments",
            [
                'organizational_unit_id' => $context['unit']->id,
                'start_date' => '2026-11-01',
            ]
        );

        $response->assertUnprocessable();

        $this->assertDatabaseMissing('employee_assignments', [
            'employee_id' => $context['employee']->id,
            'organizational_unit_id' => $context['unit']->id,
        ]);
    }

    public function test_it_returns_conflict_when_employee_has_an_existing_assignment(): void
    {
        $context = $this->createEmployeeContext();

        $this->authenticate($context['user']);

        // Create the first assignment.
        $this->postJson(
            "/api/v1/employees/{$context['employee']->id}/assignments",
            [
                'organizational_unit_id' => $context['unit']->id,
                'start_date' => '2026-11-01',
            ]
        )->assertCreated();

        // Attempt to create an overlapping assignment.
        $response = $this->postJson(
            "/api/v1/employees/{$context['employee']->id}/assignments",
            [
                'organizational_unit_id' => $context['unit']->id,
                'start_date' => '2026-11-15',
            ]
        );

        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'message' => __('employee.assignment.employee_overlap'),
                'data' => null,
                'meta' => null,
                'errors' => null,
            ]);

        $this->assertDatabaseCount('employee_assignments', 1);
    }

    public function test_it_returns_validation_error_for_invalid_assignment_data(): void
    {
        $context = $this->createEmployeeContext();

        $this->authenticate($context['user']);

        $response = $this->postJson(
            "/api/v1/employees/{$context['employee']->id}/assignments",
            []
        );

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'data' => null,
                'meta' => null,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'meta',
                'errors' => [
                    'organizational_unit_id',
                    'start_date',
                ],
            ]);

        $this->assertDatabaseCount('employee_assignments', 0);
    }
}
