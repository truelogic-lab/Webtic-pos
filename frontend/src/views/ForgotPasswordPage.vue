<template>
  <div class="d-flex min-vh-100 bg-white">
    <div class="col-12 d-flex align-items-center justify-content-center p-4">
      <div class="w-100" style="max-width: 420px;" >
        
        <div class="text-center mb-5">
          <router-link to="/" class="text-decoration-none">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 me-2 align-middle" style="width:40px;height:40px;background:#06b6d4;">
              <i class="ri-restaurant-2-line text-white fs-5"></i>
            </span>
            <span class="fs-3 fw-bold text-dark align-middle">Webtic <span style="color:#06b6d4;">POS</span></span>
          </router-link>
        </div>

        <div class="mb-5 text-center">
          <h3 class="fw-bold mb-2">Forgot Password?</h3>
          <p class="text-secondary">Enter your registered email address and we will send you a secure link to reset your password.</p>
        </div>

        <form @submit.prevent="handleReset">
          <div class="mb-5">
            <label class="form-label fw-semibold small">Email Address</label>
            <div class="input-group input-group-lg">
              <span class="input-group-text bg-light border-end-0"><i class="ri-mail-line text-secondary"></i></span>
              <input type="email" class="form-control bg-light border-start-0 ps-0" placeholder="name@restaurant.co.ke" v-model="email" required />
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold mb-4" :disabled="loading">
            <span v-if="loading" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
            {{ loading ? 'Sending...' : 'Send Reset Link' }}
          </button>
          
          <p class="text-center text-secondary small mb-0">
            Remember your password? <router-link to="/login" class="text-primary fw-semibold text-decoration-none">Back to login</router-link>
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

const email = ref('')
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

const handleReset = () => {
  if (!email.value) {
    showToast('Please enter your email address.', 'error')
    return
  }

  loading.value = true
  
  setTimeout(() => {
    loading.value = false
    showToast('Reset link sent. Please check your inbox.', 'success')
    email.value = ''
  }, 1200)
}
</script>

<style scoped>
.input-group-text { border-color: #e2e8f0; }
.form-control { border-color: #e2e8f0; }
.form-control:focus { background-color: #fff !important; border-color: #06b6d4; box-shadow: 0 0 0 0.25rem rgba(6, 182, 212, 0.1); }
</style>
