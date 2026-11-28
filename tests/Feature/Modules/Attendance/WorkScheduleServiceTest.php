<?php

namespace Tests\Feature\Modules\Attendance;

use App\Modules\Attendance\Models\EmployeeWorkSchedule;
use App\Modules\Attendance\Models\WorkSchedule;
use App\Modules\Attendance\Services\WorkScheduleService;
use App\Modules\Employee\Models\Employee;
use App\Modules\Identity\Models\User;
use App\Modules\Organization\Models\Company;
use App\Support\Enums\ActiveStatus;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WorkScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    private WorkScheduleService $service;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(WorkScheduleService::class);

        $this->company = Company::factory()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'company_id' => $this->company->id,
            'name' => 'Standard',
            'code' => fake()->unique()->bothify('S-#####'),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_duration' => 60,
            'working_days' => [1, 2, 3, 4, 5],
            'status' => 'active',
        ], $overrides);
    }

    private function createWorkSchedule(array $overrides = []): WorkSchedule
    {
        return WorkSchedule::query()->create(
            $this->validData($overrides)
        );
    }

    private function createAssignment(WorkSchedule $schedule): EmployeeWorkSchedule
    {
        $user = User::factory()->create();

        $employee = Employee::query()->create([
            'company_id' => $this->company->id,
            'user_id' => $user->id,
            'employee_number' => fake()->unique()->bothify('EMP-#####'),
            'first_name' => 'Test',
            'last_name' => 'Employee',
        ]);

        return EmployeeWorkSchedule::query()->create([
            'company_id' => $this->company->id,
            'employee_id' => $employee->id,
            'work_schedule_id' => $schedule->id,
            'start_date' => '2026-01-01',
            'end_date' => null,
        ]);
    }

    public function test_it_paginates_work_schedules_for_company(): void
    {
        $this->createWorkSchedule();
        $this->createWorkSchedule();
        $this->createWorkSchedule();

        $anotherCompany = Company::factory()->create();

        WorkSchedule::query()->create([
            ...$this->validData([
                'company_id' => $anotherCompany->id,
            ]),
            'code' => fake()->unique()->bothify('S-#####'),
        ]);

        $result = $this->service->paginate($this->company->id);

        $this->assertSame(3, $result->total());
        $this->assertSame(15, $result->perPage());
        $this->assertTrue($result->items()[0]->relationLoaded('company'));
    }

    public function test_it_clamps_pagination_per_page(): void
    {
        $minimum = $this->service->paginate($this->company->id, 0);

        $maximum = $this->service->paginate($this->company->id, 500);

        $this->assertSame(1, $minimum->perPage());
        $this->assertSame(100, $maximum->perPage());
    }

    public function test_it_finds_work_schedule_within_company(): void
    {
        $schedule = $this->createWorkSchedule();

        $result = $this->service->findOrFail(
            $this->company->id,
            $schedule->id
        );

        $this->assertSame($schedule->id, $result->id);
        $this->assertTrue($result->relationLoaded('company'));
    }

    public function test_it_does_not_find_schedule_from_another_company(): void
    {
        $anotherCompany = Company::factory()->create();

        $schedule = $this->createWorkSchedule([
            'company_id' => $anotherCompany->id,
        ]);

        $this->expectException(ModelNotFoundException::class);

        $this->service->findOrFail(
            $this->company->id,
            $schedule->id
        );
    }

    public function test_it_creates_work_schedule(): void
    {
        $data = $this->validData();

        $result = $this->service->create($data);

        $this->assertDatabaseHas('work_schedules', [
            'id' => $result->id,
            'company_id' => $this->company->id,
            'code' => $data['code'],
            'name' => $data['name'],
        ]);

        $this->assertTrue($result->relationLoaded('company'));
        $this->assertSame($this->company->id, $result->company->id);
    }

    public function test_it_rejects_creating_schedule_for_inactive_company(): void
    {
        $this->company->update([
            'status' => ActiveStatus::Inactive,
        ]);

        $this->expectException(ValidationException::class);

        try {
            $this->service->create($this->validData());

        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'company_id',
                $exception->errors()
            );

            $this->assertDatabaseCount('work_schedules', 0);

            throw $exception;
        }
    }

    public function test_it_updates_work_schedule(): void
    {
        $schedule = $this->createWorkSchedule();

        $result = $this->service->update(
            $this->company->id,
            $schedule->id,
            [
                'name' => 'Updated',
                'code' => 'UPDATED',
                'start_time' => '08:00',
                'end_time' => '16:00',
                'break_duration' => 30,
                'working_days' => [1, 2, 3, 4],
            ]
        );

        $this->assertDatabaseHas('work_schedules', [
            'id' => $schedule->id,
            'name' => 'Updated',
            'code' => 'UPDATED',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'break_duration' => 30,
        ]);

        $this->assertSame(
            [1, 2, 3, 4],
            $result->working_days
        );
    }

    public function test_it_does_not_update_schedule_from_another_company(): void
    {
        $anotherCompany = Company::factory()->create();

        $schedule = $this->createWorkSchedule([
            'company_id' => $anotherCompany->id,
        ]);

        $this->expectException(ModelNotFoundException::class);

        $this->service->update(
            $this->company->id,
            $schedule->id,
            ['name' => 'Updated']
        );
    }

    public function test_it_prevents_changing_schedule_definition_after_assignment(): void
    {
        $schedule = $this->createWorkSchedule();

        $this->createAssignment($schedule);

        $this->expectException(ValidationException::class);

        try {
            $this->service->update(
                $this->company->id,
                $schedule->id,
                [
                    'start_time' => '08:00',
                ]
            );

        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'work_schedule',
                $exception->errors()
            );

            $this->assertDatabaseHas('work_schedules', [
                'id' => $schedule->id,
                'start_time' => '09:00',
            ]);

            throw $exception;
        }
    }

    public function test_it_allows_updating_schedule_metadata_after_assignment(): void
    {
        $schedule = $this->createWorkSchedule();

        $this->createAssignment($schedule);

        $result = $this->service->update(
            $this->company->id,
            $schedule->id,
            [
                'name' => 'Updated',
                'status' => 'inactive',
            ]
        );

        $this->assertDatabaseHas('work_schedules', [
            'id' => $schedule->id,
            'name' => 'Updated',
            'status' => 'inactive',
            'start_time' => '09:00',
        ]);
    }
}