<script setup>
import logo from "@/images/svaraiconsatu.png";
import { useRouter } from "vue-router";
import feather from "feather-icons";
import { onMounted } from "vue";

const router = useRouter();

const goToUserLogin = () => {
    router.push({ name: "login", query: { type: "user" } });
};

const goToAdminLogin = () => {
    router.push({ name: "login", query: { type: "admin" } });
};

onMounted(() => {
    feather.replace();
});
</script>

<template>
    <div class="landing-wrap">

        <!-- Header / Branding -->
        <div class="brand-block">
            <div class="brand-logo-row">
                <img :src="logo" alt="Logo Svara" class="brand-logo" />
                <h1 class="brand-title">Svara <span class="brand-title--light">Helpdesk</span></h1>
            </div>
            <p class="brand-sub">Sistem Layanan dan Bantuan Terpadu</p>
        </div>

        <!-- Cards -->
        <div class="cards-grid">

            <!-- ===== User Card ===== -->
            <div class="card">
                <div class="card-badge card-badge--user">Untuk Pengguna</div>

                <div class="card-icon card-icon--user">
                    <i data-feather="users"></i>
                </div>

                <h2 class="card-title">Login Pengguna</h2>
                <p class="card-desc">Akses layanan bantuan dan dukungan</p>

                <ul class="feature-list">
                    <li class="feature-item">
                        <i data-feather="edit-3" class="feature-icon feature-icon--user"></i>
                        <div>
                            <h4 class="feature-name">Buat Tiket Bantuan</h4>
                            <p class="feature-desc">Laporkan masalah dan dapatkan solusi cepat</p>
                        </div>
                    </li>
                    <li class="feature-item">
                        <i data-feather="clipboard" class="feature-icon feature-icon--user"></i>
                        <div>
                            <h4 class="feature-name">Lacak Status Tiket</h4>
                            <p class="feature-desc">Monitor progress penyelesaian real-time</p>
                        </div>
                    </li>
                    <li class="feature-item">
                        <i data-feather="book-open" class="feature-icon feature-icon--user"></i>
                        <div>
                            <h4 class="feature-name">Panduan & Bantuan</h4>
                            <p class="feature-desc">Akses panduan dan artikel solusi mandiri</p>
                        </div>
                    </li>
                </ul>

                <button @click="goToUserLogin" class="card-btn card-btn--user">
                    Masuk sebagai Pengguna
                    <i data-feather="arrow-right" class="btn-icon"></i>
                </button>
            </div>

            <!-- ===== Admin Card ===== -->
            <div class="card">
                <div class="card-badge card-badge--admin">Untuk Admin</div>

                <div class="card-icon card-icon--admin">
                    <i data-feather="settings"></i>
                </div>

                <h2 class="card-title">Login Admin</h2>
                <p class="card-desc">Kelola sistem dan layanan Svara Helpdesk</p>

                <ul class="feature-list">
                    <li class="feature-item">
                        <i data-feather="file-text" class="feature-icon feature-icon--admin"></i>
                        <div>
                            <h4 class="feature-name">Kelola Tiket</h4>
                            <p class="feature-desc">Assign, prioritas, dan selesaikan tiket</p>
                        </div>
                    </li>
                    <li class="feature-item">
                        <i data-feather="bar-chart-2" class="feature-icon feature-icon--admin"></i>
                        <div>
                            <h4 class="feature-name">Dashboard Analisis</h4>
                            <p class="feature-desc">Monitor kinerja dan laporan lengkap</p>
                        </div>
                    </li>
                    <li class="feature-item">
                        <i data-feather="user-check" class="feature-icon feature-icon--admin"></i>
                        <div>
                            <h4 class="feature-name">Manajemen Pengguna</h4>
                            <p class="feature-desc">Atur akses dan hak pengguna sistem</p>
                        </div>
                    </li>
                </ul>

                <button @click="goToAdminLogin" class="card-btn card-btn--admin">
                    Masuk sebagai Admin
                    <i data-feather="arrow-right" class="btn-icon"></i>
                </button>
            </div>

        </div>

    </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap');

/* ===== Root ===== */
* {
    box-sizing: border-box;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.landing-wrap {
    min-height: 100svh;
    background: linear-gradient(135deg, #213b6d 0%, #213b6d 55%, #3a7bd5 100%);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 20px 14px 32px;
    font-family: 'Inter', sans-serif;
    gap: 20px;
}

/* ===== Branding ===== */
.brand-block {
    text-align: center;
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.brand-logo-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    flex-wrap: wrap;
}

.brand-logo {
    width: 32px;
    height: 32px;
    object-fit: contain;
    flex-shrink: 0;
}

.brand-title {
    font-size: clamp(20px, 5vw, 32px);
    font-weight: 800;
    letter-spacing: -0.02em;
    margin: 0;
    line-height: 1.1;
    white-space: nowrap;
}

.brand-title--light {
    font-weight: 400;
}

.brand-sub {
    font-size: clamp(9px, 2vw, 10px);
    color: rgba(219, 234, 254, 0.8);
    letter-spacing: 0.13em;
    text-transform: uppercase;
    font-weight: 500;
    margin: 0;
}

/* ===== Cards Grid ===== */
.cards-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
    width: 100%;
    max-width: 960px;
}

@media (min-width: 680px) {
    .cards-grid {
        grid-template-columns: 1fr 1fr;
        gap: 24px;
    }
}

/* ===== Card ===== */
.card {
    background: white;
    border-radius: 20px;
    padding: 20px 18px;
    display: flex;
    flex-direction: column;
    gap: 0;
    box-shadow: 0 12px 36px rgba(0, 0, 0, 0.22);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 20px 48px rgba(0, 0, 0, 0.28);
}

@media (min-width: 480px) {
    .card { padding: 24px 22px; border-radius: 24px; }
}

/* ===== Card Badge ===== */
.card-badge {
    display: inline-block;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 3px 8px;
    border-radius: 5px;
    width: fit-content;
    margin-bottom: 12px;
}
.card-badge--user  { background: #f1f5f9; color: #64748b; }
.card-badge--admin { background: #fff1f2; color: #f87171; }

/* ===== Card Icon ===== */
.card-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
    flex-shrink: 0;
}
.card-icon i { width: 22px; height: 22px; color: white; }
.card-icon--user  { background: #7084a3; box-shadow: 0 6px 16px rgba(112, 132, 163, 0.3); }
.card-icon--admin { background: #e28a8a; box-shadow: 0 6px 16px rgba(226, 138, 138, 0.3); }

/* ===== Card Text ===== */
.card-title {
    font-size: clamp(17px, 3.5vw, 20px);
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 3px;
}
.card-desc {
    font-size: 11px;
    color: #94a3b8;
    margin: 0 0 16px;
}

/* ===== Feature List ===== */
.feature-list {
    list-style: none;
    padding: 0;
    margin: 0 0 20px;
    display: flex;
    flex-direction: column;
    gap: 11px;
    flex-grow: 1;
}
.feature-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}
.feature-icon {
    width: 13px;
    height: 13px;
    margin-top: 2px;
    flex-shrink: 0;
}
.feature-icon--user  { color: #7084a3; }
.feature-icon--admin { color: #e28a8a; }

.feature-name {
    font-size: 12px;
    font-weight: 700;
    color: #374151;
    margin: 0 0 1px;
    line-height: 1.3;
}
.feature-desc {
    font-size: 10px;
    color: #9ca3af;
    margin: 0;
    line-height: 1.4;
}

/* ===== Buttons ===== */
.card-btn {
    width: 100%;
    padding: 11px 14px;
    border: none;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 700;
    color: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    transition: filter 0.15s, box-shadow 0.15s;
    letter-spacing: 0.01em;
}
.card-btn:hover { filter: brightness(1.08); }
.btn-icon { width: 14px; height: 14px; flex-shrink: 0; }

.card-btn--user {
    background: linear-gradient(135deg, #6b81a1, #4e5e75);
    box-shadow: 0 4px 12px rgba(78, 94, 117, 0.28);
}
.card-btn--admin {
    background: linear-gradient(135deg, #e59595, #d46d6d);
    box-shadow: 0 4px 12px rgba(212, 109, 109, 0.3);
}
</style>