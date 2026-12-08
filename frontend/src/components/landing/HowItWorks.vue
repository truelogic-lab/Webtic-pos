<template>
  <section id="how" class="section">
    <div class="container">
      <div class="section-head" data-aos="fade-up">
        <span class="eyebrow">How It Works</span>
        <h2 class="section-title">Get Started in Four Easy Steps</h2>
        <p class="text-secondary">From creating an account to taking your first order, it only takes a few minutes.</p>
      </div>
      <div class="row g-3 g-lg-4">
        <div v-for="(s, i) in steps" :key="s.title" class="col-12 col-sm-6 col-lg-3" data-aos="fade-up" :data-aos-delay="i * 100">
          <div class="card step-card h-100">
            <div class="card-body text-center">
              <div class="step-num mx-auto d-inline-flex align-items-center justify-content-center rounded-circle fw-bold fs-5" style="width:56px;height:56px;background:#cffafe;color:#0891b2;">{{ i + 1 }}</div>
              <h6 class="fw-bold mb-2">{{ s.title }}</h6>
              <p class="text-secondary small mb-0">{{ s.desc }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
<script setup lang="ts">
import { ref } from 'vue'
const steps = ref([
  { title: 'Sign Up', desc: 'Create your account and choose a plan that fits the size of your restaurant.' },
  { title: 'Build Your Menu', desc: 'Add your food items, set prices, upload photos, and organize categories in minutes.' },
  { title: 'Take Orders', desc: 'Open tables, take orders from any device, and send them straight to the kitchen.' },
  { title: 'Track Sales', desc: 'See your daily earnings, top dishes, and payment summaries in real time.' },
])
</script>
