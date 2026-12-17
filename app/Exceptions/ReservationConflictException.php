<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Jadwal bentrok dengan reservasi lain yang sudah disetujui (HTTP 409). */
class ReservationConflictException extends ReservationException
{
    public function __construct(string $message, protected array $recommendations = [])
    {
        parent::__construct($message, 409);
    }

    public function recommendations(): array
    {
        return $this->recommendations;
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->getMessage(),
                'recommendations' => $this->recommendations,
            ], $this->statusCode);
        }

        return back()
            ->withInput()
            ->withErrors(['reservasi' => $this->getMessage()])
            ->with('conflict_recommendations', $this->recommendations);
    }
}
