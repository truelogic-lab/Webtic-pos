<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1000px;">
      
      <!-- Header -->
      <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <div>
          <h2 class="fw-bold mb-1">Balance Sheet</h2>
          <p class="text-secondary mb-0">Statement of Financial Position</p>
        </div>
        <button class="btn btn-outline-primary" @click="fetchSheet">
          <i class="ri-refresh-line me-1"></i> Refresh
        </button>
      </div>

      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <div v-else-if="data" class="bg-white border rounded-3 p-4 shadow-sm">
        
        <!-- Print Header -->
        <div class="text-center mb-4">
          <h4 class="fw-bold mb-1">{{ settings.company_name }}</h4>
          <p class="text-secondary mb-0">Balance Sheet as of {{ new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }) }}</p>
        </div>

        <div class="row g-0">
          
          <!-- LEFT SIDE: ASSETS -->
          <div class="col-12 col-md-6 border-end-md pe-md-4">
            <h6 class="fw-bold text-uppercase border-bottom pb-2 mb-3 text-dark">Assets</h6>
            
            <table class="table table-borderless table-sm mb-0">
              <tbody>
                <tr>
                  <td class="text-secondary ps-0">Cash on Hand</td>
                  <td class="text-end fw-medium pe-0">{{ formatCurrency(data.assets.cash_on_hand) }}</td>
                </tr>
                <tr>
                  <td class="text-secondary ps-0">M-Pesa Balance</td>
                  <td class="text-end fw-medium pe-0">{{ formatCurrency(data.assets.mpesa_balance) }}</td>
                </tr>
                <tr>
                  <td class="text-secondary ps-0">Inventory Value</td>
                  <td class="text-end fw-medium pe-0">{{ formatCurrency(data.assets.inventory_value) }}</td>
                </tr>
                <tr>
                  <td class="text-secondary ps-0">Accounts Receivable</td>
                  <td class="text-end fw-medium pe-0">{{ formatCurrency(data.assets.accounts_receivable) }}</td>
                </tr>
                <tr class="border-top border-dark">
                  <td class="fw-bold text-uppercase pt-2 ps-0">Total Assets</td>
                  <td class="text-end fw-bold pt-2 pe-0">{{ formatCurrency(data.assets.total_assets) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- RIGHT SIDE: LIABILITIES & EQUITY -->
          <div class="col-12 col-md-6 ps-md-4 mt-4 mt-md-0">
            
            <!-- Liabilities -->
            <h6 class="fw-bold text-uppercase border-bottom pb-2 mb-3 text-dark">Liabilities</h6>
            <table class="table table-borderless table-sm mb-4">
              <tbody>
                <tr>
                  <td class="text-secondary ps-0">Accounts Payable</td>
                  <td class="text-end fw-medium pe-0">{{ formatCurrency(data.liabilities.accounts_payable) }}</td>
                </tr>
                <tr class="border-top border-secondary">
                  <td class="fw-bold pt-2 ps-0">Total Liabilities</td>
                  <td class="text-end fw-bold pt-2 pe-0">{{ formatCurrency(data.liabilities.total_liabilities) }}</td>
                </tr>
              </tbody>
            </table>

            <!-- Equity -->
            <h6 class="fw-bold text-uppercase border-bottom pb-2 mb-3 text-dark">Equity</h6>
            <table class="table table-borderless table-sm mb-0">
              <tbody>
                <tr>
                  <td class="text-secondary ps-0">Owner's Equity</td>
                  <td class="text-end fw-medium pe-0">{{ formatCurrency(data.equity) }}</td>
                </tr>
                <tr class="border-top border-secondary">
                  <td class="fw-bold pt-2 ps-0">Total Equity</td>
                  <td class="text-end fw-bold pt-2 pe-0">{{ formatCurrency(data.equity) }}</td>
                </tr>
              </tbody>
            </table>

            <!-- Grand Total -->
            <div class="border-top border-dark mt-3 pt-2">
              <table class="table table-borderless table-sm mb-0">
                <tbody>
                  <tr>
                    <td class="fw-bold text-uppercase ps-0">Total Liabilities & Equity</td>
                    <td class="text-end fw-bold pe-0">{{ formatCurrency(data.liabilities.total_liabilities + data.equity) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="text-center text-secondary small mt-4 pt-3 border-top">
          Generated on {{ new Date(data.generated_at).toLocaleString() }}
        </div>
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
/* Divider for desktop layout */
@media (min-width: 768px) {
  .border-end-md {
    border-right: 1px solid #e2e8f0;
  }
}

/* Make table rows tight like Excel */
.table-sm td {
  padding-top: 0.4rem;
  padding-bottom: 0.4rem;
}
</style>
