<template>
  <div class="d-flex min-vh-100 bg-white">
    
    <!-- Left Brand Panel -->
    <div class="d-none d-lg-flex col-lg-6 position-relative align-items-center justify-content-center" style="background-image: url('/hero.png'); background-size: cover; background-position: center;">
      <div class="position-absolute top-0 start-0 w-100 h-100" style="background: rgba(15, 23, 42, 0.75);"></div>
      
      <div class="position-relative z-1 text-center px-5">
        <div class="mb-4 d-inline-flex align-items-center justify-content-center rounded-4 shadow-lg overflow-hidden" 
             :style="settings.logo_path ? 'width:100px; height:100px; background:#fff;' : 'width:80px; height:80px; background:#06b6d4;'">
          <img v-if="settings.logo_path" :src="`http://127.0.0.1:8000/storage/${settings.logo_path}`" class="w-100 h-100" style="object-fit: contain;" />
          <i v-else class="ri-restaurant-2-line text-white fs-1"></i>
        </div>
        <h2 class="text-white fw-bold display-5 mb-3">{{ settings.company_name }}</h2>
        <p class="text-white-50 lead mb-0" style="max-width: 400px; margin: 0 auto;">
          Log in to manage your tables, process orders, and view today's sales.
        </p>
      </div>
    </div>

    <!-- Right Login Panel -->
    <div class="col-12 col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5">
      <div class="w-100" style="max-width: 420px;">
        
        <!-- Mobile Logo -->
        <div class="d-lg-none text-center mb-5 d-flex align-items-center justify-content-center gap-2">
          <div v-if="settings.logo_path" class="rounded-3 overflow-hidden" style="width:40px; height:40px;">
            <img :src="`http://127.0.0.1:8000/storage/${settings.logo_path}`" class="w-100 h-100" style="object-fit: contain;" />
          </div>
          <div v-else class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:40px;height:40px;background:#06b6d4;">
            <i class="ri-restaurant-2-line text-white fs-5"></i>
          </div>
          <span class="fs-3 fw-bold text-dark">{{ settings.company_name }}</span>
        </div>

        <!-- Role Selector Segmented Control (FIXED) -->
        <div class="d-flex bg-light rounded-4 p-1 mb-4 shadow-sm" style="position: relative; z-index: 10;">
          <button 
            type="button"
            class="btn flex-grow-1 rounded-3 fw-semibold py-2 border-0" 
            :class="loginMode === 'admin' ? 'bg-white shadow-sm text-primary' : 'text-secondary'" 
            @click="switchMode('admin')"
            style="min-width: 50%;"
          >
            <i class="ri-admin-line me-2"></i>Manager
          </button>
          <button 
            type="button"
            class="btn flex-grow-1 rounded-3 fw-semibold py-2 border-0" 
            :class="loginMode === 'staff' ? 'bg-white shadow-sm text-primary' : 'text-secondary'" 
            @click="switchMode('staff')"
            style="min-width: 50%;"
          >
            <i class="ri-user-line me-2"></i>Staff
          </button>
        </div>

        <div class="mb-4 text-center">
          <h4 class="fw-bold">{{ loginMode === 'admin' ? 'Manager Login' : 'Staff Login' }}</h4>
          <p class="text-secondary small mb-0">
            {{ loginMode === 'admin' ? 'Sign in with your manager email and password.' : 'Enter your 4-digit passcode to continue.' }}
          </p>
        </div>

        <!-- Error Alert -->
        <div v-if="error" class="alert alert-danger d-flex align-items-center py-2 px-3 small fw-medium border-0 rounded-3 mb-4">
          <i class="ri-error-warning-fill fs-5 me-2"></i>
          {{ error }}
        </div>

        <!-- Admin Login Form -->
        <form v-if="loginMode === 'admin'" @submit.prevent="handleAdminLogin">
          <div class="mb-3">
            <label class="form-label fw-semibold small">Email</label>
            <input type="email" class="form-control form-control-lg bg-light border-0" v-model="email" required />
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold small">Password</label>
            <input type="password" class="form-control form-control-lg bg-light border-0" v-model="password" required />
          </div>
          <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold mb-4" :disabled="loading">
            <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
            {{ loading ? 'Signing in...' : 'Sign In' }}
          </button>
        </form>

        <!-- Staff Login Form (Passcode) -->
        <form v-else @submit.prevent="handleStaffLogin">
          <div class="d-flex justify-content-center gap-3 mb-4 mt-4">
            <div 
              v-for="i in 4" 
              :key="i" 
              class="rounded-circle border border-2 d-flex align-items-center justify-content-center" 
              style="width: 56px; height: 56px;"
              :style="passcode.length >= i ? 'border-color:#06b6d4; background:#cffafe; color:#0891b2;' : 'border-color:#e2e8f0; background:#f8fafc;'"
            >
              <span v-if="passcode.length >= i" class="fs-3 fw-bold" style="line-height:1;">•</span>
            </div>
          </div>

          <input type="tel" class="opacity-0 position-absolute" v-model="passcode" maxlength="4" style="top:0; left:0; width:100%; height:100%;" />

          <div class="row g-2 mb-4">
            <div class="col-4" v-for="num in ['1','2','3','4','5','6','7','8','9']" :key="num">
              <button type="button" class="btn btn-light w-100 py-3 fs-4 fw-bold border" @click="appendPasscode(num)">{{ num }}</button>
            </div>
            <div class="col-4">
              <button type="button" class="btn btn-light w-100 py-3 fs-4 fw-bold border" @click="clearPasscode"><i class="ri-delete-back-2-line"></i></button>
            </div>
            <div class="col-4">
              <button type="button" class="btn btn-light w-100 py-3 fs-4 fw-bold border" @click="appendPasscode('0')">0</button>
            </div>
            <div class="col-4">
              <button type="submit" class="btn btn-primary w-100 py-3 fs-5 fw-bold" :disabled="passcode.length < 4 || loading">
                <i v-if="loading" class="spinner-border spinner-border-sm me-1"></i>
                <i v-else class="ri-arrow-right-line"></i>
              </button>
            </div>
          </div>
        </form>

      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../services/api'
import { useAuth } from '../composables/useAuth'
import { useSettings } from '../composables/useSettings'

const router = useRouter()
const { login } = useAuth()
const { settings, fetchSettings } = useSettings()

const loginMode = ref<'admin' | 'staff'>('admin')
const email = ref('')
const password = ref('')
const passcode = ref('')
const loading = ref(false)
const error = ref('')

onMounted(async () => {
  if (!settings.isLoaded) await fetchSettings()
})

const switchMode = (mode: 'admin' | 'staff') => {
  loginMode.value = mode
  error.value = ''
  email.value = ''
  password.value = ''
  passcode.value = ''
}

const appendPasscode = (num: string) => {
  if (passcode.value.length < 4) passcode.value += num
}

const clearPasscode = () => {
  passcode.value = passcode.value.slice(0, -1)
}

const handleAdminLogin = async () => {
  loading.value = true
  error.value = ''
  try {
    const user = await login(email.value, password.value)
    if (user.role === 'admin') router.push('/pos')
    else router.push('/pos/new-order')
  } catch (err: any) {
    error.value = err.response?.data?.message || 'Invalid credentials.'
  } finally { loading.value = false }
}

const handleStaffLogin = async () => {
  if (passcode.value.length !== 4) return
  loading.value = true
  error.value = ''
  try {
    const res = await api.post('/login', { passcode: passcode.value })
    const { access_token, user } = res.data
    
    localStorage.setItem('webtic_token', access_token)
    localStorage.setItem('webtic_role', user.role)
    localStorage.setItem('webtic_auth', 'true')
    localStorage.setItem('webtic_user', JSON.stringify(user))
    
    router.push('/pos/new-order')
    window.location.reload()
  } catch (err: any) {
    error.value = err.response?.data?.message || 'Invalid passcode.'
    passcode.value = ''
  } finally { loading.value = false }
}
</script>
