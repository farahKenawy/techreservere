<?php

namespace App\Domain\PdfReport\Contract;

interface PdfReportDataContract
{
    // ===== AI GENERATED: toResponseArray =====
    // Purpose: Expose the stable PDF report response shape.
    // Inputs: none.
    // Returns: normalized response contract fields.
    // Flow: Map the DTO to its transport representation.
    /**
     * @return array{reportType: string, reportData: array<string, mixed>}
     */
    public function toResponseArray(): array;
}
