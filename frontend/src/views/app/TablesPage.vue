<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="mb-4">
        <h2 class="fw-bold mb-1">Table Setup</h2>
        <p class="text-secondary mb-0">Register the physical tables in your restaurant.</p>
      </div>

      <!-- Add Table Form -->
      <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm">
        <h6 class="fw-bold mb-3"><i class="ri-add-circle-line me-2 text-primary"></i>Add New Table</h6>
        <form @submit.prevent="saveTable">
          <div class="row g-3">
            <div class="col-12 col-md-5">
              <label class="form-label fw-semibold small text-secondary">Table Name</label>
              <input type="text" class="form-control" v-model="form.name" placeholder="e.g., Table 01, VIP Room" required />
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label fw-semibold small text-secondary">Capacity (Seats)</label>
              <input type="number" class="form-control" v-model.number="form.capacity" placeholder="4" min="1" required />
            </div>
            <div class="col-12 col-md-3 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100 fw-bold" :disabled="saving">
                {{ saving ? '...' : 'Add Table' }}
              </button>
            </div>
          </div>
        </form>
      </div>

      <!-- Loading -->
      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <!-- Tables Grid -->
      <div v-else class="row g-3">
        <div v-for="table in tables" :key="table.id" class="col-12 col-md-6 col-lg-4">
          <div class="bg-white border rounded-3 p-3 h-100 position-relative" :style="table.status === 'occupied' ? 'border-left: 4px solid #f59e0b !important;' : 'border-left: 4px solid #10b981 !important;'">
            
            <div class="d-flex justify-content-between align-items-start mb-2">
              <div>
                <h6 class="fw-bold mb-0">{{ table.name }}</h6>
                <small class="text-secondary">{{ table.capacity }} seats</small>
              </div>
              <span class="badge rounded-pill" :class="table.status === 'available' ? 'bg-success bg-opacity-10 text-success' : 'bg-warning bg-opacity-10 text-warning'">
                {{ table.status === 'available' ? 'Free' : 'Occupied' }}
              </span>
            </div>

            <!-- Active Order Info -->
            <div v-if="table.active_order" class="bg-light rounded-2 p-2 mt-2 small">
              <div class="d-flex justify-content-between">
                <span class="fw-medium text-dark">Order: {{ table.active_order.reference }}</span>
                <span class="badge bg-warning text-dark" style="font-size:0.6rem;">{{ table.active_order.status.toUpperCase() }}</span>
              </div>
              <div class="text-secondary mt-1">Total: KSh {{ parseFloat(table.active_order.total).toLocaleString() }}</div>
            </div>

            <!-- Actions -->
            <div class="d-flex gap-1 mt-3 pt-2 border-top">
              <button v-if="table.status === 'occupied'" class="btn btn-sm btn-outline-warning flex-grow-1 fw-medium" @click="clearTable(table)">
                <i class="ri-check-double-line me-1"></i> Clear
              </button>
              <button v-else class="btn btn-sm btn-light text-primary flex-grow-1" @click="editTable(table)">
                <i class="ri-edit-line me-1"></i> Edit
              </button>
              <button class="btn btn-sm btn-light text-danger" @click="deleteTable(table)"><i class="ri-delete-bin-line"></i></button>
            </div>
          </div>
        </div>
        <div v-if="tables.length === 0" class="col-12 text-center py-5 text-secondary">
          <i class="ri-table-line display-4 mb-3 d-block opacity-25"></i>
          <h5 class="fw-bold text-dark">No tables set up yet</h5>
          <p>Add your physical tables above to start accepting dine-in orders.</p>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const tables = ref<any[]>([])
const loading = ref(true)
const saving = ref(false)

const form = reactive({ name: '', capacity: 4 })

const fetchTables = async () => {
  loading.value = true
  try {
    const res = await api.get('/tables')
    tables.value = res.data
  } catch (err) { 
    showAlert('Failed to load tables', 'danger') 
  } finally {
    loading.value = false
  }
}

onMounted(fetchTables)

const saveTable = async () => {
  saving.value = true
  try {
    await api.post('/tables', form)
    showAlert('Table added successfully', 'success')
    Object.assign(form, { name: '', capacity: 4 })
    fetchTables()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to add table', 'danger')
  } finally { saving.value = false }
}

const editTable = async (table: any) => {
  const newName = prompt('Enter new table name:', table.name)
  if (!newName) return
  const newCapacity = prompt('Enter new capacity:', table.capacity)
  if (!newCapacity) return

  try {
    await api.put(`/tables/${table.id}`, { name: newName, capacity: Number(newCapacity) })
    showAlert('Table updated', 'success')
    fetchTables()
  } catch (err) { showAlert('Failed to update table', 'danger') }
}

const clearTable = async (table: any) => {
  if (!confirm(`Clear ${table.name}? This will close all active orders on this table.`)) return
  try {
    await api.post(`/tables/${table.id}/clear`)
    showAlert('Table cleared and ready for new guests', 'success')
    fetchTables()
  } catch (err) { showAlert('Failed to clear table', 'danger') }
}

const deleteTable = async (table: any) => {
  if (!confirm(`Delete ${table.name}?`)) return
  try {
    await api.delete(`/tables/${table.id}`)
    showAlert('Table deleted', 'danger')
    fetchTables()
  } catch (err) { showAlert('Failed to delete table', 'danger') }
}
</script>

<style scoped>
.bg-light.min-vh-100 {
  background: #f6f8f9 !important;
}

.container-fluid {
  max-width: 1200px !important;
}

h2 {
  color: #1d3039;
  font-size: 1.65rem;
  letter-spacing: -0.045em;
}

h5, h6 {
  color: #263b44;
}

.text-secondary {
  color: #74838b !important;
}

.bg-white.border {
  background: #fff;
  border-color: #e5ebee !important;
  border-radius: 10px !important;
  box-shadow: none !important;
}

.shadow-sm {
  box-shadow: none !important;
}

.form-label {
  color: #657780 !important;
  font-size: 0.77rem;
}

.form-control {
  min-height: 42px;
  border: 1px solid #e1e8eb;
  border-radius: 7px;
  color: #30464f;
  font-size: 0.88rem;
  box-shadow: none !important;
}

.form-control:focus {
  border-color: #159eae;
  box-shadow: 0 0 0 3px rgba(21, 158, 174, 0.09) !important;
}

.btn {
  border-radius: 7px;
  font-size: 0.83rem;
}

.btn-primary {
  background: #159eae;
  border-color: #159eae;
}

.btn-primary:hover {
  background: #108b99;
  border-color: #108b99;
}

.btn-light {
  background: #f7f9fa;
  border-color: #e7edef;
}

.btn-light.text-primary {
  color: #168b99 !important;
}

.btn-outline-warning {
  border-color: #ead9b5;
  color: #9a7027;
}

.badge {
  padding: 0.42rem 0.65rem;
  font-size: 0.69rem;
  font-weight: 650;
  letter-spacing: 0.01em;
}

.bg-success.bg-opacity-10 {
  background: #edf7f2 !important;
  color: #16866e !important;
}

.bg-warning.bg-opacity-10 {
  background: #fbf4e8 !important;
  color: #9a7027 !important;
}

.bg-light.rounded-2 {
  background: #f7f9fa !important;
  border: 1px solid #edf1f3;
  border-radius: 7px !important;
}

.border-top {
  border-color: #edf1f3 !important;
}

.position-relative.bg-white {
  transition: background-color 0.15s ease;
}

.position-relative.bg-white:hover {
  background: #fcfefe;
}

@media (max-width: 767.98px) {
  .bg-light.min-vh-100 {
    padding: 1rem !important;
  }

  .container-fluid {
    padding: 0 !important;
  }

  h2 {
    font-size: 1.4rem;
  }

  .bg-white.border.rounded-3.p-4 {
    padding: 1.1rem !important;
  }

  .row.g-3 {
    --bs-gutter-y: 0.8rem;
  }
}
</style>
