<script setup>
import { ref, onMounted, computed, nextTick, watch } from "vue";
import { useNotificationStore } from "@/stores/notification";
import axios from "@/plugins/axios";
import { DateTime } from "luxon";
import { useRouter } from "vue-router";
import feather from "feather-icons";
import Swal from "sweetalert2";

const router = useRouter();
const notifications = ref([]);
const loading = ref(false);
const searchQuery = ref("");
const typeFilter = ref("");
const dateFilter = ref("");
const currentPage = ref(1);
const perPage = ref(10);
const pagination = ref({});
const selectedNotification = ref(null);
const showDetailModal = ref(false);
const notificationStore = useNotificationStore();

const stats = ref({ total: 0, read: 0, unread: 0 });
const openMenuId = ref(null);
const selectMode = ref(false);
const selectedIds = ref([]);
const showDeleteConfirm = ref(false);
const deleteTarget = ref(null);

const showSuccessModal = ref(false);
const successMessage = ref("");

const fetchStats = async () => {
    try {
        const res = await axios.get("/notifications/stats");
        stats.value = res.data.data;
    } catch (e) {
        console.error("Failed to fetch stats:", e);
    }
};

const fetchNotifications = async (page = 1) => {
    loading.value = true;
    try {
        let typeParam = typeFilter.value;
        const params = {
            page,
            per_page: perPage.value,
            search: searchQuery.value,
            type: typeParam,
            date_filter: dateFilter.value,
        };
        const response = await axios.get("/notifications", { params });
        let data = response.data.data.data;
        notifications.value = data;
        pagination.value = {
            current_page: response.data.data.current_page,
            last_page: response.data.data.last_page,
            total: response.data.data.total,
            per_page: response.data.data.per_page,
        };
        currentPage.value = response.data.data.current_page;
        await nextTick();
        feather.replace();
    } catch (error) {
        console.error("Failed to fetch notifications:", error);
    } finally {
        loading.value = false;
    }
};

const viewNotification = async (notification) => {
    if (selectMode.value) {
        toggleSelect(notification.id);
        return;
    }
    try {
        const response = await axios.get(`/notifications/${notification.id}`);
        selectedNotification.value = response.data.data;
        showDetailModal.value = true;
        await fetchNotifications(currentPage.value);
        await fetchStats();

        await notificationStore.fetchUnreadCount();
    } catch (error) {
        console.error("Failed to view notification:", error);
    }
};

const goToTicket = () => {
    if (
        selectedNotification.value &&
        selectedNotification.value.related_type === "App\\Models\\Ticket"
    ) {
        const ticket = selectedNotification.value.related;
        router.push({
            name: "admin.ticket.detail",
            params: { code: ticket.code },
        });
        showDetailModal.value = false;
    }
};

const formatDate = (date) =>
    DateTime.fromISO(date).setLocale("id").toFormat("dd MMMM yyyy, HH:mm");

const getTypeLabel = (type) => {
    const labels = {
        new_ticket: "Tiket Baru",
        ticket_reply: "Balasan Tiket",
        new_user: "Pendaftaran & Verifikasi",
        verification: "Pendaftaran & Verifikasi",
        password_changed: "Perubahan Sandi Akun",
    };
    return labels[type] || type;
};

const formatPriorityText = (text) => {
    if (!text) return text;

    return text
        .replace(/high/gi, "Tinggi")
        .replace(/medium/gi, "Sedang")
        .replace(/low/gi, "Rendah");
};

const getTypeIcon = (type) => {
    const icons = {
        new_ticket: "file-text",
        ticket_reply: "message-square",
        ticket_status: "refresh-cw",
        new_user: "user-check",
        verification: "user-check",
        password_changed: "lock",
    };
    return icons[type] || "bell";
};

const getTypeBadgeClass = (type) => {
    const map = {
        new_ticket: "badge--blue",
        ticket_reply: "badge--purple",
        ticket_status: "badge--yellow",
        new_user: "badge--teal",
        verification: "badge--teal",
        password_changed: "badge--orange",
    };
    return map[type] || "badge--gray";
};

const getNotifIconClass = (type, unread) => {
    if (!unread) return "notif-icon notif-icon--read";
    const map = {
        new_ticket: "notif-icon notif-icon--blue",
        ticket_reply: "notif-icon notif-icon--purple",
        ticket_status: "notif-icon notif-icon--yellow",
        new_user: "notif-icon notif-icon--teal",
        verification: "notif-icon notif-icon--teal",
        password_changed: "notif-icon notif-icon--orange",
    };
    return map[type] || "notif-icon notif-icon--blue";
};

const openAttachment = (attachment) => {
    window.open(`/storage/${attachment.file_path}`, "_blank");
};

// Menu titik 3 
const toggleMenu = (e, id) => {
    e.stopPropagation();
    openMenuId.value = openMenuId.value === id ? null : id;
};

const closeMenu = () => {
    openMenuId.value = null;
};

const markAsRead = async (e) => {
    e.stopPropagation();
    closeMenu();
    try {
        const unread = notifications.value.filter((n) => !n.read_at);
        await Promise.all(
            unread.map((n) => axios.get(`/notifications/${n.id}`)),
        );
        await fetchNotifications(currentPage.value);
        await fetchStats();

        await notificationStore.fetchUnreadCount();
    } catch (err) {
        console.error(err);
    }
};

// Pilih semua / checkbox
const toggleSelectMode = (e) => {
    e.stopPropagation();
    closeMenu();
    selectMode.value = !selectMode.value;
    selectedIds.value = [];
};

const toggleSelect = (id) => {
    const idx = selectedIds.value.indexOf(id);
    if (idx === -1) selectedIds.value.push(id);
    else selectedIds.value.splice(idx, 1);
};

const isSelected = (id) => selectedIds.value.includes(id);

const allSelected = computed(
    () =>
        notifications.value.length > 0 &&
        notifications.value.every((n) => selectedIds.value.includes(n.id)),
);

const toggleSelectAll = () => {
    if (allSelected.value) selectedIds.value = [];
    else selectedIds.value = notifications.value.map((n) => n.id);
};

// ── Hapus ──
const askDelete = (e, id) => {
    e.stopPropagation();
    closeMenu();
    deleteTarget.value = id;
    showDeleteConfirm.value = true;
};

const askDeleteSelected = () => {
    deleteTarget.value = null; 
    showDeleteConfirm.value = true;
};

const cancelDelete = () => {
    showDeleteConfirm.value = false;
    deleteTarget.value = null;
};

const proceedDelete = async () => {
    showDeleteConfirm.value = false;
    try {
        if (deleteTarget.value !== null) {
            await axios.delete(`/notifications/${deleteTarget.value}`);
        } else {
            await Promise.all(
                selectedIds.value.map((id) =>
                    axios.delete(`/notifications/${id}`),
                ),
            );
            selectedIds.value = [];
            selectMode.value = false;
        }
        await fetchNotifications(currentPage.value);
        await fetchStats();
        successMessage.value = "Notifikasi berhasil dihapus.";
        showSuccessModal.value = true;
    } catch (err) {
        console.error(err);
        Swal.fire({
            icon: "error",
            title: "Gagal!",
            text: "Gagal menghapus notifikasi.",
            timer: 1500,
            showConfirmButton: false,
        });
    } finally {
        deleteTarget.value = null;
    }
};

const closeSuccessModal = () => {
    showSuccessModal.value = false;
    successMessage.value = "";
};

// Tutup menu saat klik di luar
const handleOutsideClick = () => {
    closeMenu();
};

watch([searchQuery, typeFilter, dateFilter, perPage], () => {
    currentPage.value = 1;
    fetchNotifications();
});

onMounted(() => {
    fetchNotifications();
    fetchStats();
    feather.replace();
    document.addEventListener("click", handleOutsideClick);
});

watch(showDetailModal, async () => {
    await nextTick();
    feather.replace();
});
</script>

<template>
    <div class="page-wrap">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <div class="page-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M13.73 21a2 2 0 0 1-3.46 0"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
                <div>
                    <h1 class="page-title">Notifikasi Admin</h1>
                    <p class="page-subtitle">
                        Kelola semua notifikasi sistem dari user
                    </p>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="notif-stats-row">
            <div class="notif-scard notif-scard--total">
                <div>
                    <div class="notif-scard__label">TOTAL NOTIFIKASI</div>
                    <div class="notif-scard__val">{{ stats.total }}</div>
                </div>
                <div class="notif-scard__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M13.73 21a2 2 0 0 1-3.46 0"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
            </div>
            <div class="notif-scard notif-scard--unread">
                <div>
                    <div class="notif-scard__label">BELUM DIBACA</div>
                    <div class="notif-scard__val">{{ stats.unread }}</div>
                </div>
                <div class="notif-scard__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                        <circle
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="2"
                        />
                        <line
                            x1="12"
                            y1="8"
                            x2="12"
                            y2="12"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                        />
                        <line
                            x1="12"
                            y1="16"
                            x2="12.01"
                            y2="16"
                            stroke="currentColor"
                            stroke-width="2.5"
                            stroke-linecap="round"
                        />
                    </svg>
                </div>
            </div>
            <div class="notif-scard notif-scard--read">
                <div>
                    <div class="notif-scard__label">SUDAH DIBACA</div>
                    <div class="notif-scard__val">{{ stats.read }}</div>
                </div>
                <div class="notif-scard__icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M22 11.08V12a10 10 0 1 1-5.93-9.14"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <polyline
                            points="22 4 12 14.01 9 11.01"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-card">
            <div class="filter-grid">
                <div class="search-wrap">
                    <svg
                        class="search-icon-svg"
                        width="15"
                        height="15"
                        viewBox="0 0 24 24"
                        fill="none"
                    >
                        <circle
                            cx="11"
                            cy="11"
                            r="8"
                            stroke="currentColor"
                            stroke-width="2"
                        />
                        <path
                            d="m21 21-4.35-4.35"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                        />
                    </svg>
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari judul, pesan, atau user..."
                        class="filter-input filter-input--search"
                    />
                </div>
                <div class="select-wrap">
                    <svg
                        class="select-icon"
                        width="14"
                        height="14"
                        viewBox="0 0 24 24"
                        fill="none"
                    >
                        <path
                            d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    <select v-model="typeFilter" class="filter-select">
                        <option value="">Semua Tipe</option>
                        <option value="pendaftaran_verifikasi">
                            Pendaftaran & Verifikasi
                        </option>
                        <option value="new_ticket">Tiket Baru</option>
                        <option value="ticket_reply">Balasan Tiket</option>
                        <option value="password_changed">
                            Perubahan Sandi Akun
                        </option>
                    </select>
                </div>
                <div class="select-wrap">
                    <svg
                        class="select-icon"
                        width="14"
                        height="14"
                        viewBox="0 0 24 24"
                        fill="none"
                    >
                        <rect
                            x="3"
                            y="4"
                            width="18"
                            height="18"
                            rx="2"
                            stroke="currentColor"
                            stroke-width="2"
                        />
                        <line
                            x1="16"
                            y1="2"
                            x2="16"
                            y2="6"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                        />
                        <line
                            x1="8"
                            y1="2"
                            x2="8"
                            y2="6"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                        />
                        <line
                            x1="3"
                            y1="10"
                            x2="21"
                            y2="10"
                            stroke="currentColor"
                            stroke-width="2"
                        />
                    </svg>
                    <select v-model="dateFilter" class="filter-select">
                        <option value="">Semua Tanggal</option>
                        <option value="today">Hari Ini</option>
                        <option value="week">Minggu Ini</option>
                        <option value="month">Bulan Ini</option>
                        <option value="year">Tahun Ini</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Bulk action bar (muncul saat select mode aktif) -->
        <div v-if="selectMode" class="bulk-bar">
            <div class="bulk-bar-left">
                <label class="bulk-checkbox-wrap" @click.stop>
                    <input
                        type="checkbox"
                        :checked="allSelected"
                        @change="toggleSelectAll"
                        class="bulk-checkbox"
                    />
                    <span class="bulk-checkbox-label">
                        {{
                            selectedIds.length > 0
                                ? `${selectedIds.length} dipilih`
                                : "Pilih semua"
                        }}
                    </span>
                </label>
            </div>
            <div class="bulk-bar-right">
                <!-- Tandai Dibaca button (selalu tampil saat select mode) -->
                <button @click="markAsRead($event)" class="bulk-read-btn">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M22 11.08V12a10 10 0 1 1-5.93-9.14"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <polyline
                            points="22 4 12 14.01 9 11.01"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    Tandai Dibaca
                </button>
                <button
                    v-if="selectedIds.length > 0"
                    @click="askDeleteSelected"
                    class="bulk-delete-btn"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none">
                        <polyline
                            points="3 6 5 6 21 6"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    Hapus ({{ selectedIds.length }})
                </button>
                <button
                    @click="
                        selectMode = false;
                        selectedIds = [];
                    "
                    class="bulk-cancel-btn"
                >
                    Batal
                </button>
            </div>
        </div>

        <!-- Notification List Card -->
        <div class="table-card">
            <!-- Loading -->
            <div v-if="loading" class="loading-cell">
                <div class="loading-inner">
                    <div class="spinner"></div>
                    <span>Memuat notifikasi...</span>
                </div>
            </div>

            <!-- Empty -->
            <div v-else-if="notifications.length === 0" class="empty-state">
                <svg
                    width="38"
                    height="38"
                    viewBox="0 0 24 24"
                    fill="none"
                    class="empty-icon"
                >
                    <path
                        d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"
                        stroke="currentColor"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                    <path
                        d="M13.73 21a2 2 0 0 1-3.46 0"
                        stroke="currentColor"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
                <p>Tidak ada notifikasi</p>
            </div>

            <!-- List -->
            <div v-else class="notif-list">
                <div
                    v-for="notification in notifications"
                    :key="notification.id"
                    @click="viewNotification(notification)"
                    :class="[
                        'notif-item',
                        !notification.read_at ? 'notif-item--unread' : '',
                        selectMode ? 'notif-item--selectable' : '',
                    ]"
                >
                    <!-- Checkbox (select mode) -->
                    <div
                        v-if="selectMode"
                        class="notif-checkbox-wrap"
                        @click.stop="toggleSelect(notification.id)"
                    >
                        <div
                            :class="[
                                'notif-checkbox',
                                isSelected(notification.id)
                                    ? 'notif-checkbox--checked'
                                    : '',
                            ]"
                        >
                            <svg
                                v-if="isSelected(notification.id)"
                                width="11"
                                height="11"
                                viewBox="0 0 24 24"
                                fill="none"
                            >
                                <polyline
                                    points="20 6 9 17 4 12"
                                    stroke="white"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                        </div>
                    </div>

                    <!-- Icon -->
                    <div
                        :class="
                            getNotifIconClass(
                                notification.type,
                                !notification.read_at,
                            )
                        "
                    >
                        <i
                            :data-feather="getTypeIcon(notification.type)"
                            class="w-5 h-5"
                        ></i>
                    </div>

                    <!-- Content -->
                    <div class="notif-content">
                        <div class="notif-top">
                            <span
                                :class="[
                                    'notif-title',
                                    !notification.read_at
                                        ? 'notif-title--unread'
                                        : '',
                                ]"
                            >
                                {{ notification.title }}
                            </span>

                            <!-- Tanggal + Titik 3 -->
                            <div class="notif-top-right">
                                <span class="notif-date">{{
                                    formatDate(notification.created_at)
                                }}</span>

                                <!-- Kebab menu -->
                                <div class="kebab-wrap" @click.stop>
                                    <button
                                        class="kebab-btn"
                                        @click="
                                            toggleMenu($event, notification.id)
                                        "
                                        :class="{
                                            'kebab-btn--active':
                                                openMenuId === notification.id,
                                        }"
                                    >
                                        <svg
                                            width="15"
                                            height="15"
                                            viewBox="0 0 24 24"
                                            fill="currentColor"
                                        >
                                            <circle cx="12" cy="5" r="1.5" />
                                            <circle cx="12" cy="12" r="1.5" />
                                            <circle cx="12" cy="19" r="1.5" />
                                        </svg>
                                    </button>

                                    <!-- Dropdown -->
                                    <transition name="dropdown-fade">
                                        <div
                                            v-if="
                                                openMenuId === notification.id
                                            "
                                            class="kebab-dropdown"
                                        >
                                            <!-- Pilih semua -->
                                            <button
                                                class="kebab-item"
                                                @click="
                                                    toggleSelectMode($event)
                                                "
                                            >
                                                <svg
                                                    width="14"
                                                    height="14"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                >
                                                    <rect
                                                        x="3"
                                                        y="3"
                                                        width="7"
                                                        height="7"
                                                        rx="1"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                    />
                                                    <rect
                                                        x="14"
                                                        y="3"
                                                        width="7"
                                                        height="7"
                                                        rx="1"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                    />
                                                    <rect
                                                        x="3"
                                                        y="14"
                                                        width="7"
                                                        height="7"
                                                        rx="1"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                    />
                                                    <rect
                                                        x="14"
                                                        y="14"
                                                        width="7"
                                                        height="7"
                                                        rx="1"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                    />
                                                </svg>
                                                Pilih Semua
                                            </button>

                                            <div class="kebab-divider"></div>

                                            <!-- Hapus -->
                                            <button
                                                class="kebab-item kebab-item--danger"
                                                @click="
                                                    askDelete(
                                                        $event,
                                                        notification.id,
                                                    )
                                                "
                                            >
                                                <svg
                                                    width="14"
                                                    height="14"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                >
                                                    <polyline
                                                        points="3 6 5 6 21 6"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                    />
                                                    <path
                                                        d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                    />
                                                    <path
                                                        d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                    />
                                                </svg>
                                                Hapus
                                            </button>
                                        </div>
                                    </transition>
                                </div>
                            </div>
                        </div>

                        <p class="notif-message">
                            {{ formatPriorityText(notification.message) }}
                        </p>

                        <div class="notif-meta">
                            <span
                                :class="[
                                    'badge',
                                    getTypeBadgeClass(notification.type),
                                ]"
                            >
                                {{ getTypeLabel(notification.type) }}
                            </span>
                            <span v-if="notification.sender" class="meta-text">
                                dari
                                <strong>{{ notification.sender.name }}</strong>
                            </span>
                            <span
                                v-if="!notification.read_at"
                                class="unread-dot"
                            ></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="pagination.last_page > 1" class="pagination-bar">
                <div class="per-page-wrap">
                    <span>Tampilkan</span>
                    <select v-model="perPage" class="per-page-select">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                    <span>data per halaman</span>
                </div>
                <div class="page-nav">
                    <button
                        @click="fetchNotifications(currentPage - 1)"
                        :disabled="currentPage === 1"
                        class="page-btn"
                    >
                        <svg
                            width="14"
                            height="14"
                            viewBox="0 0 24 24"
                            fill="none"
                        >
                            <polyline
                                points="15 18 9 12 15 6"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </button>
                    <span class="page-info"
                        >Halaman
                        <strong>{{ pagination.current_page }}</strong> dari
                        <strong>{{ pagination.last_page }}</strong></span
                    >
                    <button
                        @click="fetchNotifications(currentPage + 1)"
                        :disabled="currentPage === pagination.last_page"
                        class="page-btn"
                    >
                        <svg
                            width="14"
                            height="14"
                            viewBox="0 0 24 24"
                            fill="none"
                        >
                            <polyline
                                points="9 18 15 12 9 6"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- ── Modal Konfirmasi Hapus ── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div
                    v-if="showDeleteConfirm"
                    class="modal-overlay"
                    @click.self="cancelDelete"
                >
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <svg
                                class="confirm-icon-circle"
                                viewBox="0 0 100 100"
                                fill="none"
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
                            <div class="confirm-icon-inner">
                                <svg
                                    class="confirm-icon-svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="#ef4444"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <polyline points="3 6 5 6 21 6" />
                                    <path
                                        d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                                    />
                                    <line x1="10" y1="11" x2="10" y2="17" />
                                    <line x1="14" y1="11" x2="14" y2="17" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Hapus Notifikasi?</h2>
                        <p class="confirm-text">
                            <template v-if="deleteTarget !== null"
                                >Notifikasi ini akan dihapus permanen.</template
                            >
                            <template v-else
                                >{{ selectedIds.length }} notifikasi yang
                                dipilih akan dihapus permanen.</template
                            >
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="cancelDelete"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedDelete"
                                class="btn-confirm-yes btn-confirm-yes--red"
                            >
                                Ya, Hapus!
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- ── Modal Sukses Custom ── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div v-if="showSuccessModal" class="modal-overlay">
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <svg
                                class="confirm-icon-circle"
                                viewBox="0 0 100 100"
                                fill="none"
                            >
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="46"
                                    stroke="#16a34a"
                                    stroke-width="4"
                                    stroke-dasharray="289"
                                    stroke-dashoffset="289"
                                    class="circle-draw"
                                />
                            </svg>
                            <div class="confirm-icon-inner">
                                <svg
                                    class="confirm-icon-svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="#16a34a"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Berhasil!</h2>
                        <p class="confirm-text">{{ successMessage }}</p>
                        <div class="confirm-actions confirm-actions--center">
                            <button
                                @click="closeSuccessModal"
                                class="btn-confirm-yes btn-confirm-yes--green"
                            >
                                OK
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- Detail Modal -->
        <teleport to="body">
            <div
                v-if="showDetailModal && selectedNotification"
                class="modal-overlay"
                @click.self="showDetailModal = false"
            >
                <div class="modal-box">
                    <div class="modal-header">
                        <div class="modal-header-left">
                            <div
                                :class="[
                                    'modal-icon',
                                    getTypeBadgeClass(
                                        selectedNotification.type,
                                    ).replace('badge--', 'modal-icon--'),
                                ]"
                            >
                                <i
                                    :data-feather="
                                        getTypeIcon(selectedNotification.type)
                                    "
                                    class="w-5 h-5"
                                ></i>
                            </div>
                            <div>
                                <h3 class="modal-title">
                                    {{ selectedNotification.title }}
                                </h3>
                                <p class="modal-subtitle">
                                    {{
                                        getTypeLabel(selectedNotification.type)
                                    }}
                                </p>
                            </div>
                        </div>
                        <button
                            @click="showDetailModal = false"
                            class="modal-close"
                        >
                            <svg
                                width="17"
                                height="17"
                                viewBox="0 0 24 24"
                                fill="none"
                            >
                                <line
                                    x1="18"
                                    y1="6"
                                    x2="6"
                                    y2="18"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                />
                                <line
                                    x1="6"
                                    y1="6"
                                    x2="18"
                                    y2="18"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                />
                            </svg>
                        </button>
                    </div>
                    <div class="modal-divider"></div>
                    <div class="modal-body">
                        <div
                            class="info-block"
                            v-if="selectedNotification.sender"
                        >
                            <div class="info-row">
                                <div class="info-avatar">
                                    {{
                                        selectedNotification.sender.name
                                            ?.charAt(0)
                                            .toUpperCase()
                                    }}
                                </div>
                                <div>
                                    <p class="info-label">Dari</p>
                                    <p class="info-name">
                                        {{ selectedNotification.sender.name }}
                                    </p>
                                    <p class="info-email">
                                        {{ selectedNotification.sender.email }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="message-block">
                            <p class="message-label">Pesan</p>
                            <p class="message-text">
                                {{ formatPriorityText(selectedNotification.message) }}
                            </p>
                        </div>
                        <div
                            v-if="selectedNotification.attachments?.length"
                            class="attachment-block"
                        >
                            <p class="message-label">Lampiran</p>
                            <div class="attachment-grid">
                                <div
                                    v-for="attachment in selectedNotification.attachments"
                                    :key="attachment.id"
                                    @click="openAttachment(attachment)"
                                    class="attachment-item"
                                >
                                    <div class="attachment-icon">
                                        <svg
                                            width="18"
                                            height="18"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                        >
                                            <path
                                                d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                            <polyline
                                                points="14 2 14 8 20 8"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </div>
                                    <div class="attachment-info">
                                        <p class="attachment-name">
                                            {{ attachment.file_name }}
                                        </p>
                                        <p class="attachment-size">
                                            {{
                                                (
                                                    attachment.file_size / 1024
                                                ).toFixed(1)
                                            }}
                                            KB
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="meta-block">
                            <div class="meta-row">
                                <svg
                                    width="13"
                                    height="13"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="18"
                                        rx="2"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    />
                                    <line
                                        x1="16"
                                        y1="2"
                                        x2="16"
                                        y2="6"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                    <line
                                        x1="8"
                                        y1="2"
                                        x2="8"
                                        y2="6"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                    <line
                                        x1="3"
                                        y1="10"
                                        x2="21"
                                        y2="10"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    />
                                </svg>
                                {{
                                    formatDate(selectedNotification.created_at)
                                }}
                            </div>
                        </div>
                    </div>
                    <div class="modal-divider"></div>
                    <div class="modal-footer">
                        <button
                            @click="showDetailModal = false"
                            class="btn-cancel"
                        >
                            Tutup
                        </button>
                        <button
                            v-if="
                                selectedNotification.related_type ===
                                'App\\Models\\Ticket'
                            "
                            @click="goToTicket"
                            class="btn-submit"
                        >
                            <svg
                                width="14"
                                height="14"
                                viewBox="0 0 24 24"
                                fill="none"
                            >
                                <path
                                    d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            Buka Detail Tiket
                        </button>
                        <button
                            v-else-if="selectedNotification.type === 'new_user'"
                            @click="
                                router.push({ name: 'admin.verification' });
                                showDetailModal = false;
                            "
                            class="btn-submit"
                        >
                            <svg
                                width="14"
                                height="14"
                                viewBox="0 0 24 24"
                                fill="none"
                            >
                                <path
                                    d="M22 11.08V12a10 10 0 1 1-5.93-9.14"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                                <polyline
                                    points="22 4 12 14.01 9 11.01"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            Lihat Verifikasi User
                        </button>
                    </div>
                </div>
            </div>
        </teleport>
    </div>
</template>

<style scoped>
/* ===== Base ===== */
.page-wrap {
    padding: 32px;
    font-family: "Inter", "Segoe UI", sans-serif;
    color: #1e293b;
    max-width: 1400px;
    margin: 0 auto;
}

/* ===== Stats ===== */
.notif-stats-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 20px;
}
@media (max-width: 600px) {
    .notif-stats-row {
        grid-template-columns: 1fr;
    }
}
.notif-scard {
    border-radius: 10px;
    padding: 18px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition:
        filter 0.15s,
        transform 0.15s;
}
.notif-scard:hover {
    filter: brightness(1.07);
    transform: translateY(-2px);
}
.notif-scard--total {
    background: linear-gradient(180deg, #1d4ed8 0%, #60a5fa 100%);
}
.notif-scard--unread {
    background: linear-gradient(180deg, #991b1b 0%, #fca5a5 100%);
}
.notif-scard--read {
    background: linear-gradient(180deg, #065f46 0%, #6ee7b7 100%);
}
.notif-scard__label {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.6px;
    color: rgba(255, 255, 255, 0.85);
    margin-bottom: 8px;
}
.notif-scard__val {
    font-size: 36px;
    font-weight: 900;
    color: white;
    line-height: 1;
}
.notif-scard__icon {
    width: 44px;
    height: 44px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: rgba(255, 255, 255, 0.9);
}

/* ===== Page Header ===== */
.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 12px;
}
.page-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.page-icon {
    width: 46px;
    height: 46px;
    background: #1d4ed8;
    color: white;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(29, 78, 216, 0.25);
}
.page-title {
    font-size: 22px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
    line-height: 1.2;
}
.page-subtitle {
    font-size: 13px;
    color: #64748b;
    margin: 3px 0 0;
}

/* ===== Filter Card ===== */
.filter-card {
    background: white;
    border: 1px solid #e8edf3;
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 20px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
}
.filter-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr 1fr;
    gap: 12px;
}
@media (max-width: 700px) {
    .filter-grid {
        grid-template-columns: 1fr;
    }
}
.search-wrap {
    position: relative;
}
.search-icon-svg {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}
.filter-input {
    width: 100%;
    padding: 9px 13px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    font-size: 13.5px;
    color: #1e293b;
    background: white;
    outline: none;
    transition:
        border-color 0.2s,
        box-shadow 0.2s;
    box-sizing: border-box;
}
.filter-input--search {
    padding-left: 34px;
}
.filter-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}
.select-wrap {
    position: relative;
}
.select-icon {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    z-index: 1;
}
.filter-select {
    width: 100%;
    padding: 9px 34px 9px 32px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    font-size: 13.5px;
    color: #1e293b;
    background: white;
    outline: none;
    appearance: none;
    cursor: pointer;
    transition:
        border-color 0.2s,
        box-shadow 0.2s;
    box-sizing: border-box;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 13px;
}
.filter-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* ===== Bulk Bar ===== */
.bulk-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 16px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 10px;
    margin-bottom: 12px;
    gap: 12px;
    flex-wrap: wrap;
}
.bulk-bar-left {
    display: flex;
    align-items: center;
    gap: 10px;
}
.bulk-checkbox-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    user-select: none;
}
.bulk-checkbox {
    width: 16px;
    height: 16px;
    accent-color: #1d4ed8;
    cursor: pointer;
}
.bulk-checkbox-label {
    font-size: 13px;
    font-weight: 600;
    color: #1d4ed8;
}
.bulk-bar-right {
    display: flex;
    align-items: center;
    gap: 8px;
}
.bulk-read-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    background: #0f766e;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    transition:
        background 0.2s,
        box-shadow 0.2s,
        transform 0.15s;
    position: relative;
    overflow: hidden;
}
.bulk-read-btn::after {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(255, 255, 255, 0);
    transition: background 0.2s;
    border-radius: 8px;
}
.bulk-read-btn:hover {
    background: #0d9488;
    box-shadow: 0 4px 14px rgba(13, 148, 136, 0.45);
    transform: translateY(-1px);
}
.bulk-read-btn:hover::after {
    background: rgba(255, 255, 255, 0.08);
}
.bulk-read-btn:active {
    transform: translateY(0);
    box-shadow: 0 2px 6px rgba(13, 148, 136, 0.3);
}
.bulk-delete-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    background: #ef4444;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    transition:
        background 0.2s,
        box-shadow 0.2s,
        transform 0.15s;
    position: relative;
    overflow: hidden;
}
.bulk-delete-btn::after {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(255, 255, 255, 0);
    transition: background 0.2s;
    border-radius: 8px;
}
.bulk-delete-btn:hover {
    background: #f87171;
    box-shadow: 0 4px 14px rgba(239, 68, 68, 0.45);
    transform: translateY(-1px);
}
.bulk-delete-btn:hover::after {
    background: rgba(255, 255, 255, 0.08);
}
.bulk-delete-btn:active {
    transform: translateY(0);
    box-shadow: 0 2px 6px rgba(239, 68, 68, 0.3);
}
.bulk-cancel-btn {
    padding: 7px 14px;
    background: white;
    color: #475569;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.bulk-cancel-btn:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}

/* ===== Table Card ===== */
.table-card {
    background: white;
    border-radius: 14px;
    border: 1px solid #e8edf3;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

/* ===== Loading / Empty ===== */
.loading-cell {
    padding: 56px 20px;
    text-align: center;
}
.loading-inner {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: #64748b;
    font-size: 13.5px;
}
.spinner {
    width: 20px;
    height: 20px;
    border: 2px solid #e2e8f0;
    border-top-color: #1d4ed8;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    flex-shrink: 0;
}
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}
.empty-state {
    padding: 60px 20px;
    text-align: center;
    color: #94a3b8;
    font-size: 14px;
}
.empty-icon {
    margin: 0 auto 12px;
    display: block;
    opacity: 0.3;
}

/* ===== Notif List ===== */
.notif-item {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 16px 20px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s;
}
.notif-item:last-child {
    border-bottom: none;
}
.notif-item:hover {
    background: #f8fafc;
}
.notif-item--unread {
    background: #f0f7ff;
}
.notif-item--unread:hover {
    background: #e8f0fe;
}
.notif-item--selectable {
    user-select: none;
}

/* Checkbox dalam list */
.notif-checkbox-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    padding-top: 2px;
}
.notif-checkbox {
    width: 18px;
    height: 18px;
    border: 2px solid #cbd5e1;
    border-radius: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s;
    background: white;
    flex-shrink: 0;
}
.notif-checkbox--checked {
    background: #1d4ed8;
    border-color: #1d4ed8;
}

/* Notif Icon */
.notif-icon {
    width: 42px;
    height: 42px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.notif-icon--read {
    background: #f1f5f9;
    color: #64748b;
}
.notif-icon--blue {
    background: #dbeafe;
    color: #1d4ed8;
}
.notif-icon--purple {
    background: #ede9fe;
    color: #6d28d9;
}
.notif-icon--yellow {
    background: #fef9c3;
    color: #92400e;
}
.notif-icon--teal {
    background: #ccfbf1;
    color: #0f766e;
}
.notif-icon--orange {
    background: #ffedd5;
    color: #c2410c;
}

/* Notif Content */
.notif-content {
    flex: 1;
    min-width: 0;
}
.notif-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 5px;
}
.notif-title {
    font-size: 13.5px;
    font-weight: 500;
    color: #374151;
    line-height: 1.4;
}
.notif-title--unread {
    font-weight: 700;
    color: #0f172a;
}

/* Tanggal + kebab di kanan */
.notif-top-right {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}
.notif-date {
    font-size: 11.5px;
    color: #94a3b8;
    white-space: nowrap;
    margin-top: 1px;
}

/* ── Kebab menu ── */
.kebab-wrap {
    position: relative;
}
.kebab-btn {
    width: 28px;
    height: 28px;
    border: none;
    background: transparent;
    color: #94a3b8;
    border-radius: 7px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition:
        background 0.15s,
        color 0.15s;
}
.kebab-btn:hover,
.kebab-btn--active {
    background: #f1f5f9;
    color: #475569;
}
.kebab-dropdown {
    position: absolute;
    right: 0;
    top: calc(100% + 6px);
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    min-width: 170px;
    z-index: 1000;
    overflow: hidden;
}
.kebab-item {
    display: flex;
    align-items: center;
    gap: 9px;
    width: 100%;
    padding: 9px 14px;
    background: none;
    border: none;
    font-size: 13px;
    color: #374151;
    cursor: pointer;
    text-align: left;
    transition:
        background 0.12s,
        color 0.12s;
    white-space: nowrap;
}
.kebab-item:hover {
    background: #f8fafc;
    color: #0f172a;
}
.kebab-item--danger {
    color: #dc2626;
}
.kebab-item--danger:hover {
    background: #fef2f2;
    color: #b91c1c;
}
.kebab-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 3px 0;
}

/* Dropdown transition */
.dropdown-fade-enter-active {
    transition:
        opacity 0.12s ease,
        transform 0.12s ease;
}
.dropdown-fade-leave-active {
    transition:
        opacity 0.1s ease,
        transform 0.1s ease;
}
.dropdown-fade-enter-from {
    opacity: 0;
    transform: translateY(-6px) scale(0.97);
}
.dropdown-fade-leave-to {
    opacity: 0;
    transform: translateY(-4px) scale(0.98);
}

.notif-message {
    font-size: 13px;
    color: #64748b;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    margin: 0 0 8px;
    line-height: 1.5;
}
.notif-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.meta-text {
    font-size: 12px;
    color: #64748b;
}
.meta-text strong {
    color: #374151;
}
.unread-dot {
    width: 7px;
    height: 7px;
    background: #1d4ed8;
    border-radius: 50%;
    flex-shrink: 0;
}

/* ===== Badges ===== */
.badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}
.badge--blue {
    background: #dbeafe;
    color: #1d4ed8;
}
.badge--purple {
    background: #ede9fe;
    color: #6d28d9;
}
.badge--yellow {
    background: #fef9c3;
    color: #92400e;
}
.badge--teal {
    background: #ccfbf1;
    color: #0f766e;
}
.badge--orange {
    background: #ffedd5;
    color: #c2410c;
}
.badge--gray {
    background: #f1f5f9;
    color: #475569;
}

/* ===== Pagination ===== */
.pagination-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 20px;
    border-top: 1px solid #f1f5f9;
    flex-wrap: wrap;
    gap: 12px;
}
.per-page-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: #64748b;
}
.per-page-select {
    padding: 5px 8px;
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    font-size: 13px;
    outline: none;
    color: #1e293b;
    background: white;
}
.page-nav {
    display: flex;
    align-items: center;
    gap: 10px;
}
.page-info {
    font-size: 13px;
    color: #64748b;
}
.page-info strong {
    color: #1e293b;
}
.page-btn {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    background: white;
    cursor: pointer;
    color: #475569;
    transition: all 0.15s;
}
.page-btn:hover:not(:disabled) {
    background: #f1f5f9;
    border-color: #cbd5e1;
}
.page-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

/* ===== Modal Overlay ===== */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(3px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 20px;
}

/* ===== Modal Konfirmasi ===== */
.confirm-modal-box {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 380px;
    padding: 40px 28px 32px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
    animation: modalIn 0.25s ease;
}
@keyframes modalIn {
    from {
        opacity: 0;
        transform: translateY(-10px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}
.confirm-icon-wrap {
    position: relative;
    width: 90px;
    height: 90px;
    margin: 0 auto 20px;
}
.confirm-icon-circle {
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
.confirm-icon-inner {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.confirm-icon-svg {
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
.confirm-title {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 8px;
    animation: fadeUp 0.3s ease forwards 0.4s;
    opacity: 0;
    transform: translateY(8px);
}
.confirm-text {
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
.confirm-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    animation: fadeUp 0.3s ease forwards 0.55s;
    opacity: 0;
    transform: translateY(8px);
}
.confirm-actions--center {
    justify-content: center;
}
.btn-confirm-cancel {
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
.btn-confirm-cancel:hover {
    background: #475569;
}
.btn-confirm-yes {
    flex: 1;
    padding: 11px 0;
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.btn-confirm-yes--red {
    background: #ef4444;
}
.btn-confirm-yes--red:hover {
    background: #dc2626;
}
.btn-confirm-yes--green {
    background: #16a34a;
    min-width: 100px;
    max-width: 140px;
    flex: none;
    padding: 11px 32px;
}
.btn-confirm-yes--green:hover {
    background: #15803d;
}

/* ===== Modal Detail ===== */
.modal-box {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 560px;
    max-height: 90vh;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
    display: flex;
    flex-direction: column;
    animation: modalIn 0.2s ease;
}
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 22px 0;
    gap: 12px;
    flex-shrink: 0;
}
.modal-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.modal-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.modal-icon--blue {
    background: #dbeafe;
    color: #1d4ed8;
}
.modal-icon--purple {
    background: #ede9fe;
    color: #6d28d9;
}
.modal-icon--yellow {
    background: #fef9c3;
    color: #92400e;
}
.modal-icon--teal {
    background: #ccfbf1;
    color: #0f766e;
}
.modal-icon--orange {
    background: #ffedd5;
    color: #c2410c;
}
.modal-icon--gray {
    background: #f1f5f9;
    color: #475569;
}
.modal-title {
    font-size: 15.5px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.modal-subtitle {
    font-size: 12px;
    color: #64748b;
    margin: 2px 0 0;
}
.modal-close {
    background: none;
    border: none;
    cursor: pointer;
    color: #94a3b8;
    padding: 4px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    transition:
        color 0.15s,
        background 0.15s;
}
.modal-close:hover {
    color: #475569;
    background: #f1f5f9;
}
.modal-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 18px 0 0;
    flex-shrink: 0;
}
.modal-body {
    padding: 18px 22px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex: 1;
}
.info-block {
    background: #f8fafc;
    border: 1px solid #e8edf3;
    border-radius: 10px;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.info-row {
    display: flex;
    align-items: center;
    gap: 11px;
}
.info-avatar {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: white;
    font-weight: 700;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.info-label {
    font-size: 11px;
    color: #94a3b8;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin: 0;
}
.info-name {
    font-size: 13.5px;
    font-weight: 600;
    color: #0f172a;
    margin: 1px 0 0;
}
.info-email {
    font-size: 12px;
    color: #64748b;
    margin: 1px 0 0;
}
.message-label {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin: 0 0 8px;
}
.message-text {
    font-size: 13.5px;
    color: #374151;
    line-height: 1.7;
    white-space: pre-line;
    margin: 0;
}
.attachment-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}
.attachment-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    background: #f8fafc;
    border: 1px solid #e8edf3;
    border-radius: 9px;
    cursor: pointer;
    transition: all 0.15s;
}
.attachment-item:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
}
.attachment-icon {
    width: 34px;
    height: 34px;
    background: #dbeafe;
    color: #1d4ed8;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.attachment-name {
    font-size: 12.5px;
    font-weight: 600;
    color: #0f172a;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.attachment-size {
    font-size: 11px;
    color: #94a3b8;
    margin-top: 1px;
}
.meta-block {
    padding: 10px 14px;
    background: #f8fafc;
    border: 1px solid #e8edf3;
    border-radius: 9px;
}
.meta-row {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 12px;
    color: #64748b;
}
.modal-footer {
    display: flex;
    gap: 10px;
    padding: 16px 22px 20px;
    justify-content: flex-end;
    flex-shrink: 0;
}
.btn-cancel {
    padding: 10px 18px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: white;
    color: #475569;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.btn-cancel:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}
.btn-submit {
    padding: 10px 18px;
    background: #1d4ed8;
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 7px;
    transition: background 0.2s;
}
.btn-submit:hover {
    background: #1e40af;
}

/* ===== Transisi ===== */
.confirm-fade-enter-active {
    transition: opacity 0.2s ease;
}
.confirm-fade-leave-active {
    transition: opacity 0.15s ease;
}
.confirm-fade-enter-from,
.confirm-fade-leave-to {
    opacity: 0;
}
</style>
