<?php

namespace Tests\Feature\Modules\Attendance;

use App\Modules\Attendance\Models\WorkSchedule;
use App\Modules\Employee\Models\Employee;
use App\Modules\Identity\Models\User;
use App\Modules\Organization\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeWorkScheduleControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        Sanctum::actingAs($this->user);

        $this->company = Company::factory()->create();

        $this->employee = $this->createEmployee($this->company);
    }

    private function endpoint(): string
    {
        return "/api/v1/companies/{$this->company->id}/employees/{$this->employee->id}/work-schedule";
    }

    private function createEmployee(Company $company): Employee
    {
        $user = User::factory()->create();

        return Employee::query()->create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'employee_number' => 'EMP-'.fake()->unique()->numerify('#####'),
            'first_name' => 'Test',
            'last_name' => 'Employee',
        ]);
    }

    private function createWorkSchedule(array $overrides = []): WorkSchedule
    {
        return WorkSchedule::query()->create(array_merge([
            'company_id' => $this->company->id,
            'name' => 'Standard',
            'code' => fake()->unique()->bothify('S-#####'),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_duration' => 60,
            'working_days' => [1, 2, 3, 4, 5],
            'status' => 'active',
        ], $overrides));
    }

    private function validPayload(int $scheduleId, string $date = '2026-01-01'): array
    {
        return [
            'work_schedule_id' => $scheduleId,
            'start_date' => $date,
        ];
    }

    public function test_it_assigns_work_schedule_to_employee(): void
    {
        $schedule = $this->createWorkSchedule();

        $response = $this->postJson(
            $this->endpoint(),
            $this->validPayload($schedule->id)
        );

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.employee_id', $this->employee->id)
            ->assertJsonPath('data.work_schedule_id', $schedule->id);

        $this->assertDatabaseHas('employee_work_schedules', [
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'work_schedule_id' => $schedule->id,
            'start_date' => '2026-01-01',
            'end_date' => null,
        ]);
    }

    public function test_it_transfers_employee_to_another_work_schedule(): void
    {
        $firstSchedule = $this->createWorkSchedule();

        $secondSchedule = $this->createWorkSchedule();

        $this->postJson(
            $this->endpoint(),
            $this->validPayload($firstSchedule->id)
        )->assertCreated();

        $response = $this->postJson(
            "{$this->endpoint()}/transfer",
            $this->validPayload($secondSchedule->id, '2026-02-01')
        );

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.work_schedule_id', $secondSchedule->id);

        $this->assertDatabaseHas('employee_work_schedules', [
            'employee_id' => $this->employee->id,
            'work_schedule_id' => $firstSchedule->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-02-01',
        ]);

        $this->assertDatabaseHas('employee_work_schedules', [
            'employee_id' => $this->employee->id,
            'work_schedule_id' => $secondSchedule->id,
            'start_date' => '2026-02-01',
            'end_date' => null,
        ]);
    }

    public function test_it_returns_409_when_employee_already_has_an_assignment(): void
    {
        $schedule = $this->createWorkSchedule();

        $payload = $this->validPayload($schedule->id);

        $this->postJson($this->endpoint(), $payload)
            ->assertCreated();

        $this->postJson($this->endpoint(), $payload)
            ->assertConflict()
            ->assertJsonPath('success', false);
    }

    public function test_it_returns_409_when_transfer_has_no_current_assignment(): void
    {
        $schedule = $this->createWorkSchedule();

        $this->postJson(
            "{$this->endpoint()}/transfer",
            $this->validPayload($schedule->id)
        )
            ->assertConflict()
            ->assertJsonPath('success', false);
    }

    public function test_it_validates_assignment_request(): void
    {
        $this->postJson($this->endpoint(), [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors([
                'work_schedule_id',
                'start_date',
            ]);
    }

    public function test_it_returns_404_for_employee_from_another_company(): void
    {
        $anotherCompany = Company::factory()->create();

        $anotherEmployee = $this->createEmployee($anotherCompany);

        $endpoint = "/api/v1/companies/{$this->company->id}/employees/{$anotherEmployee->id}/work-schedule";

        $schedule = $this->createWorkSchedule();

        $this->postJson(
            $endpoint,
            $this->validPayload($schedule->id)
        )
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_it_requires_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $schedule = $this->createWorkSchedule();

        $this->postJson(
            $this->endpoint(),
            $this->validPayload($schedule->id)
        )
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }
}
