<?php

namespace App\Domain\Analytics\Contract;

interface AnalyticsReportDataProviderContract
{
    // ===== AI GENERATED: getAdminReportsAnalytics =====
    // Purpose: Retrieve normalized report analytics.
    // Inputs: inclusive report date range.
    // Returns: analytics report data.
    // Flow: Delegate computation to the analytics domain.
    /**
     * @param \DateTimeImmutable $startDate
     * @param \DateTimeImmutable $endDate
     * @return array<string, mixed>
     */
    public function getAdminReportsAnalytics(\DateTimeImmutable $startDate, \DateTimeImmutable $endDate): array;
}
