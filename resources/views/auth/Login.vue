<script setup>
import { useAuthStore } from "@/stores/auth";
import { storeToRefs } from "pinia";
import { ref, computed, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import feather from "feather-icons";

const authStore = useAuthStore();
const route = useRoute();
const router = useRouter();
const { loading, error } = storeToRefs(authStore);
const { login } = authStore;

const form = ref({
    email: "",
    password: "",
    login_type: "",
});

const showPassword = ref(false);
const isAdminLogin = computed(() => route.query.type === "admin");
const setLoginType = () => {
    form.value.login_type = isAdminLogin.value ? "admin" : "user";
};

const handleSubmit = async () => {
    setLoginType();
    await login(form.value);

    if (error.value) {
        form.value.password = "";
    }
};

const togglePassword = () => {
    showPassword.value = !showPassword.value;
};

const goBack = () => {
    router.push({ name: "landing" });
};

onMounted(() => {
    setLoginType();
    feather.replace();
});
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-gray-100 py-8 px-4">
        <div class="w-full max-w-3xl">
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden flex">
                <!-- Left Panel - Welcome Section -->
                <div class="w-5/12 bg-gradient-to-b from-blue-600 to-cyan-400 p-8 flex flex-col justify-between relative">
                    <button
                        @click="goBack"
                        class="flex items-center text-white/90 hover:text-white transition-colors mb-8"
                    >
                        <i data-feather="arrow-left" class="w-4 h-4 mr-2"></i>
                        Kembali
                    </button>
                    
                    <div class="text-center text-white flex-1 flex flex-col justify-center">
                        <div class="w-16 h-16 mx-auto bg-white/20 rounded-full flex items-center justify-center backdrop-blur-sm mb-6">
                            <i data-feather="headphones" class="w-8 h-8"></i>
                        </div>
                        
                        <h1 class="text-2xl font-bold mb-2 leading-tight">
                            Selamat<br/>Datang di<br/>Svara-<br/>Helpdesk
                        </h1>
                        <p class="text-white/90 text-sm mt-2">
                            Sistem Helpdesk<br/>Modern
                        </p>
                    </div>
                    
                    <div v-if="!isAdminLogin" class="text-center">
                        <p class="text-white/90 text-sm mb-3">
                            Belum punya akun?
                        </p>
                        <RouterLink
                            :to="{ name: 'register' }"
                            class="block w-full py-2 bg-white/20 backdrop-blur-sm text-white rounded-lg hover:bg-white/30 transition-all font-medium border border-white/30 text-sm"
                        >
                            Buat Akun
                        </RouterLink>
                    </div>
                </div>

                <!-- Right Panel - Login Form -->
                <div class="w-7/12 p-8 flex items-center">
                    <div class="w-full max-w-xs mx-auto">
                        <h2 class="text-2xl font-bold text-gray-900 mb-6">Login</h2>
                        
                        <form class="space-y-4" @submit.prevent="handleSubmit">
                            <!-- Email -->
                            <div>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i data-feather="mail" class="w-4 h-4 text-gray-400"></i>
                                    </div>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        id="email"
                                        name="email"
                                        required
                                        class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                        placeholder="Enter Email"
                                    />
                                </div>
                            </div>

                            <!-- Password -->
                            <div>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i data-feather="lock" class="w-4 h-4 text-gray-400"></i>
                                    </div>
                                    <input
                                        v-model="form.password"
                                        :type="showPassword ? 'text' : 'password'"
                                        id="password"
                                        name="password"
                                        required
                                        class="w-full pl-10 pr-10 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                        placeholder="Enter Password"
                                    />
                                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                        <button
                                            type="button"
                                            @click="togglePassword"
                                            class="text-gray-400 hover:text-gray-600 focus:outline-none"
                                        >
                                            <i
                                                :data-feather="showPassword ? 'eye-off' : 'eye'"
                                                class="w-4 h-4"
                                            ></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Remember Me & Forgot Password -->
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center">
                                    <input
                                        type="checkbox"
                                        id="remember"
                                        name="remember"
                                        class="h-3.5 w-3.5 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="remember"
                                        class="ml-2 block text-gray-700"
                                    >
                                        Ingat Saya
                                    </label>
                                </div>
                                <a href="#" class="text-blue-600 hover:text-blue-800">
                                    Forgot Password?
                                </a>
                            </div>

                            <!-- Error Message -->
                            <div
                                v-if="error"
                                class="p-2.5 bg-red-50 border border-red-200 text-red-700 rounded-lg"
                            >
                                <p class="text-xs">
                                    {{
                                        typeof error === "string" ? error : "Terjadi kesalahan"
                                    }}
                                </p>
                            </div>

                            <!-- Submit Button -->
                            <div class="pt-2">
                                <button
                                    type="submit"
                                    :disabled="loading"
                                    class="w-full py-2.5 px-4 bg-gray-900 hover:bg-gray-800 text-white rounded-lg font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed text-sm"
                                >
                                    <span v-if="!loading">Masuk</span>
                                    <span v-else>Loading...</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
