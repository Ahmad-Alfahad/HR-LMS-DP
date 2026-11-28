<?php

namespace App\Modules\Organization\Services;

use App\Modules\Organization\Models\Company;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class CompanyService
{
    public function paginate(int $prePage=15):LengthAwarePaginator
    {
        $prePage = min(max($prePage, 1), 100);
        return Company::query()->orderByDesc('id')->paginate($prePage);
    }

    public function findOrFial(int $id):Company
    {
        return Company::query()->findOrFail($id);
    }

    public function create(array $data):Company
    {
        return Company::query()->create(
            Arr::only($data, [
                'name',
                'code',
                'registration_number',
                'status',
            ])
        );
    }

    public function update(Company $company, array $data):Company
    {
        $company->update(
            Arr::only($data, [
                'name',
                'code',
                'registration_number',
                'status',
            ])
        );
        return $company->fresh();
    }
}