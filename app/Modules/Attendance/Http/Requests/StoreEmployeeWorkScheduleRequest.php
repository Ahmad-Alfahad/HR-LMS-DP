<?php

namespace App\Modules\Attendance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeWorkScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'work_schedule_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],
        ];
    }
}