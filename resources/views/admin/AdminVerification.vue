<script setup>
import { ref, onMounted } from 'vue';
import axios from '@/plugins/axios';
import Swal from 'sweetalert2';
import feather from 'feather-icons';

const pendingUsers = ref([]);
const loading = ref(false);

const fetchPendingUsers = async () => {
    loading.value = true;
    try {
        const res = await axios.get('/verification/pending');
        pendingUsers.value = res.data.data;
    } catch (error) {
        console.error("Gagal mengambil data pendaftar", error);
    } finally {
        loading.value = false;
    }
};

const handleVerify = async (userId, status) => {
    const result = await Swal.fire({
        title: status === 'approved' ? 'Terima user ini?' : 'Tolak user ini?',
        text: status === 'approved' 
            ? 'User akan dapat login ke sistem' 
            : 'User tidak akan dapat mengakses sistem',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: status === 'approved' ? '#3B82F6' : '#EF4444',
        confirmButtonText: 'Ya, ' + (status === 'approved' ? 'Terima' : 'Tolak'),
        cancelButtonText: 'Batal'
    });

    if (result.isConfirmed) {
        try {
            await axios.post(`/verification/${userId}`, { status });
            
            pendingUsers.value = pendingUsers.value.filter(u => u.id !== userId);
            
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: `User berhasil di${status === 'approved' ? 'terima' : 'tolak'}`,
                timer: 1500,
                showConfirmButton: false
            });
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: 'Gagal memproses verifikasi'
            });
        }
    }
};

onMounted(() => {
    fetchPendingUsers();
    feather.replace();
});
</script>

<template>
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Verifikasi Pendaftar Baru</h2>
                <p class="text-sm text-gray-600 mt-1">Setujui atau tolak permintaan pembuatan akun user baru</p>
            </div>
            <span class="bg-blue-100 text-blue-700 text-xs font-bold px-3 py-1 rounded-full">
                {{ pendingUsers.length }} Antrean
            </span>
        </div>
        
        <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 text-gray-600 text-sm uppercase">
                    <tr>
                        <th class="p-4 border-b font-semibold">Nama</th>
                        <th class="p-4 border-b font-semibold">Email</th>
                        <th class="p-4 border-b font-semibold">No. Telepon</th>
                        <th class="p-4 border-b font-semibold">Tanggal Daftar</th>
                        <th class="p-4 border-b font-semibold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="user in pendingUsers" :key="user.id" class="hover:bg-gray-50 transition">
                        <td class="p-4 font-medium text-gray-900">{{ user.name }}</td>
                        <td class="p-4 text-gray-600">{{ user.email }}</td>
                        <td class="p-4 text-gray-600">{{ user.phone_number }}</td>
                        <td class="p-4 text-gray-500 text-sm">
                            {{ new Date(user.created_at).toLocaleDateString('id-ID') }}
                        </td>
                        <td class="p-4 flex justify-center gap-3">
                            <button @click="handleVerify(user.id, 'approved')" 
                                class="bg-blue-600 text-white px-5 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 transition shadow-sm flex items-center gap-2">
                                <i data-feather="check" class="w-4 h-4"></i>
                                Verifikasi
                            </button>
                            <button @click="handleVerify(user.id, 'rejected')" 
                                class="bg-red-50 border border-red-200 text-red-600 px-5 py-2 rounded-lg text-sm font-medium hover:bg-red-100 transition flex items-center gap-2">
                                <i data-feather="x" class="w-4 h-4"></i>
                                Tolak
                            </button>
                        </td>
                    </tr>
                    
                    <tr v-if="loading">
                        <td colspan="5" class="p-10 text-center text-gray-400">Menyinkronkan data...</td>
                    </tr>

                    <tr v-else-if="pendingUsers.length === 0">
                        <td colspan="5" class="p-10 text-center">
                            <i data-feather="inbox" class="w-12 h-12 mx-auto mb-4 text-gray-300"></i>
                            <p class="text-gray-500 italic">Belum ada permintaan akun baru.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>