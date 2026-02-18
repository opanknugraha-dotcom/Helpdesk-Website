Dashboard.vue (app)
<script setup>
import { onMounted, ref, watch, computed } from 'vue'
import { useTicketStore } from '@/stores/ticket'
import { storeToRefs } from 'pinia'
import feather from 'feather-icons'
import { DateTime } from 'luxon'
import Chart from 'chart.js/auto'

const ticketStore = useTicketStore()
const { tickets, success } = storeToRefs(ticketStore)
const { fetchTickets } = ticketStore

// Refs untuk charts
const lineChartRef = ref(null)
const pieChartRef = ref(null)
let lineChartInstance = null
let pieChartInstance = null

// Filter waktu untuk ringkasan status
const selectedTimeFilter = ref('hari')
// Filter waktu untuk tiket terakhir
const selectedTicketTimeFilter = ref('hari')

// Statistik tiket berdasarkan status
const ticketStats = computed(() => ({
    menunggu: tickets.value.filter(t => t.status === 'open').length,
    diproses: tickets.value.filter(t => t.status === 'onprogress').length,
    dibatalkan: tickets.value.filter(t => t.status === 'rejected').length,
    diselesaikan: tickets.value.filter(t => t.status === 'resolved').length
}))

// Data pengguna dan karyawan
const userStats = ref({
    totalPengguna: 524,
    totalKaryawan: 505
})

// Format angka dengan K suffix
const formatNumber = (num) => {
    if (num >= 1000) {
        return (num / 1000).toFixed(0) + ' K'
    }
    return num.toString()
}

// Data untuk chart berdasarkan hari dalam seminggu
const getChartData = () => {
    const days = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']
    
    // Data dummy untuk line chart (bisa diganti dengan data real)
    const menungguData = [5, 8, 7, 5, 17, 6, 8]
    const diprosesData = [3, 6, 5, 8, 10, 4, 5]
    const dibatalkanData = [2, 4, 3, 4, 8, 3, 4]
    const diselesaikanData = [6, 10, 8, 10, 12, 10, 7]

    return {
        labels: days,
        datasets: [
            {
                label: 'Menunggu',
                data: menungguData,
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.5)',
                borderWidth: 2,
                tension: 0.4,
                fill: false,
                pointRadius: 4,
                pointBackgroundColor: 'rgb(59, 130, 246)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            },
            {
                label: 'Diproses',
                data: diprosesData,
                borderColor: 'rgb(249, 115, 22)',
                backgroundColor: 'rgba(249, 115, 22, 0.5)',
                borderWidth: 2,
                tension: 0.4,
                fill: false,
                pointRadius: 4,
                pointBackgroundColor: 'rgb(249, 115, 22)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            },
            {
                label: 'Dibatalkan',
                data: dibatalkanData,
                borderColor: 'rgb(220, 38, 38)',
                backgroundColor: 'rgba(220, 38, 38, 0.5)',
                borderWidth: 2,
                tension: 0.4,
                fill: false,
                pointRadius: 4,
                pointBackgroundColor: 'rgb(220, 38, 38)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            },
            {
                label: 'Diselesaikan',
                data: diselesaikanData,
                borderColor: 'rgb(22, 163, 74)',
                backgroundColor: 'rgba(22, 163, 74, 0.5)',
                borderWidth: 2,
                tension: 0.4,
                fill: false,
                pointRadius: 4,
                pointBackgroundColor: 'rgb(22, 163, 74)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }
        ]
    }
}

// Inisialisasi Line Chart
const initLineChart = () => {
    if (lineChartInstance) {
        lineChartInstance.destroy()
    }

    const ctx = lineChartRef.value.getContext('2d')
    lineChartInstance = new Chart(ctx, {
        type: 'line',
        data: getChartData(),
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 30,
                    ticks: {
                        stepSize: 5,
                        color: '#6b7280',
                        font: {
                            size: 11
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                        drawBorder: false
                    }
                },
                x: {
                    ticks: {
                        color: '#6b7280',
                        font: {
                            size: 11
                        }
                    },
                    grid: {
                        display: false,
                        drawBorder: false
                    }
                }
            },
            interaction: {
                mode: 'nearest',
                axis: 'x',
                intersect: false
            }
        }
    })
}

// Inisialisasi Pie Chart
const initPieChart = () => {
    if (pieChartInstance) {
        pieChartInstance.destroy()
    }

    const ctx = pieChartRef.value.getContext('2d')
    pieChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Menunggu', 'Diproses', 'Dibatalkan', 'Diselesaikan'],
            datasets: [{
                data: [
                    ticketStats.value.menunggu || 1,
                    ticketStats.value.diproses || 1,
                    ticketStats.value.dibatalkan || 1,
                    ticketStats.value.diselesaikan || 1
                ],
                backgroundColor: [
                    'rgb(59, 130, 246)',
                    'rgb(249, 115, 22)',
                    'rgb(220, 38, 38)',
                    'rgb(22, 163, 74)'
                ],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            const label = context.label || ''
                            const value = context.parsed || 0
                            const total = context.dataset.data.reduce((a, b) => a + b, 0)
                            const percentage = ((value / total) * 100).toFixed(1)
                            return label + ': ' + value + ' (' + percentage + '%)'
                        }
                    }
                }
            }
        }
    })
}

// Format status untuk ditampilkan
const getStatusLabel = (status) => {
    const labels = {
        'open': 'Menunggu',
        'onprogress': 'Diproses',
        'resolved': 'Diselesaikan',
        'rejected': 'Dibatalkan'
    }
    return labels[status] || status
}

const formatTanggalIndonesia = (dateString) => {
    const date = DateTime.fromISO(dateString).setLocale('id')
    
    const bulanIndonesia = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ]

    const tanggal = date.day
    const bulan = bulanIndonesia[date.month - 1]
    const tahun = date.year
    const jam = date.hour.toString().padStart(2, '0')
    const menit = date.minute.toString().padStart(2, '0')

    return `${tanggal} ${bulan} ${tahun} ${jam}:${menit}`
}

// Ambil 5 tiket terakhir untuk ditampilkan
const recentTickets = computed(() => {
    return tickets.value.slice(0, 5)
})

// Set filter waktu untuk ringkasan
const setTimeFilter = (filter) => {
    selectedTimeFilter.value = filter
}

// Set filter waktu untuk tiket terakhir
const setTicketTimeFilter = (filter) => {
    selectedTicketTimeFilter.value = filter
}

onMounted(async () => {
    await fetchTickets()
    
    setTimeout(() => {
        initLineChart()
        initPieChart()
        feather.replace()
    }, 100)
})

watch(tickets, () => {
    setTimeout(() => {
        if (pieChartInstance) {
            pieChartInstance.data.datasets[0].data = [
                ticketStats.value.menunggu || 1,
                ticketStats.value.diproses || 1,
                ticketStats.value.dibatalkan || 1,
                ticketStats.value.diselesaikan || 1
            ]
            pieChartInstance.update()
        }
        feather.replace()
    }, 100)
})
</script>

<template>
    <div class="bg-gray-50 min-h-screen">
        <div class="p-8">
            <!-- Statistik Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                
                <!-- Card Menunggu -->
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl p-6 text-white shadow-lg hover:shadow-xl transition-all duration-300">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <p class="text-blue-100 text-sm font-medium mb-3">Menunggu</p>
                            <h3 class="text-5xl font-bold mb-1">{{ ticketCounts.open }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-xl backdrop-blur-sm">
                            <!-- ICON CLOCK - FILLED -->
                            <svg class="w-10 h-10 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C6.486 2 2 6.486 2 12s4.486 10 10 10 10-4.486 10-10S17.514 2 12 2zm0 18c-4.411 0-8-3.589-8-8s3.589-8 8-8 8 3.589 8 8-3.589 8-8 8z"></path>
                                <path d="M13 7h-2v5.414l3.293 3.293 1.414-1.414L13 11.586z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Card Diproses -->
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-2xl p-6 text-white shadow-lg hover:shadow-xl transition-all duration-300">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <p class="text-orange-100 text-sm font-medium mb-3">Diproses</p>
                            <h3 class="text-5xl font-bold mb-1">{{ ticketCounts.onprogress }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-xl backdrop-blur-sm">
                            <!-- ICON SPINNER - DENGAN ANIMASI -->
                            <svg class="w-10 h-10 text-white animate-spin-slow" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm0 18a8 8 0 1 1 8-8 8 8 0 0 1-8 8z"></path>
                                <path d="M12 6a6 6 0 0 0-6 6h2a4 4 0 0 1 4-4z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Card Dibatalkan -->
                <div class="bg-gradient-to-br from-red-600 to-red-700 rounded-2xl p-6 text-white shadow-lg hover:shadow-xl transition-all duration-300">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <p class="text-red-100 text-sm font-medium mb-3">Dibatalkan</p>
                            <h3 class="text-5xl font-bold mb-1">{{ ticketCounts.rejected }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-xl backdrop-blur-sm">
                            <!-- ICON X CIRCLE - FILLED -->
                            <svg class="w-10 h-10 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C6.486 2 2 6.486 2 12s4.486 10 10 10 10-4.486 10-10S17.514 2 12 2zm0 18c-4.411 0-8-3.589-8-8s3.589-8 8-8 8 3.589 8 8-3.589 8-8 8z"></path>
                                <path d="M14.707 7.293 12 10.586 9.293 7.879 7.879 9.293 10.586 12l-2.707 2.707 1.414 1.414L12 13.414l2.707 2.707 1.414-1.414L13.414 12l2.707-2.707z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Card Diselesaikan -->
                <div class="bg-gradient-to-br from-green-600 to-green-700 rounded-2xl p-6 text-white shadow-lg hover:shadow-xl transition-all duration-300">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <p class="text-green-100 text-sm font-medium mb-3">Diselesaikan</p>
                            <h3 class="text-5xl font-bold mb-1">{{ ticketCounts.resolved }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-xl backdrop-blur-sm">
                            <!-- ICON CHECK CIRCLE - FILLED -->
                            <svg class="w-10 h-10 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C6.486 2 2 6.486 2 12s4.486 10 10 10 10-4.486 10-10S17.514 2 12 2zm0 18c-4.411 0-8-3.589-8-8s3.589-8 8-8 8 3.589 8 8-3.589 8-8 8z"></path>
                                <path d="m10.933 13.519-2.226-2.226-1.414 1.414 3.774 3.774 5.702-6.84-1.538-1.282z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Tambahkan animasi spinner */
@keyframes spin-slow {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

.animate-spin-slow {
    animation: spin-slow 2s linear infinite;
}

/* ... CSS lainnya tetap sama ... */
</style>

<style scoped>
/* Custom animations */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-10px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.bg-white {
    animation: fadeIn 0.4s ease-in-out;
}

/* Gradient card hover effect */
.bg-gradient-to-br {
    position: relative;
    overflow: hidden;
}

.bg-gradient-to-br::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, transparent 0%, rgba(255, 255, 255, 0.1) 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.bg-gradient-to-br:hover::before {
    opacity: 1;
}

/* Custom scrollbar */
.overflow-x-auto::-webkit-scrollbar {
    height: 6px;
}

.overflow-x-auto::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* Table row hover effect */
tbody tr {
    transition: all 0.2s ease;
}

tbody tr:hover {
    transform: translateX(2px);
}

/* Button active state */
button:active {
    transform: scale(0.98);
}

/* Shadow transitions */
.shadow-sm {
    transition: box-shadow 0.3s ease;
}

.hover\:shadow-md:hover {
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
}

.hover\:shadow-xl:hover {
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

/* Chart container */
canvas {
    display: block;
    max-width: 100%;
}
</style>