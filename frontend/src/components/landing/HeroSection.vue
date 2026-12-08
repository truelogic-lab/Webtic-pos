<template>
  <section class="hero">
    <div class="container">
      <div class="row align-items-center g-4 g-lg-5">
        <div class="col-12 col-lg-6 text-center text-lg-start" data-aos="fade-right">
          <h1 class="display-lg-4 mb-3">
            Run Your Restaurant <span style="color:#06b6d4;">Smarter</span>
          </h1>
          <p class="lead text-secondary mx-auto mx-lg-0 mb-4" style="max-width:540px; font-size:1.05rem;">
            Webtic POS handles tables, orders, menus, payments and reports. It is one fast system that lets you focus on serving great food instead of pushing paper.
          </p>
          <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center justify-content-lg-start mb-4">
            <router-link to="/login" class="btn btn-primary px-4 py-2">Login</router-link>
            <router-link to="/how" class="btn btn-outline-primary px-4 py-2"><i class="ri-play-circle-line me-2"></i>See How It Works</router-link>
          </div>
          <div class="d-flex flex-wrap gap-3 gap-sm-4 mt-4 mt-lg-5 text-secondary small fw-medium justify-content-center justify-content-lg-start">
            <span><i class="ri-checkbox-circle-fill me-1" style="color:#06b6d4;"></i>No setup fees</span>
            <span><i class="ri-checkbox-circle-fill me-1" style="color:#06b6d4;"></i>From KSh 20,000/mo</span>
            <span><i class="ri-checkbox-circle-fill me-1" style="color:#06b6d4;"></i>Free training</span>
          </div>
        </div>
        
        <!-- Right Side: Image -->
        <div class="col-12 col-lg-6 mt-4 mt-lg-0 text-center" data-aos="fade-left">
          <img src="/hero.png" alt="Webtic POS" class="img-fluid" />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
</script>
