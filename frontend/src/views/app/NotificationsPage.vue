<template>
  <main class="notifications-page">
    <div class="notifications-inner">
      <header class="page-header">
        <div>
          <p class="eyebrow">ACTIVITY CENTRE</p>
          <h1>Notifications</h1>
          <p class="subtitle">Stay updated with your restaurant activity.</p>
        </div>

        <button
          class="mark-all-button"
          @click="markAllRead"
          :disabled="unreadCount === 0"
        >
          <i class="ri-check-double-line"></i>
          Mark all as read
        </button>
      </header>

      <nav class="filters">
        <button
          v-for="filter in ['All', 'Unread', 'Orders', 'Alerts']"
          :key="filter"
          :class="{ active: activeFilter === filter }"
          @click="activeFilter = filter"
        >
          {{ filter }}
          <span v-if="filter === 'Unread' && unreadCount">
            {{ unreadCount }}
          </span>
        </button>
      </nav>

      <section class="notification-list">
        <article
          v-for="notif in filteredNotifications"
          :key="notif.id"
          class="notification-row"
          :class="{ unread: !notif.read }"
        >
          <div class="notification-icon" :class="`icon-${notif.color}`">
            <i :class="notif.icon"></i>
          </div>

          <div class="notification-content">
            <div class="notification-heading">
              <h2>{{ notif.title }}</h2>
              <time>{{ notif.time }}</time>
            </div>

            <p>{{ notif.message }}</p>
          </div>

          <button
            v-if="!notif.read"
            class="read-button"
            title="Mark as read"
            @click="markRead(notif.id)"
          >
            <i class="ri-check-line"></i>
          </button>
        </article>

        <div v-if="filteredNotifications.length === 0" class="empty-state">
          <i class="ri-notification-off-line"></i>
          <h2>You're all caught up</h2>
          <p>No notifications to display right now.</p>
        </div>
      </section>
    </div>
  </main>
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
  } catch (err) {
    console.error(err)
  }
}

const unreadCount = computed(() =>
  notifications.value.filter(n => !n.read).length
)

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

<style scoped>
.notifications-page {
  min-height: 100vh;
  padding: 34px 30px 50px;
  background: transparent;
  color: #263238;
}

.notifications-inner {
  max-width: 1100px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 20px;
  margin-bottom: 30px;
}

.eyebrow {
  margin: 0 0 7px;
  color: #899398;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.15px;
}

.page-header h1 {
  margin: 0;
  color: #263238;
  font-size: 28px;
  font-weight: 650;
  letter-spacing: -.7px;
}

.subtitle {
  margin: 7px 0 0;
  color: #849095;
  font-size: 13px;
}

.mark-all-button {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 9px 0;
  border: 0;
  background: transparent;
  color: #078da2;
  font-size: 12px;
  font-weight: 600;
}

.mark-all-button:disabled {
  color: #a5afb2;
  cursor: not-allowed;
}

.filters {
  display: flex;
  gap: 25px;
  overflow-x: auto;
  border-bottom: 1px solid #e2e7e8;
}

.filters button {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  flex-shrink: 0;
  padding: 12px 0;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: #879398;
  font-size: 12px;
  font-weight: 550;
}

.filters button.active {
  border-bottom-color: #078da2;
  color: #078da2;
}

.filters button span {
  font-size: 10px;
  font-weight: 650;
}

.notification-row {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 21px 3px;
  border-bottom: 1px solid #e9eded;
}

.notification-row.unread {
  background: rgba(8, 145, 168, .035);
}

.notification-icon {
  display: flex;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  font-size: 19px;
}

.icon-primary,
.icon-info {
  color: #078da2;
}

.icon-success {
  color: #23845b;
}

.icon-warning {
  color: #bd913c;
}

.icon-danger {
  color: #c45b57;
}

.notification-content {
  flex: 1;
  min-width: 0;
}

.notification-heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 15px;
}

.notification-heading h2 {
  margin: 0;
  color: #344148;
  font-size: 13px;
  font-weight: 650;
}

.notification-heading time {
  color: #929da1;
  font-size: 11px;
  white-space: nowrap;
}

.notification-content p {
  margin: 6px 0 0;
  color: #78858a;
  font-size: 12px;
  line-height: 1.6;
}

.read-button {
  display: flex;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border: 0;
  background: transparent;
  color: #078da2;
  font-size: 17px;
}

.empty-state {
  padding: 75px 15px;
  text-align: center;
}

.empty-state > i {
  color: #a4afb2;
  font-size: 35px;
}

.empty-state h2 {
  margin: 14px 0 6px;
  color: #344148;
  font-size: 16px;
  font-weight: 650;
}

.empty-state p {
  margin: 0;
  color: #929da1;
  font-size: 12px;
}

@media (max-width: 600px) {
  .notifications-page {
    padding: 24px 16px 35px;
  }

  .page-header {
    align-items: flex-start;
    flex-direction: column;
    gap: 12px;
  }

  .page-header h1 {
    font-size: 25px;
  }

  .notification-row {
    gap: 10px;
    padding: 18px 2px;
  }

  .notification-heading {
    flex-direction: column;
    gap: 5px;
  }

  .notification-heading time {
    font-size: 10px;
  }
}
</style>
