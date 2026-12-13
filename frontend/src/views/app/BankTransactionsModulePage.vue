<template>
  <div class="bank-module">
    <aside class="module-sidebar">
      <div class="module-heading">
        <i class="ri-bank-card-line"></i>
        <span>Bank Transactions</span>
      </div>

      <nav class="module-nav">
        <router-link
          :to="{ name: 'bank-transactions-overview' }"
          class="module-link"
        >
          <i class="ri-list-check-2"></i>
          <span>Overview</span>
        </router-link>
      </nav>
    </aside>

    <main class="module-content">
      <router-view />
    </main>
  </div>
</template>

<style scoped>
.bank-module {
  display: flex;
  min-height: 100vh;
  background: #f8fafb;
}

.module-sidebar {
  width: 220px;
  flex: 0 0 220px;
  padding: 24px 14px;
  border-right: 1px solid #e6edef;
  background: #fff;
}

.module-heading {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 12px 22px;
  color: #25343d;
  font-size: 15px;
  font-weight: 700;
}

.module-heading i {
  color: #079bb4;
  font-size: 20px;
}

.module-nav {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.module-link {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 11px 12px;
  border-radius: 22px;
  color: #60727b;
  font-size: 13px;
  font-weight: 500;
  text-decoration: none;
}

.module-link i {
  width: 19px;
  font-size: 17px;
  text-align: center;
}

.module-link:hover,
.module-link.router-link-active {
  color: #087f79;
  background: #e8faf8;
}

.module-content {
  flex: 1;
  min-width: 0;
}

@media (max-width: 767px) {
  .bank-module {
    flex-direction: column;
  }

  .module-sidebar {
    width: 100%;
    flex: none;
    padding: 12px;
    border-right: 0;
    border-bottom: 1px solid #e6edef;
  }

  .module-heading {
    padding: 0 8px 10px;
  }
}
</style>
