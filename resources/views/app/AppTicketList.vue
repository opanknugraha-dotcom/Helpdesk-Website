<script setup>
import { onMounted, ref, watch, computed } from 'vue'
import { useTicketStore } from '@/stores/ticket'
import { storeToRefs } from 'pinia'
import { debounce } from 'lodash'
import feather from 'feather-icons'
import { DateTime } from 'luxon'
import { useRouter } from 'vue-router'

const router = useRouter()
const ticketStore = useTicketStore()
const { tickets, success } = storeToRefs(ticketStore)
const { fetchTickets } = ticketStore

const filters = ref({
    search: '',
    status: '',
    priority: '',
    date: '',
})

watch(filters, debounce(async () => {
    await fetchTickets(filters.value)
}, 300), { deep: true })

onMounted(async () => {
    await fetchTickets()
    feather.replace()
})

const getStatusColor = (status) => {
    const colors = {
        'open': 'bg-blue-100 text-blue-800',
        'pending': 'bg-blue-100 text-blue-800',
        'onprogress': 'bg-yellow-100 text-yellow-800',
        'on_progress': 'bg-yellow-100 text-yellow-800',
        'resolved': 'bg-green-100 text-green-800',
        'rejected': 'bg-red-100 text-red-800',
    }
    return colors[status] || 'bg-gray-100 text-gray-800'
}

const getPriorityColor = (priority) => {
    const colors = {
        'low': 'bg-green-100 text-green-800',
        'medium': 'bg-orange-100 text-orange-800',
        'high': 'bg-red-100 text-red-800',
    }
    return colors[priority] || 'bg-gray-100 text-gray-800'
}

const formatDate = (date) => {
    return DateTime.fromISO(date).toFormat('dd-MMM-yyyy HH:mm')
}
</script>

<template>
  <!-- WRAPPER: putih & rapi seperti desain -->
  <div class="px-6 py-6">

    <!-- HEADER -->
    <div class="flex items-start justify-between">
      <div>
        <div class="h-px bg-gray-200 mt-3 w-full"></div>
      </div>

      <RouterLink
        :to="{ name: 'app.ticket.create' }"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-md bg-[#2F4B79] text-white text-sm font-semibold shadow hover:opacity-90 transition"
      >
        <i data-feather="plus" class="w-4 h-4"></i>
        Create New Tickets
      </RouterLink>
    </div>

    <!-- FILTER BOX -->
    <div class="mt-6 bg-white rounded-lg shadow-md border border-gray-100 p-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
        <!-- Search -->
        <div class="relative">
          <i data-feather="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
          <input
            v-model="filters.search"
            type="text"
            placeholder="Search Tickets..."
            class="w-full h-10 pl-10 pr-3 rounded-md border border-gray-200 bg-white text-sm
                   focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
          />
        </div>

        <!-- Status -->
        <select
          v-model="filters.status"
          class="w-full h-10 rounded-md border border-gray-200 bg-white px-3 text-sm
                 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
        >
          <option value="">All Status</option>
          <option value="open">Open</option>
          <option value="onprogress">In Progress</option>
          <option value="resolved">Resolved</option>
          <option value="rejected">Rejected</option>
        </select>

        <!-- Priority -->
        <select
          v-model="filters.priority"
          class="w-full h-10 rounded-md border border-gray-200 bg-white px-3 text-sm
                 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
        >
          <option value="">All Priorities</option>
          <option value="low">Low</option>
          <option value="medium">Medium</option>
          <option value="high">High</option>
        </select>

        <!-- Date -->
        <select
          v-model="filters.date"
          class="w-full h-10 rounded-md border border-gray-200 bg-white px-3 text-sm
                 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
        >
          <option value="">All Dates</option>
          <option value="today">Today</option>
          <option value="week">This Week</option>
          <option value="month">This Month</option>
        </select>
      </div>
    </div>

        <!-- Tickets List -->
            <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                <div v-if="tickets && tickets.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No Tiket</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Judul</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Prioritas</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dibuat</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="ticket in tickets" :key="ticket.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">{{ ticket.code }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ ticket.title }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getStatusColor(ticket.status)" class="px-3 py-1 inline-flex items-center text-xs font-medium rounded-full">
                                        {{ ticket.status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getPriorityColor(ticket.priority)" class="px-3 py-1 inline-flex items-center text-xs font-medium rounded-full">
                                        {{ ticket.priority }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ formatDate(ticket.created_at) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <RouterLink :to="{ name: 'app.ticket.detail', params: { code: ticket.code } }"
                                        class="text-blue-600 hover:text-blue-900">
                                        Lihat Detail
                                    </RouterLink>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="px-6 py-8 text-center">
                    <i data-feather="inbox" class="mx-auto h-12 w-12 text-gray-400"></i>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">Tidak ada tiket</h3>
                    <p class="mt-1 text-sm text-gray-500">Mulai dengan membuat tiket baru</p>
                    <div class="mt-6">
                        <RouterLink :to="{ name: 'app.ticket.create' }"
                            class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                            <i data-feather="plus" class="w-4 h-4 mr-2"></i>
                            Buat Tiket
                        </RouterLink>
                    </div>
                </div>
            </div>
        </div>
</template>
