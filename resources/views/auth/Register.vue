<script setup>
import { useAuthStore } from "@/stores/auth";
import { storeToRefs } from "pinia";
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import logo from "@/images/svaraiconsatu.png";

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
    if (!error.value) {
        router.push({ name: "waiting-verification" });
    }
};

const goBack = () => {
    router.push({ name: "landing" });
};

onMounted(() => {
    // feather handled via inline SVG for toggles
});
</script>

<template>
    <div class="reg-wrap">
        <div class="reg-container">

            <!-- ===== SIDEBAR (hidden on mobile) ===== -->
            <div class="reg-sidebar">
                <button @click="goBack" class="back-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    <span>Kembali</span>
                </button>

                <div class="sidebar-center">
                    <div class="sidebar-logo">
                        <img :src="logo" alt="Svara Logo" class="sidebar-logo-img" />
                    </div>
                    <h1 class="sidebar-title">Svara<br /><span class="sidebar-title--light">Helpdesk</span></h1>
                    <div class="sidebar-divider"></div>
                    <p class="sidebar-desc">Solusi cerdas untuk manajemen bantuan terpadu.</p>
                </div>

                <div class="sidebar-login">
                    <p class="sidebar-login-label">Sudah Punya Akun?</p>
                    <RouterLink :to="{ name: 'login', query: { type: 'user' } }" class="sidebar-login-btn">
                        Masuk Sekarang
                    </RouterLink>
                </div>

                <div class="sidebar-blob"></div>
            </div>

            <!-- ===== FORM PANEL ===== -->
            <div class="reg-form-panel">

                <!-- Mobile: back button -->
                <button @click="goBack" class="mobile-back-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    <span>Kembali</span>
                </button>

                <div class="form-inner">

                    <!-- Mobile logo -->
                    <div class="mobile-logo-row">
                        <img :src="logo" alt="Logo" class="mobile-logo-img" />
                        <span class="mobile-logo-text">Svara Helpdesk</span>
                    </div>

                    <div class="form-header">
                        <h2 class="form-title">Buat Akun Baru</h2>
                        <p class="form-subtitle">Isi data berikut untuk mendaftarkan radio Anda.</p>
                    </div>

                    <form @submit.prevent="handleSubmit" class="form-body">

                        <!-- Nama Radio -->
                        <div class="field">
                            <label class="field-label">Nama Radio</label>
                            <div class="input-wrap">
                                <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 0 1 0 8.49m-8.48-.01a6 6 0 0 1 0-8.49m11.31-2.82a10 10 0 0 1 0 14.14m-14.14 0a10 10 0 0 1 0-14.14"/></svg>
                                <input v-model="form.name" type="text" required class="input-field" placeholder="Masukan Nama Radio" />
                            </div>
                            <p v-if="error?.name" class="field-error">{{ error.name.join(", ") }}</p>
                        </div>

                        <!-- Email -->
                        <div class="field">
                            <label class="field-label">Email Address</label>
                            <div class="input-wrap">
                                <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                <input v-model="form.email" type="email" required class="input-field" placeholder="nama@email.com" />
                            </div>
                            <p v-if="error?.email" class="field-error">{{ error.email.join(", ") }}</p>
                        </div>

                        <!-- No Telepon -->
                        <div class="field">
                            <label class="field-label">No Telepon</label>
                            <div class="input-wrap">
                                <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.4 2 2 0 0 1 3.6 1.22h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.82a16 16 0 0 0 6.29 6.29l.98-.97a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                <input v-model="form.phone_number" type="tel" required class="input-field" placeholder="Masukan No Telepon" />
                            </div>
                            <p v-if="error?.phone_number" class="field-error">{{ error.phone_number.join(", ") }}</p>
                        </div>

                        <!-- Password row (2 col on wider screens) -->
                        <div class="pw-grid">

                            <!-- Password -->
                            <div class="field">
                                <label class="field-label">Password</label>
                                <div class="input-wrap">
                                    <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    <input v-model="form.password" :type="showPassword ? 'text' : 'password'" required class="input-field input-field--pw" placeholder="••••••••" />
                                    <button type="button" @click="showPassword = !showPassword" class="toggle-pw">
                                        <svg v-if="!showPassword" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                                <p v-if="error?.password" class="field-error">{{ error.password.join(", ") }}</p>
                            </div>

                            <!-- Konfirmasi Password -->
                            <div class="field">
                                <label class="field-label">Konfirmasi Password</label>
                                <div class="input-wrap">
                                    <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    <input v-model="form.password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" required class="input-field input-field--pw" placeholder="Ulangi Password" />
                                    <button type="button" @click="showConfirmPassword = !showConfirmPassword" class="toggle-pw">
                                        <svg v-if="!showConfirmPassword" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>

                        </div>

                        <!-- Error string -->
                        <div v-if="error && typeof error === 'string'" class="error-box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="error-icon"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            <p class="error-text">{{ error }}</p>
                        </div>

                        <!-- Submit -->
                        <button type="submit" :disabled="loading" class="submit-btn">
                            <span v-if="!loading" class="submit-inner">
                                Daftar Sekarang
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                            </span>
                            <span v-else class="submit-inner">
                                <svg class="spinner" viewBox="0 0 24 24">
                                    <circle class="spinner-track" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"/>
                                    <path class="spinner-head" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
                                </svg>
                                Mendaftar...
                            </span>
                        </button>

                        <!-- Mobile: login link -->
                        <div class="mobile-login-link">
                            <span>Sudah punya akun?</span>
                            <RouterLink :to="{ name: 'login', query: { type: 'user' } }" class="mobile-login-a">Masuk</RouterLink>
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
.reg-wrap {
    min-height: 100svh;
    background: linear-gradient(135deg, #213b6d 0%, #3a7bd5 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    font-family: 'Inter', sans-serif;
}

/* ===== Container ===== */
.reg-container {
    width: 100%;
    max-width: 860px;
    background: white;
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 24px 64px rgba(0, 0, 0, 0.28);
    display: flex;
    min-height: 560px;
}

/* ===== SIDEBAR ===== */
.reg-sidebar {
    display: none;
    width: 38%;
    background: linear-gradient(180deg, #213b6d 0%, #4e89da 100%);
    padding: 32px 28px;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
    flex-shrink: 0;
}

@media (min-width: 640px) {
    .reg-sidebar { display: flex; }
}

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
    font-family: 'Inter', sans-serif;
    transition: color 0.2s;
    position: relative;
    z-index: 2;
}
.back-btn:hover { color: white; }

.sidebar-center {
    text-align: center;
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    position: relative;
    z-index: 2;
}
.sidebar-logo {
    width: 64px; height: 64px;
    background: rgba(255,255,255,0.12);
    border-radius: 20px;
    display: flex; align-items: center; justify-content: center;
    border: 1px solid rgba(255,255,255,0.2);
    margin-bottom: 4px;
}
.sidebar-logo-img { width: 38px; height: 38px; object-fit: contain; }
.sidebar-title { font-size: 28px; font-weight: 900; letter-spacing: -0.02em; margin: 0; line-height: 1.15; }
.sidebar-title--light { font-weight: 300; }
.sidebar-divider { width: 36px; height: 3px; background: rgba(147,197,253,0.5); border-radius: 99px; }
.sidebar-desc { font-size: 12px; color: rgba(219,234,254,0.8); line-height: 1.6; max-width: 160px; margin: 0; }

.sidebar-login { position: relative; z-index: 2; }
.sidebar-login-label { font-size: 10px; color: rgba(255,255,255,0.6); text-transform: uppercase; letter-spacing: 0.12em; text-align: center; margin: 0 0 10px; }
.sidebar-login-btn {
    display: block; width: 100%; padding: 11px;
    background: white; color: #213b6d; border-radius: 12px;
    font-weight: 700; font-size: 13px; text-align: center; text-decoration: none;
    transition: background 0.15s;
}
.sidebar-login-btn:hover { background: #eff6ff; }

.sidebar-blob {
    position: absolute; top: -40px; left: -40px;
    width: 160px; height: 160px;
    background: rgba(255,255,255,0.05); border-radius: 50%; filter: blur(40px);
}

/* ===== FORM PANEL ===== */
.reg-form-panel {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: white;
    padding: 24px 20px;
    overflow-y: auto;
}

@media (min-width: 640px) {
    .reg-form-panel { padding: 32px 36px; justify-content: center; }
}

/* Mobile back */
.mobile-back-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    color: #64748b;
    background: none; border: none;
    cursor: pointer; font-size: 13px; font-weight: 600;
    padding: 0; margin-bottom: 16px;
    font-family: 'Inter', sans-serif;
}
.mobile-back-btn:hover { color: #213b6d; }
@media (min-width: 640px) { .mobile-back-btn { display: none; } }

/* Mobile logo */
.mobile-logo-row {
    display: flex; align-items: center; gap: 8px; margin-bottom: 14px;
}
.mobile-logo-img { width: 26px; height: 26px; object-fit: contain; }
.mobile-logo-text { font-size: 14px; font-weight: 800; color: #213b6d; }
@media (min-width: 640px) { .mobile-logo-row { display: none; } }

.form-inner { width: 100%; max-width: 400px; margin: 0 auto; }

.form-header { margin-bottom: 20px; }
.form-title { font-size: clamp(18px, 4vw, 24px); font-weight: 900; color: #0f172a; letter-spacing: -0.02em; margin: 0 0 4px; }
.form-subtitle { font-size: 12px; color: #94a3b8; margin: 0; }

/* ===== Form ===== */
.form-body { display: flex; flex-direction: column; gap: 13px; }

.field { display: flex; flex-direction: column; gap: 5px; }
.field-label { font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.08em; }
.field-error { font-size: 11px; color: #ef4444; margin: 0; }

.input-wrap { position: relative; }
.input-icon {
    position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
    color: #9ca3af; pointer-events: none;
}
.input-field {
    width: 100%;
    padding: 11px 12px 11px 38px;
    background: #f8fafc;
    border: 1.5px solid #e8edf3;
    border-radius: 11px;
    font-size: 13px;
    color: #0f172a;
    font-family: 'Inter', sans-serif;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.input-field--pw { padding-right: 40px; }
.input-field:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
    background: white;
}

.toggle-pw {
    position: absolute; right: 11px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer; color: #9ca3af;
    padding: 0; display: flex; align-items: center;
}
.toggle-pw:hover { color: #475569; }

/* Password 2-col grid on wider screens */
.pw-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 13px;
}
@media (min-width: 480px) {
    .pw-grid { grid-template-columns: 1fr 1fr; }
}

/* Error box */
.error-box {
    display: flex; align-items: center; gap: 10px;
    padding: 11px 13px;
    background: #fef2f2; border-left: 3px solid #ef4444; border-radius: 10px;
}
.error-icon { color: #dc2626; flex-shrink: 0; }
.error-text { font-size: 12px; font-weight: 600; color: #b91c1c; margin: 0; }

/* Submit */
.submit-btn {
    width: 100%;
    padding: 12px 16px;
    background: #213b6d;
    color: white; border: none; border-radius: 12px;
    font-size: 13.5px; font-weight: 700;
    cursor: pointer; font-family: 'Inter', sans-serif;
    transition: background 0.15s, box-shadow 0.15s;
    box-shadow: 0 6px 20px rgba(33,59,109,0.25);
    margin-top: 2px;
}
.submit-btn:hover:not(:disabled) { background: #1a2e55; }
.submit-btn:disabled { opacity: 0.55; cursor: not-allowed; }
.submit-inner { display: flex; align-items: center; justify-content: center; gap: 8px; }

.spinner { width: 17px; height: 17px; animation: spin 0.8s linear infinite; }
.spinner-track { opacity: 0.25; }
.spinner-head { opacity: 0.75; }
@keyframes spin { to { transform: rotate(360deg); } }

/* Mobile login link */
.mobile-login-link {
    display: flex; align-items: center; justify-content: center;
    gap: 5px; font-size: 12.5px; color: #94a3b8; margin-top: 2px;
}
.mobile-login-a { color: #213b6d; font-weight: 700; text-decoration: none; }
.mobile-login-a:hover { text-decoration: underline; }
@media (min-width: 640px) { .mobile-login-link { display: none; } }
</style>