<template>
  <div class="d-flex min-vh-100 bg-white">
    <div class="d-none d-lg-flex col-lg-5 position-relative align-items-center justify-content-center" style="background-image: url('/hero.png'); background-size: cover; background-position: center;">
      <div class="position-absolute top-0 start-0 w-100 h-100" style="background: rgba(15, 23, 42, 0.7);"></div>
      <div class="position-relative z-1 text-center px-5" >
        <span class="d-inline-flex align-items-center justify-content-center rounded-4 mb-4 shadow-lg" style="width:64px;height:64px;background:#06b6d4;">
          <i class="ri-restaurant-2-line text-white fs-1"></i>
        </span>
        <h2 class="text-white fw-bold display-5 mb-3">Start Growing</h2>
        <p class="text-white-50 lead mb-0" style="max-width: 400px; margin: 0 auto;">
          Join hundreds of restaurants using Webtic POS to serve faster and smarter.
        </p>
      </div>
    </div>

    <div class="col-12 col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5">
      <div class="w-100" style="max-width: 520px;" >
        <div class="d-lg-none text-center mb-5">
          <span class="d-inline-flex align-items-center justify-content-center rounded-3 me-2 align-middle" style="width:40px;height:40px;background:#06b6d4;">
            <i class="ri-restaurant-2-line text-white fs-5"></i>
          </span>
          <span class="fs-3 fw-bold text-dark align-middle">Webtic <span style="color:#06b6d4;">POS</span></span>
        </div>

        <div class="mb-5">
          <h3 class="fw-bold mb-2">Create an Account</h3>
          <p class="text-secondary">Set up your restaurant in minutes. No credit card required.</p>
        </div>

        <form @submit.prevent="handleSignUp">
          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label fw-semibold small">First Name</label>
              <input type="text" class="form-control form-control-lg bg-light" placeholder="Enter first name" v-model="firstName" required />
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Last Name</label>
              <input type="text" class="form-control form-control-lg bg-light" placeholder="Enter last name" v-model="lastName" required />
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold small">Restaurant Name</label>
            <div class="input-group input-group-lg">
              <span class="input-group-text bg-light border-end-0"><i class="ri-store-line text-secondary"></i></span>
              <input type="text" class="form-control bg-light border-start-0 ps-0" placeholder="Enter your restaurant name" v-model="restaurantName" required />
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold small">Email Address</label>
            <div class="input-group input-group-lg">
              <span class="input-group-text bg-light border-end-0"><i class="ri-mail-line text-secondary"></i></span>
              <input type="email" class="form-control bg-light border-start-0 ps-0" placeholder="name@restaurant.co.ke" v-model="email" required />
            </div>
          </div>

          <div class="mb-5">
            <label class="form-label fw-semibold small">Password</label>
            <div class="input-group input-group-lg">
              <span class="input-group-text bg-light border-end-0"><i class="ri-lock-line text-secondary"></i></span>
              <input :type="showPassword ? 'text' : 'password'" class="form-control bg-light border-start-0 border-end-0 ps-0" placeholder="Create a secure password" v-model="password" required />
              <button class="input-group-text bg-light border-start-0 text-secondary" type="button" @click="showPassword = !showPassword">
                <i :class="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold mb-4" :disabled="loading">
            <span v-if="loading" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
            {{ loading ? 'Creating account...' : 'Sign Up' }}
          </button>
          
          <p class="text-center text-secondary small mb-0">
            Already have an account? <router-link to="/login" class="text-primary fw-semibold text-decoration-none">Log in</router-link>
          </p>
        </form>
      </div>
    </div>

    <!-- Toast Notification -->
    <ToastNotification 
      v-if="toast.show" 
      :message="toast.message" 
      :type="toast.type" 
      @close="toast.show = false" 
    />
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import ToastNotification from '../components/ToastNotification.vue'

const firstName = ref('')
const lastName = ref('')
const restaurantName = ref('')
const email = ref('')
const password = ref('')
const showPassword = ref(false)
const loading = ref(false)

const toast = reactive({
  show: false,
  message: '',
  type: 'success' as 'success' | 'error'
})

const showToast = (message: string, type: 'success' | 'error' = 'success') => {
  toast.message = message
  toast.type = type
  toast.show = true
  setTimeout(() => { toast.show = false }, 4000)
}

const handleSignUp = () => {
  if (!firstName.value || !lastName.value || !restaurantName.value || !email.value || !password.value) {
    showToast('Please fill in all fields.', 'error')
    return
  }
  
  if (password.value.length < 8) {
    showToast('Password must be at least 8 characters.', 'error')
    return
  }

  loading.value = true
  
  setTimeout(() => {
    loading.value = false
    showToast('Account created successfully. Redirecting to login...', 'success')
    // setTimeout(() => router.push('/login'), 1500)
  }, 1200)
}
</script>

<style scoped>
.input-group-text { border-color: #e2e8f0; }
.form-control { border-color: #e2e8f0; }
.form-control:focus { background-color: #fff !important; border-color: #06b6d4; box-shadow: 0 0 0 0.25rem rgba(6, 182, 212, 0.1); }
</style>
