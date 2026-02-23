<script setup>
    import { useAuthStore } from "@/stores/auth";
    import { storeToRefs } from "pinia";
    import { computed, onMounted } from "vue";
    import feather from "feather-icons";
    import { useRouter } from "vue-router";

    const authStore = useAuthStore();
    const { user } = storeToRefs(authStore);
    const router = useRouter();

    const avatarUrl = computed(() => {
        if (user.value?.avatar_url) {
            return user.value.avatar_url;
        }
        return (
            "https://ui-avatars.com/api/?name=" +
            encodeURIComponent(user.value?.name || "User") +
            "&background=3B82F6&color=fff"
        );
    });

    const goToProfile = () => {
        const isAdmin = user.value?.role === "admin";
        router.push({ name: isAdmin ? "admin.profile" : "app.profile" });
    };

    onMounted(() => {
        feather.replace();
    });
</script>

<template>
    <header class="bg-white border-b border-gray-200 px-6 py-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <h1 class="text-xl font-semibold text-gray-800">
                    {{ $route.meta.title || "Dashboard" }}
                </h1>
            </div>

            <div class="flex items-center space-x-4">
                <!-- Notification Bell -->
                <NotificationBell />

                <!-- Profile Button -->
                <button
                    @click="goToProfile"
                    class="flex items-center space-x-3 p-2 hover:bg-gray-100 rounded-lg transition-colors cursor-pointer"
                >
                    <img
                        :src="avatarUrl"
                        :alt="user?.name"
                        class="w-8 h-8 rounded-full object-cover border-2 border-gray-200"
                    />
                    <div class="text-left hidden sm:block">
                        <p class="text-sm font-medium text-gray-800">
                            {{ user?.name }}
                        </p>
                        <p class="text-xs text-gray-500">
                            {{ user?.role === "admin" ? "Admin" : "User" }}
                        </p>
                    </div>
                </button>
            </div>
        </div>
    </header>
</template>
