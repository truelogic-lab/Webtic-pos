<template>
  <div class="daily-report-page">
    <div class="container-fluid report-container">

      <div class="page-heading d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5 gap-3">
        <div>
          <h2>Daily Operations Report</h2>
          <p>End of Day (EOD) Summary</p>
        </div>

        <div class="d-flex gap-2 align-items-center d-print-none">
          <input type="date" class="form-control date-input" v-model="reportDate" @change="fetchReport" />
          <button class="btn btn-primary" @click="printReport">
            <i class="ri-printer-line me-1"></i> Print EOD
          </button>
        </div>
      </div>

      <div v-if="loading" class="text-center py-5 d-print-none">
        <div class="spinner-border text-primary"></div>
      </div>

      <div v-else-if="data" id="print-area">

        <div class="d-none d-print-block print-heading text-center mb-4">
          <h3>End of Day Report</h3>
          <p>{{ new Date(data.date).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}</p>
        </div>

        <section class="summary-section mb-5">
          <h5 class="section-title">Daily Summary</h5>
          <div class="row g-4">
            <div class="col-6 col-md-3">
              <div class="summary-item">
                <span>Total Sales</span>
                <strong>KSh {{ formatCurrency(data.totals.sales) }}</strong>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="summary-item">
                <span>Orders</span>
                <strong>{{ data.totals.orders }}</strong>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="summary-item">
                <span>Expenses</span>
                <strong class="text-danger">KSh {{ formatCurrency(data.totals.expenses) }}</strong>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="summary-item">
                <span>Net Profit</span>
                <strong class="text-success">KSh {{ formatCurrency(data.totals.net_profit) }}</strong>
              </div>
            </div>
          </div>
        </section>

        <div class="row g-5 mb-5">
          <div class="col-12 col-lg-4">
            <section class="report-section">
              <h5 class="section-title">Cash Reconciliation</h5>
              <div class="cash-total">
                <span>Net Cash Collected</span>
                <strong>KSh {{ formatCurrency(data.totals.net_cash) }}</strong>
              </div>
            </section>
          </div>

          <div class="col-12 col-lg-8">
            <section class="report-section">
              <h5 class="section-title">Shift Log</h5>
              <div class="table-responsive">
                <table class="table report-table align-middle">
                  <thead>
                    <tr>
                      <th>Cashier</th>
                      <th>Time</th>
                      <th>Status</th>
                      <th class="text-end">Difference</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(shift, i) in data.shifts" :key="i">
                      <td class="fw-semibold">{{ shift.user }}</td>
                      <td class="small">{{ formatTime(shift.opened_at) }} - {{ shift.closed_at ? formatTime(shift.closed_at) : 'Open' }}</td>
                      <td>
                        <span :class="shift.status === 'closed' ? 'status-closed' : 'status-open'">
                          {{ shift.status }}
                        </span>
                      </td>
                      <td class="text-end fw-semibold" :class="shift.difference < 0 ? 'text-danger' : (shift.difference > 0 ? 'text-info' : 'text-success')">
                        {{ shift.difference !== null ? 'KSh ' + formatCurrency(shift.difference) : '-' }}
                      </td>
                    </tr>
                    <tr v-if="data.shifts.length === 0">
                      <td colspan="4" class="empty-row">No shifts recorded.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </section>
          </div>
        </div>

        <section class="report-section">
          <h5 class="section-title">Items Sold Today</h5>
          <div class="table-responsive">
            <table class="table report-table align-middle">
              <thead>
                <tr>
                  <th>Item</th>
                  <th class="text-end">Quantity</th>
                  <th class="text-end">Revenue</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in data.item_sales" :key="item.menu_item_id">
                  <td class="fw-semibold">{{ item.menu_item?.name }}</td>
                  <td class="text-end">{{ item.total_qty }}</td>
                  <td class="text-end fw-semibold">KSh {{ formatCurrency(item.revenue) }}</td>
                </tr>
                <tr v-if="data.item_sales.length === 0">
                  <td colspan="3" class="empty-row">No items sold.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const loading = ref(true)
const data = ref<any>(null)
const reportDate = ref(new Date().toISOString().split('T')[0])

const formatCurrency = (v: any) => Number(v || 0).toLocaleString()
const formatTime = (d: string) => d ? new Date(d).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '-'

const fetchReport = async () => {
  loading.value = true
  try {
    const res = await api.get(`/reports/daily?date=${reportDate.value}`)
    data.value = res.data
  } catch (err) {
    showAlert('Failed to load daily report', 'danger')
  } finally {
    loading.value = false
  }
}

const printReport = () => {
  window.print()
}

onMounted(fetchReport)
</script>

<style scoped>
.daily-report-page {
  min-height: 100vh;
  padding: 30px;
  background: transparent;
  color: var(--bs-body-color);
}

.report-container {
  max-width: 1200px;
  margin: 0 auto;
}

.page-heading h2 {
  font-size: 23px;
  font-weight: 700;
  margin-bottom: 5px;
}

.page-heading p {
  color: var(--bs-secondary-color);
  font-size: 13px;
  margin: 0;
}

.date-input {
  width: auto;
  min-width: 150px;
  background: transparent;
  color: var(--bs-body-color);
}

.section-title {
  font-size: 16px;
  font-weight: 700;
  margin-bottom: 20px;
}

.summary-section {
  padding-bottom: 28px;
  border-bottom: 1px solid var(--bs-border-color);
}

.summary-item {
  display: flex;
  flex-direction: column;
  gap: 9px;
}

.summary-item span,
.cash-total span {
  color: var(--bs-secondary-color);
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .035em;
}

.summary-item strong {
  font-size: 20px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.cash-total {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 15px 0;
  border-top: 1px solid var(--bs-border-color);
  border-bottom: 1px solid var(--bs-border-color);
}

.cash-total strong {
  font-size: 21px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.report-table {
  margin: 0;
  font-size: 13px;
  --bs-table-bg: transparent;
  --bs-table-hover-bg: var(--bs-tertiary-bg);
}

.report-table thead th {
  padding: 13px 12px;
  color: var(--bs-secondary-color);
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  border-top: 1px solid var(--bs-border-color);
  border-bottom: 1px solid var(--bs-border-color);
  white-space: nowrap;
}

.report-table tbody td {
  padding: 14px 12px;
  border-bottom: 1px solid var(--bs-border-color);
}

.status-closed,
.status-open {
  display: inline-block;
  font-size: 11px;
  font-weight: 600;
  text-transform: capitalize;
}

.status-closed {
  color: var(--bs-secondary-color);
}

.status-open {
  color: var(--bs-success);
}

.empty-row {
  padding: 28px 12px !important;
  text-align: center;
  color: var(--bs-secondary-color);
}

.print-heading h3 {
  font-weight: 700;
}

.print-heading p {
  color: #555;
  font-size: 13px;
}

@media (max-width: 767px) {
  .daily-report-page {
    padding: 20px 12px;
  }

  .summary-item strong {
    font-size: 17px;
  }

  .report-table {
    min-width: 540px;
  }
}

@media print {
  .daily-report-page {
    padding: 0 !important;
    background: #fff !important;
    color: #222 !important;
  }

  .report-container {
    max-width: 100% !important;
    padding: 0 !important;
  }

  .d-print-none {
    display: none !important;
  }

  .d-print-block {
    display: block !important;
  }

  .report-table {
    min-width: 0 !important;
  }

  .report-table thead th,
  .report-table tbody td {
    color: #222 !important;
  }

  .summary-section,
  .report-section {
    break-inside: avoid;
  }
}
</style>
