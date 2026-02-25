<script setup>
import logo from "@/images/svaraiconsatu.png";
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
        class="min-h-screen bg-gradient-to-r from-[#213b6d] via-[#213b6d] to-[#3a7bd5] flex flex-col items-center justify-center p-6 font-sans"
    >
        <div class="text-center mb-10 text-white drop-shadow-lg">
            <div class="flex justify-center items-center gap-3 mb-1">
                <img
                    :src="logo"
                    alt="Logo Svara"
                    class="w-12 h-12 object-contain"
                />
                <h1 class="text-5xl font-extrabold tracking-tight">
                    Svara <span class="font-normal">Helpdesk</span>
                </h1>
            </div>
            <p
                class="text-blue-100/80 text-sm tracking-widest uppercase font-medium"
            >
                Sistem Layanan dan Bantuan Terpadu
            </p>
        </div>

        <div class="grid md:grid-cols-2 gap-8 max-w-5xl w-full px-4">
            <div
                class="bg-white rounded-[3rem] shadow-[0_20px_50px_rgba(0,0,0,0.3)] p-10 flex flex-col transition-transform hover:scale-[1.01]"
            >
                <div class="mb-5">
                    <span
                        class="bg-[#f1f5f9] text-[#64748b] text-[10px] font-bold px-3 py-1 rounded-md uppercase tracking-widest"
                        >Untuk Pengguna</span
                    >
                </div>

                <div
                    class="w-16 h-16 bg-[#7084a3] rounded-2xl flex items-center justify-center mb-8 shadow-lg shadow-[#7084a3]/20"
                >
                    <i data-feather="users" class="w-9 h-9 text-white"></i>
                </div>

                <h2 class="text-3xl font-bold text-black mb-1">
                    Masuk Sebagai Pengguna
                </h2>
                <p class="text-gray-400 text-xs mb-10">
                    Akses layanan bantuan dan dukungan
                </p>

                <div class="space-y-7 mb-12 flex-grow">
                    <div class="flex items-start gap-4">
                        <i
                            data-feather="edit-3"
                            class="w-4 h-4 text-[#7084a3] mt-1"
                        ></i>
                        <div>
                            <h4
                                class="text-[13px] font-bold text-gray-700 leading-tight"
                            >
                                Buat Tiket Bantuan
                            </h4>
                            <p class="text-[10px] text-gray-400 mt-0.5">
                                Laporkan masalah dan dapatkan solusi cepat
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <i
                            data-feather="clipboard"
                            class="w-4 h-4 text-[#7084a3] mt-1"
                        ></i>
                        <div>
                            <h4
                                class="text-[13px] font-bold text-gray-700 leading-tight"
                            >
                                Lacak Status Tiket
                            </h4>
                            <p class="text-[10px] text-gray-400 mt-0.5">
                                Monitor progress penyelesaian real-time
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <i
                            data-feather="book-open"
                            class="w-4 h-4 text-[#7084a3] mt-1"
                        ></i>
                        <div>
                            <h4
                                class="text-[13px] font-bold text-gray-700 leading-tight"
                            >
                                Panduan & Bantuan
                            </h4>
                            <p class="text-[10px] text-gray-400 mt-0.5">
                                Akses panduan dan artikel solusi mandiri
                            </p>
                        </div>
                    </div>
                </div>

                <button
                    @click="goToUserLogin"
                    class="w-full py-4 bg-gradient-to-r from-[#6b81a1] to-[#4e5e75] hover:brightness-110 text-white rounded-xl font-bold flex items-center justify-center gap-2 transition-all text-sm shadow-md"
                >
                    Masuk sebagai Pengguna
                    <i data-feather="arrow-right" class="w-5 h-5"></i>
                </button>
            </div>

            <div
                class="bg-white rounded-[3rem] shadow-[0_20px_50px_rgba(0,0,0,0.3)] p-10 flex flex-col transition-transform hover:scale-[1.01]"
            >
                <div class="mb-5">
                    <span
                        class="bg-[#fff1f2] text-[#f87171] text-[10px] font-bold px-3 py-1 rounded-md uppercase tracking-widest"
                        >Untuk Admin</span
                    >
                </div>

                <div
                    class="w-16 h-16 bg-[#e28a8a] rounded-2xl flex items-center justify-center mb-8 shadow-lg shadow-[#e28a8a]/20"
                >
                    <i data-feather="settings" class="w-9 h-9 text-white"></i>
                </div>

                <h2 class="text-3xl font-bold text-black mb-1">Masuk Sebagai Admin</h2>
                <p class="text-gray-400 text-xs mb-10">
                    Kelola sistem dan layanan Svara Helpdesk
                </p>

                <div class="space-y-7 mb-12 flex-grow">
                    <div class="flex items-start gap-4">
                        <i
                            data-feather="file-text"
                            class="w-4 h-4 text-[#e28a8a] mt-1"
                        ></i>
                        <div>
                            <h4
                                class="text-[13px] font-bold text-gray-700 leading-tight"
                            >
                                Kelola Tiket
                            </h4>
                            <p class="text-[10px] text-gray-400 mt-0.5">
                                Assign, prioritas, dan selesaikan tiket
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <i
                            data-feather="bar-chart-2"
                            class="w-4 h-4 text-[#e28a8a] mt-1"
                        ></i>
                        <div>
                            <h4
                                class="text-[13px] font-bold text-gray-700 leading-tight"
                            >
                                Dashboard Analisis
                            </h4>
                            <p class="text-[10px] text-gray-400 mt-0.5">
                                Monitor kinerja dan laporan lengkap
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <i
                            data-feather="user-check"
                            class="w-4 h-4 text-[#e28a8a] mt-1"
                        ></i>
                        <div>
                            <h4
                                class="text-[13px] font-bold text-gray-700 leading-tight"
                            >
                                Manajemen Pengguna
                            </h4>
                            <p class="text-[10px] text-gray-400 mt-0.5">
                                Atur akses dan hak pengguna sistem
                            </p>
                        </div>
                    </div>
                </div>

                <button
                    @click="goToAdminLogin"
                    class="w-full py-4 bg-gradient-to-r from-[#e59595] to-[#d46d6d] hover:brightness-105 text-white rounded-xl font-bold flex items-center justify-center gap-2 transition-all text-sm shadow-lg shadow-red-100/50"
                >
                    Masuk sebagai Admin
                    <i data-feather="arrow-right" class="w-5 h-5"></i>
                </button>
            </div>
        </div>

    </div>
</template>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap");

.font-sans {
    font-family: "Inter", sans-serif;
}

* {
    box-sizing: border-box;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}
</style>
