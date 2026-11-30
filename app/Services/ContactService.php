<?php

namespace App\Services;

use App\Models\ContactMessage;

class ContactService
{
    public function store(array $data): ContactMessage
    {
        return ContactMessage::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'subject' => isset($data['subject']) ? trim($data['subject']) : null,
            'message' => trim($data['message']),
            'status' => 'new',
        ]);
    }
}
