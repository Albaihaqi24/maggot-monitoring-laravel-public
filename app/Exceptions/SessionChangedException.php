<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SessionChangedException extends HttpException
{
    public const NOTICE = 'Sesi akun telah berubah atau berakhir, termasuk jika Anda login di tab lain. Periksa akun aktif sebelum melanjutkan. Isian yang belum disimpan tidak dikirim.';

    public function __construct()
    {
        parent::__construct(409, 'Sesi akun berubah.');
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->hasHeader('X-Livewire') || $request->expectsJson()) {
            return response()->json(['code' => 'SESSION_CHANGED'], 409)
                ->header('Cache-Control', 'private, no-store');
        }

        return redirect()->route('session.recover')->header('Cache-Control', 'private, no-store');
    }
}
