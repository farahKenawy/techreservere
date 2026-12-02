// ===== AI MODIFIED CONTRACT: PdfReportDataResponse =====
// CONTRACT CHANGE: Add facility and venue report data to the supported report types.
/**
 * @typedef {Object} PdfReportSummary
 * @property {number} [totalEquipment]
 * @property {number} [activeReservations]
 * @property {number} [pendingRequests]
 * @property {number} [completedThisPeriod]
 */

/**
 * @typedef {Object} PdfReportForecastPoint
 * @property {string} [label]
 * @property {string} [date]
 * @property {number} [value]
 * @property {number} [count]
 * @property {number} [forecast]
 */

/**
 * @typedef {Object} PdfReportForecast
 * @property {Array<PdfReportForecastPoint>} [forecastSeries]
 * @property {number} [peakValue]
 * @property {string} [peakDate]
 * @property {string} [modelName]
 * @property {string} [model]
 * @property {number} [growthPercent]
 * @property {string} [validationStatus]
 */

/**
 * @typedef {Object} PdfReportRiskBand
 * @property {string} [label]
 * @property {string} [name]
 * @property {number} [count]
 */

/**
 * @typedef {Object} PdfReportRiskDistribution
 * @property {Array<PdfReportRiskBand>} [bands]
 * @property {Array<PdfReportRiskBand>} [riskBands]
 * @property {Array<string>} [topRiskFactors]
 */

/**
 * @typedef {Object} PdfReportOptimizationMetric
 * @property {string} [label]
 * @property {number} [value]
 */

/**
 * @typedef {Object} PdfReportCategoryMetric
 * @property {string} [category]
 * @property {string} [label]
 * @property {string} [name]
 * @property {number} [utilizationRate]
 * @property {number} [utilization]
 * @property {number} [value]
 */

/**
 * @typedef {Object} PdfReportTopEquipment
 * @property {string} [name]
 * @property {string} [equipmentName]
 * @property {number} [count]
 * @property {number} [requestCount]
 * @property {string} [action]
 * @property {string} [recommendedAction]
 * @property {number} [rate]
 */

/**
 * @typedef {Object} PdfReportReservation
 * @property {number|string} [reservationIdentifier]
 * @property {string} [reservationCode]
 * @property {string} [borrowerFirstName]
 * @property {string} [borrowerLastName]
 * @property {string} [borrowerFullName]
 * @property {string} [organizationName]
 * @property {string} [eventDateTime]
 * @property {string} [currentStatus]
 */

/**
 * @typedef {Object} PdfReportEquipment
 * @property {number|string} [equipmentIdentifier]
 * @property {string} [equipmentName]
 * @property {string} [equipmentCategory]
 * @property {string} [categoryName]
 * @property {string} [assetId]
 * @property {number} [totalQuantity]
 * @property {number} [availableQuantity]
 * @property {number} [reservedQuantity]
 * @property {number} [underMaintenanceQuantity]
 * @property {string} [operationalStatus]
 * @property {string} [equipmentState]
 */

/**
 * @typedef {Object} PdfReportAccount
 * @property {number|string} [accountIdentifier]
 * @property {string} [firstName]
 * @property {string} [lastName]
 * @property {string} [emailAddress]
 * @property {string} [roleDesignation]
 * @property {string} [accountType]
 * @property {boolean} [isActive]
 * @property {string} [createdTimestamp]
 */

/**
 * @typedef {Object} PdfReportVenue
 * @property {number|string} [venueIdentifier]
 * @property {string} [venueName]
 * @property {string|null} [venueLocation]
 * @property {string|null} [floorLevel]
 * @property {number|null} [capacityLimit]
 * @property {string|null} [availabilityDate]
 * @property {string} [operationalStatus]
 * @property {string} [availabilityStatus]
 */

/**
 * @typedef {'analytics'|'reservations'|'inventory'|'accounts'|'facilities'} PdfReportType
 */

/**
 * @typedef {Object} PdfReportDateRange
 * @property {string} startDateIso
 * @property {string} endDateIso
 */

/**
 * @typedef {Object} PdfReportSummaryCard
 * @property {string} label
 * @property {number} value
 * @property {string} note
 */

/**
 * @typedef {Object} PdfReportDistributionEntry
 * @property {string} label
 * @property {number} count
 * @property {number} percent
 */

/**
 * @typedef {Object} PdfReportPresentation
 * @property {Array<PdfReportSummaryCard>} summaryCards
 * @property {Array<PdfReportDistributionEntry>} distribution
 * @property {Array<string>} interpretations
 * @property {number} recordCount
 * @property {number|null} riskScore
 * @property {string|null} riskStatus
 */

/**
 * @typedef {Object} PdfReportDataset
 * @property {PdfReportSummary} [summary]
 * @property {PdfReportForecast} [forecast]
 * @property {PdfReportRiskDistribution} [riskDistribution]
 * @property {Array<PdfReportOptimizationMetric>} [optimizationMetrics]
 * @property {Array<PdfReportCategoryMetric>} [utilizationByCategory]
 * @property {Array<PdfReportTopEquipment>} [topEquipment]
 * @property {Array<PdfReportReservation>} [reservations]
 * @property {Array<PdfReportEquipment>} [equipment]
 * @property {Array<PdfReportAccount>} [accounts]
 * @property {Array<PdfReportVenue>} [venues]
 * @property {PdfReportPresentation} reportPresentation
 */

/**
 * @typedef {Object} PdfReportDataResponse
 * @property {PdfReportType} reportType
 * @property {PdfReportDataset} reportData
 */
