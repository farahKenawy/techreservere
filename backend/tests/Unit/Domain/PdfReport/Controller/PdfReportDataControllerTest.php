<?php

namespace App\Tests\Unit\Domain\PdfReport\Controller;

use App\Domain\PdfReport\Controller\PdfReportDataController;
use App\Domain\PdfReport\DTO\PdfReportDataResponseDTO;
use App\Domain\PdfReport\Service\PdfReportDataService;
use App\Shared\Utils\RequiresRoles;
use App\Shared\Utils\RoleConstants;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

// ===== AI MODIFIED TEST: PdfReportDataController =====
// Purpose: Validate the PDF report HTTP boundary.
// Scope: PDF report controller contract and access metadata.
// Covers:
// 1. Stable success response shape.
// 2. Invalid date rejection before service invocation.
// 3. Admin and developer role requirements.
final class PdfReportDataControllerTest extends TestCase
{
    /**
     * @function testReturnsStableReportResponseContract
     * @description Wraps report DTO fields in the established success envelope.
     * @return void
     */
    public function testReturnsStableReportResponseContract(): void
    {
        $reportService = $this->createMock(PdfReportDataService::class);
        $reportService
            ->expects(self::once())
            ->method('getPdfReportData')
            ->willReturn(new PdfReportDataResponseDTO('accounts', [
                'accounts' => [],
                'reportPresentation' => [
                    'summaryCards' => [],
                    'distribution' => [],
                    'interpretations' => [],
                    'recordCount' => 0,
                    'riskScore' => null,
                    'riskStatus' => null,
                ],
            ]));
        $reportController = new PdfReportDataController($reportService);

        $response = $reportController->getPdfReportData('accounts', new Request([
            'startDate' => '2026-11-01',
            'endDate' => '2026-11-30',
        ]));
        $responsePayload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([
            'success' => true,
            'data' => [
                'reportType' => 'accounts',
                'reportData' => [
                    'accounts' => [],
                    'reportPresentation' => [
                        'summaryCards' => [],
                        'distribution' => [],
                        'interpretations' => [],
                        'recordCount' => 0,
                        'riskScore' => null,
                        'riskStatus' => null,
                    ],
                ],
            ],
        ], $responsePayload);
    }

    /**
     * @function testAcceptsFacilitiesReportType
     * @description Allows the supported facilities report type through the HTTP boundary.
     * @return void
     */
    public function testAcceptsFacilitiesReportType(): void
    {
        $reportService = $this->createMock(PdfReportDataService::class);
        $reportService
            ->expects(self::once())
            ->method('getPdfReportData')
            ->willReturn(new PdfReportDataResponseDTO('facilities', [
                'venues' => [],
                'reportPresentation' => [
                    'summaryCards' => [],
                    'distribution' => [],
                    'interpretations' => [],
                    'recordCount' => 0,
                    'riskScore' => null,
                    'riskStatus' => null,
                ],
            ]));
        $reportController = new PdfReportDataController($reportService);

        $response = $reportController->getPdfReportData('facilities', new Request([
            'startDate' => '2026-11-01',
            'endDate' => '2026-11-30',
        ]));
        $responsePayload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('facilities', $responsePayload['data']['reportType']);
    }

    /**
     * @function testRejectsMalformedDatesBeforeServiceInvocation
     * @description Returns validation failure without calling the report service.
     * @return void
     */
    public function testRejectsMalformedDatesBeforeServiceInvocation(): void
    {
        $reportService = $this->createMock(PdfReportDataService::class);
        $reportService->expects(self::never())->method('getPdfReportData');
        $reportController = new PdfReportDataController($reportService);

        $response = $reportController->getPdfReportData('analytics', new Request([
            'startDate' => '2026-02-31',
            'endDate' => '2026-03-01',
        ]));
        $responsePayload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('PdfReportDateInvalid', $responsePayload['errorType']);
    }

    /**
     * @function testRequiresAdministratorOrDeveloperRole
     * @description Confirms the controller endpoint declares its allowed roles.
     * @return void
     */
    public function testRequiresAdministratorOrDeveloperRole(): void
    {
        $controllerMethod = new \ReflectionMethod(PdfReportDataController::class, 'getPdfReportData');
        $roleAttributes = $controllerMethod->getAttributes(RequiresRoles::class);

        self::assertCount(1, $roleAttributes);
        self::assertSame(
            [RoleConstants::ROLE_ADMIN, RoleConstants::ROLE_DEVELOPER],
            $roleAttributes[0]->newInstance()->allowedRoles
        );
    }
}
