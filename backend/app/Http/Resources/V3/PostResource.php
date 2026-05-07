<?php

namespace App\Http\Resources\V3;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'company_name' => $this->company?->name,
            'site_id' => $this->site_id,
            'site_name' => $this->site?->name,
            'zone_id' => $this->zone_id,
            'zone_name' => $this->zone?->name,
            'service_contract_id' => $this->service_contract_id,
            'service_contract_name' => $this->serviceContract?->name,
            'legacy_work_point_id' => $this->legacy_work_point_id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'allowed_radius_meters' => $this->allowed_radius_meters,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
