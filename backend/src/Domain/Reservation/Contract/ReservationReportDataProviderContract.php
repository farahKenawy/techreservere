<?php

namespace App\Domain\Reservation\Contract;

use App\Domain\Reservation\DTO\ReservationResponseDTO;

interface ReservationReportDataProviderContract
{
    // ===== AI GENERATED: getAllReservations =====
    // Purpose: Expose report-ready reservation DTOs.
    // Inputs: none.
    // Returns: reservation response DTO list.
    // Flow: Delegate retrieval to the reservation domain.
    /**
     * @return ReservationResponseDTO[]
     */
    public function getAllReservations(): array;
}
