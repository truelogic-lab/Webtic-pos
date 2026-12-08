<template>
  <footer id="contact" class="site-footer pt-5 pb-4">
    <div class="container">
      <div class="row g-4 g-lg-5 mb-5">
        <div class="col-12 col-lg-4 text-center text-lg-start">
          <router-link to="/" class="text-decoration-none d-inline-flex align-items-center mb-3">
            <div v-if="settings.logo_path" class="rounded-3 me-2 overflow-hidden" style="width:36px;height:36px;">
              <img :src="`http://127.0.0.1:8000/storage/${settings.logo_path}`" class="w-100 h-100" style="object-fit: cover;" />
            </div>
            <span v-else class="d-inline-flex align-items-center justify-content-center rounded-3 me-2" style="width:36px;height:36px;background:#06b6d4;">
              <i class="ri-restaurant-2-line text-white"></i>
            </span>
            <span class="fs-4 fw-bold text-dark">{{ settings.company_name }}</span>
          </router-link>
          <p class="text-secondary small mb-0 pe-lg-4" style="max-width: 320px; margin: 0 auto;">The modern restaurant point of sale built for Kenyan businesses.</p>
        </div>
        <div class="col-6 col-md-3 col-lg-2 text-center text-lg-start">
          <h6 class="text-secondary fw-bold mb-3 small text-uppercase">Product</h6>
          <ul class="list-unstyled small mb-0">
            <li class="mb-2"><router-link to="/features" class="text-secondary text-decoration-none">Features</router-link></li>
            <li class="mb-2"><router-link to="/pricing" class="text-secondary text-decoration-none">Pricing</router-link></li>
            <li class="mb-2"><router-link to="/how" class="text-secondary text-decoration-none">How It Works</router-link></li>
          </ul>
        </div>
        <div class="col-6 col-md-3 col-lg-2 text-center text-lg-start">
          <h6 class="text-secondary fw-bold mb-3 small text-uppercase">Company</h6>
          <ul class="list-unstyled small mb-0">
            <li class="mb-2"><router-link to="/about" class="text-secondary text-decoration-none">About Us</router-link></li>
            <li class="mb-2"><router-link to="/contact" class="text-secondary text-decoration-none">Contact</router-link></li>
          </ul>
        </div>
        <div class="col-12 col-md-6 col-lg-4 text-center text-lg-start mt-4 mt-md-0">
          <h6 class="text-secondary fw-bold mb-3 small text-uppercase">Get in Touch</h6>
          <p class="text-secondary small mb-2"><i class="ri-phone-line me-2" style="color:#06b6d4;"></i>{{ settings.phone }}</p>
          <p class="text-secondary small mb-0"><i class="ri-map-pin-line me-2" style="color:#06b6d4;"></i>{{ settings.address }}</p>
        </div>
      </div>
      <hr class="my-4" />
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center text-secondary small">
        <span>&copy; {{ new Date().getFullYear() }} {{ settings.company_name }}. All rights reserved.</span>
        <span class="mt-2 mt-md-0">Made in Kenya <i class="ri-heart-fill" style="color:#06b6d4;"></i></span>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { useSettings } from '../../composables/useSettings'
const { settings } = useSettings()
</script>
