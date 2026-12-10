<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1200px;">
      
      <!-- Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Restaurant Overview</h2>
          <p class="text-secondary mb-0">{{ formatDateHeading() }}</p>
        </div>
        
        <div class="d-flex gap-2 align-items-center">
          <div class="position-relative">
            <button class="btn btn-light border fw-medium d-flex align-items-center gap-2" @click="showDateDropdown = !showDateDropdown">
              <i class="ri-calendar-line"></i> {{ dateLabel }}
              <i class="ri-arrow-down-s-line"></i>
            </button>
            <div v-if="showDateDropdown" class="position-absolute end-0 mt-2 bg-white shadow-lg border rounded-3 p-3" style="z-index: 1050; width: 250px;">
              <label class="form-label fw-semibold small mb-2">Select Date</label>
              <input type="date" class="form-control mb-3" v-model="selectedDate" @change="applyDateFilter" />
              <button class="btn btn-sm btn-outline-secondary w-100 mb-2" @click="setToday">Today</button>
              <button class="btn btn-sm btn-outline-secondary w-100 mb-2" @click="setYesterday">Yesterday</button>
            </div>
          </div>
          <button class="btn btn-primary fw-medium d-flex align-items-center gap-2" @click="refreshDashboard">
            <i class="ri-refresh-line" :class="{ 'spin': loading }"></i> Refresh
          </button>
        </div>
      </div>

      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <div v-else>

        <!-- CURRENT SHIFT -->
        <section class="shift-section mb-4 pb-3">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-semibold mb-0">Current shift</h6>
            <span v-if="currentRegister" class="shift-status">
              <span class="shift-status-dot"></span> Open
            </span>
            <span v-else class="small text-secondary">No open shift</span>
          </div>

          <div v-if="currentRegister">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-3">
              <div>
                <div class="small text-secondary mb-1">Expected drawer cash</div>
                <div class="shift-amount">
                  KSh {{ Number(currentRegister.expected_cash || 0).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                </div>
              </div>
              <small class="text-secondary">
                Opened {{ currentRegister.opened_at ? new Date(currentRegister.opened_at).toLocaleString('en-KE') : '—' }}
              </small>
            </div>

            <div class="row g-3">
              <div class="col-4">
                <div class="shift-stat">
                  <span>Opening float</span>
                  <strong>KSh {{ Number(currentRegister.opening_float || 0).toLocaleString('en-KE') }}</strong>
                </div>
              </div>
              <div class="col-4">
                <div class="shift-stat">
                  <span>Cash sales</span>
                  <strong>KSh {{ Number(currentRegister.cash_sales || 0).toLocaleString('en-KE') }}</strong>
                </div>
              </div>
              <div class="col-4">
                <div class="shift-stat">
                  <span>Cash expenses</span>
                  <strong>KSh {{ Number(currentRegister.cash_expenses || 0).toLocaleString('en-KE') }}</strong>
                </div>
              </div>
            </div>
          </div>

          <p v-else class="small text-secondary mb-0">
            No cash register is currently open on this device.
          </p>
        </section>

        <!-- CLEAN KPI CARDS -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3 h-100">
              <p class="text-secondary small fw-semibold text-uppercase mb-1">Sales</p>
              <h3 class="fw-bold mb-0">KSh {{ stats.today_sales?.toLocaleString() }}</h3>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3 h-100">
              <p class="text-secondary small fw-semibold text-uppercase mb-1">Net Profit</p>
              <h3 class="fw-bold mb-0 text-success">KSh {{ stats.today_profit?.toLocaleString() }}</h3>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3 h-100">
              <p class="text-secondary small fw-semibold text-uppercase mb-1">Expenses</p>
              <h3 class="fw-bold mb-0 text-danger">KSh {{ stats.today_expenses?.toLocaleString() }}</h3>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3 h-100">
              <p class="text-secondary small fw-semibold text-uppercase mb-1">Orders</p>
              <h3 class="fw-bold mb-0">{{ stats.today_orders }}</h3>
            </div>
          </div>
        </div>

        <div class="row g-4 mb-4">
          <!-- Chart.js Line Chart (Sales Trend) -->
          <div class="col-12 col-lg-8">
            <div class="bg-white border rounded-3 p-4 h-100">
              <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0">Sales Trend (7 Days)</h5>
              </div>
              <div style="height: 260px; position: relative;">
                <Line :data="chartData" :options="chartOptions" />
              </div>
            </div>
          </div>

          <!-- Profit Breakdown -->
          <div class="col-12 col-lg-4">
            <div class="bg-white border rounded-3 p-4 h-100">
              <h5 class="fw-bold mb-4">Profit Breakdown</h5>
              <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                <span class="text-secondary">Gross Sales</span>
                <span class="fw-bold">KSh {{ stats.today_sales?.toLocaleString() }}</span>
              </div>
              <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                <span class="text-secondary">Cost of Goods (COGS)</span>
                <span class="fw-bold text-danger">- KSh {{ stats.today_cogs?.toLocaleString() }}</span>
              </div>
              <div class="d-flex justify-content-between mb-2 border-bottom pb-2" style="background:#f8fafc; padding: 4px; border-radius: 4px;">
                <span class="fw-semibold text-dark">Gross Profit</span>
                <span class="fw-bold text-dark">KSh {{ stats.today_gross_profit?.toLocaleString() }}</span>
              </div>
              <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                <span class="text-secondary">Operating Expenses</span>
                <span class="fw-bold text-danger">- KSh {{ stats.today_expenses?.toLocaleString() }}</span>
              </div>
              <div class="d-flex justify-content-between align-items-center mt-3 pt-2">
                <span class="fw-bold fs-6">Net Profit</span>
                <span class="fw-bold fs-4 text-success">KSh {{ stats.today_profit?.toLocaleString() }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Manual Profit Calculator -->
        <div class="bg-white border rounded-3 p-4 mb-4">
          <h5 class="fw-bold mb-3">Manual Profit Calculator</h5>
          <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Buying Price</label>
              <input type="number" class="form-control" v-model.number="calc.buyingPrice" min="0" />
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Selling Price</label>
              <input type="number" class="form-control" v-model.number="calc.sellingPrice" min="0" />
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Qty Sold</label>
              <input type="number" class="form-control" v-model.number="calc.quantity" min="0" />
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Expenses</label>
              <input type="number" class="form-control" v-model.number="calc.expenses" min="0" />
            </div>
          </div>
          
          <div class="row g-2">
            <div class="col-6 col-md-3">
              <div class="bg-light p-2 rounded-3 text-center border">
                <p class="text-secondary small fw-semibold text-uppercase mb-1" style="font-size:0.7rem;">Total Sales</p>
                <h6 class="fw-bold mb-0">KSh {{ calcTotalSales.toLocaleString() }}</h6>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="bg-light p-2 rounded-3 text-center border">
                <p class="text-secondary small fw-semibold text-uppercase mb-1" style="font-size:0.7rem;">COGS</p>
                <h6 class="fw-bold mb-0 text-danger">KSh {{ calcCogs.toLocaleString() }}</h6>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="bg-light p-2 rounded-3 text-center border">
                <p class="text-secondary small fw-semibold text-uppercase mb-1" style="font-size:0.7rem;">Gross Profit</p>
                <h6 class="fw-bold mb-0 text-success">KSh {{ calcGrossProfit.toLocaleString() }}</h6>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="bg-light p-2 rounded-3 text-center border">
                <p class="text-secondary small fw-semibold text-uppercase mb-1" style="font-size:0.7rem;">Net Profit</p>
                <h6 class="fw-bold mb-0 text-primary">KSh {{ calcNetProfit.toLocaleString() }}</h6>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4">
          <!-- Top Items as Doughnut Chart -->
          <div class="col-12 col-lg-7">
            <div class="bg-white border rounded-3 p-4 h-100">
              <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0">Top Selling ({{ dateLabel }})</h5>
              </div>
              
              <div v-if="stats.top_items?.length > 0" style="height: 280px; position: relative;">
                <Doughnut :data="topItemsChartData" :options="topItemsOptions" />
              </div>
              <div v-else class="text-secondary small text-center py-5">No sales for this date.</div>
            </div>
          </div>

          <!-- Quick Alerts -->
          <div class="col-12 col-lg-5">
            <div class="bg-white border rounded-3 p-4 h-100">
              <h5 class="fw-bold mb-4">Quick Alerts</h5>
              <div class="alert alert-warning border-0 py-2 small d-flex align-items-center mb-2 rounded-3">
                <i class="ri-error-warning-line fs-5 me-2"></i>
                <span><strong>{{ stats.low_stock_count }} products</strong> running low</span>
              </div>
              <div class="alert alert-danger border-0 py-2 small d-flex align-items-center mb-2 rounded-3">
                <i class="ri-close-circle-line fs-5 me-2"></i>
                <span><strong>{{ stats.out_of_stock_count }} products</strong> out of stock</span>
              </div>
              <div class="alert alert-success border-0 py-2 small d-flex align-items-center mb-4 rounded-3">
                <i class="ri-checkbox-circle-line fs-5 me-2"></i>
                <span><strong>{{ stats.today_orders }} orders</strong> today</span>
              </div>

              <div class="d-flex justify-content-between align-items-center mb-2 mt-2">
                <h6 class="fw-bold mb-0">Recent Orders</h6>
                <router-link to="/pos/orders" class="small text-primary fw-semibold text-decoration-none">View All</router-link>
              </div>
              <div class="d-flex flex-column gap-2">
                <div v-for="order in stats.recent_orders" :key="order.id" class="d-flex justify-content-between align-items-center border-bottom pb-2">
                  <div>
                    <span class="fw-semibold small">{{ order.reference }}</span>
                    <small class="text-secondary d-block">{{ order.items.length }} items</small>
                  </div>
                  <span class="fw-bold small text-primary">KSh {{ parseFloat(order.total).toLocaleString() }}</span>
                </div>
                <div v-if="!stats.recent_orders?.length" class="text-secondary small text-center py-2">No orders yet.</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed, reactive, onUnmounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, Filler, ArcElement } from 'chart.js'
import { Line, Doughnut } from 'vue-chartjs'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, Filler, ArcElement)

const { showAlert } = useAlert()
const loading = ref(true)
const stats = ref<any>({})
const currentRegister = ref<any>(null)

const selectedDate = ref(new Date().toISOString().split('T')[0])
const dateLabel = ref('Today')
const showDateDropdown = ref(false)

const calc = reactive({ buyingPrice: 0, sellingPrice: 0, quantity: 0, expenses: 0 })

const calcTotalSales = computed(() => (calc.sellingPrice || 0) * (calc.quantity || 0))
const calcCogs = computed(() => (calc.buyingPrice || 0) * (calc.quantity || 0))
const calcGrossProfit = computed(() => calcTotalSales.value - calcCogs.value)
const calcNetProfit = computed(() => calcGrossProfit.value - (calc.expenses || 0))

const formatDateHeading = () => {
  if (dateLabel.value === 'Today') return new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
  return new Date(selectedDate.value).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
}

const setToday = () => {
  selectedDate.value = new Date().toISOString().split('T')[0]
  dateLabel.value = 'Today'
  showDateDropdown.value = false
  fetchStats()
}

const setYesterday = () => {
  const y = new Date(); y.setDate(y.getDate() - 1)
  selectedDate.value = y.toISOString().split('T')[0]
  dateLabel.value = 'Yesterday'
  showDateDropdown.value = false
  fetchStats()
}

const applyDateFilter = () => {
  const today = new Date().toISOString().split('T')[0]
  dateLabel.value = selectedDate.value === today ? 'Today' : new Date(selectedDate.value).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })
  showDateDropdown.value = false
  fetchStats()
}

const fetchCurrentRegister = async () => {
  try {
    const res = await api.get('/register/current')
    currentRegister.value = res.data
  } catch (err) {
    currentRegister.value = null
    console.error('Failed to load current register:', err)
  }
}

const refreshDashboard = async () => {
  await Promise.all([
    fetchStats(),
    fetchCurrentRegister()
  ])
}

const fetchStats = async () => {
  loading.value = true
  try {
    const res = await api.get(`/dashboard?date=${selectedDate.value}`)
    stats.value = res.data
  } catch (err) {
    showAlert('Failed to load dashboard data.', 'danger')
  } finally {
    loading.value = false
  }
}

// Sales Trend Line Chart
const chartData = computed(() => {
  const data = stats.value.sales_trend || []
  const labels = data.map((d: any) => new Date(d.date).toLocaleDateString('en-US', { weekday: 'short' }))
  const amounts = data.map((d: any) => parseFloat(d.amount))

  return {
    labels,
    datasets: [
      {
        label: 'Sales (KSh)',
        data: amounts,
        borderColor: '#06b6d4',
        backgroundColor: 'rgba(6, 182, 212, 0.1)',
        borderWidth: 2,
        pointBackgroundColor: '#06b6d4',
        pointBorderColor: '#fff',
        pointHoverBackgroundColor: '#fff',
        pointHoverBorderColor: '#06b6d4',
        pointRadius: 4,
        pointHoverRadius: 6,
        fill: true,
        tension: 0.4
      }
    ]
  }
})

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    tooltip: {
      backgroundColor: '#0f172a',
      padding: 10,
      cornerRadius: 6,
      callbacks: {
        label: (context: any) => ` KSh ${context.parsed.y.toLocaleString()}`
      }
    }
  },
  scales: {
    y: {
      beginAtZero: true,
      grid: { borderDash: [5, 5], color: '#e2e8f0' },
      ticks: { color: '#64748b', callback: (value: any) => value >= 1000 ? (value / 1000) + 'k' : value }
    },
    x: { grid: { display: false }, ticks: { color: '#64748b' } }
  }
}

// Top Items Doughnut Chart
const topItemsChartData = computed(() => {
  const items = stats.value.top_items || []
  return {
    labels: items.map((i: any) => i.menu_item?.name || 'Unknown'),
    datasets: [
      {
        backgroundColor: ['#06b6d4', '#0ea5e9', '#3b82f6', '#8b5cf6', '#ec4899'],
        borderWidth: 0,
        hoverOffset: 4,
        data: items.map((i: any) => parseFloat(i.revenue))
      }
    ]
  }
})

const topItemsOptions = {
  responsive: true,
  maintainAspectRatio: false,
  cutout: '65%',
  plugins: {
    legend: {
      position: 'right' as const,
      labels: {
        usePointStyle: true,
        boxWidth: 8,
        padding: 15,
        font: { size: 12 }
      }
    },
    tooltip: {
      backgroundColor: '#0f172a',
      padding: 10,
      cornerRadius: 6,
      callbacks: {
        label: (context: any) => ` ${context.label}: KSh ${context.parsed.toLocaleString()}`
      }
    }
  }
}

const handleClickOutside = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.position-relative')) showDateDropdown.value = false
}

onMounted(() => {
  refreshDashboard()
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>

<style scoped>
.shift-section {
  border-bottom: 1px solid #e5e7eb;
}

.shift-status {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: #15803d;
  font-size: 12px;
  font-weight: 600;
}

.shift-status-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #16a34a;
}

.shift-amount {
  color: #0891b2;
  font-size: clamp(26px, 4vw, 34px);
  font-weight: 650;
  line-height: 1.2;
}

.shift-stat {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.shift-stat span {
  color: #6b7280;
  font-size: 12px;
}

.shift-stat strong {
  color: #1f2937;
  font-size: 14px;
  font-weight: 600;
}

.spin { animation: spin 1s linear infinite; }
@keyframes spin { 100% { transform: rotate(360deg); } }
</style>
