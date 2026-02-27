<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from '@/plugins/axios'
import { debounce } from 'lodash'
import feather from 'feather-icons'

// Reactive data
const knowledge = ref([])
const playlists = ref([])
const searchQuery = ref('')
const selectedPlaylist = ref(null)
const selectedItem = ref(null)
const fileUrl = ref('http://localhost:8000/storage/')

// 3 card kategori
const playlistCards = computed(() => {
    const top = (playlists.value || []).slice(0, 3)

    if (top.length === 0) {
        return [
            { id: 1, title: 'Instalasi Aircast', icon: 'download', desc: 'Panduan lengkap pemasangan, konfigurasi jaringan, dan aktivasi lisensi perangkat.' },
            { id: 2, title: 'Penggunaan Aircast', icon: 'book-open', desc: 'Pelajari cara memaksimalkan seluruh fitur siaran Aircast secara optimal.' },
            { id: 3, title: 'FAQ - Aircast', icon: 'help-circle', desc: 'Pusat solusi mandiri untuk kendala teknis dan pertanyaan umum.' },
        ]
    }

    const mapMeta = (name = '') => {
        const n = name.toLowerCase()
        if (n.includes('instal')) return { icon: 'download', desc: 'Panduan lengkap pemasangan, konfigurasi jaringan, dan aktivasi lisensi perangkat.' }
        if (n.includes('guna') || n.includes('penggunaan')) return { icon: 'book-open', desc: 'Pelajari cara memaksimalkan seluruh fitur siaran Aircast secara optimal.' }
        if (n.includes('faq') || n.includes('tanya')) return { icon: 'help-circle', desc: 'Pusat solusi mandiri untuk kendala teknis dan pertanyaan umum.' }
        return { icon: 'book-open', desc: 'Dokumentasi dan panduan untuk membantu Anda menyelesaikan masalah.' }
    }

    return top.map(p => {
        const meta = mapMeta(p.name)
        return { id: p.id, title: p.name, icon: meta.icon, desc: meta.desc }
    })
})

// Klik Read More → masuk ke list tutorial
const selectCategory = (playlistId) => {
    selectedPlaylist.value = playlistId
    searchQuery.value = ''
    setTimeout(() => feather.replace(), 50)
}

// Kembali ke halaman kategori
const backToCategory = () => {
    selectedPlaylist.value = null
    searchQuery.value = ''
    setTimeout(() => feather.replace(), 50)
}

// Filter tutorial berdasarkan search & playlist
const filteredKnowledge = computed(() => {
    let filtered = knowledge.value

    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase()
        filtered = filtered.filter(item =>
            item.title.toLowerCase().includes(query) ||
            item.description.toLowerCase().includes(query)
        )
    }

    if (selectedPlaylist.value) {
        filtered = filtered.filter(item => item.playlist_id === selectedPlaylist.value)
    }

    return filtered
})

// Methods
const fetchKnowledge = async () => {
    try {
        const response = await axios.get('/knowledge', {
            params: {
                search: searchQuery.value,
                playlist_id: selectedPlaylist.value || 'all'
            }
        })
        knowledge.value = response.data
    } catch (error) {
        console.error('Failed to fetch knowledge:', error)
    }
}

const fetchPlaylists = async () => {
    try {
        const response = await axios.get('/playlists')
        playlists.value = response.data
    } catch (error) {
        console.error('Failed to fetch playlists:', error)
    }
}

const getYoutubeID = (url) => {
    if (!url) return null
    const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/
    const match = url.match(regExp)
    return (match && match[2].length === 11) ? match[2] : null
}

const getPlaylistName = (playlistId) => {
    const playlist = playlists.value.find(p => p.id === playlistId)
    return playlist ? playlist.name : null
}

const formatDate = (dateString) => {
    if (!dateString) return '-'
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric'
    })
}

const isImage = (path) => path?.match(/\.(jpg|jpeg|png|gif|webp)$/i)
const isVideo = (path) => path?.match(/\.(mp4|webm|ogg)$/i)

const openDetail = (item) => {
    selectedItem.value = item
    document.body.style.overflow = 'hidden'
}

const closeDetail = () => {
    selectedItem.value = null
    document.body.style.overflow = 'auto'
}

watch([searchQuery, selectedPlaylist], debounce(() => {
    fetchKnowledge()
}, 300))

onMounted(async () => {
    await Promise.all([fetchKnowledge(), fetchPlaylists()])
    feather.replace()
})
</script>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.prose {
    color: #374151;
    line-height: 1.75;
}
.prose h1, .prose h2, .prose h3, .prose h4, .prose h5, .prose h6 {
    color: #111827;
    font-weight: 600;
    margin-top: 1.5em;
    margin-bottom: 0.5em;
}
.prose p { margin-bottom: 1em; }
.prose ul, .prose ol { margin-bottom: 1em; padding-left: 1.5em; }
.prose li { margin-bottom: 0.25em; }
</style>

<template>
<div class="knowledge-container pb-20">

    <!-- ===================== -->
    <!-- HALAMAN KATEGORI (3 card) -->
    <!-- ===================== -->
    <div v-if="!selectedPlaylist">
        <div class="text-center mt-10 px-4">
            <h1 class="text-3xl font-bold text-gray-900">Knowledge Base</h1>
            <p class="mt-4 max-w-3xl mx-auto text-xl text-gray-500 leading-relaxed">
                "Selamat datang di Pusat Bantuan Aircast. Kami menyediakan dokumentasi
                komprehensif untuk membantu Anda melakukan instalasi dengan mudah dan
                menyelesaikan troubleshoot secara mandiri demi pengalaman siaran yang tanpa
                hambatan."
            </p>
        </div>

        <div class="mt-12 flex justify-center px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-10 max-w-5xl w-full">
                <div
                    v-for="card in playlistCards"
                    :key="card.id"
                    class="bg-white rounded-[28px] border border-gray-200 shadow-[0_10px_30px_rgba(0,0,0,0.10)]
                           px-10 py-12 text-center flex flex-col items-center"
                    style="min-height: 340px;"
                >
                    <div class="w-16 h-16 rounded-2xl bg-blue-50 flex items-center justify-center mb-6">
                        <i :data-feather="card.icon" class="w-10 h-10 text-blue-600"></i>
                    </div>

                    <h3 class="text-base font-semibold text-gray-900">{{ card.title }}</h3>

                    <p class="mt-3 text-xs text-gray-400 leading-relaxed px-2">
                        "{{ card.desc }}"
                    </p>

                    <!-- Tombol Read More → selectCategory (bukan openDetail) -->
                    <button
                        type="button"
                        @click="selectCategory(card.id)"
                        class="mt-auto w-40 h-10 rounded-lg bg-[#2F4B79] text-white text-xs font-semibold
                               shadow hover:opacity-95 transition"
                    >
                        Read More
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================== -->
    <!-- HALAMAN LIST TUTORIAL -->
    <!-- ===================== -->
    <div v-else class="max-w-7xl mx-auto px-6 mt-8">

        <!-- Back -->
        <button @click="backToCategory" class="flex items-center gap-1 text-blue-600 font-medium mb-6 hover:underline text-sm">
            <i data-feather="chevron-left" class="w-4 h-4"></i>
            Kembali ke Kategori
        </button>

        <!-- Header playlist -->
        <div class="flex items-center gap-4 mb-8">
            <div class="w-12 h-12 rounded-xl bg-blue-600 flex items-center justify-center flex-shrink-0">
                <i data-feather="book-open" class="w-6 h-6 text-white"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ getPlaylistName(selectedPlaylist) }}</h2>
                <p class="text-sm text-gray-500">Tutorial dan panduan yang tersedia di kategori ini</p>
            </div>
        </div>

        <!-- Search -->
        <div class="mb-6">
            <div class="relative max-w-md">
                <i data-feather="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari tutorial berdasarkan judul atau deskripsi..."
                    class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-lg text-sm
                           focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white"
                />
            </div>
        </div>

        <!-- Grid tutorial cards -->
        <div v-if="filteredKnowledge.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div
                v-for="item in filteredKnowledge"
                :key="item.id"
                @click="openDetail(item)"
                class="bg-white rounded-xl overflow-hidden shadow-sm border border-gray-100
                       cursor-pointer hover:shadow-md hover:-translate-y-0.5 transition-all"
            >
                <!-- Thumbnail -->
                <div class="relative aspect-video bg-gray-100">
                    <img
                        v-if="item.video_url"
                        :src="`https://img.youtube.com/vi/${getYoutubeID(item.video_url)}/mqdefault.jpg`"
                        class="w-full h-full object-cover"
                    />
                    <img
                        v-else-if="item.file_path && isImage(item.file_path)"
                        :src="fileUrl + item.file_path"
                        class="w-full h-full object-cover"
                    />
                    <div v-else class="flex items-center justify-center h-full text-gray-300">
                        <i data-feather="file-text" class="w-12 h-12"></i>
                    </div>

                    <!-- Badge -->
                    <span
                        class="absolute top-2 right-2 px-2 py-0.5 text-[10px] font-bold rounded text-white"
                        :class="item.video_url ? 'bg-yellow-500' : 'bg-blue-600'"
                    >
                        {{ item.video_url ? 'VIDEO' : 'DOC' }}
                    </span>
                </div>

                <!-- Content -->
                <div class="p-4">
                    <h3 class="font-bold text-gray-900 text-base mb-1 line-clamp-2">{{ item.title }}</h3>
                    <p class="text-gray-400 text-sm line-clamp-2 mb-4">{{ item.description }}</p>
                    <div class="flex items-center gap-1.5 text-xs text-gray-400 border-t pt-3">
                        <i data-feather="calendar" class="w-3.5 h-3.5"></i>
                        <span>{{ formatDate(item.created_at) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty state -->
        <div v-else class="text-center py-20 text-gray-400">
            <i data-feather="inbox" class="mx-auto w-14 h-14 mb-4"></i>
            <p class="text-base font-medium">Tidak ada tutorial di kategori ini.</p>
            <p class="text-sm mt-1">Coba ubah kata kunci pencarian Anda.</p>
        </div>
    </div>

    <!-- ===================== -->
    <!-- MODAL DETAIL TUTORIAL -->
    <!-- ===================== -->
    <div
        v-if="selectedItem"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
        @click.self="closeDetail"
    >
        <div class="bg-white w-full max-w-4xl max-h-[90vh] overflow-y-auto rounded-2xl shadow-2xl relative">
            <!-- Close button -->
            <button
                @click="closeDetail"
                class="absolute top-4 right-4 w-8 h-8 bg-gray-100 hover:bg-gray-200 rounded-full flex items-center justify-center z-10 transition"
            >
                <i data-feather="x" class="w-4 h-4 text-gray-600"></i>
            </button>

            <div class="p-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-2">{{ selectedItem.title }}</h2>
                <div class="flex items-center gap-2 text-xs text-gray-400 mb-6">
                    <i data-feather="calendar" class="w-3.5 h-3.5"></i>
                    <span>{{ formatDate(selectedItem.created_at) }}</span>
                </div>

                <!-- Video embed -->
                <div v-if="selectedItem.video_url" class="mb-6 rounded-xl overflow-hidden bg-black aspect-video">
                    <iframe
                        class="w-full h-full"
                        :src="`https://www.youtube.com/embed/${getYoutubeID(selectedItem.video_url)}`"
                        frameborder="0"
                        allowfullscreen
                    ></iframe>
                </div>

                <!-- Video file -->
                <div v-else-if="selectedItem.file_path && isVideo(selectedItem.file_path)" class="mb-6 rounded-xl overflow-hidden">
                    <video :src="fileUrl + selectedItem.file_path" controls class="w-full rounded-xl"></video>
                </div>

                <!-- Image file -->
                <div v-else-if="selectedItem.file_path && isImage(selectedItem.file_path)" class="mb-6">
                    <img :src="fileUrl + selectedItem.file_path" class="w-full rounded-xl" />
                </div>

                <!-- Deskripsi -->
                <div class="prose max-w-none" v-html="selectedItem.description"></div>
            </div>
        </div>
    </div>

</div>
</template>