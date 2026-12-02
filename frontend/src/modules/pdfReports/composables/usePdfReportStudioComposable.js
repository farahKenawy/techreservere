// ===== AI MODIFIED: usePdfReportStudioComposable =====
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { exportPdfDocumentService } from '@/shared/services/exportPdfDocumentService.js';
import { loadPdfReportDataService } from '@/modules/pdfReports/services/loadPdfReportDataService.js';
import { usePdfReportStudioStore } from '@/modules/pdfReports/store/pdfReportStudioStore.js';

/** @typedef {import('@/modules/pdfReports/contracts/pdfReport.contract.js').PdfReportDataset} PdfReportDataset */

/**
 * @function usePdfReportStudioComposable
 * @description Coordinates PDF report state, data loading, and presentation values.
 * @returns {Object}
 */
export function usePdfReportStudioComposable() {
const dateNow = new Date();
const dateEnd = dateNow.toISOString().slice(0, 10);
const dateStart = new Date(dateNow.getTime() - 29 * 86400000).toISOString().slice(0, 10);
let reportRequestSequence = 0;

const isExporting = ref(false);

const documentRef = ref(null);
const telemetryMode = ref('live');
const reportType = ref('analytics');

const report = reactive({
  organization: 'TechReserve · Operations & Resource Intelligence Unit',
  title: 'Operational Analytics & Equipment Readiness Report',
  period: `${formatDate(dateStart)} – ${formatDate(dateEnd)}`,
  generatedAt: new Intl.DateTimeFormat('en', { dateStyle: 'medium', timeStyle: 'short' }).format(dateNow),
  executiveBrief: 'This executive brief synthesizes predictive demand modeling, inventory readiness risk scoring, and constrained allocation efficiency across tracked operational assets for the selected review window.',
  preparedName: 'Alexandria M. Reyes',
  preparedRole: 'Lead Data & Operations Analyst',
  approvedName: 'Engr. Gabriel D. Santos',
  approvedRole: 'Director of Logistics & Readiness',
  signOffDate: new Intl.DateTimeFormat('en', { dateStyle: 'long' }).format(dateNow),
  figures: [
    { label: 'Fig 1. Demand Forecasting Explanation', explanation: 'TLDR: Demand projections summarize recent reservation activity. What this graph shows: observed activity and near-term forecast values across the selected reporting period. Interpretation: use projected demand to plan equipment availability and prepare for expected peaks.' },
    { label: 'Fig 2. Readiness Risk Detection Explanation', explanation: 'What this graph shows: equipment inventory distributed across readiness risk bands. Interpretation: review high-risk items and address overdue returns, low stock pressure, or inactive availability before demand increases.' },
    { label: 'Fig 3. Resource Allocation (R-ILP) Explanation', explanation: 'What this graph shows: allocation indicators for conflict reduction, equipment utilization, constraint satisfaction, and unassigned requests. Interpretation: resolve bottlenecks and rebalance inventory when the selected period shows capacity pressure.' },
    { label: 'Fig 4. Equipment Utilization & Summary Explanation', explanation: 'What this table shows: category-level utilization and the most requested equipment, paired with system-wide operational totals. Interpretation: use category demand and request volume to guide readiness and purchasing decisions.' },
  ],
});
const reportStore = usePdfReportStudioStore();
const sourceData = computed(() => reportStore.reportData);
const isLoading = computed(() => reportStore.isLoading);
const loadError = computed(() => reportStore.loadError);
const reportTypeLabels = { analytics: 'Analytics', reservations: 'Reservations', inventory: 'Inventory', accounts: 'Accounts', facilities: 'Facilities (Venues)' };
const models = [
  { number: '01', label: 'Demand trend', title: 'Operational forecasting', algorithm: 'SARIMA', summary: 'Projects upcoming equipment demand from reservation activity.', tone: 'green' },
  { number: '02', label: 'Risk bands', title: 'Inventory monitoring', algorithm: 'Random Forest', summary: 'Highlights stock pressure, overdue returns and usage frequency.', tone: 'amber' },
  { number: '03', label: 'Allocation', title: 'Operational optimization', algorithm: 'R-ILP', summary: 'Tracks fulfillment, utilization and pending request pressure.', tone: 'green' },
  { number: '04', label: 'Utilization', title: 'Usage modeling', algorithm: 'Random Forest', summary: 'Models category-level equipment utilization and inventory load.', tone: 'amber' },
];

const summary = computed(() => sourceData.value.summary || {});
const forecast = computed(() => sourceData.value.forecast || {});
const metrics = computed(() => {
  const peak = Number(forecast.value.peakValue || 0);
  const simulated = telemetryMode.value === 'simulated';
  return {
    forecastModel: forecast.value.modelName || forecast.value.model || 'Seasonal history fallback',
    peakDate: simulated ? formatDate(dateEnd) : forecast.value.peakDate ? formatDate(forecast.value.peakDate) : 'No peak recorded',
    peakValue: simulated ? '12' : peak.toLocaleString(),
    growth: simulated ? '+18.6%' : `${Number(forecast.value.growthPercent || 0).toFixed(1)}%`,
    forecastStatus: simulated ? 'Illustrative scenario' : forecast.value.validationStatus || 'Seasonal fallback',
    riskScore: simulated ? 12 : Number(sourceData.value.reportPresentation?.riskScore || 0),
    riskStatus: simulated ? 'Diagnostics: simulated' : sourceData.value.reportPresentation?.riskStatus || 'Awaiting activity',
    utilizationStatus: categoryMetrics.value.length ? 'Category data available' : 'Awaiting activity',
  };
});
const forecastValues = computed(() => {
  const series = Array.isArray(forecast.value.forecastSeries) ? forecast.value.forecastSeries : [];
  if (telemetryMode.value === 'simulated') return [2, 3, 2, 5, 4, 7, 6, 10, 8, 12];
  return series.slice(-10).map((forecastEntry) => Number(forecastEntry.value ?? forecastEntry.count ?? forecastEntry.forecast ?? 0));
});
const normalizedForecast = computed(() => {
  const values = forecastValues.value;
  if (!values.length || values.every((value) => value === 0)) return Array.from({ length: 10 }, () => 0);
  const maximumValue = Math.max(...values, 1);
  return [...Array(10).keys()].map((forecastIndex) => Number(values[Math.min(forecastIndex, values.length - 1)] || 0) / maximumValue);
});
const forecastPoints = computed(() => normalizedForecast.value.map((forecastValue, forecastIndex) => `${42 + forecastIndex * 60},${173 - forecastValue * 135}`).join(' '));
const forecastDots = computed(() => normalizedForecast.value.map((forecastValue, forecastIndex) => ({ x: 42 + forecastIndex * 60, y: 173 - forecastValue * 135 })));
const chartLabels = computed(() => {
  const series = Array.isArray(forecast.value.forecastSeries) ? forecast.value.forecastSeries.slice(-7) : [];
  if (telemetryMode.value === 'simulated') return ['Oct 27', 'Oct 31', 'Nov 4', 'Nov 8', 'Nov 12', 'Nov 16', 'Nov 20'];
  return [...Array(7).keys()].map((chartIndex) => (series[chartIndex]?.label || series[chartIndex]?.date) ? formatShortDate(series[chartIndex].label || series[chartIndex].date) : `Day ${chartIndex + 1}`);
});
const riskBands = computed(() => {
  if (telemetryMode.value === 'simulated') return [
    { label: 'High risk', count: 2, tone: 'high' },
    { label: 'Medium risk', count: 4, tone: 'medium' },
    { label: 'Low risk', count: 8, tone: 'low' },
    { label: 'Very low risk', count: 26, tone: 'very-low' },
  ];
  const riskBandRecords = sourceData.value.riskDistribution?.bands || sourceData.value.riskDistribution?.riskBands || [];
  if (!Array.isArray(riskBandRecords)) return [];
  return riskBandRecords.map((riskBand, riskBandIndex) => ({ label: riskBand.label || riskBand.name || `Risk ${riskBandIndex + 1}`, count: Number(riskBand.count || 0), tone: ['high', 'medium', 'low', 'very-low'][riskBandIndex] || 'very-low' }));
});
const riskFactors = computed(() => telemetryMode.value === 'simulated'
  ? ['Low stock pressure', 'Overlapping peak demand', 'High usage frequency', 'Overdue return linkage']
  : sourceData.value.riskDistribution?.topRiskFactors || []);
const optimizationMetrics = computed(() => {
  const values = Array.isArray(sourceData.value.optimizationMetrics) ? sourceData.value.optimizationMetrics : [];
  const defaults = [
    { label: 'Conflict reduction', value: 0, rule: 'Reduce clashes by reserving fewer overlapping items.' },
    { label: 'Equipment utilization', value: 0, rule: 'Keep current allocation if demand is steady.' },
    { label: 'Constraint satisfaction', value: 0, rule: 'Continue current plan and monitor unresolved requests.' },
    { label: 'Unassigned requests', value: 0, rule: 'Reassign idle inventory or relax scheduling limits.' },
  ];
  return defaults.map((metricDefault, metricIndex) => {
    const liveMetric = values[metricIndex] || {};
    const metricValue = telemetryMode.value === 'simulated' ? [18.4, 62.3, 94.1, 5.2][metricIndex] : Number(liveMetric.value || 0);
    return { ...metricDefault, label: liveMetric.label || metricDefault.label, value: `${metricValue.toFixed(1)}%`, width: Math.min(100, Math.abs(metricValue)), rule: metricDefault.rule };
  });
});
const categoryMetrics = computed(() => {
  if (telemetryMode.value === 'simulated') return [
    { label: 'Audio & visual', value: 72 },
    { label: 'Computing', value: 61 },
    { label: 'Facilities', value: 44 },
  ];
  const values = sourceData.value.utilizationByCategory;
  if (!Array.isArray(values)) return [];
  return values.slice(0, 5).map((categoryRecord) => ({ label: categoryRecord.category || categoryRecord.label || categoryRecord.name || 'Equipment', value: Number(categoryRecord.value ?? categoryRecord.utilizationRate ?? categoryRecord.utilization ?? 0) }));
});
const topEquipment = computed(() => {
  if (telemetryMode.value === 'simulated') return [
    { name: 'Wireless microphone', count: 18, action: 'Prepare 4 units' },
    { name: 'Projector', count: 14, action: 'Check availability' },
    { name: 'Laptop', count: 11, action: 'Maintain buffer stock' },
  ];
  const values = sourceData.value.topEquipment;
  if (!Array.isArray(values)) return [];
  return values.slice(0, 4).map((equipmentRecord) => ({ name: equipmentRecord.name || equipmentRecord.equipmentName || 'Equipment', count: Number(equipmentRecord.count || equipmentRecord.requestCount || 0), action: equipmentRecord.action || equipmentRecord.recommendedAction || `Readiness ${Number(equipmentRecord.rate || 0).toFixed(0)}%` }));
});
const summaryMetrics = computed(() => telemetryMode.value === 'simulated' ? [
  { label: 'Total equipment', value: 42 },
  { label: 'Active reservations', value: 18 },
  { label: 'Pending requests', value: 6 },
  { label: 'Completed this period', value: 53 },
] : [
  { label: 'Total equipment', value: Number(summary.value.totalEquipment || 0) },
  { label: 'Active reservations', value: Number(summary.value.activeReservations || 0) },
  { label: 'Pending requests', value: Number(summary.value.pendingRequests || 0) },
  { label: 'Completed this period', value: Number(summary.value.completedThisPeriod || 0) },
]);
const reportTypeLabel = computed(() => reportTypeLabels[reportType.value] || 'Analytics');
const datasetHelpText = computed(() => ({
  analytics: 'Live demand forecast, readiness risk, utilization, and allocation metrics.',
  reservations: 'Reservation activity in the current reporting window, grouped by status.',
  inventory: 'Equipment quantities, availability, category, and operational status.',
  accounts: 'Accepted accounts with role, access status, and creation details.',
  facilities: 'Venue locations, capacity, operational status, and current availability.',
})[reportType.value]);
const datasetOverviewTitle = computed(() => ({
  reservations: 'Reservation activity overview',
  inventory: 'Inventory readiness overview',
  accounts: 'Account access overview',
  facilities: 'Facilities availability overview',
})[reportType.value] || 'Dataset overview');
const datasetOverviewSubtitle = computed(() => ({
  reservations: 'Requests in the selected period, grouped by current workflow status.',
  inventory: 'Equipment records grouped by operational state.',
  accounts: 'Accepted accounts grouped by assigned role.',
  facilities: 'Venues grouped by their current availability status.',
})[reportType.value] || 'Records in the selected report dataset.');
const datasetTableTitle = computed(() => ({ reservations: 'Reservation register', inventory: 'Equipment inventory register', accounts: 'Account register', facilities: 'Facilities & venue register' })[reportType.value] || 'Report register');
const datasetTableSubtitle = computed(() => reportType.value === 'facilities'
  ? `Current facilities snapshot generated ${report.generatedAt}.`
  : `Report period: ${report.period}. Data is sourced from the TechReserve application.`);
const reportRows = computed(() => {
  if (reportType.value === 'reservations') return (sourceData.value.reservations || []).map((reservationRecord) => ({
    rowIdentifier: reservationRecord.reservationIdentifier,
    reference: reservationRecord.reservationCode || `RES-${reservationRecord.reservationIdentifier || ''}`,
    requester: reservationRecord.borrowerFullName || [reservationRecord.borrowerFirstName, reservationRecord.borrowerLastName].filter(Boolean).join(' ') || 'Requester',
    organization: reservationRecord.organizationName || '—',
    event: formatShortDate(reservationRecord.eventDateTime || ''),
    status: reservationRecord.currentStatus || 'Unknown',
  }));
  if (reportType.value === 'inventory') return (sourceData.value.equipment || []).map((equipmentRecord) => ({
    rowIdentifier: equipmentRecord.equipmentIdentifier,
    asset: equipmentRecord.assetId || equipmentRecord.equipmentName || 'Equipment',
    equipmentName: equipmentRecord.equipmentName || 'Equipment',
    category: equipmentRecord.equipmentCategory || equipmentRecord.categoryName || 'Other',
    total: Number(equipmentRecord.totalQuantity || 0),
    available: Number(equipmentRecord.availableQuantity || 0),
    reserved: Number(equipmentRecord.reservedQuantity || 0),
    maintenance: Number(equipmentRecord.underMaintenanceQuantity || 0),
    status: equipmentRecord.operationalStatus || equipmentRecord.equipmentState || 'Unknown',
  }));
  if (reportType.value === 'accounts') return (sourceData.value.accounts || []).map((accountRecord) => ({
    rowIdentifier: accountRecord.accountIdentifier,
    account: accountRecord.accountIdentifier ? `ACC-${accountRecord.accountIdentifier}` : 'Account',
    name: [accountRecord.firstName, accountRecord.lastName].filter(Boolean).join(' ') || 'Unnamed account',
    email: accountRecord.emailAddress || '—',
    role: accountRecord.roleDesignation || accountRecord.accountType || 'Unassigned',
    status: accountRecord.isActive === false ? 'Inactive' : 'Active',
    created: formatShortDate(accountRecord.createdTimestamp || ''),
  }));
  if (reportType.value === 'facilities') return (sourceData.value.venues || []).map((venueRecord) => ({
    rowIdentifier: venueRecord.venueIdentifier,
    venueName: venueRecord.venueName || 'Venue',
    location: venueRecord.venueLocation || '—',
    floor: venueRecord.floorLevel || '—',
    capacity: venueRecord.capacityLimit ?? '—',
    availabilityDate: venueRecord.availabilityDate ? formatShortDate(venueRecord.availabilityDate) : '—',
    operationalStatus: venueRecord.operationalStatus || 'Unknown',
    availabilityStatus: venueRecord.availabilityStatus || 'Unknown',
  }));
  return [];
});
const reportSummaryCards = computed(() => {
  return sourceData.value.reportPresentation?.summaryCards || [];
});
const reportDistribution = computed(() => {
  const colors = ['#16834a', '#e7b800', '#4f9bca', '#ea7959', '#8c78bd'];
  const distributionRows = sourceData.value.reportPresentation?.distribution || [];
  return distributionRows.map((distributionEntry, distributionIndex) => ({
    ...distributionEntry,
    color: colors[distributionIndex % colors.length],
  }));
});
const reportColumns = computed(() => ({
  reservations: [{ key: 'reference', label: 'Reference' }, { key: 'requester', label: 'Requester' }, { key: 'organization', label: 'Organization' }, { key: 'event', label: 'Event date' }, { key: 'status', label: 'Status' }],
  inventory: [{ key: 'asset', label: 'Asset ID' }, { key: 'equipmentName', label: 'Equipment' }, { key: 'category', label: 'Category' }, { key: 'total', label: 'Total' }, { key: 'available', label: 'Available' }, { key: 'reserved', label: 'Reserved' }, { key: 'maintenance', label: 'Maintenance' }, { key: 'status', label: 'Status' }],
  accounts: [{ key: 'account', label: 'Account ID' }, { key: 'name', label: 'Name' }, { key: 'email', label: 'Email' }, { key: 'role', label: 'Role' }, { key: 'status', label: 'Access' }, { key: 'created', label: 'Created' }],
  facilities: [{ key: 'venueName', label: 'Venue' }, { key: 'location', label: 'Location' }, { key: 'floor', label: 'Floor' }, { key: 'capacity', label: 'Capacity' }, { key: 'availabilityDate', label: 'Available from' }, { key: 'operationalStatus', label: 'Operational status' }, { key: 'availabilityStatus', label: 'Availability' }],
})[reportType.value] || []);
const previewRows = computed(() => reportRows.value.slice(0, 6));
const extraReportChunks = computed(() => {
  const rows = reportRows.value.slice(6);
  const chunks = [];
  for (let pageChunkStart = 0; pageChunkStart < rows.length; pageChunkStart += 20) chunks.push(rows.slice(pageChunkStart, pageChunkStart + 20));
  return chunks;
});
const totalReportPages = computed(() => reportType.value === 'analytics' ? 2 : 2 + extraReportChunks.value.length);

watch([sourceData, telemetryMode, reportType], generateGraphInterpretations, { immediate: true, deep: true });
onMounted(loadReportData);

/**
 * @function loadReportData
 * @description Loads report data and updates the domain store loading state.
 * @returns {Promise<void>}
 */
// ===== AI MODIFIED: loadReportData =====
async function loadReportData() {
  const requestSequence = ++reportRequestSequence;
  const requestedReportType = reportType.value;
  reportStore.setLoadingState(true);
  reportStore.setLoadError('');
  try {
    const reportPayload = await loadPdfReportDataService(requestedReportType, {
      startDateIso: dateStart,
      endDateIso: dateEnd,
    });
    if (requestSequence !== reportRequestSequence) return;
    reportStore.setReportData(reportPayload);
  } catch (reportError) {
    if (requestSequence !== reportRequestSequence) return;
    reportStore.setReportData({});
    reportStore.setLoadError(
      reportError?.response?.data?.errorMessage
      || reportError?.message
      || `Live ${reportTypeLabel.value.toLowerCase()} data could not be loaded.`
    );
  } finally {
    if (requestSequence === reportRequestSequence) {
      reportStore.setLoadingState(false);
    }
  }
}

/**
 * @function handleReportTypeChange
 * @description Applies report-specific editor defaults and refreshes the dataset.
 * @returns {void}
 */
function handleReportTypeChange() {
  telemetryMode.value = 'live';
  reportStore.setReportData({});
  const config = {
    analytics: {
      title: 'Operational Analytics & Equipment Readiness Report',
      brief: 'This executive brief synthesizes predictive demand modeling, inventory readiness risk scoring, and constrained allocation efficiency across tracked operational assets for the selected review window.',
      figures: ['Demand Forecasting Explanation', 'Readiness Risk Detection Explanation', 'Resource Allocation (R-ILP) Explanation', 'Equipment Utilization & Summary Explanation'],
    },
    reservations: {
      title: 'Reservation Activity & Fulfillment Report',
      brief: 'This report summarizes reservation activity during the selected reporting window, including request volume, workflow status, event dates, and fulfillment trends.',
      figures: ['Reservation Volume & Status', 'Request Fulfillment Findings', 'Reservation Register Coverage', 'Recommended Reservation Review'],
    },
    inventory: {
      title: 'Equipment Inventory & Readiness Report',
      brief: 'This report summarizes tracked equipment, unit availability, reserved quantities, maintenance levels, and operational readiness across the inventory register.',
      figures: ['Inventory Availability & Status', 'Equipment Readiness Findings', 'Inventory Register Coverage', 'Recommended Inventory Review'],
    },
    accounts: {
      title: 'Account Access & Role Summary Report',
      brief: 'This report summarizes accepted TechReserve accounts, role distribution, active access status, and account creation coverage for administrative review.',
      figures: ['Account Roles & Access', 'Account Status Findings', 'Account Register Coverage', 'Recommended Access Review'],
    },
    facilities: {
      title: 'Facilities & Venue Availability Report',
      brief: 'This report summarizes registered facilities and venues, including location, floor, capacity, operational status, and current availability.',
      figures: ['Venue Availability Summary', 'Operational Status Findings', 'Facilities Register Coverage', 'Recommended Facilities Review'],
    },
  }[reportType.value];
  if (config) {
    report.title = config.title;
    report.executiveBrief = config.brief;
    report.figures.forEach((figureRecord, figureIndex) => { figureRecord.label = `Fig ${figureIndex + 1}. ${config.figures[figureIndex]}`; });
  }
  loadReportData();
}

/**
 * @function generateGraphInterpretations
 * @description Applies backend report narratives or static simulated guidance.
 * @returns {void}
 */
function generateGraphInterpretations() {
  const simulatedNarratives = [
    'TLDR: Simulated reservation activity is shown for illustration only. Interpretation: use this preview to assess report layout, not to make operational decisions.',
    'TLDR: Simulated readiness bands are illustrative and do not represent live equipment. Interpretation: review verified inventory data before taking action.',
    'TLDR: Simulated allocation metrics are for demonstration. Interpretation: use the verified analytics report for operational planning.',
    'TLDR: All values in this preview are simulated. Interpretation: refresh live data before sharing or relying on this report.',
  ];
  const reportNarratives = reportType.value === 'analytics' && telemetryMode.value === 'simulated'
    ? simulatedNarratives
    : sourceData.value.reportPresentation?.interpretations;
  if (!Array.isArray(reportNarratives)) return;

  report.figures.forEach((figureRecord, figureIndex) => {
    const interpretationText = reportNarratives[figureIndex];
    if (typeof interpretationText === 'string') {
      figureRecord.explanation = interpretationText;
    }
  });
}

/**
 * @function resetReport
 * @description Restores the report editor to its default analytics state.
 * @returns {void}
 */
function resetReport() {
  Object.assign(report, {
    organization: 'TechReserve · Operations & Resource Intelligence Unit',
    title: 'Operational Analytics & Equipment Readiness Report',
    period: `${formatDate(dateStart)} – ${formatDate(dateEnd)}`,
    generatedAt: new Intl.DateTimeFormat('en', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date()),
    executiveBrief: 'This executive brief synthesizes predictive demand modeling, inventory readiness risk scoring, and constrained allocation efficiency across tracked operational assets for the selected review window.',
    preparedName: 'Alexandria M. Reyes',
    preparedRole: 'Lead Data & Operations Analyst',
    approvedName: 'Engr. Gabriel D. Santos',
    approvedRole: 'Director of Logistics & Readiness',
    signOffDate: new Intl.DateTimeFormat('en', { dateStyle: 'long' }).format(new Date()),
    figures: [
      { label: 'Fig 1. Demand Forecasting Explanation', explanation: 'TLDR: Demand projections summarize recent reservation activity. What this graph shows: observed activity and near-term forecast values across the selected reporting period. Interpretation: use projected demand to plan equipment availability and prepare for expected peaks.' },
      { label: 'Fig 2. Readiness Risk Detection Explanation', explanation: 'What this graph shows: equipment inventory distributed across readiness risk bands. Interpretation: review high-risk items and address overdue returns, low stock pressure, or inactive availability before demand increases.' },
      { label: 'Fig 3. Resource Allocation (R-ILP) Explanation', explanation: 'What this graph shows: allocation indicators for conflict reduction, equipment utilization, constraint satisfaction, and unassigned requests. Interpretation: resolve bottlenecks and rebalance inventory when the selected period shows capacity pressure.' },
      { label: 'Fig 4. Equipment Utilization & Summary Explanation', explanation: 'What this table shows: category-level utilization and the most requested equipment, paired with system-wide operational totals. Interpretation: use category demand and request volume to guide readiness and purchasing decisions.' },
    ],
  });
  reportType.value = 'analytics';
  telemetryMode.value = 'live';
  loadReportData();
}

/**
 * @function exportPdf
 * @description Exports the rendered report pages through the shared PDF adapter.
 * @returns {Promise<void>}
 */
async function exportPdf() {
  if (!documentRef.value || isExporting.value) return;
  isExporting.value = true;
  try {
    await exportPdfDocumentService(
      documentRef.value,
      `techreserve-executive-report-${dateStart}-to-${dateEnd}.pdf`
    );
  } catch (exportError) {
    reportStore.setLoadError(exportError?.message || 'Unable to create the PDF. Please try again.');
  } finally {
    isExporting.value = false;
  }
}

/**
 * @function formatDate
 * @description Formats an ISO date for the report display.
 * @param {string} dateValue
 * @returns {string}
 */
function formatDate(dateValue) {
  return new Intl.DateTimeFormat('en', { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(`${dateValue}T12:00:00`));
}
/**
 * @function formatShortDate
 * @description Formats an ISO date as a concise report label.
 * @param {string} dateValue
 * @returns {string}
 */
function formatShortDate(dateValue) {
  const date = new Date(dateValue);
  return Number.isNaN(date.getTime()) ? String(dateValue).slice(0, 8) : new Intl.DateTimeFormat('en', { month: 'short', day: 'numeric' }).format(date);
}
  return {
    report, reportType, telemetryMode, isExporting, isLoading, loadError, documentRef,
    reportTypeLabel, datasetHelpText, datasetOverviewTitle, datasetOverviewSubtitle,
    datasetTableTitle, datasetTableSubtitle, reportRows, reportColumns, previewRows,
    extraReportChunks, totalReportPages, models, metrics, chartLabels, forecastPoints,
    forecastDots, riskBands, riskFactors, optimizationMetrics, categoryMetrics,
    topEquipment, summaryMetrics, reportSummaryCards, reportDistribution,
    exportPdf, resetReport, handleReportTypeChange, generateGraphInterpretations,
    loadReportData,
  };
}