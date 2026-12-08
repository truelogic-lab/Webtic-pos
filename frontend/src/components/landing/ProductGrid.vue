<template>
  <section id="products" class="py-6 bg-body-tertiary">
    <div class="container py-5">
      <div class="text-center mb-5" data-aos="fade-up">
        <h2 class="section-title">Featured Products</h2>
        <p class="text-muted">Hand-picked electronics our customers love</p>
      </div>
      <div class="row g-4">
        <div
          v-for="(p, i) in products"
          :key="p.id"
          class="col-6 col-md-4 col-lg-3"
          data-aos="fade-up"
          :data-aos-delay="i * 80"
        >
          <div class="card product-card h-100 shadow-sm">
            <div class="ratio ratio-1x1 bg-light rounded-top d-flex align-items-center justify-content-center">
              <i :class="p.icon + ' display-5 text-primary'"></i>
            </div>
            <div class="card-body">
              <h6 class="fw-semibold mb-1">{{ p.name }}</h6>
              <small class="text-muted d-block mb-2">{{ p.category }}</small>
              <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold text-primary">${{ p.price.toFixed(2) }}</span>
                <button class="btn btn-sm btn-outline-primary rounded-circle">
                  <i class="ri-add-line"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { ref } from 'vue'

const products = ref([
  { id: 1, name: 'Smartphone X', category: 'Mobile', price: 699.00, icon: 'ri-smartphone-line' },
  { id: 2, name: 'Smart Watch', category: 'Wearables', price: 249.00, icon: 'ri-timer-line' },
  { id: 3, name: 'Wireless Headphones', category: 'Audio', price: 159.00, icon: 'ri-headphone-line' },
  { id: 4, name: 'Gaming Laptop', category: 'Computers', price: 1299.00, icon: 'ri-computer-line' },
  { id: 5, name: '4K Camera', category: 'Cameras', price: 899.00, icon: 'ri-camera-line' },
  { id: 6, name: 'Bluetooth Speaker', category: 'Audio', price: 99.00, icon: 'ri-volume-up-line' },
  { id: 7, name: 'Smart Keyboard', category: 'Accessories', price: 79.00, icon: 'ri-keyboard-line' },
  { id: 8, name: 'Tablet Pro', category: 'Tablets', price: 549.00, icon: 'ri-tablet-line' },
])
</script>

<style scoped>
.py-6 { padding-top: 5rem; padding-bottom: 5rem; }
</style>
