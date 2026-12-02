<?php

namespace App\Policies;

use App\Models\User;


class UserPolicy
{
    public function moderate(User $admin, User $target): bool
    {
        return $admin->role === 'gestor'
            && $target->role !== 'gestor'
            && $admin->id !== $target->id;
    }

    public function verify(User $admin, User $target): bool
    {
        return $this->moderate($admin, $target) && $target->role === 'productor';
    }
}
