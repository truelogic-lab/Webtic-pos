<template>
  <div class="inventory-page">
    <div class="page-header">
      <div>
        <h2>Inventory</h2>
        <p>Monitor stock levels, inventory value and availability.</p>
      </div>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner-border spinner-border-sm text-info"></div>
      <span>Loading inventory...</span>
    </div>

    <div v-else-if="data">
      <div class="summary-grid">
        <div class="summary-item">
          <span class="summary-label">TOTAL STOCK VALUE</span>
          <strong>KSh {{ formatCurrency(data.summary?.total_stock_value) }}</strong>
        </div>

        <div class="summary-item">
          <span class="summary-label">ITEMS TRACKED</span>
          <strong>{{ data.summary?.total_items ?? 0 }}</strong>
        </div>

        <div class="summary-item">
          <span class="summary-label">LOW STOCK</span>
          <strong class="warning-value">{{ data.summary?.low_stock ?? 0 }}</strong>
        </div>

        <div class="summary-item">
          <span class="summary-label">OUT OF STOCK</span>
          <strong class="danger-value">{{ data.summary?.out_of_stock ?? 0 }}</strong>
        </div>
      </div>

      <div class="inventory-heading">
        <div>
          <h3>Stock overview</h3>
          <span>{{ data.items?.length ?? 0 }} inventory items</span>
        </div>
      </div>

      <div class="table-container">
        <div class="table-responsive">
          <table>
            <thead>
              <tr>
                <th>ITEM</th>
                <th>CATEGORY</th>
                <th class="text-end">STOCK</th>
                <th class="text-end">VALUE</th>
                <th class="text-end">DAILY SALES</th>
                <th class="text-end">RUNS OUT</th>
                <th class="text-end">STATUS</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="item in data.items" :key="item.id">
                <td>
                  <span class="item-name">{{ item.name }}</span>
                </td>

                <td class="muted-cell">{{ item.category }}</td>

                <td class="text-end stock-cell">
                  {{ item.quantity }} {{ item.unit }}
                </td>

                <td class="text-end muted-cell">
                  KSh {{ formatCurrency(item.stock_value) }}
                </td>

                <td class="text-end muted-cell">
                  {{ item.daily_velocity }} / day
                </td>

                <td class="text-end">
                  <span v-if="item.days_until_empty >= 999" class="muted-cell">
                    Never
                  </span>
                  <span
                    v-else
                    :class="item.days_until_empty <= 3 ? 'danger-value' : 'muted-cell'"
                  >
                    {{ item.days_until_empty }} days
                  </span>
                </td>

                <td class="text-end">
                  <span class="status-label" :class="getStatusClass(item.status)">
                    {{ item.status }}
                  </span>
                </td>
              </tr>

              <tr v-if="!data.items?.length">
                <td colspan="7" class="empty-state">
                  No inventory items found.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div v-else class="empty-state page-error">
      Inventory could not be loaded.
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()

const loading = ref(true)
const data = ref<any>(null)

const formatCurrency = (value: any) =>
  Number(value || 0).toLocaleString()

const getStatusClass = (status: string) => {
  if (status === 'Healthy') return 'status-healthy'
  if (status === 'Low Stock') return 'status-low'
  return 'status-out'
}

onMounted(async () => {
  try {
    const res = await api.get('/inventory')
    data.value = res.data
  } catch (err) {
    showAlert('Failed to load inventory', 'danger')
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.inventory-page {
  min-height: 100vh;
  padding: 28px;
  background: #f7f9fa;
  color: #202b33;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 28px;
}

.page-header h2 {
  margin: 0 0 5px;
  font-size: 23px;
  font-weight: 700;
  letter-spacing: -0.5px;
}

.page-header p {
  margin: 0;
  color: #7b8790;
  font-size: 13px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  border: 1px solid #e8edef;
  background: #fff;
  margin-bottom: 32px;
}

.summary-item {
  padding: 21px;
  border-right: 1px solid #e8edef;
}

.summary-item:last-child {
  border-right: 0;
}

.summary-label {
  display: block;
  color: #829099;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.7px;
  margin-bottom: 12px;
}

.summary-item strong {
  display: block;
  font-size: 22px;
  font-weight: 700;
  color: #25343d;
}

.summary-item .warning-value {
  color: #bd821c;
}

.summary-item .danger-value,
.danger-value {
  color: #d34d4d;
}

.inventory-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}

.inventory-heading h3 {
  font-size: 16px;
  font-weight: 700;
  margin: 0 0 4px;
}

.inventory-heading span {
  font-size: 12px;
  color: #89949b;
}

.table-container {
  background: #fff;
  border: 1px solid #e8edef;
}

table {
  width: 100%;
  border-collapse: collapse;
  min-width: 850px;
}

thead {
  background: #f8fafb;
}

th {
  padding: 15px 17px;
  color: #7c8991;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.5px;
  white-space: nowrap;
  border-bottom: 1px solid #e8edef;
}

td {
  padding: 16px 17px;
  font-size: 12px;
  border-bottom: 1px solid #edf0f2;
  white-space: nowrap;
}

tbody tr:last-child td {
  border-bottom: 0;
}

tbody tr:hover {
  background: #fafdfe;
}

.item-name {
  color: #25343d;
  font-weight: 600;
}

.muted-cell {
  color: #7e8b93;
}

.stock-cell {
  color: #263943;
  font-weight: 700;
}

.status-label {
  display: inline-block;
  padding: 5px 9px;
  font-size: 10px;
  font-weight: 600;
}

.status-healthy {
  color: #16865b;
  background: #eaf7f0;
}

.status-low {
  color: #a87516;
  background: #fff5df;
}

.status-out {
  color: #c34444;
  background: #fff0f0;
}

.empty-state {
  text-align: center;
  padding: 45px 20px;
  color: #87939b;
  font-size: 13px;
}

.page-error {
  background: #fff;
  border: 1px solid #e8edef;
}

.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-height: 200px;
  color: #87939b;
  font-size: 13px;
}

@media (max-width: 768px) {
  .inventory-page {
    padding: 18px 14px;
  }

  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .summary-item {
    padding: 16px;
    border-bottom: 1px solid #e8edef;
  }

  .summary-item:nth-child(2) {
    border-right: 0;
  }

  .summary-item:nth-child(3),
  .summary-item:nth-child(4) {
    border-bottom: 0;
  }

  .summary-item strong {
    font-size: 19px;
  }
}
</style>
