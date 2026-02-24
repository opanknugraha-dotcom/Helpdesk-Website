<script setup>
import logo from "@/images/svaraiconsatu.png";
import { ref, onMounted, onUnmounted, watch } from "vue";
import { useAuthStore } from "@/stores/auth";
import { useNotificationStore } from "@/stores/notification";
import { useRoute } from "vue-router";
import { storeToRefs } from "pinia";
import feather from "feather-icons";
import axios from "axios"; // <--- TAMBAHKAN INI (sesuaikan pathnya kalau perlu)

// ... (kode yang sudah ada)

const notificationStore = useNotificationStore();
const { unreadCount } = storeToRefs(notificationStore);


const route = useRoute();
// ... (kode lainnya)

onMounted(() => {
    feather.replace();
    notificationStore.fetchUnreadCount();
    // fetchPendingVerification(); 
})
// ...
</script>

<template>
    <!-- ===== HAMBURGER BUTTON (hanya tampil di mobile) ===== -->
    <button
        class="hamburger-btn"
        @click="mobileOpen = true"
        aria-label="Buka menu"
    >
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24"
            fill="none" stroke="currentColor" stroke-width="2.5"
            stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="6"  x2="21" y2="6"/>
            <line x1="3" y1="12" x2="21" y2="12"/>
            <line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
    </button>

    <!-- ===== BACKDROP (mobile) ===== -->
    <Transition name="backdrop-fade">
        <div
            v-if="mobileOpen"
            class="sidebar-backdrop"
            @click="closeDrawer"
        ></div>
    </Transition>

    <!-- ===== SIDEBAR ===== -->
    <aside class="sidebar-wrap" :class="{ 'sidebar-wrap--open': mobileOpen }">

        <!-- Header -->
        <div class="sidebar-header">
            <h1 class="sidebar-brand">
                <img :src="logo" class="sidebar-logo" alt="Logo" />
                Svara Helpdesk
            </h1>
            <!-- Tombol tutup (hanya di mobile) -->
            <button class="sidebar-close-btn" @click="closeDrawer" aria-label="Tutup menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <!-- Nav Links -->
        <nav class="sidebar-nav">
            <div class="sidebar-nav__links">
                <RouterLink :to="{ name: 'admin.dashboard' }" class="sidebar-link"
                    :class="{ 'sidebar-link--active': $route.name === 'admin.dashboard' }">
                    <i data-feather="home" class="sidebar-icon"></i>
                    Beranda
                </RouterLink>

                <RouterLink :to="{ name: 'admin.ticket' }" class="sidebar-link"
                    :class="{ 'sidebar-link--active': $route.name === 'admin.ticket' }">
                    <i data-feather="tag" class="sidebar-icon"></i>
                    Tiket
                </RouterLink>

                <RouterLink :to="{ name: 'admin.staff' }" class="sidebar-link"
                    :class="{ 'sidebar-link--active': $route.name === 'admin.staff' }">
                    <i data-feather="shield" class="sidebar-icon"></i>
                    Karyawan
                </RouterLink>

                <RouterLink :to="{ name: 'admin.users' }" class="sidebar-link"
                    :class="{ 'sidebar-link--active': $route.name === 'admin.users' }">
                    <i data-feather="users" class="sidebar-icon"></i>
                    Pengguna
                </RouterLink>

                <RouterLink :to="{ name: 'admin.verification' }" class="sidebar-link"
                    :class="{ 'sidebar-link--active': $route.name === 'admin.verification' }">
                    <i data-feather="check-circle" class="sidebar-icon"></i>
                    Verifikasi
                    
                    <span v-if="pendingCount > 0" class="notif-badge">
                        {{ pendingCount }}
                    </span>
                    </RouterLink>

                <RouterLink :to="{ name: 'admin.notifications' }" class="sidebar-link"
                    :class="{ 'sidebar-link--active': $route.name === 'admin.notifications' }"
                    @click="notificationStore.markAllRead()">
                    <i data-feather="bell" class="sidebar-icon"></i>
                    Notifikasi
                    <span v-if="unreadCount > 0" class="notif-badge">
                        {{ unreadCount > 99 ? '99+' : unreadCount }}
                    </span>
                </RouterLink>

                <RouterLink :to="{ name: 'admin.knowledge.list' }" class="sidebar-link"
                    :class="{ 'sidebar-link--active': $route.name === 'admin.knowledge.list' }">
                    <i data-feather="book-open" class="sidebar-icon"></i>
                    Bantuan & Panduan
                </RouterLink>
            </div>

            <!-- Logout -->
            <div class="sidebar-nav__footer">
                <a @click="showLogoutModal = true" class="sidebar-link sidebar-link--logout cursor-pointer">
                    <i data-feather="log-out" class="sidebar-icon"></i>
                    Keluar
                </a>
            </div>
        </nav>
    </aside>

    <!-- ===== MODAL LOGOUT ===== -->
    <Teleport to="body">
        <Transition name="logout-fade">
            <div
                v-if="showLogoutModal"
                class="modal-overlay"
                @click.self="showLogoutModal = false"
            >
                <div class="logout-modal-box">
                    <div class="logout-icon-wrap">
                        <svg class="logout-icon-circle" viewBox="0 0 100 100" fill="none">
                            <circle cx="50" cy="50" r="46" stroke="#ef4444" stroke-width="4"
                                stroke-dasharray="289" stroke-dashoffset="289" class="circle-draw"/>
                        </svg>
                        <div class="logout-icon-inner">
                            <svg class="logout-icon-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                fill="none" stroke="#ef4444" stroke-width="2.5"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                        </div>
                    </div>
                    <h2 class="logout-title">Yakin mau keluar?</h2>
                    <p class="logout-text">Kamu akan keluar dari sesi ini.</p>
                    <div class="logout-actions">
                        <button @click="showLogoutModal = false" class="btn-logout-cancel">Tidak</button>
                        <button @click="handleLogout" class="btn-logout-confirm">Ya, Keluar</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* ===========================
   HAMBURGER BUTTON
   (hanya muncul di mobile ≤768px)
   =========================== */
.hamburger-btn {
    display: none; /* disembunyikan di desktop */
    position: fixed;
    top: 14px;
    left: 14px;
    z-index: 300;
    background: #1a4f8c;
    color: white;
    border: none;
    border-radius: 8px;
    width: 40px;
    height: 40px;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(0,0,0,0.25);
    transition: background 0.2s;
}
.hamburger-btn:hover { background: #1e3a5f; }

/* ===========================
   BACKDROP
   =========================== */
.sidebar-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 390;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(2px);
}

/* ===========================
   SIDEBAR
   =========================== */
.sidebar-wrap {
    width: 16rem;
    min-height: 100vh;
    height: 100%;
    background: linear-gradient(180deg, #1e3a5f 0%, #1a4f8c 50%, #2475d0 100%);
    box-shadow: 2px 0 12px rgba(0,0,0,0.2);
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 400;
}

/* Header sidebar */
.sidebar-header {
    padding: 20px 24px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.sidebar-brand {
    font-size: 20px;
    font-weight: 700;
    color: white;
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    white-space: nowrap;
}

.sidebar-logo {
    width: 40px;
    height: 40px;
    object-fit: contain;
    flex-shrink: 0;
}

/* Tombol X untuk tutup drawer (tersembunyi di desktop) */
.sidebar-close-btn {
    display: none;
    background: rgba(255,255,255,0.15);
    border: none;
    border-radius: 8px;
    width: 34px;
    height: 34px;
    align-items: center;
    justify-content: center;
    color: white;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.2s;
}
.sidebar-close-btn:hover { background: rgba(255,255,255,0.25); }

/* ===========================
   NAV
   =========================== */
.sidebar-nav {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding-top: 20px;
    overflow-y: auto;
}

.sidebar-nav__links {
    display: flex;
    flex-direction: column;
}

.sidebar-nav__footer {
    border-top: 1px solid rgba(255,255,255,0.1);
    padding-bottom: 12px;
}

/* ===========================
   LINKS
   =========================== */
.sidebar-link {
    display: flex;
    align-items: center;
    padding: 12px 24px;
    color: #bfdbfe;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: background 0.15s, border-left 0.15s;
    border-left: 4px solid transparent;
    gap: 12px;
}
.sidebar-link:hover {
    background: rgba(255,255,255,0.1);
    border-left-color: rgba(255,255,255,0.4);
    color: white;
}
.sidebar-link--active {
    background: rgba(255,255,255,0.2);
    border-left-color: white;
    color: white;
}
.sidebar-link--logout { color: white; }
.sidebar-link--logout:hover {
    background: rgba(255,255,255,0.1);
    border-left-color: rgba(255,255,255,0.4);
    color: white;
}

.sidebar-icon {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

/* ===========================
   NOTIF BADGE
   =========================== */
.notif-badge {
    margin-left: auto;
    background: rgba(96,165,250,0.35);
    color: white;
    font-size: 11px;
    font-weight: 700;
    min-width: 20px;
    height: 20px;
    padding: 0 5px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(147,197,253,0.4);
    animation: badgePop 0.3s cubic-bezier(0.34,1.56,0.64,1);
}
@keyframes badgePop {
    from { transform: scale(0.4); opacity: 0; }
    to   { transform: scale(1);   opacity: 1; }
}

/* ===========================
   MODAL LOGOUT
   =========================== */
.modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 500;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(15,23,42,0.55);
    backdrop-filter: blur(3px);
    padding: 16px;
}

.logout-modal-box {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 360px;
    padding: 40px 28px 32px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0,0,0,0.18);
    animation: modalIn 0.25s ease;
}
@keyframes modalIn {
    from { opacity: 0; transform: translateY(-12px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

.logout-icon-wrap {
    position: relative;
    width: 90px; height: 90px;
    margin: 0 auto 20px;
}
.logout-icon-circle {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
}
.circle-draw {
    animation: drawCircle 0.5s ease forwards 0.1s;
}
@keyframes drawCircle { to { stroke-dashoffset: 0; } }

.logout-icon-inner {
    position: absolute; inset: 0;
    display: flex; align-items: center; justify-content: center;
}
.logout-icon-svg {
    width: 32px; height: 32px;
    animation: popIn 0.3s cubic-bezier(0.34,1.56,0.64,1) forwards 0.45s;
    opacity: 0; transform: scale(0.4);
}
@keyframes popIn { to { opacity: 1; transform: scale(1); } }

.logout-title {
    font-size: 20px; font-weight: 700; color: #0f172a;
    margin: 0 0 8px;
    animation: fadeUp 0.3s ease forwards 0.4s;
    opacity: 0; transform: translateY(8px);
}
.logout-text {
    font-size: 14px; color: #64748b;
    margin: 0 0 28px;
    animation: fadeUp 0.3s ease forwards 0.5s;
    opacity: 0; transform: translateY(8px);
}
@keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }

.logout-actions {
    display: flex; gap: 10px; justify-content: center;
    animation: fadeUp 0.3s ease forwards 0.55s;
    opacity: 0; transform: translateY(8px);
}
.btn-logout-cancel {
    flex: 1; padding: 11px 0;
    background: #64748b; color: white;
    border: none; border-radius: 9px;
    font-size: 14px; font-weight: 700; cursor: pointer;
    transition: background 0.2s;
}
.btn-logout-cancel:hover { background: #475569; }
.btn-logout-confirm {
    flex: 1; padding: 11px 0;
    background: #ef4444; color: white;
    border: none; border-radius: 9px;
    font-size: 14px; font-weight: 700; cursor: pointer;
    transition: background 0.2s;
}
.btn-logout-confirm:hover { background: #dc2626; }

/* ===========================
   TRANSITIONS
   =========================== */
.logout-fade-enter-active { transition: opacity 0.2s ease; }
.logout-fade-leave-active { transition: opacity 0.15s ease; }
.logout-fade-enter-from, .logout-fade-leave-to { opacity: 0; }

.backdrop-fade-enter-active { transition: opacity 0.25s ease; }
.backdrop-fade-leave-active { transition: opacity 0.2s ease; }
.backdrop-fade-enter-from, .backdrop-fade-leave-to { opacity: 0; }

/* ===========================
   RESPONSIVE — MOBILE ≤768px
   =========================== */
@media (max-width: 768px) {
    /* Tampilkan hamburger */
    .hamburger-btn {
        display: flex;
    }

    /* Tampilkan backdrop saat drawer open */
    .sidebar-backdrop {
        display: block;
    }

    /* Tampilkan tombol X di dalam sidebar */
    .sidebar-close-btn {
        display: flex;
    }

    /* Sidebar jadi fixed drawer dari kiri */
    .sidebar-wrap {
        position: fixed;
        top: 0;
        left: 0;
        height: 100dvh;          /* full viewport height */
        width: 15rem;
        transform: translateX(-100%); /* tersembunyi di luar layar */
        will-change: transform;
    }

    /* Saat drawer terbuka */
    .sidebar-wrap--open {
        transform: translateX(0);
    }

    .sidebar-brand {
        font-size: 17px;
    }
    .sidebar-logo {
        width: 32px;
        height: 32px;
    }
    .sidebar-link {
        padding: 13px 20px;
        font-size: 14px;
    }
}
</style>