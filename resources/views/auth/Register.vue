<script setup>
import { useAuthStore } from "@/stores/auth";
import { storeToRefs } from "pinia";
import { ref } from "vue";
import { useRouter } from "vue-router";
import feather from "feather-icons";
import { onMounted } from "vue";

const authStore = useAuthStore();
const router = useRouter();
const { loading, error } = storeToRefs(authStore);
const { register } = authStore;

const form = ref({
    name: "",
    email: "",
    phone_number: "",
    password: "",
    password_confirmation: "",
});

const showPassword = ref(false);
const showConfirmPassword = ref(false);

const handleSubmit = async () => {
    await register(form.value);

    // Redirect ke waiting page setelah berhasil register
    if (!error.value) {
        router.push({ name: "waiting-verification" });
    }
};

const togglePassword = () => {
    showPassword.value = !showPassword.value;
    feather.replace();
};

const toggleConfirmPassword = () => {
    showConfirmPassword.value = !showConfirmPassword.value;
    feather.replace();
};

const goBack = () => {
    router.push({ name: "landing" });
};

onMounted(() => {
    feather.replace();
});
</script>

<template>
    <div
        class="min-h-screen flex items-center justify-center bg-gradient-to-br from-[#213b6d] to-[#3a7bd5] py-8 px-4 font-sans"
    >
        <div class="w-full max-w-4xl">
            <div
                class="bg-white rounded-[2.5rem] shadow-[0_20px_60px_rgba(0,0,0,0.3)] overflow-hidden flex min-h-[600px]"
            >
                <!-- LEFT PANEL -->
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
                            <i
                                data-feather="activity"
                                class="w-10 h-10 text-blue-200"
                            ></i>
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

                    <div class="text-center z-10 pt-6">
                        <p
                            class="text-white/70 text-xs mb-4 uppercase tracking-widest"
                        >
                            Sudah Punya Akun?
                        </p>
                        <RouterLink
                            :to="{ name: 'login', query: { type: 'user' } }"
                            class="block w-full py-3 bg-white text-[#213b6d] rounded-xl hover:bg-blue-50 transition-all font-bold text-sm shadow-lg shadow-black/10"
                        >
                            Masuk Sekarang
                        </RouterLink>
                    </div>

                    <div
                        class="absolute -top-10 -left-10 w-40 h-40 bg-white/5 rounded-full blur-3xl"
                    ></div>
                </div>

                <!-- RIGHT PANEL -->
                <div class="w-7/12 p-12 flex items-center bg-white">
                    <div class="w-full max-w-sm mx-auto">
                        <div class="mb-8 text-center md:text-left">
                            <h2
                                class="text-3xl font-black text-gray-800 tracking-tight mb-2"
                            >
                                Buat Akun Baru
                            </h2>
                            <p class="text-gray-400 text-sm">
                                Isi data berikut untuk mendaftarkan radio Anda.
                            </p>
                        </div>

                        <form class="space-y-4" @submit.prevent="handleSubmit">
                            <!-- Name -->
                            <div class="space-y-2">
                                <label
                                    class="text-xs font-bold text-gray-500 uppercase tracking-wider ml-1"
                                    >Nama Radio</label
                                >
                                <div class="relative">
                                    <div
                                        class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"
                                    >
                                        <i
                                            data-feather="radio"
                                            class="w-5 h-5 text-gray-400"
                                        ></i>
                                    </div>
                                    <input
                                        v-model="form.name"
                                        type="text"
                                        id="name"
                                        name="name"
                                        required
                                        class="w-full pl-12 pr-4 py-4 bg-gray-50 border border-gray-100 rounded-2xl text-sm transition-all focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white"
                                        placeholder="Masukan Nama Radio"
                                    />
                                </div>
                                <p
                                    v-if="error?.name"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ error.name.join(", ") }}
                                </p>
                            </div>

                            <!-- Email -->
                            <div class="space-y-2">
                                <label
                                    class="text-xs font-bold text-gray-500 uppercase tracking-wider ml-1"
                                    >Email Address</label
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
                                        id="email"
                                        name="email"
                                        required
                                        class="w-full pl-12 pr-4 py-4 bg-gray-50 border border-gray-100 rounded-2xl text-sm transition-all focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white"
                                        placeholder="nama@email.com"
                                    />
                                </div>
                                <p
                                    v-if="error?.email"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ error.email.join(", ") }}
                                </p>
                            </div>

                            <!-- Phone Number -->
                            <div class="space-y-2">
                                <label
                                    class="text-xs font-bold text-gray-500 uppercase tracking-wider ml-1"
                                    >No Telepon</label
                                >
                                <div class="relative">
                                    <div
                                        class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"
                                    >
                                        <i
                                            data-feather="phone"
                                            class="w-5 h-5 text-gray-400"
                                        ></i>
                                    </div>
                                    <input
                                        v-model="form.phone_number"
                                        type="tel"
                                        id="phone_number"
                                        name="phone_number"
                                        required
                                        class="w-full pl-12 pr-4 py-4 bg-gray-50 border border-gray-100 rounded-2xl text-sm transition-all focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white"
                                        placeholder="Masukan No Telepon"
                                    />
                                </div>
                                <p
                                    v-if="error?.phone_number"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ error.phone_number.join(", ") }}
                                </p>
                            </div>

                            <!-- Password -->
                            <div class="space-y-2">
                                <label
                                    class="text-xs font-bold text-gray-500 uppercase tracking-wider ml-1"
                                    >Password</label
                                >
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
                                        id="password"
                                        name="password"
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
                                            <i
                                                :data-feather="
                                                    showPassword
                                                        ? 'eye-off'
                                                        : 'eye'
                                                "
                                                class="w-5 h-5"
                                            ></i>
                                        </button>
                                    </div>
                                </div>
                                <p
                                    v-if="error?.password"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ error.password.join(", ") }}
                                </p>
                            </div>

                            <!-- Password Confirmation -->
                            <div class="space-y-2">
                                <label
                                    class="text-xs font-bold text-gray-500 uppercase tracking-wider ml-1"
                                    >Konfirmasi Password</label
                                >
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
                                        v-model="form.password_confirmation"
                                        :type="
                                            showConfirmPassword
                                                ? 'text'
                                                : 'password'
                                        "
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        required
                                        class="w-full pl-12 pr-12 py-4 bg-gray-50 border border-gray-100 rounded-2xl text-sm transition-all focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white"
                                        placeholder="Ulangi Password"
                                    />
                                    <div
                                        class="absolute inset-y-0 right-0 pr-4 flex items-center"
                                    >
                                        <button
                                            type="button"
                                            @click="toggleConfirmPassword"
                                            class="text-gray-400 hover:text-gray-600 transition-colors focus:outline-none"
                                        >
                                            <i
                                                :data-feather="
                                                    showConfirmPassword
                                                        ? 'eye-off'
                                                        : 'eye'
                                                "
                                                class="w-5 h-5"
                                            ></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Error Message -->
                            <div
                                v-if="error && typeof error === 'string'"
                                class="p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-xl flex items-center gap-3"
                            >
                                <i
                                    data-feather="alert-circle"
                                    class="w-5 h-5 flex-shrink-0"
                                ></i>
                                <p class="text-xs font-bold tracking-tight">
                                    {{ error }}
                                </p>
                            </div>

                            <!-- Submit Button -->
                            <div class="pt-2">
                                <button
                                    type="submit"
                                    :disabled="loading"
                                    class="w-full py-4 px-6 bg-[#213b6d] hover:bg-[#1a2e55] text-white rounded-2xl font-bold transition-all shadow-xl shadow-blue-900/20 disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center gap-3 group"
                                >
                                    <span
                                        v-if="!loading"
                                        class="flex items-center gap-2 tracking-wide"
                                    >
                                        Daftar Sekarang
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
                                        Mendaftar...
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
