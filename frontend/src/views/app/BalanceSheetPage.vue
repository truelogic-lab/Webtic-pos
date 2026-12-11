<template>
  <div class="balance-page">
    <div class="container-fluid balance-container">

      <div class="page-toolbar d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 d-print-none">
        <div>
          <h2>Balance Sheet</h2>
          <p>Statement of Financial Position</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          <input
            type="date"
            class="form-control form-control-sm"
            v-model="asOf"
          />
          <button
            class="btn btn-outline-secondary btn-sm"
            @click="fetchSheet"
            :disabled="loading"
          >
            Refresh
          </button>
          <button class="btn btn-dark btn-sm" @click="printReport">
            Print
          </button>
        </div>
      </div>

      <div v-if="loading" class="text-center py-5 d-print-none">
        <div class="spinner-border text-secondary"></div>
        <p class="text-muted small mt-3">Loading balance sheet...</p>
      </div>

      <div v-else-if="data" class="financial-statement">

        <div class="statement-header">
          <h3>{{ settings.company_name }}</h3>
          <h4>BALANCE SHEET</h4>
          <p>Statement of Financial Position</p>
          <p class="statement-date">
            As at {{ formatDate(data.as_of) }}
          </p>
        </div>

        <table class="balance-table">
          <thead>
            <tr>
              <th>ACCOUNT</th>
              <th class="amount-heading">AMOUNT (KSh)</th>
            </tr>
          </thead>

          <tbody>
            <tr class="section-row">
              <td colspan="2">ASSETS</td>
            </tr>

            <tr v-for="account in data.assets.accounts" :key="account.id">
              <td>
                <span class="account-code">{{ account.code }}</span>
                {{ account.name }}
              </td>
              <td class="amount">{{ formatCurrency(account.balance) }}</td>
            </tr>

            <tr v-if="!data.assets.accounts.length">
              <td colspan="2" class="empty-row">No asset balances recorded.</td>
            </tr>

            <tr class="total-row">
              <td>TOTAL ASSETS</td>
              <td class="amount">{{ formatCurrency(data.total_assets) }}</td>
            </tr>

            <tr class="section-row">
              <td colspan="2">LIABILITIES</td>
            </tr>

            <tr v-for="account in data.liabilities.accounts" :key="account.id">
              <td>
                <span class="account-code">{{ account.code }}</span>
                {{ account.name }}
              </td>
              <td class="amount">{{ formatCurrency(account.balance) }}</td>
            </tr>

            <tr v-if="!data.liabilities.accounts.length">
              <td colspan="2" class="empty-row">No liability balances recorded.</td>
            </tr>

            <tr class="total-row">
              <td>TOTAL LIABILITIES</td>
              <td class="amount">{{ formatCurrency(data.total_liabilities) }}</td>
            </tr>

            <tr class="section-row">
              <td colspan="2">OWNER'S EQUITY</td>
            </tr>

            <tr v-for="account in data.equity.accounts" :key="account.id">
              <td>
                <span class="account-code">{{ account.code }}</span>
                {{ account.name }}
              </td>
              <td class="amount">{{ formatCurrency(account.balance) }}</td>
            </tr>

            <tr>
              <td>Current Year Profit / Loss</td>
              <td class="amount">
                {{ formatCurrency(data.equity.current_year_profit_loss) }}
              </td>
            </tr>

            <tr class="total-row">
              <td>TOTAL EQUITY</td>
              <td class="amount">{{ formatCurrency(data.equity.total) }}</td>
            </tr>

            <tr class="grand-total-row">
              <td>TOTAL LIABILITIES AND EQUITY</td>
              <td class="amount">
                {{ formatCurrency(data.total_liabilities_and_equity) }}
              </td>
            </tr>
          </tbody>
        </table>

        <div class="accounting-equation">
          <div class="equation-title">ACCOUNTING EQUATION</div>

          <div class="equation-content">
            <div>
              <span>Total Assets</span>
              <strong>{{ formatCurrency(data.total_assets) }}</strong>
            </div>

            <span class="equals">=</span>

            <div>
              <span>Liabilities + Equity</span>
              <strong>
                {{ formatCurrency(data.total_liabilities_and_equity) }}
              </strong>
            </div>
          </div>

          <div
            class="balance-status"
            :class="data.is_balanced ? 'balanced' : 'unbalanced'"
          >
            <strong>
              {{ data.is_balanced ? 'BALANCED' : 'OUT OF BALANCE' }}
            </strong>
            <span>
              Difference: KSh {{ formatCurrency(data.balance_difference) }}
            </span>
          </div>
        </div>

        <div class="statement-footer">
          <span>Generated by {{ settings.company_name }}</span>
          <span>Generated: {{ new Date(data.generated_at).toLocaleString() }}</span>
        </div>
      </div>

      <div v-else class="empty-state">
        <h5>Balance sheet unavailable</h5>
        <p>Unable to retrieve the financial statement.</p>
        <button class="btn btn-outline-secondary btn-sm" @click="fetchSheet">
          Try again
        </button>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useSettings } from '../../composables/useSettings'

const { showAlert } = useAlert()
const { settings } = useSettings()

const loading = ref(true)
const data = ref<any>(null)

const today = new Date()
const asOf = ref([
  today.getFullYear(),
  String(today.getMonth() + 1).padStart(2, '0'),
  String(today.getDate()).padStart(2, '0')
].join('-'))

const formatCurrency = (value: any) =>
  Number(value || 0).toLocaleString('en-KE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })

const formatDate = (value: string) =>
  new Date(`${value}T00:00:00`).toLocaleDateString('en-GB', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })

const printReport = () => {
  window.print()
}

const fetchSheet = async () => {
  loading.value = true

  try {
    const res = await api.get('/balance-sheet', {
      params: { as_of: asOf.value }
    })

    data.value = res.data
  } catch (err) {
    data.value = null
    showAlert('Failed to load balance sheet', 'danger')
  } finally {
    loading.value = false
  }
}

onMounted(fetchSheet)
</script>

<style scoped>
.balance-page {
  min-height: 100vh;
  padding: 30px;
  color: #26343a;
}

.balance-container {
  max-width: 1050px;
  margin: 0 auto;
}

.page-toolbar h2 {
  font-size: 23px;
  font-weight: 700;
  margin: 0 0 5px;
}

.page-toolbar p {
  margin: 0;
  color: #879298;
  font-size: 13px;
}

.financial-statement {
  max-width: 850px;
  margin: 0 auto;
  padding: 20px 0;
}

.statement-header {
  text-align: center;
  padding-bottom: 28px;
}

.statement-header h3 {
  font-size: 19px;
  font-weight: 700;
  margin-bottom: 18px;
}

.statement-header h4 {
  font-size: 16px;
  font-weight: 800;
  letter-spacing: .09em;
}

.statement-header p {
  color: #657278;
  font-size: 12px;
  margin: 4px 0;
}

.statement-date {
  font-weight: 600;
  margin-top: 10px !important;
}

.balance-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.balance-table thead th {
  padding: 12px 10px;
  border-top: 2px solid #333;
  border-bottom: 1px solid #333;
  font-size: 10px;
  letter-spacing: .07em;
  text-align: left;
}

.balance-table .amount-heading {
  text-align: right;
  width: 32%;
}

.balance-table tbody td {
  padding: 10px;
  border-bottom: 1px solid #eceeef;
}

.balance-table .amount {
  text-align: right;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.account-code {
  display: inline-block;
  min-width: 75px;
  color: #899398;
  font-size: 11px;
}

.section-row td {
  padding: 19px 10px 9px !important;
  border-bottom: 1px solid #444 !important;
  font-size: 12px;
  font-weight: 800;
  letter-spacing: .06em;
}

.total-row td {
  padding-top: 13px !important;
  padding-bottom: 13px !important;
  border-top: 1px solid #333 !important;
  border-bottom: 3px double #333 !important;
  font-weight: 800;
}

.grand-total-row td {
  padding: 15px 10px !important;
  border-top: 2px solid #333 !important;
  border-bottom: 3px double #333 !important;
  font-size: 12px;
  font-weight: 800;
}

.empty-row {
  color: #899398;
  text-align: center;
  font-style: italic;
}

.accounting-equation {
  margin-top: 28px;
  padding: 18px 0;
  border-top: 1px solid #dce1e3;
}

.equation-title {
  font-size: 10px;
  font-weight: 800;
  letter-spacing: .08em;
  color: #657278;
  margin-bottom: 14px;
}

.equation-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  flex-wrap: wrap;
}

.equation-content div {
  display: flex;
  flex-direction: column;
  gap: 5px;
  font-size: 12px;
  color: #657278;
}

.equation-content strong {
  color: #222;
  font-size: 15px;
  font-variant-numeric: tabular-nums;
}

.equals {
  font-size: 20px;
  font-weight: 700;
}

.balance-status {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-top: 20px;
  padding: 12px;
  border-radius: 6px;
  font-size: 12px;
}

.balanced {
  background: #eaf6ef;
  color: #187447;
}

.unbalanced {
  background: #fff0ef;
  color: #b42318;
}

.statement-footer {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 35px;
  padding-top: 13px;
  border-top: 1px solid #ddd;
  color: #899398;
  font-size: 10px;
}

.empty-state {
  text-align: center;
  padding: 90px 20px;
  color: #78868c;
}

@media (max-width: 767px) {
  .balance-page {
    padding: 18px 10px;
  }

  .balance-table {
    font-size: 11px;
  }

  .balance-table tbody td {
    padding: 9px 5px;
  }

  .account-code {
    min-width: 55px;
  }

  .balance-status {
    flex-direction: column;
  }

  .statement-footer {
    flex-direction: column;
  }
}

@media print {
  @page {
    size: A4;
    margin: 15mm;
  }

  .balance-page {
    padding: 0 !important;
  }

  .balance-container,
  .financial-statement {
    max-width: none;
    padding: 0;
  }

  .balance-table {
    font-size: 11px;
  }

  .balance-table tr {
    break-inside: avoid;
  }

  .accounting-equation {
    break-inside: avoid;
  }
}
</style>
