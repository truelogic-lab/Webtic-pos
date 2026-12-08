<template>
  <div 
    class="position-fixed bottom-0 end-0 p-3" 
    style="z-index: 1055; min-width: 300px; max-width: 400px; pointer-events: none;"
  >
    <div 
      class="toast show align-items-center border-0 shadow-lg" 
      :class="type === 'success' ? 'text-bg-success' : 'text-bg-danger'" 
      role="alert" 
      aria-live="assertive" 
      aria-atomic="true"
      style="pointer-events: auto;"
    >
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center fs-6 fw-medium">
          <i :class="type === 'success' ? 'ri-checkbox-circle-fill' : 'ri-error-warning-fill'" class="me-2 fs-5"></i>
          {{ message }}
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="$emit('close')" aria-label="Close"></button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  message: string
  type: 'success' | 'error'
}>()

defineEmits(['close'])
</script>
