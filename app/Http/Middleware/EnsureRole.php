<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi rute berdasarkan peran internal (`instruktur`/`peserta`).
 *
 * Dipakai setelah `auth:sanctum`, contoh: `->middleware(['auth:sanctum', 'role:instruktur'])`.
 * Pemetaan peran LMS (`Dosen`/`Mahasiswa`) tetap berada di seam migrasi, bukan di sini.
 */
class EnsureRole
{
    use ApiResponse;

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return $this->errorResponse('Autentikasi diperlukan.', null, 401);
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            return $this->errorResponse('Akses ditolak. Peran tidak memiliki izin untuk aksi ini.', null, 403);
        }

        return $next($request);
    }
}
