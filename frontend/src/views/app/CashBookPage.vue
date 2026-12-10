<template>
  <main class="cashbook-page">
    <div class="cashbook-container">

      <header class="page-header">
        <div>
          <h2>Cash In / Cash Out</h2>
          <p>Record money received and money spent by your business.</p>
        </div>
        <span class="live-label">CASHBOOK</span>
      </header>

      <div v-if="loading" class="loading-state">
        <span class="spinner-border spinner-border-sm"></span>
        Loading cashbook...
      </div>

      <template v-else>
        <section class="entry-section">
          <div class="section-heading">
            <div>
              <h5>{{ editingEntryId ? 'Edit cashbook entry' : 'New cashbook entry' }}</h5>
              <p>{{ editingEntryId ? 'Update the transaction details and save your changes.' : 'Enter the transaction details and attach its supporting bill.' }}</p>
            </div>
          </div>

          <form @submit.prevent="saveEntry">
            <div class="type-switch">
              <button
                type="button"
                :class="{ active: form.type === 'in' }"
                @click="form.type = 'in'"
              >
                <i class="ri-arrow-down-circle-line"></i>
                Cash In
              </button>

              <button
                type="button"
                :class="{ active: form.type === 'out' }"
                @click="form.type = 'out'"
              >
                <i class="ri-arrow-up-circle-line"></i>
                Cash Out
              </button>
            </div>

            <div class="form-grid">
              <div class="field">
                <label>Transaction date</label>
                <input v-model="form.entry_date" type="date" required />
              </div>

              <div class="field">
                <label>Amount (KSh)</label>
                <input
                  v-model.number="form.amount"
                  type="number"
                  min="0.01"
                  step="0.01"
                  placeholder="0.00"
                  required
                />
              </div>

              <div class="field field-wide">
                <label>Note / Description</label>
                <input
                  v-model="form.note"
                  type="text"
                  maxlength="2000"
                  placeholder="What is this transaction for?"
                />
              </div>

              <div class="field field-wide">
                <label>Upload bill or receipt</label>
                <input
                  ref="receiptInput"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  @change="handleReceipt"
                />
                <small>JPG, PNG or WEBP. Maximum file size: 5MB.</small>
                <span v-if="receipt" class="selected-file">
                  <i class="ri-image-line"></i>
                  {{ receipt.name }}
                  <button type="button" @click="clearReceipt">Remove</button>
                </span>
                <span v-if="editingReceiptPath && !receipt" class="selected-file">
                  <i class="ri-attachment-line"></i>
                  Existing receipt attached.
                  <button type="button" @click="downloadEditingReceipt">Download current receipt</button>
                </span>
                <small v-if="editingEntryId">Leave the upload empty to keep the existing receipt.</small>
              </div>
            </div>

            <div class="items-heading">
              <div>
                <h5>Transaction items</h5>
                <p>Add the individual items shown on the bill.</p>
              </div>
              <button type="button" class="add-row-button" @click="addItem">
                <i class="ri-add-line"></i> Add item
              </button>
            </div>

            <div class="items-table-wrap">
              <table class="items-table">
                <thead>
                  <tr>
                    <th>Item name</th>
                    <th>Quantity</th>
                    <th>Unit</th>
                    <th>Rate (KSh)</th>
                    <th class="text-end">Total (KSh)</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, index) in items" :key="index">
                    <td>
                      <input
                        v-model="item.item_name"
                        type="text"
                        placeholder="Item name"
                        required
                      />
                    </td>
                    <td>
                      <input
                        v-model.number="item.quantity"
                        type="number"
                        min="0.001"
                        step="0.001"
                        required
                      />
                    </td>
                    <td>
                      <input
                        v-model="item.unit"
                        type="text"
                        placeholder="e.g. kg"
                        required
                      />
                    </td>
                    <td>
                      <input
                        v-model.number="item.rate"
                        type="number"
                        min="0"
                        step="0.01"
                        required
                      />
                    </td>
                    <td class="text-end item-total">
                      {{ money(lineTotal(item)) }}
                    </td>
                    <td>
                      <button
                        v-if="items.length > 1"
                        type="button"
                        class="remove-row"
                        title="Remove item"
                        @click="removeItem(index)"
                      >
                        <i class="ri-delete-bin-line"></i>
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="totals-line">
              <span>Items total</span>
              <strong>KSh {{ money(itemsTotal) }}</strong>
            </div>

            <div class="form-footer">
              <div class="amount-check">
                <span>Entered amount</span>
                <strong>KSh {{ money(form.amount || 0) }}</strong>
                <small v-if="!amountMatches" class="mismatch">
                  Amount must match the items total.
                </small>
                <small v-else class="matched">
                  <i class="ri-checkbox-circle-line"></i> Amount matches
                </small>
              </div>

              <button
                type="submit"
                class="save-button"
                :disabled="saving || !amountMatches"
              >
                <i v-if="saving" class="spinner-border spinner-border-sm"></i>
                <i v-else class="ri-save-line"></i>
                {{ saving ? 'Saving...' : editingEntryId ? 'Save changes' : 'Save transaction' }}
              </button>
              <button
                v-if="editingEntryId"
                type="button"
                class="refresh-button"
                @click="cancelEdit"
              >
                Cancel editing
              </button>
            </div>
          </form>
        </section>

        <section class="history-section">
          <div class="section-heading">
            <div>
              <h5>Cashbook history</h5>
              <p>All recorded cash-in and cash-out transactions.</p>
            </div>
            <button class="refresh-button" type="button" @click="fetchData">
              <i class="ri-refresh-line"></i> Refresh
            </button>
          </div>

          <div class="history-table-wrap">
            <table class="history-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Type</th>
                  <th>Description</th>
                  <th>Items</th>
                  <th>Bill</th>
                  <th class="text-end">Amount</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="entry in entries" :key="entry.id">
                  <td>{{ formatDate(entry.entry_date) }}</td>
                  <td>
                    <span :class="['type-label', entry.type]">
                      {{ entry.type === 'in' ? 'Cash In' : 'Cash Out' }}
                    </span>
                  </td>
                  <td class="description-cell">
                    {{ entry.note || 'No description' }}
                  </td>
                  <td>{{ entry.items?.length || 0 }}</td>
                  <td>
                    <template v-if="entry.receipt_path">
                      <button
                        type="button"
                        class="bill-link"
                        @click="viewReceipt(entry)"
                      >
                        <i class="ri-eye-line"></i> View
                      </button>
                      <span style="margin: 0 8px; color: #cbd5d9;">|</span>
                      <button
                        type="button"
                        class="bill-link"
                        @click="downloadReceipt(entry)"
                      >
                        <i class="ri-download-line"></i> Download
                      </button>
                    </template>
                    <span v-else class="no-bill">—</span>
                  </td>
                  <td
                    class="text-end amount-cell"
                    :class="entry.type === 'in' ? 'income' : 'outgoing'"
                  >
                    {{ entry.type === 'in' ? '+' : '-' }}
                    KSh {{ money(entry.amount) }}
                  </td>
                  <td>
                    <button
                      type="button"
                      class="edit-button"
                      @click="startEdit(entry)"
                    >
                      <i class="ri-edit-line"></i> Edit
                    </button>
                  </td>
                </tr>

                <tr v-if="entries.length === 0">
                  <td colspan="7" class="empty-state">
                    No cashbook transactions recorded yet.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <footer class="cashbook-summary">
          <div>
            <span>Total Cash In</span>
            <strong class="income">
              KSh {{ money(totals.cash_in) }}
            </strong>
          </div>
          <div>
            <span>Total Cash Out</span>
            <strong class="outgoing">
              KSh {{ money(totals.cash_out) }}
            </strong>
          </div>
          <div class="balance-total">
            <span>Cashbook Balance</span>
            <strong :class="Number(totals.balance) >= 0 ? 'income' : 'outgoing'">
              KSh {{ money(totals.balance) }}
            </strong>
          </div>
        </footer>
      </template>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()

const loading = ref(true)
const saving = ref(false)
const entries = ref<any[]>([])
const receipt = ref<File | null>(null)
const receiptInput = ref<HTMLInputElement | null>(null)
const editingEntryId = ref<number | null>(null)
const editingReceiptPath = ref<string | null>(null)

const today = () => {
  const date = new Date()
  const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000)
  return localDate.toISOString().slice(0, 10)
}

const form = reactive({
  type: 'in',
  amount: null as number | null,
  note: '',
  entry_date: today()
})

const newItem = () => ({
  item_name: '',
  quantity: 1,
  unit: 'pcs',
  rate: 0
})

const items = ref([newItem()])

const totals = ref({
  cash_in: 0,
  cash_out: 0,
  balance: 0
})

const lineTotal = (item: any) =>
  Math.round((Number(item.quantity || 0) * Number(item.rate || 0) + Number.EPSILON) * 100) / 100

const itemsTotal = computed(() =>
  Math.round(items.value.reduce((sum, item) => sum + lineTotal(item), 0) * 100) / 100
)

const amountMatches = computed(() =>
  form.amount !== null &&
  Number(form.amount) > 0 &&
  Math.abs(Number(form.amount) - itemsTotal.value) < 0.01
)

const money = (value: any) =>
  Number(value || 0).toLocaleString('en-KE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })

const formatDate = (value: string) => {
  if (!value) return '—'
  return new Date(`${value.slice(0, 10)}T00:00:00`).toLocaleDateString('en-KE')
}

const addItem = () => {
  items.value.push(newItem())
}

const removeItem = (index: number) => {
  items.value.splice(index, 1)
}

const handleReceipt = (event: Event) => {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0] || null

  if (!file) {
    receipt.value = null
    return
  }

  if (file.size > 5 * 1024 * 1024) {
    showAlert('Receipt image must not exceed 5MB.', 'danger')
    target.value = ''
    receipt.value = null
    return
  }

  if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
    showAlert('Please select a JPG, PNG or WEBP image.', 'danger')
    target.value = ''
    receipt.value = null
    return
  }

  receipt.value = file
}

const clearReceipt = () => {
  receipt.value = null
  if (receiptInput.value) receiptInput.value.value = ''
}

const viewReceipt = async (entry: any) => {
  if (!entry.receipt_path) return

  try {
    const response = await api.get(`/cash-book/${entry.id}/receipt`, {
      responseType: 'blob'
    })

    const blobUrl = URL.createObjectURL(response.data)
    window.open(blobUrl, '_blank')
    setTimeout(() => URL.revokeObjectURL(blobUrl), 60000)
  } catch {
    showAlert('Failed to open the receipt.', 'danger')
  }
}

const downloadReceipt = async (entry: any) => {
  if (!entry.receipt_path) return

  try {
    const response = await api.get(`/cash-book/${entry.id}/receipt`, {
      responseType: 'blob'
    })

    const blobUrl = URL.createObjectURL(response.data)
    const link = document.createElement('a')
    link.href = blobUrl
    link.download = entry.receipt_path.split('/').pop() || `cashbook-receipt-${entry.id}`
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(blobUrl)
  } catch {
    showAlert('Failed to download the receipt.', 'danger')
  }
}

const downloadEditingReceipt = async () => {
  const entry = entries.value.find(item => item.id === editingEntryId.value)
  if (entry) await downloadReceipt(entry)
}

const startEdit = (entry: any) => {
  editingEntryId.value = entry.id
  editingReceiptPath.value = entry.receipt_path || null

  form.type = entry.type
  form.amount = Number(entry.amount)
  form.note = entry.note || ''
  form.entry_date = String(entry.entry_date).slice(0, 10)

  items.value = (entry.items || []).map((item: any) => ({
    item_name: item.item_name,
    quantity: Number(item.quantity),
    unit: item.unit,
    rate: Number(item.rate)
  }))

  if (!items.value.length) items.value = [newItem()]

  clearReceipt()

  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const cancelEdit = () => {
  resetForm()
}

const fetchData = async () => {
  loading.value = true

  try {
    const response = await api.get('/cash-book')
    entries.value = response.data.entries || []
    totals.value = response.data.totals || {
      cash_in: 0,
      cash_out: 0,
      balance: 0
    }
  } catch (error) {
    showAlert('Failed to load cashbook records.', 'danger')
  } finally {
    loading.value = false
  }
}

const resetForm = () => {
  form.type = 'in'
  form.amount = null
  form.note = ''
  form.entry_date = today()
  items.value = [newItem()]
  editingEntryId.value = null
  editingReceiptPath.value = null
  clearReceipt()
}

const saveEntry = async () => {
  if (!amountMatches.value) {
    showAlert('The entered amount must match the total of the item rows.', 'danger')
    return
  }

  if (items.value.some(item =>
    !item.item_name.trim() ||
    !item.unit.trim() ||
    Number(item.quantity) <= 0 ||
    Number(item.rate) < 0
  )) {
    showAlert('Please complete all item details.', 'danger')
    return
  }

  saving.value = true

  const payload = new FormData()
  payload.append('type', form.type)
  payload.append('amount', Number(form.amount).toFixed(2))
  payload.append('entry_date', form.entry_date)
  payload.append('note', form.note)

  if (receipt.value) {
    payload.append('receipt', receipt.value)
  }

  items.value.forEach((item, index) => {
    payload.append(`items[${index}][item_name]`, item.item_name.trim())
    payload.append(`items[${index}][quantity]`, String(item.quantity))
    payload.append(`items[${index}][unit]`, item.unit.trim())
    payload.append(`items[${index}][rate]`, Number(item.rate).toFixed(2))
  })

  try {
    if (editingEntryId.value) {
      payload.append('_method', 'PUT')
      await api.post(`/cash-book/${editingEntryId.value}`, payload, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
      showAlert('Cashbook transaction updated successfully.', 'success')
    } else {
      await api.post('/cash-book', payload, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
      showAlert('Cashbook transaction saved successfully.', 'success')
    }
    resetForm()
    await fetchData()
  } catch (error: any) {
    const message = error?.response?.data?.message ||
      error?.response?.data?.errors?.amount?.[0] ||
      'Failed to save cashbook transaction.'

    showAlert(message, 'danger')
  } finally {
    saving.value = false
  }
}

onMounted(fetchData)
</script>

<style scoped>
.cashbook-page {
  min-height: 100vh;
  padding: 30px;
  background: #f7f9fa;
  color: #25343d;
}

.cashbook-container {
  width: 100%;
  max-width: 1300px;
  margin: 0 auto;
}

.page-header,
.section-heading,
.items-heading,
.form-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.page-header {
  margin-bottom: 32px;
}

.page-header h2 {
  margin: 0 0 6px;
  font-size: 24px;
  font-weight: 700;
  letter-spacing: -.6px;
}

.page-header p,
.section-heading p,
.items-heading p {
  margin: 0;
  color: #849199;
  font-size: 13px;
}

.live-label {
  color: #118b99;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 1.5px;
}

.entry-section,
.history-section {
  padding: 24px 0;
  border-top: 1px solid #e3eaed;
}

.section-heading {
  margin-bottom: 22px;
}

.section-heading h5,
.items-heading h5 {
  margin: 0 0 5px;
  font-size: 15px;
  font-weight: 700;
}

.type-switch {
  display: flex;
  gap: 24px;
  border-bottom: 1px solid #e3eaed;
  margin-bottom: 24px;
}

.type-switch button {
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: #7c8991;
  padding: 10px 3px 13px;
  font-size: 13px;
  font-weight: 650;
}

.type-switch button.active {
  color: #118b99;
  border-bottom-color: #118b99;
}

.type-switch button i {
  margin-right: 5px;
  font-size: 17px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 19px 24px;
  margin-bottom: 30px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.field-wide {
  grid-column: 1 / -1;
}

.field label {
  color: #64737b;
  font-size: 11px;
  font-weight: 700;
}

.field input {
  width: 100%;
  min-height: 42px;
  padding: 9px 12px;
  border: 1px solid #dfe7ea;
  border-radius: 3px;
  background: transparent;
  color: #25343d;
  font-size: 13px;
  outline: none;
}

.field input:focus,
.items-table input:focus {
  border-color: #06a9c4;
  box-shadow: 0 0 0 2px rgba(6, 169, 196, .09);
}

.field small {
  color: #89969d;
  font-size: 11px;
}

.selected-file {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #16865b;
  font-size: 12px;
}

.selected-file button {
  border: 0;
  background: transparent;
  color: #c34444;
  font-size: 11px;
}

.items-heading {
  margin: 28px 0 16px;
}

.add-row-button,
.refresh-button {
  border: 0;
  background: transparent;
  color: #118b99;
  font-size: 12px;
  font-weight: 700;
}

.items-table-wrap,
.history-table-wrap {
  width: 100%;
  overflow-x: auto;
}

.items-table,
.history-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}

.items-table th,
.history-table th {
  padding: 13px 12px;
  background: #edf2f4;
  color: #718087;
  font-size: 10px;
  font-weight: 750;
  letter-spacing: .4px;
  text-align: left;
  white-space: nowrap;
}

.items-table td,
.history-table td {
  padding: 11px 12px;
  border-bottom: 1px solid #e7edef;
  vertical-align: middle;
}

.items-table input {
  width: 100%;
  min-width: 75px;
  min-height: 36px;
  padding: 7px 9px;
  border: 1px solid #dfe7ea;
  border-radius: 3px;
  background: transparent;
  color: #25343d;
  font-size: 12px;
  outline: none;
}

.item-total {
  font-weight: 700;
  white-space: nowrap;
}

.remove-row {
  border: 0;
  background: transparent;
  color: #c34444;
  font-size: 16px;
}

.totals-line {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 30px;
  padding: 17px 12px;
  color: #65747c;
  font-size: 12px;
}

.totals-line strong {
  min-width: 130px;
  color: #25343d;
  text-align: right;
  font-size: 14px;
}

.form-footer {
  border-top: 1px solid #e3eaed;
  padding-top: 20px;
  margin-top: 8px;
}

.amount-check {
  display: flex;
  flex-direction: column;
  gap: 5px;
  font-size: 11px;
  color: #849199;
}

.amount-check strong {
  color: #25343d;
  font-size: 17px;
}

.mismatch {
  color: #c34444;
}

.matched {
  color: #16865b;
}

.save-button {
  min-height: 42px;
  padding: 10px 20px;
  border: 0;
  border-radius: 3px;
  background: #079eae;
  color: white;
  font-size: 12px;
  font-weight: 700;
}

.save-button:disabled {
  cursor: not-allowed;
  opacity: .45;
}

.history-section {
  margin-top: 22px;
}

.history-table th {
  background: #edf2f4;
}

.history-table td {
  color: #52616a;
}

.history-table tbody tr:hover {
  background: #f0f6f7;
}

.description-cell {
  min-width: 170px;
  color: #25343d !important;
}

.type-label {
  display: inline-block;
  padding: 5px 8px;
  font-size: 10px;
  font-weight: 700;
}

.type-label.in {
  background: #eaf7f0;
  color: #16865b;
}

.type-label.out {
  background: #fff0f0;
  color: #c34444;
}

.bill-link,
.edit-button {
  border: 0;
  padding: 0;
  background: transparent;
  color: #118b99;
  text-decoration: none;
  font-size: 12px;
  font-weight: 650;
  cursor: pointer;
  white-space: nowrap;
}

.edit-button:hover,
.bill-link:hover {
  color: #08717d;
}

.no-bill {
  color: #a1adb2;
}

.amount-cell {
  font-weight: 750;
  white-space: nowrap;
}

.income {
  color: #16865b !important;
}

.outgoing {
  color: #c34444 !important;
}

.empty-state {
  padding: 38px 12px !important;
  color: #89969d !important;
  text-align: center;
}

.cashbook-summary {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  border-top: 2px solid #25343d;
  margin-top: 25px;
  padding: 20px 0 30px;
}

.cashbook-summary div {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.cashbook-summary span {
  color: #849199;
  font-size: 11px;
  font-weight: 650;
  text-transform: uppercase;
  letter-spacing: .5px;
}

.cashbook-summary strong {
  font-size: 19px;
  font-weight: 750;
}

.balance-total {
  border-left: 1px solid #dfe7ea;
  padding-left: 22px;
}

.loading-state {
  padding: 60px 0;
  color: #849199;
  text-align: center;
  font-size: 13px;
}

.loading-state .spinner-border {
  margin-right: 8px;
  color: #079eae;
}

@media (max-width: 768px) {
  .cashbook-page {
    padding: 20px 13px;
  }

  .page-header h2 {
    font-size: 21px;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .field-wide {
    grid-column: auto;
  }

  .form-footer {
    align-items: flex-start;
    flex-direction: column;
  }

  .save-button {
    width: 100%;
  }

  .cashbook-summary {
    grid-template-columns: 1fr 1fr;
  }

  .balance-total {
    grid-column: 1 / -1;
    border-left: 0;
    border-top: 1px solid #dfe7ea;
    padding: 15px 0 0;
  }

  .items-table {
    min-width: 680px;
  }

  .history-table {
    min-width: 700px;
  }
}
</style>

