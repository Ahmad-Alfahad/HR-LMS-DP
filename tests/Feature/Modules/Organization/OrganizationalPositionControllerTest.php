<?php

namespace Tests\Feature\Modules\Organization;

use App\Modules\Identity\Models\User;
use App\Modules\Organization\Models\Company;
use App\Modules\Organization\Models\OrganizationalPosition;
use App\Modules\Organization\Models\OrganizationalUnit;
use App\Support\Enums\ActiveStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrganizationalPositionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    private function createCompany(): Company
    {
        return Company::query()->create([
            'name' => 'Example Company',
            'code' => 'COMP-001',
            'status' => ActiveStatus::Active,
        ]);
    }

    private function createUnit(
        Company $company,
        string $code = 'UNIT-001',
        ActiveStatus $status = ActiveStatus::Active
    ): OrganizationalUnit {
        return OrganizationalUnit::query()->create([
            'company_id' => $company->id,
            'name' => "Unit {$code}",
            'code' => $code,
            'type' => 'department',
            'status' => $status,
            'start_date' => '2026-01-01',
        ]);
    }

    private function createPosition(
        OrganizationalUnit $unit,
        string $code = 'POS-001'
    ): OrganizationalPosition {
        return OrganizationalPosition::query()->create([
            'organizational_unit_id' => $unit->id,
            'title' => 'Software Engineer',
            'code' => $code,
            'description' => 'Position description',
            'status' => ActiveStatus::Active,
        ]);
    }

    public function test_it_lists_organizational_positions(): void
    {
        $company = $this->createCompany();
        $unit = $this->createUnit($company);

        $this->createPosition($unit, 'POS-001');
        $this->createPosition($unit, 'POS-002');

        $response = $this->getJson('/api/v1/organizational-positions');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'meta' => [
                    'pagination' => [
                        'current_page',
                        'per_page',
                        'total',
                        'last_page',
                    ],
                ],
                'errors',
            ]);
    }

    public function test_it_creates_organizational_position(): void
    {
        $company = $this->createCompany();
        $unit = $this->createUnit($company);

        $response = $this->postJson('/api/v1/organizational-positions', [
            'organizational_unit_id' => $unit->id,
            'title' => 'Human Resources Manager',
            'code' => 'HR-MGR',
            'description' => 'Manages human resources operations.',
            'status' => 'active',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'Human Resources Manager')
            ->assertJsonPath('data.code', 'HR-MGR')
            ->assertJsonPath('data.organizational_unit.id', $unit->id);

        $this->assertDatabaseHas('organizational_positions', [
            'organizational_unit_id' => $unit->id,
            'code' => 'HR-MGR',
        ]);
    }

    public function test_it_rejects_position_creation_in_inactive_unit(): void
    {
        $company = $this->createCompany();

        $unit = $this->createUnit(
            $company,
            'UNIT-001',
            ActiveStatus::Inactive
        );

        $response = $this->postJson('/api/v1/organizational-positions', [
            'organizational_unit_id' => $unit->id,
            'title' => 'Invalid Position',
            'code' => 'POS-001',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'errors' => ['organizational_unit_id'],
            ]);
    }

    public function test_it_rejects_duplicate_code_within_same_unit(): void
    {
        $company = $this->createCompany();
        $unit = $this->createUnit($company);

        $this->createPosition($unit, 'POS-001');

        $response = $this->postJson('/api/v1/organizational-positions', [
            'organizational_unit_id' => $unit->id,
            'title' => 'Another Position',
            'code' => 'POS-001',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonStructure([
                'errors' => ['code'],
            ]);
    }

    public function test_it_allows_same_code_in_different_units(): void
    {
        $company = $this->createCompany();

        $unitA = $this->createUnit($company, 'UNIT-001');
        $unitB = $this->createUnit($company, 'UNIT-002');

        $this->createPosition($unitA, 'POS-001');

        $response = $this->postJson('/api/v1/organizational-positions', [
            'organizational_unit_id' => $unitB->id,
            'title' => 'Another Position',
            'code' => 'POS-001',
        ]);

        $response->assertCreated();
    }

    public function test_it_updates_organizational_position(): void
    {
        $company = $this->createCompany();
        $unit = $this->createUnit($company);

        $position = $this->createPosition($unit);

        $response = $this->patchJson(
            "/api/v1/organizational-positions/{$position->id}",
            [
                'title' => 'Senior Software Engineer',
                'description' => 'Updated description.',
            ]
        );

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'Senior Software Engineer')
            ->assertJsonPath('data.description', 'Updated description.');

        $this->assertDatabaseHas('organizational_positions', [
            'id' => $position->id,
            'title' => 'Senior Software Engineer',
        ]);
    }

    public function test_it_does_not_allow_changing_organizational_unit(): void
    {
        $company = $this->createCompany();

        $unitA = $this->createUnit($company, 'UNIT-001');
        $unitB = $this->createUnit($company, 'UNIT-002');

        $position = $this->createPosition($unitA);

        $response = $this->patchJson(
            "/api/v1/organizational-positions/{$position->id}",
            [
                'organizational_unit_id' => $unitB->id,
            ]
        );

        $response
            ->assertOk()
            ->assertJsonPath(
                'data.organizational_unit_id',
                $unitA->id
            );

        $this->assertDatabaseHas('organizational_positions', [
            'id' => $position->id,
            'organizational_unit_id' => $unitA->id,
        ]);
    }

    public function test_it_returns_not_found_for_missing_position(): void
    {
        $response = $this->getJson(
            '/api/v1/organizational-positions/999999'
        );

        $response
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_it_rejects_unauthenticated_requests(): void
    {
         $this->app['auth']->forgetGuards();

        $response = $this->getJson('/api/v1/organizational-positions');

        $response
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }
}