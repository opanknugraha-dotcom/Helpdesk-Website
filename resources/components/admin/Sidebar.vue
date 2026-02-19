<script setup>
    import logo from "@/images/svaraiconsatu.png";
    import { useAuthStore } from "@/stores/auth";

    const authStore = useAuthStore();
    const { logout } = authStore;

    const handleLogout = async () => {
        await logout();
    };
</script>

<template>
    <aside class="sidebar-wrap">
        <div class="p-6 border-b border-white/10">
            <h1 class="text-3xl font-bold text-white flex items-center">
                <img :src="logo" class="w-12 h-12 mr-3 object-contain" />
                Svara Helpdesk
            </h1>
        </div>

        <nav class="mt-6">
            <!-- Dashboard -->
            <RouterLink
                :to="{ name: 'admin.dashboard' }"
                class="flex items-center px-6 py-3 text-blue-100 hover:bg-white/10 hover:border-l-4 hover:border-white/40"
                :class="{
                    'bg-white/20 border-l-4 border-white':
                        $route.name === 'admin.dashboard',
                }"
            >
                <i data-feather="home" class="w-5 h-5 mr-3"></i>
                Beranda
            </RouterLink>

            <!-- Tiket -->
            <RouterLink
                :to="{ name: 'admin.ticket' }"
                class="flex items-center px-6 py-3 text-blue-100 hover:bg-white/10 hover:border-l-4 hover:border-white/40"
                :class="{
                    'bg-white/20 border-l-4 border-white':
                        $route.name === 'admin.ticket',
                }"
            >
                <i data-feather="tag" class="w-5 h-5 mr-3"></i>
                Tiket
            </RouterLink>

            <!-- Staff -->
            <RouterLink
                :to="{ name: 'admin.staff' }"
                class="flex items-center px-6 py-3 text-blue-100 hover:bg-white/10 hover:border-l-4 hover:border-white/40"
                :class="{
                    'bg-white/20 border-l-4 border-white':
                        $route.name === 'admin.staff',
                }"
            >
                <i data-feather="users" class="w-5 h-5 mr-3"></i>
                Staf
            </RouterLink>

            <!-- Users -->
            <RouterLink
                :to="{ name: 'admin.users' }"
                class="flex items-center px-6 py-3 text-blue-100 hover:bg-white/10 hover:border-l-4 hover:border-white/40"
                :class="{
                    'bg-white/20 border-l-4 border-white':
                        $route.name === 'admin.users',
                }"
            >
                <i data-feather="users" class="w-5 h-5 mr-3"></i>
                Pengguna
            </RouterLink>

            <!-- Verval -->
            <RouterLink
                :to="{ name: 'admin.verification' }"
                class="flex items-center px-6 py-3 text-blue-100 hover:bg-white/10 hover:border-l-4 hover:border-white/40"
                :class="{
                    'bg-white/20 border-l-4 border-white':
                        $route.name === 'admin.verification',
                }"
            >
                <i data-feather="check-circle" class="w-5 h-5 mr-3"></i>
                Verifikasi
            </RouterLink>

            <!-- Notifications -->
            <RouterLink
                :to="{ name: 'admin.notifications' }"
                class="flex items-center px-6 py-3 text-blue-100 hover:bg-white/10 hover:border-l-4 hover:border-white/40"
                :class="{
                    'bg-white/20 border-l-4 border-white':
                        $route.name === 'admin.notifications',
                }"
            >
                <i data-feather="bell" class="w-5 h-5 mr-3"></i>
                Notifikasi
            </RouterLink>

            <!-- Knowledge Base -->
            <RouterLink
                :to="{ name: 'admin.knowledge.list' }"
                class="flex items-center px-6 py-3 text-blue-100 hover:bg-white/10 hover:border-l-4 hover:border-white/40"
                :class="{
                    'bg-white/20 border-l-4 border-white':
                        $route.name === 'admin.knowledge.list',
                }"
            >
                <i data-feather="book-open" class="w-5 h-5 mr-3"></i>
                Bantuan & Panduan
            </RouterLink>

            <!-- Logout -->
            <a
                @click="handleLogout"
                class="flex items-center px-6 py-3 text-blue-100 hover:bg-white/10 hover:border-l-4 hover:border-white/40 mt-6 cursor-pointer"
            >
                <i data-feather="log-out" class="w-5 h-5 mr-3"></i>
                Keluar
            </a>
        </nav>
    </aside>
</template>

<style scoped>
.sidebar-wrap {
    width: 16rem;
    min-height: 100vh;
    background: linear-gradient(180deg, #1e3a5f 0%, #1a4f8c 50%, #2475d0 100%);
    box-shadow: 2px 0 12px rgba(0, 0, 0, 0.2);
}
</style>