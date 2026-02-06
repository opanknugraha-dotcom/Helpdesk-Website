<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

const pendingUsers = ref([]);
const loading = ref(false);

// 1. Ambil data user pending (Email & Password/Info lainnya)
const fetchPendingUsers = async () => {
    loading.value = true;
    try {
        const res = await axios.get('/api/admin/pending-users');
        pendingUsers.value = res.data;
    } catch (error) {
        console.error("Gagal mengambil data pendaftar", error);
    } finally {
        loading.value = false;
    }
};

// 2. Kirim aksi verifikasi
const handleVerify = async (userId, status) => {
    const confirmText = status === 'approved' ? 'Terima user ini?' : 'Tolak user ini?';
    if (!confirm(confirmText)) return;

    try {
        await axios.post(`/api/admin/verify/${userId}`, { status });
        
        // Hapus dari list di layar admin
        pendingUsers.value = pendingUsers.value.filter(u => u.id !== userId);
    } catch (error) {
        alert("Gagal memproses verifikasi");
    }
};

onMounted(() => {
    fetchPendingUsers();

    // 3. LISTEN: User baru daftar langsung muncul di sini
    window.Echo.channel('admin-notifications')
        .listen('.UserRegisteredEvent', (e) => {
            pendingUsers.value.unshift(e.user);
        });
});

onUnmounted(() => {
    window.Echo.leaveChannel('admin-notifications');
});
</script>

<template>
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Verifikasi Pendaftar Baru</h2>
            <span class="bg-blue-100 text-blue-700 text-xs font-bold px-3 py-1 rounded-full">
                {{ pendingUsers.length }} Antrean
            </span>
        </div>
        
        <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 text-gray-600 text-sm uppercase">
                    <tr>
                        <th class="p-4 border-b font-semibold">Email Pengguna</th>
                        <th class="p-4 border-b font-semibold">Password (Hashed/Hidden)</th>
                        <th class="p-4 border-b font-semibold text-center">Aksi Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="user in pendingUsers" :key="user.id" class="hover:bg-gray-50 transition">
                        <td class="p-4 font-medium text-gray-900">{{ user.email }}</td>
                        
                        <td class="p-4 text-gray-400 font-mono text-xs">
                            ******** (Terproteksi)
                        </td>

                        <td class="p-4 flex justify-center gap-3">
                            <button @click="handleVerify(user.id, 'approved')" 
                                class="bg-blue-600 text-white px-5 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 transition shadow-sm">
                                Verifikasi
                            </button>
                            <button @click="handleVerify(user.id, 'rejected')" 
                                class="bg-red-50 border border-red-200 text-red-600 px-5 py-2 rounded-lg text-sm font-medium hover:bg-red-100 transition">
                                Tolak
                            </button>
                        </td>
                    </tr>
                    
                    <tr v-if="loading">
                        <td colspan="3" class="p-10 text-center text-gray-400">Menyinkronkan data...</td>
                    </tr>

                    <tr v-else-if="pendingUsers.length === 0">
                        <td colspan="3" class="p-10 text-center text-gray-500 italic">
                            Belum ada permintaan akun baru.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>