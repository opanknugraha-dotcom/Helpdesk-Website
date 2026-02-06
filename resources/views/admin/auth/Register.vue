<script setup>
import { useAuthStore } from '@/stores/auth';
import { storeToRefs } from 'pinia';
import { ref, onUnmounted } from 'vue';
import { useRouter } from 'vue-router'; // Tambahkan router untuk pindah halaman

const authStore = useAuthStore();
const { loading, error } = storeToRefs(authStore);
const { register } = authStore;
const router = useRouter();

const form = ref({
    name: '',
    email: '',
    phone_number: '',
    password: ''
});

// State untuk Modal & Status Verifikasi
const showWaitingModal = ref(false);
const verificationStatus = ref('waiting'); // waiting, approved, rejected
const showPassword = ref(false);

const handleSubmit = async () => {
    // 1. Jalankan fungsi register dari store
    const response = await register(form.value);

    // Pastikan backend/store mengembalikan data user yang baru dibuat
    // Asumsi: response berisi { data: { id: 123 } }
    if (response && response.data?.id) {
        const userId = response.data.id;
        showWaitingModal.value = true;

        // 2. Dengerin broadcast dari Laravel
        window.Echo.channel(`user-registration.${userId}`)
            .listen('.UserVerifiedEvent', (data) => {
                verificationStatus.value = data.status;

                if (data.status === 'approved') {
                    // Jika sukses, tunggu 2 detik lalu pindah ke login/dashboard
                    setTimeout(() => {
                        showWaitingModal.value = false;
                        router.push({ name: 'login' });
                    }, 2500);
                }
            });
    }
};

// Cleanup listener saat komponen hancur
onUnmounted(() => {
    window.Echo.leaveAllChannels();
});

const togglePassword = () => {
    showPassword.value = !showPassword.value;
};
</script>

<template>
    <form class="space-y-6" @submit.prevent="handleSubmit">
        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">Nama Radio</label>
            <div class="mt-1 relative">
                <input v-model="form.name" type="text" id="name"
                    class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                    placeholder="Masukan Nama" :class="{ 'border-red-500 ring-red-500': error?.name }">
                <p class="mt-1 text-xs text-red-500" v-if="error?.name">{{ error?.name?.join(', ') }}</p>
            </div>
        </div>

        <div>
            <button type="submit" :disabled="loading"
                class="w-full flex justify-center py-2 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50">
                <span>{{ loading ? 'Loading...' : 'Daftar' }}</span>
            </button>
        </div>
    </form>

    <div v-if="showWaitingModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 backdrop-blur-sm">
        <div class="bg-white p-8 rounded-2xl shadow-xl max-w-sm w-full text-center">
            
            <div v-if="verificationStatus === 'waiting'">
                <div class="animate-spin inline-block w-12 h-12 border-4 border-blue-500 border-t-transparent rounded-full mb-4"></div>
                <h3 class="text-lg font-bold text-gray-900">Pendaftaran Terkirim!</h3>
                <p class="text-sm text-gray-500 mt-2">Mohon tunggu, Admin sedang memverifikasi akun Anda secara real-time.</p>
            </div>

            <div v-if="verificationStatus === 'approved'">
                <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-green-600">Akun Diverifikasi!</h3>
                <p class="text-sm text-gray-500 mt-2">Selamat, akun Anda sudah aktif. Mengalihkan ke halaman masuk...</p>
            </div>

            <div v-if="verificationStatus === 'rejected'">
                <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-red-600">Pendaftaran Ditolak</h3>
                <p class="text-sm text-gray-500 mt-2">Maaf, pendaftaran Anda tidak disetujui oleh admin.</p>
                <button @click="showWaitingModal = false" class="mt-4 text-blue-600 font-medium underline">Kembali</button>
            </div>

        </div>
    </div>
</template>