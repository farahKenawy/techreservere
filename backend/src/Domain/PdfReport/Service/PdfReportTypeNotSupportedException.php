<?php

namespace App\Domain\PdfReport\Service;

final class PdfReportTypeNotSupportedException extends \DomainException
{
    // ===== AI GENERATED: __construct =====
    // Purpose: Identify unsupported PDF report types.
    // Inputs: none.
    // Returns: initialized domain exception.
    // Flow: Supply a safe, domain-specific message.
    /**
     * @return void
     */
    public function __construct()
    {
        parent::__construct('The requested PDF report type is not supported.');
    }
}
