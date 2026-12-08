<template>
  <div class="container-fluid p-0 min-vh-100 d-flex flex-column flex-lg-row overflow-hidden bg-light" style="height: 100dvh;">
    
    <!-- RIGHT SIDE: Menu Grid -->
    <div class="flex-grow-1 d-flex flex-column order-1 order-lg-2 h-100" style="min-width: 0;">
      <div class="p-3 p-md-4 bg-white border-bottom">
        <div class="input-group shadow-sm rounded-3 overflow-hidden mb-2 mb-md-3">
          <span class="input-group-text bg-light border-0"><i class="ri-search-line text-secondary"></i></span>
          <input type="text" class="form-control bg-light border-0 ps-0" placeholder="Search menu items..." v-model="searchQuery" />
        </div>
        <div class="d-flex gap-2 overflow-auto pb-1">
          <button class="btn btn-sm rounded-pill px-3 px-md-4 py-1 fw-medium" :class="selectedCategory === 'All' ? 'btn-dark' : 'btn-light border text-secondary'" @click="selectedCategory = 'All'">All</button>
          <button v-for="cat in categories" :key="cat.id" class="btn btn-sm rounded-pill px-3 px-md-4 py-1 fw-medium" :class="selectedCategory === cat.name ? 'btn-dark' : 'btn-light border text-secondary'" @click="selectedCategory = cat.name">{{ cat.name }}</button>
        </div>
      </div>

      <div class="flex-grow-1 overflow-auto p-3 p-md-4 pb-5">
        <div v-if="fetching" class="text-center py-5"><div class="spinner-border text-primary"></div></div>
        <div v-else class="row g-3 g-md-4 pt-4">
          <div v-for="product in filteredProducts" :key="product.id" class="col-6 col-md-4 col-xl-3">
            <div class="card border-0 shadow-sm h-100 product-card position-relative mt-4" @click="addToCart(product)" style="cursor: pointer; border-radius: 0.75rem;" :class="{ 'opacity-50': getAvailableStock(product) === 0 }">
              <div class="position-absolute top-0 start-50 translate-middle bg-white rounded-circle shadow-sm d-flex align-items-center justify-content-center overflow-hidden" style="width: 80px; height: 80px; border: 3px solid #fff; z-index: 2;">
                <img v-if="product.image_path" :src="`http://127.0.0.1:8000/storage/${product.image_path}`" class="w-100 h-100" style="object-fit: cover;" />
                <div v-else class="w-100 h-100 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center">
                  <i :class="product.icon" class="fs-2"></i>
                </div>
              </div>
              <div v-if="getAvailableStock(product) === 0" class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(255,255,255,0.8); z-index: 3; border-radius: 0.75rem;">
                <span class="badge bg-danger px-2 px-md-3 py-1 py-md-2 fs-6 shadow-sm">OUT OF STOCK</span>
              </div>
              <span v-else class="position-absolute top-0 end-0 m-2 badge rounded-pill bg-success bg-opacity-10 text-success" style="font-size: 0.7rem; z-index: 3;">{{ getAvailableStock(product) }} left</span>
              <div class="card-body pt-5 mt-3 p-2 p-md-3 text-center d-flex flex-column align-items-center justify-content-end">
                <h6 class="fw-bold mb-1 text-dark text-truncate w-100" style="font-size: 0.9rem;">{{ product.name }}</h6>
                <p class="text-primary fw-bold mb-2" style="font-size: 0.9rem;">KSh {{ product.price }}</p>
                <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">{{ product.category?.name }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- LEFT SIDE: Cart -->
    <div class="bg-white border-top border-lg-end d-flex flex-column order-2 order-lg-1 shadow-sm flex-shrink-0" style="width: 100%; max-width: 420px; height: 50vh;" id="cart-panel">
      <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
        <h5 class="fw-bold mb-0"><i class="ri-shopping-cart-2-line me-2 text-primary"></i>Current Order</h5>
        <span class="badge bg-primary rounded-pill">{{ cart.length }} items</span>
      </div>

      <div class="flex-grow-1 overflow-auto p-2 p-md-3">
        <div v-if="cart.length === 0" class="h-100 d-flex flex-column align-items-center justify-content-center text-center">
          <i class="ri-shopping-basket-2-line text-secondary opacity-25 mb-2" style="font-size: 4rem;"></i>
          <h6 class="fw-bold text-dark">Cart is empty</h6>
          <p class="text-secondary small mb-0">Select items from the menu.</p>
        </div>
        <div v-else class="d-flex flex-column gap-2">
          <div v-for="(item, index) in cart" :key="index" class="card border-0 shadow-sm p-2" style="border-radius: 0.5rem; border-left: 4px solid #06b6d4 !important;">
            <div class="d-flex justify-content-between align-items-center">
              <div class="d-flex align-items-center gap-2">
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center overflow-hidden" style="width: 36px; height: 36px;">
                  <img v-if="item.image_path" :src="`http://127.0.0.1:8000/storage/${item.image_path}`" class="w-100 h-100" style="object-fit: cover;" />
                  <i v-else :class="item.icon" class="fs-6"></i>
                </div>
                <div>
                  <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.85rem;">{{ item.name }}</h6>
                  <small class="text-primary fw-semibold" style="font-size: 0.75rem;">KSh {{ item.price }}</small>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <div class="input-group input-group-sm border rounded-3 overflow-hidden" style="width: 80px;">
                  <button class="btn btn-light border-0 px-1" @click="updateQty(item, -1)">-</button>
                  <input type="text" class="form-control border-0 text-center bg-white p-0 fw-bold" style="font-size: 0.8rem;" :value="item.qty" readonly />
                  <button class="btn btn-light border-0 px-1" @click="updateQty(item, 1)">+</button>
                </div>
                <button class="btn btn-sm btn-link text-danger text-decoration-none p-0" @click="removeFromCart(index)"><i class="ri-delete-bin-line"></i></button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="p-3 bg-light border-top mt-auto">
        <div class="d-flex justify-content-between mb-1"><span class="text-secondary small">Subtotal</span><span class="fw-semibold text-dark small">KSh {{ subtotal }}</span></div>
        <div v-if="settings.show_tax" class="d-flex justify-content-between mb-1"><span class="text-secondary small">Tax ({{ settings.tax_rate }}%)</span><span class="fw-semibold text-dark small">KSh {{ tax }}</span></div>
        <hr class="my-2" />
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="fw-bold mb-0 text-dark">Total</h6>
          <h5 class="fw-bold mb-0 text-primary">KSh {{ total }}</h5>
        </div>

        <div class="mb-2">
          <div class="input-group shadow-sm rounded-3 overflow-hidden" :class="{'border border-danger': cashReceived !== null && cashReceived < total && cashReceived > 0}">
            <span class="input-group-text bg-white border-end-0 fw-bold text-secondary small">KSh</span>
            <input type="number" class="form-control border-start-0 ps-0 fw-bold fs-5" placeholder="Cash received" v-model.number="cashReceived" min="0" />
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2 p-2 rounded-3" :class="changeAmount >= 0 ? 'bg-success bg-opacity-10' : 'bg-danger bg-opacity-10'">
          <span class="fw-bold small" :class="changeAmount >= 0 ? 'text-success' : 'text-danger'">Change</span>
          <h6 class="fw-bold mb-0" :class="changeAmount >= 0 ? 'text-success' : 'text-danger'">KSh {{ changeAmount >= 0 ? changeAmount : 0 }}</h6>
        </div>
        
        <div class="d-flex gap-2">
          <button class="btn btn-outline-danger btn-sm w-25 fw-medium" @click="clearCart" :disabled="cart.length === 0">Clear</button>
          <button class="btn btn-primary w-75 fw-bold" @click="checkout" :disabled="cart.length === 0 || cashReceived === null || cashReceived < total || loading || !currentRegister">
            {{ loading ? 'Processing...' : 'Pay' }} <i class="ri-check-double-line ms-1"></i>
          </button>
        </div>
        <div v-if="!currentRegister" class="text-center mt-2">
          <small class="text-danger fw-medium">Please open a register to start selling.</small>
        </div>
      </div>
    </div>

    <!-- Register Open Modal -->
    <div v-if="showOpenRegisterModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.7);" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 text-center p-5">
          <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-4" style="width: 80px; height: 80px;">
            <i class="ri-wallet-3-line fs-1"></i>
          </div>
          <h3 class="fw-bold mb-2">Open Register</h3>
          <p class="text-secondary mb-4">Enter the starting cash float in the drawer.</p>
          
          <div class="input-group input-group-lg mb-4">
            <span class="input-group-text bg-light border-end-0 fw-bold">KSh</span>
            <input type="number" class="form-control bg-light border-start-0 fw-bold fs-4" v-model.number="openingFloat" placeholder="0" min="0" />
          </div>
          
          <button class="btn btn-primary btn-lg w-100 fw-bold" @click="openRegister" :disabled="openingFloat === null || openingFloat < 0 || openingReg">
            {{ openingReg ? 'Opening...' : 'Open Register' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Register Close Modal -->
    <div v-if="showCloseRegisterModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.7);" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 p-4">
          <div class="text-center mb-4">
            <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
              <i class="ri-close-circle-line fs-1"></i>
            </div>
            <h4 class="fw-bold mb-1">Close Register</h4>
            <p class="text-secondary small">Enter the actual cash counted in the drawer.</p>
          </div>

          <div class="bg-light rounded-3 p-3 mb-4">
            <div class="d-flex justify-content-between mb-2 small"><span class="text-secondary">Opening Float</span><span class="fw-bold">KSh {{ currentRegister?.opening_float?.toLocaleString() }}</span></div>
            <div class="d-flex justify-content-between mb-2 small"><span class="text-secondary">Expected Cash</span><span class="fw-bold">KSh {{ closeCalc.expected.toLocaleString() }}</span></div>
            <div class="d-flex justify-content-between small"><span class="text-secondary">Difference</span><span class="fw-bold" :class="closeCalc.diff >= 0 ? 'text-success' : 'text-danger'">KSh {{ closeCalc.diff.toLocaleString() }}</span></div>
          </div>

          <div class="input-group input-group-lg mb-4">
            <span class="input-group-text bg-light border-end-0 fw-bold">KSh</span>
            <input type="number" class="form-control bg-light border-start-0 fw-bold fs-4" v-model.number="closingCash" placeholder="0" min="0" />
          </div>

          <div class="d-flex gap-2">
            <button class="btn btn-light w-50 fw-medium" @click="showCloseRegisterModal = false">Cancel</button>
            <button class="btn btn-danger w-50 fw-bold" @click="closeRegister" :disabled="closingCash === null || closingCash < 0 || closingReg">
              {{ closingReg ? 'Closing...' : 'Close Register' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Receipt Modal -->
    <div v-if="showReceipt" class="modal fade show d-block" style="background: rgba(15,23,42,0.7);" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4 p-4" style="font-family: 'Courier New', monospace;">
          <div class="text-center mb-4">
            <h4 class="fw-bold mb-1">{{ settings.company_name }}</h4>
            <p class="small text-secondary mb-0">{{ settings.address }}</p>
            <p class="small text-secondary mb-0">{{ settings.phone }}</p>
            <hr class="my-3" style="border-style: dashed;" />
          </div>
          <div class="small mb-3">
            <div class="d-flex justify-content-between mb-1"><span>Receipt:</span><span>{{ receipt.reference }}</span></div>
            <div class="d-flex justify-content-between mb-1"><span>Date:</span><span>{{ new Date().toLocaleString() }}</span></div>
          </div>
          <hr class="my-3" style="border-style: dashed;" />
          <div class="mb-3">
            <div v-for="(item, i) in receipt.items" :key="i" class="mb-2">
              <div class="fw-bold small text-truncate">{{ item.menu_item?.name }}</div>
              <div class="d-flex justify-content-between small text-secondary">
                <span>{{ item.quantity }} x {{ item.price }}</span>
                <span>KSh {{ item.quantity * item.price }}</span>
              </div>
            </div>
          </div>
          <hr class="my-3" style="border-style: dashed;" />
          <div class="small">
            <div class="d-flex justify-content-between mb-1"><span>Subtotal:</span><span>KSh {{ receipt.subtotal }}</span></div>
            <div v-if="settings.show_tax" class="d-flex justify-content-between mb-1"><span>Tax:</span><span>KSh {{ receipt.tax }}</span></div>
            <div class="d-flex justify-content-between fw-bold fs-5 mt-2"><span>TOTAL:</span><span>KSh {{ receipt.total }}</span></div>
            <div class="d-flex justify-content-between mt-2"><span>Cash:</span><span>KSh {{ receipt.cash_received }}</span></div>
            <div class="d-flex justify-content-between"><span>Change:</span><span>KSh {{ receipt.change_amount }}</span></div>
          </div>
          <hr class="my-3" style="border-style: dashed;" />
          <div class="text-center small text-secondary mt-3"><p class="mb-1">{{ settings.receipt_footer }}</p></div>
          <div class="d-flex gap-2 mt-4">
            <button class="btn btn-outline-secondary w-100" @click="showReceipt = false">Close</button>
            <button class="btn btn-primary w-100 fw-bold" @click="printReceipt">Print</button>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useSettings } from '../../composables/useSettings'

const { showAlert } = useAlert()
const { settings } = useSettings()

const categories = ref<any[]>([])
const selectedCategory = ref('All')
const searchQuery = ref('')
const products = ref<any[]>([])
const fetching = ref(true)
const cart = ref<any[]>([])
const cashReceived = ref<number | null>(null)
const loading = ref(false)
const showReceipt = ref(false)
const receipt = ref<any>({})

// Register state
const currentRegister = ref<any>(null)
const showOpenRegisterModal = ref(false)
const showCloseRegisterModal = ref(false)
const openingFloat = ref<number | null>(null)
const closingCash = ref<number | null>(null)
const openingReg = ref(false)
const closingReg = ref(false)

// For close register calculation
const closeCalc = computed(() => {
  if (!currentRegister.value) return { expected: 0, diff: 0 }
  const exp = parseFloat(currentRegister.value.opening_float)
  const diff = (closingCash.value || 0) - exp
  return { expected: exp, diff }
})

const fetchData = async () => {
  fetching.value = true
  try {
    const [pRes, cRes] = await Promise.all([api.get('/menu-items'), api.get('/categories')])
    products.value = pRes.data
    categories.value = cRes.data
  } catch (err) { showAlert('Failed to load data.', 'danger') } 
  finally { fetching.value = false }
}

const fetchRegister = async () => {
  try {
    const res = await api.get('/register/current')
    currentRegister.value = res.data
    if (!currentRegister.value) {
      showOpenRegisterModal.value = true
    }
  } catch (err) {
    showOpenRegisterModal.value = true
  }
}

onMounted(async () => {
  const savedCart = localStorage.getItem('webtic_cart')
  if (savedCart) { try { cart.value = JSON.parse(savedCart) } catch (e) { cart.value = [] } }
  fetchRegister()
  fetchData()
})

watch(cart, (newVal) => { localStorage.setItem('webtic_cart', JSON.stringify(newVal)) }, { deep: true })

const openRegister = async () => {
  if (openingFloat.value === null || openingFloat.value < 0) return
  openingReg.value = true
  try {
    const res = await api.post('/register/open', { opening_float: openingFloat.value })
    currentRegister.value = res.data
    showOpenRegisterModal.value = false
    showAlert('Register opened successfully.', 'success')
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to open register.', 'danger')
  } finally { openingReg.value = false }
}

const closeRegister = async () => {
  if (!currentRegister.value || closingCash.value === null) return
  closingReg.value = true
  try {
    const res = await api.post(`/register/${currentRegister.value.id}/close`, { closing_cash: closingCash.value })
    currentRegister.value = null
    showCloseRegisterModal.value = false
    showAlert(`Register closed. Difference: KSh ${res.data.difference}`, res.data.difference === 0 ? 'success' : 'warning')
    fetchRegister()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to close register.', 'danger')
  } finally { closingReg.value = false }
}

const getAvailableStock = (product: any) => {
  if (product.is_available === false) return 0;
  const inCart = cart.value.find(item => item.id === product.id)
  const cartQty = inCart ? inCart.qty : 0
  return Math.max(0, (product.quantity || 0) - cartQty)
}

const filteredProducts = computed(() => {
  return products.value.filter(p => {
    const matchCat = selectedCategory.value === 'All' || p.category?.name === selectedCategory.value
    const matchSearch = p.name.toLowerCase().includes(searchQuery.value.toLowerCase())
    return matchCat && matchSearch
  })
})

const subtotal = computed(() => cart.value.reduce((sum, item) => sum + (item.price * item.qty), 0))
const tax = computed(() => Math.round(subtotal.value * (settings.tax_rate / 100)))
const total = computed(() => subtotal.value + tax.value)
const changeAmount = computed(() => cashReceived.value === null || cashReceived.value < total.value ? 0 : cashReceived.value - total.value)

const addToCart = (product: any) => {
  if (getAvailableStock(product) <= 0) { showAlert(`Out of stock for ${product.name}`, 'danger'); return }
  const existing = cart.value.find(item => item.id === product.id)
  if (existing) { existing.qty++; showAlert(`Added another ${product.name}`, 'success') } 
  else { cart.value.push({ ...product, qty: 1 }); showAlert(`${product.name} added`, 'success') }
}

const updateQty = (item: any, amount: number) => { 
  if (amount > 0 && getAvailableStock(item) <= 0) { showAlert(`No more stock available for ${item.name}`, 'danger'); return }
  item.qty += amount; if (item.qty <= 0) removeFromCart(cart.value.indexOf(item)) 
}

const removeFromCart = (index: number) => { cart.value.splice(index, 1) }
const clearCart = () => { cart.value = []; cashReceived.value = null; localStorage.removeItem('webtic_cart') }

const checkout = async () => {
  if (!currentRegister.value) { showAlert('Please open register first.', 'danger'); return }
  if (cashReceived.value === null || cashReceived.value < total.value) return
  loading.value = true
  try {
    const res = await api.post('/orders', {
      items: cart.value.map(i => ({ menu_item_id: i.id, quantity: i.qty, price: i.price })),
      cash_received: cashReceived.value,
    })
    receipt.value = res.data
    showReceipt.value = true
    clearCart()
    fetchData()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to process order.', 'danger')
  } finally { loading.value = false }
}

const printReceipt = () => window.print()
</script>

<style scoped>
.product-card { transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease; border: 1px solid transparent; }
.product-card:hover { transform: translateY(-4px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.08) !important; border-color: #06b6d4; }
@media (max-width: 991.98px) { #cart-panel { height: 50vh; position: sticky; bottom: 0; z-index: 100; border-left: none !important; border-top: 2px solid #06b6d4 !important; } }
@media (min-width: 992px) { #cart-panel { height: 100% !important; } }
::-webkit-scrollbar { width: 6px; }
::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
</style>
