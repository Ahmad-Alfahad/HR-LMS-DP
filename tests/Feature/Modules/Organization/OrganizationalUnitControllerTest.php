<?php

namespace Tests\Feature\Modules\Organization;

use App\Modules\Identity\Models\User;
use App\Modules\Organization\Models\Company;
use App\Modules\Organization\Models\OrganizationalUnit;
use App\Support\Enums\ActiveStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrganizationalUnitControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    private function createCompany(
        string $code = 'COMP-001',
        ActiveStatus $status = ActiveStatus::Active
    ): Company {
        return Company::query()->create([
            'name' => 'Example Company',
            'code' => $code,
            'status' => $status,
        ]);
    }

    private function createUnit(
        Company $company,
        string $code,
        ?int $parentId = null
    ): OrganizationalUnit {
        return OrganizationalUnit::query()->create([
            'company_id' => $company->id,
            'parent_id' => $parentId,
            'name' => "Unit {$code}",
            'code' => $code,
            'type' => 'department',
            'status' => ActiveStatus::Active,
            'start_date' => '2026-01-01',
        ]);
    }

    public function test_it_lists_organizational_units(): void
    {
        $company = $this->createCompany();

        $this->createUnit($company, 'UNIT-001');
        $this->createUnit($company, 'UNIT-002');

        $response = $this->getJson('/api/v1/organizational-units');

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

    public function test_it_creates_root_organizational_unit(): void
    {
        $company = $this->createCompany();

        $response = $this->postJson('/api/v1/organizational-units', [
            'company_id' => $company->id,
            'name' => 'Human Resources',
            'code' => 'HR-001',
            'type' => 'department',
            'status' => 'active',
            'start_date' => '2026-01-01',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Human Resources')
            ->assertJsonPath('data.parent_id', null);

        $this->assertDatabaseHas('organizational_units', [
            'company_id' => $company->id,
            'code' => 'HR-001',
        ]);
    }

    public function test_it_creates_child_organizational_unit(): void
    {
        $company = $this->createCompany();

        $parent = $this->createUnit($company, 'UNIT-001');

        $response = $this->postJson('/api/v1/organizational-units', [
            'company_id' => $company->id,
            'parent_id' => $parent->id,
            'name' => 'Recruitment',
            'code' => 'UNIT-002',
            'type' => 'section',
            'start_date' => '2026-02-01',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.parent_id', $parent->id);
    }

    public function test_it_rejects_parent_from_another_company(): void
    {
        $companyA = $this->createCompany('COMP-001');
        $companyB = $this->createCompany('COMP-002');

        $parent = $this->createUnit($companyA, 'UNIT-001');

        $response = $this->postJson('/api/v1/organizational-units', [
            'company_id' => $companyB->id,
            'parent_id' => $parent->id,
            'name' => 'Invalid Unit',
            'code' => 'UNIT-002',
            'type' => 'department',
            'start_date' => '2026-01-01',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'errors' => ['parent_id'],
            ]);
    }

    public function test_it_rejects_inactive_company(): void
    {
        $company = $this->createCompany(
            'COMP-001',
            ActiveStatus::Inactive
        );

        $response = $this->postJson('/api/v1/organizational-units', [
            'company_id' => $company->id,
            'name' => 'Invalid Unit',
            'code' => 'UNIT-001',
            'type' => 'department',
            'start_date' => '2026-01-01',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonStructure([
                'errors' => ['company_id'],
            ]);
    }

    public function test_it_rejects_end_date_before_start_date(): void
    {
        $company = $this->createCompany();

        $response = $this->postJson('/api/v1/organizational-units', [
            'company_id' => $company->id,
            'name' => 'Invalid Unit',
            'code' => 'UNIT-001',
            'type' => 'department',
            'start_date' => '2026-05-01',
            'end_date' => '2026-04-01',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonStructure([
                'errors' => ['end_date'],
            ]);
    }

    public function test_it_updates_organizational_unit(): void
    {
        $company = $this->createCompany();

        $unit = $this->createUnit($company, 'UNIT-001');

        $response = $this->patchJson(
            "/api/v1/organizational-units/{$unit->id}",
            [
                'name' => 'Updated Unit',
            ]
        );

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Unit');

        $this->assertDatabaseHas('organizational_units', [
            'id' => $unit->id,
            'name' => 'Updated Unit',
        ]);
    }

    public function test_it_rejects_hierarchy_cycles(): void
    {
        $company = $this->createCompany();

        $parent = $this->createUnit($company, 'UNIT-001');

        $child = $this->createUnit(
            $company,
            'UNIT-002',
            $parent->id
        );

        $response = $this->patchJson(
            "/api/v1/organizational-units/{$parent->id}",
            [
                'parent_id' => $child->id,
            ]
        );

        $response
            ->assertUnprocessable()
            ->assertJsonStructure([
                'errors' => ['parent_id'],
            ]);
    }

    public function test_it_returns_not_found_for_missing_unit(): void
    {
        $response = $this->getJson(
            '/api/v1/organizational-units/999999'
        );

        $response
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_it_rejects_unauthenticated_requests(): void
    {
         $this->app['auth']->forgetGuards();

        $response = $this->getJson('/api/v1/organizational-units');

        $response
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }
}