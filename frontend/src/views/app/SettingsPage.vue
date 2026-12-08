<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 900px;">
      
      <!-- Header -->
      <div class="mb-5">
        <h2 class="fw-bold mb-1">Settings</h2>
        <p class="text-secondary mb-0">Manage your restaurant profile and POS preferences.</p>
      </div>

      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary"></div>
      </div>

      <form v-else @submit.prevent="saveSettings">
        
        <!-- General Settings Card -->
        <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm">
          <h5 class="fw-bold mb-4 border-bottom pb-3">Restaurant Profile</h5>
          
          <div class="row g-4">
            <!-- Logo Upload -->
            <div class="col-12 text-center mb-2">
              <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center border mb-2 overflow-hidden" style="width: 100px; height: 100px;">
                <img v-if="settings.logo_path" :src="settings.logo_path.startsWith('blob:') ? settings.logo_path : `http://127.0.0.1:8000/storage/${settings.logo_path}`" class="w-100 h-100" style="object-fit: cover;" />
                <i v-else class="ri-image-add-line fs-1 text-secondary"></i>
              </div>
              <div>
                <label class="btn btn-sm btn-light border fw-medium mb-0">
                  Upload Logo
                  <input type="file" accept="image/*" @change="handleLogoUpload" hidden />
                </label>
              </div>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold small text-secondary">Restaurant Name</label>
              <input type="text" class="form-control" v-model="settings.company_name" required />
            </div>
            
            <div class="col-md-6">
              <label class="form-label fw-semibold small text-secondary">Phone Number</label>
              <input type="text" class="form-control" v-model="settings.phone" />
            </div>
            
            <div class="col-12">
              <label class="form-label fw-semibold small text-secondary">Physical Address</label>
              <input type="text" class="form-control" v-model="settings.address" />
            </div>
          </div>
        </div>

        <!-- Receipt Settings Card -->
        <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm">
          <h5 class="fw-bold mb-4 border-bottom pb-3">Receipt & Tax</h5>
          
          <div class="row g-4">
            <div class="col-md-6">
              <label class="form-label fw-semibold small text-secondary">Default Tax Rate (%)</label>
              <input type="number" class="form-control" v-model="settings.tax_rate" min="0" />
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small text-secondary">Receipt Footer Message</label>
              <input type="text" class="form-control" v-model="settings.receipt_footer" />
            </div>
            
            <div class="col-12">
              <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="showTax" v-model="settings.show_tax" />
                <label class="form-check-label text-dark" for="showTax">Show Tax on POS and Receipt</label>
              </div>
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="showDiscount" v-model="settings.show_discount" />
                <label class="form-check-label text-dark" for="showDiscount">Enable Discounts on POS</label>
              </div>
            </div>
          </div>
        </div>

        <!-- Payment Settings Card -->
        <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm">
          <h5 class="fw-bold mb-4 border-bottom pb-3">Payment Methods</h5>
          
          <div class="d-flex justify-content-between align-items-center border rounded-3 p-3 mb-3">
            <div class="d-flex align-items-center gap-3">
              <i class="ri-money-dollar-circle-line fs-3 text-success"></i>
              <span class="fw-semibold text-dark">Cash Payments</span>
            </div>
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" v-model="settings.cash_enabled" />
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center border rounded-3 p-3">
            <div class="d-flex align-items-center gap-3">
              <i class="ri-smartphone-line fs-3 text-success"></i>
              <span class="fw-semibold text-dark">M-Pesa Payments</span>
            </div>
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" v-model="settings.mpesa_enabled" />
            </div>
          </div>
        </div>

        <!-- Save Button -->
        <div class="d-flex justify-content-end mb-5">
          <button type="submit" class="btn btn-primary px-5 fw-bold py-3" :disabled="saving">
            {{ saving ? 'Saving...' : 'Save Settings' }}
          </button>
        </div>

      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import { useSettings } from '../../composables/useSettings'

const { showAlert } = useAlert()
const { updateSettings } = useSettings()
const loading = ref(true)
const saving = ref(false)
const logoFile = ref<File | null>(null)

const settings = reactive<any>({
  company_name: '', phone: '', address: '', receipt_footer: '',
  tax_rate: 16, cash_enabled: true, mpesa_enabled: true,
  show_tax: true, show_discount: true, logo_path: null
})

const loadSettings = async () => {
  try {
    const res = await api.get('/settings')
    Object.assign(settings, res.data)
  } catch (err) { 
    showAlert('Failed to load settings', 'danger') 
  } finally { 
    loading.value = false 
  }
}

const handleLogoUpload = (event: Event) => {
  const target = event.target as HTMLInputElement
  if (target.files && target.files[0]) {
    logoFile.value = target.files[0]
    settings.logo_path = URL.createObjectURL(target.files[0])
  }
}

const saveSettings = async () => {
  saving.value = true
  try {
    const formData = new FormData()
    formData.append('company_name', settings.company_name || '')
    formData.append('phone', settings.phone || '')
    formData.append('address', settings.address || '')
    formData.append('receipt_footer', settings.receipt_footer || '')
    formData.append('tax_rate', String(settings.tax_rate || 16))
    formData.append('cash_enabled', settings.cash_enabled ? '1' : '0')
    formData.append('mpesa_enabled', settings.mpesa_enabled ? '1' : '0')
    formData.append('show_tax', settings.show_tax ? '1' : '0')
    formData.append('show_discount', settings.show_discount ? '1' : '0')
    
    if (logoFile.value) {
      formData.append('logo', logoFile.value)
    }

    const res = await api.post('/settings', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    Object.assign(settings, res.data)
    updateSettings(res.data)
    logoFile.value = null
    showAlert('Settings saved successfully.', 'success')
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to save settings', 'danger')
  } finally {
    saving.value = false
  }
}

onMounted(loadSettings)
</script>
