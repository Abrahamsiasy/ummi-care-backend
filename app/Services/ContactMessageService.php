<?php

namespace App\Services;

use App\Models\ContactMessage;

class ContactMessageService
{
    /**
     * @param  array{name: string, organisation: string, email: string, message: string}  $data
     */
    public function store(array $data, ?string $ipAddress = null): ContactMessage
    {
        return ContactMessage::query()->create([
            'name' => $data['name'],
            'organisation' => $data['organisation'],
            'email' => $data['email'],
            'message' => $data['message'],
            'ip_address' => $ipAddress,
        ]);
    }
}
