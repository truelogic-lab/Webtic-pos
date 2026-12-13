<template>
  <div class="expenses-page">
    <div class="page-header">
      <div>
        <h2>Expense Manager</h2>
        <p>Track and manage your business expenses.</p>
      </div>

      <button class="add-button" @click="openExpenseModal">
        <i class="ri-add-line"></i>
        Add Expense
      </button>
    </div>

    <div class="summary-grid">
      <div class="summary-card">
        <span>Total Expenses</span>
        <strong>{{ currency }} {{ money(totalExpenses) }}</strong>
      </div>

      <div class="summary-card">
        <span>Total Entries</span>
        <strong>{{ filteredExpenses.length }}</strong>
      </div>

      <div class="summary-card">
        <span>Categories</span>
        <strong>{{ categoryCount }}</strong>
      </div>
    </div>

    <div class="filter-panel">
      <div class="filter-tabs">
        <button
          v-for="item in filters"
          :key="item.value"
          :class="{ active: dateFilter === item.value }"
          @click="dateFilter = item.value"
        >
          {{ item.label }}
        </button>
      </div>

      <input
        v-if="dateFilter === 'custom'"
        v-model="customDate"
        type="date"
        class="search-input date-filter"
      />

      <input
        v-model="search"
        type="search"
        class="search-input"
        placeholder="Search by expense name, category or description..."
      />
    </div>

    <div class="records-panel">
      <div class="records-heading">
        <div>
          <h3>Expense Records</h3>
          <p>Manage and track all your expenses in one place.</p>
        </div>

        <button class="export-button" @click="exportCSV">
          <i class="ri-file-download-line"></i>
          Export
        </button>
      </div>

      <div v-if="loading" class="empty-state">
        Loading expenses...
      </div>

      <div v-else-if="filteredExpenses.length === 0" class="empty-state">
        <i class="ri-receipt-line"></i>
        <strong>No expenses found</strong>
        <span>Try changing your search or add your first expense.</span>
      </div>

      <div v-else class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Expense No.</th>
              <th>Expense name</th>
              <th>Category</th>
              <th>Description</th>
              <th>Amount</th>
              <th>Created by</th>
              <th>Receipt</th>
              <th>Date</th>
              <th v-if="currentRole === 'admin'">Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="expense in filteredExpenses" :key="expense.id">
              <td class="expense-number">EXP-{{ expense.id }}</td>
              <td class="expense-title">{{ expense.title }}</td>
              <td>
                <span class="category-tag">{{ expense.category }}</span>
              </td>
              <td class="description-cell">
                {{ expense.description || '—' }}
              </td>
              <td class="amount-cell">
                {{ currency }} {{ money(expense.amount) }}
              </td>
              <td>{{ expense.created_by_name || '—' }}</td>
              <td>
                <a
                  v-if="expense.attachment_path"
                  href="#"
                  class="receipt-link"
                  @click.prevent="viewReceipt(expense)"
                >
                  <i class="ri-attachment-2"></i> View
                </a>
                <span v-else>—</span>
              </td>
              <td>{{ formatDate(expense.date || expense.created_at) }}</td>
              <td v-if="currentRole === 'admin'">
                <button
                  class="delete-button"
                  title="Delete expense"
                  @click="openDeleteModal(expense)"
                >
                  <i class="ri-delete-bin-line"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="filteredExpenses.length" class="records-footer">
        <span>{{ filteredExpenses.length }} expense entries</span>
        <strong>Total: {{ currency }} {{ money(totalExpenses) }}</strong>
      </div>
    </div>

    <!-- Add Expense Modal -->
    <div
      v-if="showExpenseModal"
      class="modal-backdrop"
      @click.self="closeExpenseModal"
    >
      <div class="expense-modal">
        <div class="modal-header">
          <h3>Expense</h3>
          <button class="close-button" @click="closeExpenseModal">×</button>
        </div>

        <form @submit.prevent="saveExpense(false)">
          <div class="modal-body">
            <div class="form-field">
              <label>Expense name</label>
              <input
                v-model.trim="form.title"
                type="text"
                placeholder="e.g. Transport for goods, Rent for store"
                maxlength="255"
                required
              />
              <small>Enter a name that clearly identifies this expense.</small>
            </div>

            <div class="form-field">
              <label>Category <b>*</b></label>
              <input
                v-model.trim="categorySearch"
                type="text"
                list="expense-categories"
                placeholder="e.g. transport, rent"
                required
              />
              <datalist id="expense-categories">
                <option
                  v-for="category in savedCategories"
                  :key="category.id"
                  :value="category.name"
                />
              </datalist>
            </div>

            <div class="form-field">
              <label>Description</label>
              <textarea
                v-model.trim="form.description"
                rows="2"
                maxlength="2000"
                placeholder="Brief description of the expense (optional)"
              ></textarea>
            </div>

            <div class="form-field">
              <label>Receipt or document</label>
              <input
                type="file"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                @change="handleAttachment"
              />
              <small v-if="form.attachment">
                Selected: {{ form.attachment.name }}
              </small>
              <small>Maximum file size: 5 MB.</small>
            </div>

            <div class="form-field">
              <label>Amount <b>*</b></label>
              <input
                v-model.number="form.amount"
                type="number"
                min="0.01"
                step="0.01"
                placeholder="0.00"
                required
              />
            </div>

            <div class="form-field">
              <label>Expense date <b>*</b></label>
              <input v-model="form.date" type="date" required />
            </div>

            <div class="form-field">
              <label>Payment method</label>
              <select v-model="form.payment_method">
                <option value="cash">Cash</option>
                <option value="mpesa">M-Pesa</option>
                <option value="bank">Bank</option>
              </select>
            </div>
          </div>

          <div class="modal-footer">
            <button
              type="button"
              class="cancel-button"
              @click="closeExpenseModal"
            >
              Cancel
            </button>

            <div class="footer-actions">
              <button
                type="button"
                class="save-new-button"
                :disabled="saving"
                @click="saveExpense(true)"
              >
                Save and new
              </button>

              <button type="submit" class="save-button" :disabled="saving">
                {{ saving ? 'Saving...' : 'Save' }}
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Delete Confirmation -->
    <div
      v-if="showDeleteModal"
      class="modal-backdrop"
      @click.self="showDeleteModal = false"
    >
      <div class="delete-modal">
        <div class="modal-header">
          <h3>Delete expense</h3>
          <button class="close-button" @click="showDeleteModal = false">×</button>
        </div>

        <div class="delete-body">
          <p>
            Delete <strong>{{ selectedExpense?.title }}</strong>?
          </p>
          <small>
            The accounting entry will be reversed. This action cannot be undone.
          </small>
        </div>

        <div class="modal-footer">
          <button class="cancel-button" @click="showDeleteModal = false">
            Cancel
          </button>
          <button
            class="delete-confirm-button"
            :disabled="deleting"
            @click="confirmDelete"
          >
            {{ deleting ? 'Deleting...' : 'Delete expense' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, reactive, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useAuth } from '../../composables/useAuth'

const { showAlert } = useAlert()
const { currentRole } = useAuth()

const expenses = ref<any[]>([])
const savedCategories = ref<any[]>([])
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)

const search = ref('')
const dateFilter = ref('all')
const customDate = ref(new Date().toISOString().slice(0, 10))

const showExpenseModal = ref(false)
const showDeleteModal = ref(false)
const selectedExpense = ref<any>(null)
const categorySearch = ref('')

const currency = 'KSh'

const filters = [
  { label: 'All', value: 'all' },
  { label: 'Today', value: 'today' },
  { label: 'Custom', value: 'custom' }
]

const form = reactive({
  title: '',
  category: '',
  description: '',
  amount: null as number | null,
  date: new Date().toISOString().slice(0, 10),
  payment_method: 'cash',
  attachment: null as File | null
})

const filteredExpenses = computed(() => {
  const query = search.value.trim().toLowerCase()

  return expenses.value.filter(expense => {
    const expenseDate = String(expense.date || expense.created_at || '').slice(0, 10)

    if (dateFilter.value === 'today' &&
        expenseDate !== new Date().toISOString().slice(0, 10)) {
      return false
    }

    if (dateFilter.value === 'custom' && expenseDate !== customDate.value) {
      return false
    }

    if (!query) return true

    return [
      expense.title,
      expense.category,
      expense.description,
      expense.id
    ].some(value => String(value ?? '').toLowerCase().includes(query))
  })
})

const totalExpenses = computed(() =>
  filteredExpenses.value.reduce(
    (sum, expense) => sum + Number(expense.amount || 0),
    0
  )
)

const categoryCount = computed(() =>
  new Set(filteredExpenses.value.map(expense => expense.category).filter(Boolean)).size
)

const money = (value: number | string) =>
  Number(value || 0).toLocaleString('en-KE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })

const formatDate = (value: string) => {
  if (!value) return '—'
  const date = new Date(value)
  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleDateString('en-GB')
}

const viewReceipt = async (expense: any) => {
  const receiptWindow = window.open('', '_blank')

  if (!receiptWindow) {
    showAlert('Please allow pop-ups to view the receipt.', 'warning')
    return
  }

  try {
    const response = await api.get(
      `/expenses/${expense.id}/attachment`
    )

    if (!response.data?.url) {
      throw new Error('Receipt URL was not returned.')
    }

    receiptWindow.location.href = response.data.url
  } catch (error: any) {
    receiptWindow.close()
    showAlert(
      error?.response?.data?.message || 'Unable to open this receipt.',
      'danger'
    )
  }
}

const fetchData = async () => {
  loading.value = true

  try {
    const [expenseResponse, categoryResponse] = await Promise.all([
      api.get('/expenses'),
      api.get('/expense-categories')
    ])

    expenses.value = expenseResponse.data
    savedCategories.value = categoryResponse.data
  } catch {
    showAlert('Unable to load expenses. Please try again.', 'danger')
  } finally {
    loading.value = false
  }
}

const openExpenseModal = () => {
  resetForm()
  showExpenseModal.value = true
}

const closeExpenseModal = () => {
  if (saving.value) return
  showExpenseModal.value = false
}

const resetForm = () => {
  form.title = ''
  form.category = ''
  form.description = ''
  form.amount = null
  form.date = new Date().toISOString().slice(0, 10)
  form.payment_method = 'cash'
  form.attachment = null
  categorySearch.value = ''
}

const handleAttachment = (event: Event) => {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0] || null

  if (file && file.size > 5 * 1024 * 1024) {
    showAlert('The attachment must not exceed 5 MB.', 'danger')
    input.value = ''
    form.attachment = null
    return
  }

  form.attachment = file
}

const saveExpense = async (saveAndNew = false) => {
  const category = categorySearch.value.trim()

  if (!form.title.trim() || !category || !form.amount || form.amount <= 0) {
    showAlert('Please complete the expense name, category and amount.', 'danger')
    return
  }

  saving.value = true

  try {
    const data = new FormData()
    data.append('title', form.title.trim())
    data.append('category', category)
    data.append('description', form.description)
    data.append('amount', String(form.amount))
    data.append('date', form.date)
    data.append('payment_method', form.payment_method)
    data.append('icon', 'ri-receipt-line')

    if (form.attachment) {
      data.append('attachment', form.attachment)
    }

    await api.post('/expenses', data)

    showAlert('Expense recorded successfully.', 'success')
    await fetchData()

    if (saveAndNew) {
      resetForm()
    } else {
      showExpenseModal.value = false
      resetForm()
    }
  } catch (error: any) {
    const message =
      error?.response?.data?.message ||
      error?.response?.data?.errors?.accounting?.[0] ||
      'Unable to save the expense. Please check the details.'

    showAlert(message, 'danger')
  } finally {
    saving.value = false
  }
}

const openDeleteModal = (expense: any) => {
  selectedExpense.value = expense
  showDeleteModal.value = true
}

const confirmDelete = async () => {
  if (!selectedExpense.value || deleting.value) return

  deleting.value = true

  try {
    await api.delete(`/expenses/${selectedExpense.value.id}`)
    showAlert('Expense deleted successfully.', 'success')
    showDeleteModal.value = false
    selectedExpense.value = null
    await fetchData()
  } catch (error: any) {
    showAlert(
      error?.response?.data?.message || 'Unable to delete this expense.',
      'danger'
    )
  } finally {
    deleting.value = false
  }
}

const exportCSV = () => {
  if (!filteredExpenses.value.length) {
    showAlert('There are no expenses to export.', 'warning')
    return
  }

  const headers = [
    'Expense No.',
    'Expense name',
    'Category',
    'Description',
    'Amount',
    'Payment method',
    'Date'
  ]

  const escapeCSV = (value: any) =>
    `"${String(value ?? '').replace(/"/g, '""')}"`

  const rows = filteredExpenses.value.map(expense => [
    `EXP-${expense.id}`,
    expense.title,
    expense.category,
    expense.description,
    expense.amount,
    expense.payment_method,
    expense.date
  ].map(escapeCSV).join(','))

  const blob = new Blob(
    [[headers.join(','), ...rows].join('\n')],
    { type: 'text/csv;charset=utf-8;' }
  )

  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `expenses-${new Date().toISOString().slice(0, 10)}.csv`
  link.click()
  URL.revokeObjectURL(url)
}

onMounted(fetchData)
</script>

<style scoped>
.expenses-page {
  min-height: 100vh;
  padding: 28px;
  background: #f7f9fa;
  color: #26343b;
}

.page-header,
.records-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.page-header {
  margin-bottom: 24px;
}

.page-header h2 {
  margin: 0 0 5px;
  font-size: 23px;
  font-weight: 700;
}

.page-header p,
.records-heading p {
  margin: 0;
  color: #849199;
  font-size: 13px;
}

.add-button,
.save-button {
  border: 1px solid #079ba9;
  border-radius: 5px;
  background: #079ba9;
  color: white;
  padding: 11px 17px;
  font-size: 13px;
  font-weight: 600;
}

.add-button:hover,
.save-button:hover {
  background: #087f8c;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
  margin-bottom: 22px;
}

.summary-card {
  padding: 19px 21px;
  background: #fff;
  border: 1px solid #e6edef;
  border-radius: 5px;
}

.summary-card span {
  display: block;
  margin-bottom: 9px;
  color: #849199;
  font-size: 12px;
}

.summary-card strong {
  font-size: 21px;
  font-weight: 700;
}

.filter-panel,
.records-panel {
  background: white;
  border: 1px solid #e6edef;
  border-radius: 5px;
}

.filter-panel {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  padding: 15px;
  margin-bottom: 20px;
}

.filter-tabs {
  display: flex;
  gap: 5px;
}

.filter-tabs button {
  padding: 8px 13px;
  border: 0;
  border-radius: 4px;
  background: transparent;
  color: #65747c;
  font-size: 13px;
}

.filter-tabs button.active {
  background: #e8f6f7;
  color: #078b98;
  font-weight: 600;
}

.search-input {
  min-height: 39px;
  flex: 1;
  min-width: 180px;
  padding: 8px 11px;
  border: 1px solid #dfe7ea;
  border-radius: 4px;
  outline: none;
  font-size: 13px;
}

.search-input:focus,
.form-field input:focus,
.form-field textarea:focus,
.form-field select:focus {
  border-color: #079ba9;
  outline: none;
}

.date-filter {
  flex: 0 1 170px;
}

.records-heading {
  padding: 20px;
  border-bottom: 1px solid #edf0f2;
}

.records-heading h3 {
  margin: 0 0 5px;
  font-size: 16px;
  font-weight: 700;
}

.export-button {
  padding: 8px 12px;
  border: 1px solid #dfe7ea;
  border-radius: 4px;
  background: white;
  color: #52616a;
  font-size: 12px;
}

.table-wrap {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}

th {
  padding: 13px 15px;
  background: #f8fafb;
  color: #7c8991;
  text-align: left;
  font-size: 10px;
  font-weight: 700;
  white-space: nowrap;
}

td {
  padding: 14px 15px;
  border-top: 1px solid #edf0f2;
  white-space: nowrap;
}

tbody tr:hover {
  background: #fbfdfd;
}

.expense-number {
  color: #849199;
}

.expense-title {
  color: #26343b;
  font-weight: 600;
}

.category-tag {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 3px;
  background: #f1f6f7;
  color: #526d74;
}

.description-cell {
  max-width: 220px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.amount-cell {
  color: #bd4b4b;
  font-weight: 700;
}

.receipt-link {
  color: #078b98;
  text-decoration: none;
}

.delete-button {
  width: 31px;
  height: 31px;
  border: 0;
  border-radius: 4px;
  background: #fff1f1;
  color: #bd4b4b;
}

.delete-button:hover {
  background: #ffe1e1;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 48px 16px;
  color: #849199;
  text-align: center;
  font-size: 13px;
}

.empty-state i {
  font-size: 30px;
}

.empty-state strong {
  color: #34434a;
  font-size: 15px;
}

.records-footer {
  display: flex;
  justify-content: space-between;
  padding: 15px 20px;
  border-top: 1px solid #edf0f2;
  color: #65747c;
  font-size: 12px;
}

.records-footer strong {
  color: #26343b;
}

.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1060;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  background: rgba(20, 29, 34, .52);
}

.expense-modal,
.delete-modal {
  width: 100%;
  max-width: 635px;
  max-height: calc(100vh - 32px);
  overflow-y: auto;
  background: white;
  border-radius: 14px;
  box-shadow: 0 15px 45px rgba(0, 0, 0, .17);
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 17px 21px;
  border-bottom: 1px solid #dceeed;
  background: #effbfa;
}

.modal-header h3 {
  margin: 0;
  color: #079ba9;
  font-size: 21px;
  font-weight: 700;
}

.close-button {
  border: 0;
  background: transparent;
  color: #758087;
  font-size: 29px;
  line-height: 1;
}

.modal-body {
  padding: 24px 26px;
}

.form-field {
  margin-bottom: 21px;
}

.form-field:last-child {
  margin-bottom: 0;
}

.form-field label {
  display: block;
  margin-bottom: 8px;
  color: #737e84;
  font-size: 13px;
}

.form-field label b {
  color: #c34c4c;
}

.form-field input,
.form-field textarea,
.form-field select {
  display: block;
  width: 100%;
  min-height: 49px;
  padding: 10px 13px;
  border: 1px solid #dfe4e7;
  border-radius: 9px;
  background: white;
  color: #26343b;
  font-size: 14px;
}

.form-field textarea {
  resize: vertical;
}

.form-field input[type="file"] {
  padding: 10px;
}

.form-field small {
  display: block;
  margin-top: 6px;
  color: #8b969b;
  font-size: 11px;
}

.modal-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 16px 21px;
  border-top: 1px solid #edf0f2;
}

.footer-actions {
  display: flex;
  gap: 10px;
}

.cancel-button,
.save-new-button,
.delete-confirm-button {
  min-height: 43px;
  padding: 9px 16px;
  border-radius: 7px;
  font-size: 13px;
  font-weight: 600;
}

.cancel-button {
  border: 0;
  background: white;
  color: #b44242;
}

.save-new-button {
  border: 1px solid #ccebe9;
  background: #effaf9;
  color: #079ba9;
}

.save-button {
  min-width: 100px;
  min-height: 43px;
  border-radius: 7px;
}

.save-button:disabled,
.save-new-button:disabled {
  opacity: .6;
  cursor: not-allowed;
}

.delete-modal {
  max-width: 420px;
}

.delete-body {
  padding: 24px;
}

.delete-body p {
  margin-bottom: 8px;
  color: #34434a;
}

.delete-body small {
  color: #849199;
}

.delete-confirm-button {
  border: 1px solid #bd4545;
  background: #bd4545;
  color: white;
}

@media (max-width: 700px) {
  .expenses-page {
    padding: 17px 12px;
  }

  .page-header {
    align-items: flex-start;
  }

  .page-header h2 {
    font-size: 20px;
  }

  .summary-grid {
    grid-template-columns: 1fr;
    gap: 9px;
  }

  .summary-card {
    padding: 14px 16px;
  }

  .summary-card strong {
    font-size: 19px;
  }

  .filter-panel {
    align-items: stretch;
  }

  .filter-tabs {
    width: 100%;
  }

  .filter-tabs button {
    flex: 1;
  }

  .search-input,
  .date-filter {
    width: 100%;
    flex: 1 1 100%;
  }

  .records-heading {
    padding: 15px;
  }

  .modal-backdrop {
    padding: 10px;
  }

  .expense-modal {
    max-height: calc(100dvh - 20px);
    border-radius: 12px;
  }

  .modal-body {
    padding: 20px;
  }

  .modal-footer {
    padding: 13px 15px;
  }

  .footer-actions {
    gap: 6px;
  }

  .save-new-button,
  .save-button {
    padding: 9px 10px;
    font-size: 12px;
  }
}
</style>
