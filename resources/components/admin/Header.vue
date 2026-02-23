<script setup>
import { useAuthStore } from '@/stores/auth'
import { storeToRefs } from 'pinia'
import { computed, onMounted } from 'vue'
import feather from 'feather-icons'
import { useRouter } from 'vue-router'

const authStore = useAuthStore()
const { user } = storeToRefs(authStore)
const router = useRouter()

const avatarUrl = computed(() => {
    if (user.value?.avatar_url) {
        return user.value.avatar_url
    }
    return 'https://ui-avatars.com/api/?name=' + encodeURIComponent(user.value?.name || 'User') + '&background=3B82F6&color=fff'
})

const goToProfile = () => {
    const isAdmin = user.value?.role === 'admin'
    router.push({ name: isAdmin ? 'admin.profile' : 'app.profile' })
}

onMounted(() => {
    feather.replace()
})
</script>

<template>
    <header class="bg-white px-6 py-3">
  <div class="flex items-center justify-between">
    <div class="flex items-center space-x-4">
      <h1 class="text-lg font-semibold text-gray-900">
        {{ $route.meta.title || 'Dashboard' }}
      </h1>
    </div>

    <div class="flex items-center space-x-4">
      <!-- Bell -->
      <button class="relative p-2 text-gray-600 rounded-full">
        <i data-feather="bell" class="w-5 h-5"></i>
        <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
      </button>

      <!-- Profile -->
      <button
        @click="goToProfile"
        class="flex items-center space-x-2 bg-gray-100 rounded-full px-3 py-2"
      >
        <img
          :src="avatarUrl"
          :alt="user?.name"
          class="w-8 h-8 rounded-full"
        />
        <span class="text-sm font-medium text-gray-800">
          {{ user?.name }}
        </span>
        <i data-feather="chevron-down" class="w-4 h-4 text-gray-500"></i>
      </button>
    </div>
  </div>

  <!-- 🔹 Garis tidak full -->
  <div class="border-b border-gray-200 mt-3"></div>
</header>

</template>