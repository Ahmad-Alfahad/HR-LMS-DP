<?php

namespace App\Modules\Organization\Services;

use App\Modules\Organization\Models\Company;
use App\Modules\Organization\Models\OrganizationalUnit;
use App\Support\Enums\ActiveStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationalUnitService
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return OrganizationalUnit::query()
            ->with(['company', 'parent'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findOrFail(int $id): OrganizationalUnit
    {
        return OrganizationalUnit::query()
            ->with(['company', 'parent'])
            ->findOrFail($id);
    }

    public function create(array $data): OrganizationalUnit
    {
        return DB::transaction(function () use ($data) {
            $this->validateCompany($data['company_id']);

            $this->validateDates(
                $data['start_date'],
                $data['end_date'] ?? null
            );

            $this->validateParent(
                $data['company_id'],
                $data['parent_id'] ?? null
            );

            $unit = OrganizationalUnit::query()->create(
                Arr::only($data, [
                    'company_id',
                    'parent_id',
                    'name',
                    'code',
                    'type',
                    'status',
                    'start_date',
                    'end_date',
                ])
            );

            return $unit->load(['company', 'parent']);
        });
    }

    public function update(
        OrganizationalUnit $unit,
        array $data
    ): OrganizationalUnit {
        return DB::transaction(function () use ($unit, $data) {
            $unit = OrganizationalUnit::query()
                ->lockForUpdate()
                ->findOrFail($unit->id);

            $startDate = $data['start_date']
                ?? $unit->start_date->toDateString();

            $endDate = array_key_exists('end_date', $data)
                ? $data['end_date']
                : $unit->end_date?->toDateString();

            $this->validateDates($startDate, $endDate);

            if (array_key_exists('parent_id', $data)) {
                $this->validateParent(
                    $unit->company_id,
                    $data['parent_id'],
                    $unit
                );
            }

            $unit->update(
                Arr::only($data, [
                    'parent_id',
                    'name',
                    'code',
                    'type',
                    'status',
                    'start_date',
                    'end_date',
                ])
            );

            return $unit->refresh()->load(['company', 'parent']);
        });
    }

    private function validateCompany(int $companyId): void
    {
        $company = Company::query()
            ->lockForUpdate()
            ->find($companyId);

        if (! $company || $company->status !== ActiveStatus::Active) {
            throw ValidationException::withMessages([
                'company_id' => ['The selected company is invalid or inactive.'],
            ]);
        }
    }

    private function validateParent(
        int $companyId,
        ?int $parentId,
        ?OrganizationalUnit $unit = null
    ): void {
        if ($parentId === null) {
            return;
        }

        if ($unit && $parentId === $unit->id) {
            throw ValidationException::withMessages([
                'parent_id' => ['A unit cannot be its own parent.'],
            ]);
        }

        $parent = OrganizationalUnit::query()
            ->where('company_id', $companyId)
            ->lockForUpdate()
            ->find($parentId);

        if (! $parent) {
            throw ValidationException::withMessages([
                'parent_id' => ['The selected parent unit is invalid.'],
            ]);
        }

        if ($unit) {
            $this->validateHierarchy($parent, $unit->id);
        }
    }

    private function validateHierarchy(
        OrganizationalUnit $parent,
        int $unitId
    ): void {
        $visited = [];

        while ($parent !== null) {
            if ($parent->id === $unitId) {
                throw ValidationException::withMessages([
                    'parent_id' => ['The selected parent would create a hierarchy cycle.'],
                ]);
            }

            if (isset($visited[$parent->id])) {
                throw ValidationException::withMessages([
                    'parent_id' => ['The existing hierarchy contains a cycle.'],
                ]);
            }

            $visited[$parent->id] = true;

            $parent = $parent->parent()
                ->lockForUpdate()
                ->first();
        }
    }

    private function validateDates(
        string $startDate,
        ?string $endDate
    ): void {
        if ($endDate !== null && $endDate <= $startDate) {
            throw ValidationException::withMessages([
                'end_date' => ['The end date must be after the start date.'],
            ]);
        }
    }
}