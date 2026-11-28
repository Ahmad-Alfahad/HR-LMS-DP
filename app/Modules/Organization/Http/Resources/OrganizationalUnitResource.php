<?php

namespace App\Modules\Organization\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationalUnitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'code' => $this->code,
            'type' => $this->type,
            'status' => $this->status?->value,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),

            'company' => [
                'id' => $this->company->id,
                'name' => $this->company->name,
                'code' => $this->company->code,
            ],

            'parent' => $this->whenLoaded('parent', fn () => $this->parent
                ? [
                    'id' => $this->parent->id,
                    'name' => $this->parent->name,
                    'code' => $this->parent->code,
                ]
                : null),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}