<template>
  <div class="d-flex bg-light min-vh-100">
    <AppSidebar :isOpen="sidebarOpen" @close="sidebarOpen = false" @manageRegister="openRegisterModal" />

    <div v-if="sidebarOpen" class="position-fixed top-0 start-0 w-100 h-100 d-lg-none" style="background: rgba(15, 23, 42, 0.5); z-index: 1035;" @click="sidebarOpen = false"></div>

    <div class="flex-grow-1 d-flex flex-column" style="min-width: 0; transition: margin-left 0.3s ease;" :style="{ marginLeft: isDesktop && sidebarOpen ? '260px' : '0' }">
      <AppHeader @toggleSidebar="sidebarOpen = !sidebarOpen" @manageRegister="openRegisterModal" />
      <main class="flex-grow-1">
        <router-view :key="$route.fullPath" />
      </main>
    </div>

    <!-- Manage Register Modal (Clean Form Style) -->
    <div v-if="showRegisterModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.6); z-index: 1060;" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow-lg rounded-4">
          
          <!-- Header -->
          <div class="modal-header border-bottom p-4">
            <div>
              <h5 class="fw-bold mb-1">Cash Drawer</h5>
              <p class="text-secondary small mb-0">{{ deviceId }} • {{ register ? 'Shift Active' : 'No Active Shift' }}</p>
            </div>
            <button type="button" class="btn-close" @click="showRegisterModal = false"></button>
          </div>

          <div class="modal-body p-4">
            
            <div v-if="registerLoading" class="text-center py-5">
              <div class="spinner-border text-primary"></div>
            </div>

            <!-- OPEN REGISTER FORM -->
            <div v-else-if="!register">
              <div class="alert alert-warning border-0 small mb-4">
                <i class="ri-information-fill me-1"></i>
                You must open a register before making any sales.
              </div>
              
              <div class="mb-4">
                <label class="form-label fw-semibold small text-secondary">Starting Cash Float</label>
                <div class="input-group">
                  <span class="input-group-text bg-light fw-bold">KSh</span>
                  <input type="number" class="form-control fw-bold fs-4" v-model.number="openingFloat" placeholder="0.00" min="1" />
                </div>
                <small class="text-secondary mt-2 d-block">Enter the total cash in the drawer.</small>
              </div>

              <button class="btn btn-primary w-100 fw-bold py-3" @click="submitOpen" :disabled="!openingFloat || openingFloat <= 0 || openingReg">
                {{ openingReg ? 'Starting...' : 'Start Shift' }}
              </button>
            </div>

            <!-- CLOSE REGISTER FORM -->
            <div v-else>
              <div class="row g-3 mb-4">
                <div class="col-6">
                  <label class="form-label fw-semibold small text-secondary">Opening Float</label>
                  <input type="text" class="form-control bg-light" :value="formatCurrency(register.opening_float)" readonly />
                </div>
                <div class="col-6">
                  <label class="form-label fw-semibold small text-secondary">Cash Sales (Net)</label>
                  <input type="text" class="form-control bg-light text-success fw-medium" :value="formatCurrency(register.cash_sales)" readonly />
                </div>
                <div class="col-6">
                  <label class="form-label fw-semibold small text-secondary">Cash Expenses</label>
                  <input type="text" class="form-control bg-light text-danger fw-medium" :value="formatCurrency(register.cash_expenses)" readonly />
                </div>
                <div class="col-6">
                  <label class="form-label fw-semibold small text-secondary">Expected in Drawer</label>
                  <input type="text" class="form-control bg-light fw-bold" :value="formatCurrency(register.expected_cash)" readonly />
                </div>
              </div>

              <hr class="my-4" />

              <div class="mb-4">
                <label class="form-label fw-semibold small text-secondary">Actual Cash Counted</label>
                <div class="input-group">
                  <span class="input-group-text bg-light fw-bold">KSh</span>
                  <input type="number" class="form-control fw-bold fs-4" v-model.number="closingCash" placeholder="0.00" min="0" />
                </div>
              </div>

              <!-- Difference Feedback -->
              <div v-if="closingCash !== null" class="alert py-2 mb-4 border-0 small d-flex justify-content-between align-items-center" :class="difference === 0 ? 'alert-success' : (difference > 0 ? 'alert-info' : 'alert-danger')">
                <span>{{ difference === 0 ? 'Balanced' : (difference > 0 ? 'Overage' : 'Shortage') }}</span>
                <span class="fw-bold">{{ difference > 0 ? '+' : '' }}{{ formatCurrency(difference) }}</span>
              </div>

              <button class="btn btn-danger w-100 fw-bold py-3" @click="submitClose" :disabled="closingCash === null || closingReg">
                {{ closingReg ? 'Closing...' : 'End Shift & Close Register' }}
              </button>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useDevice } from '../../composables/useDevice'
import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'

const route = useRoute()
const { showAlert } = useAlert()
const { getDeviceId } = useDevice()

const deviceId = ref(getDeviceId())
const sidebarOpen = ref(false)
const isDesktop = ref(false)
const showRegisterModal = ref(false)
const registerLoading = ref(false)
const register = ref<any>(null)
const openingFloat = ref<number | null>(null)
const closingCash = ref<number | null>(null)
const openingReg = ref(false)
const closingReg = ref(false)

const formatCurrency = (value: any) => {
  const num = Number(value)
  if (isNaN(num)) return '0'
  return num.toLocaleString()
}

const difference = computed(() => {
  if (!register.value || closingCash.value === null) return 0
  const expected = Number(register.value.expected_cash)
  if (isNaN(expected)) return closingCash.value
  return closingCash.value - expected
})

const checkScreen = () => {
  const wasDesktop = isDesktop.value
  isDesktop.value = window.innerWidth >= 992

  if (!isDesktop.value) {
    sidebarOpen.value = false
  } else if (!wasDesktop) {
    sidebarOpen.value = true
  }
}

watch(
  () => route.fullPath,
  () => {
    sidebarOpen.value = false
  }
)

const fetchRegister = async () => {
  registerLoading.value = true
  try {
    const res = await api.get(`/register/current?device_id=${deviceId.value}&t=${Date.now()}`)
    register.value = (res.data && res.data.id) ? res.data : null
  } catch (err) { 
    register.value = null 
  } finally {
    registerLoading.value = false
  }
}

const openRegisterModal = () => {
  showRegisterModal.value = true
  fetchRegister()
}

const submitOpen = async () => {
  if (!openingFloat.value || openingFloat.value <= 0) return
  openingReg.value = true
  try {
    await api.post('/register/open', { 
      opening_float: openingFloat.value, 
      device_id: deviceId.value 
    })
    showAlert('Shift started successfully', 'success')
    openingFloat.value = null
    await fetchRegister()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to open', 'danger')
  } finally { openingReg.value = false }
}

const submitClose = async () => {
  if (!register.value || !register.value.id || closingCash.value === null) return
  closingReg.value = true
  try {
    const res = await api.post(`/register/${register.value.id}/close`, { closing_cash: closingCash.value })
    showAlert(`Shift closed. Difference: KSh ${res.data.difference}`, 'success')
    closingCash.value = null
    register.value = null 
    showRegisterModal.value = false
    await fetchRegister()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to close', 'danger')
  } finally { closingReg.value = false }
}

onMounted(() => {
  checkScreen()
  window.addEventListener('resize', checkScreen)
  fetchRegister()
})

onUnmounted(() => {
  window.removeEventListener('resize', checkScreen)
})
</script>
