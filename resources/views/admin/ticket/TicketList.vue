<script setup>
import { onMounted, ref, watch } from "vue";
import { useTicketStore } from "@/stores/ticket";
import { storeToRefs } from "pinia";
import { capitalize, debounce } from "lodash";
import feather from "feather-icons";
import { DateTime } from "luxon";

const ticketStore = useTicketStore();
// Ambil tickets dan loading dari store
const { tickets, loading } = storeToRefs(ticketStore);

const filters = ref({
    search: "",
    status: "",
    priority: "",
    date: "",
});

const formatStatus = (status) => {
    const statusMap = {
        pending: "Pending",
        on_progress: "On Progress",
        resolved: "Resolved",
        rejected: "Rejected",
    };
    return statusMap[status] || status;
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
    <div class="p-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="relative">
                        <input
                            type="text"
                            v-model="filters.search"
                            placeholder="Cari tiket..."
                            class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                        <i
                            data-feather="search"
                            class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"
                        ></i>
                    </div>
                    <select
                        v-model="filters.status"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-blue-500"
                    >
                        <option value="">Semua Status</option>
                        <option value="pending">Pending</option>
                        <option value="on_progress">On Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                    <select
                        v-model="filters.priority"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-blue-500"
                    >
                        <option value="">Semua Prioritas</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                    <select
                        v-model="filters.date"
                        class="border border-gray-200 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-blue-500"
                    >
                        <option value="">Semua Tanggal</option>
                        <option value="today">Hari Ini</option>
                        <option value="week">Minggu Ini</option>
                        <option value="month">Bulan Ini</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                            >
                                ID Tiket
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                            >
                                Judul
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                            >
                                Pelapor
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                            >
                                Status
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                            >
                                Prioritas
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                            >
                                Tanggal
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"
                            >
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    <tbody v-if="loading" class="bg-white">
                        <tr>
                            <td
                                colspan="7"
                                class="px-6 py-10 text-center text-sm text-gray-500"
                            >
                                <div
                                    class="flex justify-center items-center space-x-2"
                                >
                                    <div
                                        class="animate-spin rounded-full h-4 w-4 border-b-2 border-blue-600"
                                    ></div>
                                    <span>Memuat data tiket...</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>

                    <tbody v-else-if="tickets.length === 0" class="bg-white">
                        <tr>
                            <td
                                colspan="7"
                                class="px-6 py-10 text-center text-sm text-gray-500"
                            >
                                Tidak ada tiket ditemukan.
                            </td>
                        </tr>
                    </tbody>

                    <tbody v-else class="bg-white divide-y divide-gray-100">
                        <tr
                            v-for="ticket in tickets"
                            :key="ticket.code"
                            class="hover:bg-gray-50"
                        >
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600"
                            >
                                #{{ ticket.code }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-800">
                                    {{ ticket.title }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <img
                                        :src="`https://ui-avatars.com/api/?name=${ticket.user?.name}&background=0D8ABC&color=fff`"
                                        class="w-6 h-6 rounded-full"
                                    />
                                    <span class="ml-2 text-sm text-gray-800">{{
                                        ticket.user?.name || "Unknown"
                                    }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    class="px-3 py-1 text-xs font-medium rounded-full"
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
                                    {{ formatStatus(ticket.status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    class="px-3 py-1 text-xs font-medium rounded-full"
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
                            </td>
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"
                            >
                                {{
                                    DateTime.fromISO(
                                        ticket.created_at,
                                    ).toFormat("dd LLL yyyy HH:mm")
                                }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <RouterLink
                                    :to="{
                                        name: 'admin.ticket.detail',
                                        params: { code: ticket.code },
                                    }"
                                    class="inline-flex items-center px-3 py-2 text-white bg-blue-600 rounded-md hover:bg-blue-700 transition"
                                >
                                    <i
                                        data-feather="message-square"
                                        class="w-4 h-4 mr-2"
                                    ></i>
                                    Jawab
                                </RouterLink>

                                <div
                                    class="mt-2 text-[10px] text-gray-500 leading-tight"
                                >
                                    <p
                                        v-if="
                                            ticket.status === 'resolved' &&
                                            ticket.completed_by
                                        "
                                        class="text-green-600 font-medium"
                                    >
                                        Resolved by
                                        {{ ticket.completed_by.name }}
                                    </p>

                                    <p
                                        v-else-if="
                                            ticket.status === 'rejected' &&
                                            ticket.completed_by
                                        "
                                        class="text-red-600 font-medium"
                                    >
                                        Rejected by
                                        {{ ticket.completed_by.name }}
                                    </p>

                                    <p
                                        v-else-if="
                                            ticket.status === 'on_progress' &&
                                            ticket.completed_by
                                        "
                                        class="text-yellow-600 font-medium"
                                    >
                                        Progress by
                                        {{ ticket.completed_by.name }}
                                    </p>

                                    <p
                                        v-else-if="
                                            ticket.ticket_replies?.length > 0
                                        "
                                        class="italic"
                                    >
                                        Last reply:
                                        {{
                                            ticket.ticket_replies[
                                                ticket.ticket_replies.length - 1
                                            ].user.name
                                        }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
