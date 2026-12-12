<?php

namespace App\Policies;

use App\Models\SkripsiDokumen;
use App\Models\User;

class SkripsiDokumenPolicy
{
    public function view(User $user, SkripsiDokumen $skripsiDokumen): bool
    {
        return $user->isDewanSkripsi()
            || $user->hasGlobalMonitoringAccess()
            || (int) $skripsiDokumen->mahasiswa_id === (int) $user->id
            || (int) $skripsiDokumen->dosen_pembimbing_id === (int) $user->id;
    }

    /**
     * Dewan Skripsi bersifat read-only terhadap anotasi dan catatan review Dosen.
     */
    public function updateReview(User $user, SkripsiDokumen $skripsiDokumen): bool
    {
        if ($user->isDewanSkripsi()) {
            return false;
        }

        return ($user->isDosen() && (int) $skripsiDokumen->dosen_pembimbing_id === (int) $user->id)
            || $user->isAdmin();
    }
}
