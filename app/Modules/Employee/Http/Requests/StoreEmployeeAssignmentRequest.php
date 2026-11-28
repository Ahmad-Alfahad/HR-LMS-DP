<?php

namespace App\Modules\Employee\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'organizational_unit_id' => [
                'required',
                'integer',
                Rule::exists('organizational_units', 'id'),
            ],

            'organizational_position_id' => [
                'nullable',
                'integer',
                Rule::exists('organizational_positions', 'id'),
            ],

            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],
        ];
    }
}