<template>
  <Teleport to="body">
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 9999; width: 350px; max-width: 100%;">
      <TransitionGroup name="toast-list">
        <div 
          v-for="toast in toasts" 
          :key="toast.id" 
          class="toast show align-items-center border-0 shadow-lg mb-3" 
          :class="`text-bg-${toast.type}`"
          role="alert"
        >
          <div class="d-flex">
            <div class="toast-body d-flex align-items-center fs-6 fw-medium">
              <i :class="getIcon(toast.type)" class="me-2 fs-5"></i>
              {{ toast.message }}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="removeToast(toast.id)"></button>
          </div>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { useAlert } from '../../composables/useAlert'

const { toasts, removeToast } = useAlert()

const getIcon = (type: string) => {
  if (type === 'success') return 'ri-checkbox-circle-fill'
  if (type === 'danger') return 'ri-error-warning-fill'
  if (type === 'warning') return 'ri-alert-fill'
  return 'ri-information-fill'
}
</script>

<style scoped>
.toast-list-enter-active,
.toast-list-leave-active {
  transition: all 0.4s ease;
}
.toast-list-enter-from,
.toast-list-leave-to {
  opacity: 0;
  transform: translateX(100%);
}
</style>
