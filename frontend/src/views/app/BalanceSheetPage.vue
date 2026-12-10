<template>
  <div class="balance-page">
    <div class="container-fluid balance-container">

      <header class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 d-print-none">
        <div>
          <div class="page-eyebrow">FINANCIAL MANAGEMENT</div>
          <h2 class="page-title">Balance Sheet</h2>
          <p class="page-subtitle">A snapshot of your business's financial position.</p>
        </div>

        <button class="btn refresh-btn" @click="fetchSheet" :disabled="loading">
          <i class="ri-refresh-line me-2" :class="{ 'spin-icon': loading }"></i>
          {{ loading ? 'Refreshing...' : 'Refresh report' }}
        </button>
      </header>

      <div v-if="loading" class="loading-state">
        <div class="spinner-border text-info"></div>
        <p>Preparing your financial report...</p>
      </div>

      <div v-else-if="data" class="report">

        <section class="report-heading">
          <div class="company-mark">
            <i class="ri-building-4-line"></i>
          </div>
          <div class="report-company">
            <h3>{{ settings.company_name }}</h3>
            <p>Statement of Financial Position</p>
          </div>
          <div class="report-date">
            <span>REPORT DATE</span>
            <strong>{{ new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }) }}</strong>
          </div>
        </section>

        <section class="summary-grid">
          <div class="summary-card">
            <div class="summary-label">
              <span>Total Assets</span>
              <i class="ri-safe-2-line"></i>
            </div>
            <div class="summary-value">{{ formatCurrency(data.assets.total_assets) }}</div>
            <div class="summary-caption">Resources owned by the business</div>
          </div>

          <div class="summary-card">
            <div class="summary-label">
              <span>Total Liabilities</span>
              <i class="ri-file-list-3-line"></i>
            </div>
            <div class="summary-value">{{ formatCurrency(data.liabilities.total_liabilities) }}</div>
            <div class="summary-caption">Amounts owed by the business</div>
          </div>

          <div class="summary-card">
            <div class="summary-label">
              <span>Total Equity</span>
              <i class="ri-pie-chart-line"></i>
            </div>
            <div class="summary-value">{{ formatCurrency(data.equity) }}</div>
            <div class="summary-caption">Owner's interest in the business</div>
          </div>
        </section>

        <div class="statement-heading">
          <div>
            <h4>Financial position</h4>
            <p>Detailed breakdown of your business accounts</p>
          </div>
          <span class="statement-badge">
            <i class="ri-file-chart-line me-1"></i>
            Official statement
          </span>
        </div>

        <section class="statement-grid">

          <div class="statement-panel">
            <div class="panel-heading">
              <div class="panel-icon assets-icon">
                <i class="ri-wallet-3-line"></i>
              </div>
              <div>
                <h5>Assets</h5>
                <p>What the business owns</p>
              </div>
            </div>

            <div class="account-list">
              <div class="account-row">
                <span>Cash on Hand</span>
                <strong>{{ formatCurrency(data.assets.cash_on_hand) }}</strong>
              </div>
              <div class="account-row">
                <span>M-Pesa Balance</span>
                <strong>{{ formatCurrency(data.assets.mpesa_balance) }}</strong>
              </div>
              <div class="account-row">
                <span>Inventory Value</span>
                <strong>{{ formatCurrency(data.assets.inventory_value) }}</strong>
              </div>
              <div class="account-row">
                <span>Accounts Receivable</span>
                <strong>{{ formatCurrency(data.assets.accounts_receivable) }}</strong>
              </div>
            </div>

            <div class="total-row assets-total">
              <span>Total Assets</span>
              <strong>{{ formatCurrency(data.assets.total_assets) }}</strong>
            </div>
          </div>

          <div class="statement-column">

            <div class="statement-panel">
              <div class="panel-heading">
                <div class="panel-icon liabilities-icon">
                  <i class="ri-file-list-2-line"></i>
                </div>
                <div>
                  <h5>Liabilities</h5>
                  <p>What the business owes</p>
                </div>
              </div>

              <div class="account-list">
                <div class="account-row">
                  <span>Accounts Payable</span>
                  <strong>{{ formatCurrency(data.liabilities.accounts_payable) }}</strong>
                </div>
              </div>

              <div class="total-row">
                <span>Total Liabilities</span>
                <strong>{{ formatCurrency(data.liabilities.total_liabilities) }}</strong>
              </div>
            </div>

            <div class="statement-panel">
              <div class="panel-heading">
                <div class="panel-icon equity-icon">
                  <i class="ri-pie-chart-line"></i>
                </div>
                <div>
                  <h5>Equity</h5>
                  <p>Owner's interest in the business</p>
                </div>
              </div>

              <div class="account-list">
                <div class="account-row">
                  <span>Owner's Equity</span>
                  <strong>{{ formatCurrency(data.equity) }}</strong>
                </div>
              </div>

              <div class="total-row">
                <span>Total Equity</span>
                <strong>{{ formatCurrency(data.equity) }}</strong>
              </div>
            </div>

            <div class="combined-total">
              <span>Total Liabilities & Equity</span>
              <strong>{{ formatCurrency(data.liabilities.total_liabilities + data.equity) }}</strong>
            </div>
          </div>

        </section>

        <footer class="report-footer">
          <span>Financial statement generated by {{ settings.company_name }}</span>
          <span>Generated on {{ new Date(data.generated_at).toLocaleString() }}</span>
        </footer>
      </div>

      <div v-else class="empty-state">
        <i class="ri-file-chart-line"></i>
        <h5>Report unavailable</h5>
        <p>We couldn't load the balance sheet. Please try again.</p>
        <button class="btn refresh-btn" @click="fetchSheet">Try again</button>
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

const formatCurrency = (v: any) => Number(v || 0).toLocaleString()

const fetchSheet = async () => {
  loading.value = true
  try {
    const res = await api.get('/balance-sheet')
    data.value = res.data
  } catch (err) {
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
  padding: 32px;
  background: #f5f7f8;
  color: #24343b;
}

.balance-container {
  max-width: 1200px;
  margin: 0 auto;
}

.page-eyebrow {
  color: #1595a3;
  font-size: 10px;
  font-weight: 750;
  letter-spacing: .12em;
  margin-bottom: 7px;
}

.page-title {
  color: #1e3038;
  font-size: 25px;
  font-weight: 700;
  letter-spacing: -.6px;
  margin: 0;
}

.page-subtitle {
  color: #849198;
  font-size: 13px;
  margin: 5px 0 0;
}

.refresh-btn {
  background: #fff;
  border: 1px solid #dce5e8;
  color: #40545c;
  border-radius: 7px;
  padding: 10px 15px;
  font-size: 13px;
  font-weight: 600;
}

.refresh-btn:hover {
  border-color: #1595a3;
  color: #118795;
  background: #f8fcfc;
}

.refresh-btn:disabled {
  opacity: .65;
}

.spin-icon {
  display: inline-block;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.loading-state {
  min-height: 350px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  gap: 14px;
  color: #839198;
  font-size: 13px;
}

.report {
  background: #fff;
  border: 1px solid #e5ebed;
  border-radius: 11px;
  padding: 28px;
}

.report-heading {
  display: flex;
  align-items: center;
  gap: 14px;
  padding-bottom: 24px;
  border-bottom: 1px solid #edf1f2;
}

.company-mark {
  width: 46px;
  height: 46px;
  flex: 0 0 46px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #eaf6f7;
  color: #148d9b;
  border-radius: 9px;
  font-size: 23px;
}

.report-company {
  min-width: 0;
}

.report-company h3 {
  color: #26383f;
  font-size: 17px;
  font-weight: 700;
  margin: 0 0 4px;
}

.report-company p {
  color: #849198;
  font-size: 12px;
  margin: 0;
}

.report-date {
  margin-left: auto;
  text-align: right;
}

.report-date span {
  display: block;
  color: #9aa6ab;
  font-size: 9px;
  font-weight: 750;
  letter-spacing: .1em;
  margin-bottom: 5px;
}

.report-date strong {
  color: #40535b;
  font-size: 12px;
  font-weight: 650;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin: 23px 0 32px;
}

.summary-card {
  min-width: 0;
  padding: 17px;
  border: 1px solid #e9eef0;
  border-radius: 8px;
  background: #fff;
}

.summary-label {
  display: flex;
  justify-content: space-between;
  align-items: center;
  color: #75858c;
  font-size: 12px;
  font-weight: 600;
}

.summary-label i {
  color: #1595a3;
  font-size: 19px;
}

.summary-value {
  color: #263940;
  font-size: clamp(19px, 2.2vw, 25px);
  font-weight: 750;
  letter-spacing: -.5px;
  margin-top: 13px;
  overflow-wrap: anywhere;
}

.summary-caption {
  color: #98a4a9;
  font-size: 10px;
  margin-top: 5px;
}

.statement-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 17px;
}

.statement-heading h4 {
  color: #26383f;
  font-size: 16px;
  font-weight: 700;
  margin: 0 0 4px;
}

.statement-heading p {
  color: #8a979d;
  font-size: 11px;
  margin: 0;
}

.statement-badge {
  color: #168b98;
  background: #edf8f8;
  border-radius: 5px;
  padding: 7px 10px;
  font-size: 10px;
  font-weight: 650;
  white-space: nowrap;
}

.statement-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 18px;
  align-items: start;
}

.statement-column {
  display: flex;
  flex-direction: column;
  gap: 18px;
  min-width: 0;
}

.statement-panel {
  border: 1px solid #e8edef;
  border-radius: 8px;
  padding: 19px;
  min-width: 0;
}

.panel-heading {
  display: flex;
  align-items: center;
  gap: 11px;
  padding-bottom: 15px;
  border-bottom: 1px solid #edf1f2;
}

.panel-icon {
  width: 36px;
  height: 36px;
  flex: 0 0 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 7px;
  font-size: 18px;
}

.assets-icon {
  color: #148c9a;
  background: #eaf6f7;
}

.liabilities-icon {
  color: #b47b36;
  background: #fbf4e9;
}

.equity-icon {
  color: #588b6d;
  background: #edf6ef;
}

.panel-heading h5 {
  color: #2c3d44;
  font-size: 13px;
  font-weight: 700;
  margin: 0 0 3px;
}

.panel-heading p {
  color: #94a0a5;
  font-size: 10px;
  margin: 0;
}

.account-list {
  padding: 7px 0;
}

.account-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 11px 0;
  border-bottom: 1px solid #f0f3f4;
  font-size: 12px;
}

.account-row:last-child {
  border-bottom: 0;
}

.account-row span {
  color: #77868d;
}

.account-row strong {
  color: #35474e;
  font-weight: 650;
  text-align: right;
  overflow-wrap: anywhere;
}

.total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 14px 0 0;
  margin-top: 4px;
  border-top: 1px solid #dfe7e9;
  color: #35474e;
  font-size: 12px;
  font-weight: 700;
}

.total-row strong {
  text-align: right;
  overflow-wrap: anywhere;
}

.assets-total {
  color: #138a98;
  border-top: 2px solid #b8dfe2;
  font-size: 13px;
}

.combined-total {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 17px;
  border-radius: 7px;
  background: #f0f7f8;
  color: #23616a;
  font-size: 12px;
  font-weight: 750;
}

.combined-total strong {
  text-align: right;
  overflow-wrap: anywhere;
}

.report-footer {
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 8px;
  padding-top: 18px;
  margin-top: 25px;
  border-top: 1px solid #edf1f2;
  color: #98a4a9;
  font-size: 10px;
}

.empty-state {
  min-height: 350px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  text-align: center;
  color: #849198;
}

.empty-state > i {
  font-size: 38px;
  color: #1595a3;
  margin-bottom: 12px;
}

.empty-state h5 {
  color: #35474e;
  font-weight: 700;
}

.empty-state p {
  font-size: 12px;
}

@media (max-width: 767.98px) {
  .balance-page {
    padding: 20px 13px;
  }

  .report {
    padding: 17px;
  }

  .summary-grid {
    grid-template-columns: 1fr;
    gap: 9px;
    margin: 18px 0 25px;
  }

  .summary-card {
    padding: 13px 15px;
  }

  .summary-value {
    margin-top: 7px;
  }

  .statement-grid {
    grid-template-columns: 1fr;
  }

  .report-heading {
    align-items: flex-start;
    flex-wrap: wrap;
  }

  .report-date {
    width: 100%;
    text-align: left;
    margin-left: 60px;
  }

  .statement-heading {
    align-items: flex-start;
  }

  .statement-badge {
    font-size: 9px;
  }
}

@media print {
  @page {
    size: A4;
    margin: 14mm;
  }

  .balance-page {
    background: #fff !important;
    padding: 0 !important;
  }

  .balance-container {
    max-width: none !important;
  }

  .report {
    border: 0 !important;
    padding: 0 !important;
  }

  .summary-card,
  .statement-panel {
    break-inside: avoid;
  }

  .statement-grid {
    grid-template-columns: 1fr 1fr !important;
  }

  .summary-grid {
    grid-template-columns: repeat(3, 1fr) !important;
  }

  .report-footer {
    margin-top: 20px;
  }
}
</style>
