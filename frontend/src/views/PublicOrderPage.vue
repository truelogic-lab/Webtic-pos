<template>
  <main class="public-order">
    <header class="restaurant-header">
      <img
        v-if="restaurant.logo_url"
        :src="restaurant.logo_url"
        :alt="restaurant.name"
        class="restaurant-logo"
      />

      <div>
        <h1>{{ restaurant.name || 'Restaurant' }}</h1>
        <p v-if="restaurant.address">{{ restaurant.address }}</p>
        <p v-if="table" class="table-label">Table: {{ table }}</p>
      </div>
    </header>

    <section v-if="loading" class="message-state">
      Loading menu...
    </section>

    <section v-else-if="errorMessage && !menu.length" class="message-state error">
      <h2>Ordering unavailable</h2>
      <p>{{ errorMessage }}</p>
      <button @click="loadMenu">Try again</button>
    </section>

    <template v-else-if="!submitted">
      <section class="intro">
        <span>OUR MENU</span>
        <h2>What would you like?</h2>
        <p>Select your items and send your order to the restaurant.</p>
      </section>

      <div class="category-list">
        <button
          :class="{ active: selectedCategory === 'All' }"
          @click="selectedCategory = 'All'"
        >
          All
        </button>

        <button
          v-for="category in categories"
          :key="category"
          :class="{ active: selectedCategory === category }"
          @click="selectedCategory = category"
        >
          {{ category }}
        </button>
      </div>

      <section v-if="filteredMenu.length" class="menu-grid">
        <article
          v-for="item in filteredMenu"
          :key="item.id"
          class="menu-card"
        >
          <img
            v-if="item.image_url"
            :src="item.image_url"
            :alt="item.name"
            class="food-image"
          />

          <div v-else class="food-placeholder">
            <i class="ri-restaurant-line"></i>
          </div>

          <div class="food-details">
            <span class="food-category">{{ item.category || 'Menu' }}</span>
            <h3>{{ item.name }}</h3>
            <p v-if="item.description">{{ item.description }}</p>

            <div class="food-footer">
              <strong>KSh {{ money(item.price) }}</strong>

              <button
                type="button"
                @click="addItem(item)"
                :disabled="quantityInCart(item.id) >= 50"
              >
                <i class="ri-add-line"></i>
                Add
              </button>
            </div>
          </div>
        </article>
      </section>

      <section v-else class="message-state">
        No menu items are currently available.
      </section>

      <section class="order-panel">
        <div class="section-heading">
          <div>
            <span>YOUR SELECTION</span>
            <h2>Your order</h2>
          </div>
          <strong>{{ cart.length }} items</strong>
        </div>

        <div v-if="!cart.length" class="empty-cart">
          Your selected items will appear here.
        </div>

        <div v-for="item in cart" :key="item.id" class="cart-row">
          <div class="cart-info">
            <strong>{{ item.name }}</strong>
            <span>KSh {{ money(item.price) }} each</span>
          </div>

          <div class="quantity-control">
            <button
              type="button"
              @click="changeQuantity(item.id, -1)"
              aria-label="Decrease quantity"
            >−</button>

            <strong>{{ item.quantity }}</strong>

            <button
              type="button"
              @click="changeQuantity(item.id, 1)"
              aria-label="Increase quantity"
            >+</button>
          </div>

          <strong class="line-total">
            KSh {{ money(item.price * item.quantity) }}
          </strong>
        </div>

        <div v-if="cart.length" class="subtotal">
          <span>Subtotal</span>
          <strong>KSh {{ money(subtotal) }}</strong>
        </div>

        <div v-if="cart.length && taxRate > 0" class="subtotal tax-row">
          <span>{{ taxInclusive ? 'VAT included' : 'VAT' }} ({{ taxRate }}%)</span>
          <strong>KSh {{ money(estimatedTax) }}</strong>
        </div>

        <div v-if="cart.length" class="estimated-total">
          <span>Estimated total</span>
          <strong>KSh {{ money(estimatedTotal) }}</strong>
        </div>

        <p class="total-note">
          Final amount is calculated by the restaurant when your order is received.
        </p>

        <form class="customer-form" @submit.prevent="submitOrder">
          <label for="customer-name">Your name</label>
          <input
            id="customer-name"
            v-model.trim="customerName"
            type="text"
            maxlength="120"
            minlength="2"
            placeholder="Enter your name"
            autocomplete="name"
            required
          />

          <p v-if="errorMessage" class="form-error">{{ errorMessage }}</p>

          <button
            class="submit-button"
            type="submit"
            :disabled="submitting || !cart.length || customerName.length < 2"
          >
            {{ submitting ? 'Sending order...' : 'Send order' }}
          </button>

          <p class="payment-note">
            No online payment is required. Pay at the restaurant.
          </p>
        </form>
      </section>
    </template>

    <section v-else class="success-state">
      <div class="success-icon">
        <i class="ri-check-line"></i>
      </div>

      <span>ORDER RECEIVED</span>
      <h2>Thank you, {{ confirmation.customer_name }}.</h2>
      <p>Your order has been sent to the restaurant for review.</p>

      <div class="confirmation-card">
        <span>Order reference</span>
        <strong>{{ confirmation.reference }}</strong>

        <span v-if="confirmation.table">Table</span>
        <strong v-if="confirmation.table">{{ confirmation.table }}</strong>

        <span>Order total</span>
        <strong>KSh {{ money(confirmation.total) }}</strong>
      </div>

      <p class="payment-note">
        Please wait for the restaurant staff to confirm your order.
      </p>
    </section>

    <footer class="page-footer">
      <span>{{ restaurant.name || 'Restaurant' }}</span>
      <span v-if="restaurant.phone">{{ restaurant.phone }}</span>
    </footer>
  </main>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '../services/api'

const route = useRoute()
const token = String(route.params.token || '')

const loading = ref(true)
const submitting = ref(false)
const submitted = ref(false)
const errorMessage = ref('')

const restaurant = ref<any>({})
const table = ref('')
const menu = ref<any[]>([])
const selectedCategory = ref('All')
const customerName = ref('')
const cart = ref<any[]>([])
const submissionKey = ref('')

const confirmation = ref({
  reference: '',
  customer_name: '',
  table: '',
  total: 0
})

const categories = computed(() => [
  ...new Set(menu.value.map(item => item.category).filter(Boolean))
])

const filteredMenu = computed(() => {
  if (selectedCategory.value === 'All') return menu.value

  return menu.value.filter(
    item => item.category === selectedCategory.value
  )
})

const subtotal = computed(() =>
  cart.value.reduce(
    (total, item) => total + Number(item.price) * item.quantity,
    0
  )
)

const taxRate = computed(() => Number(restaurant.value.tax_rate || 0))
const taxInclusive = computed(() => restaurant.value.tax_inclusive !== false)

const estimatedTax = computed(() => {
  if (taxRate.value <= 0) return 0

  return taxInclusive.value
    ? subtotal.value * (taxRate.value / (100 + taxRate.value))
    : subtotal.value * (taxRate.value / 100)
})

const estimatedTotal = computed(() =>
  taxInclusive.value
    ? subtotal.value
    : subtotal.value + estimatedTax.value
)

const money = (value: any) =>
  Number(value || 0).toLocaleString('en-KE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })

const quantityInCart = (id: number) =>
  cart.value.find(item => item.id === id)?.quantity || 0

const createSubmissionKey = () => {
  if (window.crypto?.randomUUID) {
    return window.crypto.randomUUID()
  }

  const bytes = new Uint8Array(16)
  window.crypto.getRandomValues(bytes)

  return Array.from(bytes)
    .map(byte => byte.toString(16).padStart(2, '0'))
    .join('')
}

const loadMenu = async () => {
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await api.get(
      `/public/order/${encodeURIComponent(token)}`
    )

    restaurant.value = response.data.restaurant || {}
    table.value = response.data.table || ''
    menu.value = response.data.menu || []
  } catch (error: any) {
    errorMessage.value =
      error.response?.data?.message || 'Could not load this restaurant menu.'
  } finally {
    loading.value = false
  }
}

const addItem = (product: any) => {
  const existing = cart.value.find(item => item.id === product.id)

  if (existing) {
    if (existing.quantity >= 50) return
    existing.quantity++
  } else {
    cart.value.push({
      id: product.id,
      name: product.name,
      price: Number(product.price),
      quantity: 1
    })
  }
}

const changeQuantity = (id: number, amount: number) => {
  const item = cart.value.find(product => product.id === id)
  if (!item) return

  item.quantity += amount

  if (item.quantity <= 0) {
    cart.value = cart.value.filter(product => product.id !== id)
  }
}

watch(
  () => [
    customerName.value,
    cart.value.map(item => `${item.id}:${item.quantity}`).join(',')
  ],
  () => {
    submissionKey.value = ''
  }
)

const submitOrder = async () => {
  if (submitting.value || !cart.value.length) return

  const name = customerName.value.trim()

  if (name.length < 2) {
    errorMessage.value = 'Please enter your name.'
    return
  }

  if (!submissionKey.value) {
    submissionKey.value = createSubmissionKey()
  }

  submitting.value = true
  errorMessage.value = ''

  try {
    const response = await api.post(
      `/public/order/${encodeURIComponent(token)}`,
      {
        customer_name: name,
        items: cart.value.map(item => ({
          menu_item_id: item.id,
          quantity: item.quantity
        }))
      },
      {
        headers: {
          'Idempotency-Key': submissionKey.value
        }
      }
    )

    confirmation.value = {
      reference: response.data.reference,
      customer_name: response.data.customer_name,
      table: response.data.table || '',
      total: response.data.total
    }

    submitted.value = true
  } catch (error: any) {
    errorMessage.value =
      error.response?.data?.message ||
      'Your order could not be sent. Please try again.'
  } finally {
    submitting.value = false
  }
}

onMounted(loadMenu)
</script>

<style scoped>
.public-order {
  min-height: 100vh;
  padding: 24px 16px 40px;
  background: #f5f7f7;
  color: #26363a;
}

.restaurant-header,
.intro,
.category-list,
.menu-grid,
.order-panel,
.success-state,
.page-footer {
  width: 100%;
  max-width: 850px;
  margin-left: auto;
  margin-right: auto;
}

.restaurant-header {
  display: flex;
  align-items: center;
  gap: 15px;
  padding: 20px;
  background: #fff;
  border: 1px solid #e7eded;
}

.restaurant-logo {
  width: 64px;
  height: 64px;
  object-fit: contain;
  border-radius: 10px;
}

.restaurant-header h1 {
  margin: 0;
  font-size: 21px;
}

.restaurant-header p {
  margin: 5px 0 0;
  color: #78878b;
  font-size: 13px;
}

.restaurant-header .table-label {
  color: #087f91;
  font-weight: 700;
}

.intro {
  padding: 30px 4px 18px;
}

.intro > span,
.section-heading span,
.success-state > span {
  color: #087f91;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 1px;
}

.intro h2 {
  margin: 7px 0;
  font-size: 25px;
}

.intro p {
  margin: 0;
  color: #7c898d;
  font-size: 13px;
}

.category-list {
  display: flex;
  gap: 8px;
  overflow-x: auto;
  padding: 5px 0 17px;
}

.category-list button {
  flex-shrink: 0;
  padding: 9px 15px;
  border: 1px solid #dfe7e8;
  background: #fff;
  color: #536469;
  cursor: pointer;
}

.category-list button.active {
  border-color: #087f91;
  background: #087f91;
  color: white;
}

.menu-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.menu-card {
  overflow: hidden;
  border: 1px solid #e5ebec;
  background: #fff;
}

.food-image,
.food-placeholder {
  display: block;
  width: 100%;
  height: 145px;
  object-fit: cover;
}

.food-placeholder {
  display: grid;
  place-items: center;
  background: #edf2f2;
  color: #94a3a6;
  font-size: 36px;
}

.food-details {
  padding: 13px;
}

.food-category {
  color: #8a999c;
  font-size: 10px;
}

.food-details h3 {
  margin: 5px 0;
  font-size: 15px;
}

.food-details p {
  min-height: 16px;
  margin: 5px 0 12px;
  color: #7e8c90;
  font-size: 11px;
}

.food-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
}

.food-footer strong {
  font-size: 13px;
}

.food-footer button {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 8px 11px;
  border: 0;
  background: #087f91;
  color: white;
  font-size: 12px;
  cursor: pointer;
}

.food-footer button:disabled {
  opacity: .5;
}

.order-panel {
  margin-top: 24px;
  padding: 20px;
  border: 1px solid #e3eaea;
  background: white;
}

.section-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
}

.section-heading h2 {
  margin: 5px 0 0;
  font-size: 19px;
}

.section-heading > strong {
  color: #78878b;
  font-size: 12px;
}

.empty-cart {
  padding: 20px 0;
  color: #899699;
  font-size: 13px;
}

.cart-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto auto;
  align-items: center;
  gap: 12px;
  padding: 13px 0;
  border-bottom: 1px solid #edf1f1;
}

.cart-info {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.cart-info strong {
  font-size: 13px;
}

.cart-info span {
  color: #829094;
  font-size: 11px;
}

.quantity-control {
  display: flex;
  align-items: center;
  gap: 10px;
}

.quantity-control button {
  width: 29px;
  height: 29px;
  border: 1px solid #dfe7e8;
  background: white;
  color: #34464a;
  font-size: 17px;
  cursor: pointer;
}

.quantity-control strong,
.line-total {
  font-size: 12px;
}

.subtotal {
  display: flex;
  justify-content: space-between;
  padding: 17px 0 8px;
  font-size: 14px;
}

.tax-row {
  padding-top: 7px;
  color: #78878b;
  font-size: 12px;
}

.estimated-total {
  display: flex;
  justify-content: space-between;
  margin-top: 9px;
  padding: 15px 0;
  border-top: 1px solid #e8eeee;
  font-size: 15px;
  font-weight: 750;
}

.total-note,
.payment-note {
  color: #879497;
  font-size: 11px;
  line-height: 1.5;
}

.customer-form {
  display: flex;
  flex-direction: column;
  gap: 9px;
  margin-top: 20px;
}

.customer-form label {
  font-size: 12px;
  font-weight: 700;
}

.customer-form input {
  width: 100%;
  min-height: 45px;
  padding: 0 12px;
  border: 1px solid #dce5e6;
  border-radius: 3px;
  outline-color: #087f91;
  font: inherit;
}

.submit-button {
  min-height: 48px;
  margin-top: 7px;
  border: 0;
  background: #087f91;
  color: white;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.submit-button:disabled {
  opacity: .55;
  cursor: not-allowed;
}

.payment-note {
  margin: 2px 0 0;
  text-align: center;
}

.form-error,
.error {
  color: #a33e3e;
  font-size: 12px;
}

.message-state {
  max-width: 850px;
  margin: 30px auto;
  padding: 35px 20px;
  background: white;
  text-align: center;
  color: #758589;
}

.message-state button {
  margin-top: 12px;
  padding: 10px 16px;
  border: 0;
  background: #087f91;
  color: white;
}

.success-state {
  margin-top: 35px;
  padding: 35px 22px;
  background: white;
  text-align: center;
}

.success-icon {
  display: grid;
  place-items: center;
  width: 58px;
  height: 58px;
  margin: 0 auto 17px;
  border-radius: 50%;
  background: #e5f5ed;
  color: #16834e;
  font-size: 30px;
}

.success-state h2 {
  margin: 10px 0;
  font-size: 23px;
}

.success-state > p {
  color: #78878b;
  font-size: 13px;
}

.confirmation-card {
  display: flex;
  flex-direction: column;
  gap: 7px;
  max-width: 340px;
  margin: 25px auto;
  padding: 18px;
  background: #f6f9f9;
}

.confirmation-card span {
  color: #829094;
  font-size: 11px;
}

.confirmation-card strong {
  margin-bottom: 9px;
  font-size: 15px;
}

.page-footer {
  display: flex;
  justify-content: space-between;
  padding: 22px 3px;
  color: #899699;
  font-size: 11px;
}

@media (max-width: 520px) {
  .public-order {
    padding: 12px 10px 28px;
  }

  .restaurant-header {
    padding: 15px;
  }

  .restaurant-header h1 {
    font-size: 18px;
  }

  .menu-grid {
    grid-template-columns: 1fr;
  }

  .food-image,
  .food-placeholder {
    height: 175px;
  }

  .cart-row {
    grid-template-columns: minmax(0, 1fr) auto;
  }

  .line-total {
    grid-column: 1 / -1;
    text-align: right;
  }
}
</style>
