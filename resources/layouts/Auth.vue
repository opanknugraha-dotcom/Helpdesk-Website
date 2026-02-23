<script setup>
import { useRoute } from 'vue-router'
const route = useRoute()

const title = route.meta?.title || 'Autentikasi'
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <RouterView />
    </div>
</template>
 