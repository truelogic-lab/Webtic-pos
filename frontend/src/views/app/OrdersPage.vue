<template>
  <div class="orders-page">
    <div class="orders-container">
      <header class="page-header">
        <div>
          <span class="eyebrow">SALES MANAGEMENT</span>
          <h1>Orders</h1>
          <p>View and track orders processed by your business.</p>
        </div>

        <router-link to="/pos/neworder" class="new-order-btn">
          <i class="ri-add-line"></i>
          New order
        </router-link>
      </header>

      <section class="orders-panel">
        <div class="panel-header">
          <div>
            <h2>Order history</h2>
            <span>{{ orders.length }} orders recorded</span>
          </div>
          <div class="live-indicator">
            <span></span>
            Order records
          </div>
        </div>

        <div v-if="orders.length" class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ORDER</th>
                <th>DATE & TIME</th>
                <th>ITEMS</th>
                <th>STATUS</th>
                <th class="amount-heading">TOTAL</th>
              </tr>
            </thead>

            <tbody>
              <template v-for="order in orders" :key="order.id">
                <tr>
                <td>
                  <span class="order-reference">{{ order.reference }}</span>
                </td>

                <td>
                  <div class="date-main">
                    {{ new Date(order.created_at).toLocaleDateString() }}
                  </div>
                  <div class="date-sub">
                    {{ new Date(order.created_at).toLocaleTimeString([], {
                      hour: '2-digit',
                      minute: '2-digit'
                    }) }}
                  </div>
                </td>

                <td>
                  <div class="items-cell">
                    <span class="items-count">
                      {{ (order.items || []).reduce((sum: number, item: any) => sum + Number(item.quantity || 0), 0) }}
                      {{ (order.items || []).reduce((sum: number, item: any) => sum + Number(item.quantity || 0), 0) === 1 ? 'item' : 'items' }}
                    </span>
                    <button
                      type="button"
                      class="details-toggle"
                      @click="toggleOrder(order.id)"
                    >
                      {{ expandedOrderId === order.id ? 'Hide items' : 'View items' }}
                      <i :class="expandedOrderId === order.id ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line'"></i>
                    </button>
                  </div>
                </td>

                <td>
                  <span
                    class="status-label"
                    :class="order.status === 'completed' ? 'completed' : 'pending'"
                  >
                    <span class="status-dot"></span>
                    {{ order.status }}
                  </span>
                </td>

                <td class="amount-cell">
                  KSh {{ parseFloat(order.total).toLocaleString() }}
                </td>
                </tr>
                <tr v-if="expandedOrderId === order.id" :key="'details-' + order.id">
                <td colspan="5" class="order-details-cell">
                  <div class="order-details">
                    <div class="details-heading">
                      <div>
                        <strong>Items in this order</strong>
                        <span>{{ order.reference }}</span>
                      </div>
                      <span class="details-item-count">
                        {{ order.items?.length || 0 }} different products
                      </span>
                    </div>

                    <div v-if="order.items?.length" class="detail-items">
                      <div
                        v-for="item in order.items"
                        :key="item.id"
                        class="detail-item"
                      >
                        <div class="detail-product">
                          <span class="detail-quantity">{{ item.quantity }}×</span>
                          <div>
                            <strong>{{ item.menu_item?.name || 'Product' }}</strong>
                            <small>KSh {{ Number(item.price || 0).toLocaleString() }} each</small>
                          </div>
                        </div>
                        <strong class="detail-line-total">
                          KSh {{ (Number(item.price || 0) * Number(item.quantity || 0)).toLocaleString() }}
                        </strong>
                      </div>
                    </div>

                    <div v-else class="no-order-items">
                      No product details available for this order.
                    </div>

                    <div class="details-total">
                      <span>Order total</span>
                      <strong>KSh {{ Number(order.total || 0).toLocaleString() }}</strong>
                    </div>
                  </div>
                </td>
              </tr>
              </template>
            </tbody>
          </table>
        </div>

        <div v-else class="empty-state">
          <div class="empty-icon">
            <i class="ri-file-list-3-line"></i>
          </div>
          <h3>No orders yet</h3>
          <p>Orders created through the Point of Sale will appear here.</p>
          <router-link to="/pos/neworder" class="empty-action">
            Create your first order
          </router-link>
        </div>

        <div class="panel-footer" v-if="orders.length">
          Showing {{ orders.length }} orders
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const orders = ref<any[]>([])

const expandedOrderId = ref<number | null>(null)

const toggleOrder = (id: number) => {
  expandedOrderId.value = expandedOrderId.value === id ? null : id
}


onMounted(async () => {
  try {
    const res = await api.get('/orders')
    orders.value = res.data
  } catch (err) {
    showAlert('Failed to load orders', 'danger')
  }
})
</script>

<style scoped>
.orders-page {
  min-height: 100vh;
  background: #f7f9fa;
  padding: 34px;
  color: #17252b;
}

.orders-container {
  max-width: 1250px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 30px;
}

.eyebrow {
  color: #0891a8;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.2px;
}

.page-header h1 {
  margin: 7px 0 5px;
  font-size: 27px;
  font-weight: 700;
  letter-spacing: -0.7px;
}

.page-header p {
  margin: 0;
  color: #7a898e;
  font-size: 14px;
}

.new-order-btn {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  padding: 11px 17px;
  background: #0891a8;
  color: white;
  text-decoration: none;
  font-size: 13px;
  font-weight: 600;
  border-radius: 5px;
  transition: background 0.2s;
}

.new-order-btn:hover {
  background: #08798c;
  color: white;
}

.orders-panel {
  background: #fff;
  border: 1px solid #e7edef;
}

.panel-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 21px 24px;
  border-bottom: 1px solid #edf1f2;
}

.panel-header h2 {
  margin: 0 0 5px;
  font-size: 15px;
  font-weight: 700;
}

.panel-header > div:first-child span {
  color: #89969a;
  font-size: 12px;
}

.live-indicator {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #7a898e;
  font-size: 12px;
}

.live-indicator span {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #0891a8;
}

.table-wrap {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  white-space: nowrap;
}

thead {
  background: #fafcfc;
}

th {
  padding: 14px 24px;
  color: #829095;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.7px;
  text-align: left;
  border-bottom: 1px solid #edf1f2;
}

td {
  padding: 17px 24px;
  border-bottom: 1px solid #f0f3f4;
  font-size: 13px;
}

tbody tr:last-child td {
  border-bottom: none;
}

tbody tr:hover {
  background: #fbfdfd;
}

.order-reference {
  color: #07869b;
  font-weight: 700;
}

.date-main {
  color: #26383e;
  font-weight: 600;
}

.date-sub {
  margin-top: 4px;
  color: #94a0a4;
  font-size: 11px;
}

.items-cell {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 7px;
}

.details-toggle {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 0;
  border: 0;
  background: transparent;
  color: #07869b;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
}

.details-toggle:hover {
  color: #075f6d;
}

.order-details-cell {
  padding: 0 !important;
  background: #f8fafb;
}

.order-details {
  padding: 20px 24px 22px;
  border-bottom: 1px solid #e9eef0;
}

.details-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.details-heading > div {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.details-heading strong {
  color: #26383e;
  font-size: 13px;
}

.details-heading span,
.details-item-count {
  color: #89969a;
  font-size: 11px;
}

.detail-items {
  max-width: 850px;
  border-top: 1px solid #e9eef0;
}

.detail-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
  padding: 12px 0;
  border-bottom: 1px solid #e9eef0;
}

.detail-product {
  display: flex;
  align-items: center;
  gap: 13px;
}

.detail-quantity {
  min-width: 35px;
  color: #303941;
  font-size: 14px;
  font-weight: 750;
}

.detail-product > div {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.detail-product strong {
  color: #303941;
  font-size: 13px;
  font-weight: 600;
}

.detail-product small {
  color: #89969a;
  font-size: 11px;
}

.detail-line-total {
  color: #26383e;
  font-size: 13px;
  white-space: nowrap;
}

.details-total {
  display: flex;
  justify-content: space-between;
  align-items: center;
  max-width: 850px;
  padding-top: 14px;
  color: #68777c;
  font-size: 12px;
}

.details-total strong {
  color: #26383e;
  font-size: 14px;
}

.no-order-items {
  padding: 15px 0;
  color: #89969a;
  font-size: 12px;
}

.items-count {
  color: #64747a;
}

.status-label {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 5px 9px;
  font-size: 11px;
  font-weight: 600;
  text-transform: capitalize;
}

.status-label.completed {
  color: #16845b;
  background: #edf8f2;
}

.status-label.pending {
  color: #a66c17;
  background: #fff7e9;
}

.status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

.amount-heading,
.amount-cell {
  text-align: right;
}

.amount-cell {
  color: #26383e;
  font-weight: 700;
}

.panel-footer {
  padding: 14px 24px;
  border-top: 1px solid #edf1f2;
  color: #89969a;
  font-size: 11px;
}

.empty-state {
  padding: 65px 20px;
  text-align: center;
}

.empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  background: #eff8f9;
  color: #0891a8;
  font-size: 24px;
  margin-bottom: 16px;
}

.empty-state h3 {
  margin: 0 0 7px;
  font-size: 16px;
  font-weight: 700;
}

.empty-state p {
  margin: 0 0 18px;
  color: #89969a;
  font-size: 13px;
}

.empty-action {
  color: #07869b;
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
}

.empty-action:hover {
  text-decoration: underline;
}

@media (max-width: 768px) {
  .orders-page {
    padding: 22px 14px;
  }

  .page-header {
    align-items: flex-start;
  }

  .page-header h1 {
    font-size: 23px;
  }

  .new-order-btn {
    padding: 10px 12px;
    white-space: nowrap;
  }

  .panel-header {
    padding: 17px;
  }

  th,
  td {
    padding-left: 16px;
    padding-right: 16px;
  }
}

@media (max-width: 480px) {
  .page-header {
    flex-direction: column;
  }
}
</style>
