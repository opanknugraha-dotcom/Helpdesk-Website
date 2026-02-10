<script setup>
import Header from '@/components/admin/Header.vue'
</script>

<template>
    <div class="flex flex-col h-screen">
        <!-- Header Component -->
        <Header />

        <!-- Content -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto">
            <div class="p-6 space-y-6">
                <router-view></router-view>
            </div>
        </main>
    </div>
</template>