// ===== AI MODIFIED: loadPdfReportDataService =====
// Purpose: Load the selected PDF report dataset from the backend.
// Inputs: report type and date range.
// Returns: normalized report data.
// Flow:
// 1. Validate report type and authenticate.
// 2. Request the matching backend report.
// 3. Validate and return its payload.

import axios from 'axios';
import { apiUrl } from '@/shared/utils/apiBase.js';
import { buildAuthorizationHeaders, resolveAuthToken } from '@/shared/utils/authToken.js';

/**
 * @function loadPdfReportDataService
 * @description Loads a report dataset from the PDF Reports backend endpoint.
 * @param {import('@/modules/pdfReports/contracts/pdfReport.contract.js').PdfReportType} reportType
 * @param {import('@/modules/pdfReports/contracts/pdfReport.contract.js').PdfReportDateRange} dateRange
 * @returns {Promise<import('@/modules/pdfReports/contracts/pdfReport.contract.js').PdfReportDataset>}
 */
export async function loadPdfReportDataService(reportType, dateRange) {
  const allowedReportTypes = ['analytics', 'reservations', 'inventory', 'accounts', 'facilities'];
  if (!allowedReportTypes.includes(reportType)) {
    throw new TypeError('Unsupported PDF report type.');
  }
  if (
    !dateRange
    || typeof dateRange.startDateIso !== 'string'
    || typeof dateRange.endDateIso !== 'string'
  ) {
    throw new TypeError('A valid PDF report date range is required.');
  }

  const authToken = await resolveAuthToken();
  if (!authToken) {
    throw new Error('You must be signed in to load report data.');
  }

  let response;
  try {
    response = await axios.get(apiUrl(`/api/v1/pdf-reports/${encodeURIComponent(reportType)}`), {
      headers: buildAuthorizationHeaders(authToken),
      params: {
        startDate: dateRange.startDateIso,
        endDate: dateRange.endDateIso,
      },
    });
  } catch (requestError) {
    const serverMessage = axios.isAxiosError(requestError)
      ? requestError.response?.data?.errorMessage
      : null;
    const errorMessage = typeof serverMessage === 'string'
      ? serverMessage
      : 'Unable to load the requested PDF report.';
    const normalizedError = new Error(errorMessage);
    normalizedError.name = 'PdfReportDataLoadError';
    throw normalizedError;
  }

  /** @type {unknown} */
  const responsePayload = response?.data?.data;
  if (
    typeof responsePayload !== 'object'
    || responsePayload === null
    || Array.isArray(responsePayload)
    || !('reportType' in responsePayload)
    || !('reportData' in responsePayload)
    || responsePayload.reportType !== reportType
    || typeof responsePayload.reportData !== 'object'
    || responsePayload.reportData === null
    || Array.isArray(responsePayload.reportData)
    || !('reportPresentation' in responsePayload.reportData)
    || typeof responsePayload.reportData.reportPresentation !== 'object'
    || responsePayload.reportData.reportPresentation === null
    || Array.isArray(responsePayload.reportData.reportPresentation)
    || !Array.isArray(responsePayload.reportData.reportPresentation.summaryCards)
    || !Array.isArray(responsePayload.reportData.reportPresentation.distribution)
    || !Array.isArray(responsePayload.reportData.reportPresentation.interpretations)
    || typeof responsePayload.reportData.reportPresentation.recordCount !== 'number'
    || !(
      responsePayload.reportData.reportPresentation.riskScore === null
      || typeof responsePayload.reportData.reportPresentation.riskScore === 'number'
    )
    || !(
      responsePayload.reportData.reportPresentation.riskStatus === null
      || typeof responsePayload.reportData.reportPresentation.riskStatus === 'string'
    )
  ) {
    throw new Error('The report service returned an invalid response.');
  }

  /** @type {import('@/modules/pdfReports/contracts/pdfReport.contract.js').PdfReportDataResponse} */
  const normalizedPayload = responsePayload;
  return normalizedPayload.reportData;
}
