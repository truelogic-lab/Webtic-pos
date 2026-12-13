<template>
  <div ref="root" class="custom-select" :class="{ open }">
    <button
      type="button"
      class="select-trigger"
      :aria-expanded="open"
      @click="toggle"
    >
      <span :class="{ placeholder: !selected }">
        {{ selected?.label || placeholder }}
      </span>
      <i class="ri-arrow-down-s-line"></i>
    </button>

    <div v-if="open" class="select-dropdown">
      <div v-if="searchable" class="select-search">
        <i class="ri-search-line"></i>
        <input
          ref="searchInput"
          v-model="search"
          type="text"
          placeholder="Search options..."
          @keydown.esc="close"
        >
      </div>

      <div class="select-options">
        <button
          v-for="option in filteredOptions"
          :key="String(option.value)"
          type="button"
          class="select-option"
          :class="{ active: String(option.value) === String(modelValue) }"
          @click="choose(option)"
        >
          <span>{{ option.label }}</span>
          <i
            v-if="String(option.value) === String(modelValue)"
            class="ri-check-line"
          ></i>
        </button>

        <p v-if="!filteredOptions.length" class="select-empty">
          No options found
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'

interface SelectOption {
  label: string
  value: string | number
}

const props = withDefaults(defineProps<{
  modelValue: string | number
  options: SelectOption[]
  placeholder?: string
  searchable?: boolean
}>(), {
  placeholder: 'Select an option',
  searchable: true
})

const emit = defineEmits<{
  'update:modelValue': [value: string | number]
}>()

const root = ref<HTMLElement | null>(null)
const searchInput = ref<HTMLInputElement | null>(null)
const open = ref(false)
const search = ref('')

const selected = computed(() =>
  props.options.find(option =>
    String(option.value) === String(props.modelValue)
  )
)

const filteredOptions = computed(() => {
  const query = search.value.trim().toLowerCase()

  if (!query) return props.options

  return props.options.filter(option =>
    option.label.toLowerCase().includes(query)
  )
})

const toggle = async () => {
  open.value = !open.value
  search.value = ''

  if (open.value && props.searchable) {
    await nextTick()
    searchInput.value?.focus()
  }
}

const close = () => {
  open.value = false
  search.value = ''
}

const choose = (option: SelectOption) => {
  emit('update:modelValue', option.value)
  close()
}

const handleOutsideClick = (event: MouseEvent) => {
  if (root.value && !root.value.contains(event.target as Node)) {
    close()
  }
}

onMounted(() => {
  document.addEventListener('mousedown', handleOutsideClick)
})

onBeforeUnmount(() => {
  document.removeEventListener('mousedown', handleOutsideClick)
})
</script>

<style scoped>
.custom-select {
  position: relative;
  width: 100%;
  min-width: 0;
}

.select-trigger {
  display: flex;
  width: 100%;
  min-height: 40px;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 0 12px;
  border: 1px solid #dfe6e7;
  border-radius: 4px;
  background: #fff;
  color: #35434a;
  font-size: 12px;
  text-align: left;
  cursor: pointer;
}

.select-trigger:hover,
.custom-select.open .select-trigger {
  border-color: #078da2;
}

.select-trigger > span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.select-trigger .placeholder {
  color: #929da1;
}

.select-trigger > i {
  flex-shrink: 0;
  color: #078da2;
  font-size: 18px;
}

.select-dropdown {
  position: absolute;
  z-index: 1200;
  top: calc(100% + 5px);
  right: 0;
  left: 0;
  overflow: hidden;
  border: 1px solid #e0e7e8;
  border-radius: 5px;
  background: #fff;
  box-shadow: 0 8px 24px rgba(30, 48, 54, .13);
}

.select-search {
  display: flex;
  height: 39px;
  align-items: center;
  gap: 8px;
  padding: 0 10px;
  border-bottom: 1px solid #edf0f0;
  color: #899499;
}

.select-search input {
  width: 100%;
  min-width: 0;
  height: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: #35434a;
  font-size: 12px;
}

.select-options {
  max-height: 220px;
  overflow-y: auto;
  padding: 4px;
}

.select-option {
  display: flex;
  width: 100%;
  min-height: 36px;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 8px 10px;
  border: 0;
  border-radius: 3px;
  background: transparent;
  color: #46545a;
  font-size: 12px;
  text-align: left;
  cursor: pointer;
}

.select-option:hover {
  background: #f2f8f8;
}

.select-option.active {
  background: #edf8f9;
  color: #087f91;
  font-weight: 650;
}

.select-option i {
  color: #078da2;
  font-size: 15px;
}

.select-empty {
  margin: 0;
  padding: 14px 10px;
  color: #899499;
  font-size: 12px;
  text-align: center;
}
</style>
