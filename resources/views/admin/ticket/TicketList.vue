<script setup>
import { onMounted, ref, watch } from "vue";
import { useTicketStore } from "@/stores/ticket";
import { storeToRefs } from "pinia";
import { debounce } from "lodash";
import feather from "feather-icons";
import { DateTime } from "luxon";

const ticketStore = useTicketStore();
const { tickets, loading } = storeToRefs(ticketStore);

const filters = ref({
    search: "",
    status: "",
    priority: "",
    date: "",
});

const formatStatus = (status) => {
    const statusMap = {
        pending: "Menunggu",
        on_progress: "Diproses",
        resolved: "Diselesaikan",
        rejected: "Dibatalkan",
    };
    return statusMap[status] || status;
};

const formatPriority = (priority) => {
    const priorityMap = {
        high: "Tinggi",
        medium: "Sedang",
        low: "Rendah",
    };
    return priorityMap[priority] || priority;
};

const buildDateParams = (dateFilter) => {
    if (!dateFilter) return {};
    const now = DateTime.now();
    let start_date = null;
    let end_date = null;

    if (dateFilter === "today") {
        start_date = now.startOf("day");
        end_date = now.endOf("day");
    }
    if (dateFilter === "week") {
        start_date = now.startOf("week");
        end_date = now.endOf("week");
    }
    if (dateFilter === "month") {
        start_date = now.startOf("month");
        end_date = now.endOf("month");
    }

    return {
        start_date: start_date.toISO(),
        end_date: end_date.toISO(),
    };
};

watch(
    filters,
    debounce(async () => {
        const dateParams = buildDateParams(filters.value.date);
        await ticketStore.fetchTickets({
            search: filters.value.search,
            status: filters.value.status,
            priority: filters.value.priority,
            ...dateParams,
        });
    }, 300),
    { deep: true },
);

onMounted(async () => {
    await ticketStore.fetchTickets();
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
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <div>
                    <h1 class="page-title">Manajemen Tiket</h1>
                    <p class="page-subtitle">Kelola dan tanggapi tiket dukungan pengguna</p>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-card">
            <div class="filter-grid">
                <!-- Search -->
                <div class="search-wrap">
                    <svg class="search-icon-svg" width="15" height="15" viewBox="0 0 24 24" fill="none">
                        <circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="2" />
                        <path d="m21 21-4.35-4.35" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                    <input type="text" v-model="filters.search" placeholder="Cari tiket..."
                        class="filter-input filter-input--search" />
                </div>

                <!-- Status -->
                <div class="select-wrap">
                    <svg class="select-icon" width="14" height="14" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" />
                        <path d="M12 8v4M12 16h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                    <select v-model="filters.status" class="filter-select">
                        <option value="">Semua Status</option>
                        <option value="pending">Menunggu</option>
                        <option value="on_progress">Diproses</option>
                        <option value="resolved">Diselesaikan</option>
                        <option value="rejected">Dibatalkan</option>
                    </select>
                </div>

                <!-- Priority -->
                <div class="select-wrap">
                    <svg class="select-icon" width="14" height="14" viewBox="0 0 24 24" fill="none">
                        <path d="M4 6h16M4 12h10M4 18h6" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" />
                    </svg>
                    <select v-model="filters.priority" class="filter-select">
                        <option value="">Semua Prioritas</option>
                        <option value="high">Tinggi</option>
                        <option value="medium">Sedang</option>
                        <option value="low">Rendah</option>
                    </select>
                </div>

                <!-- Date -->
                <div class="select-wrap">
                    <svg class="select-icon" width="14" height="14" viewBox="0 0 24 24" fill="none">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2" stroke="currentColor"
                            stroke-width="2" />
                        <line x1="16" y1="2" x2="16" y2="6" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" />
                        <line x1="8" y1="2" x2="8" y2="6" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" />
                        <line x1="3" y1="10" x2="21" y2="10" stroke="currentColor" stroke-width="2" />
                    </svg>
                    <select v-model="filters.date" class="filter-select">
                        <option value="">Semua Tanggal</option>
                        <option value="today">Hari Ini</option>
                        <option value="week">Minggu Ini</option>
                        <option value="month">Bulan Ini</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- =================== DESKTOP TABLE =================== -->
        <div class="table-card desktop-only">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID Tiket</th>
                            <th>Judul</th>
                            <th>Pelapor</th>
                            <th>Status</th>
                            <th>Prioritas</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <!-- Loading -->
                    <tbody v-if="loading">
                        <tr>
                            <td colspan="7" class="loading-cell">
                                <div class="loading-inner">
                                    <div class="spinner"></div>
                                    <span>Memuat data tiket...</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>

                    <!-- Empty -->
                    <tbody v-else-if="tickets.length === 0">
                        <tr>
                            <td colspan="7" class="empty-state">
                                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" class="empty-icon">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"
                                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                <p>Tidak ada tiket ditemukan</p>
                            </td>
                        </tr>
                    </tbody>

                    <!-- Data -->
                    <tbody v-else>
                        <tr v-for="ticket in tickets" :key="ticket.code" class="table-row">
                            <td><span class="ticket-code">#{{ ticket.code }}</span></td>
                            <td><span class="ticket-title">{{ ticket.title }}</span></td>
                            <td>
                                <div class="reporter-cell">
                                    <img :src="`https://ui-avatars.com/api/?name=${ticket.user?.name}&background=0D8ABC&color=fff`"
                                        class="reporter-avatar" alt="avatar" />
                                    <span class="reporter-name">{{ ticket.user?.name || "Unknown" }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge" :class="{
                                    'badge--blue': ticket.status === 'pending',
                                    'badge--yellow': ticket.status === 'on_progress',
                                    'badge--green': ticket.status === 'resolved',
                                    'badge--red': ticket.status === 'rejected',
                                }">{{ formatStatus(ticket.status) }}</span>
                            </td>
                            <td>
                                <span class="badge" :class="{
                                    'badge--red': ticket.priority === 'high',
                                    'badge--yellow': ticket.priority === 'medium',
                                    'badge--green': ticket.priority === 'low',
                                }">{{ formatPriority(ticket.priority) }}</span>
                            </td>
                            <td class="cell-date">
                                {{ DateTime.fromISO(ticket.created_at).toFormat("dd LLL yyyy HH:mm") }}
                            </td>
                            <td>
                                <div class="action-cell">
                                    <RouterLink
                                        :to="{ name: 'admin.ticket.detail', params: { code: ticket.code } }"
                                        class="btn-answer">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </svg>
                                        Jawab
                                    </RouterLink>
                                    <div class="action-meta">
                                        <p v-if="ticket.status === 'resolved' && ticket.completed_by"
                                            class="meta-resolved">
                                            Resolved by {{ ticket.completed_by.name }}
                                        </p>
                                        <p v-else-if="ticket.status === 'rejected' && ticket.completed_by"
                                            class="meta-rejected">
                                            Dibatalkan oleh {{ ticket.completed_by.name }}
                                        </p>
                                        <p v-else-if="ticket.status === 'on_progress' && ticket.completed_by"
                                            class="meta-progress">
                                            Progress by {{ ticket.completed_by.name }}
                                        </p>
                                        <p v-else-if="ticket.ticket_replies?.length > 0" class="meta-reply">
                                            Balasan terakhir oleh {{
                                                ticket.ticket_replies[ticket.ticket_replies.length - 1].user.name }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- =================== MOBILE CARDS =================== -->
        <div class="mobile-only">

            <!-- Loading -->
            <div v-if="loading" class="mobile-loading">
                <div class="spinner"></div>
                <span>Memuat data tiket...</span>
            </div>

            <!-- Empty -->
            <div v-else-if="tickets.length === 0" class="mobile-empty">
                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" class="empty-icon">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"
                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <p>Tidak ada tiket ditemukan</p>
            </div>

            <!-- Cards -->
            <div v-else class="mobile-cards">
                <div v-for="ticket in tickets" :key="ticket.code" class="mobile-card">

                    <!-- Card Header -->
                    <div class="mc-header">
                        <span class="ticket-code">#{{ ticket.code }}</span>
                        <div class="mc-badges">
                            <span class="badge" :class="{
                                'badge--blue': ticket.status === 'pending',
                                'badge--yellow': ticket.status === 'on_progress',
                                'badge--green': ticket.status === 'resolved',
                                'badge--red': ticket.status === 'rejected',
                            }">{{ formatStatus(ticket.status) }}</span>
                            <span class="badge" :class="{
                                'badge--red': ticket.priority === 'high',
                                'badge--yellow': ticket.priority === 'medium',
                                'badge--green': ticket.priority === 'low',
                            }">{{ formatPriority(ticket.priority) }}</span>
                        </div>
                    </div>

                    <!-- Title -->
                    <p class="mc-title">{{ ticket.title }}</p>

                    <!-- Reporter + Date -->
                    <div class="mc-meta">
                        <div class="reporter-cell">
                            <img :src="`https://ui-avatars.com/api/?name=${ticket.user?.name}&background=0D8ABC&color=fff`"
                                class="reporter-avatar" alt="avatar" />
                            <span class="reporter-name">{{ ticket.user?.name || "Unknown" }}</span>
                        </div>
                        <span class="mc-date">
                            {{ DateTime.fromISO(ticket.created_at).toFormat("dd LLL yyyy") }}
                        </span>
                    </div>

                    <!-- Footer -->
                    <div class="mc-footer">
                        <div class="action-meta">
                            <p v-if="ticket.status === 'resolved' && ticket.completed_by" class="meta-resolved">
                                Resolved by {{ ticket.completed_by.name }}
                            </p>
                            <p v-else-if="ticket.status === 'rejected' && ticket.completed_by"
                                class="meta-rejected">
                                Dibatalkan oleh {{ ticket.completed_by.name }}
                            </p>
                            <p v-else-if="ticket.status === 'on_progress' && ticket.completed_by"
                                class="meta-progress">
                                Progress by {{ ticket.completed_by.name }}
                            </p>
                            <p v-else-if="ticket.ticket_replies?.length > 0" class="meta-reply">
                                Balasan terakhir oleh {{
                                    ticket.ticket_replies[ticket.ticket_replies.length - 1].user.name }}
                            </p>
                        </div>
                        <RouterLink :to="{ name: 'admin.ticket.detail', params: { code: ticket.code } }"
                            class="btn-answer btn-answer--full">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            Jawab Tiket
                        </RouterLink>
                    </div>
                </div>
            </div>
        </div>

    </div>
</template>

<style scoped>
/* ===== Base ===== */
.page-wrap {
    padding: 24px 16px;
    font-family: "Inter", "Segoe UI", sans-serif;
    color: #1e293b;
    max-width: 1400px;
    margin: 0 auto;
    box-sizing: border-box;
}

@media (min-width: 768px) {
    .page-wrap { padding: 32px 24px; }
}

/* ===== Visibility Helpers ===== */
.desktop-only { display: none; }
.mobile-only  { display: block; }

@media (min-width: 900px) {
    .desktop-only { display: block; }
    .mobile-only  { display: none; }
}

/* ===== Page Header ===== */
.page-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 20px;
    gap: 12px;
    flex-wrap: wrap;
}
.page-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.page-icon {
    width: 42px;
    height: 42px;
    min-width: 42px;
    background: #1d4ed8;
    color: white;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(29, 78, 216, 0.25);
}
.page-title {
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
    line-height: 1.2;
}
.page-subtitle {
    font-size: 12px;
    color: #64748b;
    margin: 3px 0 0;
}

@media (min-width: 768px) {
    .page-title { font-size: 22px; }
    .page-subtitle { font-size: 13px; }
}

/* ===== Filter Card ===== */
.filter-card {
    background: white;
    border: 1px solid #e8edf3;
    border-radius: 14px;
    padding: 14px;
    margin-bottom: 16px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
}
.filter-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 10px;
}

@media (min-width: 560px) {
    .filter-grid { grid-template-columns: 1fr 1fr; }
}
@media (min-width: 900px) {
    .filter-grid { grid-template-columns: 1fr 1fr 1fr 1fr; }
    .filter-card { padding: 18px 20px; margin-bottom: 20px; }
}

.search-wrap { position: relative; }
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
    padding: 10px 13px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    font-size: 14px;
    color: #1e293b;
    background: white;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
    box-sizing: border-box;
}
.filter-input--search { padding-left: 34px; }
.filter-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.select-wrap { position: relative; }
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
    padding: 10px 36px 10px 32px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    font-size: 14px;
    color: #1e293b;
    background: white;
    outline: none;
    appearance: none;
    cursor: pointer;
    transition: border-color 0.2s, box-shadow 0.2s;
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

/* ===== Desktop Table ===== */
.table-card {
    background: white;
    border-radius: 14px;
    border: 1px solid #e8edf3;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}
.table-wrap { overflow-x: auto; }
.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
}
.data-table thead tr {
    background: #f8fafc;
    border-bottom: 1px solid #e8edf3;
}
.data-table th {
    padding: 13px 18px;
    text-align: left;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
    white-space: nowrap;
}
.table-row {
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s;
}
.table-row:last-child { border-bottom: none; }
.table-row:hover { background: #f8fafc; }
.data-table td { padding: 14px 18px; vertical-align: middle; }

/* ===== Loading ===== */
.loading-cell { padding: 48px 20px; text-align: center; }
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
@keyframes spin { to { transform: rotate(360deg); } }

/* ===== Empty ===== */
.empty-state {
    padding: 60px 20px;
    text-align: center;
    color: #94a3b8;
    font-size: 14px;
}
.empty-icon { margin: 0 auto 12px; display: block; opacity: 0.3; }

/* ===== Shared Cells ===== */
.ticket-code {
    font-weight: 700;
    font-size: 13px;
    color: #1d4ed8;
    font-family: monospace;
    letter-spacing: 0.02em;
}
.ticket-title {
    color: #0f172a;
    font-weight: 500;
    font-size: 13.5px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    max-width: 220px;
}
.reporter-cell { display: flex; align-items: center; gap: 9px; }
.reporter-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
    border: 1.5px solid #e8edf3;
}
.reporter-name { font-size: 13px; color: #374151; font-weight: 500; }
.cell-date { color: #64748b; font-size: 13px; white-space: nowrap; }

/* ===== Badges ===== */
.badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11.5px;
    font-weight: 600;
    white-space: nowrap;
}
.badge--blue   { background: #dbeafe; color: #1d4ed8; }
.badge--yellow { background: #fef9c3; color: #92400e; }
.badge--green  { background: #dcfce7; color: #166534; }
.badge--red    { background: #fee2e2; color: #991b1b; }

/* ===== Action Cell (Desktop) ===== */
.data-table th:last-child,
.data-table td:last-child {
    width: 200px;
    min-width: 180px;
}
.action-cell { display: flex; flex-direction: column; gap: 7px; }
.action-meta {
    font-size: 11px;
    line-height: 1.4;
    white-space: normal;
    word-break: break-word;
}
.meta-resolved { color: #16a34a; font-weight: 600; }
.meta-rejected { color: #dc2626; font-weight: 600; }
.meta-progress { color: #d97706; font-weight: 600; }
.meta-reply    { color: #64748b; font-style: italic; }

/* ===== Btn Answer ===== */
.btn-answer {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    background: #1d4ed8;
    color: white;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.15s, box-shadow 0.15s;
    white-space: nowrap;
    width: fit-content;
}
.btn-answer:hover { background: #1e40af; box-shadow: 0 3px 10px rgba(29, 78, 216, 0.3); }
.btn-answer--full {
    width: 100%;
    justify-content: center;
    padding: 9px 16px;
    font-size: 13px;
}

/* =================== MOBILE CARDS =================== */
.mobile-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 60px 20px;
    color: #64748b;
    font-size: 14px;
}
.mobile-empty {
    padding: 60px 20px;
    text-align: center;
    color: #94a3b8;
    font-size: 14px;
}

.mobile-cards {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.mobile-card {
    background: white;
    border: 1px solid #e8edf3;
    border-radius: 14px;
    padding: 16px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
    display: flex;
    flex-direction: column;
    gap: 10px;
}

/* Card Header: code + badges */
.mc-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
}
.mc-badges {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

/* Title */
.mc-title {
    font-size: 14px;
    font-weight: 600;
    color: #0f172a;
    margin: 0;
    line-height: 1.4;
    /* max 3 lines */
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Reporter + date row */
.mc-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
}
.mc-date {
    font-size: 11.5px;
    color: #94a3b8;
    white-space: nowrap;
}

/* Footer: meta text + action btn */
.mc-footer {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 8px;
    border-top: 1px solid #f1f5f9;
}
</style>