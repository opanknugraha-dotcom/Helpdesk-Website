<script setup>
import { onMounted, ref, watch, computed } from "vue";
import { useTicketStore } from "@/stores/ticket";
import { storeToRefs } from "pinia";
import { debounce } from "lodash";
import feather from "feather-icons";
import { DateTime } from "luxon";
import { capitalize } from "lodash";
import Swal from "sweetalert2";
import { useRouter } from "vue-router";

const router = useRouter();
const ticketStore = useTicketStore();
const { tickets, loading } = storeToRefs(ticketStore);
const { fetchTickets } = ticketStore;

// Filters
const filters = ref({
    search: "",
    status: "",
    priority: "",
    date: "",
});

// Pagination
const currentPage = ref(1);
const perPage = ref(10);
const perPageOptions = [10, 20, 50, 100];
const paginatedTickets = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    const end = start + perPage.value;
    return tickets.value.slice(start, end);
});

const totalPages = computed(() => {
    return Math.ceil(tickets.value.length / perPage.value);
});

watch(
    filters,
    debounce(async () => {
        currentPage.value = 1;
        await fetchTickets(filters.value);
    }, 300),
    { deep: true },
);

watch(perPage, () => {
    currentPage.value = 1;
});

const justCreated = ref(router.currentRoute.value.query.created === "true");

if (justCreated.value) {
    Swal.fire({
        icon: "success",
        title: "Berhasil!",
        text: "Tiket berhasil dikirim",
        showConfirmButton: false,
        timer: 1500,
        timerProgressBar: true,
        background: "white",
        iconColor: "#3b82f6",
        customClass: {
            title: "text-lg font-semibold text-gray-900",
            popup: "rounded-xl shadow-lg p-6",
        },
    });

    router.replace({ query: {} });
}

onMounted(async () => {
    await fetchTickets();
    feather.replace();
});

const getPageNumbers = () => {
    const delta = 2;
    const range = [];
    const rangeWithDots = [];
    let l;

    for (let i = 1; i <= totalPages.value; i++) {
        if (
            i === 1 ||
            i === totalPages.value ||
            (i >= currentPage.value - delta && i <= currentPage.value + delta)
        ) {
            range.push(i);
        }
    }

    range.forEach((i) => {
        if (l) {
            if (i - l === 2) {
                rangeWithDots.push(l + 1);
            } else if (i - l !== 1) {
                rangeWithDots.push("...");
            }
        }
        rangeWithDots.push(i);
        l = i;
    });

    return rangeWithDots;
};
</script>

<template>
    <!-- Header Section -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Tiket Saya</h1>
            <p class="text-sm text-gray-500 mt-1">
                Kelola dan pantau status tiket Anda
            </p>
        </div>
        <RouterLink
            :to="{ name: 'app.ticket.create' }"
            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition-colors"
        >
            <i data-feather="plus" class="w-4 h-4 mr-2"></i>
            Buat Tiket Baru
        </RouterLink>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
        <div class="p-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="relative">
                    <input
                        type="text"
                        placeholder="Cari tiket..."
                        v-model="filters.search"
                        class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                    />
                    <i
                        data-feather="search"
                        class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"
                    ></i>
                </div>

                <!-- Status Filter -->
                <select
                    v-model="filters.status"
                    class="border border-gray-200 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="on_progress">In Progress</option>
                    <option value="resolved">Resolved</option>
                    <option value="rejected">Rejected</option>
                </select>

                <!-- Priority Filter -->
                <select
                    v-model="filters.priority"
                    class="border border-gray-200 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                >
                    <option value="">Semua Prioritas</option>
                    <option value="low">Rendah</option>
                    <option value="medium">Sedang</option>
                    <option value="high">Tinggi</option>
                </select>

                <!-- Date Filter -->
                <select
                    v-model="filters.date"
                    class="border border-gray-200 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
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

    <!-- Per Page Selector & Info -->
    <div
        class="flex flex-col sm:flex-row justify-between items-center mb-4 gap-4"
    >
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

        <div
            v-if="tickets.length > 0"
            class="text-sm text-gray-600 bg-white px-4 py-2 rounded-lg border border-gray-100 shadow-sm"
        >
            Total {{ tickets.length }} tiket
        </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center py-12">
        <div class="text-center">
            <svg
                class="animate-spin h-10 w-10 text-blue-600 mx-auto mb-4"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
            >
                <circle
                    class="opacity-25"
                    cx="12"
                    cy="12"
                    r="10"
                    stroke="currentColor"
                    stroke-width="4"
                ></circle>
                <path
                    class="opacity-75"
                    fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                ></path>
            </svg>
            <p class="text-gray-500">Memuat tiket...</p>
        </div>
    </div>

    <!-- Empty State -->
    <div
        v-else-if="tickets.length === 0"
        class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center"
    >
        <div class="flex justify-center mb-4">
            <div
                class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center"
            >
                <i data-feather="inbox" class="w-10 h-10 text-gray-400"></i>
            </div>
        </div>
        <h3 class="text-lg font-semibold text-gray-800 mb-2">
            Belum Ada Tiket
        </h3>
        <p class="text-sm text-gray-500 mb-6">
            Anda belum membuat tiket bantuan
        </p>
        <RouterLink
            :to="{ name: 'app.ticket.create' }"
            class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
        >
            <i data-feather="plus" class="w-4 h-4 mr-2"></i>
            Buat Tiket Sekarang
        </RouterLink>
    </div>

    <!-- Tickets List -->
    <div v-else class="space-y-4">
        <div
            class="bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow"
            v-for="ticket in paginatedTickets"
            :key="ticket.code"
        >
            <RouterLink
                :to="{
                    name: 'app.ticket.detail',
                    params: { code: ticket.code },
                }"
                class="block p-6"
            >
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center space-x-3">
                            <h3 class="text-lg font-semibold text-gray-800">
                                {{ ticket.title }}
                            </h3>
                            <span
                                class="px-3 py-1 text-xs font-medium rounded-lg"
                                :class="{
                                    'text-blue-700 bg-blue-100':
                                        ticket.status === 'pending',
                                    'text-yellow-700 bg-yellow-100':
                                        ticket.status === 'on_progress',
                                    'text-green-700 bg-green-100':
                                        ticket.status === 'resolved',
                                    'text-red-700 bg-red-100':
                                        ticket.status === 'rejected',
                                }"
                            >
                                {{
                                    ticket.status === "on_progress"
                                        ? "In Progress"
                                        : capitalize(ticket.status)
                                }}
                            </span>
                            <span
                                class="px-3 py-1 text-xs font-medium rounded-lg"
                                :class="{
                                    'text-red-700 bg-red-100':
                                        ticket.priority === 'high',
                                    'text-yellow-700 bg-yellow-100':
                                        ticket.priority === 'medium',
                                    'text-green-700 bg-green-100':
                                        ticket.priority === 'low',
                                }"
                            >
                                {{ capitalize(ticket.priority) }}
                            </span>
                        </div>

                        <p class="text-sm text-gray-500 mt-1">
                            #{{ ticket.code }} • Dibuat pada
                            {{
                                DateTime.fromISO(ticket.created_at).toFormat(
                                    "dd MMMM yyyy, HH:mm",
                                )
                            }}
                        </p>

                        <p class="text-sm text-gray-600 mt-2 line-clamp-2">
                            {{ ticket.description }}
                        </p>

                        <div class="mt-4 flex items-center space-x-4">
                            <div
                                class="flex items-center text-sm text-gray-500"
                            >
                                <i
                                    data-feather="message-square"
                                    class="w-4 h-4 mr-1"
                                ></i>
                                <span
                                    >{{
                                        ticket.ticket_replies?.length || 0
                                    }}
                                    balasan</span
                                >
                            </div>
                            <div
                                class="flex items-center text-sm text-gray-500"
                            >
                                <i
                                    data-feather="clock"
                                    class="w-4 h-4 mr-1"
                                ></i>
                                <span
                                    >Terakhir diupdate
                                    {{
                                        DateTime.fromISO(
                                            ticket.updated_at,
                                        ).toFormat("dd MMMM yyyy, HH:mm")
                                    }}</span
                                >
                            </div>
                        </div>
                    </div>

                    <div class="ml-4">
                        <i
                            data-feather="chevron-right"
                            class="w-5 h-5 text-gray-400"
                        ></i>
                    </div>
                </div>
            </RouterLink>
        </div>

        <!-- Pagination -->
        <div
            v-if="totalPages > 1"
            class="mt-6 bg-white rounded-xl shadow-sm border border-gray-100 p-4"
        >
            <div
                class="flex flex-col sm:flex-row justify-between items-center gap-4"
            >
                <!-- Info Halaman -->
                <div class="text-sm text-gray-600 order-2 sm:order-1">
                    Menampilkan {{ (currentPage - 1) * perPage + 1 }} -
                    {{ Math.min(currentPage * perPage, tickets.length) }}
                    dari {{ tickets.length }} tiket
                </div>

                <!-- Pagination Controls -->
                <div class="flex items-center gap-2 order-1 sm:order-2">
                    <!-- First Page -->
                    <button
                        @click="currentPage = 1"
                        :disabled="currentPage === 1"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                        title="Halaman Pertama"
                    >
                        <i data-feather="chevrons-left" class="w-4 h-4"></i>
                    </button>

                    <!-- Previous Page -->
                    <button
                        @click="currentPage--"
                        :disabled="currentPage === 1"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        <i data-feather="chevron-left" class="w-4 h-4"></i>
                    </button>

                    <!-- Page Numbers -->
                    <div class="flex items-center gap-1">
                        <template v-for="page in getPageNumbers()" :key="page">
                            <button
                                v-if="page !== '...'"
                                @click="currentPage = page"
                                :class="[
                                    'px-3 py-1 rounded text-sm transition-colors min-w-[32px]',
                                    currentPage === page
                                        ? 'bg-blue-600 text-white font-medium'
                                        : 'text-gray-600 hover:bg-gray-50',
                                ]"
                            >
                                {{ page }}
                            </button>
                            <span v-else class="px-2 text-gray-400">...</span>
                        </template>
                    </div>

                    <!-- Next Page -->
                    <button
                        @click="currentPage++"
                        :disabled="currentPage === totalPages"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        <i data-feather="chevron-right" class="w-4 h-4"></i>
                    </button>

                    <!-- Last Page -->
                    <button
                        @click="currentPage = totalPages"
                        :disabled="currentPage === totalPages"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                        title="Halaman Terakhir"
                    >
                        <i data-feather="chevrons-right" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- Per Page Selector (Mobile) -->
                <div class="sm:hidden order-3">
                    <select
                        v-model="perPage"
                        class="px-2 py-1 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500"
                    >
                        <option
                            v-for="option in perPageOptions"
                            :key="option"
                            :value="option"
                        >
                            {{ option }} data
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Footer untuk data kurang dari 1 halaman -->
        <div
            v-else-if="tickets.length > 0"
            class="mt-4 text-sm text-gray-500 text-center"
        >
            Menampilkan {{ tickets.length }} tiket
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

.transition-shadow {
    transition: box-shadow 0.2s ease-in-out;
}

.hover\:shadow-md:hover {
    box-shadow:
        0 4px 6px -1px rgba(0, 0, 0, 0.1),
        0 2px 4px -1px rgba(0, 0, 0, 0.06);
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
    ring: 2px solid #3b82f6;
}

.bg-white {
    transition: all 0.2s ease;
}

.bg-white:hover {
    border-color: #bfdbfe;
}

@media (max-width: 640px) {
    .grid-cols-1 {
        grid-template-columns: 1fr;
    }

    .flex-col {
        flex-direction: column;
    }

    .gap-4 {
        gap: 1rem;
    }

    .p-6 {
        padding: 1rem;
    }
}

.overflow-y-auto::-webkit-scrollbar {
    width: 6px;
    height: 6px;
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
</style>
