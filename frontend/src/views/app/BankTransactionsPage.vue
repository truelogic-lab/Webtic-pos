<template>
  <main class="bank-page">
    <div class="bank-container">
      <header class="page-heading">
        <div class="heading-title">
          <i class="ri-arrow-left-right-line"></i>
          <h2>Post</h2>
        </div>
        <p>Record sales, expenses, and transfers between containers.</p>
      </header>

      <div class="toolbar">
        <select v-model="branch" aria-label="Branch">
          <option value="all">All branches</option>
          <option value="main">Main Branch</option>
        </select>
        <button class="refresh-button" @click="refresh">
          <i class="ri-refresh-line"></i> Refresh
        </button>
      </div>

      <section class="balances">
        <article v-for="account in balances" :key="account.name" class="balance-card">
          <span>{{ account.name }}</span>
          <strong>{{ account.amount }}</strong>
        </article>
      </section>

      <section class="post-card">
        <h3>Post</h3>
        <div class="post-actions">
          <button
            v-for="action in actions"
            :key="action.name"
            class="post-action"
            :class="{ primary: action.name === 'Record sale' }"
            @click="openForm(action.name)"
          >
            <i :class="action.icon"></i>
            {{ action.name }}
          </button>
        </div>
      </section>

      <section class="recent-card">
        <div class="recent-heading">
          <div>
            <h3>Recent postings</h3>
            <p>Latest financial transactions and journal entries.</p>
          </div>
          <button class="recent-refresh" type="button" @click="refresh" :disabled="loading">
            <i class="ri-refresh-line" :class="{ spinning: loading }"></i>
            Refresh
          </button>
        </div>

        <div class="table-wrap">
          <table class="postings-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Journal no.</th>
                <th>Type</th>
                <th>Notes</th>
                <th class="amount">Amount</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="posting in recentPostings" :key="posting.id">
                <td class="posting-date">{{ posting.entry_date || '—' }}</td>
                <td class="posting-reference">{{ posting.reference || '—' }}</td>
                <td class="posting-type">
                  {{ String(posting.source_type || 'Journal').replaceAll('_', ' ') }}
                </td>
                <td class="posting-description">
                  {{ posting.notes || posting.description || '—' }}
                </td>
                <td class="amount posting-amount">
                  {{ format(Number(posting.amount || 0)) }}
                </td>
              </tr>

              <tr v-if="loading && !recentPostings.length">
                <td colspan="5" class="empty">
                  <i class="ri-loader-4-line spinning"></i>
                  Loading financial activity...
                </td>
              </tr>

              <tr v-else-if="!recentPostings.length">
                <td colspan="5" class="empty">
                  <i class="ri-file-list-3-line"></i>
                  <strong>No postings yet</strong>
                  <span>Financial transactions will appear here.</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

    <!-- Transaction modal -->
    <div v-if="activeForm" class="modal-backdrop" @click.self="closeForm">
      <section class="transaction-modal">
        <header class="modal-header">
          <h3>{{ modalTitle }}</h3>
          <button class="close-button" @click="closeForm">×</button>
        </header>

        <form class="modal-body" @submit.prevent="submitForm">
          <template v-if="activeForm === 'Record sale'">
            <label>Receive into
              <select v-model="form.moneyAccount" required>
                <option value="">Select account</option>
                <option v-for="account in moneyAccounts" :key="account.id" :value="String(account.id)">
                  {{ account.name }}
                </option>
              </select>
            </label>
            <label>Sale date
              <input v-model="form.date" type="date" required>
            </label>
            <label>Ref no.
              <input v-model="form.reference" placeholder="Reference number">
            </label>
            <div class="line-heading">
              <strong>Income</strong>
              <span>Income account · Description · Amount</span>
            </div>
            <div v-for="(line, index) in form.lines" :key="index" class="journal-line">
              <select v-model="line.account">
                <option value="">Income account</option>
                <option v-for="account in revenueAccounts" :key="account.id" :value="String(account.id)">
                  {{ accountLabel(account) }}
                </option>
              </select>
              <input v-model="line.description" placeholder="Description">
              <input v-model="line.amount" type="number" min="0" step="0.01" placeholder="Amount">
              <button v-if="form.lines.length > 1" type="button" class="remove-line" @click="removeLine(index)">×</button>
            </div>
            <button type="button" class="add-line" @click="addLine">＋ Add line</button>
          </template>

          <template v-else-if="activeForm === 'Expense'">
            <label>Pay from
              <select v-model="form.moneyAccount" required>
                <option value="">Select account</option>
                <option v-for="account in moneyAccounts" :key="account.id" :value="String(account.id)">
                  {{ account.name }}
                </option>
              </select>
            </label>
            <label>Expense date
              <input v-model="form.date" type="date" required>
            </label>
            <label>Ref no.
              <input v-model="form.reference" placeholder="Reference number">
            </label>
            <div class="line-heading">
              <strong>Expenses</strong>
              <span>Expense account · Description · Amount</span>
            </div>
            <div v-for="(line, index) in form.lines" :key="index" class="journal-line">
              <select v-model="line.account">
                <option value="">Expense account</option>
                <option v-for="account in expenseAccounts" :key="account.id" :value="String(account.id)">
                  {{ accountLabel(account) }}
                </option>
              </select>
              <input v-model="line.description" placeholder="Description">
              <input v-model="line.amount" type="number" min="0" step="0.01" placeholder="Amount">
              <button v-if="form.lines.length > 1" type="button" class="remove-line" @click="removeLine(index)">×</button>
            </div>
            <button type="button" class="add-line" @click="addLine">＋ Add line</button>
          </template>

          <template v-else-if="activeForm === 'Transfer'">
            <div class="notice">
              A transfer moves money between two accounts. It is not income or an expense, so profit and loss does not change.
            </div>
            <label>Transfer date
              <input v-model="form.date" type="date" required>
            </label>
            <label>Amount
              <input v-model="form.amount" type="number" min="0.01" step="0.01" required>
            </label>
            <label>Ref no.
              <input v-model="form.reference" placeholder="Reference number">
            </label>
            <label>From
              <select v-model="form.fromAccount" required>
                <option value="">Money account</option>
                <option v-for="account in moneyAccounts" :key="account.id" :value="String(account.id)">
                  {{ account.name }}
                </option>
              </select>
            </label>
            <label>To
              <select v-model="form.toAccount" required>
                <option value="">Money account</option>
                <option v-for="account in moneyAccounts" :key="account.id" :value="String(account.id)">
                  {{ account.name }}
                </option>
              </select>
            </label>
          </template>

          <template v-else-if="activeForm === 'Owner equity'">
            <label>Transaction type
              <select v-model="form.equityType" required>
                <option value="contribution">Capital contribution (money in)</option>
                <option value="draw">Owner draw (money out)</option>
              </select>
            </label>
            <label>Owner / partner
              <input v-model="form.owner" placeholder="Owner or partner name">
            </label>
            <label>Bank / cash account
              <select v-model="form.moneyAccount" required>
                <option value="">Select account</option>
                <option v-for="account in moneyAccounts" :key="account.id" :value="String(account.id)">
                  {{ account.name }}
                </option>
              </select>
            </label>
            <label>Equity account
              <select v-model="form.equityAccount" required>
                <option value="">Select equity account</option>
                <option v-for="account in equityAccounts" :key="account.id" :value="String(account.id)">
                  {{ accountLabel(account) }}
                </option>
              </select>
            </label>
            <label>Amount
              <input v-model="form.amount" type="number" min="0.01" step="0.01" required>
            </label>
            <label>Ref no.
              <input v-model="form.reference" placeholder="Reference number">
            </label>
          </template>

          <template v-else-if="activeForm === 'Journal entry'">
            <label>Journal date
              <input v-model="form.date" type="date" required>
            </label>
            <label>Reference
              <input v-model="form.reference" placeholder="Optional reference">
            </label>
            <div class="line-heading">
              <strong>Journal lines</strong>
              <span>Account · Debit · Credit</span>
            </div>
            <div v-for="(line, index) in form.lines" :key="index" class="journal-line journal-entry-line">
              <select v-model="line.account">
                <option value="">Select account</option>
                <option v-for="account in chartAccounts" :key="account.id" :value="String(account.id)">
                  {{ accountLabel(account) }}
                </option>
              </select>
              <input v-model="line.debit" type="number" min="0" step="0.01" placeholder="Debit">
              <input v-model="line.credit" type="number" min="0" step="0.01" placeholder="Credit">
              <button v-if="form.lines.length > 2" type="button" class="remove-line" @click="removeLine(index)">×</button>
            </div>
            <button type="button" class="add-line" @click="addLine">＋ Add line</button>
            <div class="totals">
              <span>Debits: {{ format(totalDebits) }}</span>
              <span>Credits: {{ format(totalCredits) }}</span>
              <strong :class="{ unbalanced: Math.abs(totalDebits-totalCredits) > 0.001 }">
                Difference: {{ format(Math.abs(totalDebits-totalCredits)) }}
              </strong>
            </div>
          </template>

          <label v-if="activeForm !== 'Journal entry'">Notes
            <input v-model="form.notes" placeholder="Add notes">
          </label>
          <label v-else>Notes / description
            <textarea v-model="form.notes" rows="2" required placeholder="Why this journal entry is being posted"></textarea>
          </label>

          <div v-if="activeForm !== 'Journal entry'" class="journal-preview">
            <span>Journal that will post</span>
            <div v-if="activeForm === 'Transfer'">
              <p>{{ form.fromAccount || 'Source account' }} — Debit</p>
              <p>{{ form.toAccount || 'Destination account' }} — Credit</p>
              <strong>{{ format(Number(form.amount) || 0) }}</strong>
            </div>
            <div v-else-if="activeForm === 'Owner equity'">
              <p>{{ form.moneyAccount || 'Money account' }}</p>
              <p>{{ form.equityAccount || 'Equity account' }}</p>
              <strong>{{ format(Number(form.amount) || 0) }}</strong>
            </div>
            <div v-else>
              <p v-for="(line,index) in form.lines" :key="index">
                {{ line.account || 'Select account' }} · {{ format(Number(line.amount) || 0) }}
              </p>
              <strong>Total: {{ format(lineTotal) }}</strong>
            </div>
          </div>

          <footer class="modal-footer">
            <button type="button" class="cancel-button" @click="closeForm">Cancel</button>
            <span class="footer-spacer"></span>
            <button type="button" class="save-new-button" @click="saveAndNew">Save and new</button>
            <button type="submit" class="save-button">Save</button>
          </footer>
        </form>
      </section>
    </div>
  </main>
</template>

<script setup lang="ts">
import { computed, reactive, ref, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const branch = ref('all')
const activeForm = ref('')
const today = new Date()
const localDate = `${today.getFullYear()}-${String(today.getMonth()+1).padStart(2,'0')}-${String(today.getDate()).padStart(2,'0')}`

const balances = ref([
  { name: 'Cash at Hand', amount: 'KSh 0.00' },
  { name: 'Mobile Money', amount: 'KSh 0.00' },
  { name: 'Bank Balance', amount: 'KSh 0.00' }
])

const recentPostings = ref<any[]>([])
const loading = ref(false)

const moneyAccounts = ref<any[]>([])
const chartAccounts = ref<any[]>([])

const revenueAccounts = computed(() =>
  chartAccounts.value.filter(account => account.type === 'revenue')
)
const expenseAccounts = computed(() =>
  chartAccounts.value.filter(account => account.type === 'expense')
)
const equityAccounts = computed(() =>
  chartAccounts.value.filter(account => account.type === 'equity')
)

const loadAccounts = async () => {
  try {
    const [financialResponse, chartResponse] = await Promise.all([
      api.get('/financial-accounts'),
      api.get('/chart-of-accounts', { params: { active: true } })
    ])

    moneyAccounts.value = (financialResponse.data?.data || [])
      .filter((account: any) => account.is_active)

    chartAccounts.value = (chartResponse.data?.data || [])
      .filter((account: any) => account.is_active)
  } catch (error: any) {
    showAlert(
      error?.response?.data?.message || 'Unable to load financial accounts.',
      'danger'
    )
  }
}

const accountLabel = (account: any) =>
  `${account.code} — ${account.name}`

const actions = [
  { name: 'Record sale', icon: 'ri-money-dollar-circle-line' },
  { name: 'Expense', icon: 'ri-wallet-3-line' },
  { name: 'Transfer', icon: 'ri-arrow-left-right-line' },
  { name: 'Owner equity', icon: 'ri-bank-line' },
  { name: 'Journal entry', icon: 'ri-book-open-line' }
]

const blankLine = () => ({
  account: '',
  description: '',
  amount: '',
  debit: '',
  credit: ''
})

const freshForm = () => ({
  date: localDate,
  reference: '',
  moneyAccount: '',
  fromAccount: '',
  toAccount: '',
  amount: '',
  notes: '',
  owner: '',
  equityType: 'contribution',
  equityAccount: '',
  lines: [blankLine()]
})

const form = reactive(freshForm())

const modalTitle = computed(() =>
  activeForm.value === 'Owner equity' ? 'Owner contribution' : activeForm.value
)

const totalDebits = computed(() =>
  form.lines.reduce((sum, line) => sum + (Number(line.debit) || 0), 0)
)
const totalCredits = computed(() =>
  form.lines.reduce((sum, line) => sum + (Number(line.credit) || 0), 0)
)
const lineTotal = computed(() =>
  form.lines.reduce((sum, line) => sum + (Number(line.amount) || 0), 0)
)

const format = (value: number) =>
  `KSh ${value.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`

const openForm = (name: string) => {
  resetForm()
  activeForm.value = name
}

const resetForm = () => {
  Object.assign(form, freshForm())
}

const closeForm = () => {
  activeForm.value = ''
}

const addLine = () => form.lines.push(blankLine())
const removeLine = (index: number) => form.lines.splice(index, 1)

const validateForm = () => {
  if (activeForm.value === 'Transfer') {
    if (form.fromAccount === form.toAccount) {
      showAlert('Choose two different money accounts.', 'warning')
      return false
    }
    if (!form.fromAccount || !form.toAccount || !(Number(form.amount) > 0)) {
      showAlert('Complete the transfer accounts and amount.', 'warning')
      return false
    }
  }

  if (activeForm.value === 'Journal entry') {
    if (form.lines.length < 2 || Math.abs(totalDebits.value-totalCredits.value) > 0.001 || totalDebits.value <= 0) {
      showAlert('Journal entries need at least two lines and equal debit and credit totals.', 'warning')
      return false
    }
    if (form.lines.some(line => !line.account || ((Number(line.debit)||0) > 0 && (Number(line.credit)||0) > 0))) {
      showAlert('Complete each journal line with one account and either a debit or credit.', 'warning')
      return false
    }
  }

  if (['Record sale','Expense'].includes(activeForm.value)) {
    if (
      !form.moneyAccount ||
      lineTotal.value <= 0 ||
      form.lines.some(line => !line.account || !(Number(line.amount) > 0) || !line.description.trim())
    ) {
      showAlert('Select the money account and complete every account, description and amount.', 'warning')
      return false
    }
  }

  if (activeForm.value === 'Owner equity' && (!form.moneyAccount || !form.equityAccount || !(Number(form.amount)>0))) {
    showAlert('Complete the owner, accounts and amount.', 'warning')
    return false
  }

  return true
}

const posting = ref(false)

const postForm = async (keepOpen = false) => {
  if (posting.value || !validateForm()) return

  let endpoint = ''
  let payload: Record<string, any> = {}

  if (activeForm.value === 'Record sale') {
    endpoint = '/bank-transactions/sales'
    payload = {
      entry_date: form.date,
      reference: form.reference || null,
      financial_account_id: Number(form.moneyAccount),
      notes: form.notes || null,
      lines: form.lines.map(line => ({
        account_id: Number(line.account),
        description: line.description,
        amount: Number(line.amount)
      }))
    }
  } else if (activeForm.value === 'Expense') {
    endpoint = '/bank-transactions/expenses'
    payload = {
      entry_date: form.date,
      reference: form.reference || null,
      financial_account_id: Number(form.moneyAccount),
      notes: form.notes || null,
      lines: form.lines.map(line => ({
        account_id: Number(line.account),
        description: line.description,
        amount: Number(line.amount)
      }))
    }
  } else if (activeForm.value === 'Transfer') {
    endpoint = '/bank-transactions/transfers'
    payload = {
      entry_date: form.date,
      reference: form.reference || null,
      financial_account_id: Number(form.fromAccount),
      destination_financial_account_id: Number(form.toAccount),
      amount: Number(form.amount),
      description: form.notes || 'Transfer between financial accounts',
      notes: form.notes || null
    }
  } else if (activeForm.value === 'Owner equity') {
    endpoint = '/bank-transactions/owner-equity'
    payload = {
      entry_date: form.date,
      reference: form.reference || null,
      financial_account_id: Number(form.moneyAccount),
      equity_account_id: Number(form.equityAccount),
      equity_type: form.equityType,
      amount: Number(form.amount),
      description: form.equityType === 'contribution'
        ? 'Owner capital contribution'
        : 'Owner drawing',
      notes: [form.owner, form.notes].filter(Boolean).join(' - ') || null
    }
  } else if (activeForm.value === 'Journal entry') {
    endpoint = '/bank-transactions/journal-entries'
    payload = {
      entry_date: form.date,
      reference: form.reference || null,
      description: form.notes,
      notes: form.notes,
      lines: form.lines.map(line => ({
        account_id: Number(line.account),
        debit: Number(line.debit) || 0,
        credit: Number(line.credit) || 0,
        description: null
      }))
    }
  }

  if (!endpoint) return

  posting.value = true

  try {
    await api.post(endpoint, payload)
    showAlert('Transaction posted successfully.', 'success')

    await Promise.all([loadOverview(), loadAccounts()])

    if (keepOpen) {
      resetForm()
    } else {
      closeForm()
      resetForm()
    }
  } catch (error: any) {
    const errors = error?.response?.data?.errors
    const firstError = errors
      ? Object.values(errors).flat()[0]
      : null

    showAlert(
      String(firstError || error?.response?.data?.message || 'Unable to post transaction.'),
      'danger'
    )
  } finally {
    posting.value = false
  }
}
const submitForm = () => postForm(false)

const saveAndNew = () => postForm(true)

const loadOverview = async () => {
  loading.value = true

  try {
    const response = await api.get('/bank-transactions/overview')
    const data = response.data

    balances.value = [
      {
        name: 'Cash at Hand',
        amount: format(Number(data.summary?.cash_at_hand || 0))
      },
      {
        name: 'Mobile Money',
        amount: format(Number(data.summary?.mobile_money || 0))
      },
      {
        name: 'Bank Balance',
        amount: format(Number(data.summary?.bank_balance || 0))
      }
    ]

    recentPostings.value = data.recent_postings || []
  } catch (error: any) {
    showAlert(
      error?.response?.data?.message || 'Unable to load bank transactions.',
      'danger'
    )
  } finally {
    loading.value = false
  }
}

const refresh = () => loadOverview()

onMounted(() => {
  loadOverview()
  loadAccounts()
})
</script>

<style scoped>
.bank-page{min-height:100vh;padding:28px;background:#f8fafb;color:#26343b}
.bank-container{max-width:1400px;margin:auto}
.page-heading{margin-bottom:27px}
.heading-title{display:flex;align-items:center;gap:12px}
.heading-title i{color:#0bbdb7;font-size:29px}
.heading-title h2{margin:0;color:#171d22;font-size:27px;font-weight:700}
.page-heading>p{margin:9px 0 0;color:#68757c;font-size:16px}
.toolbar{display:flex;gap:12px;margin-bottom:30px}
.toolbar select{width:335px;max-width:70%;height:52px;padding:0 16px;border:1px solid #e0e6e8;border-radius:9px;background:white;color:#35434a}
.refresh-button{height:52px;padding:0 18px;border:1px solid #a8e5e1;border-radius:9px;background:#e8faf9;color:#0bb5af;font-weight:650}
.balances{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-bottom:30px}
.balance-card{min-height:150px;padding:31px;border:1px solid #dcefeb;border-radius:17px;background:white;box-shadow:0 2px 5px #18414112}
.balance-card span{display:block;margin-bottom:13px;color:#7b8185;font-size:17px}
.balance-card strong{color:#0bbdb7;font-size:29px}
.post-card,.recent-card{padding:27px 30px;margin-bottom:25px;border:1px solid #e7ebed;border-radius:17px;background:white;box-shadow:0 2px 5px #192d370d}
.post-card h3,.recent-heading h3{margin:0;font-size:20px;font-weight:700}
.post-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:34px}
.post-action{display:inline-flex;align-items:center;gap:11px;min-height:53px;padding:0 18px;border:1px solid #a8e5e1;border-radius:10px;background:#e8faf9;color:#0bb5af;font-weight:650}
.post-action i{font-size:20px}
.post-action.primary{border-color:#0bbdb7;background:#0bbdb7;color:white}
.recent-heading{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:23px}
.recent-heading h3{margin:0;color:#202d33;font-size:20px;font-weight:750;letter-spacing:-.3px}
.recent-heading{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:17px}
.recent-heading h3{margin:0;color:#263238;font-size:18px;font-weight:650;letter-spacing:-.3px}
.recent-heading p{margin:5px 0 0;color:#899499;font-size:12px}
.recent-refresh{display:inline-flex;align-items:center;gap:7px;min-height:36px;padding:0 12px;border:1px solid #dfe6e7;border-radius:4px;background:#fff;color:#087f91;font-size:12px;font-weight:600}
.recent-refresh:disabled{opacity:.6;cursor:wait}
.recent-refresh i{font-size:15px}
.table-wrap{width:100%;overflow-x:auto}
.postings-table{width:100%;min-width:680px;border-collapse:collapse;text-align:left}
.postings-table th{padding:12px 14px;border-bottom:1px solid #e7ebec;background:#fafcfc;color:#899499;font-size:10px;font-weight:700;letter-spacing:.65px;text-transform:uppercase;white-space:nowrap}
.postings-table td{height:56px;padding:12px 14px;border-bottom:1px solid #edf0f0;color:#536168;font-size:12px;vertical-align:middle}
.postings-table tbody tr:last-child td{border-bottom:0}
.postings-table tbody tr:hover{background:#fafcfc}
.posting-date{color:#7c898e!important;white-space:nowrap}
.posting-reference{color:#087f91!important;font-size:11px!important;font-weight:650!important;white-space:nowrap}
.posting-type{text-transform:capitalize;white-space:nowrap}
.posting-description{max-width:320px;color:#77858a!important;line-height:1.5}
.posting-amount{color:#35434a!important;font-weight:650!important;font-variant-numeric:tabular-nums;white-space:nowrap}
.amount{text-align:right}
.empty{height:145px;text-align:center;color:#899499!important;font-size:12px!important}
.empty i,.empty strong,.empty span{display:block}
.empty i{margin-bottom:8px;color:#9aabad;font-size:25px}
.empty strong{color:#536168;font-size:13px}
.empty span{margin-top:5px;color:#899499;font-size:11px}
.spinning{animation:posting-spin 1s linear infinite}
@keyframes posting-spin{to{transform:rotate(360deg)}}
.modal-backdrop{position:fixed;inset:0;z-index:2000;display:flex;align-items:center;justify-content:center;padding:18px;background:#10182080}
.transaction-modal{width:100%;max-width:570px;max-height:92vh;display:flex;flex-direction:column;overflow:hidden;border-radius:13px;background:#fff;box-shadow:0 15px 50px #0003}
.modal-header{display:flex;align-items:center;justify-content:space-between;padding:17px 20px;border-bottom:1px solid #e9eeee;background:#e9fbf9}
.modal-header h3{margin:0;color:#19bdb3;font-size:19px;font-weight:700}
.close-button{border:0;background:none;color:#6b777d;font-size:28px;line-height:1}
.modal-body{overflow-y:auto;padding:19px}
.modal-body label{display:block;margin-bottom:16px;color:#78848a;font-size:12px}
.modal-body input,.modal-body select,.modal-body textarea{display:block;width:100%;min-height:43px;margin-top:7px;padding:9px 12px;border:1px solid #dfe5e7;border-radius:7px;background:#fff;color:#26343b;font-size:14px}
.modal-body textarea{resize:vertical}
.line-heading{display:flex;flex-direction:column;gap:5px;margin:18px 0 9px;color:#6e7b81;font-size:12px}
.line-heading strong{color:#35454c;font-size:14px}
.journal-line{display:grid;grid-template-columns:minmax(120px,1fr) minmax(75px,.65fr) minmax(75px,.55fr) 25px;gap:7px;margin-bottom:9px}
.journal-line input,.journal-line select{min-width:0;margin:0;padding:8px;font-size:12px}
.journal-entry-line{grid-template-columns:minmax(125px,1fr) minmax(75px,.55fr) minmax(75px,.55fr) 25px}
.remove-line{border:0;background:none;color:#bd5151;font-size:20px}
.add-line{margin:5px 0 17px;border:0;background:none;color:#16b9ad;font-weight:600}
.notice{margin-bottom:17px;padding:12px;border:1px solid #f0dfb9;border-radius:8px;background:#fff8e9;color:#89633b;font-size:13px;line-height:1.5}
.journal-preview{margin:18px 0;padding:14px;border:1px solid #e8eded;border-radius:9px;background:#fafcfc;color:#758188;font-size:12px}
.journal-preview p{margin:7px 0;color:#46565d}
.journal-preview strong{display:block;margin-top:9px;color:#34454c}
.totals{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;padding:12px 0;color:#55666d;font-size:12px}
.totals .unbalanced{color:#c34b4b}
.modal-footer{display:flex;align-items:center;gap:9px;margin:20px -19px -19px;padding:14px 18px;border-top:1px solid #edf0f0}
.modal-footer button{min-height:42px;padding:0 14px;border-radius:7px;font-size:13px;font-weight:650}
.cancel-button{border:0;background:white;color:#bd4c58}
.footer-spacer{flex:1}
.save-new-button{border:1px solid #c3eeea;background:#effbf9;color:#17b8ae}
.save-button{border:1px solid #0bbdb7;background:#0bbdb7;color:white}
@media(max-width:767px){
 .bank-page{padding:24px 15px}
 .heading-title h2{font-size:25px}
 .page-heading>p{font-size:15px;line-height:1.5}
 .toolbar{margin-bottom:37px}
 .toolbar select{flex:1;width:auto;min-width:0;height:56px}
 .refresh-button{height:56px;padding:0 13px}
 .balances{grid-template-columns:1fr;gap:18px;margin-bottom:37px}
 .balance-card{min-height:180px;padding:38px 39px;border-radius:21px}
 .post-card,.recent-card{padding:22px 17px;border-radius:5px}
 .post-actions{gap:11px;margin-top:35px}
 .post-action{min-height:54px;padding:0 14px;font-size:14px}
 .recent-heading{align-items:flex-start}
 .recent-heading h3{font-size:18px}
 .recent-heading p{max-width:235px;font-size:12px}
 .recent-refresh{min-height:36px;padding:0 10px;font-size:11px}
 .postings-table{min-width:720px}
 .postings-table th{padding:0 13px}
 .postings-table td{padding:12px 13px}
 .recent-footer{font-size:10px}
 .transaction-modal{max-height:94vh}
 .modal-body{padding:15px}
 .journal-line{grid-template-columns:minmax(110px,1fr) minmax(65px,.6fr) minmax(65px,.55fr) 20px;gap:5px}
 .journal-line input,.journal-line select{font-size:11px;padding:7px 5px}
 .modal-footer{margin:18px -15px -15px;padding:12px 10px;gap:5px}
 .modal-footer button{padding:0 9px;font-size:12px}
}
</style>
