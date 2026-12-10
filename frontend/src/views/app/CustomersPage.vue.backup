<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="mb-4">
        <h2 class="fw-bold mb-1">Customers</h2>
        <p class="text-secondary mb-0">Manage your regulars and credit accounts.</p>
      </div>

      <!-- Add Customer Form -->
      <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm">
        <h6 class="fw-bold mb-3"><i class="ri-user-add-line me-2 text-primary"></i>Add New Customer</h6>
        <form @submit.prevent="saveCustomer">
          <div class="row g-3">
            <div class="col-12 col-md-4">
              <label class="form-label fw-semibold small text-secondary">Full Name</label>
              <input type="text" class="form-control" v-model="form.name" placeholder="e.g., John Doe" required />
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Phone Number</label>
              <input type="text" class="form-control" v-model="form.phone" placeholder="e.g., 0712..." />
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Email (Optional)</label>
              <input type="email" class="form-control" v-model="form.email" placeholder="john@email.com" />
            </div>
            <div class="col-12 col-md-2 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100 fw-bold" :disabled="saving">
                {{ saving ? '...' : 'Save' }}
              </button>
            </div>
          </div>
        </form>
      </div>

      <!-- Customers Table -->
      <div class="bg-white border rounded-3 shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle">
            <thead class="bg-light text-secondary small text-uppercase">
              <tr>
                <th class="py-3 px-4 border-0 fw-semibold">Name</th>
                <th class="py-3 border-0 fw-semibold">Phone</th>
                <th class="py-3 border-0 fw-semibold text-center">Orders</th>
                <th class="py-3 border-0 fw-semibold text-end">Total Spent</th>
                <th class="py-3 border-0 fw-semibold text-end text-danger">Owed (Credit)</th>
                <th class="py-3 px-4 border-0 fw-semibold text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="c in customers" :key="c.id">
                <td class="py-3 px-4 fw-medium text-dark">{{ c.name }}</td>
                <td class="py-3 text-secondary">{{ c.phone || '-' }}</td>
                <td class="py-3 text-center">{{ c.orders_count }}</td>
                <td class="py-3 text-end fw-medium text-success">KSh {{ formatCurrency(c.orders_sum_total) }}</td>
                <td class="py-3 text-end fw-bold" :class="c.credit_balance > 0 ? 'text-danger' : 'text-secondary'">
                  KSh {{ formatCurrency(c.credit_balance) }}
                </td>
                <td class="py-3 px-4 text-end">
                  <button class="btn btn-sm btn-light text-primary me-1" @click="editCustomer(c)"><i class="ri-edit-line"></i></button>
                  <button class="btn btn-sm btn-light text-danger" @click="deleteCustomer(c.id)"><i class="ri-delete-bin-line"></i></button>
                </td>
              </tr>
              <tr v-if="customers.length === 0">
                <td colspan="6" class="text-center py-5 text-secondary">No customers recorded yet.</td>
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
const customers = ref<any[]>([])
const saving = ref(false)

const form = reactive({ name: '', phone: '', email: '' })

const formatCurrency = (v: any) => Number(v || 0).toLocaleString()

const fetchCustomers = async () => {
  try {
    const res = await api.get('/customers')
    customers.value = res.data
  } catch (err) { showAlert('Failed to load customers', 'danger') }
}

onMounted(fetchCustomers)

const saveCustomer = async () => {
  saving.value = true
  try {
    await api.post('/customers', form)
    showAlert('Customer added successfully', 'success')
    Object.assign(form, { name: '', phone: '', email: '' })
    fetchCustomers()
  } catch (err) {
    showAlert('Failed to add customer', 'danger')
  } finally { saving.value = false }
}

const editCustomer = (c: any) => {
  // Simple prompt-based edit for now (can be upgraded to modal)
  const newName = prompt('Enter new name:', c.name)
  if (newName && newName !== c.name) {
    api.put(`/customers/${c.id}`, { name: newName }).then(() => {
      showAlert('Customer updated', 'success')
      fetchCustomers()
    })
  }
}

const deleteCustomer = async (id: number) => {
  if (!confirm('Delete this customer?')) return
  try {
    await api.delete(`/customers/${id}`)
    showAlert('Customer deleted', 'danger')
    fetchCustomers()
  } catch (err) { showAlert('Failed to delete', 'danger') }
}
</script>
