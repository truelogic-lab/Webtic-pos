<template>
  <aside class="bg-white border-end d-flex flex-column" style="width: 260px; height: 100vh; position: fixed; top: 0; left: 0; z-index: 1040; transition: transform 0.3s ease;" :style="isOpen ? 'transform: translateX(0);' : 'transform: translateX(-100%);'">
    <div class="p-4 border-bottom d-flex align-items-center justify-content-between">
      <router-link to="/" class="text-decoration-none d-flex align-items-center">
        <div v-if="settings.logo_path" class="rounded-3 me-2 overflow-hidden" style="width:32px;height:32px;">
          <img :src="`http://127.0.0.1:8000/storage/${settings.logo_path}`" class="w-100 h-100" style="object-fit: cover;" />
        </div>
        <span v-else class="d-inline-flex align-items-center justify-content-center rounded-3 me-2" style="width:32px;height:32px;background:#06b6d4;">
          <i class="ri-restaurant-2-line text-white"></i>
        </span>
        <span class="fs-5 fw-bold text-dark text-truncate" style="max-width: 150px;">{{ settings.company_name }}</span>
      </router-link>
      <button class="btn btn-sm btn-light d-lg-none" @click="$emit('close')"><i class="ri-close-line fs-5"></i></button>
    </div>

    <div class="flex-grow-1 overflow-auto py-3">
      <ul class="nav flex-column gap-1 px-2">
        
        <li v-if="currentRole === 'admin'" class="nav-item">
          <router-link to="/pos" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary" exact-active-class="bg-primary bg-opacity-10 text-primary">
            <i class="ri-dashboard-line me-3 fs-5"></i> Home
          </router-link>
        </li>
        
        <li class="nav-item">
          <router-link to="/pos/new-order" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
            <i class="ri-shopping-cart-2-line me-3 fs-5"></i> Sell
          </router-link>
        </li>

        <li class="nav-item">
          <router-link to="/pos/held-orders" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
            <i class="ri-file-pause-line me-3 fs-5"></i> Hold
          </router-link>
        </li>

        <li class="nav-item">
          <router-link to="/pos/kitchen" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
            <i class="ri-fire-line me-3 fs-5"></i> Kitchen
          </router-link>
        </li>

        <li class="nav-item">
          <button class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium w-100 text-start border-0 bg-transparent" @click="$emit('manageRegister')">
            <i class="ri-wallet-3-line me-3 fs-5"></i> Drawer
          </button>
        </li>

        <li class="nav-item">
          <router-link to="/pos/shift-history" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
            <i class="ri-history-line me-3 fs-5"></i> Shifts
          </router-link>
        </li>

        <template v-if="currentRole === 'admin'">
          <li class="nav-item mt-3">
            <span class="text-uppercase text-muted small fw-bold px-3 mb-2 d-block" style="font-size: 0.7rem;">Stock</span>
          </li>
          <li class="nav-item">
            <router-link to="/pos/menu" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-restaurant-line me-3 fs-5"></i> Menu
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/inventory" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-stack-line me-3 fs-5"></i> Stock
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/tables" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-table-line me-3 fs-5"></i> Tables
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/purchases" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-shopping-basket-2-line me-3 fs-5"></i> Buy
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/units" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-scales-3-line me-3 fs-5"></i> Units
            </router-link>
          </li>
        </template>

        <template v-if="currentRole === 'admin'">
          <li class="nav-item mt-3">
            <span class="text-uppercase text-muted small fw-bold px-3 mb-2 d-block" style="font-size: 0.7rem;">People</span>
          </li>
          <li class="nav-item">
            <router-link to="/pos/customers" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-user-star-line me-3 fs-5"></i> Clients
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/suppliers" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-truck-line me-3 fs-5"></i> Vendors
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/staff" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-team-line me-3 fs-5"></i> Staff
            </router-link>
          </li>
        </template>

        <li v-if="currentRole === 'admin'" class="nav-item mt-3">
          <button class="nav-link d-flex align-items-center justify-content-between px-3 py-2 rounded-3 text-secondary fw-medium w-100 text-start border-0 bg-transparent" @click="financeOpen = !financeOpen">
            <div class="d-flex align-items-center"><i class="ri-money-dollar-circle-line me-3 fs-5"></i> Finance</div>
            <i class="ri-arrow-down-s-line" :style="{ transform: financeOpen ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s' }"></i>
          </button>
          <div v-if="financeOpen" class="ms-4 mt-1 border-start border-2 border-light ps-2">
            <router-link to="/pos/orders" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium small" active-class="bg-primary bg-opacity-10 text-primary"><i class="ri-file-list-3-line me-2 fs-6"></i> Sales</router-link>
            <router-link to="/pos/expenses" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium small" active-class="bg-primary bg-opacity-10 text-primary"><i class="ri-wallet-line me-2 fs-6"></i> Costs</router-link>
            <router-link to="/pos/payments" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium small" active-class="bg-primary bg-opacity-10 text-primary"><i class="ri-bank-card-line me-2 fs-6"></i> Payouts</router-link>
            <router-link to="/pos/reports" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium small" active-class="bg-primary bg-opacity-10 text-primary"><i class="ri-bar-chart-2-line me-2 fs-6"></i> Reports</router-link>
            <router-link to="/pos/balance-sheet" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium small" active-class="bg-primary bg-opacity-10 text-primary"><i class="ri-file-list-2-line me-2 fs-6"></i> Balance</router-link>
            <router-link to="/pos/daily-report" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium small" active-class="bg-primary bg-opacity-10 text-primary"><i class="ri-file-chart-line me-2 fs-6"></i> Daily</router-link>
            <router-link to="/pos/cash-flow" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium small" active-class="bg-primary bg-opacity-10 text-primary"><i class="ri-line-chart-line me-2 fs-6"></i> Cashflow</router-link>
            <router-link to="/pos/formulas" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium small" active-class="bg-primary bg-opacity-10 text-primary"><i class="ri-book-read-line me-2 fs-6"></i> Math</router-link>
          </div>
        </li>

        <template v-if="currentRole === 'admin'">
          <li class="nav-item mt-3">
            <span class="text-uppercase text-muted small fw-bold px-3 mb-2 d-block" style="font-size: 0.7rem;">Admin</span>
          </li>
          <li class="nav-item">
            <router-link to="/pos/settings" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-settings-4-line me-3 fs-5"></i> Setup
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/audit-log" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-shield-check-line me-3 fs-5"></i> Audit
            </router-link>
          </li>
        </template>
      </ul>
    </div>

    <div class="p-3 border-top mt-auto">
      <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center me-2 fw-bold text-primary" style="width: 36px; height: 36px;">{{ currentRole === 'admin' ? 'M' : 'C' }}</div>
          <div>
            <div class="fw-semibold small text-dark">{{ currentRole === 'admin' ? 'Manager' : 'Cashier' }}</div>
            <div class="text-muted" style="font-size: 0.75rem; text-transform: capitalize;">{{ currentRole === 'admin' ? 'Manager' : 'Cashier' }}</div>
          </div>
        </div>
        <button @click="handleLogout" class="btn btn-link text-secondary p-0" title="Log out"><i class="ri-logout-box-r-line fs-5"></i></button>
      </div>
    </div>
  </aside>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useAuth } from '../../composables/useAuth'
import { useSettings } from '../../composables/useSettings'
import { useRouter } from 'vue-router'

defineProps<{ isOpen: boolean }>()
defineEmits(['close', 'manageRegister'])

const router = useRouter()
const { currentRole, logout } = useAuth()
const { settings } = useSettings()

const financeOpen = ref(false)

const handleLogout = async () => {
  await logout()
  router.push('/login')
}
</script>
