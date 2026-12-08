<template>
  <div>
    <div v-if="isOpen" class="position-fixed top-0 start-0 w-100 h-100" style="backdrop-filter: blur(4px); background-color: rgba(15, 23, 42, 0.4); z-index: 1035; transition: all 0.3s ease;" @click="closeMenu"></div>

    <nav class="navbar navbar-expand-lg fixed-top py-3" :class="isOpen ? 'bg-primary shadow-sm' : (scrolled ? 'bg-white shadow-sm' : 'bg-transparent')" style="transition: background .3s ease; z-index: 1040;">
      <div class="container position-relative">
        <router-link class="navbar-brand fw-bold fs-5 d-flex align-items-center" to="/" @click="closeMenu">
          <div v-if="settings.logo_path" class="rounded-3 me-2 overflow-hidden" style="width:38px;height:38px;">
            <img :src="`http://127.0.0.1:8000/storage/${settings.logo_path}`" class="w-100 h-100" style="object-fit: cover;" />
          </div>
          <span v-else class="d-inline-flex align-items-center justify-content-center rounded-3 me-2" style="width:38px;height:38px;background:#06b6d4;">
            <i class="ri-restaurant-2-line text-white"></i>
          </span>
          <span :class="isOpen ? 'text-white' : 'text-dark'">{{ settings.company_name }}</span>
        </router-link>
        
        <button class="navbar-toggler border-0 shadow-none" type="button" @click="toggleMenu"><i :class="[isOpen ? 'ri-close-line' : 'ri-menu-line', isOpen ? 'text-white' : 'text-dark']" class="fs-4"></i></button>
        
        <div class="collapse navbar-collapse" :class="{ show: isOpen }">
          <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2 mt-3 mt-lg-0 pb-3 pb-lg-0">
            <li class="nav-item"><router-link class="nav-link fw-medium px-3" :class="isOpen ? 'text-white' : 'text-dark'" to="/" @click="closeMenu">Home</router-link></li>
            <li class="nav-item"><router-link class="nav-link fw-medium px-3" :class="isOpen ? 'text-white' : 'text-dark'" to="/how" @click="closeMenu">How It Works</router-link></li>
            <li class="nav-item"><router-link class="nav-link fw-medium px-3" :class="isOpen ? 'text-white' : 'text-dark'" to="/features" @click="closeMenu">Features</router-link></li>
            <li class="nav-item"><router-link class="nav-link fw-medium px-3" :class="isOpen ? 'text-white' : 'text-dark'" to="/pricing" @click="closeMenu">Pricing</router-link></li>
            <li class="nav-item"><router-link class="nav-link fw-medium px-3" :class="isOpen ? 'text-white' : 'text-dark'" to="/about" @click="closeMenu">About</router-link></li>
            <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
              <router-link to="/login" class="btn px-4 w-100 w-lg-auto" :class="isOpen ? 'btn-light' : 'btn-primary'">Sign Up</router-link>
            </li>
          </ul>
        </div>
      </div>
    </nav>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { useSettings } from '../../composables/useSettings'

const { settings } = useSettings()
const scrolled = ref(false)
const isOpen = ref(false)

const onScroll = () => { scrolled.value = window.scrollY > 30 }
const toggleMenu = () => { isOpen.value = !isOpen.value; document.body.style.overflow = isOpen.value ? 'hidden' : '' }
const closeMenu = () => { isOpen.value = false; document.body.style.overflow = '' }

onMounted(() => window.addEventListener('scroll', onScroll))
onUnmounted(() => { window.removeEventListener('scroll', onScroll); document.body.style.overflow = '' })
</script>
