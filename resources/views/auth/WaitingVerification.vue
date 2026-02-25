<script setup>
import { ref, onMounted, onUnmounted, watch, nextTick } from "vue";
import { useRouter } from "vue-router";
import axios from "@/plugins/axios";
import feather from "feather-icons";
import logo from "@/images/svaraiconsatu.png";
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
        verificationStatus.value = response?.data?.data?.status ?? null;
    } catch (error) {
        console.error("Failed to check status:", error);

        if (error.response?.status === 401) {
            sessionStorage.removeItem("token");
            router.push({ name: "login" });
        }
    } finally {
        loading.value = false;
        await nextTick();
        feather.replace();
    }
};

const goToLogin = () => {
    sessionStorage.removeItem("token");
    router.push({ name: "login" });
};

const refreshStatus = async () => {
    loading.value = true;
    await checkStatus();
};

watch([verificationStatus, loading], async () => {
    await nextTick();
    feather.replace();
});

onMounted(async () => {
    await checkStatus();
    intervalId = setInterval(checkStatus, 10000);
    await nextTick();
    feather.replace();
});

onUnmounted(() => {
    if (intervalId) clearInterval(intervalId);
});
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-[#2f4f88] to-[#5b8fd1] px-4">

        <!-- MAIN CARD -->
        <div class="w-full max-w-sm rounded-2xl shadow-2xl overflow-hidden">

            <!-- TOP BLUE -->
            <div class="bg-gradient-to-br from-[#2f4f88] to-[#5b8fd1] text-white text-center px-6 py-6">

                <div class="flex justify-center mb-3">
                    <div class="bg-white/10 p-2 rounded-lg">
                        <img :src="logo" alt="Svara Logo" class="w-10 h-10 object-contain" />
                    </div>
                </div>

                <h1 class="text-xl font-semibold">Svara Helpdesk</h1>
                <p class="text-white/80 text-xs mt-1">Sistem bantuan terpadu</p>
            </div>

            <!-- BOTTOM WHITE -->
            <div class="bg-white text-center px-6 py-6">

                <!-- Heading dinamis -->
                <h2
                    class="text-lg font-semibold mb-2"
                    :class="verificationStatus === 'rejected' ? 'text-red-600' : 'text-gray-800'"
                >
                    {{
                        verificationStatus === 'rejected' ? 'Verifikasi Ditolak'  :
                        verificationStatus === 'approved' ? 'Verifikasi Berhasil' :
                        'Menunggu Verifikasi'
                    }}
                </h2>

                <!-- Subtext dinamis -->
                <p class="text-sm text-gray-500 mb-5">
                    {{
                        verificationStatus === 'rejected' ? 'Maaf, pendaftaran Anda tidak dapat kami setujui saat ini. Silakan hubungi admin.' :
                        verificationStatus === 'approved' ? 'Akun Anda sudah aktif dan siap digunakan.'                                        :
                        'Akun Anda sedang dalam proses verifikasi.'
                    }}
                </p>

                <!-- Konten status -->
                <div class="text-gray-700 text-sm">

                    <!-- LOADING -->
                    <div v-if="loading">
                        <div class="flex justify-center mb-3">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-[#2f4f88]"></div>
                        </div>
                        <p>Memeriksa status...</p>
                    </div>

                    <!-- PENDING -->
                    <div v-else-if="verificationStatus === 'pending'">
                        <button
                            @click="refreshStatus"
                            class="w-full bg-[#2f4f88] hover:bg-[#243d6b] text-white py-2.5 rounded-lg mb-3 transition flex items-center justify-center gap-2 text-sm"
                        >
                            <i data-feather="refresh-cw" class="w-4 h-4"></i>
                            Periksa Status
                        </button>
                        <button
                            @click="goToLogin"
                            class="w-full border border-gray-300 py-2.5 rounded-lg hover:bg-gray-100 transition text-sm"
                        >
                            Kembali ke Login
                        </button>
                    </div>

                    <!-- APPROVED -->
                    <div v-else-if="verificationStatus === 'approved'">
                        <button
                            @click="goToLogin"
                            class="w-full bg-green-600 hover:bg-green-700 text-white py-2.5 rounded-lg transition text-sm"
                        >
                            Login Sekarang
                        </button>
                    </div>

                    <!-- REJECTED -->
                    <div v-else-if="verificationStatus === 'rejected'">
                        <div class="bg-red-50 text-red-700 p-3 rounded-lg mb-4 text-xs">
                            Data pendaftaran Anda telah ditolak oleh sistem.
                        </div>
                        <button
                            @click="goToLogin"
                            class="w-full bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-lg transition text-sm mb-3"
                        >
                            Kembali ke Login
                        </button>
                        <p class="text-[10px] text-gray-400">Hubungi support jika ini adalah kesalahan.</p>
                    </div>

                    <!-- FALLBACK -->
                    <div v-else>
                        <p class="mb-3">Status tidak dikenal atau akun tidak ditemukan.</p>
                        <button
                            @click="goToLogin"
                            class="w-full bg-gray-600 hover:bg-gray-700 text-white py-2.5 rounded-lg text-sm"
                        >
                            Kembali ke Login
                        </button>
                    </div>

                </div>
            </div>
        </div>
    </div>
</template>