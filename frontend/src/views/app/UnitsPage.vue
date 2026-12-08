<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1000px;">
      
      <!-- Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Units of Measurement</h2>
          <p class="text-secondary mb-0">Manage units used for stock, purchases, and recipes.</p>
        </div>
      </div>

      <!-- Add Unit Form -->
      <div class="bg-white border rounded-3 p-4 mb-4 shadow-sm">
        <h6 class="fw-bold mb-3"><i class="ri-add-circle-line me-2 text-primary"></i>Add New Unit</h6>
        <form @submit.prevent="saveUnit">
          <div class="row g-3">
            
            <div class="col-12 col-md-3">
              <label class="form-label fw-semibold small text-secondary">Unit Name</label>
              <input type="text" class="form-control" v-model="form.name" placeholder="e.g., Tray" required />
            </div>

            <div class="col-12 col-md-2">
              <label class="form-label fw-semibold small text-secondary">Abbreviation</label>
              <input type="text" class="form-control" v-model="form.abbreviation" placeholder="e.g., tray" required />
            </div>

            <!-- Custom Category Dropdown -->
            <div class="col-12 col-md-4 position-relative">
              <label class="form-label fw-semibold small text-secondary">Category</label>
              <div class="input-group" @click="showDropdown = !showDropdown">
                <input type="text" class="form-control" v-model="categorySearch" placeholder="Select or type category..." @focus="showDropdown = true" />
                <span class="input-group-text bg-light border-start-0"><i class="ri-arrow-down-s-line text-secondary"></i></span>
              </div>
              
              <div v-if="showDropdown" class="position-absolute w-100 bg-white border rounded-3 shadow-lg mt-1 overflow-hidden" style="z-index: 1050; max-height: 200px; overflow-y: auto;">
                <div v-for="c in filteredCategories" :key="c" class="px-3 py-2 border-bottom text-dark small dropdown-hover" style="cursor: pointer;" @mousedown.prevent="selectCategory(c)">
                  {{ c }}
                </div>
                <div v-if="filteredCategories.length === 0 && !categorySearch" class="px-3 py-2 text-secondary small">No categories found.</div>
              </div>
            </div>

            <div class="col-12 col-md-3 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100 fw-bold" :disabled="saving">
                {{ saving ? 'Saving...' : 'Add Unit' }}
              </button>
            </div>
          </div>
        </form>
      </div>

      <!-- Units Ledger Table -->
      <div class="bg-white border rounded-3 shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle">
            <thead class="bg-light text-secondary small text-uppercase">
              <tr>
                <th class="py-3 px-4 border-0 fw-semibold">Unit Name</th>
                <th class="py-3 border-0 fw-semibold">Abbreviation</th>
                <th class="py-3 border-0 fw-semibold">Category</th>
                <th class="py-3 px-4 border-0 fw-semibold text-end">Type</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="unit in units" :key="unit.id">
                <td class="py-3 px-4 fw-medium text-dark">{{ unit.name }}</td>
                <td class="py-3 text-secondary">{{ unit.abbreviation }}</td>
                <td class="py-3">
                  <span class="badge rounded-pill bg-light text-dark border">{{ unit.category }}</span>
                </td>
                <td class="py-3 px-4 text-end">
                  <span v-if="unit.is_custom" class="text-primary small fw-semibold">Custom</span>
                  <span v-else class="text-secondary small">Default</span>
                </td>
              </tr>
              <tr v-if="units.length === 0">
                <td colspan="4" class="text-center py-5 text-secondary">No units found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const units = ref<any[]>([])
const saving = ref(false)

const form = reactive({ name: '', abbreviation: '', category: '' })
const categorySearch = ref('')
const showDropdown = ref(false)

const unitCategories = ['Weight', 'Volume', 'Count', 'Packaging', 'Length', 'Time', 'Restaurant']

const filteredCategories = computed(() => {
  if (!categorySearch.value) return unitCategories
  return unitCategories.filter(c => c.toLowerCase().includes(categorySearch.value.toLowerCase()))
})

const fetchUnits = async () => {
  try {
    const res = await api.get('/units')
    units.value = res.data
  } catch (err) { showAlert('Failed to load units', 'danger') }
}

onMounted(() => {
  fetchUnits()
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})

const handleClickOutside = (e: MouseEvent) => {
  const target = e.target as HTMLElement
  if (!target.closest('.position-relative')) showDropdown.value = false
}

const selectCategory = (cat: string) => {
  form.category = cat
  categorySearch.value = cat
  showDropdown.value = false
}

const saveUnit = async () => {
  if (!form.category) {
    showAlert('Please select a category', 'danger')
    return
  }

  saving.value = true
  try {
    await api.post('/units', form)
    showAlert('Unit added successfully', 'success')
    
    // Reset form
    form.name = ''
    form.abbreviation = ''
    form.category = ''
    categorySearch.value = ''
    
    fetchUnits()
  } catch (err: any) {
    showAlert(err.response?.data?.message || 'Failed to add unit', 'danger')
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.dropdown-hover:hover { background-color: #f8fafc; }
</style>
