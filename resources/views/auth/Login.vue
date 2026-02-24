<script setup>
import { useAuthStore } from "@/stores/auth";
import { storeToRefs } from "pinia";
import { ref, computed, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import feather from "feather-icons";
import logo from "@/images/svaraiconsatu.png";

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
    <div
        class="min-h-screen flex items-center justify-center bg-gradient-to-br from-[#213b6d] to-[#3a7bd5] py-8 px-4 font-sans"
    >
        <div class="w-full max-w-4xl">
            <div
                class="bg-white rounded-[2.5rem] shadow-[0_20px_60px_rgba(0,0,0,0.3)] overflow-hidden flex min-h-[550px]"
            >
                <div
                    class="w-5/12 bg-gradient-to-b from-[#213b6d] to-[#4e89da] p-10 flex flex-col justify-between relative"
                >
                    <button
                        @click="goBack"
                        class="flex items-center text-white/80 hover:text-white transition-colors mb-8 group z-10"
                    >
                        <i
                            data-feather="arrow-left"
                            class="w-5 h-5 mr-2 transition-transform group-hover:-translate-x-1"
                        ></i>
                        <span class="font-medium">Kembali</span>
                    </button>

                    <div
                        class="text-center text-white flex-1 flex flex-col justify-center items-center z-10"
                    >
                        <div
                            class="w-20 h-20 bg-white/10 rounded-3xl flex items-center justify-center backdrop-blur-md mb-8 border border-white/20 shadow-lg"
                        >
                            <img
                                :src="logo"
                                alt="Svara Logo"
                                class="w-12 h-12 object-contain"
                            />
                        </div>

                        <h1
                            class="text-4xl font-extrabold mb-4 leading-tight tracking-tight"
                        >
                            Svara<br /><span class="font-light">Helpdesk</span>
                        </h1>
                        <div
                            class="w-12 h-1 bg-blue-300/50 rounded-full mb-4"
                        ></div>
                        <p
                            class="text-blue-100/80 text-sm leading-relaxed max-w-[200px]"
                        >
                            Solusi cerdas untuk manajemen bantuan terpadu.
                        </p>
                    </div>

                    <div v-if="!isAdminLogin" class="text-center z-10 pt-6">
                        <p
                            class="text-white/70 text-xs mb-4 uppercase tracking-widest"
                        >
                            Baru di Sini?
                        </p>
                        <RouterLink
                            :to="{ name: 'register' }"
                            class="block w-full py-3 bg-white text-[#213b6d] rounded-xl hover:bg-blue-50 transition-all font-bold text-sm shadow-lg shadow-black/10"
                        >
                            Buat Akun Baru
                        </RouterLink>
                    </div>

                    <div
                        class="absolute -top-10 -left-10 w-40 h-40 bg-white/5 rounded-full blur-3xl"
                    ></div>
                </div>

                <div class="w-7/12 p-12 flex items-center bg-white">
                    <div class="w-full max-w-sm mx-auto">
                        <div class="mb-10 text-center md:text-left">
                            <h2
                                class="text-3xl font-black text-gray-800 tracking-tight mb-2"
                            >
                                Login {{ isAdminLogin ? "Admin" : "Pengguna" }}
                            </h2>
                            <p class="text-gray-400 text-sm">
                                Silakan masukkan kredensial Anda untuk
                                melanjutkan.
                            </p>
                        </div>

                        <form class="space-y-6" @submit.prevent="handleSubmit">
                            <div class="space-y-2">
                                <label
                                    class="text-xs font-bold text-gray-500 uppercase tracking-wider ml-1"
                                    >Alamat Email</label
                                >
                                <div class="relative">
                                    <div
                                        class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"
                                    >
                                        <i
                                            data-feather="mail"
                                            class="w-5 h-5 text-gray-400"
                                        ></i>
                                    </div>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        required
                                        class="w-full pl-12 pr-4 py-4 bg-gray-50 border border-gray-100 rounded-2xl text-sm transition-all focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white"
                                        placeholder="nama@email.com"
                                    />
                                </div>
                            </div>

                            <div class="space-y-2">
                                <div
                                    class="flex justify-between items-center ml-1"
                                >
                                    <label
                                        class="text-xs font-bold text-gray-500 uppercase tracking-wider"
                                        >Password</label
                                    >
                                    <RouterLink
                                        :to="{ name: 'forgot-password' }"
                                        class="text-[11px] font-bold text-blue-600 ..."
                                    >
                                        Lupa Kata Sandi?
                                    </RouterLink>
                                </div>
                                <div class="relative">
                                    <div
                                        class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"
                                    >
                                        <i
                                            data-feather="lock"
                                            class="w-5 h-5 text-gray-400"
                                        ></i>
                                    </div>
                                    <input
                                        v-model="form.password"
                                        :type="
                                            showPassword ? 'text' : 'password'
                                        "
                                        required
                                        class="w-full pl-12 pr-12 py-4 bg-gray-50 border border-gray-100 rounded-2xl text-sm transition-all focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white"
                                        placeholder="••••••••"
                                    />
                                    <div
                                        class="absolute inset-y-0 right-0 pr-4 flex items-center"
                                    >
                                        <button
                                            type="button"
                                            @click="togglePassword"
                                            class="text-gray-400 hover:text-gray-600 transition-colors focus:outline-none"
                                        >
                                            <!-- ✅ SVG inline agar toggle eye berfungsi tanpa feather.replace() -->
                                            <svg
                                                v-if="!showPassword"
                                                xmlns="http://www.w3.org/2000/svg"
                                                class="w-5 h-5"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            >
                                                <path
                                                    d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                                                />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                            <svg
                                                v-else
                                                xmlns="http://www.w3.org/2000/svg"
                                                class="w-5 h-5"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            >
                                                <path
                                                    d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"
                                                />
                                                <line
                                                    x1="1"
                                                    y1="1"
                                                    x2="23"
                                                    y2="23"
                                                />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center ml-1">
                                <input
                                    type="checkbox"
                                    id="remember"
                                    class="h-4 w-4 text-[#213b6d] focus:ring-[#213b6d] border-gray-300 rounded-lg cursor-pointer"
                                />
                                <label
                                    for="remember"
                                    class="ml-3 text-sm text-gray-600 cursor-pointer font-medium select-none"
                                >
                                    Ingatkan saya
                                </label>
                            </div>

                            <div
                                v-if="error"
                                class="p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-xl flex items-center gap-3"
                            >
                                <i
                                    data-feather="alert-circle"
                                    class="w-5 h-5 flex-shrink-0"
                                ></i>
                                <p class="text-xs font-bold tracking-tight">
                                    {{
                                        typeof error === "string"
                                            ? error
                                            : "Email atau password salah!"
                                    }}
                                </p>
                            </div>

                            <div class="pt-4">
                                <button
                                    type="submit"
                                    :disabled="loading"
                                    class="w-full py-4 px-6 bg-[#213b6d] hover:bg-[#1a2e55] text-white rounded-2xl font-bold transition-all shadow-xl shadow-blue-900/20 disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center gap-3 group"
                                >
                                    <span
                                        v-if="!loading"
                                        class="flex items-center gap-2 tracking-wide"
                                    >
                                        Masuk Sekarang
                                        <i
                                            data-feather="chevron-right"
                                            class="w-5 h-5 group-hover:translate-x-1 transition-transform"
                                        ></i>
                                    </span>
                                    <span
                                        v-else
                                        class="flex items-center gap-2"
                                    >
                                        <svg
                                            class="animate-spin h-5 w-5 text-white"
                                            viewBox="0 0 24 24"
                                        >
                                            <circle
                                                class="opacity-25"
                                                cx="12"
                                                cy="12"
                                                r="10"
                                                stroke="currentColor"
                                                stroke-width="4"
                                                fill="none"
                                            ></circle>
                                            <path
                                                class="opacity-75"
                                                fill="currentColor"
                                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                            ></path>
                                        </svg>
                                        Mengautentikasi...
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap");

.font-sans {
    font-family: "Inter", sans-serif;
}
</style>
