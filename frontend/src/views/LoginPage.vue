<template>
  <main class="login-page">
    <section class="login-shell">

      <!-- Branding panel -->
      <aside class="brand-panel">
        <div class="brand-decoration decoration-one"></div>
        <div class="brand-decoration decoration-two"></div>

        <div class="brand-content">
          <div class="brand-logo">
            <img
              v-if="settings.logo_path"
              :src="`http://127.0.0.1:8000/storage/${settings.logo_path}`"
              alt="Company logo"
            />
            <i v-else class="ri-store-2-line"></i>
          </div>

          <div class="brand-copy">
            <span class="brand-label">POINT OF SALE SYSTEM</span>
            <h1>{{ settings.company_name || 'Webtic POS' }}</h1>
            <p>
              Everything your business needs to manage sales,
              inventory and daily operations.
            </p>
          </div>

          <div class="brand-features">
            <div>
              <i class="ri-shield-check-line"></i>
              <span>Secure business access</span>
            </div>
            <div>
              <i class="ri-line-chart-line"></i>
              <span>Manage your business with confidence</span>
            </div>
          </div>
        </div>

        <div class="brand-footer">
          <span>Powered by Webtic POS</span>
          <span>Business management made simple</span>
        </div>
      </aside>

      <!-- Login panel -->
      <section class="form-panel">
        <div class="form-container">

          <div class="mobile-brand">
            <div class="mobile-logo">
              <img
                v-if="settings.logo_path"
                :src="`http://127.0.0.1:8000/storage/${settings.logo_path}`"
                alt="Company logo"
              />
              <i v-else class="ri-store-2-line"></i>
            </div>
            <span>{{ settings.company_name || 'Webtic POS' }}</span>
          </div>

          <div class="welcome-section">
            <span class="welcome-label">WELCOME BACK</span>
            <h2>Sign in to your account</h2>
            <p>Enter your credentials to continue to your workspace.</p>
          </div>

          <!-- Login mode selector -->
          <div class="login-tabs">
            <button
              type="button"
              :class="{ active: loginMode === 'admin' }"
              @click="switchMode('admin')"
            >
              <i class="ri-shield-user-line"></i>
              Manager
            </button>

            <button
              type="button"
              :class="{ active: loginMode === 'staff' }"
              @click="switchMode('staff')"
            >
              <i class="ri-user-line"></i>
              Staff
            </button>
          </div>

          <div class="mode-description">
            <template v-if="loginMode === 'admin'">
              <h3>Manager access</h3>
              <p>Sign in using your registered email and password.</p>
            </template>
            <template v-else>
              <h3>Staff access</h3>
              <p>Enter your four-digit staff passcode.</p>
            </template>
          </div>

          <!-- Error message -->
          <div v-if="error" class="login-error" role="alert">
            <i class="ri-error-warning-line"></i>
            <span>{{ error }}</span>
          </div>

          <!-- Manager login -->
          <form
            v-if="loginMode === 'admin'"
            @submit.prevent="handleAdminLogin"
          >
            <div class="field-group">
              <label for="manager-email">Email address</label>
              <div class="input-wrap">
                <i class="ri-mail-line"></i>
                <input
                  id="manager-email"
                  type="email"
                  v-model="email"
                  placeholder="name@company.com"
                  autocomplete="username"
                  required
                />
              </div>
            </div>

            <div class="field-group">
              <label for="manager-password">Password</label>
              <div class="input-wrap">
                <i class="ri-lock-line"></i>
                <input
                  id="manager-password"
                  :type="showPassword ? 'text' : 'password'"
                  v-model="password"
                  placeholder="Enter your password"
                  autocomplete="current-password"
                  required
                />
                <button
                  type="button"
                  class="password-toggle"
                  @click="showPassword = !showPassword"
                  :aria-label="showPassword ? 'Hide password' : 'Show password'"
                >
                  <i :class="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                </button>
              </div>
            </div>

            <button
              type="submit"
              class="submit-button"
              :disabled="loading"
            >
              <span v-if="loading" class="spinner-border spinner-border-sm"></span>
              <span>{{ loading ? 'Signing in...' : 'Sign in to account' }}</span>
              <i v-if="!loading" class="ri-arrow-right-line"></i>
            </button>
          </form>

          <!-- Staff login -->
          <form v-else @submit.prevent="handleStaffLogin">
            <div class="pin-section">
              <div class="pin-display">
                <div
                  v-for="i in 4"
                  :key="i"
                  class="pin-dot"
                  :class="{ filled: passcode.length >= i }"
                >
                  <span v-if="passcode.length >= i"></span>
                </div>
              </div>

              <div class="pin-caption">
                {{ passcode.length }}/4 digits entered
              </div>
            </div>

            <div class="keypad">
              <button
                v-for="num in ['1','2','3','4','5','6','7','8','9']"
                :key="num"
                type="button"
                class="key-button"
                @click="appendPasscode(num)"
                :disabled="loading"
              >
                {{ num }}
              </button>

              <button
                type="button"
                class="key-button key-action"
                @click="clearPasscode"
                :disabled="loading || !passcode.length"
                aria-label="Delete last digit"
              >
                <i class="ri-delete-back-2-line"></i>
              </button>

              <button
                type="button"
                class="key-button"
                @click="appendPasscode('0')"
                :disabled="loading"
              >
                0
              </button>

              <button
                type="submit"
                class="key-button key-submit"
                :disabled="passcode.length !== 4 || loading"
                aria-label="Submit passcode"
              >
                <span v-if="loading" class="spinner-border spinner-border-sm"></span>
                <i v-else class="ri-arrow-right-line"></i>
              </button>
            </div>
          </form>

          <div class="security-note">
            <i class="ri-lock-2-line"></i>
            <span>Your account is protected by secure authentication.</span>
          </div>

        </div>

        <div class="mobile-footer">
          © {{ new Date().getFullYear() }} Webtic POS. All rights reserved.
        </div>
      </section>

    </section>
  </main>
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
const showPassword = ref(false)

onMounted(async () => {
  if (!settings.isLoaded) await fetchSettings()
})

const switchMode = (mode: 'admin' | 'staff') => {
  loginMode.value = mode
  error.value = ''
  email.value = ''
  password.value = ''
  passcode.value = ''
  showPassword.value = false
}

const appendPasscode = (num: string) => {
  if (passcode.value.length < 4) {
    passcode.value += num
  }
}

const clearPasscode = () => {
  passcode.value = passcode.value.slice(0, -1)
}

const handleAdminLogin = async () => {
  loading.value = true
  error.value = ''

  try {
    const user = await login(email.value, password.value)

    if (user.role === 'admin') {
      router.push('/pos')
    } else {
      router.push('/pos/new-order')
    }
  } catch (err: any) {
    error.value = err.response?.data?.message || 'Invalid credentials.'
  } finally {
    loading.value = false
  }
}

const handleStaffLogin = async () => {
  if (passcode.value.length !== 4) return

  loading.value = true
  error.value = ''

  try {
    const res = await api.post('/login', {
      passcode: passcode.value
    })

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
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  background: #f5f9fa;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 28px;
  color: #172b35;
}

.login-shell {
  width: 100%;
  max-width: 1240px;
  min-height: 740px;
  background: #fff;
  border-radius: 24px;
  overflow: hidden;
  display: grid;
  grid-template-columns: 0.92fr 1.08fr;
  box-shadow: 0 20px 70px rgba(20, 75, 85, 0.09);
}

.brand-panel {
  position: relative;
  overflow: hidden;
  background: linear-gradient(145deg, #06b6d4 0%, #0891b2 55%, #0e7490 100%);
  color: #fff;
  padding: 65px 58px 35px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.brand-content {
  position: relative;
  z-index: 2;
  margin-top: 55px;
}

.brand-logo {
  width: 78px;
  height: 78px;
  border-radius: 20px;
  background: #fff;
  color: #0891b2;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 36px;
  overflow: hidden;
  margin-bottom: 45px;
  box-shadow: 0 10px 30px rgba(0, 60, 75, 0.15);
}

.brand-logo img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.brand-label,
.welcome-label {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 2px;
}

.brand-label {
  color: rgba(255,255,255,.8);
}

.brand-copy h1 {
  font-size: clamp(30px, 3vw, 42px);
  font-weight: 800;
  line-height: 1.2;
  margin: 15px 0;
  overflow-wrap: anywhere;
}

.brand-copy p {
  max-width: 390px;
  color: rgba(255,255,255,.88);
  font-size: 15px;
  line-height: 1.9;
}

.brand-features {
  margin-top: 55px;
  display: grid;
  gap: 19px;
}

.brand-features div {
  display: flex;
  align-items: center;
  gap: 13px;
  font-size: 13px;
  color: rgba(255,255,255,.95);
}

.brand-features i {
  font-size: 19px;
}

.brand-footer {
  position: relative;
  z-index: 2;
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 11px;
  color: rgba(255,255,255,.75);
}

.brand-decoration {
  position: absolute;
  border: 1px solid rgba(255,255,255,.14);
  border-radius: 50%;
  pointer-events: none;
}

.decoration-one {
  width: 420px;
  height: 420px;
  right: -210px;
  top: -100px;
}

.decoration-two {
  width: 570px;
  height: 570px;
  right: -280px;
  top: -175px;
}

.form-panel {
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 65px 11%;
}

.form-container {
  width: 100%;
  max-width: 430px;
  margin: auto;
}

.mobile-brand,
.mobile-footer {
  display: none;
}

.welcome-section {
  margin-bottom: 30px;
}

.welcome-label {
  color: #0891b2;
}

.welcome-section h2 {
  font-size: 29px;
  font-weight: 800;
  margin: 12px 0 8px;
  color: #172b35;
}

.welcome-section p,
.mode-description p {
  color: #82939b;
  font-size: 13px;
  line-height: 1.7;
  margin: 0;
}

.login-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  padding: 5px;
  background: #f0f7f8;
  border-radius: 12px;
  gap: 5px;
  margin-bottom: 29px;
}

.login-tabs button {
  border: 0;
  background: transparent;
  border-radius: 9px;
  padding: 12px 8px;
  font-size: 13px;
  font-weight: 700;
  color: #82939b;
  transition: all .2s ease;
}

.login-tabs button i {
  margin-right: 7px;
}

.login-tabs button.active {
  background: #fff;
  color: #0891b2;
  box-shadow: 0 2px 9px rgba(20, 75, 85, .08);
}

.mode-description {
  margin-bottom: 23px;
}

.mode-description h3 {
  font-size: 17px;
  font-weight: 800;
  margin: 0 0 5px;
  color: #203842;
}

.login-error {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 10px;
  background: #fff1f1;
  color: #c43d3d;
  font-size: 12px;
  margin-bottom: 20px;
}

.login-error i {
  font-size: 18px;
}

.field-group {
  margin-bottom: 20px;
}

.field-group label {
  display: block;
  color: #344c56;
  font-size: 12px;
  font-weight: 700;
  margin-bottom: 9px;
}

.input-wrap {
  display: flex;
  align-items: center;
  height: 54px;
  padding: 0 15px;
  border: 1px solid #e4edef;
  background: #f8fbfc;
  border-radius: 10px;
  transition: all .2s ease;
}

.input-wrap:focus-within {
  border-color: #06b6d4;
  background: #fff;
  box-shadow: 0 0 0 3px rgba(6, 182, 212, .10);
}

.input-wrap > i {
  color: #8da3ac;
  font-size: 18px;
  margin-right: 12px;
}

.input-wrap input {
  min-width: 0;
  width: 100%;
  height: 100%;
  border: 0;
  outline: none;
  background: transparent;
  color: #203842;
  font-size: 13px;
}

.input-wrap input::placeholder {
  color: #a7b5ba;
}

.password-toggle {
  border: 0;
  background: transparent;
  color: #82939b;
  padding: 5px;
  font-size: 18px;
}

.submit-button {
  width: 100%;
  height: 54px;
  margin-top: 8px;
  border: 0;
  border-radius: 10px;
  background: #06a9c7;
  color: #fff;
  font-size: 13px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 11px;
  transition: all .2s ease;
}

.submit-button:hover:not(:disabled) {
  background: #0891b2;
  transform: translateY(-1px);
  box-shadow: 0 7px 18px rgba(6, 169, 199, .2);
}

.submit-button:disabled {
  opacity: .65;
  cursor: not-allowed;
}

.pin-section {
  text-align: center;
  margin: 25px 0;
}

.pin-display {
  display: flex;
  justify-content: center;
  gap: 17px;
}

.pin-dot {
  width: 49px;
  height: 49px;
  border-radius: 13px;
  border: 1.5px solid #dce8eb;
  background: #f8fbfc;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all .2s ease;
}

.pin-dot.filled {
  border-color: #06b6d4;
  background: #e6faff;
}

.pin-dot span {
  width: 10px;
  height: 10px;
  background: #0891b2;
  border-radius: 50%;
}

.pin-caption {
  font-size: 11px;
  color: #94a5ab;
  margin-top: 12px;
}

.keypad {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
}

.key-button {
  height: 58px;
  border: 1px solid #e7eff1;
  border-radius: 11px;
  background: #f8fbfc;
  color: #29434d;
  font-size: 20px;
  font-weight: 700;
  transition: all .15s ease;
}

.key-button:hover:not(:disabled) {
  border-color: #06b6d4;
  background: #eafaff;
  color: #0891b2;
}

.key-button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.key-action {
  color: #82939b;
  font-size: 19px;
}

.key-submit {
  border-color: #06a9c7;
  background: #06a9c7;
  color: #fff;
}

.key-submit:hover:not(:disabled) {
  background: #0891b2;
  color: #fff;
}

.security-note {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: #9aabb1;
  font-size: 11px;
  margin-top: 38px;
  text-align: center;
}

.security-note i {
  color: #08a8c5;
  font-size: 15px;
}

@media (max-width: 991px) {
  .login-page {
    padding: 0;
    background: #fff;
  }

  .login-shell {
    min-height: 100vh;
    max-width: none;
    grid-template-columns: 1fr;
    border-radius: 0;
    box-shadow: none;
  }

  .brand-panel {
    display: none;
  }

  .form-panel {
    padding: 35px 25px;
    min-height: 100vh;
  }

  .form-container {
    max-width: 460px;
  }

  .mobile-brand {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 11px;
    margin-bottom: 48px;
    font-size: 21px;
    font-weight: 800;
    color: #203842;
  }

  .mobile-logo {
    width: 43px;
    height: 43px;
    background: #06b6d4;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 22px;
    overflow: hidden;
  }

  .mobile-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
  }

  .mobile-footer {
    display: block;
    text-align: center;
    color: #a1afb4;
    font-size: 10px;
    padding-top: 30px;
  }
}

@media (max-width: 420px) {
  .form-panel {
    padding: 25px 20px;
  }

  .mobile-brand {
    margin-bottom: 38px;
  }

  .welcome-section h2 {
    font-size: 25px;
  }

  .key-button {
    height: 54px;
  }

  .pin-dot {
    width: 45px;
    height: 45px;
  }
}
</style>
