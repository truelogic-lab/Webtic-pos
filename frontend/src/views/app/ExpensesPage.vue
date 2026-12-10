<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <!-- Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3 d-print-none">
        <div>
          <h2 class="fw-bold mb-1">Expenses Tracker</h2>
          <p class="text-secondary mb-0">Record and monitor your restaurant's spending.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <button class="btn btn-outline-dark fw-medium" @click="printExpenses">
            <i class="ri-printer-line me-1"></i> Print
          </button>
          <button class="btn btn-outline-success fw-medium" @click="exportCSV">
            <i class="ri-file-excel-line me-1"></i> Export CSV
          </button>
        </div>
      </div>

      <!-- Add Expense Form -->
      <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm d-print-none">
        <h6 class="fw-bold mb-3"><i class="ri-add-circle-line me-2 text-primary"></i>Record New Expense</h6>
        <form @submit.prevent="saveExpense">
          <div class="row g-3">
            
            <!-- Category Input -->
            <div class="col-12 col-md-4 position-relative">
              <label class="form-label fw-semibold small text-secondary">Category</label>
              <div class="input-group" @click="showDropdown = !showDropdown">
                <input type="text" class="form-control" v-model="categorySearch" placeholder="Search or create..." @focus="showDropdown = true" />
                <span class="input-group-text bg-light border-start-0"><i class="ri-arrow-down-s-line text-secondary"></i></span>
              </div>
              
              <!-- Dropdown -->
              <div v-if="showDropdown" class="position-absolute w-100 bg-white border rounded-3 shadow-lg mt-1 overflow-hidden" style="z-index: 1050; max-height: 200px; overflow-y: auto;">
                <!-- Option to Create New -->
                <div v-if="categorySearch && !filteredCategories.includes(categorySearch)" class="px-3 py-2 border-bottom text-primary fw-bold small" style="cursor: pointer; background-color: #f0fdfa;" @click="createCategory(categorySearch)">
                  <i class="ri-add-circle-line me-1"></i> Create "{{ categorySearch }}"
                </div>
                
                <!-- Existing Categories -->
                <div v-for="cat in filteredCategories" :key="cat" class="px-3 py-2 border-bottom text-dark small dropdown-hover" style="cursor: pointer;" @mousedown.prevent="selectCategory(cat)">
                  {{ cat }}
                </div>
                
                <div v-if="filteredCategories.length === 0 && !categorySearch" class="px-3 py-2 text-secondary small">No categories found.</div>
              </div>
            </div>

            <!-- Item Name Input -->
            <div class="col-12 col-md-4">
              <label class="form-label fw-semibold small text-secondary">Expense Name</label>
              <input type="text" class="form-control" v-model="form.title" placeholder="e.g., Staff Lunch" required />
            </div>

            <!-- Amount Input -->
            <div class="col-12 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Amount (KSh)</label>
              <div class="input-group">
                <span class="input-group-text bg-light fw-bold">KSh</span>
                <input type="number" class="form-control fw-bold" v-model.number="form.amount" placeholder="0.00" min="1" required />
              </div>
            </div>

            <!-- Submit Button -->
            <div class="col-12 col-md-1 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100 fw-bold" :disabled="saving">
                <i v-if="saving" class="spinner-border spinner-border-sm"></i>
                <i v-else class="ri-save-line"></i>
              </button>
            </div>
          </div>
        </form>
      </div>

      <!-- Expenses Ledger Table -->
      <div class="bg-white border rounded-3 shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle">
            <thead class="bg-light text-secondary small text-uppercase">
              <tr>
                <th class="py-3 px-4 border-0 fw-semibold">Date</th>
                <th class="py-3 border-0 fw-semibold">Category</th>
                <th class="py-3 border-0 fw-semibold">Expense Name</th>
                <th class="py-3 border-0 fw-semibold text-end">Amount</th>
                <th class="py-3 px-4 border-0 fw-semibold text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="exp in expenses" :key="exp.id">
                <td class="py-3 px-4 text-secondary">{{ new Date(exp.created_at).toLocaleDateString() }}</td>
                <td class="py-3"><span class="badge rounded-pill bg-light text-dark border">{{ exp.category }}</span></td>
                <td class="py-3 fw-medium text-dark">{{ exp.title }}</td>
                <td class="py-3 text-end fw-bold text-danger">- KSh {{ parseFloat(exp.amount).toLocaleString() }}</td>
                <td class="py-3 px-4 text-end">
                  <button v-if="currentRole === 'admin'" class="btn btn-sm btn-light text-danger" @click="triggerDelete(exp.id)"><i class="ri-delete-bin-line"></i></button>
                </td>
              </tr>
              <tr v-if="expenses.length === 0">
                <td colspan="5" class="text-center py-5 text-secondary">No expenses recorded yet.</td>
              </tr>
            </tbody>
            <tfoot class="bg-light">
              <tr>
                <td colspan="3" class="py-3 px-4 fw-bold text-dark">Total Spending</td>
                <td class="py-3 text-end fw-bold text-dark fs-5">KSh {{ grandTotal.toLocaleString() }}</td>
                <td class="py-3 px-4"></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- Delete Confirmation Modal -->
      <div v-if="showDeleteModal" class="modal fade show d-block d-print-none" style="background: rgba(15,23,42,0.6); z-index: 1060;" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
          <div class="modal-content border-0 shadow-lg rounded-4 text-center p-4">
            <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px;">
              <i class="ri-error-warning-line fs-2"></i>
            </div>
            <h5 class="fw-bold mb-2">Delete Expense?</h5>
            <div class="d-flex gap-2 mt-4">
              <button class="btn btn-light w-100 fw-medium" @click="showDeleteModal = false">Cancel</button>
              <button class="btn btn-danger w-100 fw-bold" @click="confirmDelete">Delete</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, reactive, onUnmounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useAuth } from '../../composables/useAuth'

const { showAlert } = useAlert()
const { currentRole } = useAuth()

const expenses = ref<any[]>([])
const savedCategories = ref<string[]>([])
const saving = ref(false)

const form = reactive({ title: '', category: '', amount: null })
const showDropdown = ref(false)
const categorySearch = ref('')
const showDeleteModal = ref(false)
const deleteId = ref<number | null>(null)

// Only use categories from DB now
const filteredCategories = computed(() => {
  if (!categorySearch.value) return savedCategories.value
  return savedCategories.value.filter(c => c.toLowerCase().includes(categorySearch.value.toLowerCase()))
})

const grandTotal = computed(() => expenses.value.reduce((sum, e) => sum + parseFloat(e.amount), 0))

const fetchData = async () => {
  try {
    const [expRes, catRes] = await Promise.all([
      api.get('/expenses'),
      api.get('/expense-categories')
    ])
    expenses.value = expRes.data
    savedCategories.value = catRes.data.map((c: any) => c.name)
  } catch (err) { showAlert('Failed to load data', 'danger') }
}

onMounted(() => {
  fetchData()
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})

const handleClickOutside = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.position-relative')) showDropdown.value = false
}

const createCategory = async (name: string) => {
  try {
    await api.post('/expense-categories', { name })
    savedCategories.value.push(name)
    selectCategory(name)
  } catch (err) { showAlert('Failed to create category', 'danger') }
}

const selectCategory = (cat: string) => {
  form.category = cat
  categorySearch.value = cat
  showDropdown.value = false
}

const saveExpense = async () => {
  if (!form.category) {
    showAlert('Please select or type a category', 'danger')
    return
  }
  if (!form.amount || form.amount <= 0) {
    showAlert('Please enter a valid amount', 'danger')
    return
  }

  saving.value = true
  try {
    await api.post('/expenses', {
      title: form.title,
      category: form.category,
      amount: form.amount,
      date: new Date().toISOString().split('T')[0],
      icon: 'ri-receipt-line'
    })
    showAlert('Expense recorded successfully', 'success')
    
    // Reset form
    form.title = ''
    form.category = ''
    form.amount = null
    categorySearch.value = ''
    
    fetchData()
  } catch (err) {
    showAlert('Failed to record expense', 'danger')
  } finally {
    saving.value = false
  }
}

const triggerDelete = (id: number) => {
  deleteId.value = id
  showDeleteModal.value = true
}

const confirmDelete = async () => {
  if (!deleteId.value) return
  try {
    await api.delete(`/expenses/${deleteId.value}`)
    showAlert('Expense deleted', 'danger')
    showDeleteModal.value = false
    deleteId.value = null
    fetchData()
  } catch (err) { showAlert('Failed to delete', 'danger') }
}

const exportCSV = () => {
  if (expenses.value.length === 0) return
  const headers = ['Date', 'Category', 'Expense Name', 'Amount (KSh)']
  const rows = expenses.value.map(e => [
    new Date(e.created_at).toLocaleDateString(),
    `"${e.category}"`,
    `"${e.title}"`,
    parseFloat(e.amount).toFixed(2)
  ])
  const csvContent = [headers.join(','), ...rows.map(r => r.join(','))].join('\n')
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const link = document.createElement('a')
  const url = URL.createObjectURL(blob)
  link.setAttribute('href', url)
  link.setAttribute('download', `Expenses_Report_${new Date().toISOString().split('T')[0]}.csv`)
  link.style.visibility = 'hidden'
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
}

const printExpenses = () => window.print()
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

h6 {
  color: #25343d;
  font-size: 14px;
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

.text-primary {
  color: #079bb4 !important;
}

.form-label {
  color: #64737b !important;
  font-size: 11px;
}

.form-control,
.input-group-text {
  min-height: 40px;
  border: 1px solid #dfe7ea !important;
  border-radius: 3px !important;
  font-size: 12px;
  box-shadow: none !important;
}

.form-control:focus {
  border-color: #06b6d4 !important;
  box-shadow: 0 0 0 2px rgba(6,182,212,.10) !important;
}

.input-group-text {
  background: #f7f9fa !important;
  color: #65747c;
}

.btn {
  border-radius: 3px !important;
  font-size: 12px;
  font-weight: 600 !important;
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

.btn-outline-success {
  color: #16865b !important;
  border-color: #c6e7d7 !important;
}

.btn-outline-dark {
  color: #52616a !important;
  border-color: #dfe7ea !important;
}

.btn-light {
  background: #f5f8f9 !important;
  border-color: #e8edef !important;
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

.table tbody td,
.table tfoot td {
  border-color: #edf0f2;
  white-space: nowrap;
}

.table tbody tr:hover {
  background: #fafdfe;
}

.badge {
  border-radius: 2px !important;
  font-size: 10px;
  font-weight: 600;
}

.text-danger {
  color: #c34444 !important;
}

.text-success {
  color: #16865b !important;
}

.dropdown-hover:hover {
  background: #eaf9fb !important;
  color: #078da6 !important;
}

.position-absolute.bg-white {
  border: 1px solid #e5edef !important;
  border-radius: 3px !important;
  box-shadow: 0 8px 22px rgba(20,40,50,.10) !important;
}

.modal-content {
  border: 1px solid #e5ebee !important;
  border-radius: 5px !important;
  box-shadow: 0 12px 35px rgba(20,40,50,.12) !important;
}

.modal-content .rounded-circle {
  border-radius: 4px !important;
}

@media (max-width: 768px) {
  .bg-light.min-vh-100 {
    padding: 16px 12px !important;
  }

  .bg-white.border.rounded-3.p-4 {
    padding: 16px !important;
  }

  .table th,
  .table td {
    padding: 13px !important;
  }
}

@media print {
  .bg-light.min-vh-100 {
    background: white !important;
    padding: 0 !important;
  }

  .container-fluid {
    max-width: 100% !important;
    padding: 0 !important;
  }

  .d-print-none {
    display: none !important;
  }

  .table {
    font-size: 11px;
  }
}
</style>
