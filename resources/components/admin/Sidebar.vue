<script setup>
import logo from "@/images/svaraiconsatu.png";
import { ref, onMounted } from "vue";
import { useAuthStore } from "@/stores/auth";
import { useNotificationStore } from "@/stores/notification";
import { useVerificationStore } from "@/stores/verification";
import { storeToRefs } from "pinia";
import feather from "feather-icons";

const authStore = useAuthStore();
const { logout } = authStore;

const notificationStore = useNotificationStore();
const { unreadCount } = storeToRefs(notificationStore);

const verificationStore = useVerificationStore();
const { pendingCount } = storeToRefs(verificationStore);

const handleLogout = async () => {
    await logout();
};

const showLogoutModal = ref(false);

onMounted(() => {
    feather.replace();
    notificationStore.fetchUnreadCount();
    verificationStore.fetchPendingCount(); // ← tambahan
});
</script>

<template>
    <aside class="sidebar-wrap">
        <div class="p-6 border-b border-white/10">
            <h1 class="text-3xl font-bold text-white flex items-center">
                <img :src="logo" class="w-12 h-12 mr-3 object-contain" />
                Svara Helpdesk
            </h1>
        </div>

        <nav class="sidebar-nav">
            <div class="sidebar-nav__links">
                <!-- Dashboard -->
                <RouterLink
                    :to="{ name: 'admin.dashboard' }"
                    class="sidebar-link"
                    :class="{
                        'sidebar-link--active':
                            $route.name === 'admin.dashboard',
                    }"
                >
                    <i data-feather="home" class="w-5 h-5 mr-3"></i>
                    Beranda
                </RouterLink>

                <!-- Tiket -->
                <RouterLink
                    :to="{ name: 'admin.ticket' }"
                    class="sidebar-link"
                    :class="{
                        'sidebar-link--active': $route.name === 'admin.ticket',
                    }"
                >
                    <i data-feather="tag" class="w-5 h-5 mr-3"></i>
                    Tiket
                </RouterLink>

                <!-- Staff -->
                <RouterLink
                    :to="{ name: 'admin.staff' }"
                    class="sidebar-link"
                    :class="{
                        'sidebar-link--active': $route.name === 'admin.staff',
                    }"
                >
                    <i data-feather="users" class="w-5 h-5 mr-3"></i>
                    Karyawan
                </RouterLink>

                <!-- Users -->
                <RouterLink
                    :to="{ name: 'admin.users' }"
                    class="sidebar-link"
                    :class="{
                        'sidebar-link--active': $route.name === 'admin.users',
                    }"
                >
                    <i data-feather="users" class="w-5 h-5 mr-3"></i>
                    Pengguna
                </RouterLink>

                <!-- Verval -->
                <RouterLink
                    :to="{ name: 'admin.verification' }"
                    class="sidebar-link"
                    :class="{
                        'sidebar-link--active':
                            $route.name === 'admin.verification',
                    }"
                    @click="verificationStore.fetchPendingCount()"
                >
                    <i data-feather="check-circle" class="w-5 h-5 mr-3"></i>
                    Verifikasi
                    <!-- ← Badge pending count, sama persis seperti notifikasi -->
                    <span v-if="pendingCount > 0" class="notif-badge">
                        {{ pendingCount > 99 ? "99+" : pendingCount }}
                    </span>
                </RouterLink>

                <!-- Notifications -->
                <RouterLink
                    :to="{ name: 'admin.notifications' }"
                    class="sidebar-link"
                    :class="{
                        'sidebar-link--active':
                            $route.name === 'admin.notifications',
                    }"
                    @click="notificationStore.markAllRead()"
                >
                    <i data-feather="bell" class="w-5 h-5 mr-3"></i>
                    Notifikasi
                    <span v-if="unreadCount > 0" class="notif-badge">
                        {{ unreadCount > 99 ? "99+" : unreadCount }}
                    </span>
                </RouterLink>

                <!-- Knowledge Base -->
                <RouterLink
                    :to="{ name: 'admin.knowledge.list' }"
                    class="sidebar-link"
                    :class="{
                        'sidebar-link--active':
                            $route.name === 'admin.knowledge.list',
                    }"
                >
                    <i data-feather="book-open" class="w-5 h-5 mr-3"></i>
                    Bantuan & Panduan
                </RouterLink>
            </div>

            <!-- Logout — selalu di paling bawah -->
            <div class="sidebar-nav__footer">
                <a
                    @click="showLogoutModal = true"
                    class="sidebar-link sidebar-link--logout cursor-pointer"
                >
                    <i data-feather="log-out" class="w-5 h-5 mr-3"></i>
                    Keluar
                </a>
            </div>
        </nav>
    </aside>

    <!-- Modal Konfirmasi Logout -->
    <Teleport to="body">
        <Transition name="logout-fade">
            <div
                v-if="showLogoutModal"
                class="fixed inset-0 z-50 flex items-center justify-center"
                style="
                    background: rgba(15, 23, 42, 0.55);
                    backdrop-filter: blur(3px);
                "
                @click.self="showLogoutModal = false"
            >
                <div class="logout-modal-box">
                    <div class="logout-icon-wrap">
                        <svg
                            class="logout-icon-circle"
                            viewBox="0 0 100 100"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <circle
                                cx="50"
                                cy="50"
                                r="46"
                                stroke="#ef4444"
                                stroke-width="4"
                                stroke-dasharray="289"
                                stroke-dashoffset="289"
                                class="circle-draw"
                            />
                        </svg>
                        <div class="logout-icon-inner">
                            <svg
                                class="logout-icon-svg"
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="#ef4444"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path
                                    d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"
                                ></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                        </div>
                    </div>

                    <h2 class="logout-title">Yakin mau keluar?</h2>
                    <p class="logout-text">Kamu akan keluar dari sesi ini.</p>

                    <div class="logout-actions">
                        <button
                            @click="showLogoutModal = false"
                            class="btn-logout-cancel"
                        >
                            Tidak
                        </button>
                        <button
                            @click="handleLogout"
                            class="btn-logout-confirm"
                        >
                            Ya, Keluar
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* ===== Sidebar ===== */
.sidebar-wrap {
    width: 16rem;
    min-height: 100vh;
    height: 100%;
    background: linear-gradient(180deg, #1e3a5f 0%, #1a4f8c 50%, #2475d0 100%);
    box-shadow: 2px 0 12px rgba(0, 0, 0, 0.2);
    display: flex;
    flex-direction: column;
}

/* ===== Nav ===== */
.sidebar-nav {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding-top: 24px;
    overflow-y: auto;
}

.sidebar-nav__links {
    display: flex;
    flex-direction: column;
}

.sidebar-nav__footer {
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding-bottom: 12px;
}

/* ===== Link ===== */
.sidebar-link {
    display: flex;
    align-items: center;
    padding: 12px 24px;
    color: #bfdbfe;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition:
        background 0.15s,
        border-left 0.15s;
    border-left: 4px solid transparent;
}
.sidebar-link:hover {
    background: rgba(255, 255, 255, 0.1);
    border-left-color: rgba(255, 255, 255, 0.4);
    color: white;
}
.sidebar-link--active {
    background: rgba(255, 255, 255, 0.2);
    border-left-color: white;
    color: white;
}
.sidebar-link--logout {
    color: white;
}
.sidebar-link--logout:hover {
    background: rgba(255, 255, 255, 0.1);
    border-left-color: rgba(255, 255, 255, 0.4);
    color: white;
}

/* ===== Notification & Verification Badge (sama persis) ===== */
.notif-badge {
    margin-left: auto;
    background: rgba(96, 165, 250, 0.35);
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
    line-height: 1;
    border: 1px solid rgba(147, 197, 253, 0.4);
    animation: badgePop 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes badgePop {
    from {
        transform: scale(0.4);
        opacity: 0;
    }
    to {
        transform: scale(1);
        opacity: 1;
    }
}

/* ===== Modal Logout ===== */
.logout-modal-box {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 360px;
    padding: 40px 28px 32px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
    animation: modalIn 0.25s ease;
}

@keyframes modalIn {
    from {
        opacity: 0;
        transform: translateY(-12px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.logout-icon-wrap {
    position: relative;
    width: 90px;
    height: 90px;
    margin: 0 auto 20px;
}
.logout-icon-circle {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}
.circle-draw {
    animation: drawCircle 0.5s ease forwards 0.1s;
}
@keyframes drawCircle {
    to {
        stroke-dashoffset: 0;
    }
}

.logout-icon-inner {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.logout-icon-svg {
    width: 32px;
    height: 32px;
    animation: popIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards 0.45s;
    opacity: 0;
    transform: scale(0.4);
}
@keyframes popIn {
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.logout-title {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 8px;
    animation: fadeUp 0.3s ease forwards 0.4s;
    opacity: 0;
    transform: translateY(8px);
}
.logout-text {
    font-size: 14px;
    color: #64748b;
    margin: 0 0 28px;
    animation: fadeUp 0.3s ease forwards 0.5s;
    opacity: 0;
    transform: translateY(8px);
}
@keyframes fadeUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.logout-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    animation: fadeUp 0.3s ease forwards 0.55s;
    opacity: 0;
    transform: translateY(8px);
}
.btn-logout-cancel {
    flex: 1;
    padding: 11px 0;
    background: #64748b;
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-logout-cancel:hover {
    background: #475569;
}

.btn-logout-confirm {
    flex: 1;
    padding: 11px 0;
    background: #ef4444;
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-logout-confirm:hover {
    background: #dc2626;
}

.logout-fade-enter-active {
    transition: opacity 0.2s ease;
}
.logout-fade-leave-active {
    transition: opacity 0.15s ease;
}
.logout-fade-enter-from,
.logout-fade-leave-to {
    opacity: 0;
}
</style>
