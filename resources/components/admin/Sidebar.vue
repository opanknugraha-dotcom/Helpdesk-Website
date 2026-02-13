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
                :to="{ name: 'admin.dashboard' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'admin.dashboard',
                }"
            >
                <i data-feather="home" class="w-5 h-5 mr-3"></i>
                Dashboard
            </RouterLink>

            <!-- Tiket -->
            <RouterLink
                :to="{ name: 'admin.ticket' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'admin.ticket',
                }"
            >
                <i data-feather="tag" class="w-5 h-5 mr-3"></i>
                Tiket
            </RouterLink>

            <!-- Staff -->
            <RouterLink
                :to="{ name: 'admin.staff' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'admin.staff',
                }"
            >
                <i data-feather="users" class="w-5 h-5 mr-3"></i>
                Staff
            </RouterLink>

            <!-- Users -->
            <RouterLink
                :to="{ name: 'admin.users' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'admin.users',
                }"
            >
                <i data-feather="users" class="w-5 h-5 mr-3"></i>
                Users
            </RouterLink>

            <!-- Verval -->
            <RouterLink
                :to="{ name: 'admin.verification' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'admin.verification',
                }"
            >
                <i data-feather="check-circle" class="w-5 h-5 mr-3"></i>
                Verifikasi
            </RouterLink>

            <!-- Notifications -->
            <RouterLink
                :to="{ name: 'admin.notifications' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'admin.notifications',
                }"
            >
                <i data-feather="bell" class="w-5 h-5 mr-3"></i>
                Notifikasi
            </RouterLink>

            <!-- Knowledge Base -->
            <RouterLink
                :to="{ name: 'admin.knowledge.list' }"
                class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-50 hover:border-l-4 hover:border-gray-200"
                :class="{
                    'bg-blue-50 border-l-4 border-blue-600':
                        $route.name === 'admin.knowledge.list',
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
