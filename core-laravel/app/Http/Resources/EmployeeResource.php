<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Employee */
class EmployeeResource extends JsonResource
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
            'employee_code' => $this->employee_code,
            'full_name' => $this->full_name,
            'department' => $this->department,
            'position' => $this->position,
            'phone' => $this->phone,
            'hire_date' => $this->hire_date?->toDateString(),
            'status' => $this->status,
            'user' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'work_site' => $this->whenLoaded('workSite', fn (): array => [
                'id' => $this->workSite->id,
                'name' => $this->workSite->name,
            ]),
        ];
    }
}
