<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;
use App\Services\AccessService;

class InvitationPolicy
{
    public function view(User $user, Invitation $invitation): bool
    {
        return $invitation->user_id === $user->id;
    }

    public function update(User $user, Invitation $invitation): bool
    {
        return $invitation->user_id === $user->id;
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $invitation->user_id === $user->id;
    }

    public function publish(User $user, Invitation $invitation): bool
    {
        return $invitation->user_id === $user->id
            && app(AccessService::class)->hasTemplateAccess($user->id, $invitation->template);
    }

    public function create(User $user): bool
    {
        return true;
    }
}
