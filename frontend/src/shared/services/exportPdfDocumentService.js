// ===== AI MODIFIED: exportPdfDocumentService =====
// Purpose: Render report pages into a downloadable PDF.
// Inputs: report element and download file name.
// Returns: resolves after the PDF is saved.
// Flow:
// 1. Validate the report element and page list.
// 2. Render each page and add it to the PDF.
// 3. Save the finished document.

/**
 * @function exportPdfDocumentService
 * @description Captures report pages and downloads them as an A4 PDF.
 * @param {HTMLElement} reportElement
 * @param {string} fileName
 * @returns {Promise<void>}
 */
export async function exportPdfDocumentService(reportElement, fileName) {
  if (typeof HTMLElement === 'undefined' || !(reportElement instanceof HTMLElement)) {
    throw new TypeError('A report element is required to export a PDF.');
  }

  const reportPages = [...reportElement.querySelectorAll('.pdf-page')];
  if (reportPages.length === 0) {
    throw new Error('No report pages are available to export.');
  }

  const [{ default: html2canvas }, { default: jsPDF }] = await Promise.all([
    import('html2canvas'),
    import('jspdf'),
  ]);
  const reportPdf = new jsPDF('p', 'mm', 'a4');

  for (const [pageIndex, reportPage] of reportPages.entries()) {
    const reportCanvas = await html2canvas(reportPage, {
      scale: 2,
      useCORS: true,
      backgroundColor: '#ffffff',
      logging: false,
      windowWidth: reportPage.scrollWidth,
      windowHeight: reportPage.scrollHeight,
    });
    const pageImage = reportCanvas.toDataURL('image/jpeg', 0.96);
    const pageWidth = reportPdf.internal.pageSize.getWidth();
    const pageHeight = reportPdf.internal.pageSize.getHeight();
    const pageScale = Math.min(pageWidth / reportCanvas.width, pageHeight / reportCanvas.height);
    const renderedWidth = reportCanvas.width * pageScale;
    const renderedHeight = reportCanvas.height * pageScale;

    if (pageIndex > 0) {
      reportPdf.addPage();
    }

    reportPdf.addImage(
      pageImage,
      'JPEG',
      (pageWidth - renderedWidth) / 2,
      (pageHeight - renderedHeight) / 2,
      renderedWidth,
      renderedHeight
    );
  }

  reportPdf.save(fileName);
}
