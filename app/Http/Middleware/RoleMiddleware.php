<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $allowedRoles = [];
        foreach ($roles as $roleItem) {
            foreach (explode(',', $roleItem) as $subRole) {
                $trimmed = trim($subRole);
                if ($trimmed !== '') {
                    $allowedRoles[] = $trimmed;
                }
            }
        }

        // Super Admin (Kepala Prodi) berwenang memantau seluruh role yang ada secara lintas portal
        if ($user->role === 'super_admin') {
            if (in_array('super_admin', $allowedRoles, true) || $request->isMethod('GET') || $request->isMethod('HEAD')) {
                return $next($request);
            }

            abort(403, 'Role Kepala Prodi (Super Admin) hanya bersifat pemantau pada portal ini.');
        }

        // Admin memiliki hak akses global ke semua halaman role operasional lainnya (kecuali Super Admin)
        if ($user->role === 'admin' && ! in_array('super_admin', $allowedRoles, true)) {
            return $next($request);
        }

        if (! in_array($user->role, $allowedRoles, true)) {
            return match ($user->role) {
                'super_admin' => redirect()->route('super-admin.beranda'),
                'admin' => redirect()->route('admin.beranda'),
                'dosen' => redirect()->route('dosen.beranda'),
                'dewan_skripsi' => redirect()->route('dewan-skripsi.beranda'),
                'gkm' => redirect()->route('gkm.beranda'),
                default => redirect()->route('mahasiswa.beranda'),
            };
        }

        return $next($request);
    }
}
