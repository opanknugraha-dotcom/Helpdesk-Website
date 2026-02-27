<script setup>
import { onMounted, watch, ref, computed } from "vue";
import { Chart } from "chart.js/auto";
import { useDashboardStore } from "@/stores/dashboard";
import { useTicketStore } from "@/stores/ticket";
import { storeToRefs } from "pinia";
import feather from "feather-icons";
import { DateTime } from "luxon";
import { useRouter } from "vue-router";

// Store & Router Initialization
const router = useRouter();
const dashboardStore = useDashboardStore();
const { statistic } = storeToRefs(dashboardStore);
const { fetchStatistics } = dashboardStore;

const ticketStore = useTicketStore();
const { tickets } = storeToRefs(ticketStore);
const { fetchTickets } = ticketStore;

// State Filters
const timeFilter = ref("month");
const activeStatusFilters = ref([
    "pending",
    "on_progress",
    "resolved",
    "rejected",
]);

const colors = {
    pending: "#3182F6",
    on_progress: "#F69402",
    resolved: "#00B67A",
    rejected: "#F12E35",
};

// Methods
const goToDetail = (ticketCode) => {
    if (ticketCode) {
        router.push({
            name: "admin.ticket.detail",
            params: { code: ticketCode },
        });
    }
};

const goToUser = () => {
    router.push({ name: "admin.users" });
};

const goToStaff = () => {
    router.push({ name: "admin.staff" });
};

const goToTicketManagement = () => {
    router.push({ name: "admin.ticket" });
};

const toggleStatusFilter = (status) => {
    const index = activeStatusFilters.value.indexOf(status);
    if (index > -1) {
        if (activeStatusFilters.value.length > 1)
            activeStatusFilters.value.splice(index, 1);
    } else {
        activeStatusFilters.value.push(status);
    }
};

// Computed Filters
const filteredTickets = computed(() => {
    if (!tickets.value) return [];
    const now = DateTime.now();
    return tickets.value.filter((ticket) => {
        const ticketDate = DateTime.fromISO(ticket.created_at);
        if (timeFilter.value === "today") return ticketDate.hasSame(now, "day");
        if (timeFilter.value === "week")
            return (
                ticketDate >= now.startOf("week") &&
                ticketDate <= now.endOf("week")
            );
        if (timeFilter.value === "month")
            return ticketDate.hasSame(now, "month");
        if (timeFilter.value === "year") return ticketDate.hasSame(now, "year");
        return true;
    });
});

const ticketCounts = computed(() => ({
    pending: filteredTickets.value.filter((t) => t.status === "pending").length,
    on_progress: filteredTickets.value.filter((t) => t.status === "on_progress")
        .length,
    resolved: filteredTickets.value.filter((t) => t.status === "resolved")
        .length,
    rejected: filteredTickets.value.filter((t) => t.status === "rejected")
        .length,
}));

const dailyTrend = computed(() => {
    const data = {
        pending: [0, 0, 0, 0, 0, 0, 0],
        on_progress: [0, 0, 0, 0, 0, 0, 0],
        resolved: [0, 0, 0, 0, 0, 0, 0],
        rejected: [0, 0, 0, 0, 0, 0, 0],
        total: [0, 0, 0, 0, 0, 0, 0],
    };
    filteredTickets.value.forEach((ticket) => {
        const dayIdx = DateTime.fromISO(ticket.created_at).weekday - 1;
        if (dayIdx >= 0 && dayIdx < 7) {
            data.total[dayIdx]++;
            if (ticket.status in data) data[ticket.status][dayIdx]++;
        }
    });
    return data;
});

// Charts
let statusChart = null;
let trendChart = null;

watch(
    [ticketCounts, dailyTrend, activeStatusFilters],
    () => {
        if (statusChart) {
            statusChart.data.datasets[0].data = [
                ticketCounts.value.pending,
                ticketCounts.value.on_progress,
                ticketCounts.value.resolved,
                ticketCounts.value.rejected,
            ];
            statusChart.update();
        }
        if (trendChart) {
            trendChart.data.datasets.forEach((dataset) => {
                if (dataset.id !== "total") {
                    const statusKey = dataset.id.replace(/(_bar|_line)$/, "");
                    dataset.hidden =
                        !activeStatusFilters.value.includes(statusKey);
                    dataset.data = [...dailyTrend.value[statusKey]];
                } else {
                    dataset.data = [...dailyTrend.value.total];
                }
            });
            trendChart.update("none");
        }
    },
    { deep: true },
);

onMounted(async () => {
    await fetchTickets();
    await fetchStatistics(timeFilter.value);

    const statusCtx = document.getElementById("statusChart")?.getContext("2d");
    if (statusCtx) {
        statusChart = new Chart(statusCtx, {
            type: "doughnut",
            data: {
                labels: ["Menunggu", "Diproses", "Diselesaikan", "Dibatalkan"],
                datasets: [
                    {
                        data: [
                            ticketCounts.value.pending,
                            ticketCounts.value.on_progress,
                            ticketCounts.value.resolved,
                            ticketCounts.value.rejected,
                        ],
                        backgroundColor: [
                            colors.pending,
                            colors.on_progress,
                            colors.resolved,
                            colors.rejected,
                        ],
                        borderWidth: 0,
                        cutout: "65%",
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: "bottom",
                        labels: {
                            color: "#64748b",
                            font: { size: 10 },
                            padding: 10,
                            boxWidth: 10,
                            boxHeight: 10,
                        },
                    },
                },
            },
        });
    }

    const trendCtx = document.getElementById("trendChart")?.getContext("2d");
    if (trendCtx) {
        trendChart = new Chart(trendCtx, {
            type: "bar",
            data: {
                labels: ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"],
                datasets: [
                    {
                        id: "total",
                        label: "Total",
                        type: "line",
                        data: dailyTrend.value.total,
                        borderColor: "#a78bfa",
                        tension: 0.4,
                        borderDash: [5, 5],
                        pointRadius: 0,
                        borderWidth: 2,
                        order: 0,
                    },
                    {
                        id: "pending_bar",
                        label: "Menunggu",
                        data: dailyTrend.value.pending,
                        backgroundColor: colors.pending,
                        borderRadius: 3,
                        barPercentage: 0.5,
                        order: 2,
                    },
                    {
                        id: "on_progress_bar",
                        label: "Diproses",
                        data: dailyTrend.value.on_progress,
                        backgroundColor: colors.on_progress,
                        borderRadius: 3,
                        barPercentage: 0.5,
                        order: 2,
                    },
                    {
                        id: "resolved_bar",
                        label: "Diselesaikan",
                        data: dailyTrend.value.resolved,
                        backgroundColor: colors.resolved,
                        borderRadius: 3,
                        barPercentage: 0.5,
                        order: 2,
                    },
                    {
                        id: "rejected_bar",
                        label: "Dibatalkan",
                        data: dailyTrend.value.rejected,
                        backgroundColor: colors.rejected,
                        borderRadius: 3,
                        barPercentage: 0.5,
                        order: 2,
                    },
                    {
                        id: "pending_line",
                        label: "Tren Menunggu",
                        type: "line",
                        data: dailyTrend.value.pending,
                        borderColor: colors.pending,
                        borderWidth: 2,
                        pointRadius: 3,
                        tension: 0.3,
                        order: 1,
                    },
                    {
                        id: "on_progress_line",
                        label: "Tren Diproses",
                        type: "line",
                        data: dailyTrend.value.on_progress,
                        borderColor: colors.on_progress,
                        borderWidth: 2,
                        pointRadius: 3,
                        tension: 0.3,
                        order: 1,
                    },
                    {
                        id: "resolved_line",
                        label: "Tren Diselesaikan",
                        type: "line",
                        data: dailyTrend.value.resolved,
                        borderColor: colors.resolved,
                        borderWidth: 2,
                        pointRadius: 3,
                        tension: 0.3,
                        order: 1,
                    },
                    {
                        id: "rejected_line",
                        label: "Tren Dibatalkan",
                        type: "line",
                        data: dailyTrend.value.rejected,
                        borderColor: colors.rejected,
                        borderWidth: 2,
                        pointRadius: 3,
                        tension: 0.3,
                        order: 1,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { mode: "index", intersect: false },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: "rgba(0,0,0,0.05)" },
                        ticks: { color: "#94a3b8", font: { size: 10 } },
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: "#94a3b8", font: { size: 10 } },
                    },
                },
            },
        });
    }
    feather.replace();
});

const labelMap = {
    pending: "Menunggu",
    on_progress: "Diproses",
    resolved: "Diselesaikan",
    rejected: "Dibatalkan",
};

const timeLabel = (f) =>
    f === "today"
        ? "Hari Ini"
        : f === "week"
          ? "Minggu Ini"
          : f === "month"
            ? "Bulan Ini"
            : "Tahun Ini";
</script>

<template>
    <div class="db-page">
        <!-- STATUS CARDS -->
        <div class="db-status-row">
            <div
                class="db-scard db-scard--pending"
                @click="goToTicketManagement"
            >
                <div>
                    <div class="db-scard__label">MENUNGGU</div>
                    <div class="db-scard__val">{{ ticketCounts.pending }}</div>
                </div>
                <div class="db-scard__icon"><i data-feather="clock"></i></div>
            </div>
            <div
                class="db-scard db-scard--on_progress"
                @click="goToTicketManagement"
            >
                <div>
                    <div class="db-scard__label">DIPROSES</div>
                    <div class="db-scard__val">
                        {{ ticketCounts.on_progress }}
                    </div>
                </div>
                <div class="db-scard__icon">
                    <i data-feather="activity"></i>
                </div>
            </div>
            <div
                class="db-scard db-scard--rejected"
                @click="goToTicketManagement"
            >
                <div>
                    <div class="db-scard__label">DIBATALKAN</div>
                    <div class="db-scard__val">{{ ticketCounts.rejected }}</div>
                </div>
                <div class="db-scard__icon">
                    <i data-feather="x-circle"></i>
                </div>
            </div>
            <div
                class="db-scard db-scard--resolved"
                @click="goToTicketManagement"
            >
                <div>
                    <div class="db-scard__label">DISELESAIKAN</div>
                    <div class="db-scard__val">{{ ticketCounts.resolved }}</div>
                </div>
                <div class="db-scard__icon">
                    <i data-feather="check-circle"></i>
                </div>
            </div>
        </div>

        <!-- CHARTS ROW -->
        <div class="db-charts-row">
            <!-- Trend Chart Panel -->
            <div class="db-panel">
                <div class="db-panel__head">
                    <span class="db-panel__title">Ringkasan Status Tiket</span>
                    <div class="db-tabs">
                        <button
                            v-for="f in ['today', 'week', 'month', 'year']"
                            :key="f"
                            @click="timeFilter = f"
                            :class="[
                                'db-tab',
                                timeFilter === f ? 'db-tab--active' : '',
                            ]"
                        >
                            {{ timeLabel(f) }}
                        </button>
                    </div>
                </div>
                <div class="db-chart-wrap">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>

            <!-- Right: stat cards + donut -->
            <div class="db-right-col">
                <div class="db-stat-cards">
                    <div class="db-statcard" @click="goToUser">
                        <i data-feather="users" class="db-statcard__ico"></i>
                        <div class="db-statcard__val">
                            {{ statistic?.cards?.total_user || 0 }}
                        </div>
                        <div class="db-statcard__lbl">Total Pengguna</div>
                    </div>
                    <div class="db-statcard" @click="goToStaff">
                        <i data-feather="shield" class="db-statcard__ico"></i>
                        <div class="db-statcard__val">
                            {{ statistic?.cards?.total_admin || 0 }}
                        </div>
                        <div class="db-statcard__lbl">Total Karyawan</div>
                    </div>
                </div>
                <div class="db-panel db-panel--donut">
                    <div class="db-donut-wrap">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- RECENT TICKETS TABLE -->
        <div class="db-panel">
            <div class="db-panel__head">
                <span class="db-panel__title">Tiket Terakhir</span>
                <div class="db-tabs">
                    <button
                        v-for="f in ['today', 'week', 'month', 'year']"
                        :key="f"
                        @click="timeFilter = f"
                        :class="[
                            'db-tab',
                            timeFilter === f ? 'db-tab--active' : '',
                        ]"
                    >
                        {{ timeLabel(f) }}
                    </button>
                </div>
            </div>
            <div class="db-table-wrap">
                <table class="db-table">
                    <thead>
                        <tr>
                            <th>TIKET</th>
                            <th>PENGGUNA</th>
                            <th>STATUS</th>
                            <th class="db-col-date">TANGGAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="ticket in filteredTickets.slice(0, 5)"
                            :key="ticket.id"
                            @click="goToDetail(ticket.code)"
                            class="db-tr"
                        >
                            <td>
                                <div class="db-tkt-subj">
                                    {{ ticket.subject }}
                                </div>
                                <div class="db-tkt-code">{{ ticket.code }}</div>
                            </td>
                            <td class="db-tkt-user">
                                {{ ticket.user?.name || "Tamu" }}
                            </td>
                            <td>
                                <span
                                    class="db-badge"
                                    :style="{
                                        backgroundColor: colors[ticket.status],
                                    }"
                                >
                                    {{ labelMap[ticket.status] }}
                                </span>
                            </td>
                            <td class="db-tkt-date">
                                {{
                                    DateTime.fromISO(
                                        ticket.created_at,
                                    ).toFormat("dd LLL yyyy HH:mm")
                                }}
                            </td>
                        </tr>
                        <tr v-if="filteredTickets.length === 0">
                            <td colspan="4" class="db-empty">
                                Tidak ada data tiket untuk rentang ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="db-table-foot">
                <button @click="goToTicketManagement" class="db-btn-all">
                    Lihat Semua
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* ===== BASE ===== */
.db-page {
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-height: 100%;
    background: #f9fafb;
    font-family: "Segoe UI", sans-serif;
    color: #e2e8f0;
}

/* ===== STATUS CARDS ===== */
.db-status-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}

.db-scard {
    border-radius: 10px;
    padding: 18px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
    transition:
        filter 0.15s,
        transform 0.15s,
        box-shadow 0.15s;
}
.db-scard:hover {
    filter: brightness(1.08);
    transform: translateY(-2px);
}

.db-scard--pending    { background: linear-gradient(180deg, #1d4ed8 0%, #60a5fa 100%); }
.db-scard--on_progress{ background: linear-gradient(180deg, #b45309 0%, #fcd34d 100%); }
.db-scard--rejected   { background: linear-gradient(180deg, #991b1b 0%, #fca5a5 100%); }
.db-scard--resolved   { background: linear-gradient(180deg, #065f46 0%, #6ee7b7 100%); }

.db-scard__label {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.6px;
    color: rgba(255, 255, 255, 0.85);
    margin-bottom: 8px;
}
.db-scard__val {
    font-size: 36px;
    font-weight: 900;
    color: white;
    line-height: 1;
}
.db-scard__icon {
    width: 44px;
    height: 44px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.db-scard__icon svg {
    width: 22px;
    height: 22px;
    color: rgba(255, 255, 255, 0.9);
}

/* ===== CHARTS ROW ===== */
.db-charts-row {
    display: grid;
    grid-template-columns: 1fr 250px;
    gap: 14px;
    align-items: stretch;
}

/* ===== PANEL ===== */
.db-panel {
    background: #ffffff;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

.db-panel__head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 13px 18px;
    border-bottom: 1px solid #e5e7eb;
    gap: 8px;
}

.db-panel__title {
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
}

/* ===== TABS ===== */
.db-tabs {
    display: flex;
    background: #f1f5f9;
    border-radius: 6px;
    padding: 2px;
    gap: 2px;
}
.db-tab {
    padding: 4px 10px;
    font-size: 10px;
    font-weight: 600;
    border-radius: 5px;
    border: none;
    cursor: pointer;
    background: transparent;
    color: #94a3b8;
    transition: all 0.2s;
    white-space: nowrap;
}
.db-tab:hover {
    color: #475569;
}
.db-tab--active {
    background: #3b82f6;
    color: white;
}

/* ===== CHART ===== */
.db-chart-wrap {
    height: 250px;
    padding: 14px 18px 12px;
}

/* ===== RIGHT COL ===== */
.db-right-col {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.db-stat-cards {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.db-statcard {
    background: #ffffff;
    border-radius: 10px;
    padding: 16px 12px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 6px;
    cursor: pointer;
    transition: background 0.2s;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}
.db-statcard:hover {
    background: #f0f4ff;
}
.db-statcard__ico {
    width: 36px;
    height: 36px;
    color: #3b82f6;
}
.db-statcard__val {
    font-size: 22px;
    font-weight: 900;
    color: #1e293b;
}
.db-statcard__lbl {
    font-size: 9px;
    color: #94a3b8;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* ===== DONUT ===== */
.db-panel--donut .db-donut-wrap {
    height: 195px;
    padding: 14px;
}

/* ===== TABLE ===== */
.db-table-wrap {
    overflow-x: auto;
}
.db-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
.db-table thead tr {
    background: #f8fafc;
}
.db-table th {
    padding: 9px 18px;
    text-align: left;
    font-size: 10px;
    font-weight: 700;
    color: #94a3b8;
    letter-spacing: 0.5px;
}
.db-tr {
    border-top: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background 0.15s;
}
.db-tr:hover {
    background: #eff6ff;
}
.db-table td {
    padding: 10px 18px;
    vertical-align: middle;
}

.db-tkt-subj {
    font-size: 12px;
    font-weight: 600;
    color: #1e293b;
}
.db-tkt-code {
    font-size: 10px;
    color: #94a3b8;
    font-family: monospace;
    margin-top: 2px;
}
.db-tkt-user {
    font-size: 12px;
    color: #475569;
}
.db-tkt-date {
    font-size: 11px;
    color: #94a3b8;
    white-space: nowrap;
}

.db-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    color: white;
}

.db-empty {
    text-align: center;
    padding: 28px;
    color: #94a3b8;
    font-style: italic;
    font-size: 12px;
}

.db-table-foot {
    padding: 12px 18px;
    display: flex;
    justify-content: flex-end;
    border-top: 1px solid #f1f5f9;
}
.db-btn-all {
    background: #3b82f6;
    color: white;
    border: none;
    border-radius: 6px;
    padding: 7px 18px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
}
.db-btn-all:hover {
    background: #2563eb;
}

/* ===========================
   RESPONSIVE
   =========================== */

/* Tablet landscape (≤1024px) */
@media (max-width: 1024px) {
    .db-charts-row {
        grid-template-columns: 1fr;
    }
    .db-status-row {
        grid-template-columns: repeat(2, 1fr);
    }
    .db-right-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }
    .db-stat-cards {
        grid-template-columns: 1fr 1fr;
    }
    .db-panel--donut .db-donut-wrap {
        height: 240px;
    }
}

/* Tablet portrait (≤768px) */
@media (max-width: 768px) {
    .db-page {
        padding: 12px;
        gap: 12px;
    }
    .db-status-row {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    .db-scard {
        padding: 14px 16px;
    }
    .db-scard__val {
        font-size: 28px;
    }
    .db-scard__icon {
        width: 38px;
        height: 38px;
    }
    .db-charts-row {
        grid-template-columns: 1fr;
    }
    .db-right-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }
    .db-panel__head {
        flex-wrap: wrap;
        gap: 8px;
    }
    .db-chart-wrap {
        height: 200px;
    }
    .db-panel--donut .db-donut-wrap {
        height: 220px;
    }
    .db-table th,
    .db-table td {
        padding: 8px 12px;
    }
    .db-tabs {
        flex-wrap: wrap;
    }
    /* Sembunyikan kolom Tanggal */
    .db-col-date {
        display: none;
    }
}

/* Mobile (≤480px) — PERBAIKAN UTAMA */
@media (max-width: 480px) {
    .db-page {
        padding: 10px;
        gap: 10px;
        /* Pastikan tidak ada overflow horizontal */
        overflow-x: hidden;
    }

    /* 4 kartu status dalam 2 kolom */
    .db-status-row {
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }
    .db-scard {
        padding: 12px 14px;
        border-radius: 8px;
    }
    .db-scard__label {
        font-size: 9px;
        margin-bottom: 4px;
    }
    .db-scard__val {
        font-size: 24px;
    }
    .db-scard__icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
    }
    .db-scard__icon svg {
        width: 16px;
        height: 16px;
    }

    /* Charts: full width, vertikal */
    .db-charts-row {
        grid-template-columns: 1fr;
    }

    /* Right col: vertikal penuh */
    .db-right-col {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    /* Stat cards: 2 kolom */
    .db-stat-cards {
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }
    .db-statcard {
        padding: 12px 8px;
    }
    .db-statcard__ico {
        width: 28px;
        height: 28px;
    }
    .db-statcard__val {
        font-size: 18px;
    }
    .db-statcard__lbl {
        font-size: 8px;
    }

    /* Panel header: wrap ke bawah */
    .db-panel__head {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
        padding: 10px 14px;
    }
    .db-panel__title {
        font-size: 12px;
    }

    /* Tabs: sejajar penuh */
    .db-tabs {
        width: 100%;
        display: flex;
        flex-wrap: nowrap;
    }
    .db-tab {
        flex: 1;
        text-align: center;
        padding: 5px 4px;
        font-size: 9px;
    }

    /* Chart height lebih kecil */
    .db-chart-wrap {
        height: 180px;
        padding: 10px 12px;
    }
    .db-panel--donut .db-donut-wrap {
        height: 200px;
        padding: 10px;
    }

    /* Table: sembunyikan kolom Tanggal & Pengguna agar tidak tumpah */
    .db-col-date {
        display: none;
    }

    .db-table th,
    .db-table td {
        padding: 8px 10px;
    }
    .db-tkt-subj {
        font-size: 11px;
    }
    .db-tkt-user {
        font-size: 11px;
        max-width: 80px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .db-badge {
        padding: 2px 7px;
        font-size: 9px;
    }

    .db-table-foot {
        padding: 10px 14px;
    }
    .db-btn-all {
        width: 100%;
        text-align: center;
        padding: 9px;
        font-size: 13px;
    }
}

/* Extra small (≤360px) */
@media (max-width: 360px) {
    .db-scard__val {
        font-size: 20px;
    }
    .db-scard__label {
        font-size: 8px;
    }
    .db-scard__icon {
        display: none; /* sembunyikan icon agar nilai lebih besar */
    }
    .db-tab {
        font-size: 8px;
        padding: 4px 2px;
    }
    /* Sembunyikan kolom Pengguna juga di layar sangat sempit */
    .db-table th:nth-child(2),
    .db-table td:nth-child(2) {
        display: none;
    }
}
</style>
