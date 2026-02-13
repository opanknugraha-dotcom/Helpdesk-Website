<script setup>
import { ref, onMounted, computed, nextTick, watch } from "vue";
import axios from "@/plugins/axios";
import { DateTime } from "luxon";
import { useRouter } from "vue-router";
import feather from "feather-icons";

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

const fetchNotifications = async (page = 1) => {
    loading.value = true;
    try {
        const params = {
            page,
            per_page: perPage.value,
            search: searchQuery.value,
            type: typeFilter.value,
            date_filter: dateFilter.value,
        };

        const response = await axios.get("/notifications", { params });
        notifications.value = response.data.data.data;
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
    try {
        const response = await axios.get(`/notifications/${notification.id}`);
        selectedNotification.value = response.data.data;
        showDetailModal.value = true;

        await fetchNotifications(pagination.value.current_page);

        await nextTick();
        feather.replace();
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
            name: "app.ticket.detail",
            params: { code: ticket.code },
        });
        showDetailModal.value = false;
    }
};

const formatDate = (date) => {
    if (!date) return "-";
    try {
        return DateTime.fromISO(date).toFormat("dd MMMM yyyy, HH:mm");
    } catch (e) {
        console.error("Date parsing error:", e);
        return "-";
    }
};

const getTypeLabel = (type) => {
    const labels = {
        ticket_reply: "Balasan Tiket",
        ticket_status: "Update Status",
        verification: "Verifikasi Akun",
        new_ticket: "Tiket Baru",
    };
    return labels[type] || type;
};

const getTypeColor = (type) => {
    const colors = {
        ticket_reply: "purple",
        ticket_status: "yellow",
        verification: "green",
        new_ticket: "blue",
    };
    return colors[type] || "gray";
};

const getTypeIcon = (type) => {
    const icons = {
        ticket_reply: "message-square",
        ticket_status: "refresh-cw",
        verification: "check-circle",
        new_ticket: "file-text",
    };
    return icons[type] || "bell";
};

const openAttachment = (attachment) => {
    const url = `/storage/${attachment.file_path}`;
    window.open(url, "_blank");
};

// Per Page Selector
const perPageOptions = [10, 20, 50];

// Watchers
watch([searchQuery, typeFilter, dateFilter, perPage], () => {
    currentPage.value = 1;
    fetchNotifications();
});

onMounted(() => {
    fetchNotifications();
    feather.replace();
});

watch(showDetailModal, async () => {
    await nextTick();
    feather.replace();
});
</script>

<template>
    <div class="p-6">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Notifikasi</h2>
            <p class="text-sm text-gray-600 mt-1">
                Lihat semua notifikasi Anda
            </p>
        </div>

        <!-- Filters -->
        <div
            class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6"
        >
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2"
                        >Pencarian</label
                    >
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari judul, pesan, atau user..."
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
                    />
                </div>

                <!-- Type Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2"
                        >Tipe Notifikasi</label
                    >
                    <select
                        v-model="typeFilter"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="verification">Verifikasi Akun</option>
                        <option value="ticket_reply">Balasan Tiket</option>
                        <option value="ticket_status">Update Status</option>
                        <option value="new_ticket">Tiket Baru</option>
                    </select>
                </div>

                <!-- Date Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2"
                        >Filter Tanggal</label
                    >
                    <select
                        v-model="dateFilter"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
                    >
                        <option value="">Semua Tanggal</option>
                        <option value="today">Hari Ini</option>
                        <option value="week">Minggu Ini</option>
                        <option value="month">Bulan Ini</option>
                        <option value="year">Tahun Ini</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Per Page Selector -->
        <div class="flex justify-end mb-4">
            <div
                class="flex items-center gap-2 text-sm text-gray-600 bg-white px-4 py-2 rounded-lg border border-gray-100 shadow-sm"
            >
                <span>Tampilkan</span>
                <select
                    v-model="perPage"
                    class="px-2 py-1 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                >
                    <option
                        v-for="option in perPageOptions"
                        :key="option"
                        :value="option"
                    >
                        {{ option }}
                    </option>
                </select>
                <span>data</span>
            </div>
        </div>

        <!-- Notifications List -->
        <div
            class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden"
        >
            <!-- Loading State -->
            <div v-if="loading" class="p-12 text-center">
                <div
                    class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"
                ></div>
                <p class="mt-4 text-gray-600">Memuat notifikasi...</p>
            </div>

            <!-- Empty State -->
            <div
                v-else-if="notifications.length === 0"
                class="p-12 text-center text-gray-500"
            >
                <i
                    data-feather="inbox"
                    class="w-12 h-12 mx-auto mb-4 text-gray-300"
                ></i>
                <p>Tidak ada notifikasi</p>
            </div>

            <!-- List Notifikasi -->
            <div v-else class="divide-y divide-gray-100">
                <div
                    v-for="notification in notifications"
                    :key="notification.id"
                    @click="viewNotification(notification)"
                    :class="[
                        'p-4 hover:bg-gray-50 cursor-pointer transition-colors',
                        !notification.read_at ? 'bg-blue-50' : '',
                    ]"
                >
                    <div class="flex items-start gap-4">
                        <!-- Icon -->
                        <div
                            :class="[
                                'flex-shrink-0 w-12 h-12 rounded-full flex items-center justify-center',
                                !notification.read_at
                                    ? 'bg-blue-100'
                                    : 'bg-gray-100',
                            ]"
                        >
                            <i
                                :data-feather="getTypeIcon(notification.type)"
                                :class="[
                                    'w-6 h-6',
                                    !notification.read_at
                                        ? 'text-blue-600'
                                        : 'text-gray-600',
                                ]"
                            ></i>
                        </div>

                        <!-- Content -->
                        <div class="flex-1 min-w-0">
                            <div
                                class="flex items-start justify-between gap-2 mb-1"
                            >
                                <h4
                                    :class="[
                                        'text-sm',
                                        !notification.read_at
                                            ? 'font-semibold text-gray-900'
                                            : 'font-medium text-gray-700',
                                    ]"
                                >
                                    {{ notification.title }}
                                </h4>
                                <span
                                    class="text-xs text-gray-400 flex-shrink-0"
                                >
                                    {{ formatDate(notification.created_at) }}
                                </span>
                            </div>

                            <p class="text-sm text-gray-600 line-clamp-2 mb-2">
                                {{ notification.message }}
                            </p>

                            <div class="flex items-center gap-2 flex-wrap">
                                <span
                                    :class="[
                                        'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium',
                                        `bg-${getTypeColor(notification.type)}-100 text-${getTypeColor(notification.type)}-700`,
                                    ]"
                                >
                                    {{ getTypeLabel(notification.type) }}
                                </span>

                                <span
                                    v-if="notification.sender"
                                    class="text-xs text-gray-500"
                                >
                                    dari {{ notification.sender.name }}
                                </span>

                                <span
                                    v-if="
                                        notification.user &&
                                        notification.user.id !==
                                            notification.sender?.id
                                    "
                                    class="text-xs text-gray-500"
                                >
                                    untuk {{ notification.user.name }}
                                </span>

                                <span
                                    v-if="!notification.read_at"
                                    class="w-2 h-2 bg-blue-600 rounded-full"
                                ></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination & Per Page -->
            <div
                v-if="pagination.last_page > 1"
                class="p-4 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-4"
            >
                <!-- Per Page -->
                <div class="flex items-center gap-2 text-sm text-gray-600">
                    <span>Tampilkan</span>
                    <select
                        v-model="perPage"
                        class="px-2 py-1 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
                    >
                        <option
                            v-for="option in perPageOptions"
                            :key="option"
                            :value="option"
                        >
                            {{ option }}
                        </option>
                    </select>
                    <span>data</span>
                </div>

                <!-- Pagination Controls -->
                <div class="flex items-center gap-2">
                    <button
                        @click="fetchNotifications(currentPage - 1)"
                        :disabled="currentPage === 1"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <i data-feather="chevron-left" class="w-4 h-4"></i>
                    </button>

                    <span class="text-sm text-gray-600">
                        Halaman {{ pagination.current_page }} dari
                        {{ pagination.last_page }}
                    </span>

                    <button
                        @click="fetchNotifications(currentPage + 1)"
                        :disabled="currentPage === pagination.last_page"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <i data-feather="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>
        <!-- Detail Modal -->
        <div
            v-if="showDetailModal && selectedNotification"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
            @click.self="showDetailModal = false"
        >
            <div
                class="bg-white rounded-xl max-w-2xl w-full max-h-[90vh] overflow-hidden shadow-xl"
            >
                <!-- Modal Header -->
                <div
                    class="flex items-center justify-between p-6 border-b border-gray-100"
                >
                    <h3 class="text-lg font-semibold text-gray-800">
                        {{ selectedNotification.title }}
                    </h3>
                    <button
                        @click="showDetailModal = false"
                        class="text-gray-400 hover:text-gray-600 transition-colors"
                    >
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="p-6 overflow-y-auto max-h-[calc(90vh-200px)]">
                    <!-- Sender & Receiver Info -->
                    <div class="mb-4 p-4 bg-gray-50 rounded-lg space-y-3">
                        <!-- Pengirim (Sender) -->
                        <div v-if="selectedNotification.sender">
                            <p class="text-sm text-gray-600">
                                Dari:
                                <span class="font-semibold text-gray-900">{{
                                    selectedNotification.sender.name
                                }}</span>
                            </p>
                            <p class="text-xs text-gray-500">
                                {{ selectedNotification.sender.email }}
                            </p>
                        </div>

                        <!-- Penerima (User/Receiver) -->
                        <div
                            v-if="
                                selectedNotification.user &&
                                selectedNotification.user.id !==
                                    selectedNotification.sender?.id
                            "
                        >
                            <p class="text-sm text-gray-600">
                                Untuk:
                                <span class="font-semibold text-gray-900">{{
                                    selectedNotification.user.name
                                }}</span>
                            </p>
                            <p class="text-xs text-gray-500">
                                {{ selectedNotification.user.email }}
                            </p>
                        </div>
                    </div>

                    <!-- Message -->
                    <div class="mb-4">
                        <p
                            class="text-sm text-gray-600 whitespace-pre-line leading-relaxed"
                        >
                            {{ selectedNotification.message }}
                        </p>
                    </div>

                    <!-- Attachments -->
                    <div
                        v-if="
                            selectedNotification.attachments &&
                            selectedNotification.attachments.length
                        "
                        class="mb-4"
                    >
                        <h5 class="text-sm font-semibold text-gray-700 mb-3">
                            Lampiran
                        </h5>
                        <div class="grid grid-cols-2 gap-3">
                            <div
                                v-for="attachment in selectedNotification.attachments"
                                :key="attachment.id"
                                @click="openAttachment(attachment)"
                                class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 cursor-pointer transition-colors border border-gray-100 hover:border-gray-200"
                            >
                                <div
                                    class="flex-shrink-0 w-10 h-10 flex items-center justify-center bg-gray-200 rounded"
                                >
                                    <i
                                        data-feather="file"
                                        class="w-5 h-5 text-gray-600"
                                    ></i>
                                </div>
                                <div class="ml-3 flex-1 min-w-0">
                                    <p
                                        class="text-sm font-medium text-gray-700 truncate"
                                    >
                                        {{ attachment.file_name }}
                                    </p>
                                    <p class="text-xs text-gray-500">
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

                    <!-- Metadata -->
                    <div
                        class="text-xs text-gray-500 space-y-1 bg-gray-50 p-3 rounded-lg"
                    >
                        <p>
                            Tanggal:
                            {{ formatDate(selectedNotification.created_at) }}
                        </p>
                        <p>
                            Tipe: {{ getTypeLabel(selectedNotification.type) }}
                        </p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-6 border-t border-gray-100 bg-gray-50">
                    <button
                        v-if="
                            selectedNotification.related_type ===
                            'App\\Models\\Ticket'
                        "
                        @click="goToTicket"
                        class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Buka Detail Tiket
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

.animate-spin {
    animation: spin 1s linear infinite;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.transition-colors {
    transition: all 0.2s ease-in-out;
}

.overflow-y-auto::-webkit-scrollbar {
    width: 6px;
}

.overflow-y-auto::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

.hover\:bg-gray-50:hover {
    background-color: #f9fafb;
}

button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

select {
    cursor: pointer;
    background-color: white;
}

select:focus {
    outline: none;
    border-color: #3b82f6;
    ring: 1px solid #3b82f6;
}

.shadow-sm {
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
}

@media (max-width: 640px) {
    .p-6 {
        padding: 1rem;
    }

    .grid-cols-1 {
        grid-template-columns: 1fr;
    }

    .flex-col {
        flex-direction: column;
    }

    .gap-4 {
        gap: 1rem;
    }
}
</style>
