<script setup>
import { useRoute } from "vue-router";
import { useAuthStore } from "@/stores/auth";
import logo from '@/images/svaraiconsatu.png'

const route = useRoute();

const authStore = useAuthStore();
const { logout } = authStore;

const menus = [
  { label: "Beranda", to: { name: "app.dashboard" }, icon: "home" },
  { label: "Bantuan & Panduan", to: { name: "app.knowledge.list" }, icon: "book-open" },
  { label: "Tiket Saya", to: { name: "app.tickets" }, icon: "file-text" },
  { label: "Buat Ticket", to: { name: "app.ticket.create" }, icon: "plus-square" },
];

const isActive = (menu) => route.name === menu.to.name;

const handleLogout = async () => {
  await logout();
};
</script>

<template>
  <aside class="sidebar-wrap w-64 min-h-screen text-white flex flex-col">
        <div class="p-6 border-b border-white/10">
            <h1 class="text-3xl font-bold text-white flex items-center">
                <img :src="logo" class="w-12 h-12 mr-3 object-contain" />
                Svara Helpdesk
            </h1>
        </div>

    <!-- MENU -->
    <nav class="flex-1 pt-3">
      <RouterLink
        v-for="menu in menus"
        :key="menu.label"
        :to="menu.to"
        class="flex items-center gap-3 px-6 py-3.5 text-white/90 font-medium
               hover:bg-white/10 transition text-sm border-l-4 border-transparent"
        :class="isActive(menu)
          ? 'bg-white/20 border-l-4 !border-white font-semibold text-white'
          : ''"
      >
        <i :data-feather="menu.icon" class="w-5 h-5 flex-shrink-0"></i>
        <span>{{ menu.label }}</span>
      </RouterLink>
    </nav>

    <!-- LOGOUT -->
    <div class="pb-6 border-t border-white/10 pt-2">
      <button
        type="button"
        @click="handleLogout"
        class="w-full flex items-center gap-3 px-6 py-3.5 text-white/80 font-medium
               hover:bg-white/10 transition text-sm border-l-4 border-transparent"
      >
        <i data-feather="log-out" class="w-5 h-5 flex-shrink-0"></i>
        <span>Logout</span>
      </button>
    </div>
  </aside>
</template>

<style scoped>
.sidebar-wrap {
  width: 16rem;
  min-height: 100vh;
  background: linear-gradient(180deg, #0A1F5C 0%, #0D2F8A 40%, #1A4DB8 75%, #2E6DD4 100%);
  box-shadow: 2px 0 16px rgba(0, 0, 0, 0.25);
}
</style>