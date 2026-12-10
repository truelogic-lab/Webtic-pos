<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <!-- Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3 d-print-none">
        <div>
          <h2 class="fw-bold mb-1">Payments Ledger</h2>
          <p class="text-secondary mb-0">Record of all Cash and M-Pesa transactions.</p>
        </div>
        
        <div class="d-flex gap-2 flex-wrap">
          <button class="btn btn-outline-dark fw-medium" @click="printLedger">
            <i class="ri-printer-line me-1"></i> Print
          </button>
          <button class="btn btn-outline-success fw-medium" @click="exportCSV">
            <i class="ri-file-excel-line me-1"></i> Export CSV
          </button>
        </div>
      </div>

      <!-- Date Filter -->
      <div class="bg-white border rounded-3 p-2 mb-4 shadow-sm d-flex gap-2 align-items-center d-print-none">
        <input type="date" class="form-control form-control-sm border-0" v-model="startDate" />
        <span class="text-secondary small fw-bold">to</span>
        <input type="date" class="form-control form-control-sm border-0" v-model="endDate" />
        <button class="btn btn-primary btn-sm fw-bold px-3" @click="fetchPayments" :disabled="loading">
          {{ loading ? '...' : 'Apply' }}
        </button>
      </div>

      <div v-if="loading" class="text-center py-5 d-print-none"><div class="spinner-border text-primary"></div></div>

      <div v-else-if="data">
        
        <!-- Print Header (Only visible when printing) -->
        <div class="d-none d-print-block mb-4 text-center">
          <h3 class="fw-bold mb-1">{{ settings.company_name }}</h3>
          <p class="mb-1">{{ settings.address }} | {{ settings.phone }}</p>
          <h5 class="fw-bold mt-3">Payments Ledger</h5>
          <p class="text-secondary small">{{ data.period.start }} to {{ data.period.end }}</p>
        </div>

        <!-- Summary Cards -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-md-4">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1">TOTAL CASH</span>
              <h4 class="fw-bold mb-0 text-success">KSh {{ formatCurrency(data.summary.total_cash) }}</h4>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1">TOTAL M-PESA</span>
              <h4 class="fw-bold mb-0 text-primary">KSh {{ formatCurrency(data.summary.total_mpesa) }}</h4>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1">GRAND TOTAL</span>
              <h4 class="fw-bold mb-0 text-dark">KSh {{ formatCurrency(data.summary.total_all) }}</h4>
            </div>
          </div>
        </div>

        <!-- Payments Table -->
        <div class="bg-white border rounded-3 shadow-sm">
          <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
              <thead class="bg-light text-secondary small text-uppercase">
                <tr>
                  <th class="py-3 px-4 border-0 fw-semibold">Date & Time</th>
                  <th class="py-3 border-0 fw-semibold">Receipt No.</th>
                  <th class="py-3 border-0 fw-semibold">Cashier</th>
                  <th class="py-3 border-0 fw-semibold">Method</th>
                  <th class="py-3 border-0 fw-semibold">Details</th>
                  <th class="py-3 px-4 border-0 fw-semibold text-end">Amount</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="p in data.payments" :key="p.id">
                  <td class="py-3 px-4 text-secondary">
                    <div class="fw-medium text-dark">{{ new Date(p.date).toLocaleDateString() }}</div>
                    <small>{{ new Date(p.date).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}</small>
                  </td>
                  <td class="py-3 fw-medium text-primary">{{ p.reference }}</td>
                  <td class="py-3 text-secondary">{{ p.cashier }}</td>
                  <td class="py-3">
                    <span v-if="p.method === 'cash'" class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                      <i class="ri-money-dollar-circle-line me-1"></i> Cash
                    </span>
                    <span v-else class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                      <i class="ri-smartphone-line me-1"></i> M-Pesa
                    </span>
                  </td>
                  <td class="py-3 text-secondary small">
                    <span v-if="p.method === 'mpesa'">{{ p.mpesa_number }}</span>
                    <span v-else>-</span>
                  </td>
                  <td class="py-3 px-4 text-end fw-bold text-dark">KSh {{ formatCurrency(p.amount) }}</td>
                </tr>
                <tr v-if="data.payments.length === 0">
                  <td colspan="6" class="text-center py-5 text-secondary">No payments in this period.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Print Footer -->
        <div class="d-none d-print-block mt-4 text-center text-secondary small">
          <p>Generated on {{ new Date().toLocaleString() }}</p>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useSettings } from '../../composables/useSettings'

const { showAlert } = useAlert()
const { settings } = useSettings()

const loading = ref(true)
const data = ref<any>(null)

const startDate = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0])
const endDate = ref(new Date().toISOString().split('T')[0])

const formatCurrency = (v: any) => Number(v || 0).toLocaleString()

const fetchPayments = async () => {
  loading.value = true
  try {
    const res = await api.get(`/payments?start_date=${startDate.value}&end_date=${endDate.value}`)
    data.value = res.data
  } catch (err) {
    showAlert('Failed to load payments', 'danger')
  } finally {
    loading.value = false
  }
}

const printLedger = () => {
  window.print()
}

const exportCSV = () => {
  if (!data.value || data.value.payments.length === 0) {
    showAlert('No payments to export', 'danger')
    return
  }

  const headers = ['Date', 'Time', 'Receipt No.', 'Cashier', 'Method', 'M-Pesa Number', 'Amount (KSh)']
  const rows = data.value.payments.map((p: any) => [
    new Date(p.date).toLocaleDateString(),
    new Date(p.date).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    p.reference,
    `"${p.cashier}"`,
    p.method.toUpperCase(),
    p.mpesa_number || '-',
    parseFloat(p.amount).toFixed(2)
  ])

  // Add summary row at the bottom
  rows.push([])
  rows.push(['', '', '', '', '', 'TOTAL CASH', data.value.summary.total_cash.toFixed(2)])
  rows.push(['', '', '', '', '', 'TOTAL M-PESA', data.value.summary.total_mpesa.toFixed(2)])
  rows.push(['', '', '', '', '', 'GRAND TOTAL', data.value.summary.total_all.toFixed(2)])

  const csvContent = [headers.join(','), ...rows.map((r: any) => r.join(','))].join('\n')
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const link = document.createElement('a')
  const url = URL.createObjectURL(blob)
  link.setAttribute('href', url)
  link.setAttribute('download', `Payments_Ledger_${startDate.value}_to_${endDate.value}.csv`)
  link.style.visibility = 'hidden'
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)

  showAlert('CSV downloaded successfully', 'success')
}

onMounted(fetchPayments)
</script>

<style scoped>
@media print {
  body { background-color: white !important; }
  .container-fluid { max-width: 100% !important; padding: 0 !important; }
  .d-print-none { display: none !important; }
  .d-print-block { display: block !important; }
  .shadow-sm { box-shadow: none !important; }
  .table { font-size: 11px; }
  .table th, .table td { border-color: #cbd5e1 !important; padding: 6px !important; }
  .bg-light { background-color: #f8fafc !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .badge { border: 1px solid #cbd5e1 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>

<style scoped>
.bg-light.min-vh-100 {
  background: #f6f8f9 !important;
}

.container-fluid {
  max-width: 1250px !important;
}

h2 {
  color: #1d3039;
  font-size: 1.65rem;
  letter-spacing: -0.045em;
}

.text-secondary {
  color: #74838b !important;
}

.bg-white.border.rounded-3 {
  border-color: #e5ebee !important;
  border-radius: 10px !important;
  box-shadow: none !important;
}

.shadow-sm {
  box-shadow: none !important;
}

.btn {
  border-radius: 7px;
  font-size: 0.84rem;
}

.btn-primary {
  background: #159eae;
  border-color: #159eae;
}

.btn-primary:hover {
  background: #108b99;
  border-color: #108b99;
}

.btn-outline-dark {
  border-color: #dce5e8;
  color: #425761;
}

.btn-outline-success {
  border-color: #cfe5dc;
  color: #16866e;
}

input[type="date"] {
  min-width: 135px;
  color: #344952;
  font-size: 0.83rem;
  box-shadow: none !important;
}

.table {
  color: #344952;
  font-size: 0.85rem;
  white-space: nowrap;
}

.table > :not(caption) > * > * {
  padding-top: 0.85rem;
  padding-bottom: 0.85rem;
  border-bottom-color: #edf1f3;
}

.table thead th {
  background: #f7f9fa;
  color: #71818a;
  font-size: 0.69rem;
  letter-spacing: 0.055em;
}

.table tbody tr:hover td {
  background: #f8fbfc;
}

.table .text-dark {
  color: #293f48 !important;
}

.table .text-primary {
  color: #168b99 !important;
}

.table .text-success {
  color: #16866e !important;
}

.badge {
  padding: 0.42rem 0.65rem;
  border-radius: 6px !important;
  font-size: 0.7rem;
  font-weight: 650;
}

.bg-success.bg-opacity-10 {
  background: #edf7f2 !important;
}

.bg-primary.bg-opacity-10 {
  background: #eaf6f8 !important;
}

.border-success {
  border-color: #c9e7d9 !important;
}

.border-primary {
  border-color: #c7e7eb !important;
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

  .d-flex.gap-2.flex-wrap .btn {
    flex: 1;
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

  .row.g-3 {
    --bs-gutter-y: 0.75rem;
  }

  .table {
    font-size: 0.79rem;
  }

  .table > :not(caption) > * > * {
    padding: 0.7rem;
  }
}
</style>
