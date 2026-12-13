<template>
  <main class="bank-page">
    <div class="bank-container">
      <header class="page-heading">
        <div class="heading-title">
          <i class="ri-arrow-left-right-line"></i>
          <h2>Post</h2>
        </div>
        <p>Record sales, expenses, and transfers between containers.</p>
      </header>

      <div class="toolbar">
        <select v-model="selectedBranch" aria-label="Select branch">
          <option value="all">All branches</option>
          <option value="main">Main Branch</option>
        </select>

        <button type="button" class="refresh-button" @click="refresh">
          <i class="ri-refresh-line"></i>
          Refresh
        </button>
      </div>

      <section class="balance-list">
        <article class="balance-card">
          <span>Cash at Hand</span>
          <strong>0</strong>
        </article>

        <article class="balance-card">
          <span>Mobile Money</span>
          <strong>0</strong>
        </article>

        <article class="balance-card">
          <span>Bank Balance</span>
          <strong>0</strong>
        </article>
      </section>

      <section class="post-card">
        <h3>Post</h3>

        <div class="post-actions">
          <button
            v-for="action in actions"
            :key="action.title"
            type="button"
            class="post-action"
            :class="{ 'primary-action': action.primary }"
            @click="openAction(action.title)"
          >
            <i :class="action.icon"></i>
            <span>{{ action.title }}</span>
          </button>
        </div>
      </section>

      <section class="recent-card">
        <div class="recent-heading">
          <div>
            <h3>Recent postings</h3>
            <p>Latest financial transactions and journal entries.</p>
          </div>
        </div>

        <div class="table-container">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Journal no.</th>
                <th>Type</th>
                <th>Notes</th>
                <th class="amount-column">Amount</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colspan="5" class="empty-cell">
                  <div class="empty-state">
                    <i class="ri-file-list-3-line"></i>
                    <strong>No postings to display</strong>
                    <span>Recent transactions will appear here.</span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useAlert } from '../../composables/useAlert'

const { showAlert } = useAlert()

const selectedBranch = ref('all')

const actions = [
  {
    title: 'Record sale',
    icon: 'ri-money-dollar-circle-line',
    primary: true
  },
  {
    title: 'Expense',
    icon: 'ri-wallet-3-line',
    primary: false
  },
  {
    title: 'Transfer',
    icon: 'ri-arrow-left-right-line',
    primary: false
  },
  {
    title: 'Owner equity',
    icon: 'ri-bank-line',
    primary: false
  },
  {
    title: 'Journal entry',
    icon: 'ri-book-open-line',
    primary: false
  }
]

const refresh = () => {
  showAlert('Live account balances will be connected in the next step.', 'info')
}

const openAction = (action: string) => {
  showAlert(`${action} will be implemented after the overview.`, 'info')
}
</script>

<style scoped>
.bank-page {
  min-height: 100vh;
  padding: 30px;
  background: #f8fafb;
  color: #26343b;
}

.bank-container {
  width: 100%;
  max-width: 1400px;
  margin: 0 auto;
}

.page-heading {
  margin-bottom: 27px;
}

.heading-title {
  display: flex;
  align-items: center;
  gap: 12px;
}

.heading-title > i {
  color: #0bbdb7;
  font-size: 30px;
}

.heading-title h2 {
  margin: 0;
  color: #171d22;
  font-size: 27px;
  font-weight: 700;
}

.page-heading > p {
  margin: 10px 0 0;
  color: #68757c;
  font-size: 16px;
}

.toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 30px;
}

.toolbar select {
  width: 335px;
  max-width: 100%;
  height: 52px;
  padding: 0 17px;
  border: 1px solid #e0e6e8;
  border-radius: 9px;
  background: #fff;
  color: #35434a;
  font-size: 15px;
}

.refresh-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  height: 52px;
  padding: 0 19px;
  border: 1px solid #a8e5e1;
  border-radius: 9px;
  background: #e8faf9;
  color: #0bb5af;
  font-size: 15px;
  font-weight: 650;
}

.refresh-button i {
  font-size: 19px;
}

.balance-list {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
  margin-bottom: 30px;
}

.balance-card {
  min-height: 155px;
  padding: 32px 30px;
  border: 1px solid #dcefeb;
  border-radius: 18px;
  background: #fff;
  box-shadow: 0 2px 5px rgba(24, 65, 65, .08);
}

.balance-card span {
  display: block;
  margin-bottom: 13px;
  color: #7b8185;
  font-size: 17px;
}

.balance-card strong {
  display: block;
  color: #0bbdb7;
  font-size: 29px;
  font-weight: 700;
}

.post-card,
.recent-card {
  padding: 27px 30px;
  margin-bottom: 25px;
  border: 1px solid #e7ebed;
  border-radius: 18px;
  background: #fff;
  box-shadow: 0 2px 5px rgba(25, 45, 55, .07);
}

.post-card h3,
.recent-heading h3 {
  margin: 0;
  color: #20272c;
  font-size: 19px;
  font-weight: 700;
}

.post-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 34px;
}

.post-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  min-height: 53px;
  padding: 0 19px;
  border: 1px solid #a8e5e1;
  border-radius: 10px;
  background: #e8faf9;
  color: #0bb5af;
  font-size: 15px;
  font-weight: 650;
  transition: background .15s ease;
}

.post-action:hover {
  background: #d8f5f3;
}

.post-action i {
  font-size: 20px;
}

.post-action.primary-action {
  border-color: #0bbdb7;
  background: #0bbdb7;
  color: #fff;
}

.post-action.primary-action:hover {
  background: #079f9a;
}

.recent-heading {
  margin-bottom: 20px;
}

.recent-heading p {
  margin: 6px 0 0;
  color: #849198;
  font-size: 13px;
}

.table-container {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

th {
  padding: 14px 12px;
  border-bottom: 1px solid #e8edef;
  color: #75838a;
  font-size: 12px;
  font-weight: 650;
  white-space: nowrap;
}

td {
  padding: 14px 12px;
  border-bottom: 1px solid #edf0f1;
  color: #48575e;
  font-size: 13px;
}

.amount-column {
  text-align: right;
}

.empty-cell {
  padding: 0;
}

.empty-state {
  display: flex;
  min-height: 170px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: #8b989e;
  text-align: center;
}

.empty-state i {
  margin-bottom: 4px;
  color: #a7b5ba;
  font-size: 30px;
}

.empty-state strong {
  color: #53636a;
  font-size: 14px;
}

.empty-state span {
  font-size: 12px;
}

@media (max-width: 767px) {
  .bank-page {
    padding: 25px 15px;
  }

  .page-heading {
    margin-bottom: 27px;
  }

  .heading-title h2 {
    font-size: 25px;
  }

  .page-heading > p {
    font-size: 15px;
    line-height: 1.5;
  }

  .toolbar {
    align-items: stretch;
    gap: 10px;
    margin-bottom: 38px;
  }

  .toolbar select {
    flex: 1;
    width: auto;
    min-width: 0;
    height: 56px;
    font-size: 14px;
  }

  .refresh-button {
    height: 56px;
    padding: 0 13px;
    font-size: 14px;
  }

  .balance-list {
    grid-template-columns: 1fr;
    gap: 18px;
    margin-bottom: 38px;
  }

  .balance-card {
    min-height: 180px;
    padding: 38px 39px;
    border-radius: 22px;
  }

  .balance-card span {
    margin-bottom: 15px;
    font-size: 17px;
  }

  .balance-card strong {
    font-size: 29px;
  }

  .post-card,
  .recent-card {
    padding: 30px 25px;
    border-radius: 20px;
  }

  .post-card h3 {
    font-size: 21px;
  }

  .post-actions {
    gap: 12px;
    margin-top: 48px;
  }

  .post-action {
    min-height: 55px;
    padding: 0 16px;
    font-size: 15px;
  }

  .recent-card {
    padding-left: 18px;
    padding-right: 18px;
  }
}

@media (min-width: 768px) and (max-width: 1050px) {
  .balance-list {
    grid-template-columns: 1fr;
  }
}
</style>
