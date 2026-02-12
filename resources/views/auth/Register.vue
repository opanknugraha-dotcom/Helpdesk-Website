<script setup>
import { useAuthStore } from '@/stores/auth';
import { storeToRefs } from 'pinia';
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import feather from 'feather-icons';

const authStore = useAuthStore();
const router = useRouter();
const { loading, error } = storeToRefs(authStore);

const form = ref({
    name: '',
    email: '',
    phone_number: '',
    password: '',
    password_confirmation: ''
})

const showPassword = ref(false)

const handleSubmit = async () => {
    try {
        console.log('Submitting registration:', form.value)
        await authStore.register(form.value)
        
        // Jika tidak ada error, redirect ke waiting verification
        if (!error.value) {
            console.log('Registration successful, redirecting...')
            router.push({ name: 'waiting-verification' })
        } else {
            console.error('Registration error:', error.value)
        }
    } catch (err) {
        console.error('Registration failed:', err)
    }
}

const togglePassword = () => {
    showPassword.value = !showPassword.value
}

onMounted(() => {
    feather.replace()
})
</script>

<template>
    <div>
        <form class="space-y-6" @submit.prevent="handleSubmit">
            <!-- Name -->
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Nama Radio</label>
                <div class="mt-1 relative">
                    <input v-model="form.name" type="text" id="name" name="name" required
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        placeholder="Masukan Nama" :class="{ 'border-red-500 ring-red-500': error?.name }">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                        <i data-feather="user" class="w-4 h-4 text-gray-400"></i>
                    </div>

                    <p class="mt-1 text-xs text-red-500" v-if="error?.name">
                        {{ Array.isArray(error.name) ? error.name.join(', ') : error.name }}
                    </p>
                </div>
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <div class="mt-1 relative">
                    <input v-model="form.email" type="email" id="email" name="email" required
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        placeholder="Masukan Email" :class="{ 'border-red-500 ring-red-500': error?.email }">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                        <i data-feather="mail" class="w-4 h-4 text-gray-400"></i>
                    </div>

                    <p class="mt-1 text-xs text-red-500" v-if="error?.email">
                        {{ Array.isArray(error.email) ? error.email.join(', ') : error.email }}
                    </p>
                </div>
            </div>

            <!-- Phone Number -->
            <div>
                <label for="phone_number" class="block text-sm font-medium text-gray-700">No Telepon</label>
                <div class="mt-1 relative">
                    <input v-model="form.phone_number" type="tel" id="phone_number" name="phone_number" required
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        placeholder="Masukan No Telepon" :class="{ 'border-red-500 ring-red-500': error?.phone_number }">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                        <i data-feather="phone" class="w-4 h-4 text-gray-400"></i>
                    </div>

                    <p class="mt-1 text-xs text-red-500" v-if="error?.phone_number">
                        {{ Array.isArray(error.phone_number) ? error.phone_number.join(', ') : error.phone_number }}
                    </p>
                </div>
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <div class="mt-1 relative">
                    <input v-model="form.password" :type="showPassword ? 'text' : 'password'" id="password" name="password" required
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        placeholder="Masukan Password" :class="{ 'border-red-500 ring-red-500': error?.password }">
                    <button type="button" @click="togglePassword" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                        <i :data-feather="showPassword ? 'eye-off' : 'eye'" class="w-4 h-4 text-gray-400"></i>
                    </button>

                    <p class="mt-1 text-xs text-red-500" v-if="error?.password">
                        {{ Array.isArray(error.password) ? error.password.join(', ') : error.password }}
                    </p>
                </div>
            </div>

            <!-- Password Confirmation -->
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Konfirmasi Password</label>
                <div class="mt-1 relative">
                    <input v-model="form.password_confirmation" :type="showPassword ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" required
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        placeholder="Ulangi Password" :class="{ 'border-red-500 ring-red-500': error?.password_confirmation }">

                    <p class="mt-1 text-xs text-red-500" v-if="error?.password_confirmation">
                        {{ Array.isArray(error.password_confirmation) ? error.password_confirmation.join(', ') : error.password_confirmation }}
                    </p>
                </div>
            </div>

            <!-- Error Message -->
            <div v-if="error && typeof error === 'string'" class="p-3 bg-red-100 border border-red-400 text-red-700 rounded">
                <p class="text-sm">{{ error }}</p>
            </div>

            <!-- Submit Button -->
            <div>
                <button type="submit" :disabled="loading"
                    class="w-full flex justify-center py-2 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed">
                    <span v-if="!loading">Daftar</span>
                    <span v-else>Loading...</span>
                </button>
            </div>
        </form>

        <!-- Divider -->
        <div class="mt-6">
            <div class="relative">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-200"></div>
                </div>
                <div class="relative flex justify-center text-sm">
                    <span class="px-2 bg-white text-gray-500">Atau</span>
                </div>
            </div>
        </div>

        <!-- Login Link -->
        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Sudah punya akun?
                <RouterLink :to="{ name: 'login' }" class="font-medium text-blue-600 hover:text-blue-800">Masuk sekarang</RouterLink>
            </p>
        </div>
    </div>
</template>