<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Orders</h2>
          <p class="text-secondary mb-0">Track and manage all restaurant orders.</p>
        </div>
        <router-link to="/pos/new-order" class="btn btn-primary fw-medium"><i class="ri-add-line me-1"></i> New Order</router-link>
      </div>

      <div class="card border-0 shadow-sm" style="border-radius: 0.75rem; border-left: 4px solid #06b6d4 !important; overflow: hidden;">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 text-nowrap">
            <thead class="bg-light text-secondary small text-uppercase">
              <tr>
                <th class="py-3 px-4 border-bottom fw-semibold">Order ID</th>
                <th class="py-3 border-bottom fw-semibold">Time</th>
                <th class="py-3 border-bottom fw-semibold">Items</th>
                <th class="py-3 border-bottom fw-semibold">Status</th>
                <th class="py-3 px-4 border-bottom fw-semibold text-end">Total</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in orders" :key="order.id">
                <td class="py-3 px-4 fw-bold text-primary">{{ order.reference }}</td>
                <td class="py-3">
                  <div class="fw-medium text-dark">{{ new Date(order.created_at).toLocaleDateString() }}</div>
                  <small class="text-secondary">{{ new Date(order.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) }}</small>
                </td>
                <td class="py-3 text-secondary">{{ order.items.length }} items</td>
                <td class="py-3">
                  <span class="badge rounded-pill" :class="order.status === 'completed' ? 'bg-success bg-opacity-10 text-success' : 'bg-warning bg-opacity-10 text-warning'">{{ order.status }}</span>
                </td>
                <td class="py-3 px-4 fw-bold text-end">KSh {{ parseFloat(order.total).toLocaleString() }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const orders = ref<any[]>([])

onMounted(async () => {
  try {
    const res = await api.get('/orders')
    orders.value = res.data
  } catch (err) {
    showAlert('Failed to load orders', 'danger')
  }
})
</script>
