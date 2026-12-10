<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Menu Items</h2>
          <p class="text-secondary mb-0">Manage your food, drinks, and inventory.</p>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-outline-primary fw-medium" @click="openCategoryModal">
            <i class="ri-folder-settings-line me-1"></i> Categories
          </button>
          <button class="btn btn-primary fw-medium" @click="openAddModal">
            <i class="ri-add-line me-1"></i> Add New Item
          </button>
        </div>
      </div>

      <div class="row g-3">
        <div v-for="item in items" :key="item.id" class="col-12">
          <div class="card border-0 shadow-sm p-3" style="border-radius: 0.75rem; border-left: 4px solid #06b6d4 !important;">
            <div class="d-flex align-items-center justify-content-between">
              <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center overflow-hidden" style="width: 56px; height: 56px;">
                  <img v-if="item.image_path" :src="`http://127.0.0.1:8000/storage/${item.image_path}`" class="w-100 h-100" style="object-fit: cover;" />
                  <i v-else :class="item.icon || 'ri-restaurant-line'" class="fs-4"></i>
                </div>
                <div>
                  <h6 class="fw-bold mb-1 text-dark">{{ item.name }}</h6>
                  <div class="d-flex gap-3 text-secondary small">
                    <span><i class="ri-price-tag-3-line"></i> KSh {{ parseFloat(item.price).toLocaleString() }}</span>
                    <span><i class="ri-archive-line"></i> {{ item.quantity || 0 }} {{ item.unit || 'pcs' }}</span>
                    <span v-if="item.barcode"><i class="ri-barcode-line"></i> {{ item.barcode }}</span>
                  </div>
                </div>
              </div>
              <div class="d-flex align-items-center gap-3">
                <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary">{{ item.category?.name || 'Uncategorized' }}</span>
                <button class="btn btn-sm btn-light text-dark border" @click="printBarcode(item)" title="Print Barcode"><i class="ri-printer-line"></i></button>
                <button class="btn btn-sm btn-light text-primary" @click="openEditModal(item)"><i class="ri-edit-line"></i></button>
                <button class="btn btn-sm btn-light text-danger" @click="deleteItem(item.id)"><i class="ri-delete-bin-line"></i></button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Barcode Modal -->
      <div v-if="showBarcodeModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.7);" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content border-0 shadow-lg rounded-4 p-0 overflow-hidden" style="max-width: 350px; margin: auto;">
            
            <div class="p-4 bg-white text-center" id="print-area">
              <h5 class="fw-bold mb-1">POULTRY PRODUCT LABEL</h5>
              <p class="text-secondary small mb-3">INVENTORY</p>
              
              <div class="bg-light rounded-3 p-3 mb-3">
                <h4 class="fw-bold mb-0 text-uppercase">{{ barcodeItem.name }}</h4>
              </div>

              <div class="row g-2 text-start mb-3 small">
                <div class="col-6"><strong>PRODUCT CODE:</strong><br />{{ barcodeItem.barcode || 'N/A' }}</div>
                <div class="col-6"><strong>CATEGORY:</strong><br />{{ barcodeItem.category?.name }}</div>
                <div class="col-6"><strong>UNIT:</strong><br />{{ barcodeItem.unit?.toUpperCase() }}</div>
                <div class="col-6"><strong>PRICE:</strong><br />KES {{ parseFloat(barcodeItem.price).toFixed(2) }}</div>
              </div>

              <div class="text-center my-3">
                <canvas ref="barcodeCanvas" class="w-100"></canvas>
              </div>
              
              <p class="text-secondary mb-0" style="font-size: 0.7rem;">INTERNAL PRODUCT BARCODE • MADE FOR POS SCANNING</p>
            </div>

            <div class="bg-light border-top p-3 d-flex gap-2">
              <button class="btn btn-outline-secondary w-50 fw-medium" @click="showBarcodeModal = false">Close</button>
              <button class="btn btn-primary w-50 fw-bold" @click="printLabel">Print</button>
            </div>

          </div>
        </div>
      </div>

      <!-- Manage Categories Modal -->
      <div v-if="showCategoryModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.5);" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom p-4">
              <h5 class="modal-title fw-bold">Manage Categories</h5>
              <button type="button" class="btn-close" @click="showCategoryModal = false"></button>
            </div>
            <div class="modal-body p-4">
              <form @submit.prevent="saveCategory" class="mb-4">
                <label class="form-label fw-semibold small">Add New Category</label>
                <div class="input-group">
                  <input type="text" class="form-control" v-model="newCategoryName" placeholder="e.g., Local Dishes" required />
                  <button type="submit" class="btn btn-primary fw-bold px-4">Add</button>
                </div>
              </form>
              <hr />
              <h6 class="fw-bold mb-3 small text-uppercase text-secondary">Existing Categories</h6>
              <ul class="list-group list-group-flush mb-0">
                <li v-for="cat in categories" :key="cat.id" class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                  <div>
                    <h6 class="fw-bold mb-0">{{ cat.name }}</h6>
                    <small class="text-secondary">{{ cat.menu_items_count }} products</small>
                  </div>
                  <button class="btn btn-sm btn-light text-danger" @click="triggerDeleteCategory(cat)" :disabled="cat.menu_items_count > 0" :title="cat.menu_items_count > 0 ? 'Remove products first' : 'Delete category'">
                    <i class="ri-delete-bin-line"></i>
                  </button>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <!-- Delete Category Confirmation Modal -->
      <div v-if="showDeleteCatModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.6); z-index: 1060;" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
          <div class="modal-content border-0 shadow-lg rounded-4 text-center p-4">
            <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px;">
              <i class="ri-folder-warning-line fs-2"></i>
            </div>
            <h5 class="fw-bold mb-2">Delete "{{ selectedCategory?.name }}"?</h5>
            <p class="text-secondary small mb-4">This will permanently delete the category.</p>
            <div class="d-flex gap-2">
              <button class="btn btn-light w-100 fw-medium" @click="showDeleteCatModal = false">Cancel</button>
              <button class="btn btn-danger w-100 fw-bold" @click="confirmDeleteCategory">Delete</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Barcode Scanner Modal -->
      <div v-if="showScanner" class="modal fade show d-block" style="background: rgba(15,23,42,0.7); z-index: 1080;" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content border-0 rounded-0">
            <div class="modal-header">
              <h5 class="modal-title fw-bold">Scan Product Barcode</h5>
              <button type="button" class="btn-close" @click="closeScanner"></button>
            </div>
            <div class="modal-body">
              <p class="text-secondary small">Point your phone camera at the product barcode.</p>
              <div id="barcode-reader" style="width: 100%;"></div>
              <p v-if="scannerError" class="text-danger small mt-3">{{ scannerError }}</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" @click="closeScanner">Cancel</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Add/Edit Item Modal -->
      <div v-if="showModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.5);" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom p-4">
              <h5 class="modal-title fw-bold">{{ isEditing ? 'Edit Item' : 'Add New Item' }}</h5>
              <button type="button" class="btn-close" @click="closeModal"></button>
            </div>
            <div class="modal-body p-4">
              <form @submit.prevent="saveItem">
                <div class="row g-3">
                  <div class="col-12 text-center mb-2">
                    <label class="cursor-pointer">
                      <div class="bg-light rounded-3 d-inline-flex align-items-center justify-content-center border overflow-hidden" style="width: 100px; height: 100px;">
                        <img v-if="previewImage" :src="previewImage" class="w-100 h-100" style="object-fit: cover;" />
                        <i v-else class="ri-image-add-line fs-1 text-secondary"></i>
                      </div>
                      <input type="file" accept="image/*" @change="handleImage" hidden />
                    </label>
                  </div>

                  <div class="col-md-8"><label class="form-label fw-semibold small">Item Name</label><input type="text" class="form-control" v-model="form.name" required /></div>
                  
                  <div class="col-md-4 position-relative">
                    <label class="form-label fw-semibold small">Category</label>
                    <div class="input-group" @click="showDropdown = !showDropdown">
                      <input type="text" class="form-control" v-model="categorySearch" placeholder="Select Category" readonly />
                      <span class="input-group-text bg-white border-start-0"><i class="ri-arrow-down-s-line text-secondary"></i></span>
                    </div>
                    <div v-if="showDropdown" class="position-absolute w-100 bg-white border rounded-3 shadow-lg mt-1 overflow-hidden" style="z-index: 1050; max-height: 200px; overflow-y: auto;">
                      <div v-for="cat in categories" :key="cat.id" class="px-3 py-2 border-bottom text-dark small dropdown-hover" style="cursor: pointer;" @mousedown.prevent="selectCategory(cat)">
                        {{ cat.name }}
                      </div>
                    </div>
                  </div>

                  <div class="col-md-4"><label class="form-label fw-semibold small">Buying Price</label><input type="number" class="form-control" v-model="form.buying_price" /></div>
                  <div class="col-md-4"><label class="form-label fw-semibold small">Selling Price</label><input type="number" class="form-control" v-model="form.price" required /></div>
                  <div class="col-md-4">
                    <label class="form-label fw-semibold small">Barcode / SKU <span class="text-muted">(Leave blank to auto-generate)</span></label>
                    <div class="input-group">
                      <input type="text" class="form-control" v-model="form.barcode" placeholder="Scan or enter barcode" />
                      <button type="button" class="btn btn-outline-primary" @click="openScanner">
                        <i class="ri-camera-line"></i> Scan
                      </button>
                    </div>
                  </div>
                  <div class="col-md-4"><label class="form-label fw-semibold small">Quantity</label><input type="number" class="form-control" v-model="form.quantity" /></div>
                  
                  <!-- Dynamic Unit Select -->
                  <div class="col-md-4">
                    <label class="form-label fw-semibold small">Unit</label>
                    <select class="form-select" v-model="form.unit">
                      <option v-for="u in units" :key="u.id" :value="u.abbreviation">{{ u.name }} ({{ u.abbreviation }})</option>
                    </select>
                  </div>

                  <div class="col-md-4"><label class="form-label fw-semibold small">Status</label><select class="form-select" v-model="form.is_available"><option :value="true">Available</option><option :value="false">Out of Stock</option></select></div>
                  <div class="col-12"><label class="form-label fw-semibold small">Details</label><textarea class="form-control" rows="2" v-model="form.details"></textarea></div>
                  
                  <div class="col-12 mt-4"><button type="submit" class="btn btn-primary w-100 fw-bold">{{ isEditing ? 'Save Changes' : 'Add Item' }}</button></div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, onUnmounted, nextTick } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'
import bwipjs from 'bwip-js'
import { Html5Qrcode } from 'html5-qrcode'

const { showAlert } = useAlert()
const items = ref<any[]>([])
const categories = ref<any[]>([])
const units = ref<any[]>([])
const showModal = ref(false)
const showCategoryModal = ref(false)
const showDeleteCatModal = ref(false)
const isEditing = ref(false)
const previewImage = ref<string | null>(null)
const imageFile = ref<File | null>(null)
const newCategoryName = ref('')
const selectedCategory = ref<any>(null)

// Barcode Modal State
const showBarcodeModal = ref(false)
const barcodeItem = ref<any>({})
const barcodeCanvas = ref<HTMLCanvasElement | null>(null)

const showScanner = ref(false)
const scannerError = ref('')
let barcodeScanner: Html5Qrcode | null = null
let scannerStarting = false


// Custom dropdown state
const showDropdown = ref(false)
const categorySearch = ref('')

const form = reactive({ 
  id: null, category_id: '', name: '', price: '', buying_price: '', quantity: '', unit: 'pcs', barcode: '', details: '', is_available: true, icon: 'ri-restaurant-line' 
})

const fetchData = async () => {
  try {
    const [iRes, cRes, uRes] = await Promise.all([
      api.get('/menu-items'), 
      api.get('/categories'),
      api.get('/units')
    ])
    items.value = iRes.data
    categories.value = cRes.data
    units.value = uRes.data
  } catch (err) { showAlert('Failed to load data', 'danger') }
}

onMounted(fetchData)

const openCategoryModal = () => { newCategoryName.value = ''; showCategoryModal.value = true }

const saveCategory = async () => {
  try {
    await api.post('/categories', { name: newCategoryName.value })
    showAlert('Category added', 'success')
    newCategoryName.value = ''
    fetchData()
  } catch (err: any) { showAlert(err.response?.data?.message || 'Failed to add category', 'danger') }
}

const triggerDeleteCategory = (cat: any) => { selectedCategory.value = cat; showDeleteCatModal.value = true }

const confirmDeleteCategory = async () => {
  if (!selectedCategory.value) return
  try {
    await api.delete(`/categories/${selectedCategory.value.id}`)
    showAlert('Category deleted', 'danger')
    showDeleteCatModal.value = false
    fetchData()
  } catch (err: any) { showAlert('Failed to delete category', 'danger') }
}

const handleImage = (e: Event) => {
  const target = e.target as HTMLInputElement
  if (target.files && target.files[0]) {
    imageFile.value = target.files[0]
    previewImage.value = URL.createObjectURL(target.files[0])
  }
}

const selectCategory = (cat: any) => { form.category_id = cat.id; categorySearch.value = cat.name; showDropdown.value = false }

const openAddModal = () => {
  isEditing.value = false
  Object.assign(form, { id: null, category_id: '', name: '', price: '', buying_price: '', quantity: '', unit: 'pcs', barcode: '', details: '', is_available: true, icon: 'ri-restaurant-line' })
  categorySearch.value = ''
  imageFile.value = null
  previewImage.value = null
  showModal.value = true
}

const openEditModal = (item: any) => {
  isEditing.value = true
  Object.assign(form, item)
  categorySearch.value = item.category?.name || ''
  imageFile.value = null
  previewImage.value = item.image_path ? `http://127.0.0.1:8000/storage/${item.image_path}` : null
  showModal.value = true
}

const closeModal = () => { showModal.value = false; showDropdown.value = false }

const saveItem = async () => {
  try {
    const formData = new FormData()
    Object.entries(form).forEach(([key, value]) => {
      if (key !== 'is_available' && value !== null && value !== undefined) {
        formData.append(key, String(value))
      }
    })
    formData.append('is_available', form.is_available ? '1' : '0')
    if (imageFile.value) formData.append('image', imageFile.value)
    
    if (isEditing.value) {
      formData.append('_method', 'PUT') 
      await api.post(`/menu-items/${form.id}`, formData, { headers: { 'Content-Type': 'multipart/form-data' } })
      showAlert('Item updated', 'success')
    } else {
      await api.post('/menu-items', formData, { headers: { 'Content-Type': 'multipart/form-data' } })
      showAlert('Item added', 'success')
    }
    closeModal()
    fetchData()
  } catch (err: any) { showAlert(err.response?.data?.message || 'Failed to save', 'danger') }
}

const deleteItem = async (id: number) => {
  try {
    await api.delete(`/menu-items/${id}`)
    showAlert('Item deleted', 'danger')
    fetchData()
  } catch (err) { showAlert('Failed to delete', 'danger') }
}

// Camera barcode scanning
const openScanner = async () => {
  scannerError.value = ''
  showScanner.value = true
  await nextTick()

  try {
    barcodeScanner = new Html5Qrcode('barcode-reader')
    scannerStarting = true

    await barcodeScanner.start(
      { facingMode: 'environment' },
      {
        fps: 10,
        qrbox: { width: 280, height: 140 },
        aspectRatio: 1.5
      },
      async (decodedText) => {
        form.barcode = decodedText.trim()
        showAlert('Barcode scanned. Save the product to keep it.', 'success')
        await closeScanner()
      },
      () => {}
    )
  } catch (error: any) {
    scannerError.value = error?.message || 'Unable to start the camera. Allow camera access and try again.'
    if (barcodeScanner) {
      try { await barcodeScanner.clear() } catch {}
      barcodeScanner = null
    }
  } finally {
    scannerStarting = false
  }
}

const closeScanner = async () => {
  showScanner.value = false

  if (barcodeScanner) {
    try {
      if (barcodeScanner.isScanning) {
        await barcodeScanner.stop()
      }
      await barcodeScanner.clear()
    } catch (error) {
      console.warn('Scanner cleanup:', error)
    } finally {
      barcodeScanner = null
    }
  }
}

// Barcode generation and printing
const printBarcode = async (item: any) => {
  barcodeItem.value = item
  showBarcodeModal.value = true

  await nextTick()

  if (barcodeCanvas.value) {
    try {
      const codeToRender = item.barcode || 'PRD-' + Math.floor(Math.random() * 1000000)
      
      bwipjs.toCanvas(barcodeCanvas.value, {
        bcid: 'code128',
        text: codeToRender,
        scale: 3,
        height: 10,
        includetext: true,
        textxalign: 'center',
        textsize: 10
      })
    } catch (e) {
      console.error('Barcode generation failed', e)
    }
  }
}

const printLabel = () => {
  const printContents = document.getElementById('print-area')?.innerHTML
  const originalContents = document.body.innerHTML
  
  if (printContents) {
    document.body.innerHTML = printContents
    window.print()
    document.body.innerHTML = originalContents
    window.location.reload()
  }
}

const handleClickOutside = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.position-relative')) showDropdown.value = false
}

onMounted(() => document.addEventListener('click', handleClickOutside))
onUnmounted(() => { document.removeEventListener('click', handleClickOutside); void closeScanner() })
</script>

<style scoped>
.bg-light.min-vh-100 {
  background: #f7f9fa !important;
  color: #25343d;
  padding: 28px !important;
}

.container-fluid {
  max-width: 1200px !important;
}

h2 {
  font-size: 23px;
  font-weight: 700 !important;
  letter-spacing: -0.5px;
  color: #25343d;
}

p.text-secondary {
  font-size: 13px;
  color: #849199 !important;
}

.card {
  background: #fff;
  border: 1px solid #e7edef !important;
  border-left: 3px solid #06b6d4 !important;
  border-radius: 3px !important;
  box-shadow: none !important;
  padding: 17px !important;
  transition: background .15s ease;
}

.card:hover {
  background: #fbfdfe;
}

.card h6 {
  color: #25343d !important;
  font-size: 14px;
  font-weight: 650 !important;
}

.card .text-secondary {
  color: #87939b !important;
  font-size: 11px;
}

.card .bg-primary.bg-opacity-10 {
  background: #e9f9fc !important;
  color: #079bb4 !important;
  border-radius: 3px !important;
}

.badge {
  border-radius: 2px !important;
  font-size: 10px;
  font-weight: 600;
  padding: 6px 9px;
}

.bg-primary.bg-opacity-10.text-primary {
  background: #e9f9fc !important;
  color: #078da6 !important;
}

.btn {
  border-radius: 3px !important;
  font-size: 12px;
  font-weight: 600 !important;
  box-shadow: none !important;
}

.btn-primary {
  background: #06a9c4 !important;
  border-color: #06a9c4 !important;
  color: #fff !important;
}

.btn-primary:hover {
  background: #078da6 !important;
  border-color: #078da6 !important;
}

.btn-outline-primary {
  color: #079bb4 !important;
  border-color: #b9e8ef !important;
  background: #fff !important;
}

.btn-outline-primary:hover {
  color: #fff !important;
  background: #079bb4 !important;
}

.btn-light {
  background: #f7f9fa !important;
  border-color: #e8edef !important;
}

.btn-light:hover {
  background: #edf4f6 !important;
}

.form-control,
.form-select,
.input-group-text {
  min-height: 40px;
  border-radius: 3px !important;
  border-color: #dfe7ea !important;
  font-size: 13px;
  box-shadow: none !important;
}

.form-control:focus,
.form-select:focus {
  border-color: #06b6d4 !important;
  box-shadow: 0 0 0 2px rgba(6, 182, 212, .10) !important;
}

.form-label {
  color: #52616a;
  font-size: 12px !important;
}

.modal-content {
  border: 1px solid #e5ebee !important;
  border-radius: 5px !important;
  box-shadow: 0 12px 35px rgba(20, 40, 50, .12) !important;
}

.modal-header,
.modal-body {
  border-color: #e8edef !important;
}

.modal-title {
  font-size: 17px;
  color: #25343d;
}

.list-group-item {
  border-color: #edf0f2 !important;
}

.dropdown-hover:hover {
  background: #eaf9fb !important;
  color: #078da6 !important;
}

@media (max-width: 768px) {
  .bg-light.min-vh-100 {
    padding: 16px 12px !important;
  }

  .card {
    padding: 12px !important;
  }

  .card > .d-flex {
    align-items: flex-start !important;
    flex-wrap: wrap;
    gap: 12px;
  }

  .card > .d-flex > .d-flex:last-child {
    width: 100%;
    justify-content: flex-end;
  }

  .modal-dialog {
    margin: 12px;
  }
}
</style>
