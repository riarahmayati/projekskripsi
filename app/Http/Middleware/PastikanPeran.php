<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi halaman hanya untuk peran tertentu.
 *
 * Pemakaian di routes: ->middleware('peran:poktan') atau ->middleware('peran:poktan,gapoktan')
 */
class PastikanPeran
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$daftarPeran): Response
    {
        if (! in_array($request->user()?->peran, $daftarPeran, true)) {
            abort(403, 'Halaman ini tidak tersedia untuk peran Anda.');
        }

        return $next($request);
    }
}