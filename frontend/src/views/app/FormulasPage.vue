<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="mb-5">
        <h2 class="fw-bold mb-1">Formulas & Guides</h2>
        <p class="text-secondary mb-0">Understand your business numbers and run quick calculations.</p>
      </div>

      <div class="row g-4 mb-5">
        
        <!-- Calculator Card -->
        <div class="col-12 col-lg-7">
          <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 0.75rem; border-left: 4px solid #06b6d4 !important;">
            <h5 class="fw-bold mb-4">Profit Calculator</h5>
            
            <div class="row g-3 mb-4">
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold small">Buying Price</label>
                <input type="number" class="form-control" v-model.number="calc.buyingPrice" min="0" />
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold small">Selling Price</label>
                <input type="number" class="form-control" v-model.number="calc.sellingPrice" min="0" />
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold small">Qty Sold</label>
                <input type="number" class="form-control" v-model.number="calc.quantity" min="0" />
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold small">Expenses</label>
                <input type="number" class="form-control" v-model.number="calc.expenses" min="0" />
              </div>
            </div>

            <div class="row g-3 mb-4">
              <div class="col-6">
                <div class="bg-light p-3 rounded-3">
                  <p class="text-secondary small fw-semibold text-uppercase mb-1">Total Sales</p>
                  <h5 class="fw-bold mb-0">KSh {{ calcTotalSales.toLocaleString() }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="bg-danger bg-opacity-10 p-3 rounded-3">
                  <p class="text-danger small fw-semibold text-uppercase mb-1">COGS</p>
                  <h5 class="fw-bold text-danger mb-0">KSh {{ calcCogs.toLocaleString() }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="bg-success bg-opacity-10 p-3 rounded-3">
                  <p class="text-success small fw-semibold text-uppercase mb-1">Gross Profit</p>
                  <h5 class="fw-bold text-success mb-0">KSh {{ calcGrossProfit.toLocaleString() }}</h5>
                </div>
              </div>
              <div class="col-6">
                <div class="bg-primary bg-opacity-10 p-3 rounded-3">
                  <p class="text-primary small fw-semibold text-uppercase mb-1">Net Profit</p>
                  <h5 class="fw-bold text-primary mb-0">KSh {{ calcNetProfit.toLocaleString() }}</h5>
                </div>
              </div>
            </div>

            <div class="d-flex gap-2">
              <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 fw-semibold">
                Gross Margin: {{ calcGrossMargin }}%
              </span>
              <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 fw-semibold">
                Net Margin: {{ calcNetMargin }}%
              </span>
            </div>
          </div>
        </div>

        <!-- Formulas List -->
        <div class="col-12 col-lg-5">
          <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 0.75rem; border-left: 4px solid #06b6d4 !important;">
            <h5 class="fw-bold mb-4">The Formulas</h5>
            
            <div class="d-flex flex-column gap-4">
              <div>
                <h6 class="fw-bold mb-1">1. Cost of Goods Sold (COGS)</h6>
                <p class="text-secondary small mb-1">The total cost of the ingredients/products you sold.</p>
                <code class="d-block bg-light p-2 rounded small">COGS = Buying Price × Quantity Sold</code>
              </div>
              <div>
                <h6 class="fw-bold mb-1">2. Gross Profit</h6>
                <p class="text-secondary small mb-1">What's left after paying for the goods.</p>
                <code class="d-block bg-light p-2 rounded small">Gross Profit = Total Sales - COGS</code>
              </div>
              <div>
                <h6 class="fw-bold mb-1">3. Gross Margin</h6>
                <p class="text-secondary small mb-1">Profitability before overhead costs.</p>
                <code class="d-block bg-light p-2 rounded small">Gross Margin = (Gross Profit / Total Sales) × 100</code>
              </div>
              <div>
                <h6 class="fw-bold mb-1">4. Net Profit</h6>
                <p class="text-secondary small mb-1">The true profit after all expenses.</p>
                <code class="d-block bg-light p-2 rounded small">Net Profit = Gross Profit - Operating Expenses</code>
              </div>
              <div>
                <h6 class="fw-bold mb-1">5. Net Margin</h6>
                <p class="text-secondary small mb-1">Overall profitability of the business.</p>
                <code class="d-block bg-light p-2 rounded small">Net Margin = (Net Profit / Total Sales) × 100</code>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { reactive, computed } from 'vue'

const calc = reactive({
  buyingPrice: 0,
  sellingPrice: 0,
  quantity: 0,
  expenses: 0
})

const calcTotalSales = computed(() => (calc.sellingPrice || 0) * (calc.quantity || 0))
const calcCogs = computed(() => (calc.buyingPrice || 0) * (calc.quantity || 0))
const calcGrossProfit = computed(() => calcTotalSales.value - calcCogs.value)
const calcNetProfit = computed(() => calcGrossProfit.value - (calc.expenses || 0))

const calcGrossMargin = computed(() => {
  if (calcTotalSales.value <= 0) return 0
  return ((calcGrossProfit.value / calcTotalSales.value) * 100).toFixed(2)
})

const calcNetMargin = computed(() => {
  if (calcTotalSales.value <= 0) return 0
  return ((calcNetProfit.value / calcTotalSales.value) * 100).toFixed(2)
})
</script>
