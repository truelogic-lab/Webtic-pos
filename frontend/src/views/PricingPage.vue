<template>
  <div>
    <NavBar />
    <div style="padding-top: 6rem;">
      <PricingSection />
    </div>
    <FooterSection />
  </div>
</template>
<script setup lang="ts">
import NavBar from '../components/landing/NavBar.vue'
import PricingSection from '../components/landing/PricingSection.vue'
import FooterSection from '../components/landing/FooterSection.vue'
</script>
