<template>
  <div>
    <NavBar />
    <div style="padding-top: 6rem;">
      <FeaturesSection />
    </div>
    <FooterSection />
  </div>
</template>
<script setup lang="ts">
import NavBar from '../components/landing/NavBar.vue'
import FeaturesSection from '../components/landing/FeaturesSection.vue'
import FooterSection from '../components/landing/FooterSection.vue'
</script>
