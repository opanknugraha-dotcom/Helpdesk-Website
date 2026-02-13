<script setup>
import { ref, onMounted, computed, nextTick, watch } from "vue";
import { useNotificationStore } from "@/stores/notification";
import { useRouter } from "vue-router";
import { storeToRefs } from "pinia";
import { DateTime } from "luxon";
import { useAuthStore } from "@/stores/auth";
import feather from "feather-icons";

const notificationStore = useNotificationStore();
const authStore = useAuthStore();
const { groupedNotifications, unreadCount, loading } =
    storeToRefs(notificationStore);
const router = useRouter();

const showDropdown = ref(false);
const searchQuery = ref("");
const dateFilter = ref("");
const selectedGroup = ref(null);
const groupDetails = ref([]);

// Check if current user is admin
const isAdmin = computed(() => authStore.user?.role === "admin");

const filteredNotifications = computed(() => {
    let filtered = groupedNotifications.value;

    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(
            (n) =>
                n.title.toLowerCase().includes(query) ||
                n.latest_message.toLowerCase().includes(query),
        );
    }

    return filtered;
});

const fetchUnreadCount = async () => {
    await notificationStore.fetchUnreadCount();
};

const fetchNotifications = async () => {
    await notificationStore.fetchGroupedNotifications();
};

const toggleDropdown = () => {
    showDropdown.value = !showDropdown.value;
    if (showDropdown.value) {
        fetchNotifications();
    }
};

const handleDateFilter = async (filter) => {
    dateFilter.value = filter;
    await notificationStore.fetchGroupedNotifications({ date_filter: filter });
};

const viewGroupDetails = async (notification) => {
    try {
        groupDetails.value = await notificationStore.fetchGroupDetails(
            notification.related_type,
            notification.related_id,
            notification.type,
        );
        selectedGroup.value = notification;
    } catch (error) {
        console.error("Failed to load group details:", error);
    }
};

const closeGroupDetails = () => {
    selectedGroup.value = null;
    groupDetails.value = [];
};

const handleNotificationClick = async (notification) => {
    showDropdown.value = false;

    if (
        notification.type === "ticket_reply" ||
        notification.type === "ticket_status" ||
        notification.type === "new_ticket"
    ) {
        try {
            router.push({
                name: "app.ticket.detail",
                params: { code: notification.related_id },
            });
        } catch (error) {
            console.error("Failed to navigate:", error);
        }
    }
};

const markAllAsRead = async () => {
    await notificationStore.markAllAsRead();
};

const formatDate = (date) => {
    const dt = DateTime.fromISO(date);
    const now = DateTime.now();

    if (dt.hasSame(now, "day")) {
        return dt.toFormat("HH:mm");
    } else if (dt.hasSame(now.minus({ days: 1 }), "day")) {
        return "Kemarin";
    } else if (dt > now.minus({ days: 7 })) {
        return dt.toFormat("EEEE");
    } else {
        return dt.toFormat("dd MMM");
    }
};

const getNotificationIcon = (type) => {
    const icons = {
        ticket_reply: "message-square",
        ticket_status: "refresh-cw",
        new_ticket: "file-text",
        verification: "check-circle",
        verification_done: "user-check",
        new_user: "user-plus",
    };
    return icons[type] || "bell";
};

const getNotificationColor = (type) => {
    const colors = {
        ticket_reply: "blue",
        ticket_status: "yellow",
        new_ticket: "purple",
        verification: "green",
        verification_done: "emerald",
        new_user: "indigo",
    };
    return colors[type] || "gray";
};

onMounted(() => {
    fetchUnreadCount();
    // Refresh jumlah notifikasi belum dibaca setiap 10 detik
    setInterval(fetchUnreadCount, 10000);
    feather.replace();
});
</script>

<template>
    <div class="relative">
        <!-- Bell Button -->
        <button
            @click="toggleDropdown"
            class="relative p-2 text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition-colors"
        >
            <i data-feather="bell" class="w-5 h-5"></i>
            <span
                v-if="unreadCount > 0"
                class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"
            ></span>
            <span
                v-if="unreadCount > 0"
                class="absolute -top-1 -right-1 min-w-[18px] h-[18px] flex items-center justify-center bg-red-500 text-white text-[10px] font-bold rounded-full px-1"
            >
                {{ unreadCount > 99 ? "99+" : unreadCount }}
            </span>
        </button>

        <!-- Dropdown -->
        <div
            v-if="showDropdown"
            class="absolute right-0 mt-2 w-96 bg-white rounded-xl shadow-lg border border-gray-200 z-50"
        >
            <!-- Header -->
            <div class="p-4 border-b border-gray-100">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-800">Notifikasi</h3>
                    <button
                        v-if="unreadCount > 0"
                        @click="markAllAsRead"
                        class="text-xs text-blue-600 hover:text-blue-700"
                    >
                        Tandai semua dibaca
                    </button>
                </div>

                <!-- Search -->
                <div class="relative mb-3">
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari notifikasi..."
                        class="w-full pl-8 pr-4 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
                    />
                    <i
                        data-feather="search"
                        class="w-4 h-4 text-gray-400 absolute left-2.5 top-2.5"
                    ></i>
                </div>

                <!-- Date Filter -->
                <div class="flex gap-2">
                    <button
                        v-for="filter in ['', 'today', 'week', 'month', 'year']"
                        :key="filter"
                        @click="handleDateFilter(filter)"
                        :class="[
                            'px-3 py-1 text-xs rounded-lg transition-colors',
                            dateFilter === filter
                                ? 'bg-blue-600 text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                        ]"
                    >
                        {{
                            filter === ""
                                ? "Semua"
                                : filter === "today"
                                  ? "Hari Ini"
                                  : filter === "week"
                                    ? "Minggu Ini"
                                    : filter === "month"
                                      ? "Bulan Ini"
                                      : "Tahun Ini"
                        }}
                    </button>
                </div>
            </div>

            <!-- Notifications List -->
            <div class="max-h-96 overflow-y-auto">
                <div v-if="loading" class="p-8 text-center text-gray-500">
                    <div
                        class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"
                    ></div>
                </div>

                <div
                    v-else-if="filteredNotifications.length === 0"
                    class="p-8 text-center text-gray-500"
                >
                    <i
                        data-feather="inbox"
                        class="w-12 h-12 mx-auto mb-2 text-gray-300"
                    ></i>
                    <p class="text-sm">Tidak ada notifikasi</p>
                </div>

                <div v-else>
                    <div
                        v-for="notification in filteredNotifications"
                        :key="`${notification.related_id}-${notification.type}`"
                        @click="viewGroupDetails(notification)"
                        :class="[
                            'p-4 border-b border-gray-50 hover:bg-gray-50 cursor-pointer transition-colors',
                            notification.unread_count > 0 ? 'bg-blue-50' : '',
                        ]"
                    >
                        <div class="flex items-start gap-3">
                            <div
                                :class="[
                                    'flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center',
                                    notification.unread_count > 0
                                        ? `bg-${getNotificationColor(notification.type)}-100`
                                        : 'bg-gray-100',
                                ]"
                            >
                                <i
                                    :data-feather="
                                        getNotificationIcon(notification.type)
                                    "
                                    :class="[
                                        'w-5 h-5',
                                        notification.unread_count > 0
                                            ? `text-${getNotificationColor(notification.type)}-600`
                                            : 'text-gray-600',
                                    ]"
                                ></i>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <p
                                        :class="[
                                            'text-sm',
                                            notification.unread_count > 0
                                                ? 'font-semibold text-gray-900'
                                                : 'font-medium text-gray-700',
                                        ]"
                                    >
                                        {{ notification.title }}
                                    </p>
                                    <span
                                        class="text-xs text-gray-400 flex-shrink-0"
                                    >
                                        {{
                                            formatDate(notification.latest_date)
                                        }}
                                    </span>
                                </div>

                                <p
                                    class="text-xs text-gray-600 mt-1 line-clamp-2"
                                >
                                    {{ notification.latest_message }}
                                </p>

                                <div class="flex items-center gap-2 mt-2">
                                    <span
                                        v-if="notification.count > 1"
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700"
                                    >
                                        {{ notification.count }} pesan
                                    </span>
                                    <span
                                        v-if="notification.unread_count > 0"
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700"
                                    >
                                        {{ notification.unread_count }} baru
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Link -->
            <div class="p-3 border-t border-gray-100 text-center">
                <router-link
                    :to="
                        isAdmin
                            ? { name: 'admin.notifications' }
                            : { name: 'app.notifications' }
                    "
                    class="text-sm text-blue-600 hover:text-blue-700"
                    @click="showDropdown = false"
                >
                    Lihat Semua Notifikasi
                </router-link>
            </div>
        </div>

        <!-- Group Details Modal -->
        <div
            v-if="selectedGroup"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
            @click.self="closeGroupDetails"
        >
            <div
                class="bg-white rounded-xl max-w-2xl w-full max-h-[80vh] overflow-hidden"
            >
                <!-- Modal Header -->
                <div
                    class="flex items-center justify-between p-6 border-b border-gray-100"
                >
                    <h3 class="text-lg font-semibold text-gray-800">
                        {{ selectedGroup.title }}
                    </h3>
                    <button
                        @click="closeGroupDetails"
                        class="text-gray-400 hover:text-gray-600"
                    >
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="p-6 overflow-y-auto max-h-[calc(80vh-140px)]">
                    <div class="space-y-4">
                        <div
                            v-for="detail in groupDetails"
                            :key="detail.id"
                            class="p-4 bg-gray-50 rounded-lg"
                        >
                            <div class="flex items-start justify-between mb-2">
                                <p class="font-medium text-gray-900">
                                    {{ detail.title }}
                                </p>
                                <span class="text-xs text-gray-500">
                                    {{
                                        DateTime.fromISO(
                                            detail.created_at,
                                        ).toFormat("dd MMM yyyy, HH:mm")
                                    }}
                                </span>
                            </div>
                            <p
                                class="text-sm text-gray-600 whitespace-pre-line"
                            >
                                {{ detail.message }}
                            </p>

                            <!-- Attachments -->
                            <div
                                v-if="
                                    detail.attachments &&
                                    detail.attachments.length
                                "
                                class="mt-3"
                            >
                                <p
                                    class="text-xs font-semibold text-gray-700 mb-2"
                                >
                                    Lampiran:
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <div
                                        v-for="attachment in detail.attachments"
                                        :key="attachment.id"
                                        @click="
                                            window.open(
                                                `/storage/${attachment.file_path}`,
                                                '_blank',
                                            )
                                        "
                                        class="flex items-center p-2 bg-white rounded border border-gray-200 hover:bg-gray-50 cursor-pointer text-xs"
                                    >
                                        <i
                                            data-feather="paperclip"
                                            class="w-3 h-3 mr-1"
                                        ></i>
                                        <span class="truncate max-w-[150px]">{{
                                            attachment.file_name
                                        }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-6 border-t border-gray-100">
                    <button
                        @click="handleNotificationClick(selectedGroup)"
                        class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700"
                    >
                        Lihat Detail
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
