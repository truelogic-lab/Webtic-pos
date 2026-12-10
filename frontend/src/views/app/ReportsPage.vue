<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1200px;">
      
      <!-- Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Financial Reports</h2>
          <p class="text-secondary mb-0">Statutory, P&L, and Cash Flow.</p>
        </div>
        
        <!-- Date Filter -->
        <div class="bg-white border rounded-3 p-2 shadow-sm d-flex gap-2 align-items-center">
          <input type="date" class="form-control form-control-sm border-0" v-model="startDate" />
          <span class="text-secondary small fw-bold">to</span>
          <input type="date" class="form-control form-control-sm border-0" v-model="endDate" />
          <button class="btn btn-primary btn-sm fw-bold px-3" @click="fetchReport" :disabled="loading">
            {{ loading ? '...' : 'Apply' }}
          </button>
        </div>
      </div>

      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <div v-else-if="report">
        
        <!-- Charts of Accounts (P&L Statement Style) -->
        <div class="bg-white border rounded-3 shadow-sm mb-4">
          <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0">Profit & Loss Statement</h6>
            <small class="text-secondary">{{ report.period.start }} to {{ report.period.end }}</small>
          </div>
          <div class="table-responsive">
            <table class="table table-borderless mb-0">
              <tbody>
                <!-- REVENUE -->
                <tr class="bg-light"><td colspan="2" class="px-4 py-2 fw-bold text-uppercase small text-secondary">Revenue</td></tr>
                <tr><td class="px-4 text-dark">Food & Beverage Sales</td><td class="px-4 text-end">KSh {{ formatCurrency(report.financials.sales) }}</td></tr>
                <tr class="border-top"><td class="px-4 fw-bold">Total Revenue</td><td class="px-4 text-end fw-bold">KSh {{ formatCurrency(report.financials.sales) }}</td></tr>

                <!-- COST OF GOODS SOLD -->
                <tr class="bg-light"><td colspan="2" class="px-4 py-2 fw-bold text-uppercase small text-secondary">Cost of Goods Sold (COGS)</td></tr>
                <tr><td class="px-4 text-dark">Cost of Sales (Food/Drink Costs)</td><td class="px-4 text-end text-danger">KSh {{ formatCurrency(report.financials.cogs) }}</td></tr>
                <tr class="border-top"><td class="px-4 fw-bold">Total COGS</td><td class="px-4 text-end fw-bold text-danger">KSh {{ formatCurrency(report.financials.cogs) }}</td></tr>

                <!-- GROSS PROFIT -->
                <tr class="bg-primary bg-opacity-10 border-top border-bottom"><td class="px-4 fw-bold fs-6">GROSS PROFIT</td><td class="px-4 text-end fw-bold fs-6">KSh {{ formatCurrency(report.financials.gross_profit) }}</td></tr>

                <!-- OPERATING EXPENSES -->
                <tr class="bg-light"><td colspan="2" class="px-4 py-2 fw-bold text-uppercase small text-secondary">Operating Expenses</td></tr>
                <tr v-for="exp in report.expense_breakdown" :key="exp.category">
                  <td class="px-4 text-dark">{{ exp.category }}</td>
                  <td class="px-4 text-end text-danger">KSh {{ formatCurrency(exp.total) }}</td>
                </tr>
                <tr v-if="report.expense_breakdown.length === 0"><td colspan="2" class="px-4 text-secondary">No expenses recorded.</td></tr>
                <tr class="border-top"><td class="px-4 fw-bold">Total Operating Expenses</td><td class="px-4 text-end fw-bold text-danger">KSh {{ formatCurrency(report.financials.expenses) }}</td></tr>

                <!-- NET PROFIT -->
                <tr class="bg-success bg-opacity-10 border-top border-bottom"><td class="px-4 fw-bold fs-6">NET PROFIT</td><td class="px-4 text-end fw-bold fs-6 text-success">KSh {{ formatCurrency(report.financials.net_profit) }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="row g-4 mb-4">
          <!-- Cash Reconciliation -->
          <div class="col-12 col-md-6">
            <div class="bg-white border rounded-3 shadow-sm h-100">
              <div class="px-4 py-3 border-bottom"><h6 class="fw-bold mb-0">Cash Reconciliation</h6></div>
              <table class="table table-hover mb-0">
                <tbody>
                  <tr><td class="px-4 text-secondary">Cash Received</td><td class="px-4 text-end">KSh {{ formatCurrency(report.cash_received) }}</td></tr>
                  <tr><td class="px-4 text-secondary">Change Given</td><td class="px-4 text-end text-danger">- KSh {{ formatCurrency(report.change_given) }}</td></tr>
                  <tr class="border-top"><td class="px-4 fw-bold">Net Cash in Drawer</td><td class="px-4 text-end fw-bold">KSh {{ formatCurrency(report.financials.cash_collected) }}</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Sales by Staff -->
          <div class="col-12 col-md-6">
            <div class="bg-white border rounded-3 shadow-sm h-100">
              <div class="px-4 py-3 border-bottom"><h6 class="fw-bold mb-0">Sales by Staff</h6></div>
              <table class="table table-hover mb-0">
                <thead class="bg-light text-secondary small text-uppercase"><tr><th class="px-4 py-2 border-0">Cashier</th><th class="px-4 py-2 border-0 text-end">Revenue</th></tr></thead>
                <tbody>
                  <tr v-for="s in report.staff_performance" :key="s.user_id">
                    <td class="px-4">{{ s.user?.name || 'Admin' }}</td>
                    <td class="px-4 text-end fw-medium">KSh {{ formatCurrency(s.revenue) }}</td>
                  </tr>
                  <tr v-if="report.staff_performance.length === 0"><td colspan="2" class="text-center py-4 text-secondary">No sales.</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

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
const report = ref<any>(null)

const startDate = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0])
const endDate = ref(new Date().toISOString().split('T')[0])

const formatCurrency = (v: any) => Number(v || 0).toLocaleString()

const fetchReport = async () => {
  loading.value = true
  try {
    const res = await api.get('/reports/summary', {
      params: { start_date: startDate.value, end_date: endDate.value }
    })
    report.value = res.data
  } catch (err) {
    showAlert('Failed to generate report', 'danger')
  } finally {
    loading.value = false
  }
}

onMounted(fetchReport)
</script>

<style scoped>
/* Financial reports: clean accounting interface */
.bg-light.min-vh-100 {
  background: #f6f8f9 !important;
}

.container-fluid {
  max-width: 1320px !important;
}

h2 {
  color: #172b35;
  font-size: 1.65rem;
  letter-spacing: -0.045em;
}

h6 {
  color: #203640;
  font-size: 0.94rem;
  letter-spacing: -0.015em;
}

.text-secondary {
  color: #74838b !important;
}

.bg-white.border.rounded-3 {
  border-color: #e5ebee !important;
  border-radius: 10px !important;
  box-shadow: none !important;
  overflow: hidden;
}

.shadow-sm {
  box-shadow: none !important;
}

.px-4.py-3.border-bottom {
  background: #fff;
  min-height: 54px;
}

input[type="date"] {
  min-width: 135px;
  color: #334952;
  font-size: 0.82rem;
  box-shadow: none !important;
}

input[type="date"]:focus {
  border-color: #19a9b8 !important;
}

.btn-primary {
  background: #159eae;
  border-color: #159eae;
  border-radius: 7px;
}

.btn-primary:hover,
.btn-primary:focus {
  background: #108b99;
  border-color: #108b99;
}

.table {
  color: #344952;
  font-size: 0.88rem;
}

.table > :not(caption) > * > * {
  padding-top: 0.78rem;
  padding-bottom: 0.78rem;
  border-bottom-color: #edf1f3;
}

.table tbody tr:last-child td {
  border-bottom: 0;
}

.table .bg-light td {
  background: #f7f9fa;
  color: #657780 !important;
  font-size: 0.72rem;
  letter-spacing: 0.065em;
}

.table .fw-bold {
  color: #203640;
}

.table .text-danger {
  color: #c45d5d !important;
}

.table .text-success {
  color: #16866e !important;
}

.table .bg-primary.bg-opacity-10 td {
  background: #eaf6f7;
  color: #147f8d;
  padding-top: 1rem;
  padding-bottom: 1rem;
}

.table .bg-success.bg-opacity-10 td {
  background: #edf7f2;
  color: #16795f;
  padding-top: 1rem;
  padding-bottom: 1rem;
}

.table thead th {
  background: #f7f9fa;
  color: #71818a;
  font-size: 0.7rem;
  letter-spacing: 0.06em;
}

.table-hover tbody tr:hover td {
  background: #f8fbfc;
}

.row.g-4 {
  --bs-gutter-x: 1rem;
  --bs-gutter-y: 1rem;
}

@media (max-width: 767.98px) {
  .bg-light.min-vh-100 {
    padding: 1rem !important;
  }

  .container-fluid {
    padding: 0 !important;
  }

  h2 {
    font-size: 1.4rem;
  }

  .d-flex.flex-column.flex-md-row {
    align-items: stretch !important;
  }

  .bg-white.border.rounded-3.p-2 {
    flex-wrap: wrap;
  }

  input[type="date"] {
    flex: 1;
    min-width: 0;
  }

  .bg-white.border.rounded-3.p-2 button {
    width: 100%;
  }

  .px-4 {
    padding-left: 1rem !important;
    padding-right: 1rem !important;
  }

  .table {
    font-size: 0.81rem;
  }

  .table > :not(caption) > * > * {
    padding-top: 0.7rem;
    padding-bottom: 0.7rem;
  }
}
</style>
