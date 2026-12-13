<template>
  <main class="customer-orders-page">
    <header class="page-header">
      <div>
        <span class="eyebrow">ONLINE CUSTOMER ORDERS</span>
        <h1>Customer Orders</h1>
        <p>Review and approve orders submitted through restaurant QR codes.</p>
      </div>

      <button class="refresh-button" @click="fetchOrders" :disabled="loading">
        <i class="ri-refresh-line"></i>
        Refresh
      </button>
    </header>

    <div class="summary">
      <div>
        <span>Awaiting review</span>
        <strong>{{ orders.length }}</strong>
      </div>
      <span class="pending-indicator">Pending requests</span>
    </div>

    <div v-if="errorMessage" class="error-message">
      {{ errorMessage }}
      <button @click="fetchOrders">Try again</button>
    </div>

    <div v-if="loading && !orders.length" class="empty-state">
      Loading customer orders...
    </div>

    <section v-else-if="orders.length" class="orders-grid">
      <article v-for="order in orders" :key="order.id" class="order-card">
        <header class="order-header">
          <div>
            <span class="reference">{{ order.reference }}</span>
            <h2>{{ order.customer_name || 'Customer' }}</h2>
          </div>
          <span class="status">Awaiting review</span>
        </header>

        <div class="order-meta">
          <span>
            <i class="ri-layout-grid-line"></i>
            {{ order.table_number || 'Takeaway' }}
          </span>
          <span>
            <i class="ri-time-line"></i>
            {{ formatDate(order.created_at) }}
          </span>
        </div>

        <div class="items-section">
          <h3>ORDER ITEMS</h3>

          <div
            v-for="item in order.items || []"
            :key="item.id"
            class="order-item"
          >
            <div>
              <strong>{{ item.menu_item?.name || 'Menu item' }}</strong>
              <small>{{ item.quantity }} × KSh {{ money(item.price) }}</small>
            </div>
            <strong>
              KSh {{ money(Number(item.price) * Number(item.quantity)) }}
            </strong>
          </div>

          <p v-if="!order.items?.length" class="muted">
            No item details available.
          </p>
        </div>

        <div class="order-total">
          <span>Order total</span>
          <strong>KSh {{ money(order.total) }}</strong>
        </div>

        <footer class="order-actions">
          <button
            class="reject-button"
            :disabled="processingId === order.id"
            @click="rejectOrder(order)"
          >
            Reject
          </button>

          <button
            class="accept-button"
            :disabled="processingId === order.id"
            @click="acceptOrder(order)"
          >
            {{ processingId === order.id ? 'Please wait...' : 'Accept order' }}
          </button>
        </footer>
      </article>
    </section>

    <section v-else-if="!loading" class="empty-state">
      <i class="ri-inbox-line"></i>
      <h2>No incoming orders</h2>
      <p>New customer QR orders will appear here.</p>
    </section>

  </main>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useRouter } from 'vue-router'

const { showAlert } = useAlert()
const router = useRouter()

const orders = ref<any[]>([])
const loading = ref(false)
const processingId = ref<number | null>(null)
const errorMessage = ref('')


let refreshInterval: ReturnType<typeof setInterval> | null = null

const money = (value: any) => Number(value || 0).toLocaleString()

const formatDate = (value: string) => {
  if (!value) return '-'

  return new Date(value).toLocaleString([], {
    dateStyle: 'medium',
    timeStyle: 'short'
  })
}

const fetchOrders = async () => {
  if (loading.value) return

  loading.value = true
  errorMessage.value = ''

  try {
    const response = await api.get('/customer-orders')
    orders.value = Array.isArray(response.data) ? response.data : []
  } catch (error: any) {
    errorMessage.value =
      error.response?.data?.message || 'Could not load customer orders.'
  } finally {
    loading.value = false
  }
}

const acceptOrder = async (order: any) => {
  if (processingId.value !== null) return

  processingId.value = order.id

  try {
    const response = await api.post(
      `/customer-orders/${order.id}/accept`
    )

    orders.value = orders.value.filter(item => item.id !== order.id)

    showAlert(
      response.data?.message || 'Order accepted. Opening POS receipt...',
      'success'
    )

    await router.push({
      name: 'new-order',
      query: { customerOrderId: String(order.id) }
    })
  } catch (error: any) {
    showAlert(
      error.response?.data?.message || 'Could not accept this order.',
      'danger'
    )
    await fetchOrders()
  } finally {
    processingId.value = null
  }
}


const rejectOrder = async (order: any) => {
  if (processingId.value !== null) return

  if (!window.confirm(`Reject order ${order.reference}?`)) return

  processingId.value = order.id

  try {
    const response = await api.post(
      `/customer-orders/${order.id}/reject`
    )

    orders.value = orders.value.filter(item => item.id !== order.id)

    showAlert(
      response.data?.message || 'Order rejected.',
      'success'
    )
  } catch (error: any) {
    showAlert(
      error.response?.data?.message || 'Could not reject this order.',
      'danger'
    )
    await fetchOrders()
  } finally {
    processingId.value = null
  }
}

onMounted(() => {
  fetchOrders()
  refreshInterval = setInterval(fetchOrders, 20000)
})

onUnmounted(() => {
  if (refreshInterval) clearInterval(refreshInterval)
})
</script>

<style scoped>
.customer-orders-page {
  min-height: 100vh;
  padding: 32px;
  background: #f6f8f9;
  color: #25343a;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  max-width: 1300px;
  margin: 0 auto 25px;
}

.eyebrow {
  color: #078b9e;
  font-size: 10px;
  font-weight: 750;
  letter-spacing: 1.1px;
}

.page-header h1 {
  margin: 7px 0;
  font-size: 27px;
  font-weight: 750;
}

.page-header p {
  margin: 0;
  color: #829096;
  font-size: 13px;
}

.refresh-button {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 15px;
  border: 1px solid #dce4e6;
  background: white;
  color: #42545b;
  cursor: pointer;
}

.refresh-button:disabled {
  opacity: .6;
}

.summary {
  display: flex;
  justify-content: space-between;
  align-items: center;
  max-width: 1300px;
  margin: 0 auto 22px;
  padding: 17px 20px;
  border: 1px solid #e5ebed;
  background: white;
}

.summary div {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.summary div span {
  color: #829096;
  font-size: 12px;
}

.summary strong {
  font-size: 25px;
}

.pending-indicator {
  color: #a16b19;
  font-size: 12px;
  font-weight: 650;
}

.orders-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 18px;
  max-width: 1300px;
  margin: 0 auto;
}

.order-card {
  overflow: hidden;
  border: 1px solid #e4eaec;
  background: white;
}

.order-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 10px;
  padding: 19px;
  border-bottom: 1px solid #edf1f2;
}

.reference {
  color: #078b9e;
  font-size: 11px;
  font-weight: 700;
}

.order-header h2 {
  margin: 7px 0 0;
  font-size: 17px;
  font-weight: 700;
}

.status {
  padding: 6px 8px;
  background: #fff5e5;
  color: #9a681c;
  font-size: 10px;
  font-weight: 650;
  white-space: nowrap;
}

.order-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 15px;
  padding: 13px 19px;
  background: #fafcfc;
  color: #74848a;
  font-size: 11px;
}

.order-meta span {
  display: flex;
  align-items: center;
  gap: 6px;
}

.items-section {
  padding: 18px 19px;
}

.items-section h3 {
  margin: 0 0 12px;
  color: #929da1;
  font-size: 10px;
  font-weight: 750;
  letter-spacing: .8px;
}

.order-item {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 11px 0;
  border-bottom: 1px solid #f0f3f4;
  font-size: 12px;
}

.order-item div {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.order-item small,
.muted {
  color: #87949a;
  font-size: 11px;
}

.order-total {
  display: flex;
  justify-content: space-between;
  padding: 15px 19px;
  border-top: 1px solid #edf1f2;
  font-size: 13px;
}

.order-total strong {
  font-size: 15px;
}

.order-actions {
  display: flex;
  gap: 10px;
  padding: 14px 19px;
  border-top: 1px solid #edf1f2;
  background: #fafcfc;
}

.order-actions button {
  min-height: 40px;
  padding: 0 15px;
  font-size: 12px;
  font-weight: 650;
  cursor: pointer;
}

.order-actions button:disabled {
  opacity: .6;
  cursor: wait;
}

.reject-button {
  flex: 1;
  border: 1px solid #e2d1d1;
  background: white;
  color: #a34a4a;
}

.accept-button {
  flex: 2;
  border: 1px solid #087f91;
  background: #087f91;
  color: white;
}

.empty-state {
  max-width: 1300px;
  margin: 0 auto;
  padding: 65px 20px;
  background: white;
  border: 1px solid #e5ebed;
  text-align: center;
  color: #87949a;
}

.empty-state > i {
  font-size: 32px;
}

.empty-state h2 {
  margin: 12px 0 7px;
  color: #34464d;
  font-size: 17px;
}

.empty-state p {
  margin: 0;
  font-size: 12px;
}

.error-message {
  max-width: 1300px;
  margin: 0 auto 18px;
  padding: 13px;
  background: #fff1f1;
  color: #a33c3c;
  font-size: 13px;
}

.error-message button {
  float: right;
  border: 0;
  background: transparent;
  color: inherit;
  font-weight: 700;
  cursor: pointer;
}


@media (max-width: 650px) {
  .customer-orders-page {
    padding: 22px 14px;
  }

  .page-header {
    align-items: flex-start;
  }

  .page-header h1 {
    font-size: 23px;
  }

  .orders-grid {
    grid-template-columns: 1fr;
  }
}
</style>
