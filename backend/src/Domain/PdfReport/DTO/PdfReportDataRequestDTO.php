<?php

namespace App\Domain\PdfReport\DTO;

class PdfReportDataRequestDTO
{
    // ===== AI GENERATED: __construct =====
    // Purpose: Carry validated PDF report request parameters.
    // Inputs: report type and date range.
    // Returns: initialized request DTO.
    // Flow: Assign each validated request value.
    /**
     * @param string $reportType
     * @param \DateTimeImmutable $startDate
     * @param \DateTimeImmutable $endDate
     * @return void
     */
    public function __construct(
        public string $reportType,
        public \DateTimeImmutable $startDate,
        public \DateTimeImmutable $endDate
    ) {
    }
}
