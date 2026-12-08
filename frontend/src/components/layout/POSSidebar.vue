<template>
  <aside
    class="bg-white border-end d-flex flex-column sidebar-container"
    :class="{ 'sidebar-open': isOpen }"
  >
    <!-- Brand -->
    <div class="p-4 border-bottom d-flex align-items-center justify-content-between">
      <router-link to="/" class="text-decoration-none d-flex align-items-center">
        <div
          v-if="settings.logo_path"
          class="rounded-3 me-2 overflow-hidden"
          style="width:32px;height:32px;"
        >
          <img
            :src="`http://127.0.0.1:8000/storage/${settings.logo_path}`"
            class="w-100 h-100"
            style="object-fit:cover;"
          />
        </div>

        <span
          v-else
          class="d-inline-flex align-items-center justify-content-center rounded-3 me-2"
          style="width:32px;height:32px;background:#06b6d4;"
        >
          <i class="ri-restaurant-2-line text-white"></i>
        </span>

        <span class="fs-5 fw-bold text-dark text-truncate" style="max-width:150px;">
          {{ settings.company_name }}
        </span>
      </router-link>

      <button
        class="btn btn-sm btn-light d-lg-none"
        @click="emit('close')"
      >
        <i class="ri-close-line fs-5"></i>
      </button>
    </div>

    <!-- Navigation -->
    <div class="flex-grow-1 overflow-auto py-3">
      <ul class="nav flex-column gap-1 px-2">

        <!-- Operations -->
        <li v-if="currentRole === 'admin'" class="nav-item">
          <router-link
            to="/pos"
            class="sidebar-link"
            active-class="sidebar-active"
            exact-active-class="sidebar-active"
          >
            <i class="ri-dashboard-line"></i>
            <span>Dashboard</span>
          </router-link>
        </li>

        <li class="nav-item">
          <router-link
            to="/pos/new-order"
            class="sidebar-link"
            active-class="sidebar-active"
          >
            <i class="ri-shopping-cart-2-line"></i>
            <span>Point of Sale</span>
          </router-link>
        </li>

        <li class="nav-item">
          <button
            class="sidebar-link w-100 text-start border-0 bg-transparent"
            @click="handleRegister"
          >
            <i class="ri-wallet-3-line"></i>
            <span>Cash Register</span>
          </button>
        </li>

        <li class="nav-item">
          <router-link
            to="/pos/shift-history"
            class="sidebar-link"
            active-class="sidebar-active"
          >
            <i class="ri-history-line"></i>
            <span>Shift History</span>
          </router-link>
        </li>

        <!-- Management -->
        <template v-if="currentRole === 'admin'">
          <li class="nav-item mt-3">
            <span class="sidebar-section">Management</span>
          </li>

          <li class="nav-item">
            <router-link to="/pos/orders" class="sidebar-link" active-class="sidebar-active">
              <i class="ri-file-list-3-line"></i>
              <span>Sales & Orders</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/menu" class="sidebar-link" active-class="sidebar-active">
              <i class="ri-restaurant-line"></i>
              <span>Products & Menu</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/purchases" class="sidebar-link" active-class="sidebar-active">
              <i class="ri-shopping-basket-2-line"></i>
              <span>Stock Purchases</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/expenses" class="sidebar-link" active-class="sidebar-active">
              <i class="ri-wallet-line"></i>
              <span>Expenses</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/units" class="sidebar-link" active-class="sidebar-active">
              <i class="ri-scales-3-line"></i>
              <span>Units & Measurements</span>
            </router-link>
          </li>
        </template>

        <!-- Administration -->
        <template v-if="currentRole === 'admin'">
          <li class="nav-item mt-3">
            <span class="sidebar-section">Administration</span>
          </li>

          <li class="nav-item">
            <router-link to="/pos/reports" class="sidebar-link" active-class="sidebar-active">
              <i class="ri-bar-chart-2-line"></i>
              <span>Reports & Analytics</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/formulas" class="sidebar-link" active-class="sidebar-active">
              <i class="ri-book-read-line"></i>
              <span>Calculations & Formulas</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/staff" class="sidebar-link" active-class="sidebar-active">
              <i class="ri-team-line"></i>
              <span>Staff Management</span>
            </router-link>
          </li>

          <li class="nav-item">
            <router-link to="/pos/settings" class="sidebar-link" active-class="sidebar-active">
              <i class="ri-settings-4-line"></i>
              <span>Business Settings</span>
            </router-link>
          </li>
        </template>

      </ul>
    </div>

    <!-- User Account -->
    <div class="p-3 border-top mt-auto">
      <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
          <div
            class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center me-2 fw-bold text-primary"
            style="width:36px;height:36px;"
          >
            {{ currentRole === 'admin' ? 'M' : 'C' }}
          </div>

          <div>
            <div class="fw-semibold small text-dark">
              {{ currentRole === 'admin' ? 'Manager' : 'Cashier' }}
            </div>

            <div class="text-muted" style="font-size:0.75rem;">
              {{ currentRole === 'admin' ? 'Administrator' : 'Cashier' }}
            </div>
          </div>
        </div>

        <button
          @click="handleLogout"
          class="btn btn-link text-secondary p-0"
          title="Sign out"
        >
          <i class="ri-logout-box-r-line fs-5"></i>
        </button>
      </div>
    </div>
  </aside>
</template>

<script setup lang="ts">
import { watch } from 'vue'
import { useAuth } from '../../composables/useAuth'
import { useSettings } from '../../composables/useSettings'
import { useRouter, useRoute } from 'vue-router'

defineProps<{ isOpen: boolean }>()

const emit = defineEmits<{
  (event: 'close'): void
  (event: 'manageRegister'): void
}>()

const router = useRouter()
const route = useRoute()

const { currentRole, logout } = useAuth()
const { settings } = useSettings()

// Automatically close sidebar after any route navigation
watch(
  () => route.fullPath,
  () => {
    emit('close')
  }
)

// Cash register action
const handleRegister = () => {
  emit('manageRegister')
  emit('close')
}

// Logout
const handleLogout = async () => {
  await logout()
  router.push('/login')
}
</script>

<style scoped>
.sidebar-container {
  width: 260px;
  height: 100vh;
  position: fixed;
  top: 0;
  left: 0;
  z-index: 1040;
  background: #fff;
  transform: translateX(-100%);
  transition: transform 0.3s ease;
  overflow: hidden;
}

.sidebar-container.sidebar-open {
  transform: translateX(0);
}

/* Navigation links */
.sidebar-link {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border-radius: 8px;
  color: #64748b;
  text-decoration: none;
  font-weight: 500;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.2s ease;
}

.sidebar-link i {
  font-size: 1.2rem;
  flex-shrink: 0;
  transition: color 0.2s ease;
}

/* Hover */
.sidebar-link:hover {
  background: rgba(6, 182, 212, 0.10);
  color: #06b6d4;
}

.sidebar-link:hover i {
  color: #06b6d4;
}

/* Active route */
.sidebar-link.router-link-active,
.sidebar-link.router-link-exact-active,
.sidebar-link.sidebar-active {
  background: rgba(6, 182, 212, 0.13) !important;
  color: #06b6d4 !important;
  font-weight: 600;
}

/* Active icon */
.sidebar-link.router-link-active i,
.sidebar-link.router-link-exact-active i,
.sidebar-link.sidebar-active i {
  color: #06b6d4 !important;
}

/* Section headings */
.sidebar-section {
  display: block;
  padding: 0 14px 8px;
  color: #94a3b8;
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.07em;
}

/* Desktop */
@media (min-width: 992px) {
  .sidebar-container {
    transform: translateX(0);
  }
}

/* Mobile and tablet */
@media (max-width: 991.98px) {
  .sidebar-container {
    transform: translateX(-100%);
  }

  .sidebar-container.sidebar-open {
    transform: translateX(0);
  }
}
</style>
