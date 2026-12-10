<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h2 class="fw-bold mb-1">Held Orders</h2>
          <p class="text-secondary mb-0">Orders that are waiting to be paid or resumed.</p>
        </div>
        <button class="btn btn-outline-primary fw-medium" @click="fetchHeldOrders">
          <i class="ri-refresh-line me-1"></i> Refresh
        </button>
      </div>

      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <div v-else-if="orders.length === 0" class="text-center py-5 text-secondary">
        <i class="ri-file-pause-line display-4 mb-3 d-block opacity-25"></i>
        <h5 class="fw-bold text-dark">No held orders</h5>
        <p>Orders you hold on the POS will appear here.</p>
      </div>

      <div v-else class="row g-3">
        <div v-for="order in orders" :key="order.id" class="col-12 col-md-6 col-lg-4">
          <div class="bg-white border rounded-3 shadow-sm h-100" style="border-left: 4px solid #f59e0b !important;">
            <div class="p-3 border-bottom bg-light rounded-top-3 d-flex justify-content-between align-items-center">
              <div>
                <h6 class="fw-bold mb-0">{{ order.table_number }}</h6>
                <small class="text-secondary">{{ formatTime(order.created_at) }}</small>
              </div>
              <span class="badge bg-warning text-dark">HELD</span>
            </div>
            <div class="p-3">
              <ul class="list-unstyled mb-0">
                <li v-for="item in order.items" :key="item.id" class="d-flex justify-content-between mb-1 small">
                  <span>{{ item.quantity }}x {{ item.menu_item?.name }}</span>
                  <span class="fw-medium">KSh {{ (item.quantity * item.price).toLocaleString() }}</span>
                </li>
              </ul>
              <div class="d-flex justify-content-between mt-3 pt-2 border-top fw-bold">
                <span>Total</span>
                <span>KSh {{ parseFloat(order.total).toLocaleString() }}</span>
              </div>
            </div>
            <div class="p-3 border-top d-flex gap-2">
              <button class="btn btn-sm btn-outline-danger w-50" @click="cancelOrder(order.id)">
                <i class="ri-delete-bin-line me-1"></i> Cancel
              </button>
              <button class="btn btn-sm btn-primary w-50 fw-bold" @click="resumeOrder(order)">
                <i class="ri-play-line me-1"></i> Resume
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const router = useRouter()
const loading = ref(true)
const orders = ref<any[]>([])

const formatTime = (d: string) => d ? new Date(d).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '-'

const fetchHeldOrders = async () => {
  loading.value = true
  try {
    const res = await api.get('/orders/held')
    orders.value = res.data
  } catch (err) { showAlert('Failed to load held orders', 'danger') }
  finally { loading.value = false }
}

const resumeOrder = (order: any) => {
  // Store the held order items in localStorage so the POS can pick it up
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

  // Cancel the held order on the backend (since we're moving it back to POS)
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
  } catch (err) { showAlert('Failed to cancel', 'danger') }
}

onMounted(fetchHeldOrders)
</script>
