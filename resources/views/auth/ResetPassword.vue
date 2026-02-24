<script setup>
import { ref, onMounted, computed } from "vue";
import { useRoute, useRouter } from "vue-router";
import axios from "@/plugins/axios";
import feather from "feather-icons";

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const error = ref(null);
const success = ref(false);
const showPassword = ref(false);
const showConfirm = ref(false);

const form = ref({
    email: route.query.email || "",
    token: route.query.token || "",
    password: "",
    password_confirmation: "",
});

const isValidToken = computed(() => !!form.value.token && !!form.value.email);

const handleSubmit = async () => {
    loading.value = true;
    error.value = null;

    try {
        await axios.post("/reset-password", form.value);
        success.value = true;
    } catch (err) {
        if (err.response?.data?.errors) {
            const errors = err.response.data.errors;
            error.value = Object.values(errors).flat().join(", ");
        } else {
            error.value =
                err.response?.data?.message || "Terjadi kesalahan. Coba lagi.";
        }
    } finally {
        loading.value = false;
    }
};

const goToLogin = () => {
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
                class="bg-white rounded-[2.5rem] shadow-[0_20px_60px_rgba(0,0,0,0.3)] overflow-hidden flex min-h-[550px]"
            >
                <!-- LEFT PANEL -->
                <div
                    class="w-5/12 bg-gradient-to-b from-[#213b6d] to-[#4e89da] p-10 flex flex-col justify-between relative"
                >
                    <div
                        class="text-center text-white flex-1 flex flex-col justify-center items-center z-10"
                    >
                        <div
                            class="w-20 h-20 bg-white/10 rounded-3xl flex items-center justify-center backdrop-blur-md mb-8 border border-white/20 shadow-lg"
                        >
                            <i
                                data-feather="shield"
                                class="w-10 h-10 text-blue-200"
                            ></i>
                        </div>
                        <h1
                            class="text-4xl font-extrabold mb-4 leading-tight tracking-tight"
                        >
                            Buat<br /><span class="font-light"
                                >Password Baru</span
                            >
                        </h1>
                        <div
                            class="w-12 h-1 bg-blue-300/50 rounded-full mb-4"
                        ></div>
                        <p
                            class="text-blue-100/80 text-sm leading-relaxed max-w-[200px]"
                        >
                            Pastikan password baru Anda kuat dan mudah diingat.
                        </p>
                    </div>
                    <div
                        class="absolute -top-10 -left-10 w-40 h-40 bg-white/5 rounded-full blur-3xl"
                    ></div>
                </div>

                <!-- RIGHT PANEL -->
                <div class="w-7/12 p-12 flex items-center bg-white">
                    <div class="w-full max-w-sm mx-auto">
                        <!-- INVALID TOKEN STATE -->
                        <div v-if="!isValidToken" class="text-center">
                            <div
                                class="w-20 h-20 bg-red-100 rounded-3xl flex items-center justify-center mx-auto mb-6"
                            >
                                <i
                                    data-feather="x-circle"
                                    class="w-10 h-10 text-red-500"
                                ></i>
                            </div>
                            <h2 class="text-2xl font-black text-gray-800 mb-3">
                                Link Tidak Valid
                            </h2>
                            <p
                                class="text-gray-500 text-sm leading-relaxed mb-8"
                            >
                                Link reset password tidak valid atau sudah
                                kedaluwarsa. Silakan minta link baru.
                            </p>
                            <RouterLink
                                :to="{ name: 'forgot-password' }"
                                class="block w-full py-4 px-6 bg-[#213b6d] hover:bg-[#1a2e55] text-white rounded-2xl font-bold text-center transition-all shadow-xl shadow-blue-900/20"
                            >
                                Minta Link Baru
                            </RouterLink>
                        </div>

                        <!-- SUCCESS STATE -->
                        <div v-else-if="success" class="text-center">
                            <div
                                class="w-20 h-20 bg-green-100 rounded-3xl flex items-center justify-center mx-auto mb-6"
                            >
                                <i
                                    data-feather="check-circle"
                                    class="w-10 h-10 text-green-500"
                                ></i>
                            </div>
                            <h2 class="text-2xl font-black text-gray-800 mb-3">
                                Password Berhasil Diubah!
                            </h2>
                            <p
                                class="text-gray-500 text-sm leading-relaxed mb-8"
                            >
                                Kata sandi Anda telah berhasil diperbarui.
                                Silakan login menggunakan password baru Anda.
                            </p>
                            <button
                                @click="goToLogin"
                                class="w-full py-4 px-6 bg-[#213b6d] hover:bg-[#1a2e55] text-white rounded-2xl font-bold transition-all shadow-xl shadow-blue-900/20 flex items-center justify-center gap-2"
                            >
                                <i data-feather="log-in" class="w-5 h-5"></i>
                                Login Sekarang
                            </button>
                        </div>

                        <!-- RESET FORM -->
                        <div v-else>
                            <div class="mb-10 text-center md:text-left">
                                <h2
                                    class="text-3xl font-black text-gray-800 tracking-tight mb-2"
                                >
                                    Atur Ulang Password
                                </h2>
                                <p class="text-gray-400 text-sm">
                                    Masukkan password baru Anda di bawah ini.
                                </p>
                            </div>

                            <form
                                class="space-y-5"
                                @submit.prevent="handleSubmit"
                            >
                                <!-- New Password -->
                                <div class="space-y-2">
                                    <label
                                        class="text-xs font-bold text-gray-500 uppercase tracking-wider ml-1"
                                        >Password Baru</label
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
                                                showPassword
                                                    ? 'text'
                                                    : 'password'
                                            "
                                            required
                                            minlength="8"
                                            class="w-full pl-12 pr-12 py-4 bg-gray-50 border border-gray-100 rounded-2xl text-sm transition-all focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white"
                                            placeholder="Minimal 8 karakter"
                                        />
                                        <button
                                            type="button"
                                            @click="
                                                showPassword = !showPassword
                                            "
                                            class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600"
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

                                <!-- Confirm Password -->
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
                                                showConfirm
                                                    ? 'text'
                                                    : 'password'
                                            "
                                            required
                                            class="w-full pl-12 pr-12 py-4 bg-gray-50 border border-gray-100 rounded-2xl text-sm transition-all focus:outline-none focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white"
                                            placeholder="Ulangi password baru"
                                        />
                                        <button
                                            type="button"
                                            @click="showConfirm = !showConfirm"
                                            class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600"
                                        >
                                            <i
                                                :data-feather="
                                                    showConfirm
                                                        ? 'eye-off'
                                                        : 'eye'
                                                "
                                                class="w-5 h-5"
                                            ></i>
                                        </button>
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
                                            Simpan Password Baru
                                            <i
                                                data-feather="check"
                                                class="w-5 h-5"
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
                                            Menyimpan...
                                        </span>
                                    </button>
                                </div>
                            </form>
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
