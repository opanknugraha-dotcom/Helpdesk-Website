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
    <div class="min-h-screen bg-gradient-to-b from-[#163a7a] to-[#2b6cb0] flex flex-col items-center justify-center p-6 font-sans">
        
        <div class="text-center mb-12 text-white">
            <div class="flex justify-center items-center gap-3 mb-1">
                <i data-feather="activity" class="w-10 h-10"></i>
                <h1 class="text-5xl font-bold tracking-tight">TickTrack <span class="font-normal">Helpdesk</span></h1>
            </div>
            <p class="text-blue-100/80 text-lg tracking-wide">Sistem Layanan dan Bantuan Terpadu</p>
        </div>

        <div class="grid md:grid-cols-2 gap-8 max-w-6xl w-full px-4">
            
            <div class="bg-white rounded-[2.5rem] shadow-2xl p-10 flex flex-col transition-transform hover:scale-[1.01]">
                <div class="mb-6">
                    <span class="bg-[#f1f5f9] text-[#64748b] text-[10px] font-extrabold px-4 py-1 rounded-full uppercase tracking-widest">Untuk Pengguna</span>
                </div>
                
                <div class="w-16 h-16 bg-[#7c91ad] rounded-2xl flex items-center justify-center mb-8 shadow-sm">
                    <i data-feather="users" class="w-8 h-8 text-white"></i>
                </div>

                <h2 class="text-3xl font-bold text-[#1e293b] mb-1">Login Pengguna</h2>
                <p class="text-[#94a3b8] text-sm mb-10">Akses layanan bantuan dan dukungan</p>
                
                <div class="space-y-8 mb-12 flex-grow">
                    <div class="flex items-start gap-4">
                        <i data-feather="edit-3" class="w-5 h-5 text-[#64748b] mt-0.5"></i>
                        <div>
                            <h4 class="text-sm font-bold text-[#475569]">Buat Tiket Bantuan</h4>
                            <p class="text-[11px] text-[#94a3b8] leading-tight">Laporkan masalah dan dapatkan solusi cepat</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <i data-feather="monitor" class="w-5 h-5 text-[#64748b] mt-0.5"></i>
                        <div>
                            <h4 class="text-sm font-bold text-[#475569]">Lacak Status Tiket</h4>
                            <p class="text-[11px] text-[#94a3b8] leading-tight">Monitor progress penyelesaian real-time</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <i data-feather="book-open" class="w-5 h-5 text-[#64748b] mt-0.5"></i>
                        <div>
                            <h4 class="text-sm font-bold text-[#475569]">Knowledge Base</h4>
                            <p class="text-[11px] text-[#94a3b8] leading-tight">Akses panduan dan artikel solusi mandiri</p>
                        </div>
                    </div>
                </div>

                <button 
                    @click="goToUserLogin"
                    class="w-full py-4 bg-[#64748b] hover:bg-[#475569] text-white rounded-xl font-bold flex items-center justify-center gap-3 transition-all"
                >
                    Masuk sebagai Pengguna <i data-feather="arrow-right" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="bg-white rounded-[2.5rem] shadow-2xl p-10 flex flex-col border-t-4 border-red-100/20 transition-transform hover:scale-[1.01]">
                <div class="mb-6">
                    <span class="bg-[#fff1f2] text-[#f43f5e] text-[10px] font-extrabold px-4 py-1 rounded-full uppercase tracking-widest">Untuk Admin</span>
                </div>
                
                <div class="w-16 h-16 bg-[#e28a8a] rounded-2xl flex items-center justify-center mb-8 shadow-sm">
                    <i data-feather="settings" class="w-8 h-8 text-white"></i>
                </div>

                <h2 class="text-3xl font-bold text-[#1e293b] mb-1">Login Admin</h2>
                <p class="text-[#94a3b8] text-sm mb-10">Kelola sistem dan layanan TickTrack Helpdesk</p>
                
                <div class="space-y-8 mb-12 flex-grow">
                    <div class="flex items-start gap-4">
                        <i data-feather="clipboard" class="w-5 h-5 text-[#e28a8a] mt-0.5"></i>
                        <div>
                            <h4 class="text-sm font-bold text-[#475569]">Kelola Tiket</h4>
                            <p class="text-[11px] text-[#94a3b8] leading-tight">Assign, prioritas, dan selesaikan tiket</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <i data-feather="bar-chart-2" class="w-5 h-5 text-[#e28a8a] mt-0.5"></i>
                        <div>
                            <h4 class="text-sm font-bold text-[#475569]">Dashboard Analytics</h4>
                            <p class="text-[11px] text-[#94a3b8] leading-tight">Monitor kinerja dan laporan lengkap</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <i data-feather="users" class="w-5 h-5 text-[#e28a8a] mt-0.5"></i>
                        <div>
                            <h4 class="text-sm font-bold text-[#475569]">Manajemen User</h4>
                            <p class="text-[11px] text-[#94a3b8] leading-tight">Atur akses dan hak pengguna sistem</p>
                        </div>
                    </div>
                </div>

                <button 
                    @click="goToAdminLogin"
                    class="w-full py-4 bg-gradient-to-r from-[#e28a8a] to-[#d66d6d] hover:brightness-110 text-white rounded-xl font-bold flex items-center justify-center gap-3 transition-all shadow-lg shadow-red-100"
                >
                    Masuk sebagai Admin <i data-feather="arrow-right" class="w-5 h-5"></i>
                </button>
            </div>

        </div>
    </div>
</template>

<style scoped>
/* Menyesuaikan font agar lebih mirip dengan gambar */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap');

:deep(body) {
    font-family: 'Inter', sans-serif;
}
</style>