<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1200px;">
      
      <!-- Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Daily Operations Report</h2>
          <p class="text-secondary mb-0">End of Day (EOD) Summary</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
          <input type="date" class="form-control fw-medium border shadow-sm" v-model="reportDate" @change="fetchReport" style="width: auto;" />
          <button class="btn btn-primary fw-bold" @click="printReport" style="white-space: nowrap;">
            <i class="ri-printer-line me-1"></i> Print EOD
          </button>
        </div>
      </div>

      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <div v-else-if="data" id="print-area">
        
        <!-- Print Header -->
        <div class="d-none d-print-block mb-4 text-center">
          <h3 class="fw-bold mb-1">End of Day Report</h3>
          <p class="text-secondary mb-0">{{ new Date(data.date).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}</p>
        </div>

        <!-- Top KPIs -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1">TOTAL SALES</span>
              <h4 class="fw-bold mb-0">KSh {{ formatCurrency(data.totals.sales) }}</h4>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1">ORDERS</span>
              <h4 class="fw-bold mb-0">{{ data.totals.orders }}</h4>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1">EXPENSES</span>
              <h4 class="fw-bold mb-0 text-danger">KSh {{ formatCurrency(data.totals.expenses) }}</h4>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1">NET PROFIT</span>
              <h4 class="fw-bold mb-0 text-success">KSh {{ formatCurrency(data.totals.net_profit) }}</h4>
            </div>
          </div>
        </div>

        <div class="row g-4 mb-4">
          <!-- Cash Summary -->
          <div class="col-12 col-lg-4">
            <div class="bg-white border rounded-3 h-100">
              <div class="px-4 py-3 border-bottom"><h6 class="fw-bold mb-0">Cash Reconciliation</h6></div>
              <table class="table table-borderless mb-0">
                <tbody>
                  <tr><td class="px-4 text-secondary">Net Cash Collected</td><td class="px-4 text-end fw-bold">KSh {{ formatCurrency(data.totals.net_cash) }}</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Shift Log -->
          <div class="col-12 col-lg-8">
            <div class="bg-white border rounded-3 h-100">
              <div class="px-4 py-3 border-bottom"><h6 class="fw-bold mb-0">Shift Log</h6></div>
              <div class="table-responsive">
                <table class="table table-sm mb-0">
                  <thead class="bg-light text-secondary small text-uppercase">
                    <tr><th class="px-4 py-2 border-0">Cashier</th><th class="py-2 border-0">Time</th><th class="py-2 border-0">Status</th><th class="px-4 py-2 border-0 text-end">Diff</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="(shift, i) in data.shifts" :key="i">
                      <td class="px-4 py-2">{{ shift.user }}</td>
                      <td class="py-2 text-secondary small">{{ formatTime(shift.opened_at) }} - {{ shift.closed_at ? formatTime(shift.closed_at) : 'Open' }}</td>
                      <td class="py-2"><span class="badge" :class="shift.status === 'closed' ? 'bg-secondary' : 'bg-success'">{{ shift.status }}</span></td>
                      <td class="px-4 py-2 text-end fw-bold" :class="shift.difference < 0 ? 'text-danger' : (shift.difference > 0 ? 'text-info' : 'text-success')">
                        {{ shift.difference !== null ? 'KSh ' + formatCurrency(shift.difference) : '-' }}
                      </td>
                    </tr>
                    <tr v-if="data.shifts.length === 0"><td colspan="4" class="text-center py-3 text-secondary">No shifts recorded.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <!-- Item Sales -->
        <div class="bg-white border rounded-3">
          <div class="px-4 py-3 border-bottom"><h6 class="fw-bold mb-0">Items Sold Today</h6></div>
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead class="bg-light text-secondary small text-uppercase">
                <tr><th class="px-4 py-3 border-0">Item</th><th class="py-3 border-0 text-end">Qty</th><th class="px-4 py-3 border-0 text-end">Revenue</th></tr>
              </thead>
              <tbody>
                <tr v-for="item in data.item_sales" :key="item.menu_item_id">
                  <td class="px-4 py-3 fw-medium">{{ item.menu_item?.name }}</td>
                  <td class="py-3 text-end">{{ item.total_qty }}</td>
                  <td class="px-4 py-3 text-end fw-bold">KSh {{ formatCurrency(item.revenue) }}</td>
                </tr>
                <tr v-if="data.item_sales.length === 0"><td colspan="3" class="text-center py-4 text-secondary">No items sold.</td></tr>
              </tbody>
            </table>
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
@media print {
  .bg-light { background-color: white !important; }
  .container-fluid { max-width: 100% !important; padding: 0 !important; }
  .btn, .form-control { display: none !important; }
  .border { border: 1px solid #e2e8f0 !important; }
  .d-print-block { display: block !important; }
}
</style>
