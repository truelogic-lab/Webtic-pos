<template>
  <div class="formulas-page">
    <div class="container-fluid formulas-container">

      <div class="page-heading">
        <h2>Costing Formulas</h2>
        <p>Understand your business numbers and run quick calculations.</p>
      </div>

      <div class="row g-5">
        <div class="col-12 col-lg-7">
          <section class="calculator-section">
            <h5 class="section-title">Profit Calculator</h5>

            <div class="row g-3 mb-4">
              <div class="col-6 col-md-3">
                <label class="form-label">Buying Price</label>
                <input type="number" class="form-control" v-model.number="calc.buyingPrice" min="0" />
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label">Selling Price</label>
                <input type="number" class="form-control" v-model.number="calc.sellingPrice" min="0" />
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label">Qty Sold</label>
                <input type="number" class="form-control" v-model.number="calc.quantity" min="0" />
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label">Expenses</label>
                <input type="number" class="form-control" v-model.number="calc.expenses" min="0" />
              </div>
            </div>

            <div class="results-list">
              <div class="result-row">
                <span>Total Sales</span>
                <strong>KSh {{ calcTotalSales.toLocaleString() }}</strong>
              </div>
              <div class="result-row">
                <span>Cost of Goods Sold</span>
                <strong>KSh {{ calcCogs.toLocaleString() }}</strong>
              </div>
              <div class="result-row">
                <span>Gross Profit</span>
                <strong>KSh {{ calcGrossProfit.toLocaleString() }}</strong>
              </div>
              <div class="result-row">
                <span>Net Profit</span>
                <strong>KSh {{ calcNetProfit.toLocaleString() }}</strong>
              </div>
            </div>

            <div class="margins">
              <p>Gross Margin: <strong>{{ calcGrossMargin }}%</strong></p>
              <p>Net Margin: <strong>{{ calcNetMargin }}%</strong></p>
            </div>
          </section>
        </div>

        <div class="col-12 col-lg-5">
          <section class="formulas-section">
            <h5 class="section-title">The Formulas</h5>

            <div class="formula-item">
              <h6>1. Cost of Goods Sold (COGS)</h6>
              <p>The total cost of the ingredients/products you sold.</p>
              <code>COGS = Buying Price × Quantity Sold</code>
            </div>

            <div class="formula-item">
              <h6>2. Gross Profit</h6>
              <p>What's left after paying for the goods.</p>
              <code>Gross Profit = Total Sales - COGS</code>
            </div>

            <div class="formula-item">
              <h6>3. Gross Margin</h6>
              <p>Profitability before overhead costs.</p>
              <code>Gross Margin = (Gross Profit / Total Sales) × 100</code>
            </div>

            <div class="formula-item">
              <h6>4. Net Profit</h6>
              <p>The true profit after all expenses.</p>
              <code>Net Profit = Gross Profit - Operating Expenses</code>
            </div>

            <div class="formula-item">
              <h6>5. Net Margin</h6>
              <p>Overall profitability of the business.</p>
              <code>Net Margin = (Net Profit / Total Sales) × 100</code>
            </div>
          </section>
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

<style scoped>
.formulas-page {
  min-height: 100vh;
  padding: 30px;
  background: transparent;
  color: var(--bs-body-color);
}

.formulas-container {
  max-width: 1200px;
  margin: 0 auto;
}

.page-heading {
  margin-bottom: 38px;
}

.page-heading h2 {
  font-size: 23px;
  font-weight: 700;
  margin-bottom: 5px;
}

.page-heading p,
.formula-item p {
  color: var(--bs-secondary-color);
  font-size: 13px;
  margin-bottom: 0;
}

.section-title {
  font-size: 17px;
  font-weight: 700;
  margin-bottom: 24px;
}

.calculator-section,
.formulas-section {
  background: transparent;
  border: 0;
  border-radius: 0;
  box-shadow: none;
  padding: 0;
}

.form-control {
  background: transparent;
  border-radius: 5px;
  min-height: 42px;
}

.form-label {
  font-size: 12px;
  font-weight: 600;
}

.results-list {
  border-top: 1px solid var(--bs-border-color);
}

.result-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
  padding: 15px 0;
  border-bottom: 1px solid var(--bs-border-color);
  font-size: 13px;
}

.result-row span {
  color: var(--bs-secondary-color);
}

.result-row strong {
  font-size: 15px;
  font-variant-numeric: tabular-nums;
}

.margins {
  display: flex;
  flex-wrap: wrap;
  gap: 25px;
  margin-top: 20px;
}

.margins p {
  margin: 0;
  font-size: 13px;
  color: var(--bs-secondary-color);
}

.margins strong {
  color: var(--bs-body-color);
}

.formula-item {
  padding: 17px 0;
  border-bottom: 1px solid var(--bs-border-color);
}

.formula-item:first-of-type {
  border-top: 1px solid var(--bs-border-color);
}

.formula-item h6 {
  font-size: 14px;
  font-weight: 700;
  margin-bottom: 6px;
}

.formula-item code {
  display: block;
  margin-top: 10px;
  padding: 8px 0;
  color: var(--bs-primary);
  background: transparent;
  font-size: 12px;
  white-space: normal;
}

@media (max-width: 767px) {
  .formulas-page {
    padding: 20px 12px;
  }

  .page-heading {
    margin-bottom: 28px;
  }

  .margins {
    gap: 12px 22px;
  }
}
</style>
