<template>
  <section id="pricing" class="section">
    <div class="container">
      <div class="section-head" data-aos="fade-up">
        <span class="eyebrow">Pricing</span>
        <h2 class="section-title">Plans That Fit Your Business</h2>
        <p class="text-secondary">Simple monthly pricing in Kenyan Shillings. No hidden fees.</p>
      </div>
      <div class="row g-3 g-lg-4 justify-content-center align-items-stretch">
        <div v-for="(p, i) in plans" :key="p.name" class="col-12 col-md-6 col-lg-6 d-flex" data-aos="fade-up" :data-aos-delay="i * 100">
          <div class="card price-card w-100 position-relative" :class="{ featured: p.featured }">
            <div v-if="p.featured" class="position-absolute top-0 start-50 translate-middle-x badge fw-semibold px-3 py-2" style="background:#06b6d4;">Most Popular</div>
            <div class="card-body d-flex flex-column p-4 p-lg-5">
              <h5 class="fw-bold mb-1">{{ p.name }}</h5>
              <p class="text-secondary small mb-3">{{ p.tagline }}</p>
              <div class="price-amount d-flex align-items-end">
                <span class="fs-2 fw-bold" style="color:#0891b2;">KSh {{ p.price.toLocaleString() }}</span>
                <span class="text-secondary ms-2 mb-2">per month</span>
              </div>
              <ul class="list-unstyled flex-grow-1 mt-3">
                <li v-for="f in p.features" :key="f" class="d-flex align-items-start mb-2">
                  <i class="ri-check-line fw-bold me-2 mt-1" style="color:#06b6d4;"></i>
                  <span class="small text-secondary">{{ f }}</span>
                </li>
              </ul>
              <router-link to="/signup" class="btn w-100 mt-auto" :class="p.featured ? 'btn-primary' : 'btn-outline-primary'">Sign Up</router-link>
            </div>
          </div>
        </div>
      </div>
      <p class="text-center text-secondary small mt-4 mb-0" data-aos="fade-up"><i class="ri-information-line me-1"></i>Prices do not include VAT. Custom plans are available for large chains.</p>
    </div>
  </section>
</template>
<script setup lang="ts">
import { ref } from 'vue'
const plans = ref([
  { name: 'Starter', tagline: 'Great for small cafes and single locations', price: 20000, featured: false, features: ['One restaurant branch', 'Up to 10 staff accounts', 'Menu and order management', 'Basic sales reports', 'Support via email'] },
  { name: 'Professional', tagline: 'Perfect for growing restaurants with more tables', price: 40000, featured: true, features: ['Up to 3 branches', 'Up to 30 staff accounts', 'Table and floor management', 'Advanced reports and analytics', 'Receipt printing', 'Priority support'] },
  { name: 'Enterprise', tagline: 'Built for large restaurant chains', price: 60000, featured: false, features: ['Unlimited branches', 'Unlimited staff accounts', 'Multi branch analytics', 'Custom reports', 'Dedicated account manager', 'On site training'] },
])
</script>
