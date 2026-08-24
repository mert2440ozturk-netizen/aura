<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Website;

class WebsitePolicy
{
    public function before(
        User $user,
        string $ability
    ): ?bool {
        if ($user->role?->name === 'admin') {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->department_id !== null;
    }

    public function view(
        User $user,
        Website $website
    ): bool {
        return $this->sameDepartment($user, $website);
    }

    public function create(User $user): bool
    {
        return $user->department_id !== null;
    }

    public function update(
        User $user,
        Website $website
    ): bool {
        return $this->sameDepartment($user, $website);
    }

    public function delete(
        User $user,
        Website $website
    ): bool {
        return $this->sameDepartment($user, $website);
    }

    public function scan(
        User $user,
        Website $website
    ): bool {
        return $this->sameDepartment($user, $website);
    }

    public function restore(
        User $user,
        Website $website
    ): bool {
        return false;
    }

    public function forceDelete(
        User $user,
        Website $website
    ): bool {
        return false;
    }

    private function sameDepartment(
        User $user,
        Website $website
    ): bool {
        return $user->department_id !== null
            && $user->department_id === $website->department_id;
    }
}
