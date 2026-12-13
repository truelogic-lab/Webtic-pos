<template>
  <div class="reports-module">
    <aside class="module-sidebar">
      <div class="module-heading">
        <i class="ri-bar-chart-box-line"></i>
        <span>Reports</span>
      </div>

      <nav class="module-nav">
        <router-link :to="{ name: 'daily-report' }" class="module-link">
          <i class="ri-calendar-check-line"></i>
          <span>Daily Report</span>
        </router-link>

        <router-link :to="{ name: 'reports' }" class="module-link">
          <i class="ri-file-chart-line"></i>
          <span>Business Report</span>
        </router-link>

        <router-link :to="{ name: 'balance-sheet' }" class="module-link">
          <i class="ri-scales-3-line"></i>
          <span>Balance Sheet</span>
        </router-link>
      </nav>
    </aside>

    <main class="module-content">
      <router-view />
    </main>
  </div>
</template>

<style scoped>
.reports-module {
  display: flex;
  min-height: 100vh;
  background: #f7f9fa;
}

.module-sidebar {
  width: 220px;
  flex: 0 0 220px;
  background: #fff;
  border-right: 1px solid #e6edef;
  padding: 24px 14px;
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
  border-radius: 5px;
  color: #60727b;
  font-size: 13px;
  font-weight: 500;
  text-decoration: none;
  transition: .15s ease;
}

.module-link i {
  width: 19px;
  font-size: 17px;
  text-align: center;
}

.module-link:hover,
.module-link.router-link-active {
  color: #118b99;
  background: #eaf6f7;
}

.module-content {
  flex: 1;
  min-width: 0;
}

@media (max-width: 767px) {
  .reports-module {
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

  .module-nav {
    flex-direction: row;
    overflow-x: auto;
  }

  .module-link {
    white-space: nowrap;
    padding: 9px 11px;
  }
}
</style>
