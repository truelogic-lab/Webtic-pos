<template>
  <div>
    <NavBar />
    <div style="padding-top: 6rem;">
      <HowItWorks />
    </div>
    <FooterSection />
  </div>
</template>
<script setup lang="ts">
import NavBar from '../components/landing/NavBar.vue'
import HowItWorks from '../components/landing/HowItWorks.vue'
import FooterSection from '../components/landing/FooterSection.vue'
</script>
