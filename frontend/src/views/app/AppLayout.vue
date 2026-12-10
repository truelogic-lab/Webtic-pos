<template>
  <div class="d-flex bg-light min-vh-100">
    <AppSidebar :isOpen="sidebarOpen" @close="sidebarOpen = false" @manageRegister="openRegisterModal" />

    <div v-if="sidebarOpen" class="position-fixed top-0 start-0 w-100 h-100 d-lg-none" style="background: rgba(15, 23, 42, 0.5); z-index: 1035;" @click="sidebarOpen = false"></div>

    <div class="flex-grow-1 d-flex flex-column" style="min-width: 0; transition: margin-left 0.3s ease;" :style="{ marginLeft: isDesktop ? '260px' : '0' }">
      <AppHeader @toggleSidebar="sidebarOpen = !sidebarOpen" @manageRegister="openRegisterModal" />
      <main class="flex-grow-1">
        <router-view :key="$route.fullPath" />
      </main>
    </div>

    <!-- Manage Register Modal -->
    <div v-if="showRegisterModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.6); z-index: 1060;" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow-none rounded-0 bg-body">
          
          <div class="modal-header border-bottom p-4 bg-transparent rounded-0">
            <div>
              <h5 class="fw-bold mb-1"><i class="ri-wallet-3-line me-2 text-primary"></i>Cash Drawer</h5>
              <p class="text-secondary small mb-0" v-if="register">Shift active since {{ formatTime(register.opened_at) }}</p>
              <p class="text-secondary small mb-0" v-else>No shift currently open</p>
            </div>
            <button type="button" class="btn-close" @click="showRegisterModal = false"></button>
          </div>

          <div class="modal-body p-4">
            
            <div v-if="registerLoading" class="text-center py-5">
              <div class="spinner-border text-primary"></div>
            </div>

            <!-- OPEN REGISTER FORM -->
            <div v-else-if="!register">
              <div class="alert alert-warning border-0 small mb-4 d-flex align-items-center">
                <i class="ri-information-fill fs-5 me-2"></i>
                <span>Enter your starting cash to begin the shift.</span>
              </div>
              
              <div class="mb-4">
                <label class="form-label fw-semibold text-dark small mb-2">Starting Cash Float</label>
                <div class="input-group input-group-lg">
                  <span class="input-group-text bg-light border-secondary border-opacity-25 fw-bold">KSh</span>
                  <input type="number" class="form-control bg-transparent border-secondary border-opacity-25 fw-bold" v-model.number="openingFloat" placeholder="0.00" min="1" />
                </div>
                <small class="text-secondary mt-2 d-block">Enter the total cash currently in the drawer.</small>
              </div>

              <button class="btn btn-primary w-100 fw-bold py-3" @click="submitOpen" :disabled="!openingFloat || openingFloat <= 0 || openingReg">
                {{ openingReg ? 'Starting...' : 'Start Shift' }}
              </button>
            </div>

            <!-- CLOSE REGISTER FORM -->
            <div v-else>
              <div class="register-summary mb-4">
                <div class="d-flex justify-content-between border-bottom py-3">
                  <span class="text-secondary">Opening Float</span>
                  <span class="fw-semibold text-dark">KSh {{ formatCurrency(register.opening_float) }}</span>
                </div>
                <div class="d-flex justify-content-between border-bottom py-3">
                  <span class="text-secondary">Cash Sales (Net)</span>
                  <span class="fw-semibold text-success">+ KSh {{ formatCurrency(register.cash_sales) }}</span>
                </div>
                <div class="d-flex justify-content-between border-bottom py-3">
                  <span class="text-secondary">Cash Expenses</span>
                  <span class="fw-semibold text-danger">- KSh {{ formatCurrency(register.cash_expenses) }}</span>
                </div>
                <div class="d-flex justify-content-between py-3">
                  <span class="fw-bold text-dark">Expected in Drawer</span>
                  <span class="fw-bold text-dark">KSh {{ formatCurrency(register.expected_cash) }}</span>
                </div>
              </div>

              <div class="mb-4">
                <label class="form-label fw-semibold text-dark small mb-2">Actual Cash Count</label>
                <div class="input-group input-group-lg">
                  <span class="input-group-text bg-light border-secondary border-opacity-25 fw-bold">KSh</span>
                  <input type="number" class="form-control bg-transparent border-secondary border-opacity-25 fw-bold" v-model.number="closingCash" placeholder="0.00" min="0" />
                </div>
              </div>

              <!-- Difference Calculation -->
              <div v-if="closingCash !== null" class="register-difference mb-4 py-3 border-top border-bottom" :class="getDifferenceClass()">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <div class="fw-bold text-uppercase small">{{ getDifferenceLabel() }}</div>
                    <div class="small opacity-75" v-if="difference !== 0">
                      {{ difference > 0 ? 'More cash than expected' : 'Less cash than expected' }}
                    </div>
                    <div class="small opacity-75" v-else>Perfect match!</div>
                  </div>
                  <div class="fs-4 fw-bold">
                    {{ difference > 0 ? '+' : '' }}{{ formatCurrency(difference) }}
                  </div>
                </div>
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
import { ref, onMounted, onUnmounted, computed } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import AppSidebar from '../../components/layout/AppSidebar.vue'
import AppHeader from '../../components/layout/AppHeader.vue'

const { showAlert } = useAlert()

const sidebarOpen = ref(false)
const isDesktop = ref(false)
const showRegisterModal = ref(false)
const registerLoading = ref(false)
const register = ref<any>(null)
const openingFloat = ref<number | null>(null)
const closingCash = ref<number | null>(null)
const openingReg = ref(false)
const closingReg = ref(false)

const formatTime = (dateString: string) => {
  if (!dateString) return 'Just now'
  try { return new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) } 
  catch (e) { return 'Just now' }
}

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

const getDifferenceClass = () => {
  if (difference.value === 0) return 'bg-success bg-opacity-10 text-success border border-success'
  if (difference.value > 0) return 'bg-info bg-opacity-10 text-info border border-info'
  return 'bg-danger bg-opacity-10 text-danger border border-danger'
}

const getDifferenceLabel = () => {
  if (difference.value === 0) return 'BALANCED — Perfect Match'
  if (difference.value > 0) return 'OVERAGE — Extra Cash'
  return 'SHORTAGE — Missing Cash'
}

const checkScreen = () => {
  isDesktop.value = window.innerWidth >= 992
  if (isDesktop.value) sidebarOpen.value = false
}

const fetchRegister = async () => {
  registerLoading.value = true
  try {
    const res = await api.get(`/register/current?t=${Date.now()}`)
    register.value = res.data && res.data.id ? res.data : null
  } catch (err: any) {
    console.error('Register fetch failed:', err)
    register.value = null
    showAlert(
      err.response?.data?.message || err.message || 'Could not load current register.',
      'danger'
    )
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
    await api.post('/register/open', { opening_float: openingFloat.value })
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
    
    // Show result based on difference
    if (res.data.difference === 0) {
      showAlert(`Shift closed perfectly. Drawer is balanced!`, 'success')
    } else if (res.data.difference > 0) {
      showAlert(`Shift closed. Overage of KSh ${res.data.difference}.`, 'info')
    } else {
      showAlert(`Shift closed. Shortage of KSh ${Math.abs(res.data.difference)}.`, 'danger')
    }
    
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
