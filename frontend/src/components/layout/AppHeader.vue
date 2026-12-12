<template>
  <header class="bg-white border-bottom py-3 px-3 px-md-4 d-flex align-items-center justify-content-between sticky-top d-print-none">
    <div class="d-flex align-items-center gap-2 gap-md-3">
      <button class="btn p-2 rounded-3" style="background: #cffafe; color: #0891b2;" @click="$emit('toggleSidebar')">
        <i class="ri-menu-3-line fs-5 fw-bold"></i>
      </button>
      <h5 class="mb-0 fw-bold text-dark d-none d-md-block">Point of Sale</h5>
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3">
      <div class="position-relative" ref="bellContainer">
        <button class="btn btn-light rounded-circle p-2 position-relative" @click="toggleDropdown">
          <i class="ri-notification-3-line fs-5"></i>
          <span v-if="unreadCount > 0" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem; transform: translate(-50%, -20%) !important;">
            {{ unreadCount }}
          </span>
        </button>
      </div>

      <!-- Manage Shift / Register Button -->
      <button class="btn btn-outline-primary fw-semibold px-3 d-none d-md-flex align-items-center gap-2" @click="$emit('manageRegister')">
        <i class="ri-wallet-3-line"></i> Manage Shift
      </button>

      <router-link to="/pos/neworder" class="btn btn-primary fw-semibold px-3 d-none d-md-block">
        <i class="ri-shopping-cart-line me-1"></i> New Order
      </router-link>

      <button @click="handleLogout" class="btn btn-light rounded-circle p-2 d-lg-none" title="Log out">
        <i class="ri-logout-box-r-line fs-5 text-danger"></i>
      </button>
    </div>

    <Teleport to="body">
      <div v-if="isDropdownOpen" class="position-fixed bg-white shadow-lg border rounded-4 overflow-hidden" :style="dropdownStyle">
        <div class="bg-light px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
          <h6 class="fw-bold mb-0 text-dark">Notifications</h6>
          <span class="badge bg-primary rounded-pill">{{ unreadCount }} New</span>
        </div>
        <div style="max-height: 300px; overflow-y: auto;">
          <a v-for="notif in notifications" :key="notif.id" href="#" class="d-block px-3 py-3 border-bottom text-decoration-none text-wrap" :class="{ 'bg-primary bg-opacity-10': !notif.read }" @click.prevent="markRead(notif.id)">
            <div class="d-flex gap-3 align-items-start">
              <div :class="`bg-${notif.color} bg-opacity-10 text-${notif.color} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0`" style="width: 40px; height: 40px;">
                <i :class="notif.icon" class="fs-5"></i>
              </div>
              <div>
                <p class="mb-0 text-dark small fw-semibold">{{ notif.title }}</p>
                <p class="mb-0 text-secondary small">{{ notif.message }}</p>
                <small class="text-muted d-block mt-1" style="font-size: 0.7rem;">{{ notif.time }}</small>
              </div>
            </div>
          </a>
        </div>
        <router-link to="/pos/notifications" class="d-block text-center py-2 small fw-semibold text-primary text-decoration-none border-top" @click="isDropdownOpen = false">View All Alerts</router-link>
      </div>
    </Teleport>
  </header>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue'
import api from '../../services/api'
import { useAuth } from '../../composables/useAuth'
import { useRouter } from 'vue-router'

const emit = defineEmits(['toggleSidebar', 'manageRegister'])

const router = useRouter()
const { logout } = useAuth()

const isDropdownOpen = ref(false)
const bellContainer = ref<HTMLElement | null>(null)
const dropdownStyle = ref({})
const notifications = ref<any[]>([])

const fetchNotifications = async () => {
  try {
    const res = await api.get('/notifications')
    notifications.value = res.data
  } catch (err) {}
}

const unreadCount = computed(() => notifications.value.filter(n => !n.read).length)

const toggleDropdown = async () => {
  isDropdownOpen.value = !isDropdownOpen.value
  if (isDropdownOpen.value) {
    await nextTick()
    if (bellContainer.value) {
      const rect = bellContainer.value.getBoundingClientRect()
      dropdownStyle.value = { top: `${rect.bottom + 10}px`, right: `${window.innerWidth - rect.right}px`, width: '340px', zIndex: 9999 }
    }
  }
}

const markRead = async (id: string) => {
  try {
    await api.post(`/notifications/${id}/read`)
    const notif = notifications.value.find(n => n.id === id)
    if (notif) notif.read = true
  } catch (err) {}
}

const handleLogout = async () => {
  await logout()
  router.push('/login')
}

const handleClickOutside = (event: MouseEvent) => {
  const target = event.target as HTMLElement
  if (bellContainer.value && !bellContainer.value.contains(target) && !target.closest('.position-fixed')) {
    isDropdownOpen.value = false
  }
}

onMounted(() => {
  fetchNotifications()
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>
