<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Support\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $scheduleId = $this->route('work_schedule');

        return [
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
                Rule::unique('work_schedules', 'code')
                    ->where('company_id', $this->route('company_id'))
                    ->ignore($scheduleId),
            ],

            'start_time' => [
                'sometimes',
                'required',
                'date_format:H:i',
            ],

            'end_time' => [
                'sometimes',
                'required',
                'date_format:H:i',
            ],

            'break_duration' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
                'max:1440',
            ],

            'working_days' => [
                'sometimes',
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