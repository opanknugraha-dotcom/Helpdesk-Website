<script setup>
import { ref, onMounted, computed, nextTick, watch } from 'vue'
import axios from '@/plugins/axios'
import { DateTime } from 'luxon'
import { useRouter } from 'vue-router'
import feather from 'feather-icons'

const router = useRouter()
const groupedNotifications = ref([])
const loading = ref(false)
const searchQuery = ref('')
const typeFilter = ref('')
const dateFilter = ref('')
const selectedGroup = ref(null)
const groupDetails = ref([])
const showDetailModal = ref(false)

const fetchGroupedNotifications = async () => {
    loading.value = true
    try {
        const params = {
            search: searchQuery.value,
            type: typeFilter.value,
            date_filter: dateFilter.value
        }
        
        const response = await axios.get('/notifications/grouped', { params })
        groupedNotifications.value = response.data.data

        await nextTick()
        feather.replace()

    } catch (error) {
        console.error('Failed to fetch notifications:', error)
    } finally {
        loading.value = false
    }
}

const viewGroupDetails = async (notification) => {
    try {
        const response = await axios.get('/notifications/group-details', {
            params: {
                related_type: notification.related_type,
                related_id: notification.related_id,
                type: notification.type
            }
        })
        groupDetails.value = response.data.data
        selectedGroup.value = notification
        showDetailModal.value = true

        // Mark notifications sebagai dibaca
        for (const detail of groupDetails.value) {
            if (!detail.read_at) {
                await axios.post(`/notifications/${detail.id}/read`)
            }
        }

        // Refresh list
        await fetchGroupedNotifications()

    } catch (error) {
        console.error('Failed to view group details:', error)
    }
}

const goToTicket = () => {
    if (selectedGroup.value && selectedGroup.value.related_type === 'App\\Models\\Ticket') {
        router.push({ 
            name: 'app.ticket.detail', 
            params: { code: selectedGroup.value.related_id } 
        })
        showDetailModal.value = false
    }
}

const formatDate = (date) => {
    const dt = DateTime.fromISO(date)
    const now = DateTime.now()
    
    if (dt.hasSame(now, 'day')) {
        return dt.toFormat('HH:mm')
    } else if (dt.hasSame(now.minus({ days: 1 }), 'day')) {
        return 'Kemarin'
    } else if (dt > now.minus({ days: 7 })) {
        return dt.toFormat('EEEE')
    } else {
        return dt.toFormat('dd MMM')
    }
}

const formatFullDate = (date) => {
    return DateTime.fromISO(date).toFormat('dd MMMM yyyy, HH:mm')
}

const getTypeLabel = (type) => {
    const labels = {
        'ticket_reply': 'Balasan Tiket',
        'ticket_status': 'Update Status',
        'verification': 'Verifikasi Akun'
    }
    return labels[type] || type
}

const getTypeIcon = (type) => {
    const icons = {
        'ticket_reply': 'message-square',
        'ticket_status': 'refresh-cw',
        'verification': 'check-circle'
    }
    return icons[type] || 'bell'
}

const openAttachment = (attachment) => {
    const url = `/storage/${attachment.file_path}`
    window.open(url, '_blank')
}

onMounted(() => {
    fetchGroupedNotifications()
    feather.replace()
})

watch(showDetailModal, async () => {
    await nextTick()
    feather.replace()
})
</script>

<template>
    <div class="p-6">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Notifikasi</h2>
            <p class="text-sm text-gray-600 mt-1">Lihat semua notifikasi Anda</p>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pencarian</label>
                    <input 
                        v-model="searchQuery"
                        @input="fetchGroupedNotifications()"
                        type="text"
                        placeholder="Cari judul atau pesan..."
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
                    >
                </div>

                <!-- Type Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Notifikasi</label>
                    <select 
                        v-model="typeFilter"
                        @change="fetchGroupedNotifications()"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="verification">Verifikasi Akun</option>
                        <option value="ticket_reply">Balasan Tiket</option>
                        <option value="ticket_status">Update Status</option>
                    </select>
                </div>

                <!-- Date Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Filter Tanggal</label>
                    <select 
                        v-model="dateFilter"
                        @change="fetchGroupedNotifications()"
                        class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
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

        <!-- Grouped Notifications List -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div v-if="loading" class="p-12 text-center">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                <p class="mt-4 text-gray-600">Memuat notifikasi...</p>
            </div>

            <div v-else-if="groupedNotifications.length === 0" class="p-12 text-center text-gray-500">
                <i data-feather="inbox" class="w-12 h-12 mx-auto mb-4 text-gray-300"></i>
                <p>Tidak ada notifikasi</p>
            </div>

            <div v-else class="divide-y divide-gray-100">
                <div 
                    v-for="notification in groupedNotifications"
                    :key="`${notification.related_id}-${notification.type}`"
                    @click="viewGroupDetails(notification)"
                    :class="[
                        'p-4 hover:bg-gray-50 cursor-pointer transition-colors',
                        notification.unread_count > 0 ? 'bg-blue-50' : ''
                    ]"
                >
                    <div class="flex items-start gap-4">
                        <div :class="[
                            'flex-shrink-0 w-12 h-12 rounded-full flex items-center justify-center',
                            notification.unread_count > 0 ? 'bg-blue-100' : 'bg-gray-100'
                        ]">
                            <i 
                                :data-feather="getTypeIcon(notification.type)"
                                :class="[
                                    'w-6 h-6',
                                    notification.unread_count > 0 ? 'text-blue-600' : 'text-gray-600'
                                ]"
                            ></i>
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <h4 :class="[
                                    'text-sm',
                                    notification.unread_count > 0 ? 'font-semibold text-gray-900' : 'font-medium text-gray-700'
                                ]">
                                    {{ notification.title }}
                                </h4>
                                <span class="text-xs text-gray-400 flex-shrink-0">
                                    {{ formatDate(notification.latest_date) }}
                                </span>
                            </div>

                            <p class="text-sm text-gray-600 line-clamp-2 mb-2">
                                {{ notification.latest_message }}
                            </p>

                            <div class="flex items-center gap-2 flex-wrap">
                                <span 
                                    :class="[
                                        'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium',
                                        notification.type === 'ticket_reply' ? 'bg-blue-100 text-blue-700' :
                                        notification.type === 'ticket_status' ? 'bg-yellow-100 text-yellow-700' :
                                        notification.type === 'verification' ? 'bg-green-100 text-green-700' :
                                        'bg-gray-100 text-gray-700'
                                    ]"
                                >
                                    {{ getTypeLabel(notification.type) }}
                                </span>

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

        <!-- Detail Modal -->
        <div 
            v-if="showDetailModal && selectedGroup"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
            @click.self="showDetailModal = false"
        >
            <div class="bg-white rounded-xl max-w-2xl w-full max-h-[90vh] overflow-hidden">
                <!-- Modal Header -->
                <div class="flex items-center justify-between p-6 border-b border-gray-100">
                    <h3 class="text-lg font-semibold text-gray-800">
                        {{ selectedGroup.title }}
                    </h3>
                    <button @click="showDetailModal = false" class="text-gray-400 hover:text-gray-600">
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="p-6 overflow-y-auto max-h-[calc(90vh-200px)]">
                    <div class="space-y-4">
                        <div 
                            v-for="detail in groupDetails"
                            :key="detail.id"
                            class="p-4 bg-gray-50 rounded-lg"
                        >
                            <div class="flex items-start justify-between mb-2">
                                <p class="font-medium text-gray-900">{{ detail.title }}</p>
                                <span class="text-xs text-gray-500">
                                    {{ formatFullDate(detail.created_at) }}
                                </span>
                            </div>
                            <p class="text-sm text-gray-600 whitespace-pre-line">{{ detail.message }}</p>

                            <!-- Attachments in detail -->
                            <div v-if="detail.attachments && detail.attachments.length" class="mt-3">
                                <h6 class="text-xs font-semibold text-gray-700 mb-2">Lampiran</h6>
                                <div class="grid grid-cols-2 gap-2">
                                    <div 
                                        v-for="attachment in detail.attachments"
                                        :key="attachment.id"
                                        @click="openAttachment(attachment)"
                                        class="flex items-center p-2 bg-white rounded hover:bg-gray-100 cursor-pointer transition-colors text-xs"
                                    >
                                        <i data-feather="file" class="w-4 h-4 text-gray-600 mr-2"></i>
                                        <span class="truncate">{{ attachment.file_name }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-6 border-t border-gray-100">
                    <button 
                        v-if="selectedGroup.related_type === 'App\\Models\\Ticket'"
                        @click="goToTicket"
                        class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                    >
                        Buka Detail Tiket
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