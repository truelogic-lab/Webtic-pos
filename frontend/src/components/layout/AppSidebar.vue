<template>
  <aside
    class="app-sidebar bg-white border-end d-flex flex-column"
    :style="isOpen ? 'transform: translateX(0)' : 'transform: translateX(-100%)'"
  >
    <div class="sidebar-brand p-3 border-bottom d-flex align-items-center justify-content-between">
      <router-link to="/" class="text-decoration-none d-flex align-items-center min-w-0">
        <div v-if="settings.logo_url" class="brand-logo me-2 overflow-hidden">
          <img :src="settings.logo_url" class="w-100 h-100" style="object-fit:cover" />
        </div>
        <span class="fw-bold text-dark text-truncate">{{ settings.company_name }}</span>
      </router-link>
      <button class="btn btn-sm btn-light d-lg-none" @click="$emit('close')">
        <i class="ri-close-line fs-5"></i>
      </button>
    </div>

    <div class="sidebar-scroll flex-grow-1 overflow-auto py-3">
      <ul class="nav flex-column px-3">

        <li class="nav-heading">WORKSPACE</li>

        <li v-if="currentRole === 'admin'" class="nav-item">
          <router-link to="/pos" class="nav-link" active-class="active" exact-active-class="active">
            <i class="ri-dashboard-line"></i><span>Dashboard</span>
          </router-link>
        </li>

        <li class="nav-item">
          <router-link to="/pos/neworder" class="nav-link" active-class="active">
            <i class="ri-shopping-cart-2-line"></i><span>Point of Sale</span>
          </router-link>
        </li>

        <li v-if="currentRole === 'admin'" class="nav-item">
          <router-link to="/pos/orders" class="nav-link" active-class="active">
            <i class="ri-file-list-3-line"></i><span>Sales & Orders</span>
          </router-link>
        </li>

        <li class="nav-item">
          <router-link to="/pos/customer-orders" class="nav-link" active-class="active">
            <i class="ri-qr-code-line"></i><span>Customer Orders</span>
          </router-link>
        </li>

        <li class="nav-item">
          <router-link to="/pos/heldorders" class="nav-link" active-class="active">
            <i class="ri-pause-circle-line"></i><span>Held Orders</span>
          </router-link>
        </li>

        <li class="nav-item">
          <router-link to="/pos/kitchen" class="nav-link" active-class="active">
            <i class="ri-fire-line"></i><span>Kitchen Display</span>
          </router-link>
        </li>

        <li v-if="currentRole === 'admin'" class="nav-item">
          <router-link to="/pos/tables" class="nav-link" active-class="active">
            <i class="ri-layout-grid-line"></i><span>Table Management</span>
          </router-link>
        </li>

        <li class="nav-item">
          <button class="nav-link w-100 text-start border-0 bg-transparent" @click="$emit('manageRegister')">
            <i class="ri-safe-2-line"></i><span>Cash Register</span>
          </button>
        </li>

        <li class="nav-item">
          <router-link to="/pos/shifthistory" class="nav-link" active-class="active">
            <i class="ri-history-line"></i><span>Shift History</span>
          </router-link>
        </li>

        <template v-if="currentRole === 'admin'">
          <li class="nav-heading mt-4">STOCK & MENU</li>

          <li class="nav-item">
            <router-link to="/pos/menuitems" class="nav-link" active-class="active">
              <i class="ri-restaurant-line"></i><span>Menu Items</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/inventory" class="nav-link" active-class="active">
              <i class="ri-archive-stack-line"></i><span>Inventory</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/purchases" class="nav-link" active-class="active">
              <i class="ri-shopping-basket-2-line"></i><span>Purchases</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/measurementunits" class="nav-link" active-class="active">
              <i class="ri-scales-3-line"></i><span>Units of Measure</span>
            </router-link>
          </li>

          <li class="nav-heading mt-4">PEOPLE</li>

          <li class="nav-item">
            <router-link to="/pos/customers" class="nav-link" active-class="active">
              <i class="ri-user-heart-line"></i><span>Customers</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/suppliers" class="nav-link" active-class="active">
              <i class="ri-truck-line"></i><span>Suppliers</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/staff" class="nav-link" active-class="active">
              <i class="ri-team-line"></i><span>Staff & Users</span>
            </router-link>
          </li>

          <li class="nav-heading mt-4">FINANCE & REPORTS</li>

          <li class="nav-item">
            <router-link to="/pos/payments" class="nav-link" active-class="active">
              <i class="ri-bank-card-line"></i><span>Payment Records</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/expenses" class="nav-link" active-class="active">
              <i class="ri-wallet-3-line"></i><span>Expenses</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/cashbook" class="nav-link" active-class="active">
              <i class="ri-safe-2-line"></i><span>Cash In / Cash Out</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/cashflow" class="nav-link" active-class="active">
              <i class="ri-exchange-funds-line"></i><span>Cash Flow</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/reports" class="nav-link" active-class="active">
              <i class="ri-bar-chart-box-line"></i><span>Business Reports</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/dailyreport" class="nav-link" active-class="active">
              <i class="ri-calendar-check-line"></i><span>Daily Report</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/balancesheet" class="nav-link" active-class="active">
              <i class="ri-file-chart-line"></i><span>Balance Sheet</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/recipes" class="nav-link" active-class="active">
              <i class="ri-calculator-line"></i><span>Costing Formulas</span>
            </router-link>
          </li>

          <li class="nav-heading mt-4">ADMINISTRATION</li>

          <li class="nav-item">
            <router-link to="/pos/settings" class="nav-link" active-class="active">
              <i class="ri-settings-3-line"></i><span>Business Settings</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/audittrail" class="nav-link" active-class="active">
              <i class="ri-shield-check-line"></i><span>Audit Trail</span>
            </router-link>
          </li>
        </template>
      </ul>
    </div>

    <div class="sidebar-user p-3 border-top">
      <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center min-w-0">
          <div class="user-avatar me-2">
            {{ currentRole === 'admin' ? 'M' : 'C' }}
          </div>
          <div class="min-w-0">
            <div class="fw-semibold small text-dark">
              {{ currentRole === 'admin' ? 'Manager' : 'Cashier' }}
            </div>
            <div class="text-muted small">
              {{ currentRole === 'admin' ? 'Administrator' : 'Sales staff' }}
            </div>
          </div>
        </div>
        <button @click="handleLogout" class="btn btn-link text-secondary p-1" title="Log out">
          <i class="ri-logout-box-r-line fs-5"></i>
        </button>
      </div>
    </div>
  </aside>
</template>

<script setup lang="ts">
import { useAuth } from '../../composables/useAuth'
import { useSettings } from '../../composables/useSettings'
import { useRouter } from 'vue-router'

defineProps<{ isOpen: boolean }>()
defineEmits(['close', 'manageRegister'])

const router = useRouter()
const { currentRole, logout } = useAuth()
const { settings } = useSettings()

const handleLogout = async () => {
  await logout()
  router.push('/login')
}
</script>

<style scoped>
.app-sidebar {
  width: 260px;
  height: 100vh;
  position: fixed;
  inset: 0 auto 0 0;
  z-index: 1040;
  transition: transform .25s ease;
}

.brand-logo {
  width: 34px;
  height: 34px;
  flex: 0 0 34px;
  border-radius: 8px;
}

.brand-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #159eae;
  font-size: 18px;
}

.sidebar-scroll {
  scrollbar-width: thin;
  scrollbar-color: #dce5e8 transparent;
}

.nav-heading {
  list-style: none;
  padding: 10px 11px 7px;
  color: #94a2a9;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: .09em;
}

.nav-link {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  margin: 2px 0;
  border-radius: 7px;
  color: #60727b;
  font-size: 13px;
  font-weight: 500;
  text-decoration: none;
  transition: background .15s ease, color .15s ease;
}

.nav-link > i {
  width: 19px;
  flex: 0 0 19px;
  font-size: 18px;
  text-align: center;
}

.nav-link:hover {
  color: #168b99;
  background: #f3f8f9;
}

.nav-link.active {
  color: #118b99;
  background: #eaf6f7;
  font-weight: 650;
}

.sidebar-user {
  background: #fff;
}

.user-avatar {
  width: 36px;
  height: 36px;
  flex: 0 0 36px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #118b99;
  background: #eaf6f7;
  font-weight: 700;
}

@media (min-width: 992px) {
  .app-sidebar {
    transform: translateX(0) !important;
  }
}

@media (max-width: 991.98px) {
  .app-sidebar {
    transform: translateX(-100%);
  }

}
</style>
