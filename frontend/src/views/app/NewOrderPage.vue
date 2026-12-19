<template>
  <main class="pos-page">
    <section class="menu-area">
      <header class="menu-header">
        <div>
          <p class="eyebrow">SALES</p>
          <h1>Point of Sale</h1>
          <p class="subheading">Select products to add them to the order.</p>
        </div>
        <div class="order-count">
          <i class="ri-shopping-bag-3-line"></i>
          {{ cart.length }} items
        </div>
      </header>

      <div class="menu-tools">
        <div class="search-box">
          <i class="ri-search-line"></i>
          <input
            v-model="searchQuery"
            ref="barcodeInput"
            type="text"
            placeholder="Search products or scan barcode..."
            @keydown.enter.prevent="handleBarcodeEnter"
          />
          <button v-if="searchQuery" @click="searchQuery = ''" aria-label="Clear search">
            <i class="ri-close-line"></i>
          </button>
        </div>

        <button class="scan-button" type="button" @click="openBarcodeScanner">
          <i class="ri-barcode-line"></i>
          Scan barcode
        </button>

        <div class="category-list">
          <button
            :class="{ active: selectedCategory === 'All' }"
            @click="selectedCategory = 'All'"
          >All products</button>

          <button
            v-for="cat in categories"
            :key="cat.id"
            :class="{ active: selectedCategory === cat.name }"
            @click="selectedCategory = cat.name"
          >{{ cat.name }}</button>
        </div>
      </div>

      <div class="products-scroll">
        <div v-if="fetching" class="loading-products">
          <div class="spinner-border text-info"></div>
          <span>Loading products...</span>
        </div>

        <div v-else-if="filteredProducts.length" class="products-grid">
          <button
            v-for="product in filteredProducts"
            :key="product.id"
            class="product-item"
            :class="{ unavailable: getAvailableStock(product) === 0 }"
            :disabled="getAvailableStock(product) === 0 || !!customerOrder"
            @click="addToCart(product)"
          >
            <svg class="product-edge-animation" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
              <rect class="product-edge-track" x="1" y="1" width="98" height="98" rx="4" pathLength="1" />
              <rect class="product-edge-segment" x="1" y="1" width="98" height="98" rx="4" pathLength="1" />
            </svg>

            <div class="product-image">
              <img
                v-if="product.image_path"
                :src="product.image_url"
                :alt="product.name"
              />
              <i v-else :class="product.icon || 'ri-shopping-bag-3-line'"></i>
            </div>

            <div class="product-info">
              <span class="product-name">{{ product.name }}</span>
              <span class="product-category">{{ product.category?.name || 'Product' }}</span>
              <strong>KSh {{ Number(product.price).toLocaleString('en-KE') }}</strong>
            </div>

            <span
              class="stock-label"
              :class="{ 'stock-empty': getAvailableStock(product) === 0 }"
            >
              {{ getAvailableStock(product) === 0 ? 'Out of stock' : `${getAvailableStock(product)} available` }}
            </span>

            <span class="add-product"><i class="ri-add-line"></i></span>
          </button>
        </div>

        <div v-else class="empty-products">
          <i class="ri-search-line"></i>
          <h3>No products found</h3>
          <p>Try another search or select a different category.</p>
        </div>
      </div>
    </section>

    <aside class="order-panel">
      <div class="order-header">
        <div>
          <p class="eyebrow">CHECKOUT</p>
          <h2>{{ customerOrder ? `Order for ${customerOrder.customer_name}` : "Current order" }}</h2>
        </div>
        <button
          class="clear-button"
          :disabled="cart.length === 0 || !!customerOrder"
          @click="clearCart"
        >Clear order</button>
      </div>

      <div class="order-items">
        <div v-if="cart.length === 0" class="empty-cart">
          <i class="ri-shopping-cart-2-line"></i>
          <h3>Your order is empty</h3>
          <p>Choose products from the menu to get started.</p>
        </div>

        <div v-else class="cart-list">
          <div v-for="(item, index) in cart" :key="index" class="cart-item">
            <div class="cart-item-image">
              <img
                v-if="item.image_path"
                :src="item.image_url"
                :alt="item.name"
              />
              <i v-else :class="item.icon || 'ri-shopping-bag-3-line'"></i>
            </div>

            <div class="cart-item-info">
              <strong>{{ item.name }}</strong>
              <span>KSh {{ Number(item.price).toLocaleString('en-KE') }}</span>
              <div class="quantity-control">
                <button :disabled="!!customerOrder" @click="updateQty(item, -1)" aria-label="Decrease quantity">−</button>
                <span>{{ item.qty }}</span>
                <button :disabled="!!customerOrder" @click="updateQty(item, 1)" aria-label="Increase quantity">+</button>
              </div>
            </div>

            <div class="cart-item-total">
              <strong>KSh {{ (item.price * item.qty).toLocaleString('en-KE') }}</strong>
              <button :disabled="!!customerOrder" @click="removeFromCart(index)" aria-label="Remove item">
                <i class="ri-delete-bin-line"></i>
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="checkout-area">
        <div class="table-field">
          <label>Order type / table</label>
          <div class="table-select" :class="{ open: tableDropdownOpen }">
            <button
              type="button"
              class="table-select-trigger"
              :aria-expanded="tableDropdownOpen"
              @click="tableDropdownOpen = !tableDropdownOpen"
            >
              <span>{{ tableNumber === 'Takeaway' ? 'Takeaway (No Table)' : tableNumber }}</span>
              <i class="ri-arrow-down-s-line"></i>
            </button>

            <div v-if="tableDropdownOpen" class="table-select-menu">
              <button
                type="button"
                class="table-option"
                :class="{ active: tableNumber === 'Takeaway' }"
                @click="tableNumber = 'Takeaway'; tableDropdownOpen = false"
              >
                <span>Takeaway</span>
                <small>No table</small>
                <i v-if="tableNumber === 'Takeaway'" class="ri-check-line"></i>
              </button>

              <button
                v-for="t in tables"
                :key="t.id"
                type="button"
                class="table-option"
                :class="{ active: tableNumber === t.name }"
                @click="tableNumber = t.name; tableDropdownOpen = false"
              >
                <span>{{ t.name }}</span>
                <i v-if="tableNumber === t.name" class="ri-check-line"></i>
              </button>

              <p v-if="tables.length === 0" class="no-tables">No tables available</p>
            </div>
          </div>
        </div>

        <div class="totals">
          <div><span>Subtotal</span><strong>KSh {{ subtotal.toLocaleString('en-KE') }}</strong></div>
          <div v-if="settings.show_tax">
            <span>{{ settings.tax_inclusive ? "VAT included" : "VAT" }} ({{ settings.tax_rate }}%)</span>
            <strong>KSh {{ tax.toLocaleString('en-KE') }}</strong>
          </div>
          <div class="grand-total">
            <span>Total due</span>
            <strong>KSh {{ total.toLocaleString('en-KE') }}</strong>
          </div>
        </div>

        <div class="payment-heading">Payment method</div>
        <div class="payment-methods">
          <button
            :class="{ selected: paymentMethod === 'cash' }"
            @click="paymentMethod = 'cash'"
          >
            <i class="ri-money-dollar-circle-line"></i>
            Cash
          </button>
          <button
            :class="{ selected: paymentMethod === 'mpesa' }"
            @click="paymentMethod = 'mpesa'"
          >
            <i class="ri-smartphone-line"></i>
            M-Pesa
          </button>
        </div>

        <div v-if="paymentMethod === 'cash'" class="payment-input">
          <label for="cash-received">Cash received</label>
          <div class="input-with-prefix">
            <span>KSh</span>
            <input
              id="cash-received"
              type="number"
              placeholder="Enter amount received"
              v-model.number="cashReceived"
              min="0"
            />
          </div>

          <div
            v-if="cashReceived !== null && cashReceived > 0"
            class="payment-feedback"
            :class="cashReceived >= total ? 'payment-sufficient' : 'payment-short'"
          >
            <span>{{ cashReceived >= total ? 'Change to give' : 'Amount remaining' }}</span>
            <strong>
              KSh {{ (cashReceived >= total ? changeDue : total - cashReceived).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
            </strong>
          </div>
        </div>

        <div v-if="paymentMethod === 'mpesa'" class="payment-input">
          <label for="mpesa-phone">Customer phone number</label>
          <div class="input-with-prefix">
            <i class="ri-smartphone-line"></i>
            <input
              id="mpesa-phone"
              type="tel"
              placeholder="07XX XXX XXX"
              v-model="mpesaNumber"
              maxlength="10"
            />
          </div>
        </div>

        <div class="checkout-actions">
          <button
            class="hold-button"
            @click="holdOrder"
            :disabled="cart.length === 0 || holding || !!customerOrder"
          >{{ holding ? 'Holding...' : 'Hold order' }}</button>

          <button
            class="pay-button"
            :class="{ 'is-loading': loading, 'is-success': showReceipt }"
            @click="checkout"
            :disabled="!canCheckout || loading"
            :aria-busy="loading"
          >
            <span v-if="loading" class="pay-spinner"></span>
            <i v-else-if="showReceipt" class="ri-check-line pay-success-icon"></i>
            <span v-else class="pay-button-content">
              Complete payment
              <i class="ri-arrow-right-line"></i>
            </span>
          </button>
        </div>
      </div>
    </aside>

    <!-- Checkout Barcode Scanner -->
    <div v-if="showBarcodeScanner" class="scanner-overlay">
      <div class="scanner-modal">
        <div class="scanner-header">
          <div>
            <p class="eyebrow">PRODUCT SCANNING</p>
            <h2>Scan product</h2>
          </div>
          <button type="button" @click="closeBarcodeScanner" aria-label="Close scanner">
            <i class="ri-close-line"></i>
          </button>
        </div>

        <p class="scanner-description">
          Point the rear camera at the product barcode. The product will be added to your order automatically.
        </p>

        <div id="checkout-barcode-reader"></div>

        <p v-if="barcodeScannerError" class="scanner-error">{{ barcodeScannerError }}</p>

        <button class="scanner-cancel" type="button" @click="closeBarcodeScanner">
          Cancel scanning
        </button>
      </div>
    </div>

    <!-- Receipt -->
    <div v-if="showReceipt" class="receipt-overlay">
      <div class="receipt-modal">
        <div class="receipt-brand">
          <img
            v-if="settings.receipt_show_logo && settings.logo_url"
            :src="settings.logo_url"
            class="receipt-logo"
            alt="Business logo"
          />
          <h2>{{ settings.company_name }}</h2>
          <p v-if="settings.receipt_header" class="receipt-heading">{{ settings.receipt_header }}</p>
        </div>

        <div class="receipt-divider"></div>

        <div class="receipt-meta">
          <div><span>Receipt</span><strong>{{ receipt.reference }}</strong></div>
          <div v-if="receipt.customer_name"><span>Customer</span><strong>{{ receipt.customer_name }}</strong></div>
          <div><span>Date</span><strong>{{ new Date().toLocaleString() }}</strong></div>
          <div>
            <span>{{ receipt.customer_order_status === 'accepted' ? 'Order status' : 'Method' }}</span>
            <strong>{{ receipt.customer_order_status === 'accepted' ? 'ACCEPTED - UNPAID' : receipt.payment_method }}</strong>
          </div>
        </div>

        <div class="receipt-divider"></div>

        <div class="receipt-lines">
          <div v-for="(item, i) in receipt.items" :key="i">
            <strong>{{ item.menu_item?.name }}</strong>
            <span>{{ item.quantity }} × {{ item.price }}</span>
            <b>KSh {{ (item.quantity * item.price).toLocaleString('en-KE') }}</b>
          </div>
        </div>

        <div class="receipt-divider"></div>

        <div class="receipt-totals">
          <div><span>Subtotal</span><strong>KSh {{ receipt.subtotal }}</strong></div>
          <div v-if="settings.show_tax"><span>{{ receipt.tax_inclusive ? "VAT included" : "VAT" }} ({{ receipt.tax_rate }}%)</span><strong>KSh {{ receipt.tax }}</strong></div>
          <div class="receipt-grand"><span>Total</span><strong>KSh {{ receipt.total }}</strong></div>
          <div v-if="receipt.payment_method === 'cash'"><span>Cash received</span><strong>KSh {{ receipt.cash_received }}</strong></div>
          <div v-if="receipt.payment_method === 'cash'"><span>Change</span><strong>KSh {{ receipt.change_amount }}</strong></div>
        </div>

        <p v-if="settings.receipt_footer" class="receipt-footer">{{ settings.receipt_footer }}</p>

        <div v-if="settings.receipt_show_business_info" class="receipt-business-info">
          <strong>{{ settings.company_name }}</strong>
          <span v-if="settings.address">{{ settings.address }}</span>
          <span v-if="settings.phone">{{ settings.phone }}</span>
        </div>

        <div v-if="receiptOrderQrImage" class="receipt-qr">
          <img :src="receiptOrderQrImage" alt="Customer ordering QR code" />
          <strong>Order again by scanning</strong>
          <small>Scan to view our menu and place an order.</small>
        </div>

        <div class="receipt-actions">
          <button @click="showReceipt = false">Close</button>
          <button @click="printReceipt">Print receipt</button>
        </div>
      </div>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useSettings } from '../../composables/useSettings'
import { Html5Qrcode } from 'html5-qrcode'
import bwipjs from 'bwip-js'
import { useRoute, useRouter } from 'vue-router'

const { showAlert } = useAlert()
const { settings } = useSettings()
const route = useRoute()
const router = useRouter()

const categories = ref<any[]>([])
const selectedCategory = ref('All')
const searchQuery = ref('')
const barcodeInput = ref<HTMLInputElement | null>(null)
const products = ref<any[]>([])
const fetching = ref(true)
const cart = ref<any[]>([])
const cashReceived = ref<number | null>(null)
const mpesaNumber = ref('')
const paymentMethod = ref<'cash' | 'mpesa'>('cash')
const loading = ref(false)
const holding = ref(false)
const showReceipt = ref(false)
const receipt = ref<any>({})
const customerOrder = ref<any | null>(null)
const orderQrToken = ref('')

const receiptOrderQrImage = computed(() => {
  if (!orderQrToken.value) return ''

  const url = `${window.location.origin}/order/${orderQrToken.value}`

  try {
    const svg = bwipjs.toSVG({
      bcid: 'qrcode',
      text: url,
      scale: 3,
      padding: 2
    })

    return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`
  } catch (error) {
    console.error('Ordering QR generation failed:', error)
    return ''
  }
})

const loadOrderQrToken = async () => {
  try {
    const res = await api.get('/settings/order-token')
    orderQrToken.value = res.data.token || ''
  } catch (error) {
    console.error('Could not load customer ordering QR token:', error)
  }
}

const tables = ref<any[]>([])
const tableNumber = ref('Takeaway')
const tableDropdownOpen = ref(false)

const showBarcodeScanner = ref(false)
const barcodeScannerError = ref('')
let checkoutScanner: Html5Qrcode | null = null
let barcodeScanLocked = false

const fetchData = async () => {
  fetching.value = true
  try {
    const [pRes, cRes, tRes] = await Promise.all([
      api.get('/menu-items'),
      api.get('/categories'),
      api.get('/tables')
    ])
    products.value = pRes.data
    categories.value = cRes.data
    tables.value = tRes.data
  } catch (err) { showAlert('Failed to load data.', 'danger') }
  finally { fetching.value = false }
}

const loadAcceptedCustomerOrder = async () => {
  const orderId = route.query.customerOrderId
  if (!orderId) return

  try {
    const response = await api.get(
      `/customer-orders/${encodeURIComponent(String(orderId))}`
    )

    const order = response.data
    customerOrder.value = order

    cart.value = (order.items || []).map((item: any) => ({
      ...(item.menu_item || {}),
      id: item.menu_item_id,
      name: item.menu_item?.name || 'Product',
      price: Number(item.price),
      qty: Number(item.quantity),
      image_path: item.menu_item?.image_path || null,
      image_url: item.menu_item?.image_url || null
    }))

    paymentMethod.value = 'cash'
    cashReceived.value = null
    mpesaNumber.value = ''
    showReceipt.value = false
  } catch (error: any) {
    showAlert(
      error.response?.data?.message || 'Could not load the accepted customer order.',
      'danger'
    )
  }
}

onMounted(async () => {
  loadOrderQrToken()

  if (route.query.customerOrderId) {
    cart.value = []
    localStorage.removeItem('webtic_cart')
  } else {
    const savedCart = localStorage.getItem('webtic_cart')
    if (savedCart) {
      try { cart.value = JSON.parse(savedCart) }
      catch (e) { cart.value = [] }
    }
  }

  await fetchData()

  if (route.query.customerOrderId) {
    await loadAcceptedCustomerOrder()
  }

  await nextTick()
  if (!route.query.customerOrderId) {
    barcodeInput.value?.focus()
  }
})

watch(cart, (newVal) => { localStorage.setItem('webtic_cart', JSON.stringify(newVal)) }, { deep: true })

const getAvailableStock = (product: any) => {
  if (product.is_available === false) return 0;
  const inCart = cart.value.find(item => item.id === product.id)
  const cartQty = inCart ? inCart.qty : 0
  return Math.max(0, (product.quantity || 0) - cartQty)
}

const filteredProducts = computed(() => {
  return products.value.filter(p => {
    const matchCat = selectedCategory.value === 'All' || p.category?.name === selectedCategory.value
    const query = searchQuery.value.trim().toLowerCase()
    const matchSearch = p.name.toLowerCase().includes(query) ||
      String(p.barcode || '').toLowerCase().includes(query)
    return matchCat && matchSearch
  })
})

const subtotal = computed(() => customerOrder.value
  ? Number(customerOrder.value.subtotal)
  : cart.value.reduce((sum, item) => sum + (item.price * item.qty), 0))
const tax = computed(() => {
  if (customerOrder.value) return Number(customerOrder.value.tax)

  const rate = Number(settings.tax_rate) || 0
  const base = subtotal.value

  if (settings.tax_inclusive) {
    return rate > 0 ? Number((base * rate / (100 + rate)).toFixed(2)) : 0
  }

  return Number((base * rate / 100).toFixed(2))
})

const total = computed(() => customerOrder.value
  ? Number(customerOrder.value.total)
  : settings.tax_inclusive
    ? subtotal.value
    : subtotal.value + tax.value
)

const changeDue = computed(() => {
  if (paymentMethod.value !== 'cash' || cashReceived.value === null) return 0
  return Math.max(0, Number(cashReceived.value) - total.value)
})

const canCheckout = computed(() => {
  if (cart.value.length === 0) return false
  if (paymentMethod.value === 'cash') return cashReceived.value !== null && cashReceived.value >= total.value
  if (paymentMethod.value === 'mpesa') return mpesaNumber.value.length >= 10
  return false
})

const addToCart = (product: any) => {
  if (customerOrder.value) return
  if (getAvailableStock(product) <= 0) { showAlert(`Out of stock for ${product.name}`, 'danger'); return }
  const existing = cart.value.find(item => item.id === product.id)
  if (existing) { existing.qty++; showAlert(`Added another ${product.name}`, 'success') }
  else { cart.value.push({ ...product, qty: 1 }); showAlert(`${product.name} added`, 'success') }
}


const handleBarcodeEnter = () => {
  const scannedCode = searchQuery.value.trim().toLowerCase()
  if (!scannedCode) return

  const product = products.value.find(
    item => String(item.barcode || '').trim().toLowerCase() === scannedCode
  )

  if (!product) {
    showAlert(`No product found for barcode: ${searchQuery.value.trim()}`, 'danger')
    searchQuery.value = ''
    barcodeInput.value?.focus()
    return
  }

  addToCart(product)
  searchQuery.value = ''
  barcodeInput.value?.focus()
}

const updateQty = (item: any, amount: number) => {
  if (customerOrder.value) return
  if (amount > 0 && getAvailableStock(item) <= 0) { showAlert(`No more stock available for ${item.name}`, 'danger'); return }
  item.qty += amount; if (item.qty <= 0) removeFromCart(cart.value.indexOf(item))
}

const removeFromCart = (index: number) => {
  if (customerOrder.value) return
  cart.value.splice(index, 1)
}
const clearCart = () => {
  cart.value = []
  customerOrder.value = null
  cashReceived.value = null
  mpesaNumber.value = ''
  localStorage.removeItem('webtic_cart')
}

const closeBarcodeScanner = async () => {
  showBarcodeScanner.value = false
  barcodeScanLocked = false

  if (checkoutScanner) {
    try {
      if (checkoutScanner.isScanning) {
        await checkoutScanner.stop()
      }
      await checkoutScanner.clear()
    } catch (error) {
      console.warn('Barcode scanner cleanup:', error)
    } finally {
      checkoutScanner = null
    }
  }
}

const handleScannedBarcode = async (decodedText: string) => {
  if (barcodeScanLocked) return
  barcodeScanLocked = true

  const scannedCode = decodedText.trim().toLowerCase()
  const product = products.value.find(
    item => String(item.barcode || '').trim().toLowerCase() === scannedCode
  )

  if (!product) {
    showAlert(`No product found for barcode: ${decodedText}`, 'danger')
    await closeBarcodeScanner()
    return
  }

  addToCart(product)
  await closeBarcodeScanner()
}

const openBarcodeScanner = async () => {
  barcodeScannerError.value = ''
  barcodeScanLocked = false
  showBarcodeScanner.value = true

  await nextTick()

  try {
    checkoutScanner = new Html5Qrcode('checkout-barcode-reader')

    await checkoutScanner.start(
      { facingMode: 'environment' },
      {
        fps: 10,
        qrbox: { width: 280, height: 140 },
        aspectRatio: 1.5
      },
      async (decodedText) => {
        await handleScannedBarcode(decodedText)
      },
      () => {}
    )
  } catch (error: any) {
    barcodeScannerError.value =
      error?.message || 'Unable to open the camera. Allow camera access and try again.'

    if (checkoutScanner) {
      try { await checkoutScanner.clear() } catch {}
      checkoutScanner = null
    }
  }
}

const holdOrder = async () => {
  if (cart.value.length === 0) return
  holding.value = true
  try {
    await api.post('/orders', {
      items: cart.value.map(i => ({ menu_item_id: i.id, quantity: i.qty, price: i.price })),
      table_number: tableNumber.value,
      status: 'held',
    })
    showAlert('Order held successfully. You can resume it from the Held Orders page.', 'success')
    clearCart()
    fetchData()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to hold order', 'danger')
  } finally { holding.value = false }
}

const checkout = async () => {
  if (!canCheckout.value || loading.value) return

  loading.value = true

  try {
    if (customerOrder.value) {
      const orderId = customerOrder.value.id

      const response = await api.post(
        `/customer-orders/${encodeURIComponent(String(orderId))}/checkout`,
        {
          payment_method: paymentMethod.value,
          cash_received: paymentMethod.value === 'cash' ? cashReceived.value : null,
          mpesa_number: paymentMethod.value === 'mpesa' ? mpesaNumber.value : null
        }
      )

      const completedOrder = response.data.order

      if (
        paymentMethod.value === 'mpesa' &&
        !completedOrder.paid_at
      ) {
        showAlert(
          'M-Pesa checkout submitted. Payment must be verified by an administrator before a receipt is issued.',
          'success'
        )

        clearCart()
        await router.replace({ name: 'new-order' })
        await fetchData()
        return
      }

      receipt.value = {
        ...completedOrder,
        items: completedOrder.items || []
      }

      showReceipt.value = true
      clearCart()
      await router.replace({ name: 'new-order' })
      await fetchData()
      return
    }

    // Existing normal POS checkout remains unchanged.
    const res = await api.post('/orders', {
      items: cart.value.map(i => ({ menu_item_id: i.id, quantity: i.qty, price: i.price })),
      payment_method: paymentMethod.value,
      cash_received: paymentMethod.value === 'cash' ? cashReceived.value : null,
      mpesa_number: paymentMethod.value === 'mpesa' ? mpesaNumber.value : null,
      table_number: tableNumber.value,
      status: 'completed',
    })

    receipt.value = res.data
    showReceipt.value = true
    clearCart()
    fetchData()
  } catch (err: any) {
    showAlert(
      err.response?.data?.message || 'Failed to process order. Check your connection.',
      'danger'
    )
  } finally {
    loading.value = false
  }
}

const printReceipt = () => window.print()

onUnmounted(() => {
  void closeBarcodeScanner()
})
</script>

<style scoped>
.pos-page {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 390px;
  height: 100dvh;
  min-height: 0;
  overflow: hidden;
  background: #f7f9f9;
  color: #27343a;
}

.menu-area {
  display: flex;
  min-width: 0;
  min-height: 0;
  flex-direction: column;
}

.menu-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  padding: 24px 28px 18px;
  background: #fff;
  border-bottom: 1px solid #e7ebec;
}

.eyebrow {
  margin: 0 0 5px;
  color: #8a969a;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1px;
}

.menu-header h1,
.order-header h2 {
  margin: 0;
  color: #263238;
  font-size: 22px;
  font-weight: 650;
  letter-spacing: -.5px;
}

.subheading {
  margin: 5px 0 0;
  color: #899499;
  font-size: 12px;
}

.order-count {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #637177;
  font-size: 12px;
}

.order-count i {
  color: #078da2;
  font-size: 17px;
}

.menu-tools {
  padding: 16px 28px 12px;
  background: #fff;
  border-bottom: 1px solid #e7ebec;
}

.search-box {
  display: flex;
  align-items: center;
  gap: 10px;
  max-width: 540px;
  height: 41px;
  padding: 0 12px;
  border: 1px solid #e0e6e7;
  border-radius: 5px;
  background: #fafcfc;
}

.search-box > i {
  color: #849196;
  font-size: 17px;
}

.search-box input {
  flex: 1;
  min-width: 0;
  height: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: #344148;
  font-size: 13px;
}

.search-box button {
  border: 0;
  background: transparent;
  color: #899499;
}

.scan-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 41px;
  margin-top: 10px;
  padding: 0 15px;
  border: 1px solid #078da2;
  border-radius: 4px;
  background: #edf8f9;
  color: #087f91;
  font-size: 12px;
  font-weight: 650;
}

.scan-button i {
  font-size: 17px;
}

.scanner-overlay {
  position: fixed;
  z-index: 2100;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow-y: auto;
  padding: 18px;
  background: rgba(20, 32, 37, .72);
}

.scanner-modal {
  width: 100%;
  max-width: 480px;
  padding: 20px;
  background: #fff;
  color: #27343a;
}

.scanner-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.scanner-header h2 {
  margin: 0;
  font-size: 19px;
  font-weight: 650;
}

.scanner-header button {
  width: 34px;
  height: 34px;
  border: 0;
  background: #f1f5f5;
  color: #536168;
  font-size: 20px;
}

.scanner-description {
  margin: 14px 0;
  color: #7c898e;
  font-size: 12px;
  line-height: 1.6;
}

#checkout-barcode-reader {
  width: 100%;
  overflow: hidden;
}

#checkout-barcode-reader video {
  max-width: 100%;
}

.scanner-error {
  margin: 12px 0;
  color: #b64e49;
  font-size: 12px;
}

.scanner-cancel {
  width: 100%;
  min-height: 40px;
  margin-top: 15px;
  border: 1px solid #dfe6e7;
  background: #fff;
  color: #536168;
  font-size: 12px;
  font-weight: 600;
}

.category-list {
  display: flex;
  gap: 8px;
  overflow-x: auto;
  padding-top: 14px;
  scrollbar-width: none;
}

.category-list::-webkit-scrollbar {
  display: none;
}

.category-list button {
  flex-shrink: 0;
  padding: 7px 13px;
  border: 1px solid #e1e7e8;
  border-radius: 4px;
  background: #fff;
  color: #68767c;
  font-size: 11px;
  font-weight: 550;
  white-space: nowrap;
}

.category-list button.active {
  border-color: #078da2;
  background: #078da2;
  color: #fff;
}

.products-scroll {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  padding: 22px 28px 35px;
}

.products-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(155px, 1fr));
  gap: 13px;
}

.product-item {
  position: relative;
  display: flex;
  min-width: 0;
  flex-direction: column;
  align-items: stretch;
  padding: 0;
  overflow: hidden;
  border: 1px solid #e4e9e9;
  border-radius: 5px;
  background: #fff;
  color: inherit;
  text-align: left;
  transition: border-color .15s, background .15s;
}

/* Animated border matching the dashboard cash register */
.product-item {
  isolation: isolate;
}

.product-edge-animation {
  position: absolute;
  z-index: 2;
  inset: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
  pointer-events: none;
}

.product-edge-track,
.product-edge-segment {
  fill: none;
  vector-effect: non-scaling-stroke;
}

.product-edge-track {
  stroke: rgba(8, 145, 168, 0.13);
  stroke-width: 1.2;
}

.product-edge-segment {
  stroke: #0891a8;
  stroke-width: 2;
  stroke-linecap: round;
  stroke-dasharray: 0.22 0.78;
  filter: drop-shadow(0 0 3px rgba(8, 145, 168, 0.45));
  animation: product-edge-flow 3s linear infinite;
}

@keyframes product-edge-flow {
  to {
    stroke-dashoffset: -1;
  }
}

@media (prefers-reduced-motion: reduce) {
  .product-edge-segment {
    animation: none;
  }
}

.product-item:hover:not(:disabled) {
  border-color: #71bdc6;
  background: #fcfefe;
}

.product-item:focus-visible {
  outline: 2px solid #078da2;
  outline-offset: 2px;
}

.product-item.unavailable {
  opacity: .55;
  cursor: not-allowed;
}

.product-image {
  display: flex;
  height: 112px;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  padding: 8px;
  background: #fff;
  color: #91a1a5;
}

.product-image img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: contain;
  object-position: center;
  transform: scale(1.04);
}

.product-image i {
  font-size: 31px;
}

.product-info {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 4px;
  padding: 11px 12px 7px;
}

.product-name {
  overflow: hidden;
  color: #35434a;
  font-size: 13px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.product-category {
  overflow: hidden;
  color: #99a3a7;
  font-size: 10px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.product-info strong {
  margin-top: 5px;
  color: #078da2;
  font-size: 14px;
  font-weight: 650;
}

.stock-label {
  padding: 0 12px 11px;
  color: #6c9b7d;
  font-size: 10px;
}

.stock-label.stock-empty {
  color: #bf6862;
}

.add-product {
  position: absolute;
  right: 10px;
  bottom: 10px;
  display: flex;
  width: 25px;
  height: 25px;
  align-items: center;
  justify-content: center;
  border-radius: 4px;
  background: #eaf6f7;
  color: #078da2;
  font-size: 17px;
}

.product-item:disabled .add-product {
  display: none;
}

.loading-products,
.empty-products {
  display: flex;
  min-height: 260px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  color: #8b979b;
  font-size: 12px;
}

.empty-products > i {
  font-size: 30px;
}

.empty-products h3 {
  margin: 0;
  color: #45545a;
  font-size: 15px;
}

.empty-products p {
  margin: 0;
}

.order-panel {
  display: flex;
  min-width: 0;
  min-height: 0;
  flex-direction: column;
  border-left: 1px solid #e1e7e8;
  background: #fff;
}

.order-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 22px 19px 17px;
  border-bottom: 1px solid #e8eded;
}

.order-header h2 {
  font-size: 18px;
}

.clear-button {
  padding: 6px 8px;
  border: 0;
  background: transparent;
  color: #bd6862;
  font-size: 11px;
}

.clear-button:disabled {
  color: #b5bec1;
  cursor: not-allowed;
}

.order-items {
  flex: 1;
  min-height: 100px;
  overflow-y: auto;
  padding: 8px 18px;
}

.empty-cart {
  display: flex;
  height: 100%;
  min-height: 190px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
}

.empty-cart > i {
  margin-bottom: 12px;
  color: #b6c4c7;
  font-size: 34px;
}

.empty-cart h3 {
  margin: 0 0 6px;
  color: #536168;
  font-size: 14px;
  font-weight: 600;
}

.empty-cart p {
  max-width: 200px;
  margin: 0;
  color: #9aa5a9;
  font-size: 11px;
}

.cart-list {
  display: flex;
  flex-direction: column;
}

.cart-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 14px 0;
  border-bottom: 1px solid #edf0f0;
}

.cart-item-image {
  display: flex;
  width: 42px;
  height: 42px;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  border-radius: 4px;
  background: #fff;
  color: #8a9a9e;
}

.cart-item-image img {
  width: 100%;
  height: 100%;
  padding: 3px;
  object-fit: contain;
  object-position: center;
}

.cart-item-image i {
  font-size: 19px;
}

.cart-item-info {
  display: flex;
  min-width: 0;
  flex: 1;
  flex-direction: column;
  gap: 5px;
}

.cart-item-info > strong {
  overflow: hidden;
  color: #36444a;
  font-size: 12px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.cart-item-info > span {
  color: #078da2;
  font-size: 11px;
}

.quantity-control {
  display: inline-flex;
  width: fit-content;
  align-items: center;
  border: 1px solid #e2e8e9;
  border-radius: 4px;
  overflow: hidden;
}

.quantity-control button {
  width: 27px;
  height: 25px;
  border: 0;
  background: #f7f9f9;
  color: #526168;
  font-size: 15px;
}

.quantity-control span {
  min-width: 27px;
  color: #35434a;
  text-align: center;
  font-size: 11px;
  font-weight: 600;
}

.cart-item-total {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 10px;
}

.cart-item-total strong {
  color: #35434a;
  font-size: 11px;
  white-space: nowrap;
}

.cart-item-total button {
  border: 0;
  background: transparent;
  color: #b77b76;
  font-size: 14px;
}

.checkout-area {
  padding: 15px 18px 18px;
  border-top: 1px solid #e7ecec;
  background: #fbfcfc;
}

.table-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-bottom: 13px;
}

.table-field label,
.payment-input label {
  color: #758287;
  font-size: 11px;
  font-weight: 600;
}

.table-select {
  position: relative;
  width: 100%;
}

.table-select-trigger {
  display: flex;
  width: 100%;
  height: 40px;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 0 12px;
  border: 1px solid #dfe6e7;
  border-radius: 5px;
  background: #fff;
  color: #35434a;
  font-size: 12px;
  font-weight: 550;
  text-align: left;
  cursor: pointer;
  transition: border-color .15s, box-shadow .15s;
}

.table-select-trigger:hover,
.table-select.open .table-select-trigger {
  border-color: #078da2;
}

.table-select-trigger i {
  color: #078da2;
  font-size: 18px;
}

.table-select-menu {
  position: absolute;
  z-index: 100;
  right: 0;
  bottom: calc(100% + 6px);
  left: 0;
  max-height: 230px;
  overflow-y: auto;
  padding: 5px;
  border: 1px solid #e0e7e8;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 8px 24px rgba(30, 48, 54, .14);
}

.table-option {
  display: flex;
  width: 100%;
  min-height: 38px;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  border: 0;
  border-radius: 4px;
  background: transparent;
  color: #46545a;
  font-size: 12px;
  text-align: left;
  cursor: pointer;
}

.table-option:hover {
  background: #f2f8f8;
}

.table-option.active {
  background: #edf8f9;
  color: #087f91;
  font-weight: 650;
}

.table-option small {
  margin-left: auto;
  color: #899499;
  font-size: 10px;
  font-weight: 400;
}

.table-option > i {
  margin-left: auto;
  color: #078da2;
  font-size: 15px;
}

.no-tables {
  margin: 0;
  padding: 12px 10px;
  color: #899499;
  font-size: 11px;
}

.totals {
  display: flex;
  flex-direction: column;
  gap: 9px;
  padding: 12px 0;
  border-top: 1px solid #e7ecec;
  border-bottom: 1px solid #e7ecec;
}

.totals > div {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  color: #7c888d;
  font-size: 11px;
}

.totals strong {
  color: #435158;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.totals .grand-total {
  align-items: center;
  margin-top: 4px;
  color: #35434a;
  font-size: 13px;
  font-weight: 650;
}

.totals .grand-total strong {
  color: #078da2;
  font-size: 20px;
  font-weight: 700;
}

.payment-heading {
  margin: 14px 0 8px;
  color: #758287;
  font-size: 11px;
  font-weight: 600;
}

.payment-methods {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

.payment-methods button {
  display: flex;
  height: 38px;
  align-items: center;
  justify-content: center;
  gap: 7px;
  border: 1px solid #dfe6e7;
  border-radius: 4px;
  background: #fff;
  color: #68767c;
  font-size: 12px;
  font-weight: 550;
}

.payment-methods button i {
  font-size: 16px;
}

.payment-methods button.selected {
  border-color: #078da2;
  background: #edf8f9;
  color: #087f91;
}

.payment-input {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-top: 12px;
}

.input-with-prefix {
  display: flex;
  height: 39px;
  align-items: center;
  gap: 9px;
  padding: 0 10px;
  border: 1px solid #dfe6e7;
  border-radius: 4px;
  background: #fff;
}

.input-with-prefix span,
.input-with-prefix i {
  color: #879398;
  font-size: 12px;
  font-weight: 600;
}

.input-with-prefix input {
  width: 100%;
  min-width: 0;
  height: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: #35434a;
  font-size: 13px;
}

.payment-feedback {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  padding: 9px 10px;
  border-radius: 4px;
  font-size: 11px;
}

.payment-feedback strong {
  font-size: 12px;
}

.payment-sufficient {
  background: #edf7f0;
  color: #39805a;
}

.payment-short {
  background: #fbefee;
  color: #b65e57;
}

.checkout-actions {
  display: grid;
  grid-template-columns: 105px minmax(0, 1fr);
  gap: 8px;
  margin-top: 15px;
}

.checkout-actions button {
  display: flex;
  min-height: 42px;
  align-items: center;
  justify-content: center;
  gap: 7px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
}

.hold-button {
  border: 1px solid #d8e1e2;
  background: #fff;
  color: #526168;
}

.pay-button {
  position: relative;
  min-height: 46px !important;
  overflow: hidden;
  border: 1px solid #078da2;
  border-radius: 7px !important;
  background: #078da2;
  color: #fff;
  transition: transform .2s ease, background .2s ease,
              box-shadow .2s ease;
}

.pay-button:hover:not(:disabled) {
  transform: translateY(-2px);
  background: #087c8e;
  box-shadow: 0 7px 18px rgba(7, 141, 162, .2);
}

.pay-button:active:not(:disabled) {
  transform: scale(.97);
}

.pay-button-content {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
}

.pay-spinner {
  display: block;
  width: 20px;
  height: 20px;
  border: 3px solid rgba(255,255,255,.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: pay-spin .7s linear infinite;
}

.pay-button.is-loading {
  background: #087c8e;
  cursor: wait;
}

.pay-button.is-success {
  border-color: #16a34a;
  background: #16a34a;
}

.pay-success-icon {
  font-size: 23px;
  animation: pay-success .3s ease both;
}

@keyframes pay-spin {
  to { transform: rotate(360deg); }
}

@keyframes pay-success {
  from { opacity: 0; transform: scale(.5); }
  to { opacity: 1; transform: scale(1); }
}

@media (prefers-reduced-motion: reduce) {
  .pay-button,
  .pay-success-icon {
    animation: none;
    transition: none;
  }

  .pay-spinner {
    animation: none;
  }
}

.checkout-actions button:disabled {
  opacity: .45;
  cursor: not-allowed;
}

/* Receipt */
.receipt-overlay {
  position: fixed;
  z-index: 2000;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow-y: auto;
  padding: 18px;
  background: rgba(25, 37, 42, .62);
}

.receipt-modal {
  width: 100%;
  max-width: 390px;
  padding: 25px;
  border-radius: 6px;
  background: #fff;
  color: #28363b;
  font-family: 'Courier New', monospace;
}

.receipt-logo {
  display: block;
  max-width: 105px;
  max-height: 75px;
  object-fit: contain;
  margin: 0 auto 10px;
}

.receipt-heading {
  margin: 8px 0 0;
  font-size: 11px;
}

.receipt-business-info {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  margin-top: 18px;
  text-align: center;
  font-size: 10px;
  color: #536168;
}

.receipt-qr {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 5px;
  margin-top: 14px;
  text-align: center;
}

.receipt-qr img {
  width: 105px;
  height: 105px;
  object-fit: contain;
}

.receipt-qr small {
  font-size: 9px;
  color: #77858a;
}

.receipt-brand {
  text-align: center;
}

.receipt-brand h2 {
  margin: 0 0 7px;
  font-size: 18px;
  font-weight: 700;
}

.receipt-brand p {
  margin: 2px 0;
  color: #77858a;
  font-size: 11px;
}

.receipt-divider {
  margin: 16px 0;
  border-top: 1px dashed #bdc7ca;
}

.receipt-meta,
.receipt-totals {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.receipt-meta > div,
.receipt-totals > div {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  font-size: 11px;
}

.receipt-meta span,
.receipt-totals span {
  color: #7d898d;
}

.receipt-meta strong,
.receipt-totals strong {
  text-align: right;
}

.receipt-lines {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.receipt-lines > div {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 5px 10px;
  font-size: 11px;
}

.receipt-lines > div strong {
  grid-column: 1 / -1;
}

.receipt-lines > div span {
  color: #7d898d;
}

.receipt-lines > div b {
  text-align: right;
}

.receipt-totals .receipt-grand {
  margin-top: 5px;
  padding-top: 10px;
  border-top: 1px solid #e4e9e9;
  font-size: 15px;
  font-weight: 700;
}

.receipt-footer {
  margin: 18px 0 0;
  color: #7d898d;
  text-align: center;
  font-size: 11px;
}

.receipt-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 9px;
  margin-top: 22px;
  font-family: inherit;
}

.receipt-actions button {
  min-height: 38px;
  border: 1px solid #dce4e5;
  border-radius: 4px;
  background: #fff;
  color: #536168;
  font-size: 12px;
}

.receipt-actions button:last-child {
  border-color: #078da2;
  background: #078da2;
  color: #fff;
}

@media (max-width: 991px) {
  .pos-page {
    display: flex;
    height: auto;
    min-height: 100dvh;
    flex-direction: column;
    overflow: visible;
  }

  .menu-area {
    min-height: 55vh;
  }

  .products-scroll {
    overflow: visible;
  }

  .order-panel {
    min-height: 570px;
    border-top: 2px solid #078da2;
    border-left: 0;
  }

  .order-items {
    max-height: 320px;
    min-height: 160px;
  }
}

@media (max-width: 600px) {
  .menu-header {
    padding: 18px 15px 14px;
  }

  .menu-tools {
    padding: 13px 15px 10px;
  }

  .products-scroll {
    padding: 16px 14px 25px;
  }

  .products-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }

  .product-image {
    height: 100px;
  }

  .product-info {
    padding-right: 9px;
    padding-left: 9px;
  }

  .product-name {
    font-size: 12px;
  }

  .product-info strong {
    font-size: 13px;
  }

  .stock-label {
    padding-left: 9px;
    font-size: 9px;
  }

  .order-header {
    padding: 17px 14px;
  }

  .order-items {
    padding-right: 14px;
    padding-left: 14px;
  }

  .checkout-area {
    padding: 14px;
  }

  .receipt-modal {
    padding: 20px;
  }
}

@media print {
  body * {
    visibility: hidden !important;
  }

  .receipt-modal,
  .receipt-modal * {
    visibility: visible !important;
  }

  .receipt-overlay {
    position: absolute;
    inset: 0;
    padding: 0;
    background: #fff;
  }

  .receipt-modal {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    max-width: none;
    padding: 10px;
    box-shadow: none;
  }

  .receipt-actions {
    display: none !important;
  }
}
</style>
