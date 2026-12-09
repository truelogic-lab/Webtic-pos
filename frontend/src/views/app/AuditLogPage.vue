<template>
  <div class="bg-light min-vh-100 p-4 p-md-5">
    <div class="container-fluid" style="max-width: 1200px;">
      
      <div class="mb-4">
        <h2 class="fw-bold mb-1">Audit Log</h2>
        <p class="text-secondary mb-0">Every sensitive action performed in the system.</p>
      </div>

      <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>

      <div v-else-if="logs.length === 0" class="text-center py-5 text-secondary">
        <i class="ri-shield-check-line display-4 mb-3 d-block opacity-25"></i>
        <h5 class="fw-bold text-dark">No activity recorded yet</h5>
      </div>

      <div v-else class="bg-white border rounded-3 shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle">
            <thead class="bg-light text-secondary small text-uppercase">
              <tr>
                <th class="py-3 px-4 border-0 fw-semibold">Time</th>
                <th class="py-3 border-0 fw-semibold">User</th>
                <th class="py-3 border-0 fw-semibold">Action</th>
                <th class="py-3 border-0 fw-semibold">Description</th>
                <th class="py-3 px-4 border-0 fw-semibold">IP</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="log in logs" :key="log.id">
                <td class="py-3 px-4 text-secondary small">
                  <div>{{ new Date(log.created_at).toLocaleDateString() }}</div>
                  <small>{{ new Date(log.created_at).toLocaleTimeString() }}</small>
                </td>
                <td class="py-3 fw-medium">{{ log.user?.name || 'Guest' }}</td>
                <td class="py-3"><span class="badge bg-light text-dark border">{{ log.action }}</span></td>
                <td class="py-3 text-secondary small">{{ log.description }}</td>
                <td class="py-3 px-4 text-secondary small">{{ log.ip_address }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '../../services/api'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()
const logs = ref<any[]>([])
const loading = ref(true)

onMounted(async () => {
  try {
    const res = await api.get('/audit-logs')
    logs.value = res.data
  } catch (err) { showAlert('Failed to load audit log', 'danger') }
  finally { loading.value = false }
})
</script>
