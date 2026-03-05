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

// Stats computed from tickets
const statsOpen = computed(() =>
    tickets.value.filter((t) => t.status === "open" || t.status === "pending").length
);
const statsInProgress = computed(() =>
    tickets.value.filter((t) => t.status === "on_progress" || t.status === "onprogress").length
);
const statsRejected = computed(() =>
    tickets.value.filter((t) => t.status === "rejected").length
);
const statsResolved = computed(() =>
    tickets.value.filter((t) => t.status === "resolved").length
);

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
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Tiket Saya</h1>
        </div>
        <div class="flex items-center gap-3">
            <!-- Chat Whatsapp Button -->
            <a
                href="https://wa.me/"
                target="_blank"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-semibold shadow-sm transition-opacity hover:opacity-90"
                style="background-color: #25D366;"
            >
                <!-- WhatsApp SVG Icon -->
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 fill-white" viewBox="0 0 24 24">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                </svg>
                Chat Whatsapp
            </a>
            <!-- Create Tickets Button -->
            <RouterLink
                :to="{ name: 'app.ticket.create' }"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-semibold shadow-sm transition-opacity hover:opacity-90"
                style="background-color: #2F4B79;"
            >
                <i data-feather="plus" class="w-4 h-4"></i>
                Buat Tiket
            </RouterLink>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <!-- MENUNGGU -->
        <div class="rounded-xl p-5 text-white flex items-center justify-between" style="background: linear-gradient(135deg, #4A90D9 0%, #357ABD 100%);">
            <div>
                <p class="text-xs font-extrabold tracking-widest uppercase opacity-90 mb-3">Menunggu</p>
                <p class="text-4xl font-extrabold leading-none">{{ statsOpen }}</p>
            </div>
            <div class="w-14 h-14 rounded-xl flex items-center justify-center flex-shrink-0" style="background: rgba(255,255,255,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <!-- DIPROSES -->
        <div class="rounded-xl p-5 text-white flex items-center justify-between" style="background: linear-gradient(135deg, #F5A623 0%, #D4891A 100%);">
            <div>
<<<<<<< HEAD
                <p class="text-xs font-extrabold tracking-widest uppercase opacity-90 mb-3">Diproses</p>
=======
                <p class="text-xs font-extrabold tracking-widest uppercase opacity-90 mb-3">Sedang proses</p>
>>>>>>> d94525217b72df7ddf4654790dac0a4b2df9c28b
                <p class="text-4xl font-extrabold leading-none">{{ statsInProgress }}</p>
            </div>
            <div class="w-14 h-14 rounded-xl flex items-center justify-center flex-shrink-0" style="background: rgba(255,255,255,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
        </div>

        <!-- DIBATALKAN -->
        <div class="rounded-xl p-5 text-white flex items-center justify-between" style="background: linear-gradient(135deg, #E85D5D 0%, #C94040 100%);">
            <div>
                <p class="text-xs font-extrabold tracking-widest uppercase opacity-90 mb-3">Dibatalkan</p>
                <p class="text-4xl font-extrabold leading-none">{{ statsRejected }}</p>
            </div>
            <div class="w-14 h-14 rounded-xl flex items-center justify-center flex-shrink-0" style="background: rgba(255,255,255,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <!-- DISELESAIKAN -->
        <div class="rounded-xl p-5 text-white flex items-center justify-between" style="background: linear-gradient(135deg, #27AE60 0%, #1E8449 100%);">
            <div>
<<<<<<< HEAD
                <p class="text-xs font-extrabold tracking-widest uppercase opacity-90 mb-3">Diselesaikan</p>
=======
                <p class="text-xs font-extrabold tracking-widest uppercase opacity-90 mb-3">selesaikan</p>
>>>>>>> d94525217b72df7ddf4654790dac0a4b2df9c28b
                <p class="text-4xl font-extrabold leading-none">{{ statsResolved }}</p>
            </div>
            <div class="w-14 h-14 rounded-xl flex items-center justify-center flex-shrink-0" style="background: rgba(255,255,255,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- Filters Section (inline, single row) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-4">
        <div class="p-3">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
                <!-- Search -->
                <div class="relative">
                    <i data-feather="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input
                        type="text"
                        placeholder="Cari Tiket.."
                        v-model="filters.search"
                        class="w-full pl-9 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                    />
                </div>

                <!-- Status Filter -->
                <select
                    v-model="filters.status"
                    class="border border-gray-200 rounded-lg px-4 py-2 text-sm text-gray-600 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 bg-white"
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="on_progress">Sedang Proses</option>
                    <option value="resolved">Selesai</option>
                    <option value="rejected">Dibatalkan</option>
                </select>

                <!-- Priority Filter -->
                <select
                    v-model="filters.priority"
                    class="border border-gray-200 rounded-lg px-4 py-2 text-sm text-gray-600 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 bg-white"
                >
                    <option value="">Semua Prioritas</option>
                    <option value="low">Rendah</option>
                    <option value="medium">Sedang</option>
                    <option value="high">Tinggi</option>
                </select>

                <!-- Date Filter -->
                <select
                    v-model="filters.date"
                    class="border border-gray-200 rounded-lg px-4 py-2 text-sm text-gray-600 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 bg-white"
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

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center py-12">
        <div class="text-center">
            <svg
                class="animate-spin h-10 w-10 text-blue-600 mx-auto mb-4"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
            >
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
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
            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center">
                <i data-feather="inbox" class="w-10 h-10 text-gray-400"></i>
            </div>
        </div>
        <h3 class="text-lg font-semibold text-gray-800 mb-2">Belum Ada Tiket</h3>
        <p class="text-sm text-gray-500 mb-6">Anda belum membuat tiket bantuan</p>
        <RouterLink
            :to="{ name: 'app.ticket.create' }"
            class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
        >
            <i data-feather="plus" class="w-4 h-4 mr-2"></i>
            Buat Tiket Sekarang
        </RouterLink>
    </div>

    <!-- Tickets List -->
    <div v-else class="space-y-3">
        <div
            class="bg-white rounded-xl border border-gray-200 hover:shadow-md transition-shadow"
            v-for="ticket in paginatedTickets"
            :key="ticket.code"
        >
            <RouterLink
                :to="{ name: 'app.ticket.detail', params: { code: ticket.code } }"
                class="block p-5"
            >
                <!-- Title + Badges Row -->
                <div class="flex items-center gap-3 flex-wrap">
                    <h3 class="text-sm font-semibold text-gray-900">
                        {{ ticket.title }}
                    </h3>
                    <!-- Status Badge -->
                    <span
                        class="px-2.5 py-0.5 text-xs font-medium rounded-full"
                        :class="{
                            'text-blue-700 bg-blue-100': ticket.status === 'pending' || ticket.status === 'open',
                            'text-yellow-700 bg-yellow-100': ticket.status === 'Di Proses' || ticket.status === 'onprogress',
                            'text-green-700 bg-green-100': ticket.status === 'resolved',
                            'text-red-700 bg-red-100': ticket.status === 'rejected',
                        }"
                    >
                        {{ ticket.status === 'on_progress' || ticket.status === 'onprogress' ? 'In Progress' : capitalize(ticket.status) }}
                    </span>
                    <!-- Priority Badge -->
                    <span
                        class="px-2.5 py-0.5 text-xs font-medium rounded-full"
                        :class="{
                            'text-red-700 bg-red-100': ticket.priority === 'high',
                            'text-yellow-700 bg-yellow-100': ticket.priority === 'medium',
                            'text-green-700 bg-green-100': ticket.priority === 'low',
                        }"
                    >
                        {{ capitalize(ticket.priority) }}
                    </span>
                </div>

                <!-- Code & Date -->
                <p class="text-xs text-gray-400 mt-1">
                    #{{ ticket.code }} • Dibuat pada
                    {{ DateTime.fromISO(ticket.created_at).toFormat("dd MMMM yyyy, HH:mm") }}
                </p>

                <!-- Description -->
                <p class="text-sm text-gray-600 mt-2 line-clamp-1">
                    {{ ticket.description }}
                </p>

                <!-- Footer: replies & last updated -->
                <div class="mt-3 flex items-center gap-5 text-xs text-gray-500">
                    <div class="flex items-center gap-1">
                        <i data-feather="message-square" class="w-3.5 h-3.5"></i>
                        <span>{{ ticket.ticket_replies?.length || 0 }} balasan</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <i data-feather="clock" class="w-3.5 h-3.5"></i>
                        <span>Terakhir diupdate {{ DateTime.fromISO(ticket.updated_at).toFormat("dd MMMM yyyy, HH:mm") }}</span>
                    </div>
                </div>
            </RouterLink>
        </div>

        <!-- Pagination -->
        <div
            v-if="totalPages > 1"
            class="mt-6 bg-white rounded-xl shadow-sm border border-gray-100 p-4"
        >
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                <!-- Info Halaman -->
                <div class="text-sm text-gray-600 order-2 sm:order-1">
                    Menampilkan {{ (currentPage - 1) * perPage + 1 }} -
                    {{ Math.min(currentPage * perPage, tickets.length) }}
                    dari {{ tickets.length }} tiket
                </div>

                <!-- Pagination Controls -->
                <div class="flex items-center gap-2 order-1 sm:order-2">
                    <button
                        @click="currentPage = 1"
                        :disabled="currentPage === 1"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                        title="Halaman Pertama"
                    >
                        <i data-feather="chevrons-left" class="w-4 h-4"></i>
                    </button>

                    <button
                        @click="currentPage--"
                        :disabled="currentPage === 1"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        <i data-feather="chevron-left" class="w-4 h-4"></i>
                    </button>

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

                    <button
                        @click="currentPage++"
                        :disabled="currentPage === totalPages"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        <i data-feather="chevron-right" class="w-4 h-4"></i>
                    </button>

                    <button
                        @click="currentPage = totalPages"
                        :disabled="currentPage === totalPages"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                        title="Halaman Terakhir"
                    >
                        <i data-feather="chevrons-right" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- Per Page Selector -->
                <div class="flex items-center gap-2 text-sm text-gray-600 order-3">
                    <span>Tampilkan</span>
                    <select
                        v-model="perPage"
                        class="px-2 py-1 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
                    >
                        <option v-for="option in perPageOptions" :key="option" :value="option">
                            {{ option }}
                        </option>
                    </select>
                    <span>data</span>
                </div>
            </div>
        </div>

        <!-- Footer untuk data kurang dari 1 halaman -->
        <div v-else-if="tickets.length > 0" class="mt-4 text-sm text-gray-500 text-center">
            Menampilkan {{ tickets.length }} tiket
        </div>
    </div>
</template>

<style scoped>
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.animate-spin {
    animation: spin 1s linear infinite;
}

.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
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
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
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
}

@media (max-width: 640px) {
    .grid-cols-1 { grid-template-columns: 1fr; }
    .flex-col { flex-direction: column; }
    .gap-4 { gap: 1rem; }
    .p-5 { padding: 1rem; }
}

.overflow-y-auto::-webkit-scrollbar { width: 6px; height: 6px; }
.overflow-y-auto::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
.overflow-y-auto::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
.overflow-y-auto::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
</style>