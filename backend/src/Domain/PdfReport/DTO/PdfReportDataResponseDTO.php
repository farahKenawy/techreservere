<?php

namespace App\Domain\PdfReport\DTO;

use App\Domain\PdfReport\Contract\PdfReportDataContract;

class PdfReportDataResponseDTO implements PdfReportDataContract
{
    // ===== AI GENERATED: __construct =====
    // Purpose: Carry the stable PDF report response shape.
    // Inputs: report type and normalized payload.
    // Returns: initialized response DTO.
    // Flow: Store response contract fields.
    /**
     * @param string $reportType
     * @param array<string, mixed> $reportData
     * @return void
     */
    public function __construct(
        public string $reportType,
        public array $reportData
    ) {
    }

    // ===== AI GENERATED: toResponseArray =====
    // Purpose: Convert the response DTO to its API contract.
    // Inputs: none.
    // Returns: normalized report type and data.
    // Flow: Return the two explicitly defined fields.
    /**
     * @return array{reportType: string, reportData: array<string, mixed>}
     */
    public function toResponseArray(): array
    {
        return [
            'reportType' => $this->reportType,
            'reportData' => $this->reportData,
        ];
    }
}
