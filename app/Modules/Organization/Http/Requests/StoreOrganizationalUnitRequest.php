<?php

namespace App\Modules\Organization\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrganizationalUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_id' => [
                'required',
                'integer',
                'exists:companies,id',
            ],

            'parent_id' => [
                'nullable',
                'integer',
                'exists:organizational_units,id',
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'code' => [
                'required',
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('organizational_units', 'code')
                    ->where('company_id', $this->input('company_id')),
            ],

            'type' => [
                'required',
                'string',
                'max:30',
            ],

            'status' => [
                'sometimes',
                Rule::in(['active', 'inactive']),
            ],

            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],

            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after:start_date',
            ],
        ];
    }
}