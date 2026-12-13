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
    <div
      v-if="showRegisterModal"
      class="register-overlay"
      @click.self="showRegisterModal = false"
    >
      <div class="register-dialog">
        <template v-if="registerLoading">
          <div class="text-center py-5">
            <div class="spinner-border text-primary"></div>
          </div>
        </template>

<style>
.register-overlay {
  position: fixed;
  inset: 0;
  z-index: 1060;
  background: rgba(0, 0, 0, .48);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
}

.register-dialog {
  width: 100%;
  max-width: 640px;
  background: #fff;
  border-radius: 16px;
  box-shadow: 0 18px 55px rgba(0, 0, 0, .2);
  overflow: hidden;
}

.register-dialog-header {
  min-height: 82px;
  padding: 24px 28px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid #edf0f2;
}

.register-dialog-header h4 {
  margin: 0;
  font-size: 24px;
  font-weight: 700;
  color: #17212b;
}

.register-close {
  border: 0;
  background: transparent;
  color: #777;
  font-size: 32px;
  line-height: 1;
  padding: 0 4px;
}

.register-dialog-body {
  padding: 28px;
}

.register-description {
  color: #737b83;
  font-size: 16px;
  line-height: 1.55;
  text-align: center;
  margin: 0 0 26px;
}

.register-label {
  display: block;
  color: #202a33;
  font-size: 16px;
  font-weight: 650;
  margin-bottom: 9px;
}

.register-input {
  display: flex;
  align-items: center;
  min-height: 66px;
  border: 1px solid #dfe4e8;
  border-radius: 13px;
  overflow: hidden;
  margin-bottom: 28px;
}

.register-input span {
  padding: 0 16px;
  color: #59636d;
  font-weight: 650;
  border-right: 1px solid #e3e7ea;
  align-self: stretch;
  display: flex;
  align-items: center;
  background: #f8fafb;
}

.register-input input {
  width: 100%;
  min-width: 0;
  height: 64px;
  padding: 0 18px;
  border: 0;
  outline: none;
  color: #202a33;
  font-size: 22px;
  font-weight: 600;
  background: #fff;
}

.register-primary,
.register-secondary {
  display: block;
  width: 100%;
  min-height: 58px;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 700;
  transition: .15s ease;
}

.register-primary {
  color: #fff;
  background: #0bbdb7;
  border: 1px solid #0bbdb7;
  margin-bottom: 12px;
}

.register-primary:hover:not(:disabled) {
  background: #079f9a;
}

.register-primary:disabled {
  opacity: .55;
  cursor: not-allowed;
}

.register-danger {
  background: #0bbdb7;
  border-color: #0bbdb7;
}

.register-secondary {
  color: #0aa9a4;
  background: #eafafa;
  border: 1px solid #b9e9e7;
}

.register-difference {
  padding: 14px;
  border-radius: 10px;
  margin: -8px 0 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.register-difference small {
  display: block;
  margin-top: 4px;
}

@media (max-width: 600px) {
  .register-overlay {
    padding: 14px;
  }

  .register-dialog {
    border-radius: 15px;
  }

  .register-dialog-header {
    padding: 20px;
  }

  .register-dialog-header h4 {
    font-size: 21px;
  }

  .register-dialog-body {
    padding: 22px 20px;
  }

  .register-description {
    font-size: 15px;
  }
}
</style>


        <template v-else-if="!register">
          <div class="register-dialog-header">
            <h4>Open the register</h4>
            <button type="button" class="register-close" @click="showRegisterModal = false">×</button>
          </div>

          <div class="register-dialog-body">
            <p class="register-description">
              Count the cash in the drawer, then open the shift.
              Cash sales after this count toward expected cash.
            </p>

            <label class="register-label">Opening cash</label>
            <div class="register-input">
              <span>KSh</span>
              <input
                type="number"
                v-model.number="openingFloat"
                placeholder="0"
                min="1"
              />
            </div>

            <button
              class="register-primary"
              @click="submitOpen"
              :disabled="!openingFloat || openingFloat <= 0 || openingReg"
            >
              {{ openingReg ? 'Opening register...' : 'Open register' }}
            </button>

            <button class="register-secondary" @click="showRegisterModal = false">
              Cancel
            </button>
          </div>
        </template>

        <template v-else>
          <div class="register-dialog-header">
            <h4>Close the register</h4>
            <button type="button" class="register-close" @click="showRegisterModal = false">×</button>
          </div>

          <div class="register-dialog-body">
            <p class="register-description">
              Expected cash is {{ 'KSh ' + formatCurrency(register.expected_cash) }}.
              Count the drawer and save the difference.
            </p>

            <label class="register-label">Counted cash</label>
            <div class="register-input">
              <span>KSh</span>
              <input
                type="number"
                v-model.number="closingCash"
                placeholder="0"
                min="0"
              />
            </div>

            <div
              v-if="closingCash !== null"
              class="register-difference"
              :class="getDifferenceClass()"
            >
              <div>
                <strong>{{ getDifferenceLabel() }}</strong>
                <small>
                  {{ difference > 0 ? 'More cash than expected' : difference < 0 ? 'Less cash than expected' : 'Perfect match!' }}
                </small>
              </div>
              <strong>
                {{ difference > 0 ? '+' : '' }}KSh {{ formatCurrency(difference) }}
              </strong>
            </div>

            <button
              class="register-primary register-danger"
              @click="submitClose"
              :disabled="closingCash === null || closingCash < 0 || closingReg"
            >
              {{ closingReg ? 'Closing register...' : 'Close and save the count' }}
            </button>

            <button class="register-secondary" @click="showRegisterModal = false">
              Cancel
            </button>
          </div>
        </template>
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
