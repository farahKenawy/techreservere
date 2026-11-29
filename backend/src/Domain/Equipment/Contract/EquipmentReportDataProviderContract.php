<?php

namespace App\Domain\Equipment\Contract;

use App\Domain\Equipment\DTO\EquipmentResponseDTO;

interface EquipmentReportDataProviderContract
{
    // ===== AI GENERATED: getAllEquipment =====
    // Purpose: Expose report-ready equipment DTOs.
    // Inputs: none.
    // Returns: equipment response DTO list.
    // Flow: Delegate retrieval to the equipment domain.
    /**
     * @return EquipmentResponseDTO[]
     */
    public function getAllEquipment(): array;
}
