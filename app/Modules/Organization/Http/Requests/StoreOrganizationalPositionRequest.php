<?php

namespace App\Modules\Organization\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrganizationalPositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unitId = $this->input('organizational_unit_id');

        return [
            'organizational_unit_id' => [
                'required',
                'integer',
                'exists:organizational_units,id',
            ],

            'title' => [
                'required',
                'string',
                'max:150',
            ],

            'code' => [
                'required',
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('organizational_positions', 'code')
                    ->where('organizational_unit_id', $unitId),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'status' => [
                'sometimes',
                Rule::in(['active', 'inactive']),
            ],
        ];
    }
}