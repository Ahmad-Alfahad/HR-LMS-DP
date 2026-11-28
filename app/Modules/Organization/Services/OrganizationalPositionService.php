<?php

namespace App\Modules\Organization\Services;

use App\Modules\Organization\Models\OrganizationalPosition;
use App\Modules\Organization\Models\OrganizationalUnit;
use App\Support\Enums\ActiveStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationalPositionService
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return OrganizationalPosition::query()
            ->with('organizationalUnit')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findOrFail(int $id): OrganizationalPosition
    {
        return OrganizationalPosition::query()
            ->with('organizationalUnit')
            ->findOrFail($id);
    }

    public function create(array $data): OrganizationalPosition
    {
        return DB::transaction(function () use ($data) {
            $unit = OrganizationalUnit::query()
                ->lockForUpdate()
                ->find($data['organizational_unit_id']);

            if (! $unit || $unit->status !== ActiveStatus::Active) {
                throw ValidationException::withMessages([
                    'organizational_unit_id' => [
                        'The selected organizational unit is invalid or inactive.',
                    ],
                ]);
            }

            $position = OrganizationalPosition::query()->create(
                Arr::only($data, [
                    'organizational_unit_id',
                    'title',
                    'code',
                    'description',
                    'status',
                ])
            );

            return $position->load('organizationalUnit');
        });
    }

    public function update(
        OrganizationalPosition $position,
        array $data
    ): OrganizationalPosition {
        return DB::transaction(function () use ($position, $data) {
            $position = OrganizationalPosition::query()
                ->lockForUpdate()
                ->findOrFail($position->id);

            $position->update(
                Arr::only($data, [
                    'title',
                    'code',
                    'description',
                    'status',
                ])
            );

            return $position->refresh()
                ->load('organizationalUnit');
        });
    }
}