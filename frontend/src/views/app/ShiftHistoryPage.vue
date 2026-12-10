<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <!-- Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Shift History</h2>
          <p class="text-secondary mb-0">Past shifts and cash reconciliations.</p>
        </div>
        <div class="d-flex gap-2">
          <select class="form-select fw-medium border shadow-sm" v-model="filterStatus" style="width: auto;">
            <option value="all">All Shifts</option>
            <option value="balanced">Balanced Only</option>
            <option value="shortage">Shortages</option>
            <option value="overage">Overages</option>
          </select>
        </div>
      </div>

      <!-- Loading -->
      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary"></div>
      </div>

      <!-- Empty State -->
      <div v-else-if="filteredShifts.length === 0" class="text-center py-5 text-secondary border rounded-3 bg-white">
        <i class="ri-history-line display-4 mb-3 d-block opacity-25"></i>
        <h5 class="fw-bold text-dark">No shifts found</h5>
        <p class="mb-0">When you close a shift, it will be recorded here.</p>
      </div>

      <!-- Excel-Style Ledger Table -->
      <div v-else class="bg-white border">
        <div class="table-responsive">
          <table class="table table-bordered mb-0" style="border-color: #e2e8f0;">
            <thead class="bg-light text-secondary small text-uppercase">
              <tr>
                <th class="py-3 px-4 border fw-semibold" style="border-color: #cbd5e1;">Date</th>
                <th class="py-3 px-4 border fw-semibold" style="border-color: #cbd5e1;">Shift Time</th>
                <th class="py-3 px-4 border fw-semibold text-end" style="border-color: #cbd5e1;">Opening Float</th>
                <th class="py-3 px-4 border fw-semibold text-end" style="border-color: #cbd5e1;">Expected Cash</th>
                <th class="py-3 px-4 border fw-semibold text-end" style="border-color: #cbd5e1;">Actual Counted</th>
                <th class="py-3 px-4 border fw-semibold text-end" style="border-color: #cbd5e1;">Difference</th>
                <th class="py-3 px-4 border fw-semibold text-center" style="border-color: #cbd5e1;">Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="shift in filteredShifts" :key="shift.id">
                <!-- Date -->
                <td class="py-3 px-4 border" style="border-color: #e2e8f0;">
                  <span class="fw-medium text-dark">{{ formatDate(shift.opened_at) }}</span>
                </td>
                
                <!-- Shift Time -->
                <td class="py-3 px-4 border text-secondary" style="border-color: #e2e8f0;">
                  {{ formatTime(shift.opened_at) }} - {{ formatTime(shift.closed_at) }}
                </td>
                
                <!-- Float -->
                <td class="py-3 px-4 border text-end text-secondary" style="border-color: #e2e8f0;">
                  {{ formatCurrency(shift.opening_float) }}
                </td>
                
                <!-- Expected -->
                <td class="py-3 px-4 border text-end text-secondary" style="border-color: #e2e8f0;">
                  {{ formatCurrency(shift.expected_cash) }}
                </td>
                
                <!-- Actual -->
                <td class="py-3 px-4 border text-end fw-medium text-dark" style="border-color: #e2e8f0;">
                  {{ formatCurrency(shift.closing_cash) }}
                </td>
                
                <!-- Difference -->
                <td class="py-3 px-4 border text-end fw-bold" :class="getDiffColor(shift.difference)" style="border-color: #e2e8f0;">
                  {{ Number(shift.difference) > 0 ? '+' : '' }}{{ formatCurrency(shift.difference) }}
                </td>
                
                <!-- Status -->
                <td class="py-3 px-4 border text-center" style="border-color: #e2e8f0;">
                  <span class="badge rounded-pill" :class="getStatusBadge(shift.difference)">
                    {{ getStatusText(shift.difference) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const shifts = ref<any[]>([])
const loading = ref(true)
const filterStatus = ref('all')

const formatDate = (d: string) => d ? new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '-'
const formatTime = (d: string) => d ? new Date(d).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '-'
const formatCurrency = (v: any) => Number(v || 0).toLocaleString()

const getStatusText = (diff: any) => {
  const d = Number(diff)
  if (d === 0) return 'Balanced'
  if (d > 0) return 'Overage'
  return 'Shortage'
}

const getStatusBadge = (diff: any) => {
  const d = Number(diff)
  if (d === 0) return 'bg-success bg-opacity-10 text-success border border-success border-opacity-25'
  if (d > 0) return 'bg-info bg-opacity-10 text-info border border-info border-opacity-25'
  return 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25'
}

const getDiffColor = (diff: any) => {
  const d = Number(diff)
  if (d === 0) return 'text-success'
  if (d > 0) return 'text-info'
  return 'text-danger'
}

const filteredShifts = computed(() => {
  if (filterStatus.value === 'all') return shifts.value
  return shifts.value.filter(s => {
    const d = Number(s.difference)
    if (filterStatus.value === 'balanced') return d === 0
    if (filterStatus.value === 'shortage') return d < 0
    if (filterStatus.value === 'overage') return d > 0
    return true
  })
})

onMounted(async () => {
  try {
    const res = await api.get('/register/history')
    shifts.value = res.data
  } catch (err) {
    showAlert('Failed to load shift history', 'danger')
  } finally {
    loading.value = false
  }
})
</script>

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

.form-select {
  min-height: 40px;
  border-color: #e1e8eb !important;
  border-radius: 7px;
  color: #344952;
  font-size: 0.84rem;
  box-shadow: none !important;
}

.form-select:focus {
  border-color: #159eae !important;
}

.bg-white.border {
  background: #fff;
  border-color: #e5ebee !important;
  border-radius: 10px;
  overflow: hidden;
}

.table-responsive {
  width: 100%;
}

.table {
  color: #344952;
  font-size: 0.85rem;
  white-space: nowrap;
}

.table > :not(caption) > * > * {
  padding: 0.9rem 1rem;
  border-color: #edf1f3 !important;
  vertical-align: middle;
}

.table thead th {
  background: #f7f9fa;
  color: #71818a;
  font-size: 0.69rem;
  font-weight: 700;
  letter-spacing: 0.055em;
  border-color: #e5ebee !important;
}

.table tbody tr:hover td {
  background: #f8fbfc;
}

.table .text-dark {
  color: #263b44 !important;
}

.table .text-success {
  color: #16866e !important;
}

.table .text-info {
  color: #168b9b !important;
}

.badge {
  padding: 0.42rem 0.65rem;
  font-size: 0.7rem;
  font-weight: 650;
  letter-spacing: 0.01em;
}

.bg-success.bg-opacity-10 {
  background: #edf7f2 !important;
}

.bg-info.bg-opacity-10 {
  background: #eaf6f8 !important;
}

.bg-danger.bg-opacity-10 {
  background: #fbefef !important;
}

.border-success {
  border-color: #c9e7d9 !important;
}

.border-info {
  border-color: #c7e7eb !important;
}

.border-danger {
  border-color: #f0d2d2 !important;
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

  .d-flex.gap-2 .form-select {
    width: 100% !important;
  }

  .table {
    font-size: 0.8rem;
  }

  .table > :not(caption) > * > * {
    padding: 0.75rem;
  }
}
</style>
