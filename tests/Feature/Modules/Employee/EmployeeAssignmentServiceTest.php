<?php

namespace Tests\Feature\Modules\Employee;

use App\Modules\Employee\Models\Employee;
use App\Modules\Employee\Services\EmployeeAssignmentService;
use App\Modules\Organization\Models\Company;
use App\Modules\Organization\Models\OrganizationalPosition;
use App\Modules\Organization\Models\OrganizationalUnit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use App\Support\Exceptions\ConflictException;


use Tests\TestCase;

class EmployeeAssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private EmployeeAssignmentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(EmployeeAssignmentService::class);
    }

    /**
     * Create an employee with an active company,
     * organizational unit and position.
     */
    private function createEmployeeContext(): array
    {
        $company = Company::factory()->create();

        $employee = Employee::factory()->create([
            'company_id' => $company->id,
        ]);

        $unit = $this->createUnit($company);

        $position = $this->createPosition($unit);

        return compact('company', 'employee', 'unit', 'position');
    }

    private function createUnit(
        Company $company,
        array $attributes = []
    ): OrganizationalUnit {
        return OrganizationalUnit::query()->create(array_merge([
            'company_id' => $company->id,
            'parent_id' => null,
            'name' => fake()->unique()->words(2, true),
            'code' => fake()->unique()->bothify('UNIT-#####'),
            'type' => 'department',
            'status' => 'active',
            'start_date' => '2026-01-01',
            'end_date' => null,
        ], $attributes));
    }

    private function createPosition(
        OrganizationalUnit $unit,
        array $attributes = []
    ): OrganizationalPosition {
        return OrganizationalPosition::query()->create(array_merge([
            'organizational_unit_id' => $unit->id,
            'title' => fake()->jobTitle(),
            'code' => fake()->unique()->bothify('POS-#####'),
            'description' => null,
            'status' => 'active',
        ], $attributes));
    }

    /*
    |--------------------------------------------------------------------------
    | Assign Tests
    |--------------------------------------------------------------------------
    */

    public function test_it_assigns_employee_successfully(): void
    {
        ['employee' => $employee, 'unit' => $unit, 'position' => $position] =
            $this->createEmployeeContext();

        $assignment = $this->service->assign(
            $employee,
            $unit->id,
            $position->id,
            Carbon::parse('2026-01-10')
        );

        $this->assertDatabaseHas('employee_assignments', [
            'id' => $assignment->id,
            'employee_id' => $employee->id,
            'organizational_unit_id' => $unit->id,
            'organizational_position_id' => $position->id,
            'start_date' => '2026-01-10',
            'end_date' => null,
        ]);
    }

    public function test_it_rejects_overlapping_employee_assignments(): void
    {
        ['employee' => $employee, 'unit' => $unit] =
            $this->createEmployeeContext();

        $this->service->assign(
            $employee,
            $unit->id,
            null,
            Carbon::parse('2026-01-10')
        );

        try {
            $this->service->assign(
                $employee,
                $unit->id,
                null,
                Carbon::parse('2026-02-10')
            );

            $this->fail('Expected a conflict exception.');
        } catch (ConflictException $exception) {
            $this->assertSame(
                __('employee.assignment.employee_overlap'),
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('employee_assignments', 1);
    }
    public function test_it_rejects_assigning_an_occupied_position(): void
    {
        [
            'company' => $company,
            'employee' => $firstEmployee,
            'unit' => $unit,
            'position' => $position,
        ] = $this->createEmployeeContext();

        $secondEmployee = Employee::factory()->create([
            'company_id' => $company->id,
        ]);

        $this->service->assign(
            $firstEmployee,
            $unit->id,
            $position->id,
            Carbon::parse('2026-01-10')
        );

        try {
            $this->service->assign(
                $secondEmployee,
                $unit->id,
                $position->id,
                Carbon::parse('2026-01-10')
            );

            $this->fail('Expected a conflict exception.');
        } catch (ConflictException $exception) {
            $this->assertSame(
                __('employee.assignment.position_occupied'),
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('employee_assignments', 1);
    }
    public function test_it_rejects_assignment_in_inactive_company(): void
    {
        $company = Company::factory()->create([
            'status' => 'inactive',
        ]);

        $employee = Employee::factory()->create([
            'company_id' => $company->id,
        ]);

        $unit = $this->createUnit($company);

        $this->expectException(ValidationException::class);

        $this->service->assign(
            $employee,
            $unit->id,
            null,
            Carbon::parse('2026-01-10')
        );
    }

    public function test_it_rejects_assignment_outside_unit_validity(): void
    {
        ['employee' => $employee, 'company' => $company] =
            $this->createEmployeeContext();

        $unit = $this->createUnit($company, [
            'start_date' => '2026-02-01',
        ]);

        $this->expectException(ValidationException::class);

        $this->service->assign(
            $employee,
            $unit->id,
            null,
            Carbon::parse('2026-01-10')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Transfer Tests
    |--------------------------------------------------------------------------
    */

    public function test_it_transfers_employee_successfully(): void
    {
        [
            'company' => $company,
            'employee' => $employee,
            'unit' => $oldUnit,
        ] = $this->createEmployeeContext();

        $newUnit = $this->createUnit($company);

        $oldAssignment = $this->service->assign(
            $employee,
            $oldUnit->id,
            null,
            Carbon::parse('2026-01-10')
        );

        $newAssignment = $this->service->transfer(
            $employee,
            $newUnit->id,
            null,
            Carbon::parse('2026-02-10')
        );

        $this->assertDatabaseHas('employee_assignments', [
            'id' => $oldAssignment->id,
            'end_date' => '2026-02-10',
        ]);

        $this->assertDatabaseHas('employee_assignments', [
            'id' => $newAssignment->id,
            'employee_id' => $employee->id,
            'organizational_unit_id' => $newUnit->id,
            'start_date' => '2026-02-10',
            'end_date' => null,
        ]);
    }

    public function test_it_rejects_transfer_without_current_assignment(): void
    {
        [
            'employee' => $employee,
            'unit' => $unit,
        ] = $this->createEmployeeContext();

        $this->expectException(ConflictException::class);

        $this->service->transfer(
            $employee,
            $unit->id,
            null,
            Carbon::parse('2026-02-10')
        );
    }

    public function test_it_rejects_transfer_with_invalid_date(): void
    {
        [
            'employee' => $employee,
            'unit' => $unit,
        ] = $this->createEmployeeContext();

        $this->service->assign(
            $employee,
            $unit->id,
            null,
            Carbon::parse('2026-01-10')
        );

        $this->expectException(ValidationException::class);

        $this->service->transfer(
            $employee,
            $unit->id,
            null,
            Carbon::parse('2026-01-10')
        );
    }

    public function test_it_rolls_back_transfer_when_target_position_is_occupied(): void
    {
        [
            'company' => $company,
            'employee' => $employee,
            'unit' => $oldUnit,
        ] = $this->createEmployeeContext();

        $newUnit = $this->createUnit($company);

        $occupiedPosition = $this->createPosition($newUnit);

        $otherEmployee = Employee::factory()->create([
            'company_id' => $company->id,
        ]);

        $oldAssignment = $this->service->assign(
            $employee,
            $oldUnit->id,
            null,
            Carbon::parse('2026-01-10')
        );

        $this->service->assign(
            $otherEmployee,
            $newUnit->id,
            $occupiedPosition->id,
            Carbon::parse('2026-01-10')
        );

        try {
            $this->service->transfer(
                $employee,
                $newUnit->id,
                $occupiedPosition->id,
                Carbon::parse('2026-02-10')
            );

            $this->fail('Expected a conflict exception.');
        } catch (ConflictException $exception) {
            $this->assertSame(
                __('employee.assignment.position_occupied'),
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('employee_assignments', [
            'id' => $oldAssignment->id,
            'end_date' => null,
        ]);

        $this->assertDatabaseCount('employee_assignments', 2);
    }
}
