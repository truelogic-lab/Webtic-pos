<template>
  <router-view />
  <GlobalAlert />
</template>

<script setup lang="ts">
import { onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import AOS from 'aos'
import GlobalAlert from './components/ui/GlobalAlert.vue'

const route = useRoute()

onMounted(() => {
  AOS.init({ duration: 700, once: true, offset: 80 })
})

watch(() => route.path, () => {
  setTimeout(() => {
    AOS.refresh()
  }, 100)
})
</script>
