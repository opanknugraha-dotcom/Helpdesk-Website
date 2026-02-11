<script setup>
import { useRouter } from 'vue-router'
import feather from 'feather-icons'
import { onMounted } from 'vue'

const router = useRouter()

const goToLogin = () => {
    router.push({ name: 'login', query: { type: 'user' } })
}

onMounted(() => {
    feather.replace()
})
</script>

<template>
    <div class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div class="text-center">
                <div class="flex justify-center mb-6">
                    <div class="w-24 h-24 bg-yellow-100 rounded-full flex items-center justify-center">
                        <i data-feather="clock" class="w-12 h-12 text-yellow-600"></i>
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">Menunggu Verifikasi</h2>
                <p class="mt-2 text-sm text-gray-600">Akun Anda sedang dalam proses verifikasi</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                <div class="text-center space-y-4">
                    <p class="text-gray-700">
                        Terima kasih telah mendaftar! Akun Anda sedang menunggu persetujuan dari administrator.
                    </p>
                    <p class="text-sm text-gray-500">
                        Anda akan menerima notifikasi melalui email setelah akun Anda diverifikasi.
                    </p>
                    
                    <div class="pt-6">
                        <button @click="goToLogin" 
                            class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            Kembali ke Login
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>