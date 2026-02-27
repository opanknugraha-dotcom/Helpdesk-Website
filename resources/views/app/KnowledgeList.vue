<template>
    <div class="knowledge-container">
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Knowledge Base</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Temukan tutorial dan panduan yang Anda butuhkan
                </p>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
            <div class="p-4">
                <div class="relative">
                    <input
                        type="text"
                        placeholder="Cari tutorial..."
                        v-model="searchQuery"
                        @input="handleSearch"
                        class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                    />
                    <i
                        data-feather="search"
                        class="w-5 h-5 text-gray-400 absolute left-3 top-3.5"
                    ></i>
                </div>
            </div>
        </div>

        <!-- Filter by Playlist -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
            <div class="p-4">
                <div class="flex flex-wrap gap-2">
                    <button
                        @click="selectedPlaylist = null"
                        :class="[
                            'px-4 py-2 text-sm rounded-lg transition-colors',
                            !selectedPlaylist
                                ? 'bg-blue-600 text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                        ]"
                    >
                        Semua
                    </button>
                    <button
                        v-for="playlist in playlists"
                        :key="playlist.id"
                        @click="selectedPlaylist = playlist.id"
                        :class="[
                            'px-4 py-2 text-sm rounded-lg transition-colors',
                            selectedPlaylist === playlist.id
                                ? 'bg-blue-600 text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                        ]"
                    >
                        {{ playlist.name }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Per Page Selector -->
        <div class="flex justify-end mb-4">
            <div class="flex items-center gap-2 text-sm text-gray-600">
                <span>Tampilkan</span>
                <select
                    v-model="perPage"
                    class="px-2 py-1 border border-gray-200 rounded-lg focus:outline-none focus:border-blue-500"
                >
                    <option value="10">10</option>
                    <option value="20">20</option>
                    <option value="50">50</option>
                </select>
                <span>data</span>
            </div>
        </div>

        <!-- Knowledge Grid -->
        <div
            v-if="paginatedKnowledge.length > 0"
            class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"
        >
            <div
                v-for="item in paginatedKnowledge"
                :key="item.id"
                class="bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow cursor-pointer overflow-hidden"
                @click="openDetail(item)"
            >
                <!-- Media Preview -->
                <div class="aspect-video bg-gray-100 relative overflow-hidden">
                    <img
                        v-if="getYoutubeID(item.attachment)"
                        :src="`https://img.youtube.com/vi/${getYoutubeID(item.attachment)}/mqdefault.jpg`"
                        class="w-full h-full object-cover"
                    />
                    <img
                        v-else-if="isImage(item.attachment)"
                        :src="fileUrl + item.attachment"
                        class="w-full h-full object-cover"
                    />
                    <video
                        v-else-if="isVideo(item.attachment)"
                        :src="fileUrl + item.attachment"
                        class="w-full h-full object-cover"
                    ></video>
                    <div
                        v-else
                        class="w-full h-full flex items-center justify-center text-gray-400"
                    >
                        <i data-feather="file-text" class="w-12 h-12"></i>
                    </div>

                    <!-- Playlist Badge -->
                    <div
                        v-if="getPlaylistName(item.playlist_id)"
                        class="absolute top-3 left-3 bg-blue-600 text-white text-xs px-2 py-1 rounded-full"
                    >
                        {{ getPlaylistName(item.playlist_id) }}
                    </div>
                </div>

                <!-- Content -->
                <div class="p-6">
                    <h3
                        class="text-lg font-semibold text-gray-800 mb-2 line-clamp-2"
                    >
                        {{ item.title }}
                    </h3>
                    <p
                        class="text-sm text-gray-600 mb-4 line-clamp-3"
                        v-html="item.description"
                    ></p>
                    <div
                        class="flex items-center justify-between text-xs text-gray-500"
                    >
                        <span>{{ formatDate(item.created_at) }}</span>
                        <span v-if="getYoutubeID(item.attachment)"
                            >YouTube</span
                        >
                        <span v-else-if="isVideo(item.attachment)">Video</span>
                        <span v-else-if="isImage(item.attachment)">Gambar</span>
                        <span v-else>Dokumen</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div
            v-else
            class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center"
        >
            <i
                data-feather="book-open"
                class="w-16 h-16 text-gray-300 mx-auto mb-4"
            ></i>
            <h3 class="text-lg font-semibold text-gray-800 mb-2">
                Tidak ada tutorial ditemukan
            </h3>
            <p class="text-gray-600">
                Coba ubah kata kunci pencarian atau filter playlist
            </p>
        </div>

        <!-- Pagination -->
        <div
            v-if="filteredKnowledge.length > perPage"
            class="mt-8 flex justify-center"
        >
            <div class="flex items-center gap-2">
                <button
                    @click="currentPage--"
                    :disabled="currentPage === 1"
                    class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <i data-feather="chevron-left" class="w-4 h-4"></i>
                </button>

                <span class="text-sm text-gray-600">
                    Halaman {{ currentPage }} dari {{ totalPages }}
                </span>

                <button
                    @click="currentPage++"
                    :disabled="currentPage === totalPages"
                    class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <i data-feather="chevron-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <!-- Detail Modal -->
        <div
            v-if="selectedItem"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50"
            @click.self="closeDetail"
        >
            <div
                class="bg-white rounded-xl max-w-4xl w-full max-h-[90vh] overflow-hidden"
            >
                <!-- Modal Header -->
                <div
                    class="flex items-center justify-between p-6 border-b border-gray-100"
                >
                    <h2 class="text-xl font-semibold text-gray-800">
                        {{ selectedItem.title }}
                    </h2>
                    <button
                        @click="closeDetail"
                        class="text-gray-400 hover:text-gray-600"
                    >
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="p-6 overflow-y-auto max-h-[calc(90vh-140px)]">
                    <!-- Media Display -->
                    <div class="mb-6">
                        <div
                            v-if="getYoutubeID(selectedItem.attachment)"
                            class="aspect-video"
                        >
                            <iframe
                                :src="`https://www.youtube.com/embed/${getYoutubeID(selectedItem.attachment)}?autoplay=1`"
                                frameborder="0"
                                allow="
                                    autoplay;
                                    encrypted-media;
                                    picture-in-picture;
                                "
                                allowfullscreen
                                class="w-full h-full rounded-lg"
                            ></iframe>
                        </div>
                        <video
                            v-else-if="isVideo(selectedItem.attachment)"
                            :src="fileUrl + selectedItem.attachment"
                            controls
                            autoplay
                            class="w-full rounded-lg"
                        ></video>
                        <img
                            v-else-if="isImage(selectedItem.attachment)"
                            :src="fileUrl + selectedItem.attachment"
                            class="w-full rounded-lg"
                        />
                        <div
                            v-else
                            class="aspect-video bg-gray-100 rounded-lg flex items-center justify-center"
                        >
                            <div class="text-center">
                                <i
                                    data-feather="file-text"
                                    class="w-16 h-16 text-gray-400 mx-auto mb-4"
                                ></i>
                                <p class="text-gray-600">
                                    Dokumen tidak dapat dipreview
                                </p>
                                <a
                                    :href="fileUrl + selectedItem.attachment"
                                    target="_blank"
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 mt-2"
                                >
                                    <i
                                        data-feather="download"
                                        class="w-4 h-4 mr-2"
                                    ></i>
                                    Download
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div
                        class="prose max-w-none"
                        v-html="selectedItem.description"
                    ></div>

                    <!-- Meta Info -->
                    <div
                        class="mt-6 pt-6 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500"
                    >
                        <span
                            >Dibuat pada
                            {{ formatDate(selectedItem.created_at) }}</span
                        >
                        <span v-if="getPlaylistName(selectedItem.playlist_id)">
                            Playlist:
                            {{ getPlaylistName(selectedItem.playlist_id) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from "vue";
import axios from "@/plugins/axios";
import { debounce } from "lodash";
import feather from "feather-icons";

// Reactive data
const knowledge = ref([]);
const playlists = ref([]);
const searchQuery = ref("");
const selectedPlaylist = ref(null);
const selectedItem = ref(null);
const fileUrl = ref("http://localhost:8000/storage/");

// Pagination
const currentPage = ref(1);
const perPage = ref(10);

// Computed properties
const filteredKnowledge = computed(() => {
    let filtered = knowledge.value;

    // Filter by search query
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(
            (item) =>
                item.title.toLowerCase().includes(query) ||
                (item.description &&
                    item.description.toLowerCase().includes(query)),
        );
    }

    // Filter by playlist
    if (selectedPlaylist.value) {
        filtered = filtered.filter(
            (item) => item.playlist_id === selectedPlaylist.value,
        );
    }

    return filtered;
});

const paginatedKnowledge = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    const end = start + perPage.value;
    return filteredKnowledge.value.slice(start, end);
});

const totalPages = computed(() => {
    return Math.ceil(filteredKnowledge.value.length / perPage.value);
});

// Methods
const fetchKnowledge = async () => {
    try {
        const response = await axios.get("/knowledge", {
            params: {
                search: searchQuery.value,
            },
        });
        knowledge.value = response.data;
        currentPage.value = 1;
    } catch (error) {
        console.error("Failed to fetch knowledge:", error);
    }
};

const handleSearch = debounce(() => {
    currentPage.value = 1;
    fetchKnowledge();
}, 300);

const fetchPlaylists = async () => {
    try {
        const response = await axios.get("/playlists");
        playlists.value = response.data;
    } catch (error) {
        console.error("Failed to fetch playlists:", error);
    }
};

const getYoutubeID = (url) => {
    if (!url) return null;
    const regExp =
        /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/;
    const match = url.match(regExp);
    return match && match[2].length === 11 ? match[2] : null;
};

const getPlaylistName = (playlistId) => {
    const playlist = playlists.value.find((p) => p.id === playlistId);
    return playlist ? playlist.name : null;
};

const formatDate = (dateString) => {
    if (!dateString) return "-";
    return new Date(dateString).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
};

const isImage = (path) => {
    return path?.match(/\.(jpg|jpeg|png|gif|webp)$/i);
};

const isVideo = (path) => {
    return path?.match(/\.(mp4|webm|ogg)$/i);
};

const openDetail = (item) => {
    selectedItem.value = item;
    document.body.style.overflow = "hidden";
};

const closeDetail = () => {
    selectedItem.value = null;
    document.body.style.overflow = "auto";
};

// Watchers
watch([searchQuery, selectedPlaylist, perPage], () => {
    currentPage.value = 1;
});

watch(searchQuery, () => {
    handleSearch();
});

watch(selectedPlaylist, () => {
    fetchKnowledge();
});

// Lifecycle
onMounted(async () => {
    await Promise.all([fetchKnowledge(), fetchPlaylists()]);
    feather.replace();
});
</script>

<style scoped>
.knowledge-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 24px;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.prose {
    color: #374151;
    line-height: 1.75;
}

.prose h1,
.prose h2,
.prose h3,
.prose h4,
.prose h5,
.prose h6 {
    color: #111827;
    font-weight: 600;
    margin-top: 1.5em;
    margin-bottom: 0.5em;
}

.prose p {
    margin-bottom: 1em;
}

.prose ul,
.prose ol {
    margin-bottom: 1em;
    padding-left: 1.5em;
}

.prose li {
    margin-bottom: 0.25em;
}
</style>
