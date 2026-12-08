<template>
  <div>
    <NavBar />
    <div class="section" style="padding-top: 8rem; min-height: 70vh;">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-8 text-center" data-aos="fade-up">
            <span class="eyebrow">About Us</span>
            <h2 class="section-title mt-2 mb-4">Built for Kenyan Restaurants</h2>
            <p class="lead text-secondary mb-4">
              We started Webtic POS because we saw restaurant owners spending too much time on paperwork instead of running their kitchens.
            </p>
            <p class="text-secondary">
              Our goal is simple. Give you a fast, reliable tool that handles the tables, the orders, and the math, so you can focus on your food and your customers. No complicated setups. No hidden costs. Just software that works the way you do.
            </p>
          </div>
        </div>
      </div>
    </div>
    <FooterSection />
  </div>
</template>
<script setup lang="ts">
import NavBar from '../components/landing/NavBar.vue'
import FooterSection from '../components/landing/FooterSection.vue'
</script>
