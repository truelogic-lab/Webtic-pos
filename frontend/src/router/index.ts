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

import AppLayout from '../views/app/AppLayout.vue'
import DashboardPage from '../views/app/DashboardPage.vue'
import NewOrderPage from '../views/app/NewOrderPage.vue'
import OrdersPage from '../views/app/OrdersPage.vue'
import MenuItemsPage from '../views/app/MenuItemsPage.vue'
import ReportsPage from '../views/app/ReportsPage.vue'
import StaffPage from '../views/app/StaffPage.vue'
import SettingsPage from '../views/app/SettingsPage.vue'
import NotificationsPage from '../views/app/NotificationsPage.vue'
import ExpensesPage from '../views/app/ExpensesPage.vue'
import PurchasesPage from '../views/app/PurchasesPage.vue'
import UnitsPage from '../views/app/UnitsPage.vue'
import FormulasPage from '../views/app/FormulasPage.vue'
import ShiftHistoryPage from '../views/app/ShiftHistoryPage.vue'

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior(_, __, savedPosition) {
    if (savedPosition) return savedPosition
    return { top: 0 }
  },
  routes: [
    { path: '/', name: 'landing', component: LandingPage },
    { path: '/how', name: 'how', component: HowItWorksPage },
    { path: '/features', name: 'features', component: FeaturesPage },
    { path: '/pricing', name: 'pricing', component: PricingPage },
    { path: '/contact', name: 'contact', component: ContactPage },
    { path: '/about', name: 'about', component: AboutPage },
    { path: '/login', name: 'login', component: LoginPage },
    { path: '/signup', name: 'signup', component: SignUpPage },
    { path: '/forgot-password', name: 'forgot-password', component: ForgotPasswordPage },
    
    {
      path: '/pos',
      component: AppLayout,
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'dashboard', component: DashboardPage, meta: { role: 'admin' } },
        { path: 'new-order', name: 'new-order', component: NewOrderPage },
        { path: 'shift-history', name: 'shift-history', component: ShiftHistoryPage },
        { path: 'orders', name: 'orders', component: OrdersPage, meta: { role: 'admin' } },
        { path: 'menu', name: 'menu', component: MenuItemsPage, meta: { role: 'admin' } },
        { path: 'reports', name: 'reports', component: ReportsPage, meta: { role: 'admin' } },
        { path: 'staff', name: 'staff', component: StaffPage, meta: { role: 'admin' } },
        { path: 'settings', name: 'settings', component: SettingsPage, meta: { role: 'admin' } },
        { path: 'notifications', name: 'notifications', component: NotificationsPage, meta: { role: 'admin' } },
        { path: 'expenses', name: 'expenses', component: ExpensesPage },
        { path: 'purchases', name: 'purchases', component: PurchasesPage, meta: { role: 'admin' } },
        { path: 'units', name: 'units', component: UnitsPage, meta: { role: 'admin' } },
        { path: 'formulas', name: 'formulas', component: FormulasPage, meta: { role: 'admin' } },
      ]
    }
  ],
})

router.beforeEach((to, _, next) => {
  const { isAuthenticated, currentRole } = useAuth()
  if (to.meta.requiresAuth && !isAuthenticated.value) return next('/login')
  if (to.meta.role === 'admin' && currentRole.value !== 'admin') return next('/pos/new-order')
  if (to.path === '/login' && isAuthenticated.value) return next('/pos')
  next()
})

export default router
