<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Surat;
use App\Models\User;

class SuratPolicy
{
    /**
     * Determine whether the user can approve the medical letter.
     */
    public function approve(User $user, Surat $surat): bool
    {
        return $surat->canBeApprovedBy($user);
    }
}
