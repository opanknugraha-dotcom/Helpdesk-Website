<script setup>
    import { useAuthStore } from "@/stores/auth";
    import { storeToRefs } from "pinia";

    const authStore = useAuthStore();
    const { user } = storeToRefs(authStore);
</script>

<template>
    <nav class="bg-white shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <router-link to="/dashboard" class="flex items-center">
                        <i
                            data-feather="activity"
                            class="w-8 h-8 text-blue-600"
                        ></i>
                        <span class="ml-2 text-xl font-bold text-blue-600"
                            >Svara Helpdesk</span
                        >
                    </router-link>
                </div>

                <div class="flex items-center space-x-4">
                    <button
                        class="relative p-2 text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-full transition-colors"
                    >
                        <i data-feather="bell" class="w-6 h-6"></i>
                        <span
                            class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full border-2 border-white"
                        ></span>
                    </button>

                    <router-link
                        to="/profile"
                        class="flex items-center bg-gray-50 px-4 py-2 rounded-full hover:bg-blue-50 transition-all group"
                    >
                        <img
                            :src="`https://ui-avatars.com/api/?name=${user?.name}&background=0D8ABC&color=fff`"
                            alt="Profile"
                            class="w-8 h-8 rounded-full shadow-sm"
                        />
                        <span
                            class="ml-2 text-sm font-medium text-gray-700 group-hover:text-blue-600 transition-colors"
                        >
                            {{ user?.name }}
                        </span>
                    </router-link>
                </div>
            </div>
        </div>
    </nav>
</template>

<style scoped>
    a {
        text-decoration: none;
    }
</style>
