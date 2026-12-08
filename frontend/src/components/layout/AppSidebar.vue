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
            <i class="ri-shopping-cart-2-line me-3 fs-5"></i> Sell (POS)
          </router-link>
        </li>

        <li class="nav-item">
          <button class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium w-100 text-start border-0 bg-transparent" @click="$emit('manageRegister')">
            <i class="ri-wallet-3-line me-3 fs-5"></i> Cash Drawer
          </button>
        </li>

        <li class="nav-item">
          <router-link to="/pos/shift-history" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
            <i class="ri-history-line me-3 fs-5"></i> Past Shifts
          </router-link>
        </li>

        <template v-if="currentRole === 'admin'">
          <li class="nav-item mt-3">
            <span class="text-uppercase text-muted small fw-bold px-3 mb-2 d-block" style="font-size: 0.7rem;">Manage</span>
          </li>
          <li v-if="currentRole === 'admin'" class="nav-item">
            <router-link to="/pos/orders" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-file-list-3-line me-3 fs-5"></i> All Sales
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/menu" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-restaurant-line me-3 fs-5"></i> Food & Drinks
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/purchases" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-shopping-basket-2-line me-3 fs-5"></i> Buying Stock
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/expenses" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-wallet-line me-3 fs-5"></i> Expenses
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/units" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-scales-3-line me-3 fs-5"></i> Measurements
            </router-link>
          </li>
        </template>

        <template v-if="currentRole === 'admin'">
          <li class="nav-item mt-3">
            <span class="text-uppercase text-muted small fw-bold px-3 mb-2 d-block" style="font-size: 0.7rem;">Admin</span>
          </li>
          <li class="nav-item">
            <router-link to="/pos/reports" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-bar-chart-2-line me-3 fs-5"></i> Reports
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/formulas" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-book-read-line me-3 fs-5"></i> How to Calculate
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/staff" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-team-line me-3 fs-5"></i> Workers
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/pos/settings" class="nav-link d-flex align-items-center px-3 py-2 rounded-3 text-secondary fw-medium" active-class="bg-primary bg-opacity-10 text-primary">
              <i class="ri-settings-4-line me-3 fs-5"></i> Settings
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
