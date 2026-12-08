<template>
  <div>
    <NavBar />
    <div class="section" style="padding-top: 8rem; min-height: 70vh;">
      <div class="container">
        <div class="section-head text-center" data-aos="fade-up">
          <span class="eyebrow">Contact</span>
          <h2 class="section-title">Talk to Our Team</h2>
          <p class="text-secondary">Have a question about Webtic POS? We are here to help.</p>
        </div>
        <div class="row justify-content-center">
          <div class="col-md-8 col-lg-6 text-center" data-aos="fade-up">
            <div class="card p-4 shadow-sm border-0">
              <h5 class="fw-bold mb-3"><i class="ri-mail-send-line text-primary me-2"></i>Send us an email</h5>
              <p class="text-secondary mb-4">hello@webtic.co.ke</p>
              <h5 class="fw-bold mb-3"><i class="ri-phone-line text-primary me-2"></i>Call us</h5>
              <p class="text-secondary mb-0">+254 700 000 000</p>
            </div>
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
