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
    // ======================
    // LANDING PAGE
    // ======================
    {
      path: '/landing',
      name: 'landing',
      component: LandingPage,
      meta: { title: 'Welcome to TickTrack' }
    },

    // ======================
    // APP USER AREA
    // ======================
    {
      path: '/',
      component: App,
      meta: { requiresAuth: true, role: 'user' },
      children: [
        { 
          path: '', 
          name: 'app.dashboard', 
          component: AppDashboard, 
          meta: { requiresAuth: true, role: 'user', title: 'Dashboard' } 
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

    // ======================
    // ADMIN AREA
    // ======================
    {
      path: '/admin',
      component: Admin,
      meta: { requiresAuth: true, role: 'admin' },
      children: [
        { 
          path: 'dashboard', 
          name: 'admin.dashboard', 
          component: Dashboard, 
          meta: { requiresAuth: true, role: 'admin', title: 'Dashboard' } 
        },
        { 
          path: 'profile', 
          name: 'admin.profile', 
          component: AdminProfile, 
          meta: { requiresAuth: true, role: 'admin', title: 'Profile' } 
        },
        { 
          path: 'ticket', 
          name: 'admin.ticket', 
          component: TicketList, 
          meta: { requiresAuth: true, role: 'admin', title: 'Ticket' } 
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
          meta: { requiresAuth: true, role: 'admin', title: 'Knowledge Base' } 
        },
        { 
          path: 'knowledge/create', 
          name: 'admin.knowledge.create', 
          component: KnowledgeForm, 
          meta: { requiresAuth: true, role: 'admin', title: 'Upload Tutor' } 
        },
        { 
          path: 'knowledge/edit/:id', 
          name: 'admin.knowledge.edit', 
          component: KnowledgeForm, 
          meta: { requiresAuth: true, role: 'admin', title: 'Edit Tutor' } 
        },
        
        { 
          path: 'staff', 
          name: 'admin.staff', 
          component: Staff, 
          meta: { requiresAuth: true, role: 'admin', title: 'Staff' } 
        },
        { 
          path: 'user', 
          name: 'admin.user', 
          component: User, 
          meta: { requiresAuth: true, role: 'admin', title: 'User' } 
        },
        { 
          path: 'users', 
          name: 'admin.users', 
          component: UserList, 
          meta: { requiresAuth: true, role: 'admin', title: 'Manajemen Users' } 
        },
        { 
          path: 'verification', 
          name: 'admin.verification', 
          component: AdminVerification, 
          meta: { requiresAuth: true, role: 'admin', title: 'Verifikasi User' } 
        },
        { 
          path: 'notifications', 
          name: 'admin.notifications', 
          component: () => import('@/views/admin/Notifications.vue'),
          meta: { requiresAuth: true, role: 'admin', title: 'Notifikasi' } 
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
      ],
    },
  ],
})

// AUTH GUARD - FIXED VERSION
router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()

  // Allow landing page without auth
  if (to.name === 'landing') return next()
  
  // Allow auth routes (login, register, waiting-verification) without auth
  if (!to.meta.requiresAuth) return next()
  
  // Redirect to landing if no token
  if (!authStore.token) return next({ name: 'landing' })

  try {
    // Load user data jika belum ada
    if (!authStore.user) {
      await authStore.checkAuth()
    }
    
    const role = authStore.user?.role

    // Jika tidak ada role, redirect ke landing
    if (!role) {
      return next({ name: 'landing' })
    }

    // ADMIN trying to access USER routes
    if (to.meta.role === 'user' && role === 'admin') {
      return next({ name: 'admin.dashboard' })
    }

    // USER trying to access ADMIN routes
    if (to.meta.role === 'admin' && role === 'user') {
      return next({ name: 'app.dashboard' })
    }

    // Allow navigation
    next()
    
  } catch (error) {
    console.error('Router guard error:', error)
    sessionStorage.removeItem('token')
    next({ name: 'landing' })
  }
})

export default router