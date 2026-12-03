<?php

namespace App\Domain\PdfReport\Service;

use App\Domain\Account\Contract\AcceptedAccountReportDataProviderContract;
use App\Domain\Analytics\Contract\AnalyticsReportDataProviderContract;
use App\Domain\Equipment\Contract\EquipmentReportDataProviderContract;
use App\Domain\Equipment\DTO\EquipmentResponseDTO;
use App\Domain\PdfReport\DTO\PdfReportDataRequestDTO;
use App\Domain\PdfReport\DTO\PdfReportDataResponseDTO;
use App\Domain\Reservation\Contract\ReservationReportDataProviderContract;
use App\Domain\Reservation\DTO\ReservationResponseDTO;
use App\Domain\Venue\Contract\VenueReportDataProviderContract;
use App\Domain\Venue\DTO\VenueResponseDTO;

class PdfReportDataService
{
    // ===== AI MODIFIED: __construct =====
    // Purpose: Inject report providers from each required domain.
    // Inputs: analytics, reservation, equipment, account, and venue contracts.
    // Returns: initialized service.
    // Flow: Store each domain provider.
    /**
     * @param AnalyticsReportDataProviderContract $analyticsReportDataProvider
     * @param ReservationReportDataProviderContract $reservationReportDataProvider
     * @param EquipmentReportDataProviderContract $equipmentReportDataProvider
     * @param AcceptedAccountReportDataProviderContract $accountReportDataProvider
     * @param VenueReportDataProviderContract $venueReportDataProvider
     * @return void
     */
    public function __construct(
        private readonly AnalyticsReportDataProviderContract $analyticsReportDataProvider,
        private readonly ReservationReportDataProviderContract $reservationReportDataProvider,
        private readonly EquipmentReportDataProviderContract $equipmentReportDataProvider,
        private readonly AcceptedAccountReportDataProviderContract $accountReportDataProvider,
        private readonly VenueReportDataProviderContract $venueReportDataProvider
    ) {
    }

    /**
     * @function getPdfReportData
     * @description Loads one authorized report dataset through domain contracts.
     * @param PdfReportDataRequestDTO $requestDTO
     * @return PdfReportDataResponseDTO
     * @throws PdfReportTypeNotSupportedException
     */
    // ===== AI MODIFIED: getPdfReportData =====
    // Purpose: Select and normalize the requested report dataset.
    // Inputs: validated report type and date range.
    // Returns: stable PDF report response DTO.
    // Flow: Delegate to the matching domain contract, then wrap.
    public function getPdfReportData(PdfReportDataRequestDTO $requestDTO): PdfReportDataResponseDTO
    {
        $reportData = match ($requestDTO->reportType) {
            'analytics' => $this->buildAnalyticsReportData($requestDTO),
            'reservations' => $this->buildReservationReportData($requestDTO),
            'inventory' => $this->buildEquipmentReportData(),
            'accounts' => $this->buildAccountReportData(),
            'facilities' => $this->buildFacilityReportData(),
            default => throw new PdfReportTypeNotSupportedException(),
        };

        return new PdfReportDataResponseDTO($requestDTO->reportType, $reportData);
    }

    /**
     * @param PdfReportDataRequestDTO $requestDTO
     * @return array<string, mixed>
     */
    // ===== AI MODIFIED: buildReservationReportData =====
    // Purpose: Filter and minimize reservation report rows.
    // Inputs: report date range.
    // Returns: report-safe reservation records.
    // Flow: Map DTOs, filter by event date, return rows.
    private function buildReservationReportData(PdfReportDataRequestDTO $requestDTO): array
    {
        $reservationRows = array_map(
            static function (ReservationResponseDTO $reservationDTO): array {
                $reservationRecord = $reservationDTO->toResponseArray();

                return [
                    'reservationIdentifier' => $reservationRecord['reservationIdentifier'],
                    'reservationCode' => $reservationRecord['reservationCode'],
                    'borrowerFirstName' => $reservationRecord['borrowerFirstName'],
                    'borrowerLastName' => $reservationRecord['borrowerLastName'],
                    'borrowerFullName' => $reservationRecord['borrowerFullName'],
                    'organizationName' => $reservationRecord['organizationName'],
                    'eventDateTime' => $reservationRecord['eventDateTime'],
                    'currentStatus' => $reservationRecord['currentStatus'],
                ];
            },
            $this->reservationReportDataProvider->getAllReservations()
        );
        $startDate = $requestDTO->startDate->format('Y-m-d');
        $endDate = $requestDTO->endDate->format('Y-m-d');

        $filteredRows = array_values(array_filter(
            $reservationRows,
            static function (array $reservationRow) use ($startDate, $endDate): bool {
                $eventDate = substr((string) ($reservationRow['eventDateTime'] ?? ''), 0, 10);
                return $eventDate === '' || ($eventDate >= $startDate && $eventDate <= $endDate);
            }
        ));

        $pendingCount = count(array_filter(
            $filteredRows,
            static fn (array $reservationRow): bool => str_contains(strtolower($reservationRow['currentStatus']), 'pending')
        ));
        $approvedCount = count(array_filter(
            $filteredRows,
            static fn (array $reservationRow): bool => in_array(
                strtolower($reservationRow['currentStatus']),
                ['approved', 'prepared', 'deployed'],
                true
            )
        ));
        $completedCount = count(array_filter(
            $filteredRows,
            static fn (array $reservationRow): bool => in_array(
                strtolower($reservationRow['currentStatus']),
                ['completed', 'returned'],
                true
            )
        ));
        $reservationCount = count($filteredRows);
        $pendingRate = $reservationCount > 0 ? (int) round(($pendingCount / $reservationCount) * 100) : 0;
        $reportDistribution = $this->buildReportDistribution($filteredRows, 'currentStatus');
        $periodLabel = $this->formatReportPeriod($requestDTO);
        $leadingStatus = $reportDistribution[0]['label'] ?? '';
        $interpretations = [
            $reservationCount > 0
                ? sprintf(
                    'TLDR: %d reservations fall within the selected period. %d (%d%%) are pending, %d are approved or active, and %d are completed or returned. %s Interpretation: prioritize pending requests approaching their event dates and monitor completion of active reservations.',
                    $reservationCount,
                    $pendingCount,
                    $pendingRate,
                    $approvedCount,
                    $completedCount,
                    $leadingStatus !== '' ? $leadingStatus . ' is the largest status group.' : ''
                )
                : 'No reservation events were found in the selected period. Interpretation: widen the reporting dates or refresh the data before drawing conclusions about request volume.',
            sprintf(
                'What the register shows: %d reservation records with requester, organization, event date, and current status. %s Interpretation: use event dates and status to plan review and fulfillment workload.',
                $reservationCount,
                $pendingCount > 0 ? $pendingCount . ' requests still require review.' : 'No requests are currently marked pending.'
            ),
            sprintf(
                'Coverage: the report includes reservations dated %s. Records outside this period are excluded. %s Interpretation: compare this distribution with prior periods to identify changes in demand or processing backlog.',
                $periodLabel,
                $reportDistribution !== []
                    ? $reportDistribution[0]['label'] . ' accounts for ' . $reportDistribution[0]['percent'] . '% of listed requests.'
                    : 'No status distribution is available.'
            ),
            $pendingRate >= 35
                ? sprintf(
                    'Recommended review: the pending share is %d%%, so review the pending queue and upcoming event dates first. Check for missing information or scheduling conflicts before approving requests.',
                    $pendingRate
                )
                : sprintf(
                    'Recommended review: %d requests are pending and %d are approved or active. Continue standard review and preparation checks, and follow each reservation through return or completion.',
                    $pendingCount,
                    $approvedCount
                ),
        ];

        return [
            'reservations' => $filteredRows,
            'reportPresentation' => $this->buildReportPresentation(
                [
                    ['label' => 'Total requests', 'value' => $reservationCount, 'note' => 'Within the reporting period'],
                    ['label' => 'Pending', 'value' => $pendingCount, 'note' => 'Awaiting a decision'],
                    ['label' => 'Approved / active', 'value' => $approvedCount, 'note' => 'Approved, prepared, or deployed'],
                    ['label' => 'Completed', 'value' => $completedCount, 'note' => 'Completed or returned'],
                ],
                $reportDistribution,
                $interpretations,
                $reservationCount
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    // ===== AI MODIFIED: buildEquipmentReportData =====
    // Purpose: Minimize equipment report fields.
    // Inputs: none.
    // Returns: report-safe equipment records.
    // Flow: Map equipment DTO fields to the report contract.
    private function buildEquipmentReportData(): array
    {
        $equipmentRows = array_map(
            static function (EquipmentResponseDTO $equipmentDTO): array {
                $equipmentRecord = $equipmentDTO->toResponseArray();

                return [
                    'equipmentIdentifier' => $equipmentRecord['equipmentIdentifier'],
                    'equipmentName' => $equipmentRecord['equipmentName'],
                    'equipmentCategory' => $equipmentRecord['equipmentCategory'],
                    'categoryName' => $equipmentRecord['categoryName'],
                    'assetId' => $equipmentRecord['assetId'],
                    'totalQuantity' => $equipmentRecord['totalQuantity'],
                    'availableQuantity' => $equipmentRecord['availableQuantity'],
                    'reservedQuantity' => $equipmentRecord['reservedQuantity'],
                    'underMaintenanceQuantity' => $equipmentRecord['underMaintenanceQuantity'],
                    'operationalStatus' => $equipmentRecord['operationalStatus'] ?: $equipmentRecord['equipmentState'],
                    'equipmentState' => $equipmentRecord['equipmentState'],
                ];
            },
            $this->equipmentReportDataProvider->getAllEquipment()
        );

        $equipmentCount = count($equipmentRows);
        $totalUnits = array_sum(array_column($equipmentRows, 'totalQuantity'));
        $availableUnits = array_sum(array_column($equipmentRows, 'availableQuantity'));
        $maintenanceUnits = array_sum(array_column($equipmentRows, 'underMaintenanceQuantity'));
        $lowAvailabilityCount = count(array_filter(
            $equipmentRows,
            static fn (array $equipmentRow): bool => $equipmentRow['totalQuantity'] > 0
                && ($equipmentRow['availableQuantity'] / $equipmentRow['totalQuantity']) <= 0.2
        ));
        $categoryTotals = [];
        foreach ($equipmentRows as $equipmentRow) {
            $categoryLabel = $equipmentRow['equipmentCategory'] ?: $equipmentRow['categoryName'] ?: 'Other';
            $categoryTotals[$categoryLabel] = ($categoryTotals[$categoryLabel] ?? 0) + $equipmentRow['totalQuantity'];
        }
        arsort($categoryTotals);
        $topCategory = (string) (array_key_first($categoryTotals) ?? '');
        $availabilityRate = $totalUnits > 0 ? (int) round(($availableUnits / $totalUnits) * 100) : 0;
        $reportDistribution = $this->buildReportDistribution($equipmentRows, 'operationalStatus');
        $interpretations = [
            $equipmentCount > 0
                ? sprintf(
                    'TLDR: %d equipment records cover %d units. %d units (%d%%) are available and %d are under maintenance. %d records have availability at or below 20%%. Interpretation: prioritize low-availability equipment and maintenance returns when preparing for upcoming requests.',
                    $equipmentCount,
                    $totalUnits,
                    $availableUnits,
                    $availabilityRate,
                    $maintenanceUnits,
                    $lowAvailabilityCount
                )
                : 'No inventory records are available. Interpretation: refresh the equipment list or add inventory records before using this report for readiness decisions.',
            sprintf(
                'What the register shows: equipment quantities by item, category, and operational status. %s Interpretation: compare available and reserved units against expected demand, and investigate records with low stock or maintenance needs.',
                $topCategory !== '' ? $topCategory . ' is the most represented category in this report.' : 'No leading category is available.'
            ),
            sprintf(
                'Coverage: %d equipment records are included, representing %d tracked units. The register reports total, available, reserved, maintenance, and operational status fields. Interpretation: reconcile quantity changes with physical inventory before acting on the summary.',
                $equipmentCount,
                $totalUnits
            ),
            $lowAvailabilityCount > 0
                ? sprintf(
                    'Recommended review: %d equipment records have 20%% or less availability. Check their reservation schedule, maintenance state, and replacement needs before the next high-demand period.',
                    $lowAvailabilityCount
                )
                : 'Recommended review: no equipment item is at or below the 20% availability threshold. Maintain routine stock checks and monitor reservation pressure and maintenance changes.',
        ];

        return [
            'equipment' => $equipmentRows,
            'reportPresentation' => $this->buildReportPresentation(
                [
                    ['label' => 'Equipment records', 'value' => $equipmentCount, 'note' => 'Tracked inventory items'],
                    ['label' => 'Total units', 'value' => $totalUnits, 'note' => 'Units across all records'],
                    ['label' => 'Available', 'value' => $availableUnits, 'note' => 'Ready for reservation'],
                    ['label' => 'In maintenance', 'value' => $maintenanceUnits, 'note' => 'Currently unavailable'],
                ],
                $reportDistribution,
                $interpretations,
                $equipmentCount
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    // ===== AI MODIFIED: buildAccountReportData =====
    // Purpose: Exclude sensitive fields from account reports.
    // Inputs: none.
    // Returns: report-safe account records.
    // Flow: Select only fields used by the report.
    private function buildAccountReportData(): array
    {
        $accountRows = array_map(
            static fn (array $accountRecord): array => [
                'accountIdentifier' => $accountRecord['accountIdentifier'] ?? null,
                'firstName' => $accountRecord['firstName'] ?? '',
                'lastName' => $accountRecord['lastName'] ?? '',
                'emailAddress' => $accountRecord['emailAddress'] ?? '',
                'roleDesignation' => ($accountRecord['roleDesignation'] ?? '') !== ''
                    ? $accountRecord['roleDesignation']
                    : ($accountRecord['accountType'] ?? 'Unassigned'),
                'accountType' => $accountRecord['accountType'] ?? '',
                'isActive' => $accountRecord['isActive'] ?? false,
                'createdTimestamp' => $accountRecord['createdTimestamp'] ?? null,
            ],
            $this->accountReportDataProvider->getAcceptedAccounts()
        );

        $accountCount = count($accountRows);
        $activeCount = count(array_filter(
            $accountRows,
            static fn (array $accountRecord): bool => $accountRecord['isActive'] !== false
        ));
        $inactiveCount = $accountCount - $activeCount;
        $roleCount = count(array_unique(array_filter(
            array_column($accountRows, 'roleDesignation')
        )));
        $activeRate = $accountCount > 0 ? (int) round(($activeCount / $accountCount) * 100) : 0;
        $reportDistribution = $this->buildReportDistribution($accountRows, 'roleDesignation');
        $dominantRole = $reportDistribution[0]['label'] ?? 'No role group';
        $interpretations = [
            $accountCount > 0
                ? sprintf(
                    'TLDR: %d accepted accounts are listed across %d role groups. %d accounts (%d%%) are active and %d are inactive. %s is the largest group. Interpretation: review inactive accounts and confirm access still matches current responsibilities.',
                    $accountCount,
                    $roleCount,
                    $activeCount,
                    $activeRate,
                    $inactiveCount,
                    $dominantRole
                )
                : 'No accepted accounts are available in this report. Interpretation: refresh the account directory before reviewing role coverage or access status.',
            sprintf(
                'What the register shows: account identifier, name, email, assigned role, access state, and creation date for %d accounts. %s Interpretation: confirm role assignments and account ownership with the relevant department.',
                $accountCount,
                $inactiveCount > 0 ? $inactiveCount . ' accounts currently have access disabled.' : 'All listed accounts currently have access enabled.'
            ),
            sprintf(
                'Coverage: %d accepted account records across %d distinct role groups. This report does not include pending signup requests. Interpretation: use the accepted-account register for current access review, and review pending requests separately.',
                $accountCount,
                $roleCount
            ),
            $inactiveCount > 0
                ? sprintf(
                    'Recommended review: check the %d inactive accounts for outdated access and confirm any reactivation requests with an administrator. Review privileged roles periodically.',
                    $inactiveCount
                )
                : 'Recommended review: no inactive accounts were found. Continue periodic checks of privileged roles and remove access promptly when responsibilities change.',
        ];

        return [
            'accounts' => $accountRows,
            'reportPresentation' => $this->buildReportPresentation(
                [
                    ['label' => 'Total accounts', 'value' => $accountCount, 'note' => 'Accepted account records'],
                    ['label' => 'Active', 'value' => $activeCount, 'note' => 'Access currently enabled'],
                    ['label' => 'Inactive', 'value' => $inactiveCount, 'note' => 'Access currently disabled'],
                    ['label' => 'Role groups', 'value' => $roleCount, 'note' => 'Distinct assigned roles'],
                ],
                $reportDistribution,
                $interpretations,
                $accountCount
            ),
        ];
    }

    /**
     * @function buildFacilityReportData
     * @description Builds a report-safe facility and venue register.
     * @return array<string, mixed>
     */
    // ===== AI GENERATED: buildFacilityReportData =====
    // Purpose: Summarize venue location, capacity, and current status.
    // Inputs: venue response DTOs from the venue domain.
    // Returns: normalized venue records and presentation summaries.
    // Flow: Map safe fields, calculate status groups, build narratives.
    private function buildFacilityReportData(): array
    {
        $venueRows = array_map(
            static function (VenueResponseDTO $venueDTO): array {
                $venueRecord = $venueDTO->toResponseArray();

                return [
                    'venueIdentifier' => $venueRecord['venueIdentifier'],
                    'venueName' => $venueRecord['venueName'],
                    'venueLocation' => $venueRecord['venueLocation'],
                    'floorLevel' => $venueRecord['floorLevel'],
                    'capacityLimit' => $venueRecord['capacityLimit'],
                    'availabilityDate' => $venueRecord['availabilityDate'],
                    'operationalStatus' => $venueRecord['operationalStatus'] ?: 'Unknown',
                    'availabilityStatus' => $venueRecord['availabilityStatus'] ?: 'Unknown',
                ];
            },
            $this->venueReportDataProvider->getVenuesForReport()
        );

        $venueCount = count($venueRows);
        $availableCount = count(array_filter(
            $venueRows,
            static fn (array $venueRow): bool => strtolower($venueRow['availabilityStatus']) === 'available'
        ));
        $unavailableCount = $venueCount - $availableCount;
        $operationalCount = count(array_filter(
            $venueRows,
            static fn (array $venueRow): bool => strtolower($venueRow['operationalStatus']) === 'active'
        ));
        $totalCapacity = array_sum(array_map(
            static fn (array $venueRow): int => (int) ($venueRow['capacityLimit'] ?? 0),
            $venueRows
        ));
        $availabilityRate = $venueCount > 0 ? (int) round(($availableCount / $venueCount) * 100) : 0;
        $reportDistribution = $this->buildReportDistribution($venueRows, 'availabilityStatus');
        $leadingStatus = $reportDistribution[0]['label'] ?? 'No availability group';
        $interpretations = [
            $venueCount > 0
                ? sprintf(
                    'TLDR: %d facilities and venues are listed. %d (%d%%) are currently available and %d are unavailable, with a combined stated capacity of %d. %s Interpretation: review unavailable venues before confirming new bookings.',
                    $venueCount,
                    $availableCount,
                    $availabilityRate,
                    $unavailableCount,
                    $totalCapacity,
                    $leadingStatus . ' is the largest availability group.'
                )
                : 'No facilities or venues are available in this report. Interpretation: add venue records or refresh the report before reviewing facility capacity.',
            sprintf(
                'What the register shows: venue name, location, floor, capacity, operational status, and current availability for %d records. %d venues are operational. Interpretation: compare venue capacity and status with upcoming facility needs.',
                $venueCount,
                $operationalCount
            ),
            sprintf(
                'Coverage: %d venue records with a combined stated capacity of %d. Availability is a current status snapshot and is not filtered by the report date range. Interpretation: confirm venue status with facility staff before scheduling.',
                $venueCount,
                $totalCapacity
            ),
            $unavailableCount > 0
                ? sprintf(
                    'Recommended review: investigate the %d unavailable venues and confirm any operational restrictions or availability dates before assigning them to events.',
                    $unavailableCount
                )
                : 'Recommended review: all listed venues are available. Continue routine inspections and verify capacity and operational status before each event.',
        ];

        return [
            'venues' => $venueRows,
            'reportPresentation' => $this->buildReportPresentation(
                [
                    ['label' => 'Total venues', 'value' => $venueCount, 'note' => 'Registered facilities'],
                    ['label' => 'Available', 'value' => $availableCount, 'note' => 'Currently available venues'],
                    ['label' => 'Operational', 'value' => $operationalCount, 'note' => 'Active venue records'],
                    ['label' => 'Total capacity', 'value' => $totalCapacity, 'note' => 'Combined stated capacity'],
                ],
                $reportDistribution,
                $interpretations,
                $venueCount
            ),
        ];
    }

    /**
     * @function buildAnalyticsReportData
     * @description Adds backend-generated PDF interpretations to analytics data.
     * @param PdfReportDataRequestDTO $requestDTO
     * @return array<string, mixed>
     */
    // ===== AI GENERATED: buildAnalyticsReportData =====
    // Purpose: Normalize analytics report presentation values.
    // Inputs: requested report date range.
    // Returns: analytics payload and PDF presentation data.
    // Flow: Load analytics, calculate risk score, generate notes.
    private function buildAnalyticsReportData(PdfReportDataRequestDTO $requestDTO): array
    {
        $analyticsData = $this->analyticsReportDataProvider->getAdminReportsAnalytics(
            $requestDTO->startDate,
            $requestDTO->endDate
        );
        $forecastSeries = $analyticsData['forecast']['forecastSeries'] ?? [];
        $demandValues = array_map(
            static fn (array $forecastEntry): float => (float) (
                $forecastEntry['value'] ?? $forecastEntry['count'] ?? $forecastEntry['forecast'] ?? 0
            ),
            is_array($forecastSeries) ? $forecastSeries : []
        );
        $riskBands = $analyticsData['riskDistribution']['bands'] ?? [];
        $summaryData = $analyticsData['summary'] ?? [];
        $totalEquipment = (int) ($summaryData['totalEquipment'] ?? 0);
        $classifiedRiskCount = array_sum(array_map(
            static fn (array $riskBand): int => (int) ($riskBand['count'] ?? 0),
            is_array($riskBands) ? $riskBands : []
        ));
        $highRiskCount = (int) ($riskBands[0]['count'] ?? 0);
        $mediumRiskCount = (int) ($riskBands[1]['count'] ?? 0);
        $riskScore = $totalEquipment > 0
            ? (int) round((($highRiskCount + $mediumRiskCount) / $totalEquipment) * 100)
            : 0;
        $forecastPeak = $demandValues !== [] ? max($demandValues) : 0.0;
        $firstDemandValue = $demandValues[0] ?? 0.0;
        $lastDemandValue = $demandValues !== [] ? $demandValues[array_key_last($demandValues)] : 0.0;
        $demandChange = $lastDemandValue - $firstDemandValue;
        $peakDate = (string) ($analyticsData['forecast']['peakDate'] ?? '');
        $peakLabel = $peakDate !== ''
            ? (new \DateTimeImmutable($peakDate))->format('M j, Y')
            : 'the end of the forecast window';
        $forecastInterpretation = $forecastPeak <= 0
            ? 'TLDR: No reservation demand was recorded in the selected period. The forecast remains at 0 requests, with no projected peak. Interpretation: the current data supports a stable baseline; continue monitoring new reservations before changing equipment capacity.'
            : sprintf(
                'TLDR: Forecasted demand peaks at %.1f requests around %s. %s Interpretation: use the projected peak to plan equipment readiness and watch for capacity pressure.',
                $forecastPeak,
                $peakLabel,
                $demandChange > 0
                    ? sprintf('The displayed series rises by %.1f requests from its first to last point.', $demandChange)
                    : ($demandChange < 0
                        ? sprintf('The displayed series falls by %.1f requests from its first to last point.', abs($demandChange))
                        : 'The displayed series is steady from its first to last point.')
            );
        $riskFactors = $analyticsData['riskDistribution']['topRiskFactors'] ?? [];
        $riskFactorSummary = is_array($riskFactors)
            ? implode(', ', array_slice($riskFactors, 0, 3))
            : '';
        $riskFactorSummary = $riskFactorSummary !== '' ? $riskFactorSummary : 'no leading factors are available';
        $riskInterpretation = $classifiedRiskCount === 0
            ? 'TLDR: No equipment records are available to classify in this view. Interpretation: refresh the analytics or add inventory data before using the readiness score for operational decisions.'
            : sprintf(
                'TLDR: %d high-risk and %d medium-risk equipment records were identified across %d classified records; the high/medium risk index is %d%%. Main monitored factors include %s. Interpretation: prioritize high-risk records first, then address the factors driving medium-risk classifications.',
                $highRiskCount,
                $mediumRiskCount,
                $classifiedRiskCount,
                $riskScore,
                $riskFactorSummary
            );
        $optimizationMetrics = $analyticsData['optimizationMetrics'] ?? [];
        $optimizationValues = array_map(
            static fn (array $optimizationMetric): float => (float) ($optimizationMetric['value'] ?? 0),
            is_array($optimizationMetrics) ? $optimizationMetrics : []
        );
        $conflictReduction = (float) ($optimizationValues[0] ?? 0);
        $utilizationChange = (float) ($optimizationValues[1] ?? 0);
        $constraintSatisfaction = (float) ($optimizationValues[2] ?? 0);
        $unassignedChange = (float) ($optimizationValues[3] ?? 0);
        $allocationInterpretation = sprintf(
            'TLDR: The report shows %.1f%% conflict reduction, %.1f%% equipment utilization change, %.1f%% constraint satisfaction, and %.1f%% change in unassigned requests. Interpretation: %s',
            $conflictReduction,
            $utilizationChange,
            $constraintSatisfaction,
            $unassignedChange,
            $unassignedChange > 0
                ? 'review unassigned requests and rebalance availability while preserving the current constraint satisfaction.'
                : 'maintain the current allocation plan and monitor conflict and utilization changes in the next reporting period.'
        );
        $categoryMetrics = $analyticsData['utilizationByCategory'] ?? [];
        $topCategory = is_array($categoryMetrics) ? ($categoryMetrics[0] ?? []) : [];
        $topEquipment = $analyticsData['topEquipment'] ?? [];
        $leadingEquipment = is_array($topEquipment) ? ($topEquipment[0] ?? []) : [];
        $summaryInterpretation = sprintf(
            'TLDR: The system records %d equipment records, %d active reservations, %d pending requests, and %d completed requests in this view. %s %s Interpretation: use these demand leaders to prioritize preparation and inventory checks.',
            (int) ($summaryData['totalEquipment'] ?? 0),
            (int) ($summaryData['activeReservations'] ?? 0),
            (int) ($summaryData['pendingRequests'] ?? 0),
            (int) ($summaryData['completedThisPeriod'] ?? 0),
            isset($topCategory['label'])
                ? sprintf('%s leads category utilization at %.1f%%.', $topCategory['label'], (float) ($topCategory['value'] ?? 0))
                : 'No category utilization data is available.',
            isset($leadingEquipment['name'])
                ? sprintf('%s is the most requested equipment with %d requests.', $leadingEquipment['name'], (int) ($leadingEquipment['count'] ?? 0))
                : 'No top equipment trend is available yet.'
        );
        $analyticsData['reportPresentation'] = $this->buildReportPresentation(
            [],
            [],
            [$forecastInterpretation, $riskInterpretation, $allocationInterpretation, $summaryInterpretation],
            0,
            $riskScore,
            $classifiedRiskCount > 0 ? 'Diagnostics: verified' : 'Awaiting activity'
        );

        return $analyticsData;
    }

    /**
     * @function buildReportDistribution
     * @description Groups report records and calculates their proportional share.
     * @param array<int, array<string, mixed>> $reportRows
     * @param string $groupField
     * @return array<int, array{label: string, count: int, percent: int}>
     */
    // ===== AI GENERATED: buildReportDistribution =====
    // Purpose: Produce normalized report distribution groups.
    // Inputs: report rows and the grouping field.
    // Returns: largest five groups with percentage shares.
    // Flow: Count labels, sort groups, calculate percentages.
    private function buildReportDistribution(array $reportRows, string $groupField): array
    {
        $groupCounts = [];
        foreach ($reportRows as $reportRow) {
            $groupLabel = trim((string) ($reportRow[$groupField] ?? ''));
            $groupLabel = $groupLabel !== '' ? $groupLabel : 'Unknown';
            $groupCounts[$groupLabel] = ($groupCounts[$groupLabel] ?? 0) + 1;
        }
        arsort($groupCounts);
        $recordCount = count($reportRows);
        $distributionRows = [];
        foreach (array_slice($groupCounts, 0, 5, true) as $groupLabel => $groupCount) {
            $distributionRows[] = [
                'label' => (string) $groupLabel,
                'count' => (int) $groupCount,
                'percent' => $recordCount > 0 ? (int) round(($groupCount / $recordCount) * 100) : 0,
            ];
        }

        return $distributionRows;
    }

    /**
     * @function buildReportPresentation
     * @description Creates shared presentation data for the PDF report module.
     * @param array<int, array{label: string, value: int, note: string}> $summaryCards
     * @param array<int, array{label: string, count: int, percent: int}> $distributionRows
     * @param array<int, string> $interpretations
     * @param int $recordCount
     * @param int|null $riskScore
     * @param string|null $riskStatus
     * @return array<string, mixed>
     */
    // ===== AI GENERATED: buildReportPresentation =====
    // Purpose: Normalize report summaries for the frontend contract.
    // Inputs: summary cards, groups, narratives, count, and risk score.
    // Returns: stable PDF presentation payload.
    // Flow: Package only the supplied presentation values.
    private function buildReportPresentation(
        array $summaryCards,
        array $distributionRows,
        array $interpretations,
        int $recordCount,
        ?int $riskScore = null,
        ?string $riskStatus = null
    ): array {
        return [
            'summaryCards' => $summaryCards,
            'distribution' => $distributionRows,
            'interpretations' => $interpretations,
            'recordCount' => $recordCount,
            'riskScore' => $riskScore,
            'riskStatus' => $riskStatus,
        ];
    }

    /**
     * @function formatReportPeriod
     * @description Formats the report date range for narrative text.
     * @param PdfReportDataRequestDTO $requestDTO
     * @return string
     */
    // ===== AI GENERATED: formatReportPeriod =====
    // Purpose: Format the selected reporting window.
    // Inputs: validated request date range.
    // Returns: concise human-readable date range.
    // Flow: Format both boundaries consistently.
    private function formatReportPeriod(PdfReportDataRequestDTO $requestDTO): string
    {
        return $requestDTO->startDate->format('M j, Y') . ' – ' . $requestDTO->endDate->format('M j, Y');
    }
}
