<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1200px;">
      
      <!-- Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Cash Flow Dashboard</h2>
          <p class="text-secondary mb-0">Small Business Cash Flow Control</p>
        </div>
        <div class="d-flex gap-2">
          <select class="form-select fw-medium border shadow-sm" v-model="selectedYear" @change="fetchData" style="width: auto;">
            <option value="2026">2026</option>
            <option value="2025">2025</option>
          </select>
        </div>
      </div>

      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <div v-else-if="data">
        
        <!-- Top KPIs -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-md-4">
            <div class="bg-white border rounded-3 p-4 shadow-sm">
              <span class="text-secondary small fw-semibold d-block mb-1">CASH BALANCE</span>
              <h3 class="fw-bold mb-0 text-success">KSh {{ formatCurrency(data.kpis.cash_balance) }}</h3>
            </div>
          </div>
          <div class="col-6 col-md-4">
            <div class="bg-white border rounded-3 p-4 shadow-sm">
              <span class="text-secondary small fw-semibold d-block mb-1">TOTAL INCOME</span>
              <h4 class="fw-bold mb-0">KSh {{ formatCurrency(data.kpis.total_income) }}</h4>
            </div>
          </div>
          <div class="col-6 col-md-4">
            <div class="bg-white border rounded-3 p-4 shadow-sm">
              <span class="text-secondary small fw-semibold d-block mb-1">TOTAL EXPENSES</span>
              <h4 class="fw-bold mb-0 text-danger">KSh {{ formatCurrency(data.kpis.total_expenses) }}</h4>
            </div>
          </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mb-4">
          <div class="col-12 col-lg-8">
            <div class="bg-white border rounded-3 p-4 shadow-sm h-100">
              <h6 class="fw-bold mb-3">Monthly Cash Flow (Income vs Expenses)</h6>
              <div style="height: 250px; position: relative;">
                <Bar :data="cashFlowChartData" :options="cashFlowChartOptions" />
              </div>
            </div>
          </div>
          <div class="col-12 col-lg-4">
            <div class="bg-white border rounded-3 p-4 shadow-sm h-100">
              <h6 class="fw-bold mb-3">Top Monthly Expenses</h6>
              <div style="height: 250px; position: relative;">
                <Doughnut :data="expenseChartData" :options="expenseChartOptions" />
              </div>
            </div>
          </div>
        </div>

        <!-- Cash Flow Ledger (Excel Style) -->
        <div class="bg-white border rounded-3 shadow-sm">
          <div class="px-4 py-3 border-bottom">
            <h6 class="fw-bold mb-0">Recent Cash Flow Ledger</h6>
          </div>
          <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
              <thead class="bg-light text-secondary small text-uppercase">
                <tr>
                  <th class="py-3 px-4 border-0 fw-semibold">Date</th>
                  <th class="py-3 border-0 fw-semibold">Description</th>
                  <th class="py-3 border-0 fw-semibold">Type</th>
                  <th class="py-3 px-4 border-0 fw-semibold text-end">Amount</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(item, index) in data.ledger" :key="index">
                  <td class="py-3 px-4 text-secondary">{{ new Date(item.date).toLocaleDateString() }}</td>
                  <td class="py-3 text-dark fw-medium">{{ item.description }}</td>
                  <td class="py-3">
                    <span class="badge rounded-pill" :class="item.type === 'Income' ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger'">
                      {{ item.type }}
                    </span>
                  </td>
                  <td class="py-3 px-4 text-end fw-bold" :class="item.type === 'Income' ? 'text-success' : 'text-danger'">
                    {{ item.type === 'Income' ? '+' : '-' }} KSh {{ formatCurrency(item.amount) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { Chart as ChartJS, CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend, ArcElement } from 'chart.js'
import { Bar, Doughnut } from 'vue-chartjs'

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend, ArcElement)

const { showAlert } = useAlert()
const loading = ref(true)
const data = ref<any>(null)
const selectedYear = ref('2026')

const formatCurrency = (v: any) => Number(v || 0).toLocaleString()

const fetchData = async () => {
  loading.value = true
  try {
    const res = await api.get(`/reports/cash-flow?year=${selectedYear.value}`)
    data.value = res.data
  } catch (err) {
    showAlert('Failed to load cash flow data', 'danger')
  } finally {
    loading.value = false
  }
}

const cashFlowChartData = computed(() => {
  if (!data.value) return { labels: [], datasets: [] }
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
  return {
    labels: months,
    datasets: [
      {
        label: 'Income',
        backgroundColor: '#10b981',
        data: data.value.monthly_data.map((m: any) => m.income)
      },
      {
        label: 'Expenses',
        backgroundColor: '#f43f5e',
        data: data.value.monthly_data.map((m: any) => m.expense)
      }
    ]
  }
})

const cashFlowChartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'top' as const }
  },
  scales: {
    y: { beginAtZero: true, grid: { borderDash: [5, 5] } }
  }
}

const expenseChartData = computed(() => {
  if (!data.value || data.value.top_expenses.length === 0) return { labels: [], datasets: [] }
  return {
    labels: data.value.top_expenses.map((e: any) => e.category),
    datasets: [
      {
        backgroundColor: ['#f59e0b', '#3b82f6', '#8b5cf6', '#ec4899', '#10b981'],
        data: data.value.top_expenses.map((e: any) => e.total)
      }
    ]
  }
})

const expenseChartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  cutout: '60%',
  plugins: {
    legend: { position: 'right' as const, labels: { boxWidth: 10, font: { size: 11 } } }
  }
}

onMounted(fetchData)
</script>
