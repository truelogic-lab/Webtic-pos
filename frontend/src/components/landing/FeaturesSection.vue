<template>
  <section id="features" class="section" style="background:#f8fafc;">
    <div class="container">
      <div class="section-head" data-aos="fade-up">
        <span class="eyebrow">Features</span>
        <h2 class="section-title">All the Tools You Need to Run Your Restaurant</h2>
        <p class="text-secondary">Everything is designed to be straightforward and simple to use.</p>
      </div>
      <div class="row g-3 g-lg-4 justify-content-center">
        <div v-for="(f, i) in features" :key="f.title" class="col-12 col-md-6 col-lg-6" data-aos="zoom-in" :data-aos-delay="i * 80">
          <div class="card feature-card h-100">
            <div class="card-body">
              <div class="feature-icon rounded-3 d-inline-flex align-items-center justify-content-center" style="width:52px;height:52px;background:#cffafe;">
                <i :class="f.icon + ' fs-4'" style="color:#0891b2;"></i>
              </div>
              <h6 class="fw-bold mb-2">{{ f.title }}</h6>
              <p class="text-secondary small mb-0">{{ f.desc }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
<script setup lang="ts">
import { ref } from 'vue'
const features = ref([
  { title: 'Table Management', desc: 'See which tables are open, occupied, or reserved right from your screen.', icon: 'ri-table-line' },
  { title: 'Order Tracking', desc: 'Follow every order from the kitchen to the table so nothing gets lost.', icon: 'ri-file-list-3-line' },
  { title: 'Menu Builder', desc: 'Easily add new dishes, update prices, and create modifiers without any technical skills.', icon: 'ri-menu-book-line' },
  { title: 'Sales Reports', desc: 'Get clear daily and weekly numbers so you always know how business is doing.', icon: 'ri-bar-chart-2-line' },
  { title: 'Multi Branch', desc: 'Keep an eye on all your restaurant locations from one simple dashboard.', icon: 'ri-building-4-line' },
  { title: 'Receipt Printing', desc: 'Connect your printer and hand customers a professional receipt every time.', icon: 'ri-printer-line' },
])
</script>
