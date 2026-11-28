<?php

namespace Tests\Feature\Modules\Organization;

use App\Modules\Identity\Models\User;
use App\Modules\Organization\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_it_lists_companies(): void
    {
        Company::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/companies');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data')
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

    public function test_it_creates_company(): void
    {
        $response = $this->postJson('/api/v1/companies', [
            'name' => 'Example Company',
            'code' => 'COMP-001',
            'registration_number' => 'REG-001',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Example Company')
            ->assertJsonPath('data.code', 'COMP-001');

        $this->assertDatabaseHas('companies', [
            'name' => 'Example Company',
            'code' => 'COMP-001',
        ]);
    }

    public function test_it_rejects_duplicate_company_code(): void
    {
        Company::factory()->create([
            'code' => 'COMP-001',
        ]);

        $response = $this->postJson('/api/v1/companies', [
            'name' => 'Another Company',
            'code' => 'COMP-001',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'meta',
                'errors' => ['code'],
            ]);
    }

    public function test_it_shows_company(): void
    {
        $company = Company::factory()->create();

        $response = $this->getJson(
            "/api/v1/companies/{$company->id}"
        );

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $company->id)
            ->assertJsonPath('data.name', $company->name);
    }

    public function test_it_updates_company(): void
    {
        $company = Company::factory()->create();

        $response = $this->patchJson(
            "/api/v1/companies/{$company->id}",
            [
                'name' => 'Updated Company',
            ]
        );

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Company');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Updated Company',
        ]);
    }

    public function test_it_returns_not_found_for_missing_company(): void
    {
        $response = $this->getJson('/api/v1/companies/999999');

        $response
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Resource not found.');
    }

    public function test_it_rejects_unauthenticated_requests(): void
    {
        $this->app['auth']->forgetGuards();

        $response = $this->getJson('/api/v1/companies');

        $response
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Unauthenticated.');
    }
}