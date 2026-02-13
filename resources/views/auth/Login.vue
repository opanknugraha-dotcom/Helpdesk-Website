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
    <div>
        <button
            @click="goBack"
            class="mb-4 flex items-center text-gray-600 hover:text-blue-600 transition-colors"
        >
            <i data-feather="arrow-left" class="w-4 h-4 mr-2"></i>
            Kembali
        </button>

        <form class="space-y-6" @submit.prevent="handleSubmit">
            <!-- Email -->
            <div>
                <label
                    for="email"
                    class="block text-sm font-medium text-gray-700"
                    >Email</label
                >
                <div class="mt-1 relative">
                    <input
                        v-model="form.email"
                        type="email"
                        id="email"
                        name="email"
                        required
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        placeholder="Masukan Email"
                    />
                    <div
                        class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none"
                    >
                        <i
                            data-feather="mail"
                            class="w-4 h-4 text-gray-400"
                        ></i>
                    </div>
                </div>
            </div>

            <!-- Password -->
            <div>
                <label
                    for="password"
                    class="block text-sm font-medium text-gray-700"
                    >Password</label
                >
                <div class="mt-1 relative">
                    <input
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        id="password"
                        name="password"
                        required
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        placeholder="Masukan Password"
                    />
                    <div
                        class="absolute inset-y-0 right-0 pr-3 flex items-center"
                    >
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
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input
                        type="checkbox"
                        id="remember"
                        name="remember"
                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                    />
                    <label
                        for="remember"
                        class="ml-2 block text-sm text-gray-700"
                        >Ingat saya</label
                    >
                </div>
                <a href="#" class="text-sm text-blue-600 hover:text-blue-800"
                    >Lupa Password?</a
                >
            </div>

            <!-- Error Message -->
            <div
                v-if="error"
                class="p-3 bg-red-100 border border-red-400 text-red-700 rounded"
            >
                <p class="text-sm">
                    {{
                        typeof error === "string" ? error : "Terjadi kesalahan"
                    }}
                </p>
            </div>

            <!-- Submit Button -->
            <div>
                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full flex justify-center py-2 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <span v-if="!loading">Masuk</span>
                    <span v-else>Loading...</span>
                </button>
            </div>
        </form>

        <!-- Divider -->
        <div v-if="!isAdminLogin" class="mt-6">
            <div class="relative">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-200"></div>
                </div>
                <div class="relative flex justify-center text-sm">
                    <span class="px-2 bg-white text-gray-500">Atau</span>
                </div>
            </div>
        </div>

        <!-- Register Link -->
        <div v-if="!isAdminLogin" class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Belum Punya akun?
                <RouterLink
                    :to="{ name: 'register' }"
                    class="font-medium text-blue-600 hover:text-blue-800"
                    >Daftar sekarang</RouterLink
                >
            </p>
        </div>
    </div>
</template>
