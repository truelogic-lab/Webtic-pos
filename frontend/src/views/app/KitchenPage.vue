<template>
  <main class="kitchen-page">
    <header class="kitchen-header">
      <div>
        <span class="page-label">RESTAURANT OPERATIONS</span>
        <h1>Kitchen</h1>
        <p>Orders waiting to be prepared</p>
      </div>

      <div class="header-actions">
        <div class="order-count">
          <span class="count-number">{{ orders.length }}</span>
          <span>{{ orders.length === 1 ? 'order' : 'orders' }}</span>
        </div>
        <button class="refresh-button" type="button" @click="fetchOrders" :disabled="refreshing">
          <i class="ri-refresh-line" :class="{ spinning: refreshing }"></i>
          Refresh
        </button>
      </div>
    </header>

    <div v-if="errorMessage" class="error-message">
      <i class="ri-error-warning-line"></i>
      {{ errorMessage }}
      <button type="button" @click="fetchOrders">Try again</button>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="loading-spinner"></div>
      <p>Loading kitchen orders...</p>
    </div>

    <section v-else-if="orders.length === 0" class="empty-state">
      <div class="empty-icon"><i class="ri-restaurant-line"></i></div>
      <h2>No pending orders</h2>
      <p>New orders will appear here when they are sent to the kitchen.</p>
    </section>

    <section v-else class="orders-grid">
      <article v-for="order in orders" :key="order.id" class="order-ticket">
        <div class="ticket-header">
          <div>
            <span class="ticket-label">TABLE</span>
            <h2>{{ order.table_number || 'Takeaway' }}</h2>
          </div>
          <div class="ticket-reference">{{ order.reference }}</div>
        </div>

        <div class="ticket-time">
          <span><i class="ri-time-line"></i> {{ formatTime(order.created_at) }}</span>
          <span class="waiting-time">{{ waitingTime(order.created_at) }} waiting</span>
        </div>

        <div class="ticket-items">
          <div class="items-heading">
            <span>ORDER ITEMS</span>
            <span>{{ order.items?.length || 0 }}</span>
          </div>

          <div v-for="item in order.items" :key="item.id" class="ticket-item">
            <span class="item-quantity">{{ item.quantity }}×</span>
            <span class="item-name">{{ item.menu_item?.name || 'Menu item' }}</span>
          </div>

          <p v-if="!order.items?.length" class="no-items">No items listed.</p>
        </div>

        <footer class="ticket-footer">
          <button
            type="button"
            class="complete-button"
            :disabled="processingOrders.has(order.id)"
            @click="markDone(order.id)"
          >
            <i :class="processingOrders.has(order.id) ? 'ri-loader-4-line spinning' : 'ri-check-line'"></i>
            {{ processingOrders.has(order.id) ? 'Updating...' : 'Mark as prepared' }}
          </button>
        </footer>
      </article>
    </section>

    <div class="last-updated" v-if="!loading">
      <span class="live-indicator"></span>
      Kitchen orders refresh automatically every 30 seconds
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()

const orders = ref<any[]>([])
const loading = ref(true)
const refreshing = ref(false)
const errorMessage = ref('')
const processingOrders = ref(new Set<number>())
const currentTime = ref(Date.now())

let refreshInterval: ReturnType<typeof setInterval> | null = null
let clockInterval: ReturnType<typeof setInterval> | null = null

const formatTime = (date: string) => {
  if (!date) return '-'
  const parsed = new Date(date)
  if (Number.isNaN(parsed.getTime())) return '-'

  return parsed.toLocaleTimeString([], {
    hour: '2-digit',
    minute: '2-digit'
  })
}

const waitingTime = (date: string) => {
  if (!date) return '-'

  const created = new Date(date).getTime()
  if (Number.isNaN(created)) return '-'

  const minutes = Math.max(0, Math.floor((currentTime.value - created) / 60000))

  if (minutes < 1) return 'Just now'
  if (minutes < 60) return `${minutes} min`

  const hours = Math.floor(minutes / 60)
  const remainingMinutes = minutes % 60

  if (hours < 24) {
    return remainingMinutes ? `${hours} hr ${remainingMinutes} min` : `${hours} hr`
  }

  return `${Math.floor(hours / 24)} days`
}

const fetchOrders = async () => {
  if (refreshing.value) return

  refreshing.value = true
  errorMessage.value = ''

  try {
    const res = await api.get('/kitchen')
    orders.value = Array.isArray(res.data) ? res.data : []
  } catch (err) {
    errorMessage.value = 'Could not load kitchen orders.'
    showAlert('Failed to load kitchen orders', 'danger')
  } finally {
    loading.value = false
    refreshing.value = false
  }
}

const markDone = async (id: number) => {
  if (processingOrders.value.has(id)) return

  processingOrders.value = new Set([...processingOrders.value, id])

  try {
    await api.post(`/kitchen/${id}/done`)
    orders.value = orders.value.filter(order => order.id !== id)
    showAlert('Order marked as prepared', 'success')
  } catch (err) {
    showAlert('Failed to mark order as prepared', 'danger')
  } finally {
    const updated = new Set(processingOrders.value)
    updated.delete(id)
    processingOrders.value = updated
  }
}

onMounted(() => {
  fetchOrders()
  refreshInterval = setInterval(fetchOrders, 30000)
  clockInterval = setInterval(() => {
    currentTime.value = Date.now()
  }, 1000)
})

onUnmounted(() => {
  if (refreshInterval) clearInterval(refreshInterval)
  if (clockInterval) clearInterval(clockInterval)
})
</script>

<style scoped>
.kitchen-page {
  min-height: 100vh;
  padding: 30px;
  background: #f5f6f7;
  color: #252b32;
}

.kitchen-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  max-width: 1500px;
  margin: 0 auto 30px;
}

.page-label {
  display: block;
  margin-bottom: 8px;
  color: #7b838b;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.2px;
}

.kitchen-header h1 {
  margin: 0;
  font-size: 28px;
  font-weight: 750;
  letter-spacing: -.7px;
}

.kitchen-header p {
  margin: 5px 0 0;
  color: #777f87;
  font-size: 13px;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 20px;
}

.order-count {
  display: flex;
  align-items: baseline;
  gap: 6px;
  color: #747d85;
  font-size: 13px;
}

.count-number {
  color: #252b32;
  font-size: 23px;
  font-weight: 750;
}

.refresh-button {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 15px;
  border: 1px solid #d9dde1;
  border-radius: 6px;
  background: #fff;
  color: #333b43;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.refresh-button:hover {
  background: #f0f2f3;
}

.refresh-button:disabled {
  opacity: .6;
  cursor: wait;
}

.orders-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  align-items: start;
  gap: 18px;
  max-width: 1500px;
  margin: 0 auto;
}

.order-ticket {
  overflow: hidden;
  border: 1px solid #e0e3e6;
  border-radius: 8px;
  background: #fff;
}

.ticket-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 17px 18px;
  border-bottom: 1px solid #eceef0;
}

.ticket-label {
  color: #858d95;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1px;
}

.ticket-header h2 {
  margin: 4px 0 0;
  font-size: 22px;
  font-weight: 750;
}

.ticket-reference {
  max-width: 130px;
  overflow: hidden;
  padding: 6px 9px;
  border-radius: 4px;
  background: #f0f2f3;
  color: #59616a;
  font-size: 11px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ticket-time {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  padding: 11px 18px;
  border-bottom: 1px solid #eceef0;
  background: #fafafa;
  color: #727b83;
  font-size: 11px;
}

.ticket-time span {
  display: flex;
  align-items: center;
  gap: 5px;
}

.waiting-time {
  color: #a05d20;
  font-weight: 650;
}

.ticket-items {
  min-height: 100px;
  padding: 17px 18px;
}

.items-heading {
  display: flex;
  justify-content: space-between;
  margin-bottom: 14px;
  color: #9299a0;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: .8px;
}

.ticket-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 9px 0;
  border-bottom: 1px solid #f0f1f2;
}

.ticket-item:last-child {
  border-bottom: 0;
}

.item-quantity {
  flex: 0 0 32px;
  color: #303941;
  font-size: 15px;
  font-weight: 750;
}

.item-name {
  color: #303941;
  font-size: 14px;
  font-weight: 550;
  line-height: 1.5;
}

.no-items {
  color: #899198;
  font-size: 12px;
}

.ticket-footer {
  padding: 13px 18px;
  border-top: 1px solid #eceef0;
  background: #fafafa;
}

.complete-button {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  width: 100%;
  min-height: 43px;
  border: 0;
  border-radius: 5px;
  background: #287b51;
  color: #fff;
  font-size: 13px;
  font-weight: 650;
  cursor: pointer;
  transition: background .15s ease;
}

.complete-button:hover:not(:disabled) {
  background: #216642;
}

.complete-button:disabled {
  opacity: .65;
  cursor: wait;
}

.empty-state,
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 55vh;
  text-align: center;
}

.empty-icon {
  display: grid;
  place-items: center;
  width: 58px;
  height: 58px;
  margin-bottom: 16px;
  border-radius: 50%;
  background: #e9ecee;
  color: #68727a;
  font-size: 25px;
}

.empty-state h2 {
  margin: 0 0 7px;
  font-size: 18px;
  font-weight: 700;
}

.empty-state p,
.loading-state p {
  max-width: 340px;
  color: #7b838b;
  font-size: 13px;
}

.loading-spinner {
  width: 27px;
  height: 27px;
  border: 3px solid #dfe3e6;
  border-top-color: #287b51;
  border-radius: 50%;
  animation: spin .8s linear infinite;
}

.error-message {
  display: flex;
  align-items: center;
  gap: 10px;
  max-width: 1500px;
  margin: 0 auto 20px;
  padding: 12px 15px;
  border: 1px solid #efcccc;
  border-radius: 6px;
  background: #fff5f5;
  color: #a33c3c;
  font-size: 13px;
}

.error-message button {
  margin-left: auto;
  border: 0;
  background: transparent;
  color: inherit;
  font-weight: 700;
  cursor: pointer;
}

.last-updated {
  display: flex;
  align-items: center;
  gap: 8px;
  max-width: 1500px;
  margin: 25px auto 0;
  color: #899198;
  font-size: 11px;
}

.live-indicator {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #36875d;
}

.spinning {
  animation: spin .8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 600px) {
  .kitchen-page {
    padding: 20px 14px;
  }

  .kitchen-header {
    align-items: flex-start;
  }

  .kitchen-header h1 {
    font-size: 24px;
  }

  .header-actions {
    flex-direction: column;
    align-items: flex-end;
    gap: 10px;
  }

  .orders-grid {
    grid-template-columns: 1fr;
    gap: 13px;
  }
}
</style>
