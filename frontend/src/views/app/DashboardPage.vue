<template>
  <main class="dashboard">
    <div class="dashboard-inner">

      <!-- Page header -->
      <header class="page-header">
        <div>
          <p class="eyebrow">BUSINESS SUMMARY</p>
          <h1>Dashboard</h1>
          <p class="page-date">{{ formatDateHeading() }}</p>
        </div>

        <div class="header-actions">
          <div class="date-control">
            <button class="date-button" @click="showDateDropdown = !showDateDropdown">
              <i class="ri-calendar-line"></i>
              <span>{{ dateLabel }}</span>
              <i class="ri-arrow-down-s-line"></i>
            </button>

            <div v-if="showDateDropdown" class="date-dropdown">
              <label class="date-label">Choose a date</label>
              <input
                type="date"
                class="date-input"
                v-model="selectedDate"
                @change="applyDateFilter"
              />
              <button class="date-option" @click="setToday">Today</button>
              <button class="date-option" @click="setYesterday">Yesterday</button>
            </div>
          </div>

          <button class="refresh-button" @click="refreshDashboard">
            <i class="ri-refresh-line" :class="{ 'spin': loading }"></i>
            <span>Refresh</span>
          </button>
        </div>
      </header>

      <div v-if="loading" class="loading-state">
        <div class="spinner-border text-info"></div>
        <span>Loading dashboard...</span>
      </div>

      <div v-else class="dashboard-content">

        <!-- Current shift -->
        <section class="shift-section">
          <svg class="register-edge-animation" viewBox="0 0 1000 300" preserveAspectRatio="none" aria-hidden="true">
            <rect class="register-edge-track" x="2" y="2" width="996" height="296" rx="16" pathLength="1" />
            <rect class="register-edge-segment" x="2" y="2" width="996" height="296" rx="16" pathLength="1" />
          </svg>
          <div class="section-heading">
            <div>
              <p class="eyebrow">CASH REGISTER</p>
              <h2>Current shift</h2>
            </div>

          </div>

          <div v-if="currentRegister" class="shift-content">
            <div class="shift-main">
              <div>
                <p class="muted-label">Expected cash in drawer</p>
                <div class="shift-amount">
                  KSh {{ Number(currentRegister.expected_cash || 0).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                </div>
              </div>

              <p class="shift-opened">
                Opened {{ currentRegister.opened_at ? new Date(currentRegister.opened_at).toLocaleString('en-KE') : '—' }}
              </p>
            </div>

            <div class="shift-details">
              <div class="shift-detail">
                <span>Opening float</span>
                <strong>KSh {{ Number(currentRegister.opening_float || 0).toLocaleString('en-KE') }}</strong>
              </div>
              <div class="shift-detail">
                <span>Cash sales</span>
                <strong>KSh {{ Number(currentRegister.cash_sales || 0).toLocaleString('en-KE') }}</strong>
              </div>
              <div class="shift-detail">
                <span>Cash expenses</span>
                <strong>KSh {{ Number(currentRegister.cash_expenses || 0).toLocaleString('en-KE') }}</strong>
              </div>
            </div>
          </div>

          <p v-else class="shift-empty">
            <i class="ri-information-line"></i>
            No cash register is currently open on this device.
          </p>
        </section>

        <!-- Main figures -->
        <section class="overview-section">
          <div class="section-heading compact-heading">
            <div>
              <p class="eyebrow">AT A GLANCE</p>
              <h2>Business performance</h2>
            </div>
          </div>

          <div class="metrics-grid">
            <div class="metric">
              <span class="metric-label">Total sales</span>
              <strong>KSh {{ stats.today_sales?.toLocaleString() }}</strong>
              <span class="metric-note">Sales for selected date</span>
            </div>

            <div class="metric">
              <span class="metric-label">Net profit</span>
              <strong class="positive">KSh {{ stats.today_profit?.toLocaleString() }}</strong>
              <span class="metric-note">After expenses</span>
            </div>

            <div class="metric">
              <span class="metric-label">Expenses</span>
              <strong class="negative">KSh {{ stats.today_expenses?.toLocaleString() }}</strong>
              <span class="metric-note">Recorded expenses</span>
            </div>

            <div class="metric">
              <span class="metric-label">Orders</span>
              <strong>{{ stats.today_orders }}</strong>
              <span class="metric-note">Orders recorded</span>
            </div>

            <div class="metric">
              <span class="metric-label">Average order</span>
              <strong>KSh {{ averageOrderValue.toLocaleString('en-KE', { maximumFractionDigits: 2 }) }}</strong>
              <span class="metric-note">Sales per order</span>
            </div>
          </div>
        </section>

        <!-- Sales and profit -->
        <section class="performance-grid">
          <div class="panel sales-panel">
            <div class="panel-heading">
              <div>
                <p class="eyebrow">REVENUE</p>
                <h2>Sales over time</h2>
              </div>
              <span class="panel-period">Last 30 days</span>
            </div>

            <div ref="chartScroll" class="chart-scroll">
              <div class="chart-area">
                <Line :data="chartData" :options="chartOptions" />
              </div>
            </div>
          </div>

          <div class="panel profit-panel">
            <div class="panel-heading">
              <div>
                <p class="eyebrow">FINANCIAL SUMMARY</p>
                <h2>Profit breakdown</h2>
              </div>
            </div>

            <div class="profit-rows">
              <div class="profit-row">
                <span>Gross sales</span>
                <strong>KSh {{ stats.today_sales?.toLocaleString() }}</strong>
              </div>

              <div class="profit-row">
                <span>Cost of goods</span>
                <strong class="negative">- KSh {{ stats.today_cogs?.toLocaleString() }}</strong>
              </div>

              <div class="profit-row subtotal">
                <span>Gross profit</span>
                <strong>KSh {{ stats.today_gross_profit?.toLocaleString() }}</strong>
              </div>

              <div class="profit-row">
                <span>Operating expenses</span>
                <strong class="negative">- KSh {{ stats.today_expenses?.toLocaleString() }}</strong>
              </div>
            </div>

            <div class="net-profit">
              <span>Net profit</span>
              <strong>KSh {{ stats.today_profit?.toLocaleString() }}</strong>
            </div>
          </div>
        </section>

        <!-- Payment performance -->
        <section class="payment-section">
          <div class="section-heading compact-heading">
            <div>
              <p class="eyebrow">PAYMENT PERFORMANCE</p>
              <h2>How customers paid</h2>
            </div>
            <span class="panel-period">{{ dateLabel }}</span>
          </div>

          <div class="payment-grid">
            <div class="payment-card">
              <div class="payment-icon cash-icon"><i class="ri-money-dollar-circle-line"></i></div>
              <div>
                <span>Cash payments</span>
                <strong>KSh {{ Number(stats.cash_sales || 0).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</strong>
              </div>
            </div>
            <div class="payment-card">
              <div class="payment-icon mpesa-icon"><i class="ri-smartphone-line"></i></div>
              <div>
                <span>M-Pesa payments</span>
                <strong>KSh {{ Number(stats.mpesa_sales || 0).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</strong>
              </div>
            </div>
          </div>
        </section>

        <!-- Calculator -->
        <section class="panel calculator-panel">
          <div class="panel-heading">
            <div>
              <p class="eyebrow">PLANNING TOOL</p>
              <h2>Profit calculator</h2>
              <p class="panel-description">Estimate the profit from a product or sale.</p>
            </div>
          </div>

          <div class="calculator-inputs">
            <div class="field">
              <label>Buying price</label>
              <input type="number" v-model.number="calc.buyingPrice" min="0" />
            </div>

            <div class="field">
              <label>Selling price</label>
              <input type="number" v-model.number="calc.sellingPrice" min="0" />
            </div>

            <div class="field">
              <label>Quantity sold</label>
              <input type="number" v-model.number="calc.quantity" min="0" />
            </div>

            <div class="field">
              <label>Other expenses</label>
              <input type="number" v-model.number="calc.expenses" min="0" />
            </div>
          </div>

          <div class="calculator-results">
            <div>
              <span>Total sales</span>
              <strong>KSh {{ calcTotalSales.toLocaleString() }}</strong>
            </div>
            <div>
              <span>Cost of goods</span>
              <strong>KSh {{ calcCogs.toLocaleString() }}</strong>
            </div>
            <div>
              <span>Gross profit</span>
              <strong>KSh {{ calcGrossProfit.toLocaleString() }}</strong>
            </div>
            <div class="result-final">
              <span>Estimated net profit</span>
              <strong>KSh {{ calcNetProfit.toLocaleString() }}</strong>
            </div>
          </div>
        </section>

        <!-- Products and activity -->
        <section class="bottom-grid">
          <div class="panel top-items-panel">
            <div class="panel-heading">
              <div>
                <p class="eyebrow">PRODUCT PERFORMANCE</p>
                <h2>Top selling items</h2>
              </div>
              <span class="panel-period">{{ dateLabel }}</span>
            </div>

            <div v-if="stats.top_items?.length > 0" class="top-items-chart">
              <Doughnut :data="topItemsChartData" :options="topItemsOptions" />
            </div>

            <div v-else class="empty-state">
              No sales recorded for this date.
            </div>
          </div>

          <div class="panel activity-panel">
            <div class="panel-heading">
              <div>
                <p class="eyebrow">INVENTORY & ACTIVITY</p>
                <h2>Business updates</h2>
              </div>
            </div>

            <div class="alert-list">
              <div class="business-alert warning">
                <i class="ri-error-warning-line"></i>
                <span><strong>{{ stats.low_stock_count }}</strong> products running low</span>
              </div>

              <div class="business-alert danger">
                <i class="ri-close-circle-line"></i>
                <span><strong>{{ stats.out_of_stock_count }}</strong> products out of stock</span>
              </div>

              <div class="business-alert success">
                <i class="ri-checkbox-circle-line"></i>
                <span><strong>{{ stats.today_orders }}</strong> orders recorded today</span>
              </div>
            </div>

            <div class="recent-orders">
              <div class="recent-heading">
                <h3>Recent orders</h3>
                <router-link to="/pos/orders">View all</router-link>
              </div>

              <div
                v-for="order in stats.recent_orders"
                :key="order.id"
                class="recent-order"
              >
                <div>
                  <strong>{{ order.reference }}</strong>
                  <span>{{ order.items.length }} items</span>
                </div>
                <strong class="order-total">
                  KSh {{ parseFloat(order.total).toLocaleString() }}
                </strong>
              </div>

              <div v-if="!stats.recent_orders?.length" class="empty-state small-empty">
                No orders yet.
              </div>
            </div>
          </div>
        </section>

      </div>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, onMounted, computed, reactive, onUnmounted, nextTick } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, Filler, ArcElement } from 'chart.js'
import { Line, Doughnut } from 'vue-chartjs'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, Filler, ArcElement)

const { showAlert } = useAlert()
const loading = ref(true)
const stats = ref<any>({})
const currentRegister = ref<any>(null)
const chartScroll = ref<HTMLElement | null>(null)

const selectedDate = ref(new Date().toISOString().split('T')[0])
const dateLabel = ref('Today')
const showDateDropdown = ref(false)

const averageOrderValue = computed(() => {
  const orders = Number(stats.value.today_orders || 0)
  return orders > 0 ? Number(stats.value.today_sales || 0) / orders : 0
})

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
    await nextTick()
    await nextTick()

    if (chartScroll.value) {
      chartScroll.value.scrollLeft = chartScroll.value.scrollWidth
    }
  }
}

// Sales Trend Line Chart
const chartData = computed(() => {
  const data = stats.value.sales_trend || []
  const labels = data.map((d: any) => new Date(`${d.date}T12:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }))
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
    x: { grid: { display: false }, ticks: { color: '#64748b', autoSkip: false, maxRotation: 0, minRotation: 0 } }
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
  if (!target.closest('.date-control')) showDateDropdown.value = false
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
.dashboard {
  min-height: 100vh;
  padding: 34px 30px 50px;
  background: #f7f8f8;
  color: #252d32;
}

.dashboard-inner {
  max-width: 1380px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 34px;
}

.page-header h1 {
  margin: 0;
  color: #20292e;
  font-size: 29px;
  font-weight: 650;
  letter-spacing: -0.8px;
}

.eyebrow {
  margin: 0 0 7px;
  color: #899398;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.15px;
}

.page-date {
  margin: 7px 0 0;
  color: #7c878c;
  font-size: 13px;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 9px;
}

.date-control {
  position: relative;
}

.date-button,
.refresh-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  min-height: 40px;
  padding: 0 14px;
  border: 1px solid #dfe5e6;
  border-radius: 5px;
  background: #fff;
  color: #435057;
  font-size: 13px;
  font-weight: 500;
  transition: border-color .15s, background .15s;
}

.date-button:hover {
  border-color: #a9cfd3;
  background: #fbfefe;
}

.refresh-button {
  border-color: #0891a8;
  background: #0891a8;
  color: #fff;
}

.refresh-button:hover {
  border-color: #087e92;
  background: #087e92;
}

.date-dropdown {
  position: absolute;
  z-index: 1050;
  top: calc(100% + 8px);
  right: 0;
  width: 245px;
  padding: 15px;
  border: 1px solid #e3e8e9;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 10px 30px rgba(25, 40, 45, .10);
}

.date-label {
  display: block;
  margin-bottom: 7px;
  color: #647177;
  font-size: 12px;
  font-weight: 600;
}

.date-input {
  width: 100%;
  min-height: 38px;
  margin-bottom: 9px;
  padding: 7px 9px;
  border: 1px solid #dfe5e6;
  border-radius: 4px;
  color: #344148;
  font-size: 13px;
}

.date-option {
  display: block;
  width: 100%;
  padding: 8px 9px;
  border: 0;
  border-radius: 4px;
  background: transparent;
  color: #46545a;
  text-align: left;
  font-size: 13px;
}

.date-option:hover {
  background: #f1f8f8;
  color: #087f91;
}

.loading-state {
  display: flex;
  min-height: 300px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 13px;
  color: #899398;
  font-size: 13px;
}

.dashboard-content {
  display: flex;
  flex-direction: column;
  gap: 28px;
}

.section-heading,
.panel-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
}

.section-heading h2,
.panel-heading h2 {
  margin: 0;
  color: #263238;
  font-size: 17px;
  font-weight: 620;
  letter-spacing: -.25px;
}

.shift-section {
  padding: 0 0 22px;
  border-bottom: 1px solid #e2e7e8;
}

.shift-content {
  margin-top: 20px;
}

.shift-main {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 22px;
}

.muted-label {
  margin: 0 0 5px;
  color: #78858a;
  font-size: 12px;
}

.shift-amount {
  color: #078da2;
  font-size: clamp(27px, 3.5vw, 36px);
  font-weight: 650;
  letter-spacing: -1px;
  line-height: 1.15;
  font-variant-numeric: tabular-nums;
}

.shift-opened {
  margin: 0 0 4px;
  color: #879196;
  font-size: 11px;
}

.status-open,
.status-closed {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  color: #32805b;
  font-size: 12px;
  font-weight: 550;
}

.status-open span {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #36a36f;
}

.status-closed {
  color: #899398;
}

.shift-details {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
  padding-top: 16px;
  border-top: 1px solid #edf0f0;
}

.shift-detail {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.shift-detail span {
  color: #849095;
  font-size: 11px;
}

.shift-detail strong {
  color: #344148;
  font-size: 14px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.shift-empty {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 17px 0 0;
  color: #818d92;
  font-size: 13px;
}

.overview-section {
  margin-top: -2px;
}

.compact-heading {
  margin-bottom: 17px;
}

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  border-top: 1px solid #e2e7e8;
  border-bottom: 1px solid #e2e7e8;
}

.metric {
  display: flex;
  min-width: 0;
  flex-direction: column;
  align-items: flex-start;
  padding: 20px 22px 19px 0;
}

.metric + .metric {
  padding-left: 22px;
  border-left: 1px solid #e2e7e8;
}

.metric-label {
  margin-bottom: 9px;
  color: #77848a;
  font-size: 12px;
}

.metric strong {
  color: #263238;
  font-size: clamp(18px, 2vw, 23px);
  font-weight: 650;
  letter-spacing: -.5px;
  overflow-wrap: anywhere;
  font-variant-numeric: tabular-nums;
}

.metric .positive,
.positive {
  color: #23845b;
}

.metric .negative,
.negative {
  color: #c45b57;
}

.metric-note {
  margin-top: 6px;
  color: #a0aaae;
  font-size: 11px;
}

.performance-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.7fr) minmax(280px, 1fr);
  gap: 24px;
}

.panel {
  min-width: 0;
  padding: 22px 23px;
  border: 1px solid #e5e9e9;
  border-radius: 6px;
  background: #fff;
}

.panel-heading {
  margin-bottom: 20px;
}

.panel-description {
  margin: 6px 0 0;
  color: #899398;
  font-size: 12px;
}

.panel-period {
  color: #879398;
  font-size: 11px;
  white-space: nowrap;
}

.chart-scroll {
  width: 100%;
  overflow-x: auto;
  overflow-y: hidden;
  overscroll-behavior-x: contain;
  scrollbar-width: thin;
}

.chart-area {
  position: relative;
  width: max(100%, 1050px);
  height: 265px;
}

.profit-rows {
  display: flex;
  flex-direction: column;
}

.profit-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 13px 0;
  border-bottom: 1px solid #edf0f0;
  font-size: 12px;
}

.profit-row span {
  color: #77848a;
}

.profit-row strong {
  color: #344148;
  font-size: 12px;
  font-weight: 600;
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.profit-row strong.negative {
  color: #c45b57;
}

.profit-row.subtotal {
  margin: 4px -9px;
  padding: 13px 9px;
  background: #f7f9f9;
  border: 0;
}

.profit-row.subtotal span,
.profit-row.subtotal strong {
  color: #344148;
  font-weight: 650;
}

.net-profit {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-top: 16px;
}

.net-profit span {
  color: #536168;
  font-size: 13px;
  font-weight: 600;
}

.net-profit strong {
  color: #23845b;
  font-size: 18px;
  font-weight: 650;
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.calculator-panel {
  padding-bottom: 20px;
}

.calculator-inputs {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 15px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.field label {
  color: #748187;
  font-size: 11px;
  font-weight: 550;
}

.field input {
  width: 100%;
  min-height: 39px;
  padding: 8px 10px;
  border: 1px solid #dfe5e6;
  border-radius: 4px;
  outline: none;
  background: #fff;
  color: #344148;
  font-size: 13px;
  transition: border-color .15s, box-shadow .15s;
}

.field input:focus {
  border-color: #39a9b8;
  box-shadow: 0 0 0 2px rgba(8, 145, 168, .09);
}

.calculator-results {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 15px;
  margin-top: 22px;
  padding-top: 17px;
  border-top: 1px solid #edf0f0;
}

.calculator-results > div {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.calculator-results span {
  color: #879398;
  font-size: 11px;
}

.calculator-results strong {
  color: #344148;
  font-size: 14px;
  font-weight: 620;
  font-variant-numeric: tabular-nums;
}

.calculator-results .result-final strong {
  color: #078da2;
}

.bottom-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(300px, 1fr);
  gap: 24px;
}

.top-items-chart {
  position: relative;
  height: 280px;
}

.alert-list {
  display: flex;
  flex-direction: column;
  gap: 9px;
}

.business-alert {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 11px;
  border-left: 3px solid transparent;
  background: #fafbfb;
  color: #647177;
  font-size: 12px;
}

.business-alert i {
  font-size: 16px;
}

.business-alert strong {
  color: #35434a;
  font-weight: 650;
}

.business-alert.warning {
  border-left-color: #d6a44a;
}

.business-alert.warning i {
  color: #bd913c;
}

.business-alert.danger {
  border-left-color: #cc7770;
}

.business-alert.danger i {
  color: #c16a64;
}

.business-alert.success {
  border-left-color: #59a780;
}

.business-alert.success i {
  color: #4d9872;
}

.recent-orders {
  margin-top: 23px;
}

.recent-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 12px;
}

.recent-heading h3 {
  margin: 0;
  color: #35434a;
  font-size: 13px;
  font-weight: 620;
}

.recent-heading a {
  color: #078da2;
  font-size: 11px;
  font-weight: 550;
  text-decoration: none;
}

.recent-heading a:hover {
  text-decoration: underline;
}

.recent-order {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 11px 0;
  border-bottom: 1px solid #edf0f0;
}

.recent-order > div {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 4px;
}

.recent-order > div strong {
  overflow: hidden;
  color: #35434a;
  font-size: 12px;
  font-weight: 600;
  text-overflow: ellipsis;
}

.recent-order > div span {
  color: #929da1;
  font-size: 11px;
}

.recent-order .order-total {
  color: #344148;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.empty-state {
  display: flex;
  min-height: 190px;
  align-items: center;
  justify-content: center;
  color: #929da1;
  font-size: 12px;
}

.small-empty {
  min-height: 55px;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 1000px) {
  .performance-grid {
    grid-template-columns: minmax(0, 1.4fr) minmax(260px, 1fr);
  }

  .bottom-grid {
    grid-template-columns: 1fr 1fr;
  }

  .metric {
    padding-right: 14px;
  }

  .metric + .metric {
    padding-left: 14px;
  }
}

@media (max-width: 760px) {
  .dashboard {
    padding: 24px 17px 36px;
  }

  .page-header {
    align-items: flex-start;
    flex-direction: column;
    gap: 18px;
    margin-bottom: 27px;
  }

  .header-actions {
    width: 100%;
  }

  .date-control {
    flex: 1;
  }

  .date-button {
    width: 100%;
    justify-content: space-between;
  }

  .refresh-button {
    min-width: 104px;
  }

  .performance-grid,
  .bottom-grid {
    grid-template-columns: 1fr;
    gap: 16px;
  }

  .calculator-inputs,
  .calculator-results {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .panel {
    padding: 19px;
  }

  .chart-area {
    height: 235px;
  }
}

@media (max-width: 480px) {
  .dashboard {
    padding: 20px 13px 30px;
  }

  .page-header h1 {
    font-size: 25px;
  }

  .dashboard-content {
    gap: 23px;
  }

  .metrics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .metric {
    padding: 16px 10px 16px 0;
  }

  .metric + .metric {
    padding-left: 12px;
  }

  .metric:nth-child(3) {
    padding-left: 0;
    border-left: 0;
    border-top: 1px solid #e2e7e8;
  }

  .metric:nth-child(4) {
    border-top: 1px solid #e2e7e8;
  }

  .metric strong {
    font-size: 19px;
  }

  .shift-main {
    align-items: flex-start;
    flex-direction: column;
    gap: 9px;
  }

  .shift-details {
    gap: 10px;
  }

  .shift-detail strong {
    font-size: 12px;
    overflow-wrap: anywhere;
  }

  .shift-detail span {
    font-size: 10px;
  }

  .calculator-inputs {
    gap: 12px;
  }

  .calculator-results {
    gap: 15px 10px;
  }

  .calculator-results strong {
    font-size: 12px;
    overflow-wrap: anywhere;
  }

  .panel-heading h2,
  .section-heading h2 {
    font-size: 16px;
  }

  .top-items-chart {
    height: 250px;
  }
}

/* Dashboard visual refinement */
.dashboard {
  background: #f5f7fa;
  color: #17212b;
  padding-top: 28px;
}

.dashboard-inner {
  max-width: 1480px;
}

.page-header {
  align-items: center;
  margin-bottom: 28px;
}

.page-header h1 {
  font-size: 30px;
  font-weight: 700;
  letter-spacing: -1px;
  color: #17212b;
}

.eyebrow {
  color: #7b8794;
  font-size: 10px;
  letter-spacing: 1.25px;
}

.page-date {
  color: #788695;
}

.dashboard-content {
  gap: 25px;
}

.shift-section {
  padding: 22px 24px;
  border: 1px solid #e7ebf0;
  border-radius: 12px;
  background: #fff;
}

.shift-content {
  margin-top: 16px;
}

.shift-amount {
  color: #087f8c;
  font-size: 34px;
  font-weight: 700;
}

.overview-section {
  margin-top: 0;
}

.compact-heading {
  margin-bottom: 14px;
}

.metrics-grid {
  grid-template-columns: repeat(5, minmax(0, 1fr));
  overflow: hidden;
  border: 1px solid #e7ebf0;
  border-radius: 12px;
  background: #fff;
}

.metric,
.metric + .metric {
  min-width: 0;
  padding: 20px 18px;
  border: 0;
}

.metric + .metric {
  border-left: 1px solid #edf0f4;
}

.metric-label {
  color: #738091;
  font-size: 12px;
  font-weight: 500;
}

.metric strong {
  color: #17212b;
  font-size: clamp(17px, 1.7vw, 22px);
  font-weight: 700;
  letter-spacing: -.6px;
}

.metric-note {
  color: #98a2ae;
}

.performance-grid,
.bottom-grid {
  gap: 18px;
}

.panel {
  padding: 22px;
  border: 1px solid #e7ebf0;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(20, 35, 50, .025);
}

.panel-heading {
  margin-bottom: 22px;
}

.panel-heading h2,
.section-heading h2 {
  color: #202b36;
  font-size: 17px;
  font-weight: 700;
}

.panel-period {
  padding: 6px 10px;
  border: 1px solid #e8edf2;
  border-radius: 6px;
  background: #f8fafc;
  color: #687687;
  font-size: 11px;
}

.chart-scroll {
  scrollbar-color: #cbd5df #f3f5f7;
}

.chart-area {
  min-width: 1050px;
  height: 290px;
}

.profit-row {
  padding: 15px 0;
}

.profit-row span {
  color: #687687;
}

.profit-row.subtotal {
  border-radius: 7px;
  background: #f5f8fa;
}

.net-profit {
  margin-top: 18px;
  padding: 15px;
  border-radius: 8px;
  background: #eff8f4;
}

.net-profit strong {
  color: #168052;
}

.payment-section {
  min-width: 0;
}

.payment-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
}

.payment-card {
  display: flex;
  align-items: center;
  gap: 15px;
  min-width: 0;
  padding: 21px 22px;
  border: 1px solid #e7ebf0;
  border-radius: 12px;
  background: #fff;
}

.payment-icon {
  display: flex;
  width: 44px;
  height: 44px;
  flex: 0 0 44px;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  font-size: 21px;
}

.cash-icon {
  background: #edf7f1;
  color: #23845b;
}

.mpesa-icon {
  background: #eef5ff;
  color: #2866b2;
}

.payment-card > div:last-child {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 6px;
}

.payment-card span {
  color: #738091;
  font-size: 12px;
}

.payment-card strong {
  overflow-wrap: anywhere;
  color: #17212b;
  font-size: 21px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.calculator-panel {
  border-radius: 12px;
}

.field input {
  min-height: 42px;
  border-radius: 7px;
  border-color: #dfe5ec;
}

.business-alert {
  border-radius: 7px;
}

.recent-order {
  padding: 14px 0;
}

.recent-order > div strong {
  color: #263442;
}

.date-button,
.refresh-button {
  min-height: 42px;
  border-radius: 7px;
}

.date-button {
  border-color: #dfe5ec;
}

.refresh-button {
  background: #087f8c;
  border-color: #087f8c;
}

.refresh-button:hover {
  background: #066d78;
  border-color: #066d78;
}

@media (max-width: 1000px) {
  .metrics-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 760px) {
  .dashboard {
    padding: 20px 15px 32px;
  }

  .shift-section {
    padding: 18px;
  }

  .metrics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .metric,
  .metric + .metric {
    padding: 16px 13px;
  }

  .metric:nth-child(odd) {
    border-left: 0;
  }

  .metric:nth-child(n+3) {
    border-top: 1px solid #edf0f4;
  }

  .payment-grid {
    grid-template-columns: 1fr;
    gap: 12px;
  }

  .payment-card {
    padding: 17px;
  }

  .chart-area {
    height: 250px;
  }
}


/* Transparent dashboard surfaces */
.shift-section,
.panel,
.metrics-grid,
.payment-card {
  background: transparent !important;
  box-shadow: none !important;
}

.panel,
.payment-card {
  border-color: transparent !important;
}

.metrics-grid {
  border-left: 0;
  border-right: 0;
}

.profit-row.subtotal,
.net-profit {
  background: transparent !important;
  border-radius: 0;
}


/* Animated cash register border */
.shift-section {
  position: relative;
  isolation: isolate;
}

.register-edge-animation {
  position: absolute;
  inset: 0;
  z-index: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
  pointer-events: none;
}

.register-edge-track,
.register-edge-segment {
  fill: none;
  vector-effect: non-scaling-stroke;
}

.register-edge-track {
  stroke: rgba(8, 145, 168, 0.13);
  stroke-width: 1.4;
}

.register-edge-segment {
  stroke: #0891a8;
  stroke-width: 2.2;
  stroke-linecap: round;
  stroke-dasharray: 0.25 0.75;
  stroke-dashoffset: 0;
  filter: drop-shadow(0 0 3px rgba(8, 145, 168, 0.45));
  animation: register-edge-flow 3s linear infinite;
}

.shift-section > :not(.register-edge-animation) {
  position: relative;
  z-index: 1;
}

@keyframes register-edge-flow {
  to {
    stroke-dashoffset: -1;
  }
}

@media (prefers-reduced-motion: reduce) {
  .register-edge-segment {
    animation: none;
  }
}
\n</style>
