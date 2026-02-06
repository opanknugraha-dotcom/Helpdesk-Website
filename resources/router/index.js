import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

// ======================
// LAYOUTS
// ======================
import Admin from '@/layouts/Admin.vue'
import Auth from '@/layouts/Auth.vue'
import { useAuthStore } from '@/stores/auth'
import Dashboard from '@/views/admin/Dashboard.vue'
import TicketList from '@/views/admin/ticket/TicketList.vue'
import TicketDetail from '@/views/admin/ticket/TicketDetail.vue'
import UserList from '@/views/admin/UserList.vue'
import AdminProfile from '@/views/admin/Profile.vue'
import Login from '@/views/auth/Login.vue'
import { createRouter, createWebHistory } from 'vue-router'
import App from '@/layouts/App.vue'

// ======================
// AUTH AREA
// ======================
import Login from '@/views/admin/auth/Login.vue'
import Register from '@/views/admin/auth/Register.vue'

// ======================
// ADMIN AREA
// ======================
import Dashboard from '@/views/admin/Dashboard.vue'
import Staff from '@/views/admin/Staff.vue'
import User from '@/views/admin/User.vue'
import AdminVerification from '@/views/admin/AdminVerification.vue' // Tambahan Baru

import TicketList from '@/views/admin/ticket/TicketList.vue' 
import TicketDetail from '@/views/admin/ticket/TicketDetail.vue' 

import KnowledgeList from '@/views/admin/pages/KnowledgeList.vue'
import KnowledgeForm from '@/views/admin/pages/KnowledgeForm.vue'

// ======================
// APP USER AREA
// ======================
import AppDashboard from '@/views/admin/app/Dashboard.vue'
import AppTicketDetail from '@/views/admin/app/TicketDetail.vue'
import AppTicketCreate from '@/views/admin/app/TicketCreate.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    // ======================
    // APP USER AREA
    // ======================
    {
      path: '/',
      component: App,
      children: [
        { path: '', name: 'app.dashboard', component: AppDashboard, meta: { requiresAuth: true, title: 'Dashboard' } },
        { path: 'ticket/:code', name: 'app.ticket.detail', component: AppTicketDetail, meta: { requiresAuth: true, title: 'Ticket Detail' } },
        { path: 'ticket/create', name: 'app.ticket.create', component: AppTicketCreate, meta: { requiresAuth: true, title: 'Create Ticket' } },
        {
          path: '',
          name: 'app.dashboard',
          component: AppDashboard,
          meta: {
            requiresAuth: true,
            title: 'Dashboard',
          },
        },
        {
          path: 'profile',
          name: 'app.profile',
          component: AdminProfile,
          meta: {
            requiresAuth: true,
            title: 'Profile',
          },
        },
        {
          path: 'ticket/:code',
          name: 'app.ticket.detail',
          component: AppTicketDetail,
          meta: {
            requiresAuth: true,
            title: 'Ticket Detail',
          },
        },
        {
          path: 'ticket/create',
          name: 'app.ticket.create',
          component: AppTicketCreate,
        },
      ],
    },

    // ======================
    // ADMIN AREA
    // ======================
    {
      path: '/admin',
      component: Admin,
      children: [
        { path: 'dashboard', name: 'admin.dashboard', component: Dashboard, meta: { requiresAuth: true, title: 'Dashboard' } },
        { path: 'ticket', name: 'admin.ticket', component: TicketList, meta: { requiresAuth: true, title: 'Ticket' } },
        { path: 'ticket/:code', name: 'admin.ticket.detail', component: TicketDetail, meta: { requiresAuth: true, title: 'Ticket Detail' } },
        { path: 'knowledge', name: 'admin.knowledge.list', component: KnowledgeList, meta: { requiresAuth: true, title: 'Knowledge Base' } },
        { path: 'knowledge/create', name: 'admin.knowledge.create', component: KnowledgeForm, meta: { requiresAuth: true, title: 'Upload Tutor' } },
        { path: 'knowledge/edit/:id', name: 'admin.knowledge.edit', component: KnowledgeForm, meta: { requiresAuth: true, title: 'Edit Tutor' } },
        { path: 'staff', name: 'admin.staff', component: Staff, meta: { requiresAuth: true, title: 'Staff' } },
        { path: 'user', name: 'admin.user', component: User, meta: { requiresAuth: true, title: 'User' } },
        { path: 'verification', name: 'admin.verification', component: AdminVerification, meta: { requiresAuth: true, title: 'Verifikasi User' } }, // Route Baru
        {
          path: 'dashboard',
          name: 'admin.dashboard',
          component: Dashboard,
          meta: {
            requiresAuth: true,
            title: 'Dashboard',
          },
        },
        {
          path: 'profile',
          name: 'admin.profile',
          component: AdminProfile,
          meta: {
            requiresAuth: true,
            title: 'Profile',
          },
        },
        {
          path: 'ticket',
          name: 'admin.ticket',
          component: TicketList,
          meta: {
            requiresAuth: true,
            title: 'Ticket',
          },
        },
        {
          path: 'ticket/:code',
          name: 'admin.ticket.detail',
          component: TicketDetail,
          meta: {
            requiresAuth: true,
            title: 'Ticket Detail',
          },
        },
        {
          path: 'users',
          name: 'admin.users',
          component: UserList,
          meta: {
            requiresAuth: true,
            title: 'Manajemen Users',
          },
        },
      ],
    },

    // ======================
    // AUTH AREA
    // ======================
    {
      path: '/auth',
      component: Auth,
      children: [
        { path: 'login', name: 'login', component: Login, meta: { title: 'Masuk' } },
        { path: 'register', name: 'register', component: Register, meta: { title: 'Daftar' } },
      ],
    },
  ],
})

// ======================
// AUTH GUARD
// ======================
router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()
  if (to.meta.requiresAuth) {
    if (authStore.token) {
      try {
        if (!authStore.user) await authStore.checkAuth()
        next()
      } catch (error) {
        next({ name: 'login' })
      }
    } else {
      next({ name: 'login' })
    }
  } else {
    next()
  }
})


export default router