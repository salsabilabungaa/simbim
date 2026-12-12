<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $users = DB::table('users')
            ->where('email', 'like', '%@simbim.ac.id')
            ->orWhere('email', 'like', '%@upi.edu')
            ->get(['id', 'email']);

        foreach ($users as $user) {
            $localPart = Str::before($user->email, '@');
            $newEmail = $localPart.'@gmail.com';

            $exists = DB::table('users')
                ->where('email', $newEmail)
                ->where('id', '!=', $user->id)
                ->exists();

            if (! $exists) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['email' => $newEmail]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
