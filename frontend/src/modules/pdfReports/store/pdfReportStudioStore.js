// ===== AI MODIFIED: usePdfReportStudioStore =====
// Purpose: Hold report dataset loading state.
// State Shape: reportData, isLoading, loadError.
// Actions: update report data and request state.
// Flow:
// 1. Initialize an empty report dataset.
// 2. Expose controlled state actions.

import { defineStore } from 'pinia';
import { ref } from 'vue';

/**
 * @typedef {Object} PdfReportStudioState
 * @property {import('vue').Ref<import('@/modules/pdfReports/contracts/pdfReport.contract.js').PdfReportDataset>} reportData
 * @property {import('vue').Ref<boolean>} isLoading
 * @property {import('vue').Ref<string>} loadError
 */

/**
 * @function usePdfReportStudioStore
 * @description Creates isolated state for PDF report data requests.
 * @returns {Object}
 */
export const usePdfReportStudioStore = defineStore('pdfReportStudioStore', () => {
  const reportData = ref({});
  const isLoading = ref(false);
  const loadError = ref('');

  /**
   * @function setReportData
   * @description Replaces the active report dataset.
   * @param {Object} nextReportData
   * @returns {void}
   */
  function setReportData(nextReportData) {
    reportData.value = nextReportData;
  }

  /**
   * @function setLoadingState
   * @description Updates the report data loading state.
   * @param {boolean} loadingState
   * @returns {void}
   */
  function setLoadingState(loadingState) {
    isLoading.value = loadingState;
  }

  /**
   * @function setLoadError
   * @description Updates the user-visible report loading error.
   * @param {string} errorMessage
   * @returns {void}
   */
  function setLoadError(errorMessage) {
    loadError.value = errorMessage;
  }

  return {
    reportData,
    isLoading,
    loadError,
    setReportData,
    setLoadingState,
    setLoadError,
  };
});
