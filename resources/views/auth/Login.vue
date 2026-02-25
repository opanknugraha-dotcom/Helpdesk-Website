<script setup>
import { useAuthStore } from "@/stores/auth";
import { storeToRefs } from "pinia";
import { ref, computed, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import feather from "feather-icons";
import logo from "@/images/svaraiconsatu.png";

const authStore = useAuthStore();
const route     = useRoute();
const router    = useRouter();
const { loading, error } = storeToRefs(authStore);
const { login } = authStore;

const form = ref({
    email: "",
    password: "",
    login_type: "",
});

const showPassword  = ref(false);
const isAdminLogin  = computed(() => route.query.type === "admin");

const setLoginType = () => {
    form.value.login_type = isAdminLogin.value ? "admin" : "user";
};

const handleSubmit = async () => {
    setLoginType();
    await login(form.value);
    if (error.value) form.value.password = "";
};

const togglePassword = () => { showPassword.value = !showPassword.value; };
const goBack         = () => { router.push({ name: "landing" }); };

onMounted(() => {
    setLoginType();
    feather.replace();
});
</script>

<template>
    <div class="login-wrap">
        <div class="login-container">

            <!-- ===== SIDEBAR ===== -->
            <div class="login-sidebar">

                <!-- Back button — selalu di atas -->
                <button @click="goBack" class="back-btn">
                    <i data-feather="arrow-left" class="back-icon"></i>
                    <span>Kembali</span>
                </button>

                <!-- Center content — selalu di tengah -->
                <div class="sidebar-center">
                    <div class="sidebar-logo">
                        <img :src="logo" alt="Svara Logo" class="sidebar-logo-img" />
                    </div>
                    <h1 class="sidebar-title">
                        Svara<br /><span class="sidebar-title--light">Helpdesk</span>
                    </h1>
                    <div class="sidebar-divider"></div>
                    <p class="sidebar-desc">Solusi cerdas untuk manajemen bantuan terpadu.</p>
                </div>

                <!-- Register block — hanya muncul untuk user, mengisi slot bawah -->
                <div v-if="!isAdminLogin" class="sidebar-register">
                    <p class="sidebar-register-label">Baru di Sini?</p>
                    <RouterLink :to="{ name: 'register' }" class="sidebar-register-btn">
                        Buat Akun Baru
                    </RouterLink>
                </div>

                <!-- Placeholder kosong agar flex tetap seimbang saat admin -->
                <div v-else class="sidebar-spacer"></div>

                <div class="sidebar-blob"></div>
            </div>

            <!-- ===== FORM PANEL ===== -->
            <div class="login-form-panel">

                <!-- Mobile: back button -->
                <button @click="goBack" class="mobile-back-btn">
                    <i data-feather="arrow-left" class="back-icon"></i>
                    <span>Kembali</span>
                </button>

                <div class="form-inner">
                    <!-- Header -->
                    <div class="form-header">
                        <div class="mobile-logo-row">
                            <img :src="logo" alt="Logo" class="mobile-logo-img" />
                            <span class="mobile-logo-text">Svara Helpdesk</span>
                        </div>
                        <h2 class="form-title">Login {{ isAdminLogin ? 'Admin' : 'Pengguna' }}</h2>
                        <p class="form-subtitle">Silakan masukkan kredensial Anda untuk melanjutkan.</p>
                    </div>

                    <form @submit.prevent="handleSubmit" class="form-body">

                        <!-- Email -->
                        <div class="field">
                            <label class="field-label">Alamat Email</label>
                            <div class="input-wrap">
                                <i data-feather="mail" class="input-icon"></i>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    required
                                    class="input-field"
                                    placeholder="nama@email.com"
                                />
                            </div>
                        </div>

                        <!-- Password -->
                        <div class="field">
                            <div class="field-label-row">
                                <label class="field-label">Password</label>
                                <RouterLink :to="{ name: 'forgot-password' }" class="forgot-link">
                                    Lupa Kata Sandi?
                                </RouterLink>
                            </div>
                            <div class="input-wrap">
                                <i data-feather="lock" class="input-icon"></i>
                                <input
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    class="input-field input-field--pw"
                                    placeholder="••••••••"
                                />
                                <button type="button" @click="togglePassword" class="toggle-pw">
                                    <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                        <line x1="1" y1="1" x2="23" y2="23"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Remember -->
                        <div class="remember-row">
                            <input type="checkbox" id="remember" class="remember-check" />
                            <label for="remember" class="remember-label">Ingatkan saya</label>
                        </div>

                        <!-- Error -->
                        <div v-if="error" class="error-box">
                            <i data-feather="alert-circle" class="error-icon"></i>
                            <p class="error-text">
                                {{ typeof error === "string" ? error : "Email atau password salah!" }}
                            </p>
                        </div>

                        <!-- Submit -->
                        <button type="submit" :disabled="loading" class="submit-btn">
                            <span v-if="!loading" class="submit-inner">
                                Masuk Sekarang
                                <i data-feather="chevron-right" class="submit-arrow"></i>
                            </span>
                            <span v-else class="submit-inner">
                                <svg class="spinner" viewBox="0 0 24 24">
                                    <circle class="spinner-track" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"/>
                                    <path class="spinner-head" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
                                </svg>
                                Mengautentikasi...
                            </span>
                        </button>

                        <!-- Mobile: register link -->
                        <div v-if="!isAdminLogin" class="mobile-register">
                            <span class="mobile-register-text">Belum punya akun?</span>
                            <RouterLink :to="{ name: 'register' }" class="mobile-register-link">Daftar</RouterLink>
                        </div>

                    </form>
                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap');

* { box-sizing: border-box; -webkit-font-smoothing: antialiased; }

/* ===== Wrapper ===== */
.login-wrap {
    min-height: 100svh;
    background: linear-gradient(135deg, #213b6d 0%, #3a7bd5 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    font-family: 'Inter', sans-serif;
}

/* ===== Container ===== */
.login-container {
    width: 100%;
    max-width: 860px;
    background: white;
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 24px 64px rgba(0, 0, 0, 0.28);
    display: flex;
    min-height: 520px;
}

/* ===== SIDEBAR ===== */
.login-sidebar {
    display: none;
    width: 38%;
    background: linear-gradient(180deg, #213b6d 0%, #4e89da 100%);
    padding: 32px 28px;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
}

@media (min-width: 640px) {
    .login-sidebar { display: flex; }
}

/* Back button */
.back-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    color: rgba(255,255,255,0.8);
    background: none;
    border: none;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    padding: 0;
    transition: color 0.2s;
    font-family: 'Inter', sans-serif;
    position: relative;
    z-index: 2;
    flex-shrink: 0;
}
.back-btn:hover { color: white; }
.back-icon { width: 16px; height: 16px; }

/* Center — selalu di tengah secara vertikal */
.sidebar-center {
    text-align: center;
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    position: relative;
    z-index: 2;

    /* Trick: flex-grow 1 agar mengisi sisa ruang antara back-btn dan register/spacer */
    flex: 1;
    justify-content: center;
}

.sidebar-logo {
    width: 64px;
    height: 64px;
    background: rgba(255,255,255,0.12);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(255,255,255,0.2);
    backdrop-filter: blur(8px);
    margin-bottom: 4px;
}
.sidebar-logo-img { width: 38px; height: 38px; object-fit: contain; }

.sidebar-title {
    font-size: 28px;
    font-weight: 900;
    letter-spacing: -0.02em;
    margin: 0;
    line-height: 1.15;
}
.sidebar-title--light { font-weight: 300; }

.sidebar-divider {
    width: 36px;
    height: 3px;
    background: rgba(147, 197, 253, 0.5);
    border-radius: 99px;
}

.sidebar-desc {
    font-size: 12px;
    color: rgba(219, 234, 254, 0.8);
    line-height: 1.6;
    max-width: 160px;
    margin: 0;
}

/* Register block (user only) */
.sidebar-register {
    position: relative;
    z-index: 2;
    flex-shrink: 0;
}
.sidebar-register-label {
    font-size: 10px;
    color: rgba(255,255,255,0.6);
    text-transform: uppercase;
    letter-spacing: 0.12em;
    text-align: center;
    margin: 0 0 10px;
}
.sidebar-register-btn {
    display: block;
    width: 100%;
    padding: 11px;
    background: white;
    color: #213b6d;
    border-radius: 12px;
    font-weight: 700;
    font-size: 13px;
    text-align: center;
    text-decoration: none;
    transition: background 0.15s;
}
.sidebar-register-btn:hover { background: #eff6ff; }

/*
 * Spacer untuk admin — ukurannya sama tinggi dengan blok register
 * supaya sidebar-center tetap di tengah secara visual.
 */
.sidebar-spacer {
    flex-shrink: 0;
    height: 63px; /* sama dengan tinggi .sidebar-register (label 18px + gap 10px + btn 35px) */
    position: relative;
    z-index: 2;
}

/* Blob dekoratif */
.sidebar-blob {
    position: absolute;
    top: -40px;
    left: -40px;
    width: 160px;
    height: 160px;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
    filter: blur(40px);
}

/* ===== FORM PANEL ===== */
.login-form-panel {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: white;
    padding: 24px 20px;
    overflow-y: auto;
}

@media (min-width: 640px) {
    .login-form-panel {
        padding: 36px 40px;
        justify-content: center;
    }
}

/* Mobile back button */
.mobile-back-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    color: #64748b;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    padding: 0;
    margin-bottom: 20px;
    font-family: 'Inter', sans-serif;
}
.mobile-back-btn:hover { color: #213b6d; }

@media (min-width: 640px) {
    .mobile-back-btn { display: none; }
}

.form-inner {
    width: 100%;
    max-width: 360px;
    margin: 0 auto;
}

/* Mobile logo row */
.mobile-logo-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
}
.mobile-logo-img  { width: 28px; height: 28px; object-fit: contain; }
.mobile-logo-text { font-size: 15px; font-weight: 800; color: #213b6d; }

@media (min-width: 640px) {
    .mobile-logo-row { display: none; }
}

.form-header   { margin-bottom: 24px; }
.form-title    { font-size: clamp(20px, 4vw, 26px); font-weight: 900; color: #0f172a; letter-spacing: -0.02em; margin: 0 0 4px; }
.form-subtitle { font-size: 12px; color: #94a3b8; margin: 0; }

/* ===== Form Body ===== */
.form-body { display: flex; flex-direction: column; gap: 16px; }

.field             { display: flex; flex-direction: column; gap: 6px; }
.field-label       { font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.08em; }
.field-label-row   { display: flex; align-items: center; justify-content: space-between; }
.forgot-link       { font-size: 11px; font-weight: 600; color: #3b82f6; text-decoration: none; }
.forgot-link:hover { color: #1d4ed8; }

.input-wrap { position: relative; }
.input-icon {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    color: #9ca3af;
    pointer-events: none;
}
.input-field {
    width: 100%;
    padding: 12px 13px 12px 40px;
    background: #f8fafc;
    border: 1.5px solid #e8edf3;
    border-radius: 12px;
    font-size: 13.5px;
    color: #0f172a;
    font-family: 'Inter', sans-serif;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.input-field--pw { padding-right: 44px; }
.input-field:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
    background: white;
}

.toggle-pw {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    color: #9ca3af;
    padding: 0;
    display: flex;
    align-items: center;
}
.toggle-pw:hover { color: #475569; }

/* Remember */
.remember-row    { display: flex; align-items: center; gap: 8px; }
.remember-check  { width: 15px; height: 15px; cursor: pointer; accent-color: #213b6d; flex-shrink: 0; }
.remember-label  { font-size: 13px; color: #475569; font-weight: 500; cursor: pointer; user-select: none; }

/* Error */
.error-box {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
    background: #fef2f2;
    border-left: 3px solid #ef4444;
    border-radius: 10px;
}
.error-icon { width: 15px; height: 15px; color: #dc2626; flex-shrink: 0; }
.error-text { font-size: 12px; font-weight: 600; color: #b91c1c; margin: 0; }

/* Submit */
.submit-btn {
    width: 100%;
    padding: 13px 16px;
    background: #213b6d;
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: background 0.15s, box-shadow 0.15s;
    box-shadow: 0 6px 20px rgba(33, 59, 109, 0.25);
    margin-top: 4px;
}
.submit-btn:hover:not(:disabled) { background: #1a2e55; box-shadow: 0 8px 24px rgba(33, 59, 109, 0.35); }
.submit-btn:disabled              { opacity: 0.55; cursor: not-allowed; }

.submit-inner { display: flex; align-items: center; justify-content: center; gap: 8px; }
.submit-arrow { width: 16px; height: 16px; }

/* Spinner */
.spinner       { width: 18px; height: 18px; animation: spin 0.8s linear infinite; }
.spinner-track { opacity: 0.25; }
.spinner-head  { opacity: 0.75; }
@keyframes spin { to { transform: rotate(360deg); } }

/* Mobile register */
.mobile-register {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    font-size: 13px;
    margin-top: 4px;
}
.mobile-register-text { color: #94a3b8; }
.mobile-register-link { color: #213b6d; font-weight: 700; text-decoration: none; }
.mobile-register-link:hover { text-decoration: underline; }

@media (min-width: 640px) {
    .mobile-register { display: none; }
}
</style>