<script setup>
import { ref } from "vue";
import axios from "@/plugins/axios";
import { useRouter } from "vue-router";
import feather from "feather-icons";
import { onMounted } from "vue";

const router = useRouter();
const step = ref(1);
const loading = ref(false);
const error = ref(null);
const email = ref("");

const handleSubmit = async () => {
    loading.value = true;
    error.value = null;

    try {
        await axios.post("/forgot-password", { email: email.value });
        step.value = 2;
    } catch (err) {
        step.value = 2;
    } finally {
        loading.value = false;
    }
};

const goBack = () => {
    router.push({ name: "login" });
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
                class="bg-white rounded-[2.5rem] shadow-[0_20px_60px_rgba(0,0,0,0.3)] overflow-hidden flex min-h-[500px]"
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
                        <span class="font-medium">Kembali ke Login</span>
                    </button>

                    <div
                        class="text-center text-white flex-1 flex flex-col justify-center items-center z-10"
                    >
                        <div
                            class="w-20 h-20 bg-white/10 rounded-3xl flex items-center justify-center backdrop-blur-md mb-8 border border-white/20 shadow-lg"
                        >
                            <i
                                data-feather="key"
                                class="w-10 h-10 text-blue-200"
                            ></i>
                        </div>
                        <h1
                            class="text-4xl font-extrabold mb-4 leading-tight tracking-tight"
                        >
                            Lupa<br /><span class="font-light"
                                >Kata Sandi?</span
                            >
                        </h1>
                        <div
                            class="w-12 h-1 bg-blue-300/50 rounded-full mb-4"
                        ></div>
                        <p
                            class="text-blue-100/80 text-sm leading-relaxed max-w-[200px]"
                        >
                            Kami akan mengirimkan link reset ke email Anda.
                        </p>
                    </div>

                    <div
                        class="absolute -top-10 -left-10 w-40 h-40 bg-white/5 rounded-full blur-3xl"
                    ></div>
                </div>

                <!-- RIGHT PANEL -->
                <div class="w-7/12 p-12 flex items-center bg-white">
                    <div class="w-full max-w-sm mx-auto">
                        <!-- STEP 1: EMAIL FORM -->
                        <div v-if="step === 1">
                            <div class="mb-10 text-center md:text-left">
                                <h2
                                    class="text-3xl font-black text-gray-800 tracking-tight mb-2"
                                >
                                    Reset Password
                                </h2>
                                <p class="text-gray-400 text-sm">
                                    Masukkan alamat email yang terdaftar pada
                                    akun Anda.
                                </p>
                            </div>

                            <form
                                class="space-y-6"
                                @submit.prevent="handleSubmit"
                            >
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
                                            v-model="email"
                                            type="email"
                                            required
                                            class="w-full pl-12 pr-4 py-4 bg-gray-50 border border-gray-100 rounded-2xl text-sm transition-all focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white"
                                            placeholder="nama@email.com"
                                        />
                                    </div>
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
                                        {{ error }}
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
                                            Kirim Link Reset
                                            <i
                                                data-feather="send"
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
                                            Mengirim...
                                        </span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- STEP 2: SUCCESS MESSAGE -->
                        <div v-if="step === 2" class="text-center">
                            <div
                                class="w-20 h-20 bg-green-100 rounded-3xl flex items-center justify-center mx-auto mb-6"
                            >
                                <i
                                    data-feather="check-circle"
                                    class="w-10 h-10 text-green-500"
                                ></i>
                            </div>
                            <h2 class="text-2xl font-black text-gray-800 mb-3">
                                Cek Email Anda!
                            </h2>
                            <p
                                class="text-gray-500 text-sm leading-relaxed mb-8"
                            >
                                Jika email
                                <strong>{{ email }}</strong> terdaftar di sistem
                                kami, kami telah mengirimkan link reset
                                password. Link berlaku selama
                                <strong>60 menit</strong>.
                            </p>
                            <p class="text-xs text-gray-400 mb-6">
                                Tidak menerima email? Periksa folder spam Anda.
                            </p>
                            <button
                                @click="goBack"
                                class="w-full py-4 px-6 bg-[#213b6d] hover:bg-[#1a2e55] text-white rounded-2xl font-bold transition-all shadow-xl shadow-blue-900/20"
                            >
                                Kembali ke Login
                            </button>
                        </div>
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
