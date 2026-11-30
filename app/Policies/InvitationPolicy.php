<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;
use App\Models\UserTemplateAccess;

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
            && UserTemplateAccess::query()
                ->where('user_id', $user->id)
                ->where('template_id', $invitation->template_id)
                ->exists();
    }

    public function create(User $user): bool
    {
        return true;
    }
}
