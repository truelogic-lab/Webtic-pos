<template>
  <div class="activity-page">
    <div class="activity-container">
      <header class="page-header">
        <div>
          <h2>Activity history</h2>
          <p>See what has been happening in your business.</p>
        </div>
        <button class="btn btn-outline-secondary refresh-button" @click="loadLogs" :disabled="loading">
          <i class="ri-refresh-line me-1"></i>
          Refresh
        </button>
      </header>

      <div class="activity-summary" v-if="!loading">
        <div>
          <span>Total activities</span>
          <strong>{{ logs.length }}</strong>
        </div>
        <div>
          <span>Today's activities</span>
          <strong>{{ todayCount }}</strong>
        </div>
        <div>
          <span>Latest activity</span>
          <strong>{{ latestActivity }}</strong>
        </div>
      </div>

      <div v-if="loading" class="loading-state">
        <div class="spinner-border spinner-border-sm text-primary"></div>
        <span>Loading activity history...</span>
      </div>

      <div v-else-if="logs.length === 0" class="empty-state">
        <i class="ri-history-line"></i>
        <h3>No activity yet</h3>
        <p>Business activities will appear here as your team uses the system.</p>
      </div>

      <section v-else class="activity-list">
        <div class="list-heading">
          <h3>Recent activity</h3>
          <span>{{ logs.length }} records</span>
        </div>

        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th>Activity</th>
                <th>Team member</th>
                <th>Date and time</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="log in logs" :key="log.id">
                <td>
                  <div class="activity-name">
                    <span class="activity-icon" :class="activityClass(log.action)">
                      <i :class="activityIcon(log.action)"></i>
                    </span>
                    <span>{{ readableAction(log.action) }}</span>
                  </div>
                </td>
                <td>
                  <div class="user-name">{{ log.user?.name || 'System' }}</div>
                </td>
                <td>
                  <div class="date-main">{{ formatDate(log.created_at) }}</div>
                  <small class="date-time">{{ formatTime(log.created_at) }}</small>
                </td>
                <td class="activity-description">
                  {{ readableDescription(log.description, log.action) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const logs = ref<any[]>([])
const loading = ref(true)

const todayCount = computed(() => {
  const today = new Date().toDateString()
  return logs.value.filter(log =>
    new Date(log.created_at).toDateString() === today
  ).length
})

const latestActivity = computed(() => {
  if (!logs.value.length) return '—'
  const date = new Date(logs.value[0].created_at)
  return date.toDateString() === new Date().toDateString()
    ? 'Today'
    : formatDate(logs.value[0].created_at)
})

const loadLogs = async () => {
  loading.value = true
  try {
    const res = await api.get('/audit-logs')
    const result = res.data
    logs.value = Array.isArray(result)
      ? result
      : (result.data || result.logs || [])
  } catch (err) {
    showAlert('Failed to load activity history', 'danger')
  } finally {
    loading.value = false
  }
}

const readableAction = (action: string) => {
  const value = String(action || '').toLowerCase().replace(/[_-]+/g, ' ').trim()

  const labels: Record<string, string> = {
    login: 'Signed in',
    logout: 'Signed out',
    create: 'Created a record',
    created: 'Created a record',
    update: 'Updated a record',
    updated: 'Updated a record',
    delete: 'Deleted a record',
    deleted: 'Deleted a record',
    sale: 'Completed a sale',
    order: 'Processed an order',
    payment: 'Recorded a payment',
    purchase: 'Recorded a purchase',
    expense: 'Recorded an expense',
    refund: 'Processed a refund',
    void: 'Cancelled a transaction',
    cancel: 'Cancelled a transaction',
    stock: 'Updated stock',
    inventory: 'Updated inventory',
    user: 'Managed a team member',
    settings: 'Changed business settings',
    password: 'Changed account password',
    register: 'Managed a cash register',
  }

  if (labels[value]) return labels[value]

  if (/login|sign.?in/.test(value)) return 'Signed in'
  if (/logout|sign.?out/.test(value)) return 'Signed out'
  if (/order|sale/.test(value)) return 'Processed a sale'
  if (/payment/.test(value)) return 'Recorded a payment'
  if (/purchase/.test(value)) return 'Recorded a purchase'
  if (/expense/.test(value)) return 'Recorded an expense'
  if (/refund/.test(value)) return 'Processed a refund'
  if (/delete|remove/.test(value)) return 'Deleted a record'
  if (/update|edit/.test(value)) return 'Updated a record'
  if (/create|add|store/.test(value)) return 'Added a record'
  if (/stock|inventory/.test(value)) return 'Updated stock'
  if (/user|staff|role/.test(value)) return 'Managed team access'
  if (/setting/.test(value)) return 'Changed business settings'

  return value
    ? value.charAt(0).toUpperCase() + value.slice(1)
    : 'Business activity'
}

const readableDescription = (description: string, action: string) => {
  if (!description) return readableAction(action)

  let value = String(description)
    .replace(/App\\Http\\Controllers\\Api\\/g, '')
    .replace(/App\\Models\\/g, '')
    .replace(/Illuminate\\[^ ]*/g, '')
    .replace(/\\b(id|user_id|created_at|updated_at)\\s*[:=]\\s*/gi, '')
    .replace(/[{}[\]"]/g, '')
    .replace(/[_]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()

  if (!value || /^[\d\s,.-]+$/.test(value)) {
    return readableAction(action)
  }

  return value.charAt(0).toUpperCase() + value.slice(1)
}

const activityIcon = (action: string) => {
  const value = String(action || '').toLowerCase()
  if (/login|logout/.test(value)) return 'ri-user-line'
  if (/payment|refund/.test(value)) return 'ri-bank-card-line'
  if (/order|sale/.test(value)) return 'ri-shopping-bag-line'
  if (/purchase/.test(value)) return 'ri-shopping-cart-line'
  if (/expense/.test(value)) return 'ri-wallet-3-line'
  if (/delete|remove|cancel|void/.test(value)) return 'ri-close-circle-line'
  if (/user|staff|role/.test(value)) return 'ri-team-line'
  if (/stock|inventory/.test(value)) return 'ri-archive-line'
  if (/setting/.test(value)) return 'ri-settings-3-line'
  return 'ri-file-list-3-line'
}

const activityClass = (action: string) => {
  const value = String(action || '').toLowerCase()
  if (/delete|remove|cancel|void/.test(value)) return 'icon-warning'
  if (/payment|sale|order|purchase/.test(value)) return 'icon-success'
  return 'icon-default'
}

const formatDate = (value: string) =>
  new Date(value).toLocaleDateString(undefined, {
    day: '2-digit',
    month: 'short',
    year: 'numeric'
  })

const formatTime = (value: string) =>
  new Date(value).toLocaleTimeString([], {
    hour: '2-digit',
    minute: '2-digit'
  })

onMounted(loadLogs)
</script>

<style scoped>
.activity-page {
  min-height: 100vh;
  padding: 30px 32px;
  background: #f7f9fa;
  color: #30434b;
}

.activity-container {
  max-width: 1400px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  margin-bottom: 26px;
}

.page-header h2 {
  margin: 0 0 5px;
  font-size: 1.55rem;
  font-weight: 600;
  letter-spacing: -0.035em;
  color: #263b43;
}

.page-header p {
  margin: 0;
  color: #78868d;
  font-size: 0.88rem;
}

.refresh-button {
  border-color: #dce4e7;
  border-radius: 5px;
  background: #fff;
  font-size: 0.83rem;
  padding: 8px 13px;
}

.activity-summary {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  border-top: 1px solid #e4eaed;
  border-bottom: 1px solid #e4eaed;
  padding: 17px 0;
  margin-bottom: 28px;
}

.activity-summary > div {
  display: flex;
  flex-direction: column;
  gap: 7px;
  padding: 0 22px;
  border-right: 1px solid #e4eaed;
}

.activity-summary > div:first-child {
  padding-left: 0;
}

.activity-summary > div:last-child {
  border-right: 0;
}

.activity-summary span {
  color: #74828a;
  font-size: 0.77rem;
}

.activity-summary strong {
  color: #344850;
  font-size: 1.25rem;
  font-weight: 600;
}

.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 65px 0;
  color: #718087;
  font-size: 0.85rem;
}

.empty-state {
  padding: 65px 20px;
  text-align: center;
  background: #fff;
  border: 1px solid #e3e9ec;
  border-radius: 5px;
}

.empty-state > i {
  color: #8b9ba1;
  font-size: 2rem;
}

.empty-state h3 {
  margin: 12px 0 5px;
  color: #344850;
  font-size: 1rem;
  font-weight: 600;
}

.empty-state p {
  margin: 0;
  color: #839097;
  font-size: 0.84rem;
}

.activity-list {
  background: #fff;
  border: 1px solid #e3e9ec;
  border-radius: 5px;
  overflow: hidden;
}

.list-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 17px 19px;
  border-bottom: 1px solid #e8edef;
}

.list-heading h3 {
  margin: 0;
  color: #30434b;
  font-size: 0.98rem;
  font-weight: 600;
}

.list-heading span {
  color: #839097;
  font-size: 0.76rem;
}

.table {
  color: #405159;
  font-size: 0.83rem;
  white-space: nowrap;
}

.table thead th {
  padding: 12px 16px;
  border-bottom: 1px solid #e5ebee;
  background: #f8fafb;
  color: #718087;
  font-size: 0.72rem;
  font-weight: 600;
}

.table tbody td {
  padding: 13px 16px;
  border-bottom: 1px solid #edf1f3;
  vertical-align: middle;
}

.table tbody tr:last-child td {
  border-bottom: 0;
}

.table tbody tr:hover td {
  background: #fafcfc;
}

.activity-name {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #344850;
  font-weight: 500;
}

.activity-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  flex-shrink: 0;
  border-radius: 50%;
  background: #eef3f5;
  color: #627780;
  font-size: 0.9rem;
}

.icon-success {
  background: #edf7f2;
  color: #16866e;
}

.icon-warning {
  background: #fff5e9;
  color: #a86b27;
}

.user-name {
  color: #405159;
  font-weight: 500;
}

.date-main {
  color: #405159;
}

.date-time {
  display: block;
  margin-top: 3px;
  color: #89959b;
  font-size: 0.73rem;
}

.activity-description {
  color: #718087;
  white-space: normal;
  min-width: 230px;
  max-width: 430px;
}

@media (max-width: 767.98px) {
  .activity-page {
    padding: 19px 14px;
  }

  .page-header {
    align-items: flex-start;
  }

  .page-header h2 {
    font-size: 1.35rem;
  }

  .activity-summary {
    grid-template-columns: 1fr;
    gap: 14px;
  }

  .activity-summary > div,
  .activity-summary > div:first-child {
    padding: 0;
    border-right: 0;
  }

  .activity-summary strong {
    font-size: 1.1rem;
  }

  .table {
    font-size: 0.78rem;
  }

  .table thead th,
  .table tbody td {
    padding: 11px 12px;
  }
}
</style>
