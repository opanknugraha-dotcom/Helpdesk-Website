<script setup>
import { useRouter } from "vue-router";
import feather from "feather-icons";
import { onMounted } from "vue";

const router = useRouter();

const goToUserLogin = () => {
    router.push({ name: "login", query: { type: "user" } });
};

const goToAdminLogin = () => {
    router.push({ name: "login", query: { type: "admin" } });
};

onMounted(() => {
    feather.replace();
});
</script>

<template>
    <div
        class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 flex items-center justify-center p-4"
    >
        <div class="max-w-5xl w-full">
            <div class="text-center mb-12">
                <div class="flex justify-center mb-4">
                    <i
                        data-feather="activity"
                        class="w-16 h-16 text-blue-600"
                    ></i>
                </div>
                <h1 class="text-4xl font-bold text-gray-900 mb-2">TickTrack</h1>
                <p class="text-gray-600">Sistem Manajemen Tiket & Helpdesk</p>
            </div>

            <div class="grid md:grid-cols-2 gap-8">
                <!-- User Login Card -->
                <div
                    @click="goToUserLogin"
                    class="bg-white rounded-2xl shadow-lg p-8 cursor-pointer transform transition-all hover:scale-105 hover:shadow-xl border-2 border-transparent hover:border-blue-500"
                >
                    <div class="flex justify-center mb-6">
                        <div
                            class="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center"
                        >
                            <i
                                data-feather="user"
                                class="w-10 h-10 text-blue-600"
                            ></i>
                        </div>
                    </div>
                    <h2
                        class="text-2xl font-bold text-gray-900 text-center mb-3"
                    >
                        Login Sebagai User
                    </h2>
                    <p class="text-gray-600 text-center mb-6">
                        Akses portal user untuk mengelola tiket dan melihat
                        knowledge base
                    </p>
                    <div class="flex justify-center">
                        <button
                            class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-semibold"
                        >
                            Masuk sebagai User
                        </button>
                    </div>
                </div>

                <!-- Admin Login Card -->
                <div
                    @click="goToAdminLogin"
                    class="bg-white rounded-2xl shadow-lg p-8 cursor-pointer transform transition-all hover:scale-105 hover:shadow-xl border-2 border-transparent hover:border-purple-500"
                >
                    <div class="flex justify-center mb-6">
                        <div
                            class="w-20 h-20 bg-purple-100 rounded-full flex items-center justify-center"
                        >
                            <i
                                data-feather="shield"
                                class="w-10 h-10 text-purple-600"
                            ></i>
                        </div>
                    </div>
                    <h2
                        class="text-2xl font-bold text-gray-900 text-center mb-3"
                    >
                        Login Sebagai Admin
                    </h2>
                    <p class="text-gray-600 text-center mb-6">
                        Akses panel admin untuk mengelola sistem dan verifikasi
                        user
                    </p>
                    <div class="flex justify-center">
                        <button
                            class="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors font-semibold"
                        >
                            Masuk sebagai Admin
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
