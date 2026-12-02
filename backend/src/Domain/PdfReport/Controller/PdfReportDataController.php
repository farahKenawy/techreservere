<?php

namespace App\Domain\PdfReport\Controller;

use App\Domain\PdfReport\DTO\PdfReportDataRequestDTO;
use App\Domain\PdfReport\Service\PdfReportDataService;
use App\Shared\Traits\JsonResponseTrait;
use App\Shared\Utils\RequiresRoles;
use App\Shared\Utils\RoleConstants;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/pdf-reports')]
class PdfReportDataController extends AbstractController
{
    use JsonResponseTrait;

    // ===== AI GENERATED: __construct =====
    // Purpose: Inject the PDF report orchestration service.
    // Inputs: report data service.
    // Returns: initialized controller.
    // Flow: Store the service dependency.
    /**
     * @param PdfReportDataService $pdfReportDataService
     * @return void
     */
    public function __construct(
        private readonly PdfReportDataService $pdfReportDataService
    ) {
    }

    /**
     * @function getPdfReportData
     * @description Validates report query parameters and returns a report DTO.
     * @param string $reportType
     * @param Request $request
     * @return JsonResponse
     */
    // ===== AI MODIFIED: getPdfReportData =====
    // Purpose: Validate the request and expose the report DTO.
    // Inputs: report type and date query parameters.
    // Returns: stable JSON response or explicit validation error.
    // Flow: Validate, normalize the range, delegate to the service.
    #[Route('/{reportType}', name: 'pdf_report_data', methods: ['GET'])]
    #[RequiresRoles([RoleConstants::ROLE_ADMIN, RoleConstants::ROLE_DEVELOPER])]
    public function getPdfReportData(string $reportType, Request $request): JsonResponse
    {
        $normalizedReportType = strtolower(trim($reportType));
        if (!in_array($normalizedReportType, ['analytics', 'reservations', 'inventory', 'accounts', 'facilities'], true)) {
            return $this->createErrorResponse('PdfReportTypeInvalid', 'The requested report type is not supported.', 422);
        }

        $endDate = $this->parseReportDate($request->query->get('endDate'));
        $startDate = $this->parseReportDate($request->query->get('startDate'));
        if ($startDate === null || $endDate === null) {
            return $this->createErrorResponse('PdfReportDateInvalid', 'Report startDate and endDate must be valid dates.', 422);
        }
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $requestDTO = new PdfReportDataRequestDTO($normalizedReportType, $startDate, $endDate);
        $responseDTO = $this->pdfReportDataService->getPdfReportData($requestDTO);

        return $this->createSuccessResponse($responseDTO->toResponseArray());
    }

    /**
     * @param mixed $dateValue
     * @return \DateTimeImmutable|null
     */
    // ===== AI GENERATED: parseReportDate =====
    // Purpose: Parse strict ISO report dates.
    // Inputs: raw query value.
    // Returns: parsed date or null for invalid input.
    // Flow: Validate format and date parser diagnostics.
    private function parseReportDate(mixed $dateValue): ?\DateTimeImmutable
    {
        if (!is_string($dateValue) || trim($dateValue) === '') {
            return null;
        }

        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($dateValue));
        $dateErrors = \DateTimeImmutable::getLastErrors();
        if ($parsedDate === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
            return null;
        }

        return $parsedDate;
    }
}
