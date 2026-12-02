<?php

namespace App\Domain\Venue\Contract;

use App\Domain\Venue\DTO\VenueResponseDTO;

interface VenueReportDataProviderContract
{
    // ===== AI GENERATED: getVenuesForReport =====
    // Purpose: Expose report-ready venue records.
    // Inputs: none.
    // Returns: venue response DTO list.
    // Flow: Delegate retrieval to the venue domain.
    /**
     * @return VenueResponseDTO[]
     */
    public function getVenuesForReport(): array;
}
