<script setup>
import { useAuthStore } from "@/stores/auth";

const authStore = useAuthStore();
const { logout } = authStore;

const handleLogout = async () => {
    await logout();
};
</script>

<template>
    <aside class="w-64 bg-white shadow-lg">
        <div class="p-6 border-b border-gray-100">
            <h1 class="text-2xl font-bold text-blue-600 flex items-center">
                <i data-feather="activity" class="w-8 h-8 mr-2"></i>
                TickTrack
            </h1>
        </div>

        <nav class="mt-6">
            <!-- Dashboard -->
            <RouterLink
                :to="{ name: 'app.dashboard' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'app.dashboard',
                }"
            >
                <i data-feather="home" class="w-5 h-5 mr-3"></i>
                Dashboard
            </RouterLink>

            <!-- Tiket -->
            <RouterLink
                :to="{ name: 'app.ticket.create' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'app.ticket.create',
                }"
            >
                <i data-feather="plus" class="w-5 h-5 mr-3"></i>
                Buat Tiket
            </RouterLink>

            <!-- Notifications -->
            <RouterLink
                :to="{ name: 'app.notifications' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'app.notifications',
                }"
            >
                <i data-feather="bell" class="w-5 h-5 mr-3"></i>
                Notifikasi
            </RouterLink>

            <!-- Knowledge Base -->
            <RouterLink
                :to="{ name: 'app.knowledge.list' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'app.knowledge.list',
                }"
            >
                <i data-feather="book-open" class="w-5 h-5 mr-3"></i>
                Knowledge Base
            </RouterLink>

            <!-- Logout -->
            <a
                @click="handleLogout"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200 mt-6 cursor-pointer"
            >
                <i data-feather="log-out" class="w-5 h-5 mr-3"></i>
                Logout
            </a>
        </nav>
    </aside>
</template>
