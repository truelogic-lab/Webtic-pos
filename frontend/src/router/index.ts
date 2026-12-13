import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '../composables/useAuth'

import LandingPage from '../views/LandingPage.vue'
import HowItWorksPage from '../views/HowItWorksPage.vue'
import FeaturesPage from '../views/FeaturesPage.vue'
import PricingPage from '../views/PricingPage.vue'
import ContactPage from '../views/ContactPage.vue'
import AboutPage from '../views/AboutPage.vue'
import LoginPage from '../views/LoginPage.vue'
import SignUpPage from '../views/SignUpPage.vue'
import ForgotPasswordPage from '../views/ForgotPasswordPage.vue'
import PublicOrderPage from '../views/PublicOrderPage.vue'

import AppLayout from '../views/app/AppLayout.vue'
import DashboardPage from '../views/app/DashboardPage.vue'
import NewOrderPage from '../views/app/NewOrderPage.vue'
import OrdersPage from '../views/app/OrdersPage.vue'
import CustomerOrdersPage from '../views/app/CustomerOrdersPage.vue'
import MenuItemsPage from '../views/app/MenuItemsPage.vue'
import ReportsPage from '../views/app/ReportsPage.vue'
import ReportsModulePage from '../views/app/ReportsModulePage.vue'
import StaffPage from '../views/app/StaffPage.vue'
import SettingsPage from '../views/app/SettingsPage.vue'
import NotificationsPage from '../views/app/NotificationsPage.vue'
import ExpensesPage from '../views/app/ExpensesPage.vue'
import PurchasesPage from '../views/app/PurchasesPage.vue'
import UnitsPage from '../views/app/UnitsPage.vue'
import FormulasPage from '../views/app/FormulasPage.vue'
import ShiftHistoryPage from '../views/app/ShiftHistoryPage.vue'
import CashFlowPage from '../views/app/CashFlowPage.vue'
import CashManagementModulePage from '../views/app/CashManagementModulePage.vue'
import BankTransactionsModulePage from '../views/app/BankTransactionsModulePage.vue'
import BankTransactionsPage from '../views/app/BankTransactionsPage.vue'
import CashBookPage from '../views/app/CashBookPage.vue'
import DailyReportPage from '../views/app/DailyReportPage.vue'
import CustomersPage from '../views/app/CustomersPage.vue'
import SuppliersPage from '../views/app/SuppliersPage.vue'
import InventoryPage from '../views/app/InventoryPage.vue'
import PaymentsPage from '../views/app/PaymentsPage.vue'
import KitchenPage from '../views/app/KitchenPage.vue'
import TablesPage from '../views/app/TablesPage.vue'
import HeldOrdersPage from '../views/app/HeldOrdersPage.vue'
import BalanceSheetPage from '../views/app/BalanceSheetPage.vue'
import AuditLogPage from '../views/app/AuditLogPage.vue'

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior(_, __, savedPosition) {
    if (savedPosition) return savedPosition
    return { top: 0 }
  },
  routes: [
    { path: '/', name: 'landing', component: LandingPage },
    { path: '/howitworks', alias: '/how', name: 'how', component: HowItWorksPage },
    { path: '/features', name: 'features', component: FeaturesPage },
    { path: '/pricing', name: 'pricing', component: PricingPage },
    { path: '/contact', name: 'contact', component: ContactPage },
    { path: '/about', name: 'about', component: AboutPage },
    { path: '/login', name: 'login', component: LoginPage },
    { path: '/signup', name: 'signup', component: SignUpPage },
    { path: '/forgotpassword', alias: '/forgot-password', name: 'forgot-password', component: ForgotPasswordPage },
    { path: '/order/:token', name: 'public-order', component: PublicOrderPage },
    
    {
      path: '/pos',
      component: AppLayout,
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'dashboard', component: DashboardPage, meta: { role: 'admin' } },
        { path: 'neworder', alias: '/pos/new-order', name: 'new-order', component: NewOrderPage },
        { path: 'kitchen', name: 'kitchen', component: KitchenPage },
        { path: 'heldorders', alias: '/pos/held-orders', name: 'held-orders', component: HeldOrdersPage },
        { path: 'shifthistory', alias: '/pos/shift-history', name: 'shift-history', component: ShiftHistoryPage },
        {
          path: 'cash-management',
          component: CashManagementModulePage,
          meta: { role: 'admin' },
          children: [
            { path: '/pos/cashflow', alias: '/pos/cash-flow', name: 'cash-flow', component: CashFlowPage },
            { path: '/pos/cashbook', alias: '/pos/cash-book', name: 'cash-book', component: CashBookPage }
          ]
        },
        {
          path: 'bank-transactions',
          component: BankTransactionsModulePage,
          meta: { role: 'admin' },
          children: [
            { path: '', name: 'bank-transactions-overview', component: BankTransactionsPage }
          ]
        },

        { path: 'orders', name: 'orders', component: OrdersPage, meta: { role: 'admin' } },
        { path: 'customer-orders', name: 'customer-orders', component: CustomerOrdersPage },
        { path: 'menuitems', alias: '/pos/menu', name: 'menu', component: MenuItemsPage, meta: { role: 'admin' } },
        { path: 'inventory', name: 'inventory', component: InventoryPage, meta: { role: 'admin' } },
        { path: 'tables', name: 'tables', component: TablesPage, meta: { role: 'admin' } },
        {
          path: 'reports',
          component: ReportsModulePage,
          meta: { role: 'admin' },
          children: [
            { path: '', name: 'reports', component: ReportsPage },
            { path: '/pos/dailyreport', alias: '/pos/daily-report', name: 'daily-report', component: DailyReportPage },
            { path: '/pos/balancesheet', alias: '/pos/balance-sheet', name: 'balance-sheet', component: BalanceSheetPage }
          ]
        },
        { path: 'audittrail', alias: '/pos/audit-log', name: 'audit-log', component: AuditLogPage, meta: { role: 'admin' } },
        { path: 'staff', name: 'staff', component: StaffPage, meta: { role: 'admin' } },
        { path: 'settings', name: 'settings', component: SettingsPage, meta: { role: 'admin' } },
        { path: 'notifications', name: 'notifications', component: NotificationsPage, meta: { role: 'admin' } },
        { path: 'expenses', name: 'expenses', component: ExpensesPage },
        { path: 'purchases', name: 'purchases', component: PurchasesPage, meta: { role: 'admin' } },
        { path: 'measurementunits', alias: '/pos/units', name: 'units', component: UnitsPage, meta: { role: 'admin' } },
        { path: 'recipes', alias: '/pos/formulas', name: 'formulas', component: FormulasPage, meta: { role: 'admin' } },
        { path: 'customers', name: 'customers', component: CustomersPage, meta: { role: 'admin' } },
        { path: 'suppliers', name: 'suppliers', component: SuppliersPage, meta: { role: 'admin' } },
        { path: 'payments', name: 'payments', component: PaymentsPage, meta: { role: 'admin' } },
      ]
    }
  ],
})

router.beforeEach((to, _, next) => {
  const { isAuthenticated, currentRole } = useAuth()
  if (to.meta.requiresAuth && !isAuthenticated.value) return next('/login')
  if (to.meta.role === 'admin' && currentRole.value !== 'admin') return next('/pos/neworder')
  if (to.path === '/login' && isAuthenticated.value) return next('/pos')
  next()
})

export default router
