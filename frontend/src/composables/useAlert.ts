import { ref } from 'vue'

const toasts = ref<{ id: number, message: string, type: string }[]>([])
let nextId = 1

export function useAlert() {
  const showAlert = (message: string, type: 'success' | 'danger' | 'warning' | 'info' = 'success') => {
    const id = nextId++
    toasts.value.push({ id, message, type })
    
    // Auto remove after 4 seconds
    setTimeout(() => {
      removeToast(id)
    }, 4000)
  }

  const removeToast = (id: number) => {
    toasts.value = toasts.value.filter(t => t.id !== id)
  }

  return { toasts, showAlert, removeToast }
}
