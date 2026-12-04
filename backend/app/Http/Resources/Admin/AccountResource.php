<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'account_status' => $this->account_status,
            'email_verified' => $this->hasVerifiedEmail(),
            'created_at' => $this->created_at?->toISOString(),
            'last_login_at' => $this->last_login_at?->toISOString(),
            'completion_percent' => $this->studentProfile?->completion_percent,
            'roles' => $this->roles->map->only(['id', 'name', 'slug'])->values(),
        ];
    }
}
