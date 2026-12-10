<template>
  <div class="held-page">
    <div class="held-container">
      <header class="page-header">
        <div>
          <span class="eyebrow">ORDER MANAGEMENT</span>
          <h1>Held orders</h1>
          <p>Orders saved for later payment or service.</p>
        </div>

        <button class="refresh-btn" @click="fetchHeldOrders" :disabled="loading">
          <i class="ri-refresh-line" :class="{ spinning: loading }"></i>
          Refresh
        </button>
      </header>

      <section class="summary-row">
        <div class="summary-item">
          <span class="summary-label">HELD ORDERS</span>
          <strong>{{ orders.length }}</strong>
        </div>
        <div class="summary-item">
          <span class="summary-label">TOTAL VALUE</span>
          <strong>KSh {{ totalHeldValue.toLocaleString() }}</strong>
        </div>
      </section>

      <div v-if="loading" class="loading-state">
        <div class="loader"></div>
        <span>Loading held orders...</span>
      </div>

      <section v-else-if="orders.length === 0" class="empty-state">
        <div class="empty-icon">
          <i class="ri-inbox-archive-line"></i>
        </div>
        <h2>No held orders</h2>
        <p>Orders placed on hold from the Point of Sale will appear here.</p>
        <router-link to="/pos/new-order" class="pos-link">
          Open Point of Sale
        </router-link>
      </section>

      <section v-else class="orders-list">
        <article v-for="order in orders" :key="order.id" class="order-row">
          <div class="order-main">
            <div class="order-heading">
              <div>
                <span class="order-reference">ORDER #{{ order.id }}</span>
                <h2>{{ order.table_number || 'No table assigned' }}</h2>
                <span class="order-time">{{ formatTime(order.created_at) }}</span>
              </div>
              <span class="held-status">
                <span></span>
                Held
              </span>
            </div>

            <div class="order-items">
              <div
                v-for="item in order.items"
                :key="item.id"
                class="item-line"
              >
                <span class="item-name">
                  <strong>{{ item.quantity }}×</strong>
                  {{ item.menu_item?.name || 'Item unavailable' }}
                </span>
                <span class="item-price">
                  KSh {{ (item.quantity * item.price).toLocaleString() }}
                </span>
              </div>
            </div>

            <div class="order-bottom">
              <div>
                <span class="total-label">ORDER TOTAL</span>
                <strong class="order-total">
                  KSh {{ parseFloat(order.total).toLocaleString() }}
                </strong>
              </div>

              <div class="order-actions">
                <button
                  class="cancel-btn"
                  @click="cancelOrder(order.id)"
                >
                  <i class="ri-close-line"></i>
                  Cancel
                </button>

                <button
                  class="resume-btn"
                  @click="resumeOrder(order)"
                >
                  <i class="ri-play-line"></i>
                  Resume order
                </button>
              </div>
            </div>
          </div>
        </article>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const router = useRouter()
const loading = ref(true)
const orders = ref<any[]>([])

const totalHeldValue = computed(() =>
  orders.value.reduce((sum, order) => sum + parseFloat(order.total || 0), 0)
)

const formatTime = (d: string) =>
  d ? new Date(d).toLocaleTimeString([], {
    hour: '2-digit',
    minute: '2-digit'
  }) : '-'

const fetchHeldOrders = async () => {
  loading.value = true
  try {
    const res = await api.get('/orders/held')
    orders.value = res.data
  } catch (err) {
    showAlert('Failed to load held orders', 'danger')
  } finally {
    loading.value = false
  }
}

const resumeOrder = (order: any) => {
  // Restore the held order items in the POS cart.
  const cartItems = order.items.map((i: any) => ({
    id: i.menu_item_id,
    name: i.menu_item.name,
    price: parseFloat(i.price),
    qty: i.quantity,
    icon: i.menu_item.icon,
    image_path: i.menu_item.image_path,
  }))

  localStorage.setItem('webtic_cart', JSON.stringify(cartItems))
  localStorage.setItem('webtic_table', order.table_number)

  // Cancel the held backend order before returning to the POS.
  api.delete(`/orders/${order.id}/cancel`).then(() => {
    router.push('/pos/new-order')
  })
}

const cancelOrder = async (id: number) => {
  if (!confirm('Cancel this held order? This cannot be undone.')) return

  try {
    await api.delete(`/orders/${id}/cancel`)
    showAlert('Held order cancelled', 'danger')
    fetchHeldOrders()
  } catch (err) {
    showAlert('Failed to cancel', 'danger')
  }
}

onMounted(fetchHeldOrders)
</script>

<style scoped>
.held-page {
  min-height: 100vh;
  padding: 34px;
  background: #f7f9fa;
  color: #17252b;
}

.held-container {
  max-width: 1150px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  margin-bottom: 26px;
}

.eyebrow {
  color: #0891a8;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.1px;
}

.page-header h1 {
  margin: 7px 0 5px;
  font-size: 27px;
  font-weight: 700;
  letter-spacing: -0.7px;
}

.page-header p {
  margin: 0;
  color: #829095;
  font-size: 14px;
}

.refresh-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 15px;
  border: 1px solid #dce5e7;
  background: white;
  color: #34474d;
  border-radius: 5px;
  font-size: 13px;
  font-weight: 600;
}

.refresh-btn:disabled {
  opacity: 0.6;
  cursor: wait;
}

.spinning {
  animation: spin 1s linear infinite;
}

.summary-row {
  display: flex;
  gap: 55px;
  padding: 19px 23px;
  margin-bottom: 20px;
  background: white;
  border: 1px solid #e7edef;
}

.summary-item {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.summary-label {
  color: #89969a;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.7px;
}

.summary-item strong {
  color: #17252b;
  font-size: 21px;
  font-weight: 700;
}

.loading-state {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 12px;
  min-height: 230px;
  color: #829095;
  font-size: 13px;
}

.loader {
  width: 20px;
  height: 20px;
  border: 2px solid #dcebed;
  border-top-color: #0891a8;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

.orders-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.order-row {
  background: white;
  border: 1px solid #e6edef;
  border-left: 3px solid #d99a36;
}

.order-main {
  padding: 20px 23px;
}

.order-heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 15px;
  padding-bottom: 16px;
  border-bottom: 1px solid #edf1f2;
}

.order-reference {
  color: #0891a8;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.7px;
}

.order-heading h2 {
  margin: 5px 0;
  font-size: 16px;
  font-weight: 700;
}

.order-time {
  color: #89969a;
  font-size: 12px;
}

.held-status {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 6px 10px;
  background: #fff7e9;
  color: #a66c17;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
}

.held-status span {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #d99a36;
}

.order-items {
  padding: 15px 0;
}

.item-line {
  display: flex;
  justify-content: space-between;
  gap: 20px;
  padding: 5px 0;
  font-size: 13px;
}

.item-name {
  color: #526269;
}

.item-name strong {
  color: #26383e;
  margin-right: 5px;
}

.item-price {
  color: #526269;
  white-space: nowrap;
}

.order-bottom {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  padding-top: 15px;
  border-top: 1px solid #edf1f2;
}

.total-label {
  display: block;
  margin-bottom: 5px;
  color: #89969a;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.6px;
}

.order-total {
  color: #17252b;
  font-size: 18px;
  font-weight: 700;
}

.order-actions {
  display: flex;
  gap: 9px;
}

.cancel-btn,
.resume-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding: 10px 14px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.cancel-btn {
  border: 1px solid #eadada;
  background: white;
  color: #b34b4b;
}

.cancel-btn:hover {
  background: #fff5f5;
}

.resume-btn {
  border: 1px solid #0891a8;
  background: #0891a8;
  color: white;
}

.resume-btn:hover {
  background: #08798c;
}

.empty-state {
  padding: 70px 20px;
  background: white;
  border: 1px solid #e7edef;
  text-align: center;
}

.empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 55px;
  height: 55px;
  margin-bottom: 15px;
  background: #eff8f9;
  color: #0891a8;
  font-size: 25px;
}

.empty-state h2 {
  margin: 0 0 7px;
  font-size: 17px;
  font-weight: 700;
}

.empty-state p {
  margin: 0 0 18px;
  color: #89969a;
  font-size: 13px;
}

.pos-link {
  color: #07869b;
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
}

.pos-link:hover {
  text-decoration: underline;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 650px) {
  .held-page {
    padding: 22px 14px;
  }

  .page-header {
    align-items: flex-start;
  }

  .page-header h1 {
    font-size: 23px;
  }

  .summary-row {
    gap: 30px;
    padding: 17px;
  }

  .order-main {
    padding: 17px;
  }

  .order-bottom {
    align-items: flex-start;
    flex-direction: column;
  }

  .order-actions {
    width: 100%;
  }

  .cancel-btn,
  .resume-btn {
    flex: 1;
  }
}

@media (max-width: 380px) {
  .page-header {
    flex-direction: column;
  }

  .summary-row {
    justify-content: space-between;
    gap: 10px;
  }
}
</style>
