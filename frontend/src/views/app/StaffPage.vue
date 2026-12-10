<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Staff Management</h2>
          <p class="text-secondary mb-0">Manage your team and their access to the POS.</p>
        </div>
        <button class="btn btn-primary fw-medium" @click="openAddModal"><i class="ri-user-add-line me-1"></i> Add Staff</button>
      </div>

      <div class="row g-3">
        <div v-for="staff in staffList" :key="staff.id" class="col-12">
          <div class="card border-0 shadow-sm p-3" style="border-radius: 0.75rem; border-left: 4px solid #06b6d4 !important;">
            <div class="d-flex justify-content-between align-items-center">
              <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-dark text-white d-flex align-items-center justify-content-center fw-bold" style="width: 48px; height: 48px;">
                  {{ staff.name.split(' ').map((n: string) => n[0]).join('').substring(0,2).toUpperCase() }}
                </div>
                <div>
                  <h6 class="fw-bold mb-1 text-dark">{{ staff.name }}</h6>
                  <small class="text-secondary">{{ staff.role === 'admin' ? 'Manager' : 'Cashier' }} • {{ staff.email || 'No Email' }}</small>
                </div>
              </div>
              
              <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-md-block">
                  <span class="badge rounded-pill" :class="staff.role === 'admin' ? 'bg-primary bg-opacity-10 text-primary' : 'bg-success bg-opacity-10 text-success'">
                    {{ staff.role === 'admin' ? 'Manager' : 'Cashier' }}
                  </span>
                  <div v-if="staff.passcode" class="small text-secondary mt-1">Pass: <strong>{{ staff.passcode }}</strong></div>
                </div>
                <div class="d-flex gap-1">
                  <button class="btn btn-sm btn-light text-primary" @click="openEditModal(staff)"><i class="ri-edit-line"></i></button>
                  <button class="btn btn-sm btn-light text-danger" @click="triggerDelete(staff)" :disabled="staff.id === currentUser?.id">
                    <i class="ri-delete-bin-line"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Add/Edit Staff Modal -->
      <div v-if="showModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.5);" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom p-4">
              <h5 class="modal-title fw-bold">{{ isEditing ? 'Edit Staff Member' : 'Add Staff Member' }}</h5>
              <button type="button" class="btn-close" @click="showModal = false"></button>
            </div>
            <div class="modal-body p-4">
              <form @submit.prevent="saveStaff">
                <div class="mb-3"><label class="form-label fw-semibold small">Full Name</label><input type="text" class="form-control" v-model="form.name" required /></div>
                <div class="mb-3"><label class="form-label fw-semibold small">Role</label><select class="form-select" v-model="form.role" required><option value="cashier">Cashier</option><option value="admin">Manager</option></select></div>
                <div class="mb-3"><label class="form-label fw-semibold small">Email (Optional)</label><input type="email" class="form-control" v-model="form.email" /></div>
                
                <div v-if="form.role === 'admin' && !isEditing" class="mb-3">
                  <label class="form-label fw-semibold small">Password (Required for Manager)</label>
                  <input type="password" class="form-control" v-model="form.password" required />
                </div>
                <div v-if="form.role === 'admin' && isEditing" class="mb-3">
                  <label class="form-label fw-semibold small">New Password (Leave blank to keep current)</label>
                  <input type="password" class="form-control" v-model="form.password" />
                </div>

                <div v-if="form.role === 'cashier'" class="mb-4">
                  <label class="form-label fw-semibold small">4-Digit Passcode</label>
                  <input type="text" class="form-control fw-bold fs-4 text-center" v-model="form.passcode" maxlength="4" placeholder="••••" />
                  <small class="text-secondary">They will use this to log in at the POS.</small>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
              </form>
            </div>
          </div>
        </div>
      </div>

      <!-- Delete Confirmation Modal -->
      <div v-if="showDeleteModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.6); z-index: 1060;" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
          <div class="modal-content border-0 shadow-lg rounded-4 text-center p-4">
            <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px;">
              <i class="ri-user-unfollow-line fs-2"></i>
            </div>
            <h5 class="fw-bold mb-2">Delete {{ selectedUser?.name }}?</h5>
            <p class="text-secondary small mb-4">This will permanently remove their access to the POS.</p>
            <div class="d-flex gap-2">
              <button class="btn btn-light w-100 fw-medium" @click="showDeleteModal = false">Cancel</button>
              <button class="btn btn-danger w-100 fw-bold" @click="confirmDelete" :disabled="saving">Delete</button>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useAuth } from '../../composables/useAuth'

const { showAlert } = useAlert()
const { currentUser } = useAuth()

const staffList = ref<any[]>([])
const showModal = ref(false)
const showDeleteModal = ref(false)
const isEditing = ref(false)
const saving = ref(false)
const selectedUser = ref<any>(null)

const form = reactive({ id: null, name: '', role: 'cashier', email: '', password: '', passcode: '' })

const fetchStaff = async () => {
  try { const res = await api.get('/users'); staffList.value = res.data } catch (err) { showAlert('Failed to load staff', 'danger') }
}

onMounted(fetchStaff)

const openAddModal = () => {
  isEditing.value = false
  Object.assign(form, { id: null, name: '', role: 'cashier', email: '', password: '', passcode: '' })
  showModal.value = true
}

const openEditModal = (staff: any) => {
  isEditing.value = true
  Object.assign(form, { id: staff.id, name: staff.name, role: staff.role, email: staff.email, password: '', passcode: staff.passcode })
  showModal.value = true
}

const saveStaff = async () => {
  saving.value = true
  try {
    if (isEditing.value) {
      await api.put(`/users/${form.id}`, form)
      showAlert('Staff updated successfully', 'success')
    } else {
      await api.post('/users', form)
      showAlert('Staff added successfully', 'success')
    }
    showModal.value = false
    fetchStaff()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to save staff', 'danger')
  } finally { saving.value = false }
}

const triggerDelete = (staff: any) => {
  selectedUser.value = staff
  showDeleteModal.value = true
}

const confirmDelete = async () => {
  if (!selectedUser.value) return
  saving.value = true
  try {
    await api.delete(`/users/${selectedUser.value.id}`)
    showDeleteModal.value = false
    showAlert('Staff member removed', 'danger')
    fetchStaff()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to delete staff', 'danger')
  } finally { saving.value = false }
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

.card {
  background: #fff;
  border: 1px solid #e5ebee !important;
  border-left: 3px solid #159eae !important;
  border-radius: 9px !important;
  box-shadow: none !important;
  transition: background-color 0.15s ease;
}

.card:hover {
  background: #fbfdfd;
}

.card h6 {
  font-size: 0.92rem;
}

.card .rounded-circle.bg-dark {
  background: #eaf5f6 !important;
  color: #168b99 !important;
  font-size: 0.88rem;
}

.btn-primary {
  background: #159eae;
  border-color: #159eae;
  border-radius: 7px;
}

.btn-primary:hover,
.btn-primary:focus {
  background: #108b99;
  border-color: #108b99;
}

.btn-light {
  background: #f7f9fa;
  border: 1px solid #e7edef;
  border-radius: 6px;
}

.btn-light:hover {
  background: #edf3f5;
}

.btn-light.text-primary {
  color: #168b99 !important;
}

.badge {
  padding: 0.4rem 0.65rem;
  font-size: 0.7rem;
  font-weight: 650;
}

.bg-primary.bg-opacity-10 {
  background: #eaf6f8 !important;
  color: #168b99 !important;
}

.bg-success.bg-opacity-10 {
  background: #edf7f2 !important;
  color: #16866e !important;
}

.modal {
  overflow-y: auto;
  padding: 1rem;
}

.modal-content {
  border-radius: 11px !important;
  box-shadow: 0 12px 40px rgba(25, 48, 58, 0.12) !important;
}

.modal-header {
  border-color: #edf1f3 !important;
}

.modal-title {
  color: #263b44;
}

.modal-body .form-label {
  color: #657780;
  font-size: 0.78rem;
}

.form-control,
.form-select {
  min-height: 42px;
  border: 1px solid #e1e8eb;
  border-radius: 7px;
  color: #30464f;
  font-size: 0.88rem;
  box-shadow: none !important;
}

.form-control:focus,
.form-select:focus {
  border-color: #159eae;
  box-shadow: 0 0 0 3px rgba(21, 158, 174, 0.09) !important;
}

.btn-danger {
  border-radius: 7px;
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

  .card {
    padding: 0.85rem !important;
  }

  .card .d-flex.justify-content-between {
    gap: 0.6rem;
  }

  .modal {
    padding: 0.5rem;
  }

  .modal-dialog {
    margin: 0.5rem auto;
  }

  .modal-body,
  .modal-header {
    padding: 1.1rem !important;
  }
}
</style>
