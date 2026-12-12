<?php

namespace App\Policies;

use App\Models\Skripsi;
use App\Models\User;

class SkripsiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isDewanSkripsi() || $user->hasGlobalMonitoringAccess();
    }

    public function view(User $user, Skripsi $skripsi): bool
    {
        return $user->isDewanSkripsi()
            || $user->hasGlobalMonitoringAccess()
            || (int) $skripsi->mahasiswa_id === (int) $user->id
            || in_array((int) $user->id, [
                (int) $skripsi->pembimbing_1_id,
                (int) $skripsi->pembimbing_2_id,
                (int) $skripsi->penguji_1_id,
                (int) $skripsi->penguji_2_id,
                (int) $skripsi->penguji_3_id,
            ], true);
    }

    public function manageDewanWorkflow(User $user, ?Skripsi $skripsi = null): bool
    {
        return $user->isDewanSkripsi() || $user->isAdmin();
    }

    public function viewLogbookReadOnly(User $user): bool
    {
        return $user->isDewanSkripsi() || $user->hasGlobalMonitoringAccess();
    }

    public function editDosenReview(User $user): bool
    {
        return $user->isDosen() || $user->isAdmin();
    }

    public function accessGkmPerwalian(User $user): bool
    {
        return $user->isGkm() || $user->hasGlobalMonitoringAccess();
    }
}
