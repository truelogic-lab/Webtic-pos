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
                <img v-if="settings.logo_path || settings.logo_url" :src="settings.logo_path?.startsWith('blob:') ? settings.logo_path : settings.logo_url" class="w-100 h-100" style="object-fit: cover;" />
                <i v-else class="ri-image-add-line fs-1 text-secondary"></i>
              </div>
              <div>
                <div class="d-flex justify-content-center gap-2">
                  <label class="btn btn-sm btn-light border fw-medium mb-0">
                    Upload Logo
                    <input type="file" accept="image/*" @change="handleLogoUpload" hidden />
                  </label>
                  <button
                    v-if="settings.logo_path || settings.logo_url || logoFile"
                    type="button"
                    class="btn btn-sm btn-outline-danger"
                    :disabled="deletingLogo"
                    @click="deleteLogo"
                  >
                    {{ deletingLogo ? 'Deleting...' : 'Remove Logo' }}
                  </button>
                </div>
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
              <div class="border rounded-3 p-3 mb-3">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" id="taxInclusive" v-model="settings.tax_inclusive" />
                  <label class="form-check-label fw-semibold text-dark" for="taxInclusive">Menu prices include VAT</label>
                </div>
                <small class="text-secondary">
                  Enabled: menu prices already include VAT. Disabled: VAT is added at checkout.
                </small>
              </div>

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

        <!-- Receipt Customization -->
        <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm">
          <h5 class="fw-bold mb-4 border-bottom pb-3">Receipt Customization</h5>

          <div class="row g-4">
            <div class="col-12">
              <label class="form-label fw-semibold small text-secondary">Receipt Heading</label>
              <input
                type="text"
                class="form-control"
                v-model="settings.receipt_header"
                placeholder="Welcome. We appreciate your business."
              />
            </div>

            <div class="col-md-6">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="receiptLogo" v-model="settings.receipt_show_logo" />
                <label class="form-check-label" for="receiptLogo">Print business logo</label>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="receiptBusiness" v-model="settings.receipt_show_business_info" />
                <label class="form-check-label" for="receiptBusiness">Print business contact details</label>
              </div>
            </div>

            <div class="col-12">
              <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="receiptQr" v-model="settings.receipt_show_qr" />
                <label class="form-check-label" for="receiptQr">Print QR code</label>
              </div>
              <label class="form-label fw-semibold small text-secondary">QR Code Content</label>
              <textarea
                class="form-control"
                rows="2"
                v-model="settings.receipt_qr_content"
                placeholder="Enter your website URL, social page or business information"
              ></textarea>
              <small class="text-secondary">This content will be encoded in the QR code printed on receipts.</small>
            </div>

            <div class="col-12">
              <label class="form-label fw-semibold small text-secondary">Receipt Footer</label>
              <textarea class="form-control" rows="2" v-model="settings.receipt_footer"></textarea>
            </div>
          </div>
        </div>


        <!-- Customer Ordering QR -->
        <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm">
          <h5 class="fw-bold mb-2">Customer Ordering QR</h5>
          <p class="text-secondary small mb-3">
            Customers can scan this code to view your menu and submit an order.
          </p>

          <div v-if="restaurantQrImage" class="text-center">
            <img
              :src="restaurantQrImage"
              alt="Restaurant customer ordering QR code"
              class="restaurant-qr-image mb-3"
            />
            <div class="d-flex justify-content-center gap-2 flex-wrap">
              <button type="button" class="btn btn-primary" @click="downloadRestaurantQr">
                <i class="ri-download-line me-1"></i> Download QR
              </button>
              <button type="button" class="btn btn-light border" @click="printRestaurantQr">
                <i class="ri-printer-line me-1"></i> Print QR
              </button>
            </div>
          </div>

          <button
            v-else
            type="button"
            class="btn btn-primary"
            :disabled="loadingRestaurantQr"
            @click="generateRestaurantQr"
          >
            {{ loadingRestaurantQr ? 'Generating...' : 'Generate Restaurant QR' }}
          </button>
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
import bwipjs from 'bwip-js'
import { useAlert } from '../../composables/useAlert'
import { useSettings } from '../../composables/useSettings'

const { showAlert } = useAlert()
const { updateSettings } = useSettings()
const loading = ref(true)
const saving = ref(false)
const deletingLogo = ref(false)
const logoFile = ref<File | null>(null)

const restaurantQrImage = ref('')
const restaurantQrUrl = ref('')
const loadingRestaurantQr = ref(false)


const settings = reactive<any>({
  company_name: '', phone: '', address: '', receipt_footer: '',
  tax_rate: 16, cash_enabled: true, mpesa_enabled: true,
  show_tax: true, show_discount: true, tax_inclusive: true, logo_path: null,
  receipt_header: '', receipt_show_logo: true, receipt_show_business_info: true,
  receipt_show_qr: false, receipt_qr_content: ''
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

const deleteLogo = async () => {
  deletingLogo.value = true

  try {
    const res = await api.delete('/settings/logo')
    settings.logo_path = null
    settings.logo_url = null
    logoFile.value = null
    updateSettings(res.data)
    showAlert('Logo permanently deleted.', 'success')
  } catch (err: any) {
    showAlert(
      err.response?.data?.message || 'Failed to delete logo.',
      'danger'
    )
  } finally {
    deletingLogo.value = false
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
    formData.append('tax_inclusive', settings.tax_inclusive ? '1' : '0')
    formData.append('receipt_header', settings.receipt_header || '')
    formData.append('receipt_show_logo', settings.receipt_show_logo ? '1' : '0')
    formData.append('receipt_show_business_info', settings.receipt_show_business_info ? '1' : '0')
    formData.append('receipt_show_qr', settings.receipt_show_qr ? '1' : '0')
    formData.append('receipt_qr_content', settings.receipt_qr_content || '')
    
    if (logoFile.value) {
      formData.append('logo', logoFile.value)
    }

    const res = await api.post('/settings', formData)
    Object.assign(settings, res.data)
    updateSettings(res.data)
    logoFile.value = null
    showAlert('Settings saved successfully.', 'success')
  } catch (err: any) {
    const data = err.response?.data
    const validationErrors = data?.errors
      ? Object.values(data.errors).flat().join(' ')
      : ''

    showAlert(
      validationErrors || data?.message || 'Failed to save settings',
      'danger'
    )
    console.error('Settings save error:', data || err)
  } finally {
    saving.value = false
  }
}


const generateRestaurantQr = async () => {
  loadingRestaurantQr.value = true

  try {
    const res = await api.get('/settings/public-order-qr')
    const token = res.data.token

    if (!token) {
      throw new Error('The server did not return an ordering token.')
    }

    restaurantQrUrl.value = `${window.location.origin}/order/${token}`

    const svg = bwipjs.toSVG({
      bcid: 'qrcode',
      text: restaurantQrUrl.value,
      scale: 5,
      padding: 3
    })

    restaurantQrImage.value =
      `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`
  } catch (err: any) {
    showAlert(
      err.response?.data?.message || err.message || 'Could not generate restaurant QR code.',
      'danger'
    )
  } finally {
    loadingRestaurantQr.value = false
  }
}

const downloadRestaurantQr = () => {
  if (!restaurantQrImage.value) return

  const link = document.createElement('a')
  link.href = restaurantQrImage.value
  link.download = 'restaurant-ordering-QR.svg'
  link.click()
}

const printRestaurantQr = () => {
  if (!restaurantQrImage.value) return

  const popup = window.open('', '_blank', 'width=500,height=600')

  if (!popup) {
    showAlert('Allow pop-ups to print the QR code.', 'warning')
    return
  }

  const heading = popup.document.createElement('h2')
  heading.textContent = settings.company_name || 'Order Online'

  const image = popup.document.createElement('img')
  image.src = restaurantQrImage.value
  image.style.cssText = 'width:280px;height:280px;max-width:100%'

  const note = popup.document.createElement('p')
  note.textContent = 'Scan to view our menu and place an order.'

  popup.document.title = 'Restaurant Ordering QR'
  popup.document.body.style.cssText =
    'font-family:Arial;text-align:center;padding:30px'

  popup.document.body.append(heading, image, note)
  popup.document.close()
  popup.focus()
  popup.print()
}

onMounted(loadSettings)
</script>

<style scoped>

.restaurant-qr-image {
  display: block;
  width: 230px;
  height: 230px;
  max-width: 100%;
  margin-left: auto;
  margin-right: auto;
  padding: 10px;
  background: #fff;
  border: 1px solid #e5ebee;
  border-radius: 10px;
}


.bg-light.min-vh-100 {
  background: #f6f8f9 !important;
}

.container-fluid {
  max-width: 1050px !important;
}

h2 {
  color: #1d3039;
  font-size: 1.65rem;
  letter-spacing: -0.045em;
}

h5 {
  color: #263b44;
  font-size: 1rem;
  letter-spacing: -0.02em;
}

.text-secondary {
  color: #74838b !important;
}

.bg-white.border.rounded-3 {
  background: #fff;
  border-color: #e5ebee !important;
  border-radius: 10px !important;
  box-shadow: none !important;
}

.shadow-sm {
  box-shadow: none !important;
}

h5.border-bottom {
  border-color: #edf1f3 !important;
}

.form-label {
  color: #657780 !important;
  font-size: 0.77rem !important;
  margin-bottom: 0.45rem;
}

.form-control {
  min-height: 43px;
  border: 1px solid #e1e8eb;
  border-radius: 7px;
  color: #293f48;
  font-size: 0.88rem;
  box-shadow: none !important;
}

.form-control:focus {
  border-color: #159eae;
  box-shadow: 0 0 0 3px rgba(21, 158, 174, 0.09) !important;
}

.form-check-input {
  width: 2.25em;
  height: 1.2em;
  cursor: pointer;
  box-shadow: none !important;
}

.form-check-input:checked {
  background-color: #159eae;
  border-color: #159eae;
}

.form-check-input:focus {
  border-color: #159eae;
}

.form-check-label {
  font-size: 0.86rem;
}

.d-flex.justify-content-between.align-items-center.border.rounded-3 {
  border-color: #e7edef !important;
  border-radius: 8px !important;
  min-height: 64px;
  transition: background-color 0.15s ease;
}

.d-flex.justify-content-between.align-items-center.border.rounded-3:hover {
  background: #f8fbfc;
}

.d-flex.justify-content-between.align-items-center.border.rounded-3 .text-dark {
  color: #30464f !important;
  font-size: 0.88rem;
}

.text-success {
  color: #159eae !important;
}

.btn-light {
  background: #f7f9fa;
  border-color: #e1e8eb !important;
  color: #425761;
  border-radius: 7px;
}

.btn-primary {
  background: #159eae;
  border-color: #159eae;
  border-radius: 7px;
}

.btn-primary:hover,
.btn-primary:focus {
  background: #108b99;
  border-color: #108b99;
}

.btn-primary:disabled {
  opacity: 0.7;
}

@media (max-width: 767.98px) {
  .bg-light.min-vh-100 {
    padding: 1rem !important;
  }

  .container-fluid {
    padding: 0 !important;
  }

  h2 {
    font-size: 1.4rem;
  }

  .bg-white.border.rounded-3 {
    padding: 1.1rem !important;
  }

  .row.g-4 {
    --bs-gutter-y: 1rem;
  }

  .d-flex.justify-content-end .btn {
    width: 100%;
  }
}
</style>
