<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="mb-4">
        <h2 class="fw-bold mb-1">Suppliers</h2>
        <p class="text-secondary mb-0">Manage the vendors who supply your restaurant.</p>
      </div>

      <!-- Add Supplier Form -->
      <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm">
        <h6 class="fw-bold mb-3"><i class="ri-truck-line me-2 text-primary"></i>Add New Supplier</h6>
        <form @submit.prevent="saveSupplier">
          <div class="row g-3">
            <div class="col-12 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Business Name</label>
              <input type="text" class="form-control" v-model="form.name" placeholder="e.g., Fresh Farms" required />
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Contact Person</label>
              <input type="text" class="form-control" v-model="form.contact_person" placeholder="e.g., John" />
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Phone</label>
              <input type="text" class="form-control" v-model="form.phone" placeholder="e.g., 0712..." />
            </div>
            <div class="col-12 col-md-2">
              <label class="form-label fw-semibold small text-secondary">Email</label>
              <input type="email" class="form-control" v-model="form.email" placeholder="vendor@mail.com" />
            </div>
            <div class="col-12 col-md-1 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100 fw-bold" :disabled="saving">
                <i v-if="saving" class="spinner-border spinner-border-sm"></i>
                <i v-else class="ri-save-line"></i>
              </button>
            </div>
          </div>
        </form>
      </div>

      <!-- Suppliers Table -->
      <div class="bg-white border rounded-3 shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle">
            <thead class="bg-light text-secondary small text-uppercase">
              <tr>
                <th class="py-3 px-4 border-0 fw-semibold">Business Name</th>
                <th class="py-3 border-0 fw-semibold">Contact</th>
                <th class="py-3 border-0 fw-semibold">Phone</th>
                <th class="py-3 border-0 fw-semibold text-center">Purchases</th>
                <th class="py-3 border-0 fw-semibold text-end">Total Paid</th>
                <th class="py-3 px-4 border-0 fw-semibold text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="s in suppliers" :key="s.id">
                <td class="py-3 px-4 fw-medium text-dark">{{ s.name }}</td>
                <td class="py-3 text-secondary">{{ s.contact_person || '-' }}</td>
                <td class="py-3 text-secondary">{{ s.phone || '-' }}</td>
                <td class="py-3 text-center">{{ s.purchases_count }}</td>
                <td class="py-3 text-end fw-medium text-success">KSh {{ formatCurrency(s.purchases_sum_total_amount) }}</td>
                <td class="py-3 px-4 text-end">
                  <button class="btn btn-sm btn-light text-primary me-1" @click="editSupplier(s)"><i class="ri-edit-line"></i></button>
                  <button class="btn btn-sm btn-light text-danger" @click="deleteSupplier(s.id)"><i class="ri-delete-bin-line"></i></button>
                </td>
              </tr>
              <tr v-if="suppliers.length === 0">
                <td colspan="6" class="text-center py-5 text-secondary">No suppliers recorded yet.</td>
              </tr>
            </tbody>
          </table>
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
const suppliers = ref<any[]>([])
const saving = ref(false)

const form = reactive({ name: '', contact_person: '', phone: '', email: '' })

const formatCurrency = (v: any) => Number(v || 0).toLocaleString()

const fetchSuppliers = async () => {
  try {
    const res = await api.get('/suppliers')
    suppliers.value = res.data
  } catch (err) { showAlert('Failed to load suppliers', 'danger') }
}

onMounted(fetchSuppliers)

const saveSupplier = async () => {
  saving.value = true
  try {
    await api.post('/suppliers', form)
    showAlert('Supplier added successfully', 'success')
    Object.assign(form, { name: '', contact_person: '', phone: '', email: '' })
    fetchSuppliers()
  } catch (err) {
    showAlert('Failed to add supplier', 'danger')
  } finally { saving.value = false }
}

const editSupplier = (s: any) => {
  const newName = prompt('Enter new business name:', s.name)
  if (newName && newName !== s.name) {
    api.put(`/suppliers/${s.id}`, { name: newName }).then(() => {
      showAlert('Supplier updated', 'success')
      fetchSuppliers()
    })
  }
}

const deleteSupplier = async (id: number) => {
  if (!confirm('Delete this supplier?')) return
  try {
    await api.delete(`/suppliers/${id}`)
    showAlert('Supplier deleted', 'danger')
    fetchSuppliers()
  } catch (err) { showAlert('Failed to delete', 'danger') }
}
</script>

<style scoped>
.bg-light.min-vh-100 {
  min-height: 100vh;
  padding: 28px !important;
  background: #f7f9fa !important;
  color: #25343d;
}

.container-fluid {
  max-width: 1200px !important;
}

h2 {
  color: #25343d;
  font-size: 23px;
  font-weight: 700 !important;
  letter-spacing: -.5px;
}

.text-secondary {
  color: #849199 !important;
}

.bg-white {
  background: #fff !important;
}

.border {
  border-color: #e6edef !important;
}

.rounded-3 {
  border-radius: 3px !important;
}

.shadow-sm {
  box-shadow: none !important;
}

.bg-white.border.rounded-3.p-4 {
  border-left: 3px solid #06b6d4 !important;
}

h6 {
  color: #25343d;
  font-size: 14px;
}

.text-primary {
  color: #079bb4 !important;
}

.form-label {
  color: #64737b !important;
  font-size: 11px;
}

.form-control {
  min-height: 40px;
  border: 1px solid #dfe7ea;
  border-radius: 3px;
  font-size: 12px;
  box-shadow: none !important;
}

.form-control:focus {
  border-color: #06b6d4;
  box-shadow: 0 0 0 2px rgba(6,182,212,.10) !important;
}

.btn {
  border-radius: 3px !important;
  font-size: 12px;
  box-shadow: none !important;
}

.btn-primary {
  background: #06a9c4 !important;
  border-color: #06a9c4 !important;
}

.btn-primary:hover {
  background: #078da6 !important;
  border-color: #078da6 !important;
}

.btn-light {
  background: #f5f8f9 !important;
  border: 1px solid #e8edef !important;
}

.btn-light:hover {
  background: #eaf9fb !important;
}

.table {
  margin: 0;
  font-size: 12px;
}

.table thead th {
  background: #f8fafb !important;
  color: #7c8991 !important;
  font-size: 10px;
  font-weight: 700 !important;
  letter-spacing: .4px;
  white-space: nowrap;
}

.table tbody td {
  border-color: #edf0f2;
  color: #52616a;
  white-space: nowrap;
}

.table tbody tr:hover {
  background: #fafdfe;
}

.table tbody td.fw-medium {
  color: #25343d !important;
}

.text-success {
  color: #16865b !important;
}

.text-danger {
  color: #c34444 !important;
}

@media (max-width: 768px) {
  .bg-light.min-vh-100 {
    padding: 16px 12px !important;
  }

  .bg-white.border.rounded-3.p-4 {
    padding: 16px !important;
  }

  .table-responsive {
    overflow-x: auto;
  }

  .table th,
  .table td {
    padding: 13px !important;
  }
}
</style>
