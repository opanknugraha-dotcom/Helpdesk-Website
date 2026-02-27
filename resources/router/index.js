import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

// LAYOUTS
import Admin from '@/layouts/Admin.vue'
import Auth from '@/layouts/Auth.vue'
import App from '@/layouts/App.vue'

// LANDING PAGE
import LandingPage from '@/views/LandingPage.vue'

// AUTH AREA
import Login from '@/views/auth/Login.vue'
import Register from '@/views/auth/Register.vue'
import WaitingVerification from '@/views/auth/WaitingVerification.vue'
import ForgotPassword from '@/views/auth/ForgotPassword.vue'
import ResetPassword from '@/views/auth/ResetPassword.vue'

// ADMIN AREA
import Dashboard from '@/views/admin/Dashboard.vue'
import Staff from '@/views/admin/Staff.vue'
import User from '@/views/admin/User.vue'
import UserList from '@/views/admin/UserList.vue'
import AdminProfile from '@/views/admin/Profile.vue'
import AdminVerification from '@/views/admin/AdminVerification.vue'

import TicketList from '@/views/admin/ticket/TicketList.vue'
import TicketDetail from '@/views/admin/ticket/TicketDetail.vue'

import KnowledgeList from '@/views/admin/pages/KnowledgeList.vue'
import KnowledgeForm from '@/views/admin/pages/KnowledgeForm.vue'

// APP USER AREA
import AppDashboard from '@/views/app/Dashboard.vue'
import AppTicketDetail from '@/views/app/TicketDetail.vue'
import AppTicketCreate from '@/views/app/TicketCreate.vue'
import AppKnowledgeList from '@/views/app/KnowledgeList.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/landing',
      name: 'landing',
      component: LandingPage,
      meta: { title: 'Selamat  Datang di Svara Helpdesk' }
    },

    {
      path: '/',
      component: App,
      meta: { requiresAuth: true, role: 'user' },
      children: [
        { 
          path: 'dashboard',
          name: 'app.dashboard',
          component: AppDashboard
        },
        { 
          path: 'profile', 
          name: 'app.profile', 
          component: AdminProfile, 
          meta: { requiresAuth: true, role: 'user', title: 'Profile' } 
        },
        { 
          path: 'ticket/:code', 
          name: 'app.ticket.detail', 
          component: AppTicketDetail, 
          meta: { requiresAuth: true, role: 'user', title: 'Ticket Detail' } 
        },
        { 
          path: 'ticket/create', 
          name: 'app.ticket.create', 
          component: AppTicketCreate, 
          meta: { requiresAuth: true, role: 'user', title: 'Create Ticket' } 
        },
        { 
          path: 'ticket/list', 
          name: 'app.ticket.list', 
          component: () => import('@/views/app/AppTicketList.vue'),
          meta: { requiresAuth: true, role: 'user', title: 'List Ticket' } 
        },
        { 
          path: 'knowledge', 
          name: 'app.knowledge.list', 
          component: AppKnowledgeList, 
          meta: { requiresAuth: true, role: 'user', title: 'Knowledge Base' } 
        },
        {
          path: 'notifications',
          name: 'app.notifications',
          component: () => import('@/views/app/Notifications.vue'),
          meta: { requiresAuth: true, role: 'user', title: 'Notifikasi' }
        }
      ],
    },

    // ADMIN AREA
    {
      path: '/admin',
      component: Admin,
      meta: { requiresAuth: true, role: 'admin' },
      children: [
        { 
          path: 'dashboard', 
          name: 'admin.dashboard', 
          component: Dashboard, 
          meta: { requiresAuth: true, role: 'admin', title: 'Beranda' } 
        },
        { 
          path: 'profile', 
          name: 'admin.profile', 
          component: AdminProfile, 
          meta: { requiresAuth: true, role: 'admin', title: 'Profil' } 
        },
        { 
          path: 'ticket', 
          name: 'admin.ticket', 
          component: TicketList, 
          meta: { requiresAuth: true, role: 'admin', title: 'Tiket' } 
        },
        { 
          path: 'ticket/:code', 
          name: 'admin.ticket.detail', 
          component: TicketDetail, 
          meta: { requiresAuth: true, role: 'admin', title: 'Ticket Detail' } 
        },
        
        // KNOWLEDGE BASE AREA
        { 
          path: 'knowledge', 
          name: 'admin.knowledge.list', 
          component: KnowledgeList, 
          meta: { requiresAuth: true, role: 'admin', title: 'Panduan & Bantuan' } 
        },
        { 
          path: 'knowledge/create', 
          name: 'admin.knowledge.create', 
          component: KnowledgeForm, 
          meta: { requiresAuth: true, role: 'admin', title: 'Upload Tutorial' } 
        },
        { 
          path: 'knowledge/edit/:id', 
          name: 'admin.knowledge.edit', 
          component: KnowledgeForm, 
          meta: { requiresAuth: true, role: 'admin', title: 'Edit Tutorial' } 
        },
        
        { 
          path: 'staff', 
          name: 'admin.staff', 
          component: Staff, 
          meta: { requiresAuth: true, role: 'admin', title: 'Karyawan' } 
        },
        { 
          path: 'user', 
          name: 'admin.user', 
          component: User, 
          meta: { requiresAuth: true, role: 'admin', title: 'Pengguna' } 
        },
        { 
          path: 'users', 
          name: 'admin.users', 
          component: UserList, 
          meta: { requiresAuth: true, role: 'admin', title: 'Manajemen Pengguna' } 
        },
        { 
          path: 'verification', 
          name: 'admin.verification', 
          component: AdminVerification, 
          meta: { requiresAuth: true, role: 'admin', title: 'Verifikasi Pengguna' } 
        },
        { 
          path: 'notifications', 
          name: 'admin.notifications', 
          component: () => import('@/views/admin/Notifications.vue'),
          meta: { requiresAuth: true, role: 'admin', title: 'Notifikasi' } 
        },
      ],
    },

    // AUTH AREA
    {
      path: '/auth',
      component: Auth,
      children: [
        { 
          path: 'login', 
          name: 'login', 
          component: Login, 
          meta: { title: 'Masuk' } 
        },
        { 
          path: 'register', 
          name: 'register', 
          component: Register, 
          meta: { title: 'Daftar' } 
        },
        { 
          path: 'waiting-verification', 
          name: 'waiting-verification', 
          component: WaitingVerification, 
          meta: { title: 'Menunggu Verifikasi' } 
        },
        {
            path: 'forgot-password',
            name: 'forgot-password',
            component: ForgotPassword,
            meta: { title: 'Lupa Kata Sandi' }
        },
        {
            path: 'reset-password',
            name: 'reset-password',
            component: ResetPassword,
            meta: { title: 'Reset Kata Sandi' }
        },
      ],
    },
  ],
})

router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()

  if (to.name === 'landing') return next()
  
  if (!to.meta.requiresAuth) return next()
  
  if (!authStore.token) return next({ name: 'landing' })

  try {
    if (!authStore.user) {
      await authStore.checkAuth()
    }
    
    const role = authStore.user?.role

    if (!role) {
      return next({ name: 'landing' })
    }

    if (to.meta.role === 'user' && role === 'admin') {
      return next({ name: 'admin.dashboard' })
    }

    if (to.meta.role === 'admin' && role === 'user') {
      return next({ name: 'app.dashboard' })
    }

    next()
    
  } catch (error) {
    console.error('Router guard error:', error)
    sessionStorage.removeItem('token')
    next({ name: 'landing' })
  }
})

export default router