<?php

namespace App\Modules\Organization\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationalPositionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organizational_unit_id' => $this->organizational_unit_id,
            'title' => $this->title,
            'code' => $this->code,
            'description' => $this->description,
            'status' => $this->status?->value,

            'organizational_unit' => $this->whenLoaded(
                'organizationalUnit',
                fn () => [
                    'id' => $this->organizationalUnit->id,
                    'name' => $this->organizationalUnit->name,
                    'code' => $this->organizationalUnit->code,
                    'company_id' => $this->organizationalUnit->company_id,
                ]
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}