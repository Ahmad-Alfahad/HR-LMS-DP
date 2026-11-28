<?php

namespace App\Modules\Organization\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrganizationalUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unit = $this->route('organizational_unit');

        return [
            'parent_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:organizational_units,id',
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('organizational_units', 'code')
                    ->where('company_id', $unit->company_id)
                    ->ignore($unit),
            ],

            'type' => [
                'sometimes',
                'required',
                'string',
                'max:30',
            ],

            'status' => [
                'sometimes',
                Rule::in(['active', 'inactive']),
            ],

            'start_date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
            ],

            'end_date' => [
                'sometimes',
                'nullable',
                'date_format:Y-m-d',
                'after:' . (
                    $this->input('start_date')
                    ?? $unit->start_date->toDateString()
                ),
            ],
        ];
    }
}
