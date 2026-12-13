<?php

namespace App\Policies;

use App\Models\User;

class PublicCatalogCasePolicy
{
    public function manage(User $user): bool
    {
        return in_array($user->role, ['editor', 'admin'], true);
    }
}
