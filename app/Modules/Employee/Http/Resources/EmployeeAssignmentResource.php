<?php

namespace App\Modules\Employee\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeAssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'employee' => [
                'id' => $this->employee?->id,
                'employee_number' => $this->employee?->employee_number,
                'full_name' => trim(implode(' ', array_filter([
                    $this->employee?->first_name,
                    $this->employee?->middle_name,
                    $this->employee?->last_name,
                ]))),
            ],

            'organizational_unit' => $this->whenLoaded(
                'organizationalUnit',
                fn () => [
                    'id' => $this->organizationalUnit->id,
                    'name' => $this->organizationalUnit->name,
                    'code' => $this->organizationalUnit->code,
                ]
            ),

            'organizational_position' => $this->whenLoaded(
                'organizationalPosition',
                fn () => $this->organizationalPosition ? [
                    'id' => $this->organizationalPosition->id,
                    'title' => $this->organizationalPosition->title,
                    'code' => $this->organizationalPosition->code,
                ] : null
            ),

            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),

            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}