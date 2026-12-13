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

    <section class="accepted-section">
      <div class="section-heading">
        <div>
          <h2>Accepted orders</h2>
          <p>Orders accepted by staff and awaiting cashier checkout.</p>
        </div>
        <span class="accepted-count">{{ acceptedOrders.length }} awaiting payment</span>
      </div>

      <div v-if="acceptedOrders.length" class="orders-grid">
        <article
          v-for="order in acceptedOrders"
          :key="'accepted-' + order.id"
          class="order-card"
        >
          <header class="order-header">
            <div>
              <span class="reference">{{ order.reference }}</span>
              <h2>{{ order.customer_name || 'Customer' }}</h2>
            </div>
            <span class="accepted-status">Accepted</span>
          </header>

          <div class="order-meta">
            <span>{{ order.table_number || 'Takeaway' }}</span>
            <span>{{ formatDate(order.created_at) }}</span>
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
              <strong>KSh {{ money(Number(item.price) * Number(item.quantity)) }}</strong>
            </div>
          </div>

          <div class="order-total">
            <span>Amount due</span>
            <strong>KSh {{ money(order.total) }}</strong>
          </div>

          <footer class="order-actions">
            <button
              class="accept-button"
              :disabled="processingId === order.id"
              @click="checkoutOrderForPayment(order)"
            >
              Collect payment
            </button>
          </footer>
        </article>
      </div>

      <div v-else class="empty-state compact-empty">
        <p>No accepted orders are awaiting payment.</p>
      </div>
    </section>

    <div
      v-if="checkoutOrder"
      class="checkout-overlay"
      @click.self="closeCheckout"
    >
      <section class="checkout-dialog">
        <button class="checkout-close" @click="closeCheckout">×</button>
        <span class="eyebrow">CASHIER CHECKOUT</span>
        <h2>{{ checkoutOrder.reference }}</h2>
        <p>{{ checkoutOrder.customer_name || 'Customer' }}</p>

        <div class="checkout-total">
          <span>Total to collect</span>
          <strong>KSh {{ money(checkoutOrder.total) }}</strong>
        </div>

        <label for="qr-payment-method">Payment method</label>
        <select id="qr-payment-method" v-model="paymentMethod">
          <option value="cash">Cash</option>
          <option value="mpesa">M-Pesa</option>
        </select>

        <template v-if="paymentMethod === 'cash'">
          <label for="qr-cash-received">Cash received (KSh)</label>
          <input
            id="qr-cash-received"
            v-model.number="cashReceived"
            type="number"
            min="0"
            step="0.01"
            placeholder="Enter amount received"
          >
          <div class="change-preview">
            <span>Change</span>
            <strong>KSh {{ money(changeAmount) }}</strong>
          </div>
        </template>

        <template v-else>
          <label for="qr-mpesa-number">M-Pesa phone number</label>
          <input
            id="qr-mpesa-number"
            v-model.trim="mpesaNumber"
            type="tel"
            maxlength="20"
            placeholder="e.g. 07XXXXXXXX"
          >
          <p class="payment-note">
            This records the order as awaiting M-Pesa verification.
            It does not confirm that payment has been received.
          </p>
        </template>

        <p v-if="checkoutError" class="checkout-error">{{ checkoutError }}</p>

        <div class="checkout-actions">
          <button class="reject-button" :disabled="checkoutLoading" @click="closeCheckout">
            Cancel
          </button>
          <button
            class="accept-button"
            :disabled="checkoutLoading"
            @click="submitCheckout"
          >
            {{ checkoutLoading ? 'Processing...' : 'Confirm checkout' }}
          </button>
        </div>
      </section>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useRouter } from 'vue-router'

const { showAlert } = useAlert()
const router = useRouter()

const orders = ref<any[]>([])
const acceptedOrders = ref<any[]>([])
const checkoutOrder = ref<any | null>(null)
const paymentMethod = ref<'cash' | 'mpesa'>('cash')
const cashReceived = ref<number | null>(null)
const mpesaNumber = ref('')
const checkoutLoading = ref(false)
const checkoutError = ref('')
const loading = ref(false)
const processingId = ref<number | null>(null)
const errorMessage = ref('')

const changeAmount = computed(() => Math.max(
  0,
  Number(cashReceived.value || 0) - Number(checkoutOrder.value?.total || 0)
))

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
    const [pendingResponse, acceptedResponse] = await Promise.all([
      api.get('/customer-orders'),
      api.get('/customer-orders/accepted')
    ])

    orders.value = Array.isArray(pendingResponse.data) ? pendingResponse.data : []
    acceptedOrders.value = Array.isArray(acceptedResponse.data) ? acceptedResponse.data : []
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


const checkoutOrderForPayment = (order: any) => {
  checkoutOrder.value = order
  paymentMethod.value = 'cash'
  cashReceived.value = null
  mpesaNumber.value = ''
  checkoutError.value = ''
}

const closeCheckout = () => {
  if (checkoutLoading.value) return
  checkoutOrder.value = null
  checkoutError.value = ''
}

const submitCheckout = async () => {
  if (!checkoutOrder.value || checkoutLoading.value) return

  checkoutError.value = ''

  if (paymentMethod.value === 'cash') {
    if (
      cashReceived.value === null ||
      !Number.isFinite(Number(cashReceived.value)) ||
      Number(cashReceived.value) < Number(checkoutOrder.value.total)
    ) {
      checkoutError.value = 'Cash received must be at least the order total.'
      return
    }
  }

  if (paymentMethod.value === 'mpesa' && !mpesaNumber.value) {
    checkoutError.value = 'Enter the M-Pesa phone number.'
    return
  }

  const order = checkoutOrder.value
  const payload: Record<string, any> = {
    payment_method: paymentMethod.value
  }

  if (paymentMethod.value === 'cash') {
    payload.cash_received = Number(cashReceived.value)
  } else {
    payload.mpesa_number = mpesaNumber.value
  }

  checkoutLoading.value = true

  try {
    const response = await api.post(
      `/customer-orders/${order.id}/checkout`,
      payload
    )

    acceptedOrders.value = acceptedOrders.value.filter(item => item.id !== order.id)
    checkoutOrder.value = null

    showAlert(
      response.data?.message || 'Checkout completed.',
      'success'
    )

    await fetchOrders()
  } catch (error: any) {
    checkoutError.value =
      error.response?.data?.message ||
      Object.values(error.response?.data?.errors || {}).flat().join(' ') ||
      'Checkout failed. The order has not been confirmed.'
  } finally {
    checkoutLoading.value = false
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


.accepted-section {
  max-width: 1300px;
  margin: 38px auto 0;
}

.section-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
  margin-bottom: 18px;
}

.section-heading h2 {
  margin: 0 0 5px;
  font-size: 19px;
}

.section-heading p {
  margin: 0;
  color: #829096;
  font-size: 12px;
}

.accepted-count {
  color: #087f65;
  font-size: 12px;
  font-weight: 700;
}

.accepted-status {
  padding: 6px 8px;
  background: #e8f7f1;
  color: #087f65;
  font-size: 10px;
  font-weight: 700;
}

.compact-empty {
  padding: 25px 15px;
}

.checkout-overlay {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 18px;
  background: rgba(15, 28, 34, .58);
}

.checkout-dialog {
  position: relative;
  width: 100%;
  max-width: 430px;
  padding: 25px;
  background: white;
  color: #25343a;
  box-shadow: 0 18px 55px rgba(0, 0, 0, .2);
}

.checkout-close {
  position: absolute;
  top: 12px;
  right: 15px;
  border: 0;
  background: transparent;
  color: #52636a;
  font-size: 25px;
  cursor: pointer;
}

.checkout-dialog h2 {
  margin: 8px 0 4px;
  font-size: 19px;
}

.checkout-dialog > p {
  color: #829096;
  font-size: 12px;
}

.checkout-total,
.change-preview {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin: 18px 0;
  padding: 14px;
  background: #f5f8f8;
  font-size: 13px;
}

.checkout-total strong {
  font-size: 18px;
}

.checkout-dialog label {
  display: block;
  margin: 14px 0 7px;
  color: #53636a;
  font-size: 12px;
  font-weight: 700;
}

.checkout-dialog select,
.checkout-dialog input {
  width: 100%;
  min-height: 43px;
  padding: 10px 12px;
  border: 1px solid #dce4e6;
  border-radius: 0;
  background: white;
  color: #25343a;
  font: inherit;
  font-size: 13px;
}

.change-preview {
  margin-bottom: 5px;
}

.change-preview strong {
  color: #087f65;
}

.payment-note {
  padding: 10px;
  background: #fff7e9;
  color: #8b641f !important;
  line-height: 1.5;
}

.checkout-error {
  padding: 10px;
  background: #fff1f1;
  color: #a33c3c !important;
}

.checkout-actions {
  display: flex;
  gap: 10px;
  margin-top: 20px;
}

.checkout-actions button {
  flex: 1;
  min-height: 42px;
  cursor: pointer;
}

.checkout-actions button:disabled {
  opacity: .6;
  cursor: wait;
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
