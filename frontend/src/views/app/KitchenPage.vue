<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1200px;">
      
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h2 class="fw-bold mb-1">Kitchen Display</h2>
          <p class="text-secondary mb-0">Active orders waiting to be prepared.</p>
        </div>
        <button class="btn btn-outline-primary fw-medium" @click="fetchOrders">
          <i class="ri-refresh-line me-1"></i> Refresh
        </button>
      </div>

      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <div v-else-if="orders.length === 0" class="text-center py-5 text-secondary">
        <i class="ri-restaurant-2-line display-4 mb-3 d-block opacity-25"></i>
        <h5 class="fw-bold text-dark">All caught up!</h5>
        <p>No pending orders in the kitchen.</p>
      </div>

      <div v-else class="row g-3">
        <div v-for="order in orders" :key="order.id" class="col-12 col-md-6 col-lg-4">
          <div class="bg-white border rounded-3 shadow-sm h-100" style="border-left: 4px solid #06b6d4 !important;">
            
            <!-- Order Header -->
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light rounded-top-3">
              <div>
                <h6 class="fw-bold mb-0">{{ order.table_number }}</h6>
                <small class="text-secondary">{{ formatTime(order.created_at) }}</small>
              </div>
              <span class="badge bg-warning text-dark">{{ order.reference }}</span>
            </div>

            <!-- Items -->
            <div class="p-3">
              <ul class="list-unstyled mb-0">
                <li v-for="item in order.items" :key="item.id" class="d-flex justify-content-between align-items-start mb-2 pb-2 border-bottom">
                  <div>
                    <span class="fw-bold fs-6">{{ item.quantity }}x</span>
                    <span class="fw-medium ms-1">{{ item.menu_item?.name }}</span>
                  </div>
                </li>
              </ul>
            </div>

            <!-- Action -->
            <div class="p-3 border-top">
              <button class="btn btn-success w-100 fw-bold" @click="markDone(order.id)">
                <i class="ri-check-line me-1"></i> Mark as Done
              </button>
            </div>

          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const loading = ref(true)
const orders = ref<any[]>([])
let refreshInterval: any = null

const formatTime = (d: string) => d ? new Date(d).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '-'

const fetchOrders = async () => {
  try {
    const res = await api.get('/kitchen')
    orders.value = res.data
  } catch (err) {
    showAlert('Failed to load kitchen orders', 'danger')
  } finally {
    loading.value = false
  }
}

const markDone = async (id: number) => {
  try {
    await api.post(`/kitchen/${id}/done`)
    showAlert('Order marked as prepared', 'success')
    fetchOrders()
  } catch (err) {
    showAlert('Failed to mark done', 'danger')
  }
}

onMounted(() => {
  fetchOrders()
  // Auto-refresh every 30 seconds
  refreshInterval = setInterval(fetchOrders, 30000)
})

onUnmounted(() => {
  if (refreshInterval) clearInterval(refreshInterval)
})
</script>
