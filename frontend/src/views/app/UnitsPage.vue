<template>
  <div class="units-page">
    <div class="container-fluid units-container">

      <div class="page-heading mb-5">
        <h2>Units of Measurement</h2>
        <p>Manage units used for stock, purchases, and recipes.</p>
      </div>

      <section class="add-unit-section mb-5">
        <h5 class="section-title">Add New Unit</h5>

        <form @submit.prevent="saveUnit">
          <div class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
              <label class="form-label">Unit Name</label>
              <input type="text" class="form-control" v-model="form.name" placeholder="e.g., Tray" required />
            </div>

            <div class="col-12 col-md-2">
              <label class="form-label">Abbreviation</label>
              <input type="text" class="form-control" v-model="form.abbreviation" placeholder="e.g., tray" required />
            </div>

            <div class="col-12 col-md-4 position-relative">
              <label class="form-label">Category</label>
              <div class="input-group" @click="showDropdown = !showDropdown">
                <input
                  type="text"
                  class="form-control"
                  v-model="categorySearch"
                  placeholder="Select or type category..."
                  @focus="showDropdown = true"
                />
                <span class="input-group-text"><i class="ri-arrow-down-s-line"></i></span>
              </div>

              <div v-if="showDropdown" class="category-dropdown">
                <div
                  v-for="c in filteredCategories"
                  :key="c"
                  class="category-option"
                  @mousedown.prevent="selectCategory(c)"
                >
                  {{ c }}
                </div>
                <div v-if="filteredCategories.length === 0 && !categorySearch" class="category-empty">
                  No categories found.
                </div>
              </div>
            </div>

            <div class="col-12 col-md-3">
              <button type="submit" class="btn btn-primary w-100" :disabled="saving">
                {{ saving ? 'Saving...' : 'Add Unit' }}
              </button>
            </div>
          </div>
        </form>
      </section>

      <section class="units-list-section">
        <div class="list-heading">
          <h5 class="section-title mb-0">Units</h5>
          <span class="unit-count">{{ units.length }} units</span>
        </div>

        <div class="table-responsive">
          <table class="table align-middle units-table">
            <thead>
              <tr>
                <th>Unit Name</th>
                <th>Abbreviation</th>
                <th>Category</th>
                <th class="text-end">Type</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="unit in units" :key="unit.id">
                <td class="unit-name">{{ unit.name }}</td>
                <td>{{ unit.abbreviation }}</td>
                <td>{{ unit.category }}</td>
                <td class="text-end">
                  <span v-if="unit.is_custom" class="type-custom">Custom</span>
                  <span v-else class="type-default">Default</span>
                </td>
              </tr>
              <tr v-if="units.length === 0">
                <td colspan="4" class="empty-row">No units found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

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
.units-page {
  min-height: 100vh;
  padding: 30px;
  background: transparent;
  color: var(--bs-body-color);
}

.units-container {
  max-width: 1100px;
  margin: 0 auto;
}

.page-heading h2 {
  font-size: 23px;
  font-weight: 700;
  margin-bottom: 5px;
}

.page-heading p {
  color: var(--bs-secondary-color);
  font-size: 13px;
  margin: 0;
}

.section-title {
  font-size: 16px;
  font-weight: 700;
  margin-bottom: 22px;
}

.add-unit-section {
  padding: 0 0 28px;
  border-bottom: 1px solid var(--bs-border-color);
}

.form-label {
  display: block;
  font-size: 12px;
  font-weight: 600;
  margin-bottom: 7px;
}

.form-control,
.input-group-text {
  min-height: 42px;
  background: transparent;
  border-color: var(--bs-border-color);
  color: var(--bs-body-color);
}

.input-group-text {
  border-left: 0;
}

.form-control:focus {
  background: transparent;
}

.category-dropdown {
  position: absolute;
  z-index: 1050;
  top: 100%;
  left: 0;
  width: 100%;
  max-height: 200px;
  overflow-y: auto;
  background: var(--bs-body-bg);
  border: 1px solid var(--bs-border-color);
}

.category-option,
.category-empty {
  padding: 10px 13px;
  font-size: 13px;
  border-bottom: 1px solid var(--bs-border-color);
}

.category-option {
  cursor: pointer;
}

.category-option:hover {
  background: var(--bs-tertiary-bg);
}

.category-empty {
  color: var(--bs-secondary-color);
}

.btn {
  min-height: 42px;
  font-size: 13px;
  font-weight: 600;
}

.list-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
}

.unit-count {
  color: var(--bs-secondary-color);
  font-size: 12px;
}

.units-table {
  margin: 0;
  font-size: 13px;
}

.units-table thead th {
  padding: 13px 12px;
  color: var(--bs-secondary-color);
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  border-top: 1px solid var(--bs-border-color);
  border-bottom: 1px solid var(--bs-border-color);
  background: transparent;
}

.units-table tbody td {
  padding: 15px 12px;
  border-bottom: 1px solid var(--bs-border-color);
  background: transparent;
  color: var(--bs-secondary-color);
}

.units-table .unit-name {
  color: var(--bs-body-color);
  font-weight: 600;
}

.type-custom {
  color: var(--bs-primary);
  font-weight: 600;
  font-size: 12px;
}

.type-default {
  color: var(--bs-secondary-color);
  font-size: 12px;
}

.empty-row {
  text-align: center;
  padding: 35px 12px !important;
}

@media (max-width: 767px) {
  .units-page {
    padding: 20px 12px;
  }

  .units-table {
    min-width: 570px;
  }
}
</style>
