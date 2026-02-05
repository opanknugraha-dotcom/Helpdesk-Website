import { createRouter, createWebHistory } from 'vue-router'

import Admin from '@/layouts/Admin.vue'
import Auth from '@/layouts/Auth.vue'
import App from '@/layouts/App.vue'

import { useAuthStore } from '@/stores/auth'

// AUTH
import Login from '@/views/auth/Login.vue'
import Register from '@/views/auth/Register.vue'

// ADMIN
import Dashboard from '@/views/admin/Dashboard.vue'
import TicketList from '@/views/admin/ticket/TicketList.vue'
import TicketDetail from '@/views/admin/ticket/TicketDetail.vue'
import KnowledgeList from '@/views/admin/pages/KnowledgeList.vue'
import KnowledgeForm from '@/views/admin/pages/KnowledgeForm.vue'
import Staff from '@/views/admin/Staff.vue'
import User from '@/views/admin/User.vue'

// APP USER
import AppDashboard from '@/views/app/Dashboard.vue'
import AppTicketDetail from '@/views/app/TicketDetail.vue'
import AppTicketCreate from '@/views/app/TicketCreate.vue'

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
        {
          path: '',
          name: 'app.dashboard',
          component: AppDashboard,
          meta: { requiresAuth: true, title: 'Dashboard' },
        },
        {
          path: 'ticket/:code',
          name: 'app.ticket.detail',
          component: AppTicketDetail,
          meta: { requiresAuth: true, title: 'Ticket Detail' },
        },
        {
          path: 'ticket/create',
          name: 'app.ticket.create',
          component: AppTicketCreate,
          meta: { requiresAuth: true, title: 'Create Ticket' },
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

        // dashboard
        {
          path: 'dashboard',
          name: 'admin.dashboard',
          component: Dashboard,
          meta: { requiresAuth: true, title: 'Dashboard' },
        },

        // ticket
        {
          path: 'ticket',
          name: 'admin.ticket',
          component: TicketList,
          meta: { requiresAuth: true, title: 'Ticket' },
        },
        {
          path: 'ticket/:code',
          name: 'admin.ticket.detail',
          component: TicketDetail,
          meta: { requiresAuth: true, title: 'Ticket Detail' },
        },

        // ======================
        // KNOWLEDGE BASE
        // ======================
        {
          path: 'knowledge',
          name: 'admin.knowledge.list',
          component: KnowledgeList,
          meta: { requiresAuth: true, title: 'Knowledge Base' },
        },
        {
          path: 'knowledge/create',
          name: 'admin.knowledge.create',
          component: KnowledgeForm,
          meta: { requiresAuth: true, title: 'Upload Tutor' },
        },
        {
          path: 'knowledge/edit/:id',
          name: 'admin.knowledge.edit',
          component: KnowledgeForm,
          meta: { requiresAuth: true, title: 'Edit Tutor' },
        },

        // staff
        {
          path: 'staff',
          name: 'admin.staff',
          component: Staff,
          meta: { requiresAuth: true, title: 'Staff' },
        },

        // user
        {
          path: 'user',
          name: 'admin.user',
          component: User,
          meta: { requiresAuth: true, title: 'User' },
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
          meta: { title: 'Masuk' },
        },
        {
          path: 'register',
          name: 'register',
          component: Register,
          meta: { title: 'Daftar' },
        },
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
        if (!authStore.user) {
          await authStore.checkAuth()
        }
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