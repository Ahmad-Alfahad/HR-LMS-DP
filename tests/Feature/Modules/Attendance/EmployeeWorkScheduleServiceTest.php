<?php

namespace Tests\Feature\Modules\Attendance;

use App\Modules\Attendance\Models\EmployeeWorkSchedule;
use App\Modules\Attendance\Models\WorkSchedule;
use App\Modules\Attendance\Services\EmployeeWorkScheduleService;
use App\Modules\Employee\Models\Employee;
use App\Modules\Organization\Models\Company;
use App\Support\Exceptions\ConflictException;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EmployeeWorkScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    private EmployeeWorkScheduleService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(EmployeeWorkScheduleService::class);
    }

    /**
     * Create an employee with an active company
     * and an active work schedule.
     */
    private function createEmployeeContext(array $attributes = []): array
    {
        $company = Company::factory()->create();

        $employee = Employee::factory()->create([
            'company_id' => $company->id,
        ]);

        $schedule = $this->createWorkSchedule($company);

        return compact('company', 'employee', 'schedule');
    }

    private function createWorkSchedule(
        Company $company,
        array $attributes = []
    ): WorkSchedule {
        return WorkSchedule::query()->create(array_merge([
            'company_id' => $company->id,
            'name' => fake()->unique()->words(1, true),
            'code' => fake()->unique()->bothify('S-#####'),
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'break_duration' => 60,
            'working_days' => [1, 2, 3, 4, 5],
            'status' => 'active',
        ], $attributes));
    }

    /*
    |--------------------------------------------------------------------------
    | Assign Tests
    |--------------------------------------------------------------------------
    */
    public function test_it_assigns_employee_to_work_schedule_successfully(): void
    {
        [
            'company' => $company,
            'employee' => $employee,
            'schedule' => $schedule,
        ] = $this->createEmployeeContext();

        $assignment = $this->service->assign(
            $employee,
            $schedule->id,
            Carbon::parse('2026-01-10')
        );

        $this->assertDatabaseHas('employee_work_schedules', [
            'id' => $assignment->id,
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'work_schedule_id' => $schedule->id,
            'start_date' => '2026-01-10',
            'end_date' => null,
        ]);

        $this->assertTrue($assignment->relationLoaded('company'));
        $this->assertTrue($assignment->relationLoaded('employee'));
        $this->assertTrue($assignment->relationLoaded('workSchedule'));

        $this->assertDatabaseCount('employee_work_schedules', 1);
    }

    public function test_it_rejects_assigning_employee_with_existing_open_assignment(): void
    {
        [
            'employee' => $employee,
            'schedule' => $schedule,
        ] = $this->createEmployeeContext();

        $this->service->assign(
            $employee,
            $schedule->id,
            Carbon::parse('2026-01-10')
        );

        try {
            $this->service->assign(
                $employee,
                $schedule->id,
                Carbon::parse('2026-02-10')
            );

            $this->fail('Expected a conflict exception.');
        } catch (ConflictException $exception) {
            $this->assertSame(
                'The employee already has an overlapping work schedule assignment.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('employee_work_schedules', 1);
    }

    public function test_it_rejects_assigning_employee_with_future_assignment(): void
    {
        [
            'employee' => $employee,
            'schedule' => $schedule,
        ] = $this->createEmployeeContext();

        EmployeeWorkSchedule::query()->create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'work_schedule_id' => $schedule->id,
            'start_date' => '2026-03-01',
            'end_date' => null,
        ]);

        try {
            $this->service->assign(
                $employee,
                $schedule->id,
                Carbon::parse('2026-01-10')
            );

            $this->fail('Expected a conflict exception.');
        } catch (ConflictException $exception) {
            $this->assertSame(
                'The employee already has an overlapping work schedule assignment.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('employee_work_schedules', 1);
    }

    public function test_it_rejects_assignment_when_company_is_inactive(): void
    {
        [
            'company' => $company,
            'employee' => $employee,
            'schedule' => $schedule,
        ] = $this->createEmployeeContext();

        $company->update(['status' => 'inactive']);

        $this->expectException(ValidationException::class);

        $this->service->assign(
            $employee,
            $schedule->id,
            Carbon::parse('2026-01-10')
        );
    }

    public function test_it_rejects_work_schedule_from_another_company(): void
    {
        [
            'employee' => $employee,
        ] = $this->createEmployeeContext();

        $anotherCompany = Company::factory()->create();

        $anotherSchedule = $this->createWorkSchedule($anotherCompany);

        $this->expectException(ValidationException::class);

        $this->service->assign(
            $employee,
            $anotherSchedule->id,
            Carbon::parse('2026-01-10')
        );
    }

    public function test_it_rejects_inactive_work_schedule(): void
    {
        [
            'employee' => $employee,
            'schedule' => $schedule,
        ] = $this->createEmployeeContext();

        $schedule->update(['status' => 'inactive']);

        $this->expectException(ValidationException::class);

        $this->service->assign(
            $employee,
            $schedule->id,
            Carbon::parse('2026-01-10')
        );
    }

    public function test_it_rejects_non_existing_work_schedule(): void
    {
        ['employee' => $employee] = $this->createEmployeeContext();

        $this->expectException(ValidationException::class);

        $this->service->assign(
            $employee,
            999999,
            Carbon::parse('2026-01-10')
        );
    }

    public function test_it_transfers_employee_to_another_work_schedule_successfully(): void
    {
        [
            'company' => $company,
            'employee' => $employee,
            'schedule' => $oldSchedule,
        ] = $this->createEmployeeContext();

        $newSchedule = $this->createWorkSchedule($company);

        $oldAssignment = $this->service->assign(
            $employee,
            $oldSchedule->id,
            Carbon::parse('2026-01-10')
        );

        $newAssignment = $this->service->transfer(
            $employee,
            $newSchedule->id,
            Carbon::parse('2026-02-10')
        );

        $this->assertDatabaseHas('employee_work_schedules', [
            'id' => $oldAssignment->id,
            'work_schedule_id' => $oldSchedule->id,
            'start_date' => '2026-01-10',
            'end_date' => '2026-02-10',
        ]);

        $this->assertDatabaseHas('employee_work_schedules', [
            'id' => $newAssignment->id,
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'work_schedule_id' => $newSchedule->id,
            'start_date' => '2026-02-10',
            'end_date' => null,
        ]);

        $this->assertDatabaseCount('employee_work_schedules', 2);
    }

    public function test_it_rejects_transfer_without_current_assignment(): void
    {
        [
            'employee' => $employee,
            'schedule' => $schedule,
        ] = $this->createEmployeeContext();

        $this->expectException(ConflictException::class);

        $this->service->transfer(
            $employee,
            $schedule->id,
            Carbon::parse('2026-02-10')
        );
    }

    public function test_it_rejects_transfer_with_invalid_date(): void
    {
        [
            'employee' => $employee,
            'schedule' => $oldSchedule,
        ] = $this->createEmployeeContext();

        $newSchedule = $this->createWorkSchedule(
            Company::findOrFail($employee->company_id)
        );

        $this->service->assign(
            $employee,
            $oldSchedule->id,
            Carbon::parse('2026-01-10')
        );

        $this->expectException(ValidationException::class);

        $this->service->transfer(
            $employee,
            $newSchedule->id,
            Carbon::parse('2026-01-10')
        );
    }

    public function test_it_rejects_transfer_to_the_same_work_schedule(): void
    {
        [
            'employee' => $employee,
            'schedule' => $schedule,
        ] = $this->createEmployeeContext();

        $this->service->assign(
            $employee,
            $schedule->id,
            Carbon::parse('2026-01-10')
        );

        $this->expectException(ConflictException::class);

        $this->service->transfer(
            $employee,
            $schedule->id,
            Carbon::parse('2026-02-10')
        );
    }

    public function test_it_rejects_transfer_to_inactive_work_schedule(): void
    {
        [
            'company' => $company,
            'employee' => $employee,
            'schedule' => $oldSchedule,
        ] = $this->createEmployeeContext();

        $newSchedule = $this->createWorkSchedule($company, [
            'status' => 'inactive',
        ]);

        $this->service->assign(
            $employee,
            $oldSchedule->id,
            Carbon::parse('2026-01-10')
        );

        $this->expectException(ValidationException::class);

        $this->service->transfer(
            $employee,
            $newSchedule->id,
            Carbon::parse('2026-02-10')
        );
    }

    public function test_it_rejects_transfer_when_future_assignment_exists(): void
    {
        [
            'company' => $company,
            'employee' => $employee,
            'schedule' => $oldSchedule,
        ] = $this->createEmployeeContext();

        $newSchedule = $this->createWorkSchedule($company);
        $futureSchedule = $this->createWorkSchedule($company);

        $oldAssignment = $this->service->assign(
            $employee,
            $oldSchedule->id,
            Carbon::parse('2026-01-10')
        );

        // Simulate an existing future assignment.
        $oldAssignment->update([
            'end_date' => '2026-03-01',
        ]);

        EmployeeWorkSchedule::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'work_schedule_id' => $futureSchedule->id,
            'start_date' => '2026-03-01',
            'end_date' => null,
        ]);

        try {
            $this->service->transfer(
                $employee,
                $newSchedule->id,
                Carbon::parse('2026-02-01')
            );

            $this->fail('Expected a conflict exception.');
        } catch (ConflictException $exception) {
            $this->assertSame(
                'The employee has a future work schedule assignment. Resolve it before transferring.',
                $exception->getMessage()
            );
        }

        // Ensure the transaction rolled back.
        $this->assertDatabaseHas('employee_work_schedules', [
            'id' => $oldAssignment->id,
            'end_date' => '2026-03-01',
        ]);

        $this->assertDatabaseCount('employee_work_schedules', 2);
    }

    public function test_it_allows_new_assignment_when_previous_assignment_ends_on_start_date(): void
    {
        [
            'company' => $company,
            'employee' => $employee,
            'schedule' => $schedule,
        ] = $this->createEmployeeContext();

        EmployeeWorkSchedule::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'work_schedule_id' => $schedule->id,
            'start_date' => '2026-01-10',
            'end_date' => '2026-02-10',
        ]);

        $assignment = $this->service->assign(
            $employee,
            $schedule->id,
            Carbon::parse('2026-02-10')
        );

        $this->assertDatabaseHas('employee_work_schedules', [
            'id' => $assignment->id,
            'start_date' => '2026-02-10',
            'end_date' => null,
        ]);

        $this->assertDatabaseCount('employee_work_schedules', 2);
    }

    public function test_it_does_not_create_assignment_when_company_is_inactive(): void
    {
        [
            'company' => $company,
            'employee' => $employee,
            'schedule' => $schedule,
        ] = $this->createEmployeeContext();

        $company->update(['status' => 'inactive']);

        try {
            $this->service->assign(
                $employee,
                $schedule->id,
                Carbon::parse('2026-01-10')
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'company_id',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('employee_work_schedules', 0);
    }
}
