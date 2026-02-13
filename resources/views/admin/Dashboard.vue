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

const ticketCounts = computed(() => {
    return {
        pending: filteredTickets.value.filter((t) => t.status === "pending")
            .length,
        on_progress: filteredTickets.value.filter(
            (t) => t.status === "on_progress",
        ).length,
        resolved: filteredTickets.value.filter((t) => t.status === "resolved")
            .length,
        rejected: filteredTickets.value.filter((t) => t.status === "rejected")
            .length,
    };
});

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
                labels: ["Pending", "On Progress", "Resolved", "Rejected"],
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
                        cutout: "75%",
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
            },
        });
    }

    const trendCtx = document.getElementById("trendChart")?.getContext("2d");
    if (trendCtx) {
        trendChart = new Chart(trendCtx, {
            type: "bar",
            data: {
                labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
                datasets: [
                    {
                        id: "total",
                        label: "Overall Total",
                        type: "line",
                        data: dailyTrend.value.total,
                        borderColor: "#6366f1",
                        tension: 0.4,
                        borderDash: [5, 5],
                        pointRadius: 0,
                        borderWidth: 2,
                        order: 0,
                    },
                    {
                        id: "pending_bar",
                        label: "Pending",
                        data: dailyTrend.value.pending,
                        backgroundColor: colors.pending,
                        borderRadius: 4,
                        barPercentage: 0.5,
                        order: 2,
                    },
                    {
                        id: "on_progress_bar",
                        label: "On Progress",
                        data: dailyTrend.value.on_progress,
                        backgroundColor: colors.on_progress,
                        borderRadius: 4,
                        barPercentage: 0.5,
                        order: 2,
                    },
                    {
                        id: "resolved_bar",
                        label: "Resolved",
                        data: dailyTrend.value.resolved,
                        backgroundColor: colors.resolved,
                        borderRadius: 4,
                        barPercentage: 0.5,
                        order: 2,
                    },
                    {
                        id: "rejected_bar",
                        label: "Rejected",
                        data: dailyTrend.value.rejected,
                        backgroundColor: colors.rejected,
                        borderRadius: 4,
                        barPercentage: 0.5,
                        order: 2,
                    },
                    {
                        id: "pending_line",
                        label: "Pending Trend",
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
                        label: "On Progress Trend",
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
                        label: "Resolved Trend",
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
                        label: "Rejected Trend",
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
                    y: { beginAtZero: true, grid: { color: "#f3f4f6" } },
                    x: { grid: { display: false } },
                },
            },
        });
    }
    feather.replace();
});
</script>

<template>
    <div class="p-6 bg-gray-50 min-h-screen space-y-6 font-sans">
        <div
            class="flex flex-col md:flex-row md:items-center justify-between gap-4"
        >
            <div>
                <h2 class="text-2xl font-bold text-gray-800">
                    Advanced Dashboard
                </h2>
                <p class="text-gray-500 text-sm">
                    Monitoring System ({{ timeFilter.toUpperCase() }})
                </p>
            </div>
            <div class="inline-flex bg-gray-200 p-1 rounded-xl shadow-inner">
                <button
                    v-for="f in ['today', 'week', 'month', 'year']"
                    :key="f"
                    @click="timeFilter = f"
                    :class="[
                        'px-4 py-1.5 text-xs font-semibold rounded-lg transition-all',
                        timeFilter === f
                            ? 'bg-slate-700 text-white shadow-md'
                            : 'text-gray-600 hover:bg-gray-300',
                    ]"
                >
                    {{ f.toUpperCase() }}
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div
                @click="goToUser"
                class="bg-indigo-600 rounded-2xl p-6 text-white shadow-lg flex items-center justify-between cursor-pointer group hover:bg-indigo-700 transition-all active:scale-95"
            >
                <div>
                    <p
                        class="text-indigo-100 text-xs font-bold uppercase tracking-widest"
                    >
                        Active Users
                    </p>
                    <h3 class="text-4xl font-black mt-1">
                        {{ statistic?.cards?.total_user || 0 }}
                    </h3>
                </div>
                <div
                    class="p-4 bg-white/20 rounded-xl group-hover:rotate-12 transition-transform"
                >
                    <i data-feather="users"></i>
                </div>
            </div>

            <div
                @click="goToStaff"
                class="bg-slate-800 rounded-2xl p-6 text-white shadow-lg flex items-center justify-between cursor-pointer group hover:bg-slate-900 transition-all active:scale-95"
            >
                <div>
                    <p
                        class="text-slate-300 text-xs font-bold uppercase tracking-widest"
                    >
                        System Admins
                    </p>
                    <h3 class="text-4xl font-black mt-1">
                        {{ statistic?.cards?.total_admin || 0 }}
                    </h3>
                </div>
                <div
                    class="p-4 bg-white/20 rounded-xl group-hover:rotate-12 transition-transform"
                >
                    <i data-feather="shield"></i>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div
                v-for="(val, key) in ticketCounts"
                :key="key"
                class="bg-white rounded-2xl shadow-sm p-5 border-l-4"
                :style="{ borderLeftColor: colors[key] }"
            >
                <p
                    class="text-[10px] font-black text-gray-400 uppercase tracking-widest"
                >
                    {{ key.replace("_", " ") }}
                </p>
                <h3 class="text-2xl font-black text-gray-800">{{ val }}</h3>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-6">
            <div
                class="col-span-12 lg:col-span-8 bg-white rounded-2xl shadow-sm p-6 border border-gray-100"
            >
                <div class="flex justify-between items-center mb-8">
                    <h3 class="font-bold text-gray-700">
                        Ticket Activity & Trends
                    </h3>
                    <div class="flex gap-2">
                        <button
                            v-for="s in [
                                'pending',
                                'on_progress',
                                'resolved',
                                'rejected',
                            ]"
                            :key="s"
                            @click="toggleStatusFilter(s)"
                            class="px-3 py-1 rounded-full text-[10px] font-bold uppercase border transition-all"
                            :style="
                                activeStatusFilters.includes(s)
                                    ? {
                                          backgroundColor: colors[s],
                                          color: 'white',
                                          borderColor: colors[s],
                                      }
                                    : {
                                          backgroundColor: 'white',
                                          color: '#9ca3af',
                                          borderColor: '#e5e7eb',
                                      }
                            "
                        >
                            {{ s === "on_progress" ? "ON" : s }}
                        </button>
                    </div>
                </div>
                <div class="h-[320px]"><canvas id="trendChart"></canvas></div>
            </div>

            <div
                class="col-span-12 lg:col-span-4 bg-white rounded-2xl shadow-sm p-6 border border-gray-100"
            >
                <h3 class="font-bold text-gray-700 mb-6">Status Composition</h3>
                <div class="h-[200px] relative">
                    <canvas id="statusChart"></canvas>
                    <div
                        class="absolute inset-0 flex items-center justify-center flex-col pointer-events-none mt-4"
                    >
                        <span class="text-2xl font-black text-gray-800">{{
                            filteredTickets.length
                        }}</span>
                        <span
                            class="text-[10px] text-gray-400 font-bold uppercase"
                            >Total Tickets</span
                        >
                    </div>
                </div>
                <div class="space-y-3 mt-8">
                    <div
                        v-for="(val, key) in ticketCounts"
                        :key="key"
                        class="flex justify-between items-center p-2 rounded-lg hover:bg-gray-50"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="w-3 h-3 rounded-full"
                                :style="{ backgroundColor: colors[key] }"
                            ></div>
                            <span
                                class="text-xs font-bold text-gray-500 uppercase"
                                >{{ key.replace("_", " ") }}</span
                            >
                        </div>
                        <span class="text-xs font-black text-gray-700">{{
                            val
                        }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden"
        >
            <div
                class="p-6 border-b border-gray-50 flex justify-between items-center"
            >
                <h3 class="font-bold text-gray-700">Recent Tickets</h3>
                <button
                    class="text-indigo-600 text-xs font-bold hover:underline"
                >
                    View All
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th
                                class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase"
                            >
                                Subject / ID
                            </th>
                            <th
                                class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase"
                            >
                                Requester
                            </th>
                            <th
                                class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase"
                            >
                                Status
                            </th>
                            <th
                                class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase"
                            >
                                Date
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr
                            v-for="ticket in filteredTickets.slice(0, 5)"
                            :key="ticket.id"
                            @click="goToDetail(ticket.code)"
                            class="hover:bg-indigo-50/30 transition-colors cursor-pointer group"
                        >
                            <td class="px-6 py-4">
                                <p
                                    class="text-sm font-bold text-gray-800 group-hover:text-indigo-600"
                                >
                                    {{ ticket.subject }}
                                </p>
                                <p class="text-[10px] text-gray-400 font-mono">
                                    {{ ticket.code }}
                                </p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm font-semibold text-gray-600">
                                    {{ ticket.user?.name || "Guest" }}
                                </p>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    class="px-3 py-1 rounded-full text-[10px] font-bold uppercase text-white shadow-sm"
                                    :style="{
                                        backgroundColor: colors[ticket.status],
                                    }"
                                >
                                    {{ ticket.status.replace("_", " ") }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-400">
                                {{
                                    DateTime.fromISO(
                                        ticket.created_at,
                                    ).toFormat("dd LLL yyyy")
                                }}
                            </td>
                        </tr>
                        <tr v-if="filteredTickets.length === 0">
                            <td
                                colspan="4"
                                class="px-6 py-12 text-center text-gray-400 text-sm italic"
                            >
                                No ticket data available for this range.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
