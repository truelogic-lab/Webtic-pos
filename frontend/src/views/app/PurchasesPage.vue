<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Stock Purchases</h2>
          <p class="text-secondary mb-0">Record incoming stock from suppliers.</p>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-outline-success fw-medium" @click="exportCSV">
            <i class="ri-file-excel-line me-1"></i> Export CSV
          </button>
          <button class="btn btn-primary fw-medium" @click="openModal">
            <i class="ri-add-line me-1"></i> New Purchase
          </button>
        </div>
      </div>

      <!-- Purchases List -->
      <div class="row g-3">
        <div v-for="purchase in purchases" :key="purchase.id" class="col-12">
          <div 
            class="card border-0 shadow-sm p-3 purchase-card" 
            style="border-radius: 0.75rem; border-left: 4px solid #06b6d4 !important; cursor: pointer; transition: transform 0.2s;"
            @click="viewPurchase(purchase)"
          >
            <div class="d-flex justify-content-between align-items-center mb-2">
              <div>
                <h6 class="fw-bold mb-0 text-primary">{{ purchase.reference }}</h6>
                <small class="text-secondary">{{ new Date(purchase.purchase_date).toLocaleDateString() }} • {{ purchase.supplier_name || 'No Supplier' }}</small>
              </div>
              <div class="text-end">
                <h5 class="fw-bold mb-0 text-dark">KSh {{ parseFloat(purchase.total_amount).toLocaleString() }}</h5>
                <small class="text-primary" style="font-size: 0.75rem;">Click to view details</small>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-2">
              <span v-for="item in purchase.items" :key="item.id" class="badge bg-light text-secondary border">
                {{ item.menu_item?.name }} (x{{ item.quantity }})
              </span>
            </div>
          </div>
        </div>
        <div v-if="purchases.length === 0" class="text-center py-5 text-secondary">
          <i class="ri-shopping-basket-2-line display-4 mb-3 d-block opacity-50"></i>
          <h5 class="fw-bold text-dark">No purchases recorded</h5>
          <p>Click "New Purchase" to record incoming stock.</p>
        </div>
      </div>

      <!-- Add Purchase Modal -->
      <div v-if="showModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.5);" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom p-4">
              <h5 class="modal-title fw-bold">Record New Purchase</h5>
              <button type="button" class="btn-close" @click="closeModal"></button>
            </div>
            <div class="modal-body p-4">
              
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label class="form-label fw-semibold small">Registered Supplier</label>
                  <select class="form-select" v-model="form.supplier_id" @change="selectSupplier">
                    <option value="">No registered supplier</option>
                    <option v-for="supplier in suppliers" :key="supplier.id" :value="String(supplier.id)">
                      {{ supplier.name }}
                    </option>
                  </select>
                  <small class="text-secondary">Optional. You can still enter a supplier name below.</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold small">Supplier Name</label>
                  <input type="text" class="form-control" v-model="form.supplier_name" placeholder="e.g., Fresh Farms Ltd" />
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold small">Purchase Date</label>
                  <input type="date" class="form-control" v-model="form.purchase_date" required />
                </div>
              </div>

              <!-- Item Selection -->
              <div class="mb-3">
                <label class="form-label fw-semibold small">Add Items</label>
                <div class="input-group">
                  <select class="form-select" v-model="selectedProductId">
                    <option value="">Select a product...</option>
                    <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option>
                  </select>
                  <input type="number" class="form-control" v-model="newQty" placeholder="Qty" min="1" style="max-width: 100px;" />
                  <input type="number" class="form-control" v-model="newCost" placeholder="Unit Cost" min="0" style="max-width: 120px;" />
                  <button class="btn btn-outline-primary fw-bold" @click="addItem" :disabled="!selectedProductId || !newQty || !newCost">
                    <i class="ri-add-line"></i>
                  </button>
                </div>
              </div>

              <!-- Added Items List -->
              <div class="bg-light rounded-3 p-3 mb-4">
                <div v-if="form.items.length === 0" class="text-center text-secondary small py-2">
                  No items added yet.
                </div>
                <div v-for="(item, index) in form.items" :key="index" class="d-flex justify-content-between align-items-center border-bottom py-2">
                  <div>
                    <span class="fw-bold small">{{ getProductName(item.menu_item_id) }}</span>
                    <span class="text-secondary small ms-2">{{ item.quantity }} x KSh {{ item.unit_cost }}</span>
                  </div>
                  <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold small">KSh {{ item.quantity * item.unit_cost }}</span>
                    <button class="btn btn-sm text-danger p-0" @click="removeItem(index)"><i class="ri-delete-bin-line"></i></button>
                  </div>
                </div>
              </div>

              <!-- Total -->
              <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0">Total Purchase</h5>
                <h4 class="fw-bold mb-0 text-primary">KSh {{ totalPurchase }}</h4>
              </div>

              <button class="btn btn-primary w-100 fw-bold py-3" @click="savePurchase" :disabled="form.items.length === 0 || loading">
                {{ loading ? 'Saving...' : 'Save Purchase' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- View Purchase Details Modal -->
      <div v-if="showViewModal" class="modal fade show d-block" style="background: rgba(15,23,42,0.5);" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom p-4">
              <div>
                <h5 class="modal-title fw-bold">Purchase {{ selectedPurchase.reference }}</h5>
                <p class="text-secondary small mb-0">{{ new Date(selectedPurchase.purchase_date).toLocaleDateString() }} • {{ selectedPurchase.supplier_name || 'No Supplier' }}</p>
              </div>
              <button type="button" class="btn-close" @click="showViewModal = false"></button>
            </div>
            <div class="modal-body p-4">
              
              <h6 class="fw-bold mb-3">Items Bought</h6>
              <div class="d-flex flex-column gap-2 mb-4">
                <div v-for="item in selectedPurchase.items" :key="item.id" class="d-flex justify-content-between align-items-center border-bottom py-2">
                  <div>
                    <h6 class="fw-bold mb-0">{{ item.menu_item?.name }}</h6>
                    <small class="text-secondary">{{ item.quantity }} units @ KSh {{ item.unit_cost }}</small>
                  </div>
                  <span class="fw-bold">KSh {{ (item.quantity * item.unit_cost).toLocaleString() }}</span>
                </div>
              </div>

              <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <h5 class="fw-bold mb-0">Total Cost</h5>
                <h4 class="fw-bold mb-0 text-primary">KSh {{ parseFloat(selectedPurchase.total_amount).toLocaleString() }}</h4>
              </div>
            </div>
            <div class="modal-footer border-top p-3">
              <button class="btn btn-light w-100 fw-medium" @click="showViewModal = false">Close</button>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, reactive } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const purchases = ref<any[]>([])
const products = ref<any[]>([])
const suppliers = ref<any[]>([])
const showModal = ref(false)
const showViewModal = ref(false)
const loading = ref(false)

const selectedPurchase = ref<any>({})

const form = reactive({
  supplier_id: '',
  supplier_name: '',
  purchase_date: new Date().toISOString().split('T')[0],
  items: [] as any[]
})

const selectedProductId = ref('')
const newQty = ref('')
const newCost = ref('')

const totalPurchase = computed(() => form.items.reduce((sum, i) => sum + (i.quantity * i.unit_cost), 0))

const getProductName = (id: number) => products.value.find(p => p.id === id)?.name || 'Unknown'

const fetchData = async () => {
  try {
    const [pRes, mRes, sRes] = await Promise.all([
      api.get('/purchases'),
      api.get('/menu-items'),
      api.get('/suppliers')
    ])
    purchases.value = pRes.data
    products.value = mRes.data
    suppliers.value = sRes.data
  } catch (err) { showAlert('Failed to load data', 'danger') }
}

onMounted(fetchData)

const openModal = () => {
  Object.assign(form, { supplier_id: '', supplier_name: '', purchase_date: new Date().toISOString().split('T')[0], items: [] })
  selectedProductId.value = ''
  newQty.value = ''
  newCost.value = ''
  showModal.value = true
}

const closeModal = () => { showModal.value = false }

const selectSupplier = () => {
  const supplier = suppliers.value.find(
    item => String(item.id) === String(form.supplier_id)
  )

  if (supplier) {
    form.supplier_name = supplier.name
  }
}

const viewPurchase = (purchase: any) => {
  selectedPurchase.value = purchase
  showViewModal.value = true
}

const addItem = () => {
  form.items.push({
    menu_item_id: Number(selectedProductId.value),
    quantity: Number(newQty.value),
    unit_cost: Number(newCost.value)
  })
  selectedProductId.value = ''
  newQty.value = ''
  newCost.value = ''
}

const removeItem = (index: number) => {
  form.items.splice(index, 1)
}

const savePurchase = async () => {
  loading.value = true
  try {
    await api.post('/purchases', form)
    closeModal()
    showAlert('Purchase saved and stock updated', 'success')
    fetchData()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to save purchase', 'danger')
  } finally {
    loading.value = false
  }
}

const exportCSV = () => {
  if (purchases.value.length === 0) {
    showAlert('No purchases to export', 'danger')
    return
  }

  // Define headers
  const headers = ['Date', 'Reference', 'Supplier', 'Item', 'Quantity', 'Unit Cost', 'Total Cost']
  
  // Flatten purchases into rows (one row per item)
  const rows: any[] = []
  purchases.value.forEach(p => {
    p.items.forEach((item: any) => {
      rows.push([
        new Date(p.purchase_date).toLocaleDateString(),
        p.reference,
        `"${p.supplier_name || 'N/A'}"`,
        `"${item.menu_item?.name || 'Unknown'}"`,
        item.quantity,
        parseFloat(item.unit_cost).toFixed(2),
        (item.quantity * parseFloat(item.unit_cost)).toFixed(2)
      ])
    })
  })

  // Combine into CSV string
  const csvContent = [headers.join(','), ...rows.map(r => r.join(','))].join('\n')

  // Create blob and download link
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const link = document.createElement('a')
  const url = URL.createObjectURL(blob)
  link.setAttribute('href', url)
  link.setAttribute('download', `Purchases_Report_${new Date().toISOString().split('T')[0]}.csv`)
  link.style.visibility = 'hidden'
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
  
  showAlert('CSV downloaded successfully', 'success')
}
</script>

<style scoped>
.bg-light.min-vh-100 {
  background: #f7f9fa !important;
  padding: 28px !important;
  color: #25343d;
}

.container-fluid {
  max-width: 1200px !important;
}

h2 {
  font-size: 23px;
  font-weight: 700 !important;
  letter-spacing: -.5px;
  color: #25343d;
}

p.text-secondary {
  color: #849199 !important;
  font-size: 13px;
}

.purchase-card {
  background: #fff;
  border: 1px solid #e6edef !important;
  border-left: 3px solid #06b6d4 !important;
  border-radius: 3px !important;
  box-shadow: none !important;
  padding: 19px !important;
  transition: background .15s ease;
}

.purchase-card:hover {
  background: #fbfdfe;
  transform: none !important;
  box-shadow: none !important;
}

.purchase-card h6 {
  color: #078da6 !important;
  font-size: 13px;
}

.purchase-card h5 {
  font-size: 17px;
  color: #25343d !important;
}

.purchase-card small {
  font-size: 11px;
  color: #87939b !important;
}

.purchase-card .badge {
  background: #f5f8f9 !important;
  color: #60717a !important;
  border: 1px solid #e7edef !important;
  border-radius: 2px !important;
  font-size: 10px;
  font-weight: 500;
  padding: 6px 9px;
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
}

.btn-primary:hover {
  background: #078da6 !important;
  border-color: #078da6 !important;
}

.btn-outline-success {
  color: #16865b !important;
  border-color: #c6e7d7 !important;
  background: #fff !important;
}

.btn-outline-success:hover {
  background: #eaf7f0 !important;
}

.btn-outline-primary {
  color: #078da6 !important;
  border-color: #b9e8ef !important;
}

.form-control,
.form-select,
.input-group-text {
  min-height: 40px;
  border: 1px solid #dfe7ea !important;
  border-radius: 3px !important;
  font-size: 13px;
  box-shadow: none !important;
}

.form-control:focus,
.form-select:focus {
  border-color: #06b6d4 !important;
  box-shadow: 0 0 0 2px rgba(6,182,212,.1) !important;
}

.form-label {
  font-size: 12px !important;
  color: #52616a;
}

.modal-content {
  border: 1px solid #e5ebee !important;
  border-radius: 5px !important;
  box-shadow: 0 12px 35px rgba(20,40,50,.12) !important;
}

.modal-header,
.modal-footer {
  border-color: #e8edef !important;
}

.modal-title {
  font-size: 17px;
  color: #25343d;
}

.bg-light.rounded-3 {
  background: #f7f9fa !important;
  border: 1px solid #e8edef;
  border-radius: 3px !important;
}

.text-primary {
  color: #078da6 !important;
}

.empty-purchases {
  color: #849199;
}

@media (max-width: 768px) {
  .bg-light.min-vh-100 {
    padding: 16px 12px !important;
  }

  .purchase-card {
    padding: 14px !important;
  }

  .modal-dialog {
    margin: 12px;
  }
}
</style>
