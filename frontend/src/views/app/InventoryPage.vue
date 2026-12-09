<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="mb-4">
        <h2 class="fw-bold mb-1">Inventory Status</h2>
        <p class="text-secondary mb-0">Live stock levels, value, and predicted run-out dates.</p>
      </div>

      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <div v-else>
        <!-- Summary Cards -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1">TOTAL STOCK VALUE</span>
              <h4 class="fw-bold mb-0">KSh {{ formatCurrency(data.summary.total_stock_value) }}</h4>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1">ITEMS TRACKED</span>
              <h4 class="fw-bold mb-0">{{ data.summary.total_items }}</h4>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1 text-warning">LOW STOCK</span>
              <h4 class="fw-bold mb-0 text-warning">{{ data.summary.low_stock }}</h4>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="bg-white border rounded-3 p-3">
              <span class="text-secondary small fw-semibold d-block mb-1 text-danger">OUT OF STOCK</span>
              <h4 class="fw-bold mb-0 text-danger">{{ data.summary.out_of_stock }}</h4>
            </div>
          </div>
        </div>

        <!-- Inventory Table -->
        <div class="bg-white border rounded-3 shadow-sm">
          <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
              <thead class="bg-light text-secondary small text-uppercase">
                <tr>
                  <th class="py-3 px-4 border-0 fw-semibold">Item</th>
                  <th class="py-3 border-0 fw-semibold">Category</th>
                  <th class="py-3 border-0 fw-semibold text-end">Stock</th>
                  <th class="py-3 border-0 fw-semibold text-end">Value</th>
                  <th class="py-3 border-0 fw-semibold text-end">Daily Sales</th>
                  <th class="py-3 border-0 fw-semibold text-end">Runs Out</th>
                  <th class="py-3 px-4 border-0 fw-semibold text-end">Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in data.items" :key="item.id">
                  <td class="py-3 px-4 fw-medium text-dark">{{ item.name }}</td>
                  <td class="py-3 text-secondary small">{{ item.category }}</td>
                  <td class="py-3 text-end fw-bold">{{ item.quantity }} {{ item.unit }}</td>
                  <td class="py-3 text-end text-secondary">KSh {{ formatCurrency(item.stock_value) }}</td>
                  <td class="py-3 text-end text-secondary">{{ item.daily_velocity }} / day</td>
                  <td class="py-3 text-end">
                    <span v-if="item.days_until_empty >= 999" class="text-secondary small">Never</span>
                    <span v-else :class="item.days_until_empty <= 3 ? 'text-danger fw-bold' : 'text-dark'">
                      {{ item.days_until_empty }} days
                    </span>
                  </td>
                  <td class="py-3 px-4 text-end">
                    <span class="badge rounded-pill" :class="getStatusBadge(item.status)">
                      {{ item.status }}
                    </span>
                  </td>
                </tr>
                <tr v-if="data.items.length === 0">
                  <td colspan="7" class="text-center py-5 text-secondary">No items in inventory.</td>
                </tr>
              </tbody>
            </table>
          </div>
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
const loading = ref(true)
const data = ref<any>(null)

const formatCurrency = (v: any) => Number(v || 0).toLocaleString()

const getStatusBadge = (status: string) => {
  if (status === 'Healthy') return 'bg-success bg-opacity-10 text-success border border-success border-opacity-25'
  if (status === 'Low Stock') return 'bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25'
  return 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25'
}

onMounted(async () => {
  try {
    const res = await api.get('/inventory')
    data.value = res.data
  } catch (err) {
    showAlert('Failed to load inventory', 'danger')
  } finally {
    loading.value = false
  }
})
</script>
