<script setup>
import Sidebar from '@/components/admin/Sidebar.vue'
import Header from '@/components/admin/Header.vue'
</script>

<template>
    <div class="flex h-screen">
        <!-- Sidebar -->
        <Sidebar />

        <!-- Main Content -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto">
            <!-- Header Component -->
            <Header />

            <!-- Content -->
            <div class="p-6 space-y-6">
                <router-view></router-view>
            </div>
        </main>
    </div>
</template>