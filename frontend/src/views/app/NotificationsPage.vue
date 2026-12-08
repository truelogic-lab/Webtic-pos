<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1100px;">
      
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <h2 class="fw-bold mb-1">Notifications</h2>
          <p class="text-secondary mb-0">Stay updated with your restaurant activity.</p>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-light border fw-medium" @click="markAllRead" :disabled="unreadCount === 0">Mark all as read</button>
        </div>
      </div>

      <div class="d-flex gap-2 mb-4 overflow-auto pb-1">
        <button v-for="filter in ['All', 'Unread', 'Orders', 'Alerts']" :key="filter" class="btn btn-sm rounded-pill px-4 fw-medium" :class="activeFilter === filter ? 'btn-dark' : 'btn-light border text-secondary'" @click="activeFilter = filter">{{ filter }}</button>
      </div>

      <div class="row g-3">
        <div v-for="notif in filteredNotifications" :key="notif.id" class="col-12">
          <div class="card border-0 shadow-sm p-3" :class="{ 'bg-primary bg-opacity-10 border-start border-4 border-primary': !notif.read }" style="transition: all 0.2s; border-left: 4px solid #06b6d4 !important;">
            <div class="d-flex gap-3 align-items-start">
              <div :class="`bg-${notif.color} bg-opacity-10 text-${notif.color} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0`" style="width: 48px; height: 48px;">
                <i :class="notif.icon" class="fs-4"></i>
              </div>
              <div class="flex-grow-1 pt-1">
                <div class="d-flex justify-content-between align-items-start mb-1">
                  <h6 class="fw-bold mb-0 text-dark">{{ notif.title }}</h6>
                  <small class="text-secondary text-nowrap ms-3">{{ notif.time }}</small>
                </div>
                <p class="text-secondary small mb-0">{{ notif.message }}</p>
              </div>
              <button v-if="!notif.read" class="btn btn-sm btn-light border ms-2" @click="markRead(notif.id)"><i class="ri-check-line"></i></button>
            </div>
          </div>
        </div>
        <div v-if="filteredNotifications.length === 0" class="col-12 text-center py-5">
          <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;"><i class="ri-notification-off-line fs-1 text-secondary"></i></div>
          <h5 class="fw-bold">You're all caught up</h5>
          <p class="text-secondary">No notifications to display right now.</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const notifications = ref<any[]>([])
const activeFilter = ref('All')

const fetchNotifications = async () => {
  try {
    const res = await api.get('/notifications')
    notifications.value = res.data
  } catch (err) { console.error(err) }
}

const unreadCount = computed(() => notifications.value.filter(n => !n.read).length)

const filteredNotifications = computed(() => {
  if (activeFilter.value === 'All') return notifications.value
  if (activeFilter.value === 'Unread') return notifications.value.filter(n => !n.read)
  if (activeFilter.value === 'Orders') return notifications.value.filter(n => n.type === 'order')
  if (activeFilter.value === 'Alerts') return notifications.value.filter(n => n.type === 'alert')
  return notifications.value
})

const markRead = async (id: string) => {
  try {
    await api.post(`/notifications/${id}/read`)
    const notif = notifications.value.find(n => n.id === id)
    if (notif) notif.read = true
  } catch (err) {
    showAlert('Failed to mark as read', 'danger')
  }
}

const markAllRead = async () => {
  try {
    await api.post('/notifications/read-all')
    notifications.value.forEach(n => n.read = true)
    showAlert('All notifications marked as read', 'success')
  } catch (err) {
    showAlert('Failed to mark all as read', 'danger')
  }
}

onMounted(fetchNotifications)
</script>
