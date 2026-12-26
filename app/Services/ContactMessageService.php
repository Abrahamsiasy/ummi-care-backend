<?php

namespace App\Services;

use App\Models\ContactMessage;

class ContactMessageService
{
    /**
     * @param  array{name: string, organisation: string, organisation_type?: string|null, interested_in?: string|null, email: string, message: string}  $data
     */
    public function store(array $data, ?string $ipAddress = null): ContactMessage
    {
        return ContactMessage::query()->create([
            'name' => $data['name'],
            'organisation' => $data['organisation'],
            'organisation_type' => $data['organisation_type'] ?? null,
            'interested_in' => $data['interested_in'] ?? null,
            'email' => $data['email'],
            'message' => $data['message'],
            'ip_address' => $ipAddress,
        ]);
    }
}
