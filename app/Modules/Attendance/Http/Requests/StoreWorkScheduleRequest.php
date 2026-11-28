<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Support\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('work_schedules', 'code')
                    ->where('company_id', $this->input('company_id')),
            ],

            'start_time' => [
                'required',
                'date_format:H:i',
            ],

            'end_time' => [
                'required',
                'date_format:H:i',
                'different:start_time',
            ],

            'break_duration' => [
                'sometimes',
                'integer',
                'min:0',
                'max:1440',
            ],

            'working_days' => [
                'required',
                'array',
                'min:1',
                'max:7',
            ],

            'working_days.*' => [
                'required',
                'integer',
                'distinct',
                'between:1,7',
            ],

            'status' => [
                'sometimes',
                Rule::enum(ActiveStatus::class),
            ],
        ];
    }
}