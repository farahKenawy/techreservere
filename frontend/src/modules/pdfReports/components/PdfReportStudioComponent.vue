<template>
<AdminSidebarLayoutComponent :role-label="'ADMINISTRATOR'" :navigation-items="adminNavigationItems">
    <main class="pdf-studio">
      <aside class="pdf-studio__editor">
        <header class="pdf-studio__brand">
          <div class="pdf-studio__brand-kicker"><span></span> Editorial Report Studio</div>
          <div class="pdf-studio__brand-row">
            <h1>PDF Report Builder</h1>
            <span class="pdf-studio__page-badge">A4 · {{ totalReportPages }} pages</span>
          </div>
        </header>

        <div class="pdf-studio__actions">
          <button class="pdf-studio__export" type="button" :disabled="isExporting" @click="exportPdf">
            <span aria-hidden="true">⇩</span>{{ isExporting ? 'Preparing PDF…' : 'Export / Save as PDF' }}
          </button>
          <button class="pdf-studio__reset" type="button" @click="resetReport">Reset</button>
        </div>

        <section v-if="reportType === 'analytics'" class="pdf-studio__telemetry">
          <div class="pdf-studio__section-heading"><span>Dataset telemetry mode</span><span class="pdf-studio__tag">{{ telemetryMode === 'live' ? 'Dashboard baseline' : 'Clearly labeled simulation' }}</span></div>
          <div class="pdf-studio__toggle">
            <button type="button" :class="{ active: telemetryMode === 'live' }" @click="telemetryMode = 'live'">Baseline (live)</button>
            <button type="button" :class="{ active: telemetryMode === 'simulated' }" @click="telemetryMode = 'simulated'">Simulated activity</button>
          </div>
          <p v-if="telemetryMode === 'simulated'">Preview values are illustrative and will be labeled as simulated in the PDF.</p>
        </section>

        <div class="pdf-studio__form">
          <section class="pdf-studio__form-section pdf-studio__form-section--dataset">
            <h2><span>↗</span> Report dataset</h2>
            <label>Choose report type
              <select v-model="reportType" @change="handleReportTypeChange">
                <option value="analytics">Analytics overview</option>
                <option value="reservations">Reservations</option>
                <option value="inventory">Inventory</option>
                <option value="accounts">Accounts</option>
                <option value="facilities">Facilities</option>
              </select>
            </label>
            <small>{{ datasetHelpText }}</small>
          </section>

          <section class="pdf-studio__form-section">
            <h2><span>1</span> Report header &amp; overview</h2>
            <label>Organization / Unit Name<input v-model="report.organization" /></label>
            <label>Report Main Title<input v-model="report.title" /></label>
            <div class="pdf-studio__field-grid">
              <label>Reporting Period<input v-model="report.period" /></label>
              <label>Generated Timestamp<input v-model="report.generatedAt" /></label>
            </div>
            <label>Executive Brief (Page 1 Narrative)<textarea v-model="report.executiveBrief" rows="4"></textarea></label>
          </section>

          <section class="pdf-studio__form-section pdf-studio__form-section--amber">
            <h2><span>2</span> Sign-off &amp; governance block</h2>
            <div class="pdf-studio__field-grid">
              <label>Prepared By (Name)<input v-model="report.preparedName" /></label>
              <label>Prepared By (Role/Title)<input v-model="report.preparedRole" /></label>
              <label>Approved By (Name)<input v-model="report.approvedName" /></label>
              <label>Approved By (Role/Title)<input v-model="report.approvedRole" /></label>
            </div>
            <label>Sign-Off Date<input v-model="report.signOffDate" /></label>
          </section>

          <section class="pdf-studio__form-section">
            <div class="pdf-studio__interpretation-heading">
              <h2><span>3</span> {{ reportType === 'analytics' ? 'Graph descriptions & interpretations' : 'Report interpretations' }}</h2>
              <button type="button" @click="generateGraphInterpretations">Regenerate</button>
            </div>
            <p class="pdf-studio__auto-note">Interpretations are generated from the current report data and remain editable.</p>
            <label v-for="(figureRecord, figureIndex) in report.figures" :key="figureRecord.label">{{ figureRecord.label }}<textarea v-model="figureRecord.explanation" rows="4"></textarea></label>
          </section>

          <p v-if="loadError" class="pdf-studio__error">{{ loadError }}</p>
          <button class="pdf-studio__refresh" type="button" :disabled="isLoading" @click="loadReportData">{{ isLoading ? `Refreshing ${reportTypeLabel.toLowerCase()} data…` : `Refresh ${reportTypeLabel.toLowerCase()} data` }}</button>
        </div>
      </aside>

      <section class="pdf-studio__preview-area">
        <div class="pdf-studio__preview-note">
          <strong>PRINT PREVIEW</strong>
          <span>Formatted as a <b>{{ totalReportPages }}-page Executive A4 Factsheet</b> with dedicated report interpretations.</span>
          <small>Tip: Enable “Background graphics” in the print dialog.</small>
        </div>

        <div ref="documentRef" class="pdf-studio__document">
          <article class="pdf-page pdf-page--one">
            <header class="pdf-page__header">
              <div class="pdf-page__unit"><img class="pdf-page__mark" src="@/assets/TechReserve_LogoB.png" alt="TechReserve logo" /><span>{{ report.organization }}</span></div>
              <span class="pdf-page__period">Period: {{ report.period }}</span>
              <h2>{{ report.title }}</h2>
              <p>Engine: TechReserve {{ reportTypeLabel }} Report <i></i> Generated: {{ report.generatedAt }}</p>
              <span v-if="telemetryMode === 'simulated'" class="pdf-page__simulation">SIMULATED ACTIVITY</span>
            </header>

            <div class="pdf-page__body">
              <section class="pdf-page__brief"><h3>Executive overview &amp; analytical scope</h3><p>{{ report.executiveBrief }}</p></section>
              <template v-if="reportType === 'analytics'">
              <section class="pdf-page__model-grid">
                <article v-for="model in models" :key="model.number" :class="`tone-${model.tone}`"><div><span>{{ model.number }}. {{ model.label }}</span><b>{{ model.algorithm }}</b></div><h3>{{ model.title }}</h3><p>{{ model.summary }}</p></article>
              </section>

              <section class="pdf-page__panel">
                <header class="pdf-page__panel-heading"><div><span class="pdf-page__figure">FIGURE 01</span><h3>Demand forecasting</h3><p>Forecasted reservation demand across the selected reporting window.</p></div><b>{{ metrics.forecastModel }}</b></header>
                <div class="pdf-page__forecast-row">
                  <div class="pdf-chart">
                    <svg viewBox="0 0 600 205" role="img" aria-label="Reservation demand trend chart">
                      <g class="pdf-chart__grid"><line v-for="gridCoordinate in [25, 62, 99, 136, 173]" :key="gridCoordinate" x1="42" :y1="gridCoordinate" x2="590" :y2="gridCoordinate" /></g>
                      <g class="pdf-chart__labels"><text v-for="(chartLabel, chartIndex) in chartLabels" :key="chartLabel" :x="42 + chartIndex * 91" y="197">{{ chartLabel }}</text></g>
                      <polyline class="pdf-chart__line" :points="forecastPoints" />
                      <circle v-for="(forecastPoint, pointIndex) in forecastDots" :key="pointIndex" :cx="forecastPoint.x" :cy="forecastPoint.y" r="4" />
                    </svg>
                  </div>
                  <aside class="pdf-page__insights"><h4>Forecast insights</h4><dl><div><dt>Forecasted peak</dt><dd>{{ metrics.peakDate }}<strong>{{ metrics.peakValue }} requests</strong></dd></div><div><dt>Expected growth</dt><dd><strong>{{ metrics.growth }}</strong>from previous period</dd></div><div><dt>Validation</dt><dd><strong>{{ metrics.forecastStatus }}</strong></dd></div></dl></aside>
                </div>
                <p class="pdf-page__interpretation"><b>GRAPH EXPLANATION &amp; ANALYTICAL INTERPRETATION</b>{{ report.figures[0].explanation }}</p>
              </section>

              <section class="pdf-page__panel">
                <header class="pdf-page__panel-heading"><div><span class="pdf-page__figure">FIGURE 02</span><h3>Readiness risk detection</h3><p>Risk level distribution across tracked equipment inventory.</p></div><b>{{ metrics.riskStatus }}</b></header>
                <div class="pdf-page__risk-row"><div class="pdf-page__risk-score"><strong>{{ metrics.riskScore }}%</strong><span>Risk index</span></div><ul><li v-for="band in riskBands" :key="band.label"><i :class="`risk-${band.tone}`"></i><span>{{ band.label }}</span><b>{{ band.count }} equip.</b></li></ul><aside><h4>Top risk factors monitored</h4><p v-for="factor in riskFactors" :key="factor">› {{ factor }}</p></aside></div>
                <p class="pdf-page__interpretation pdf-page__interpretation--green"><b>GRAPH EXPLANATION &amp; ANALYTICAL INTERPRETATION</b>{{ report.figures[1].explanation }}</p>
              </section>
              </template>
              <template v-else>
                <section class="pdf-page__model-grid pdf-page__model-grid--summary">
                  <article v-for="summaryCard in reportSummaryCards" :key="summaryCard.label" class="tone-green"><div><span>{{ summaryCard.label }}</span><b>{{ reportTypeLabel }}</b></div><h3>{{ summaryCard.value }}</h3><p>{{ summaryCard.note }}</p></article>
                </section>
                <section class="pdf-page__panel">
                  <header class="pdf-page__panel-heading"><div><span class="pdf-page__figure">FIGURE 01</span><h3>{{ datasetOverviewTitle }}</h3><p>{{ datasetOverviewSubtitle }}</p></div><b>{{ reportRows.length }} records</b></header>
                  <div class="pdf-page__distribution">
                    <div v-for="distributionEntry in reportDistribution" :key="distributionEntry.label"><span>{{ distributionEntry.label }}</span><i><em :style="{ width: `${distributionEntry.percent}%`, background: distributionEntry.color }"></em></i><b>{{ distributionEntry.count }}</b></div>
                  </div>
                  <p class="pdf-page__interpretation"><b>DATA SUMMARY &amp; INTERPRETATION</b>{{ report.figures[0].explanation }}</p>
                </section>
                <section class="pdf-page__panel">
                  <header class="pdf-page__panel-heading"><div><span class="pdf-page__figure">TABLE 01</span><h3>{{ datasetTableTitle }}</h3><p>{{ datasetTableSubtitle }}</p></div><b>{{ reportRows.length }} total</b></header>
                  <div class="pdf-page__data-table-wrap"><table class="pdf-page__data-table"><thead><tr><th v-for="tableColumn in reportColumns" :key="tableColumn.key">{{ tableColumn.label }}</th></tr></thead><tbody><tr v-for="(reportRecord, previewRowIndex) in previewRows" :key="reportRecord.rowIdentifier || previewRowIndex"><td v-for="tableColumn in reportColumns" :key="tableColumn.key">{{ reportRecord[tableColumn.key] ?? '—' }}</td></tr><tr v-if="!previewRows.length"><td :colspan="reportColumns.length">No {{ reportTypeLabel.toLowerCase() }} records are available for this report.</td></tr></tbody></table></div>
                  <p class="pdf-page__table-note">Showing {{ previewRows.length }} of {{ reportRows.length }} records. Additional records continue on following pages.</p>
                  <p class="pdf-page__interpretation pdf-page__interpretation--green"><b>KEY FINDING</b>{{ report.figures[1].explanation }}</p>
                </section>
              </template>
            </div>
            <footer class="pdf-page__footer"><span>Confidential {{ reportTypeLabel.toLowerCase() }} report · TechReserve</span><b>Page 1 of {{ totalReportPages }}</b></footer>
          </article>

          <article class="pdf-page pdf-page--two">
            <header class="pdf-page__running-header"><strong>{{ reportType === 'analytics' ? 'Operational optimization, utilization & governance' : `${reportTypeLabel} register & governance` }}</strong><span>{{ report.period }}</span></header>
            <div class="pdf-page__body pdf-page__body--second">
              <template v-if="reportType === 'analytics'">
              <section class="pdf-page__panel">
                <header class="pdf-page__panel-heading"><div><span class="pdf-page__figure">FIGURE 03</span><h3>Resource allocation optimization</h3><p>Efficiency indicators derived from requests, scheduling and inventory usage.</p></div><b>Solver: R-ILP linear</b></header>
                <div class="pdf-page__optimization-grid"><article v-for="metric in optimizationMetrics" :key="metric.label"><div><span>{{ metric.label }}</span><strong>{{ metric.value }}</strong></div><i><em :style="{ width: `${metric.width}%` }"></em></i><small>Decision rule: {{ metric.rule }}</small></article></div>
                <p class="pdf-page__interpretation"><b>GRAPH EXPLANATION &amp; ANALYTICAL INTERPRETATION</b>{{ report.figures[2].explanation }}</p>
              </section>

              <section class="pdf-page__panel">
                <header class="pdf-page__panel-heading"><div><span class="pdf-page__figure">FIGURE 04</span><h3>Equipment utilization overview</h3><p>Category-level utilization modeling and top equipment demand trends.</p></div><b>{{ metrics.utilizationStatus }}</b></header>
                <div class="pdf-page__utilization-layout"><div><h4>Category utilization modeling</h4><div v-if="categoryMetrics.length" class="pdf-page__bars"><div v-for="categoryMetric in categoryMetrics" :key="categoryMetric.label"><span>{{ categoryMetric.label }}</span><i><em :style="{ width: `${categoryMetric.value}%` }"></em></i><b>{{ categoryMetric.value }}%</b></div></div><p v-else class="pdf-page__empty">No category utilization data is available for this date range.</p>
                  <h4>Top frequently used equipment</h4><table><thead><tr><th>Equipment</th><th>Requests</th><th>Recommended action</th></tr></thead><tbody><tr v-for="equipmentEntry in topEquipment" :key="equipmentEntry.name"><td>{{ equipmentEntry.name }}</td><td>{{ equipmentEntry.count }}</td><td>{{ equipmentEntry.action }}</td></tr><tr v-if="!topEquipment.length"><td colspan="3">No equipment requests were recorded in this period.</td></tr></tbody></table></div>
                  <aside class="pdf-page__summary"><h4>System summary</h4><div v-for="summaryMetric in summaryMetrics" :key="summaryMetric.label"><span>{{ summaryMetric.label }}</span><b>{{ summaryMetric.value }}</b></div><strong>{{ telemetryMode === 'simulated' ? 'SIMULATED' : 'LIVE BASELINE' }}</strong></aside>
                </div>
                <p class="pdf-page__interpretation pdf-page__interpretation--green"> <b>GRAPH EXPLANATION &amp; ANALYTICAL INTERPRETATION</b>{{ report.figures[3].explanation }}</p>
              </section>
              </template>
              <template v-else>
                <section class="pdf-page__panel"><header class="pdf-page__panel-heading"><div><span class="pdf-page__figure">REPORT NOTES</span><h3>Operational interpretation</h3><p>Automatically generated from the selected report data.</p></div></header><p class="pdf-page__interpretation pdf-page__interpretation--green"><b>RECOMMENDED REVIEW</b>{{ report.figures[3].explanation }}</p></section>
              </template>

              <section class="pdf-page__signoff"><header><h3>Report certification &amp; executive sign-off</h3><span>Date issued: {{ report.signOffDate }}</span></header><div class="pdf-page__signoff-grid"><article><small>Prepared by:</small><strong>{{ report.preparedName }}</strong><span>{{ report.preparedRole }}</span><b>Signature / Date</b></article><article><small>Approved by:</small><strong>{{ report.approvedName }}</strong><span>{{ report.approvedRole }}</span><b>Signature / Date</b></article></div></section>
            </div>
            <footer class="pdf-page__footer"><span>End of executive report · {{ telemetryMode === 'simulated' ? 'Simulated telemetry' : 'Verified TechReserve data' }}</span><b>Page 2 of {{ totalReportPages }}</b></footer>
          </article>

          <article v-for="(reportChunk, reportChunkIndex) in extraReportChunks" :key="`register-${reportChunkIndex}`" class="pdf-page pdf-page--two">
            <header class="pdf-page__running-header"><strong>{{ reportTypeLabel }} detail register</strong><span>{{ report.period }}</span></header>
            <div class="pdf-page__body pdf-page__body--second">
              <section class="pdf-page__panel pdf-page__full-table-panel">
                <header class="pdf-page__panel-heading"><div><span class="pdf-page__figure">TABLE 01 · CONTINUED</span><h3>{{ reportTypeLabel }} records, continued</h3><p>Additional records from the selected dataset.</p></div><b>{{ reportChunk.length }} records</b></header>
                <div class="pdf-page__data-table-wrap"><table class="pdf-page__data-table"><thead><tr><th v-for="tableColumn in reportColumns" :key="tableColumn.key">{{ tableColumn.label }}</th></tr></thead><tbody><tr v-for="(reportRecord, reportRowIndex) in reportChunk" :key="reportRecord.rowIdentifier || reportRowIndex"><td v-for="tableColumn in reportColumns" :key="tableColumn.key">{{ reportRecord[tableColumn.key] ?? '—' }}</td></tr></tbody></table></div>
              </section>
            </div>
            <footer class="pdf-page__footer"><span>Confidential {{ reportTypeLabel.toLowerCase() }} report · TechReserve</span><b>Page {{ reportChunkIndex + 3 }} of {{ totalReportPages }}</b></footer>
          </article>
        </div>
      </section>
    </main>
  </AdminSidebarLayoutComponent>
</template>

<script setup>
// ===== AI MODIFIED: PdfReportStudioComponent =====
import AdminSidebarLayoutComponent from '@/shared/components/AdminSidebarLayoutComponent.vue';
import { adminNavigationItems } from '@/shared/constants/adminNavigationItems.js';
import { usePdfReportStudioComposable } from '@/modules/pdfReports/composables/usePdfReportStudioComposable.js';
import '@/shared/components/adminSidebarLayout.css';
import './PdfReportStudio.css';

const {
  report, reportType, telemetryMode, isExporting, isLoading, loadError, documentRef,
  reportTypeLabel, datasetHelpText, datasetOverviewTitle, datasetOverviewSubtitle,
  datasetTableTitle, datasetTableSubtitle, reportRows, reportColumns, previewRows,
  extraReportChunks, totalReportPages, models, metrics, chartLabels, forecastPoints,
  forecastDots, riskBands, riskFactors, optimizationMetrics, categoryMetrics,
  topEquipment, summaryMetrics, reportSummaryCards, reportDistribution,
  exportPdf, resetReport, handleReportTypeChange, generateGraphInterpretations,
  loadReportData,
} = usePdfReportStudioComposable();
</script>