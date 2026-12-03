<?php

namespace App\Tests\Unit\Domain\PdfReport\Service;

use App\Domain\Account\Contract\AcceptedAccountReportDataProviderContract;
use App\Domain\Analytics\Contract\AnalyticsReportDataProviderContract;
use App\Domain\Equipment\Contract\EquipmentReportDataProviderContract;
use App\Domain\Equipment\DTO\EquipmentResponseDTO;
use App\Domain\PdfReport\DTO\PdfReportDataRequestDTO;
use App\Domain\PdfReport\Service\PdfReportTypeNotSupportedException;
use App\Domain\PdfReport\Service\PdfReportDataService;
use App\Domain\Reservation\Contract\ReservationReportDataProviderContract;
use App\Domain\Reservation\DTO\ReservationResponseDTO;
use App\Domain\Venue\Contract\VenueReportDataProviderContract;
use App\Domain\Venue\DTO\VenueResponseDTO;
use PHPUnit\Framework\TestCase;

// ===== AI MODIFIED TEST: PdfReportDataService =====
// Purpose: Validate report payload aggregation and filtering.
// Scope: PDF Reports service contract.
// Covers:
// 1. Reservation date filtering and presentation summaries.
// 2. Inventory thresholds and safe report rows.
// 3. Analytics risk and narrative normalization.
// 4. Account and venue report field normalization and sensitive-field omission.
final class PdfReportDataServiceTest extends TestCase
{
    /**
     * @function testReservationReportFiltersByEventDate
     * @description Keeps in-range and undated records but removes out-of-range rows.
     * @return void
     */
    public function testReservationReportFiltersByEventDate(): void
    {
        $inRangeReservation = $this->createMock(ReservationResponseDTO::class);
        $inRangeReservation->method('toResponseArray')->willReturn([
            'reservationIdentifier' => 12,
            'reservationCode' => 'RES-12',
            'borrowerFirstName' => 'Riley',
            'borrowerLastName' => 'Borrower',
            'borrowerFullName' => 'Riley Borrower',
            'organizationName' => 'Operations',
            'eventDateTime' => '2026-11-12T09:00:00',
            'currentStatus' => 'Pending',
        ]);
        $undatedReservation = $this->createMock(ReservationResponseDTO::class);
        $undatedReservation->method('toResponseArray')->willReturn([
            'reservationIdentifier' => 13,
            'reservationCode' => 'RES-13',
            'borrowerFirstName' => 'Jordan',
            'borrowerLastName' => 'Borrower',
            'borrowerFullName' => 'Jordan Borrower',
            'organizationName' => 'Operations',
            'eventDateTime' => '',
            'currentStatus' => 'Completed',
        ]);
        $outOfRangeReservation = $this->createMock(ReservationResponseDTO::class);
        $outOfRangeReservation->method('toResponseArray')->willReturn([
            'reservationIdentifier' => 14,
            'reservationCode' => 'RES-14',
            'borrowerFirstName' => 'Casey',
            'borrowerLastName' => 'Borrower',
            'borrowerFullName' => 'Casey Borrower',
            'organizationName' => 'Operations',
            'eventDateTime' => '2026-12-01T09:00:00',
            'currentStatus' => 'Approved',
        ]);

        $reservationProvider = $this->createMock(ReservationReportDataProviderContract::class);
        $reservationProvider
            ->expects(self::once())
            ->method('getAllReservations')
            ->willReturn([$inRangeReservation, $undatedReservation, $outOfRangeReservation]);

        $reportService = new PdfReportDataService(
            $this->createMock(AnalyticsReportDataProviderContract::class),
            $reservationProvider,
            $this->createMock(EquipmentReportDataProviderContract::class),
            $this->createMock(AcceptedAccountReportDataProviderContract::class),
            $this->createStub(VenueReportDataProviderContract::class)
        );
        $requestDTO = new PdfReportDataRequestDTO(
            'reservations',
            new \DateTimeImmutable('2026-11-01'),
            new \DateTimeImmutable('2026-11-30')
        );

        $responseDTO = $reportService->getPdfReportData($requestDTO);

        self::assertSame('reservations', $responseDTO->reportType);
        self::assertSame(
            [12, 13],
            array_column($responseDTO->reportData['reservations'], 'reservationIdentifier')
        );
        self::assertSame(
            [2, 1, 0, 1],
            array_column($responseDTO->reportData['reportPresentation']['summaryCards'], 'value')
        );
        self::assertCount(4, $responseDTO->reportData['reportPresentation']['interpretations']);
    }

    /**
     * @function testInventoryReportBuildsThresholdSummary
     * @description Calculates inventory presentation values and excludes unrelated DTO fields.
     * @return void
     */
    public function testInventoryReportBuildsThresholdSummary(): void
    {
        $lowStockEquipment = $this->createMock(EquipmentResponseDTO::class);
        $lowStockEquipment->method('toResponseArray')->willReturn([
            'equipmentIdentifier' => 21,
            'equipmentName' => 'Camera',
            'equipmentCategory' => 'Media',
            'categoryName' => 'Media',
            'assetId' => 'CAM-21',
            'totalQuantity' => 10,
            'availableQuantity' => 2,
            'reservedQuantity' => 6,
            'underMaintenanceQuantity' => 2,
            'operationalStatus' => 'Available',
            'equipmentState' => 'Available',
            'photoData' => 'must-not-leak',
        ]);
        $readyEquipment = $this->createMock(EquipmentResponseDTO::class);
        $readyEquipment->method('toResponseArray')->willReturn([
            'equipmentIdentifier' => 22,
            'equipmentName' => 'Projector',
            'equipmentCategory' => 'Media',
            'categoryName' => 'Media',
            'assetId' => 'PRO-22',
            'totalQuantity' => 5,
            'availableQuantity' => 5,
            'reservedQuantity' => 0,
            'underMaintenanceQuantity' => 0,
            'operationalStatus' => 'Available',
            'equipmentState' => 'Available',
        ]);
        $equipmentProvider = $this->createMock(EquipmentReportDataProviderContract::class);
        $equipmentProvider->expects(self::once())
            ->method('getAllEquipment')
            ->willReturn([$lowStockEquipment, $readyEquipment]);
        $reportService = new PdfReportDataService(
            $this->createMock(AnalyticsReportDataProviderContract::class),
            $this->createMock(ReservationReportDataProviderContract::class),
            $equipmentProvider,
            $this->createMock(AcceptedAccountReportDataProviderContract::class),
            $this->createStub(VenueReportDataProviderContract::class)
        );

        $responseDTO = $reportService->getPdfReportData(new PdfReportDataRequestDTO(
            'inventory',
            new \DateTimeImmutable('2026-11-01'),
            new \DateTimeImmutable('2026-11-30')
        ));

        self::assertSame([2, 15, 7, 2], array_column(
            $responseDTO->reportData['reportPresentation']['summaryCards'],
            'value'
        ));
        self::assertStringContainsString(
            '1 records have availability at or below 20%',
            $responseDTO->reportData['reportPresentation']['interpretations'][0]
        );
        self::assertArrayNotHasKey('photoData', $responseDTO->reportData['equipment'][0]);
    }

    /**
     * @function testAnalyticsReportBuildsPresentationFromProviderData
     * @description Adds backend risk scores and narratives to analytics provider results.
     * @return void
     */
    public function testAnalyticsReportBuildsPresentationFromProviderData(): void
    {
        $analyticsProvider = $this->createMock(AnalyticsReportDataProviderContract::class);
        $analyticsProvider->expects(self::once())
            ->method('getAdminReportsAnalytics')
            ->willReturn([
                'forecast' => [
                    'forecastSeries' => [['value' => 2], ['value' => 6]],
                    'peakDate' => '2026-11-20',
                ],
                'riskDistribution' => [
                    'bands' => [
                        ['label' => 'High risk', 'count' => 2],
                        ['label' => 'Medium risk', 'count' => 3],
                        ['label' => 'Low risk', 'count' => 4],
                    ],
                    'topRiskFactors' => ['Low stock pressure', 'Overdue release linkage'],
                ],
                'optimizationMetrics' => [
                    ['value' => 10],
                    ['value' => 20],
                    ['value' => 90],
                    ['value' => -5],
                ],
                'utilizationByCategory' => [['label' => 'Media', 'value' => 71.2]],
                'topEquipment' => [['name' => 'Camera', 'count' => 8]],
                'summary' => [
                    'totalEquipment' => 10,
                    'activeReservations' => 5,
                    'pendingRequests' => 2,
                    'completedThisPeriod' => 3,
                ],
            ]);
        $reportService = new PdfReportDataService(
            $analyticsProvider,
            $this->createMock(ReservationReportDataProviderContract::class),
            $this->createMock(EquipmentReportDataProviderContract::class),
            $this->createMock(AcceptedAccountReportDataProviderContract::class),
            $this->createStub(VenueReportDataProviderContract::class)
        );

        $responseDTO = $reportService->getPdfReportData(new PdfReportDataRequestDTO(
            'analytics',
            new \DateTimeImmutable('2026-11-01'),
            new \DateTimeImmutable('2026-11-30')
        ));

        self::assertSame(50, $responseDTO->reportData['reportPresentation']['riskScore']);
        self::assertSame('Diagnostics: verified', $responseDTO->reportData['reportPresentation']['riskStatus']);
        self::assertCount(4, $responseDTO->reportData['reportPresentation']['interpretations']);
        self::assertStringContainsString(
            'Forecasted demand peaks at 6.0 requests',
            $responseDTO->reportData['reportPresentation']['interpretations'][0]
        );
    }

    /**
     * @function testAccountReportExcludesSensitiveFields
     * @description Limits account report records to fields required by the PDF.
     * @return void
     */
    public function testAccountReportExcludesSensitiveFields(): void
    {
        $accountProvider = $this->createMock(AcceptedAccountReportDataProviderContract::class);
        $accountProvider
            ->expects(self::once())
            ->method('getAcceptedAccounts')
            ->willReturn([[
                'accountIdentifier' => 8,
                'firstName' => 'Test',
                'lastName' => 'Account',
                'emailAddress' => 'report@example.com',
                'roleDesignation' => 'ROLE_ADMIN',
                'isActive' => true,
                'createdTimestamp' => '2026-01-01T00:00:00+00:00',
                'passwordHash' => 'must-not-leak',
            ]]);
        $reportService = new PdfReportDataService(
            $this->createMock(AnalyticsReportDataProviderContract::class),
            $this->createMock(ReservationReportDataProviderContract::class),
            $this->createMock(EquipmentReportDataProviderContract::class),
            $accountProvider,
            $this->createStub(VenueReportDataProviderContract::class)
        );

        $responseDTO = $reportService->getPdfReportData(new PdfReportDataRequestDTO(
            'accounts',
            new \DateTimeImmutable('2026-11-01'),
            new \DateTimeImmutable('2026-11-30')
        ));

        self::assertSame(8, $responseDTO->reportData['accounts'][0]['accountIdentifier']);
        self::assertArrayNotHasKey('passwordHash', $responseDTO->reportData['accounts'][0]);
        self::assertSame(
            [1, 1, 0, 1],
            array_column($responseDTO->reportData['reportPresentation']['summaryCards'], 'value')
        );
    }

    /**
     * @function testFacilityReportBuildsVenueRegisterAndAvailabilitySummary
     * @description Includes safe venue fields and groups current availability.
     * @return void
     */
    public function testFacilityReportBuildsVenueRegisterAndAvailabilitySummary(): void
    {
        $venueProvider = $this->createMock(VenueReportDataProviderContract::class);
        $venueProvider
            ->expects(self::once())
            ->method('getVenuesForReport')
            ->willReturn([
                new VenueResponseDTO(
                    31,
                    'Main Hall',
                    'North Wing',
                    'Level 1',
                    180,
                    '2026-01-01',
                    'Active',
                    'Available',
                    'Private facility description',
                    'private-image-data',
                    '2026-01-01T00:00:00+00:00',
                    [],
                    [['reservationIdentifier' => 99]]
                ),
                new VenueResponseDTO(
                    32,
                    'Meeting Room',
                    'South Wing',
                    'Level 2',
                    70,
                    '2026-01-01',
                    'Maintenance',
                    'Unavailable',
                    null,
                    null,
                    '2026-01-01T00:00:00+00:00'
                ),
            ]);
        $reportService = new PdfReportDataService(
            $this->createStub(AnalyticsReportDataProviderContract::class),
            $this->createStub(ReservationReportDataProviderContract::class),
            $this->createStub(EquipmentReportDataProviderContract::class),
            $this->createStub(AcceptedAccountReportDataProviderContract::class),
            $venueProvider
        );

        $responseDTO = $reportService->getPdfReportData(new PdfReportDataRequestDTO(
            'facilities',
            new \DateTimeImmutable('2026-11-01'),
            new \DateTimeImmutable('2026-11-30')
        ));

        self::assertSame('facilities', $responseDTO->reportType);
        self::assertSame([31, 32], array_column($responseDTO->reportData['venues'], 'venueIdentifier'));
        self::assertArrayNotHasKey('imageUrl', $responseDTO->reportData['venues'][0]);
        self::assertArrayNotHasKey('description', $responseDTO->reportData['venues'][0]);
        self::assertArrayNotHasKey('reservationDetails', $responseDTO->reportData['venues'][0]);
        self::assertSame(
            [2, 1, 1, 250],
            array_column($responseDTO->reportData['reportPresentation']['summaryCards'], 'value')
        );
        self::assertSame(
            ['Available', 'Unavailable'],
            array_column($responseDTO->reportData['reportPresentation']['distribution'], 'label')
        );
    }

    /**
     * @function testUnsupportedReportTypeThrowsDomainException
     * @description Rejects an unsupported report type at the service boundary.
     * @return void
     */
    public function testUnsupportedReportTypeThrowsDomainException(): void
    {
        $reportService = new PdfReportDataService(
            $this->createMock(AnalyticsReportDataProviderContract::class),
            $this->createMock(ReservationReportDataProviderContract::class),
            $this->createMock(EquipmentReportDataProviderContract::class),
            $this->createMock(AcceptedAccountReportDataProviderContract::class),
            $this->createStub(VenueReportDataProviderContract::class)
        );
        $requestDTO = new PdfReportDataRequestDTO(
            'unsupported',
            new \DateTimeImmutable('2026-11-01'),
            new \DateTimeImmutable('2026-11-30')
        );

        $this->expectException(PdfReportTypeNotSupportedException::class);
        $reportService->getPdfReportData($requestDTO);
    }
}
