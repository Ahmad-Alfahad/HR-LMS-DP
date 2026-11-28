<?php

namespace Tests\Feature\Modules\Attendance;

use App\Modules\Attendance\Models\WorkSchedule;
use App\Modules\Identity\Models\User;
use App\Modules\Organization\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkScheduleControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        Sanctum::actingAs($this->user);

        $this->company = Company::factory()->create();
    }

    private function endpoint(): string
    {
        return "/api/v1/companies/{$this->company->id}/work-schedules";
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Standard',
            'code' => 'STD-001',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_duration' => 60,
            'working_days' => [1, 2, 3, 4, 5],
            'status' => 'active',
        ], $overrides);
    }

    private function createWorkSchedule(array $overrides = []): WorkSchedule
    {
        return WorkSchedule::query()->create(array_merge([
            'company_id' => $this->company->id,
            ...$this->validPayload(),
        ], $overrides));
    }

    public function test_it_lists_company_work_schedules(): void
    {
        $this->createWorkSchedule();

        $response = $this->getJson($this->endpoint());

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data');
    }

    public function test_it_creates_work_schedule(): void
    {
        $response = $this->postJson(
            $this->endpoint(),
            $this->validPayload()
        );

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Standard');

        $this->assertDatabaseHas('work_schedules', [
            'company_id' => $this->company->id,
            'code' => 'STD-001',
        ]);
    }

    public function test_it_shows_work_schedule(): void
    {
        $schedule = $this->createWorkSchedule();

        $response = $this->getJson(
            "{$this->endpoint()}/{$schedule->id}"
        );

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $schedule->id);
    }

    public function test_it_updates_work_schedule(): void
    {
        $schedule = $this->createWorkSchedule();

        $response = $this->putJson(
            "{$this->endpoint()}/{$schedule->id}",
            ['name' => 'Updated']
        );

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated');

        $this->assertDatabaseHas('work_schedules', [
            'id' => $schedule->id,
            'name' => 'Updated',
        ]);
    }

    public function test_it_returns_404_for_schedule_from_another_company(): void
    {
        $anotherCompany = Company::factory()->create();

        $schedule = WorkSchedule::query()->create([
            'company_id' => $anotherCompany->id,
            ...$this->validPayload([
                'code' => 'OTHER-001',
            ]),
        ]);

        $this->getJson("{$this->endpoint()}/{$schedule->id}")
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_it_validates_store_request(): void
    {
        $this->postJson($this->endpoint(), [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors([
                'name',
                'code',
                'start_time',
                'end_time',
                'working_days',
            ]);
    }

    public function test_it_requires_authentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->postJson(
            $this->endpoint(),
            $this->validPayload()
        )
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }
}