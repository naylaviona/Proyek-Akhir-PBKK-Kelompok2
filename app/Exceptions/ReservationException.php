<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Kesalahan aturan bisnis reservasi yang "diharapkan" (bukan bug).
 * Dirender otomatis oleh Laravel: kembali ke form dengan pesan error,
 * atau JSON jika klien meminta JSON.
 */
class ReservationException extends RuntimeException
{
    public function __construct(string $message, protected int $statusCode = 422)
    {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], $this->statusCode);
        }

        return back()->withInput()->withErrors(['reservasi' => $this->getMessage()]);
    }
}
