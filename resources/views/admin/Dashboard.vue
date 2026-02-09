Berikut adalah kode lengkap yang telah disesuaikan. Perubahan utama meliputi penambahan properti `order` untuk memastikan garis selalu berada di atas batang (foreground), penambahan `label` unik pada setiap dataset agar tidak terjadi konflik rendering, serta perbaikan logika *regex* pada `watch` untuk menangani status `on_progress` dengan tepat.

```vue
<script setup>
import { onMounted, watch, ref, computed } from 'vue'
import { Chart } from 'chart.js/auto'
import { useDashboardStore } from '@/stores/dashboard'
import { useTicketStore } from '@/stores/ticket'
import { storeToRefs } from 'pinia'
import feather from 'feather-icons'
import { DateTime } from 'luxon'

// Store Initialization
const dashboardStore = useDashboardStore()
const { statistic } = storeToRefs(dashboardStore)
const { fetchStatistics } = dashboardStore

const ticketStore = useTicketStore()
const { tickets } = storeToRefs(ticketStore)
const { fetchTickets } = ticketStore

// --- STATE FILTER ---
const timeFilter = ref('month')
const activeStatusFilters = ref(['pending', 'on_progress', 'resolved', 'rejected'])

// Definisi Warna Sesuai Gambar Referensi
const colors = {
    pending: '#3182F6',     // Biru
    on_progress: '#F69402', // Oranye
    resolved: '#00B67A',    // Hijau
    rejected: '#F12E35'     // Merah
}

const toggleStatusFilter = (status) => {
    const index = activeStatusFilters.value.indexOf(status)
    if (index > -1) {
        if (activeStatusFilters.value.length > 1) activeStatusFilters.value.splice(index, 1)
    } else {
        activeStatusFilters.value.push(status)
    }
}

watch(timeFilter, (newVal) => {
    fetchStatistics(newVal)
})

const filteredTickets = computed(() => {
    if (!tickets.value) return []
    const now = DateTime.now()
    
    return tickets.value.filter(ticket => {
        const ticketDate = DateTime.fromISO(ticket.created_at)
        if (timeFilter.value === 'today') return ticketDate.hasSame(now, 'day')
        if (timeFilter.value === 'week') return ticketDate >= now.startOf('week') && ticketDate <= now.endOf('week')
        if (timeFilter.value === 'month') return ticketDate.hasSame(now, 'month')
        if (timeFilter.value === 'year') return ticketDate.hasSame(now, 'year')
        return true
    })
})

const ticketCounts = computed(() => {
    return {
        pending: filteredTickets.value.filter(t => t.status === 'pending').length,
        on_progress: filteredTickets.value.filter(t => t.status === 'on_progress').length,
        resolved: filteredTickets.value.filter(t => t.status === 'resolved').length,
        rejected: filteredTickets.value.filter(t => t.status === 'rejected').length
    }
})

const dailyTrend = computed(() => {
    const data = {
        pending: [0,0,0,0,0,0,0],
        on_progress: [0,0,0,0,0,0,0],
        resolved: [0,0,0,0,0,0,0],
        rejected: [0,0,0,0,0,0,0],
        total: [0,0,0,0,0,0,0]
    }
    filteredTickets.value.forEach(ticket => {
        const dayIdx = DateTime.fromISO(ticket.created_at).weekday - 1 
        if (dayIdx >= 0 && dayIdx < 7) {
            data.total[dayIdx]++
            if (ticket.status in data) data[ticket.status][dayIdx]++
        }
    })
    return data
})

let statusChart = null
let trendChart = null

watch([ticketCounts, dailyTrend, activeStatusFilters], () => {
    if (statusChart) {
        statusChart.data.datasets[0].data = [
            ticketCounts.value.pending, 
            ticketCounts.value.on_progress, 
            ticketCounts.value.resolved, 
            ticketCounts.value.rejected
        ]
        statusChart.update()
    }

    if (trendChart) {
        trendChart.data.datasets.forEach((dataset) => {
            if (dataset.id !== 'total') {
                // Perbaikan Regex: Menghapus _bar atau _line secara presisi
                const statusKey = dataset.id.replace(/(_bar|_line)$/, '');
                
                dataset.hidden = !activeStatusFilters.value.includes(statusKey)
                dataset.data = [...dailyTrend.value[statusKey]]
            } else {
                dataset.data = [...dailyTrend.value.total]
            }
        })
        trendChart.update('none')
    }
}, { deep: true })

onMounted(async () => {
    await fetchTickets()
    await fetchStatistics(timeFilter.value)

    const statusCtx = document.getElementById('statusChart')?.getContext('2d')
    if (statusCtx) {
        statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'On Progress', 'Resolved', 'Rejected'],
                datasets: [{
                    data: [ticketCounts.value.pending, ticketCounts.value.on_progress, ticketCounts.value.resolved, ticketCounts.value.rejected],
                    backgroundColor: [colors.pending, colors.on_progress, colors.resolved, colors.rejected],
                    borderWidth: 0, cutout: '75%'
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        })
    }

    const trendCtx = document.getElementById('trendChart')?.getContext('2d')
    if (trendCtx) {
        trendChart = new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [
                    { id: 'total', label: 'Overall Total', type: 'line', data: dailyTrend.value.total, borderColor: '#6366f1', tension: 0.4, borderDash: [5, 5], pointRadius: 0, borderWidth: 2, order: 0 },
                    
                    // Bar Datasets (Layer Bawah)
                    { id: 'pending_bar', label: 'Pending', data: dailyTrend.value.pending, backgroundColor: colors.pending, borderRadius: 4, barPercentage: 0.5, order: 2 },
                    { id: 'on_progress_bar', label: 'On Progress', data: dailyTrend.value.on_progress, backgroundColor: colors.on_progress, borderRadius: 4, barPercentage: 0.5, order: 2 },
                    { id: 'resolved_bar', label: 'Resolved', data: dailyTrend.value.resolved, backgroundColor: colors.resolved, borderRadius: 4, barPercentage: 0.5, order: 2 },
                    { id: 'rejected_bar', label: 'Rejected', data: dailyTrend.value.rejected, backgroundColor: colors.rejected, borderRadius: 4, barPercentage: 0.5, order: 2 },

                    // Line Datasets (Layer Atas agar terlihat jelas)
                    { id: 'pending_line', label: 'Pending Trend', type: 'line', data: dailyTrend.value.pending, borderColor: colors.pending, borderWidth: 2, pointRadius: 3, tension: 0.3, order: 1 },
                    { id: 'on_progress_line', label: 'On Progress Trend', type: 'line', data: dailyTrend.value.on_progress, borderColor: colors.on_progress, borderWidth: 2, pointRadius: 3, tension: 0.3, order: 1 },
                    { id: 'resolved_line', label: 'Resolved Trend', type: 'line', data: dailyTrend.value.resolved, borderColor: colors.resolved, borderWidth: 2, pointRadius: 3, tension: 0.3, order: 1 },
                    { id: 'rejected_line', label: 'Rejected Trend', type: 'line', data: dailyTrend.value.rejected, borderColor: colors.rejected, borderWidth: 2, pointRadius: 3, tension: 0.3, order: 1 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { 
                    legend: { display: false },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: { 
                    y: { beginAtZero: true, grid: { color: '#f3f4f6' } }, 
                    x: { grid: { display: false } } 
                }
            }
        })
    }
    feather.replace()
})
</script>

<template>
    <div class="p-6 bg-gray-50 min-h-screen space-y-6 font-sans">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Advanced Dashboard</h2>
                <p class="text-gray-500 text-sm">Real-time monitoring and ticket management.</p>
            </div>
            <div class="inline-flex bg-gray-200 p-1 rounded-xl">
                <button v-for="f in ['today', 'week', 'month', 'year']" :key="f"
                    @click="timeFilter = f"
                    :class="['px-4 py-1.5 text-xs font-semibold rounded-lg transition-all', 
                    timeFilter === f ? 'bg-slate-700 text-white shadow-lg' : 'text-gray-600 hover:bg-gray-300']">
                    {{ f.toUpperCase() }}
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-indigo-600 rounded-2xl p-6 text-white shadow-lg flex items-center justify-between">
                <div>
                    <p class="text-indigo-100 text-xs font-bold uppercase tracking-widest">Active Users</p>
                    <h3 class="text-4xl font-black mt-1">{{ statistic?.cards?.total_user || 0 }}</h3>
                </div>
                <div class="p-4 bg-white/20 rounded-xl"><i data-feather="users"></i></div>
            </div>
            <div class="bg-slate-800 rounded-2xl p-6 text-white shadow-lg flex items-center justify-between">
                <div>
                    <p class="text-slate-300 text-xs font-bold uppercase tracking-widest">Admins</p>
                    <h3 class="text-4xl font-black mt-1">{{ statistic?.cards?.total_admin || 0 }}</h3>
                </div>
                <div class="p-4 bg-white/20 rounded-xl"><i data-feather="shield"></i></div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div v-for="(val, key) in ticketCounts" :key="key" 
                class="bg-white rounded-2xl shadow-sm p-5 border-l-4 transition-all hover:shadow-md"
                :style="{ borderLeftColor: colors[key] }">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">{{ key.replace('_', ' ') }}</p>
                <h3 class="text-2xl font-black text-gray-800">{{ val }}</h3>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-6">
            <div class="col-span-12 lg:col-span-8 bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
                <div class="flex justify-between items-center mb-8">
                    <div>
                        <h3 class="font-bold text-gray-700">Ticket Activity & Trends</h3>
                        <p class="text-[10px] text-gray-400 italic font-medium mt-1">*Showing both daily volume and trend lines</p>
                    </div>
                    <div class="flex gap-2">
                        <button v-for="s in ['pending', 'on_progress', 'resolved', 'rejected']" :key="s"
                            @click="toggleStatusFilter(s)"
                            :class="['px-3 py-1 rounded-full text-[10px] font-bold uppercase border transition-all']"
                            :style="activeStatusFilters.includes(s) 
                                ? { backgroundColor: colors[s], color: 'white', borderColor: colors[s] } 
                                : { backgroundColor: 'white', color: '#9ca3af', borderColor: '#e5e7eb' }">
                            {{ s === 'on_progress' ? 'ON' : s }}
                        </button>
                    </div>
                </div>
                <div class="h-[320px]"><canvas id="trendChart"></canvas></div>
            </div>

            <div class="col-span-12 lg:col-span-4 bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
                <h3 class="font-bold text-gray-700 mb-6">Composition</h3>
                <div class="h-[200px] relative">
                    <canvas id="statusChart"></canvas>
                    <div class="absolute inset-0 flex items-center justify-center flex-col pointer-events-none mt-4">
                        <span class="text-2xl font-black text-gray-800">{{ filteredTickets.length }}</span>
                        <span class="text-[10px] text-gray-400 font-bold uppercase">Total</span>
                    </div>
                </div>
                <div class="space-y-3 mt-6">
                    <div v-for="(val, key) in ticketCounts" :key="key" class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: colors[key] }"></div>
                            <span class="text-xs font-bold text-gray-500 uppercase">{{ key.replace('_', ' ') }}</span>
                        </div>
                        <span class="text-xs font-black text-gray-700">{{ val }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex justify-between items-center">
                <h3 class="font-bold text-gray-700">Latest Tickets (Filtered)</h3>
                <span class="text-xs bg-indigo-50 text-indigo-600 px-3 py-1 rounded-full font-bold uppercase">Recent Activity</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase">Subject</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase">User</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase">Status</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="ticket in filteredTickets.slice(0, 5)" :key="ticket.id" class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-gray-800">{{ ticket.subject }}</p>
                                <p class="text-[10px] text-gray-400">#{{ ticket.id }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ ticket.user?.name || 'Unknown' }}</td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase text-white shadow-sm"
                                    :style="{ backgroundColor: colors[ticket.status] }">
                                    {{ ticket.status.replace('_', ' ') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-400">
                                {{ DateTime.fromISO(ticket.created_at).toFormat('dd LLL yyyy') }}
                            </td>
                        </tr>
                        <tr v-if="filteredTickets.length === 0">
                            <td colspan="4" class="px-6 py-10 text-center text-gray-400 text-sm italic">No tickets found for this period.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
