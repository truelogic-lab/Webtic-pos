<template>
  <div class="payments-page">
    <div class="payments-container">

      <header class="page-header d-print-none">
        <div>
          <h2>Payment records</h2>
          <p>View and manage recorded payment transactions.</p>
        </div>

        <div class="header-actions">
          <button class="btn btn-outline-secondary" @click="printLedger">
            <i class="ri-printer-line me-1"></i> Print
          </button>
          <button class="btn btn-outline-secondary" @click="exportCSV">
            <i class="ri-download-line me-1"></i> Export CSV
          </button>
        </div>
      </header>

      <div class="filter-bar d-print-none">
        <div class="date-field">
          <label for="payment-start">From</label>
          <input
            id="payment-start"
            type="date"
            v-model="startDate"
            class="form-control"
          />
        </div>

        <div class="date-field">
          <label for="payment-end">To</label>
          <input
            id="payment-end"
            type="date"
            v-model="endDate"
            class="form-control"
          />
        </div>

        <button
          class="btn btn-primary apply-button"
          @click="fetchPayments"
          :disabled="loading"
        >
          {{ loading ? 'Loading...' : 'Apply filters' }}
        </button>
      </div>

      <div v-if="loading" class="loading-state d-print-none">
        <div class="spinner-border spinner-border-sm text-primary"></div>
        <span>Loading payment records...</span>
      </div>

      <div v-else-if="data">

        <div class="print-heading d-none d-print-block">
          <h3>{{ settings.company_name }}</h3>
          <p>{{ settings.address }} | {{ settings.phone }}</p>
          <h4>Payment records</h4>
          <p>{{ data.period.start }} to {{ data.period.end }}</p>
        </div>

        <section class="summary-section">
          <div class="summary-item">
            <span class="summary-label">Cash received</span>
            <strong>KSh {{ formatCurrency(data.summary.total_cash) }}</strong>
          </div>

          <div class="summary-item">
            <span class="summary-label">M-Pesa received</span>
            <strong>KSh {{ formatCurrency(data.summary.total_mpesa) }}</strong>
          </div>

          <div class="summary-item summary-total">
            <span class="summary-label">Total received</span>
            <strong>KSh {{ formatCurrency(data.summary.total_all) }}</strong>
          </div>
        </section>

        <section class="records-section">
          <div class="records-heading">
            <div>
              <h3>Transactions</h3>
              <span>{{ data.payments.length }} records</span>
            </div>
            <span class="records-period">
              {{ data.period.start }} — {{ data.period.end }}
            </span>
          </div>

          <div class="table-responsive">
            <table class="table payments-table mb-0">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Receipt number</th>
                  <th>Cashier</th>
                  <th>Method</th>
                  <th>Payment details</th>
                  <th class="text-end">Amount</th>
                </tr>
              </thead>

              <tbody>
                <tr v-for="p in data.payments" :key="p.id">
                  <td>
                    <div class="date-main">
                      {{ new Date(p.date).toLocaleDateString() }}
                    </div>
                    <small class="date-time">
                      {{ new Date(p.date).toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit'
                      }) }}
                    </small>
                  </td>

                  <td>
                    <span class="receipt-reference">{{ p.reference }}</span>
                  </td>

                  <td>{{ p.cashier }}</td>

                  <td>
                    <span class="method-label">
                      <span
                        class="method-dot"
                        :class="p.method === 'cash' ? 'cash-dot' : 'mpesa-dot'"
                      ></span>
                      {{ p.method === 'cash' ? 'Cash' : 'M-Pesa' }}
                    </span>
                  </td>

                  <td class="payment-detail">
                    {{ p.method === 'mpesa' ? (p.mpesa_number || '-') : '—' }}
                  </td>

                  <td class="text-end amount-cell">
                    KSh {{ formatCurrency(p.amount) }}
                  </td>
                </tr>

                <tr v-if="data.payments.length === 0">
                  <td colspan="6" class="empty-state">
                    <i class="ri-file-list-3-line"></i>
                    <p>No payment records found for this period.</p>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <div class="print-footer d-none d-print-block">
          Generated on {{ new Date().toLocaleString() }}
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

const startDate = ref(
  new Date(new Date().getFullYear(), new Date().getMonth(), 1)
    .toISOString().split('T')[0]
)

const endDate = ref(new Date().toISOString().split('T')[0])

const formatCurrency = (v: any) => Number(v || 0).toLocaleString()

const fetchPayments = async () => {
  loading.value = true

  try {
    const res = await api.get(
      `/payments?start_date=${startDate.value}&end_date=${endDate.value}`
    )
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

  const headers = [
    'Date',
    'Time',
    'Receipt No.',
    'Cashier',
    'Method',
    'M-Pesa Number',
    'Amount (KSh)'
  ]

  const rows = data.value.payments.map((p: any) => [
    new Date(p.date).toLocaleDateString(),
    new Date(p.date).toLocaleTimeString([], {
      hour: '2-digit',
      minute: '2-digit'
    }),
    p.reference,
    `"${p.cashier}"`,
    p.method.toUpperCase(),
    p.mpesa_number || '-',
    parseFloat(p.amount).toFixed(2)
  ])

  rows.push([])
  rows.push([
    '', '', '', '', '', 'TOTAL CASH',
    data.value.summary.total_cash.toFixed(2)
  ])
  rows.push([
    '', '', '', '', '', 'TOTAL M-PESA',
    data.value.summary.total_mpesa.toFixed(2)
  ])
  rows.push([
    '', '', '', '', '', 'GRAND TOTAL',
    data.value.summary.total_all.toFixed(2)
  ])

  const csvContent = [
    headers.join(','),
    ...rows.map((r: any) => r.join(','))
  ].join('\n')

  const blob = new Blob([csvContent], {
    type: 'text/csv;charset=utf-8;'
  })

  const link = document.createElement('a')
  const url = URL.createObjectURL(blob)

  link.setAttribute('href', url)
  link.setAttribute(
    'download',
    `Payments_Ledger_${startDate.value}_to_${endDate.value}.csv`
  )

  link.style.visibility = 'hidden'
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)

  showAlert('CSV downloaded successfully', 'success')
}

onMounted(fetchPayments)
</script>

<style scoped>
.payments-page {
  min-height: 100vh;
  padding: 30px 32px;
  background: #f7f9fa;
  color: #293b43;
}

.payments-container {
  width: 100%;
  max-width: 1400px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 27px;
}

.page-header h2 {
  margin: 0 0 5px;
  color: #263b43;
  font-size: 1.55rem;
  font-weight: 600;
  letter-spacing: -0.035em;
}

.page-header p {
  margin: 0;
  color: #78868d;
  font-size: 0.88rem;
}

.header-actions {
  display: flex;
  gap: 8px;
}

.header-actions .btn {
  padding: 8px 13px;
  font-size: 0.83rem;
  border-color: #dce4e7;
  border-radius: 5px;
  background: #fff;
}

.filter-bar {
  display: flex;
  align-items: end;
  gap: 12px;
  padding: 15px 0;
  margin-bottom: 23px;
  border-top: 1px solid #e4eaed;
  border-bottom: 1px solid #e4eaed;
}

.date-field {
  display: flex;
  flex-direction: column;
  gap: 5px;
  width: 180px;
}

.date-field label {
  color: #65747b;
  font-size: 0.75rem;
  font-weight: 500;
}

.date-field .form-control {
  min-height: 36px;
  border: 1px solid #dce4e7;
  border-radius: 5px;
  color: #34464e;
  font-size: 0.83rem;
  box-shadow: none;
}

.apply-button {
  min-height: 36px;
  padding: 0 17px;
  border-radius: 5px;
  border-color: #159eae;
  background: #159eae;
  font-size: 0.82rem;
  font-weight: 500;
}

.apply-button:hover {
  background: #108b99;
  border-color: #108b99;
}

.loading-state {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 10px;
  padding: 65px 0;
  color: #718087;
  font-size: 0.85rem;
}

.summary-section {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  margin-bottom: 30px;
  padding: 17px 0;
  border-top: 1px solid #e4eaed;
  border-bottom: 1px solid #e4eaed;
}

.summary-item {
  display: flex;
  flex-direction: column;
  gap: 7px;
  padding: 0 22px;
  border-right: 1px solid #e4eaed;
}

.summary-item:first-child {
  padding-left: 0;
}

.summary-item:last-child {
  border-right: 0;
}

.summary-label {
  color: #74828a;
  font-size: 0.77rem;
  font-weight: 500;
}

.summary-item strong {
  color: #344850;
  font-size: 1.28rem;
  font-weight: 600;
  letter-spacing: -0.025em;
}

.summary-total strong {
  color: #138b99;
}

.records-section {
  background: #fff;
  border: 1px solid #e3e9ec;
  border-radius: 5px;
  overflow: hidden;
}

.records-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 17px 19px;
  border-bottom: 1px solid #e8edef;
}

.records-heading h3 {
  margin: 0 0 4px;
  color: #30434b;
  font-size: 0.98rem;
  font-weight: 600;
}

.records-heading span {
  color: #839097;
  font-size: 0.76rem;
}

.records-period {
  text-align: right;
}

.payments-table {
  color: #405159;
  font-size: 0.83rem;
  white-space: nowrap;
}

.payments-table thead th {
  padding: 12px 16px;
  border-bottom: 1px solid #e5ebee;
  background: #f8fafb;
  color: #718087;
  font-size: 0.72rem;
  font-weight: 600;
}

.payments-table tbody td {
  padding: 13px 16px;
  border-bottom: 1px solid #edf1f3;
  vertical-align: middle;
}

.payments-table tbody tr:last-child td {
  border-bottom: 0;
}

.payments-table tbody tr:hover td {
  background: #fafcfc;
}

.date-main {
  color: #34464e;
  font-weight: 500;
}

.date-time {
  display: block;
  margin-top: 3px;
  color: #89959b;
  font-size: 0.73rem;
}

.receipt-reference {
  color: #138b99;
  font-weight: 500;
}

.method-label {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  color: #43545b;
  font-size: 0.81rem;
}

.method-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
}

.cash-dot {
  background: #279875;
}

.mpesa-dot {
  background: #159eae;
}

.payment-detail {
  color: #718087;
}

.amount-cell {
  color: #30434b;
  font-weight: 600;
}

.empty-state {
  padding: 55px 15px !important;
  text-align: center;
  color: #87949a;
}

.empty-state i {
  display: block;
  margin-bottom: 9px;
  font-size: 1.5rem;
}

.empty-state p {
  margin: 0;
  font-size: 0.85rem;
}

.print-heading {
  margin-bottom: 25px;
  text-align: center;
}

.print-heading h3,
.print-heading h4 {
  color: #222;
}

.print-heading p {
  margin: 4px 0;
  color: #555;
  font-size: 0.85rem;
}

.print-footer {
  margin-top: 20px;
  text-align: center;
  color: #777;
  font-size: 0.75rem;
}

@media (max-width: 767.98px) {
  .payments-page {
    padding: 19px 14px;
  }

  .page-header {
    align-items: flex-start;
    flex-direction: column;
    margin-bottom: 19px;
  }

  .page-header h2 {
    font-size: 1.35rem;
  }

  .header-actions {
    width: 100%;
  }

  .header-actions .btn {
    flex: 1;
  }

  .filter-bar {
    flex-wrap: wrap;
    gap: 10px;
  }

  .date-field {
    flex: 1;
    min-width: 125px;
  }

  .apply-button {
    width: 100%;
  }

  .summary-section {
    gap: 15px;
    grid-template-columns: 1fr;
    padding: 15px 0;
    margin-bottom: 22px;
  }

  .summary-item,
  .summary-item:first-child {
    padding: 0;
    border-right: 0;
  }

  .summary-item strong {
    font-size: 1.13rem;
  }

  .records-heading {
    align-items: flex-start;
  }

  .records-period {
    max-width: 130px;
    font-size: 0.7rem !important;
  }

  .payments-table {
    font-size: 0.78rem;
  }

  .payments-table thead th,
  .payments-table tbody td {
    padding: 11px 12px;
  }
}

@media print {
  .payments-page {
    min-height: auto;
    padding: 0;
    background: #fff !important;
  }

  .payments-container {
    max-width: 100%;
  }

  .d-print-none {
    display: none !important;
  }

  .d-print-block {
    display: block !important;
  }

  .summary-section {
    margin-bottom: 20px;
  }

  .records-section {
    border: 1px solid #ccc;
    border-radius: 0;
  }

  .payments-table {
    font-size: 10px;
  }

  .payments-table th,
  .payments-table td {
    padding: 7px !important;
    border-color: #ddd !important;
  }
}
</style>
