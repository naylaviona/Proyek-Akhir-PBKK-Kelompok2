<?php

namespace App\Exceptions;

/** Jadwal bentrok dengan reservasi lain yang sudah disetujui (HTTP 409). */
class ReservationConflictException extends ReservationException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 409);
    }
}
