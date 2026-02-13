<script setup>
import { ref, onMounted, onUnmounted, watch } from "vue";
import { useRouter } from "vue-router";
import axios from "@/plugins/axios";
import feather from "feather-icons";

const router = useRouter();
const verificationStatus = ref(null);
const loading = ref(true);
let intervalId = null;

const checkStatus = async () => {
    try {
        const token = sessionStorage.getItem("token");
        if (!token) {
            router.push({ name: "login" });
            return;
        }

        const response = await axios.get("/check-verification-status");
        verificationStatus.value = response.data.data.status;
    } catch (error) {
        console.error("Failed to check status:", error);
        if (error.response?.status === 401) {
            sessionStorage.removeItem("token");
            router.push({ name: "login" });
        }
    } finally {
        loading.value = false;
    }
};

const goToLogin = () => {
    sessionStorage.removeItem("token");
    router.push({ name: "login" });
};

const refreshStatus = () => {
    loading.value = true;
    checkStatus();
};

// Render ulang feather icons setiap kali status berubah
watch([verificationStatus, loading], () => {
    setTimeout(() => {
        feather.replace();
    }, 100);
});

onMounted(() => {
    checkStatus();
    intervalId = setInterval(checkStatus, 10000);
    feather.replace();
});

onUnmounted(() => {
    if (intervalId) {
        clearInterval(intervalId);
    }
});
</script>

<template>
    <div
        class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8"
    >
        <div class="max-w-md w-full space-y-8">
            <!-- Loading State -->
            <div v-if="loading" class="text-center">
                <div
                    class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"
                ></div>
                <p class="mt-4 text-gray-600">Memeriksa status verifikasi...</p>
            </div>

            <!-- PENDING STATE -->
            <div
                v-else-if="verificationStatus === 'pending'"
                class="text-center"
            >
                <div class="flex justify-center mb-6">
                    <div
                        class="w-24 h-24 bg-yellow-100 rounded-full flex items-center justify-center"
                    >
                        <i
                            data-feather="clock"
                            class="w-12 h-12 text-yellow-600"
                        ></i>
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">
                    Menunggu Verifikasi
                </h2>
                <p class="mt-2 text-sm text-gray-600">
                    Akun Anda sedang dalam proses verifikasi
                </p>

                <div
                    class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 mt-6"
                >
                    <div class="text-center space-y-4">
                        <p class="text-gray-700">
                            Terima kasih telah mendaftar! Akun Anda sedang
                            menunggu persetujuan dari administrator.
                        </p>
                        <p class="text-sm text-gray-500">
                            Anda akan menerima notifikasi melalui email setelah
                            akun Anda diverifikasi.
                        </p>

                        <div class="pt-6 space-y-3">
                            <button
                                @click="refreshStatus"
                                class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2"
                            >
                                <i
                                    data-feather="refresh-cw"
                                    class="w-4 h-4"
                                ></i>
                                Periksa Status Sekarang
                            </button>

                            <button
                                @click="goToLogin"
                                class="w-full px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Kembali ke Login
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- APPROVED STATE -->
            <div
                v-else-if="verificationStatus === 'approved'"
                class="text-center"
            >
                <div class="flex justify-center mb-6">
                    <div
                        class="w-24 h-24 bg-green-100 rounded-full flex items-center justify-center"
                    >
                        <i
                            data-feather="check-circle"
                            class="w-12 h-12 text-green-600"
                        ></i>
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">
                    Akun Terverifikasi!
                </h2>
                <p class="mt-2 text-sm text-gray-600">
                    Selamat, akun Anda telah diverifikasi
                </p>

                <div
                    class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 mt-6"
                >
                    <div class="text-center space-y-4">
                        <p class="text-gray-700">
                            Selamat! Akun Anda telah diverifikasi dan siap
                            digunakan.
                        </p>
                        <p class="text-sm text-gray-500">
                            Silakan login untuk mengakses dashboard Anda.
                        </p>

                        <div class="pt-6">
                            <button
                                @click="goToLogin"
                                class="w-full px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center justify-center gap-2"
                            >
                                <i data-feather="log-in" class="w-4 h-4"></i>
                                Login Sekarang
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- REJECTED STATE -->
            <div
                v-else-if="verificationStatus === 'rejected'"
                class="text-center"
            >
                <div class="flex justify-center mb-6">
                    <div
                        class="w-24 h-24 bg-red-100 rounded-full flex items-center justify-center"
                    >
                        <i
                            data-feather="x-circle"
                            class="w-12 h-12 text-red-600"
                        ></i>
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">
                    Registrasi Ditolak
                </h2>
                <p class="mt-2 text-sm text-gray-600">
                    Mohon maaf, registrasi Anda tidak dapat disetujui
                </p>

                <div
                    class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 mt-6"
                >
                    <div class="text-center space-y-4">
                        <p class="text-gray-700">
                            Mohon maaf, administrator tidak dapat menyetujui
                            registrasi Anda saat ini.
                        </p>
                        <p class="text-sm text-gray-500">
                            Untuk informasi lebih lanjut, silakan hubungi
                            administrator sistem.
                        </p>

                        <div class="pt-6">
                            <button
                                @click="goToLogin"
                                class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                            >
                                Kembali ke Login
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- UNKNOWN STATE (fallback) -->
            <div v-else class="text-center">
                <div class="flex justify-center mb-6">
                    <div
                        class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center"
                    >
                        <i
                            data-feather="alert-circle"
                            class="w-12 h-12 text-gray-600"
                        ></i>
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">
                    Status Tidak Diketahui
                </h2>
                <p class="mt-2 text-sm text-gray-600">
                    Terjadi kesalahan saat memeriksa status
                </p>

                <div class="mt-6">
                    <button
                        @click="goToLogin"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700"
                    >
                        Kembali ke Login
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
