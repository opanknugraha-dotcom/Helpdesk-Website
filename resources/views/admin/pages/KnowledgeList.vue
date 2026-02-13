<template>
    <div class="wrapper">
        <div class="header-section">
            <h2>Knowledge Base & Playlists</h2>
            <div class="action-buttons">
                <button class="btn-outline" @click="showCreatePlaylist">
                    📁 Buat Playlist
                </button>
                <router-link :to="{ name: 'admin.knowledge.create' }">
                    <button class="btn-primary">+ Upload Tutor</button>
                </router-link>
            </div>
        </div>

        <div class="filter-bar">
            <button
                :class="{ active: filter === 'all' }"
                @click="filter = 'all'"
            >
                Semua
            </button>
            <button
                v-for="pl in playlists"
                :key="pl.id"
                :class="{ active: filter === pl.id }"
                @click="filter = pl.id"
            >
                {{ pl.name }}
            </button>
        </div>

        <div class="topbar">
            <div class="search-wrapper">
                <span class="search-icon">🔍</span>
                <input
                    v-model="search"
                    @input="handleSearch"
                    placeholder="Cari tutor..."
                />
            </div>
        </div>

        <!-- Per Page Selector -->
        <div class="per-page-wrapper">
            <div class="per-page">
                <span>Tampilkan</span>
                <select v-model="perPage" class="per-page-select">
                    <option value="10">10</option>
                    <option value="20">20</option>
                    <option value="50">50</option>
                </select>
                <span>data</span>
            </div>
        </div>

        <div v-if="paginatedList.length > 0" class="knowledge-grid">
            <div
                class="card"
                v-for="item in paginatedList"
                :key="item.id"
                @click="showDetail(item)"
            >
                <div class="media-container" v-if="item.attachment">
                    <img
                        v-if="getYoutubeID(item.attachment)"
                        :src="`https://img.youtube.com/vi/${getYoutubeID(item.attachment)}/mqdefault.jpg`"
                        class="preview-media"
                    />
                    <img
                        v-else-if="isImage(item.attachment)"
                        :src="fileUrl + item.attachment"
                        class="preview-media"
                    />
                    <video
                        v-else-if="isVideo(item.attachment)"
                        :src="fileUrl + item.attachment"
                        class="preview-media"
                    ></video>
                    <div v-else class="file-icon">📄</div>
                </div>

                <div class="card-content">
                    <span
                        class="playlist-tag"
                        v-if="getPlaylistName(item.playlist_id)"
                    >
                        {{ getPlaylistName(item.playlist_id) }}
                    </span>
                    <h3>{{ item.title }}</h3>
                    <div class="date-info">
                        <small>📅 {{ formatDate(item.created_at) }}</small>
                    </div>

                    <div class="action" @click.stop>
                        <button
                            @click="goToEdit(item.id)"
                            class="btn-edit-icon"
                            title="Edit Data"
                        >
                            ✏️
                        </button>
                        <button
                            @click="openAddToPlaylist(item)"
                            class="btn-small"
                        >
                            Add to Playlist
                        </button>
                        <button
                            @click="remove(item.id)"
                            class="btn-danger-icon"
                        >
                            🗑️
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="empty-state">
            <p>Tidak ada tutor ditemukan.</p>
        </div>

        <!-- Pagination -->
        <div v-if="filteredList.length > perPage" class="pagination-footer">
            <div class="pagination-controls">
                <button
                    @click="currentPage--"
                    :disabled="currentPage === 1"
                    class="pagination-btn"
                >
                    &lsaquo;
                </button>

                <span class="page-info">
                    Halaman {{ currentPage }} dari {{ totalPages }}
                </span>

                <button
                    @click="currentPage++"
                    :disabled="currentPage === totalPages"
                    class="pagination-btn"
                >
                    &rsaquo;
                </button>
            </div>
        </div>

        <!-- Detail Modal -->
        <div
            v-if="selectedItem"
            class="modal-overlay"
            @click.self="closeDetail"
        >
            <div class="modal-content playlist-layout">
                <div class="main-player">
                    <div class="modal-header">
                        <button class="close-btn" @click="closeDetail">
                            &times;
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="modal-media">
                            <div
                                v-if="getYoutubeID(selectedItem.attachment)"
                                class="youtube-container"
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
                                >
                                </iframe>
                            </div>
                            <video
                                v-else-if="isVideo(selectedItem.attachment)"
                                :src="fileUrl + selectedItem.attachment"
                                controls
                                autoplay
                                @ended="playNext"
                            ></video>
                            <img
                                v-else-if="isImage(selectedItem.attachment)"
                                :src="fileUrl + selectedItem.attachment"
                            />
                            <div v-else class="no-preview">
                                Lampiran Dokumen
                            </div>
                        </div>
                        <h1 class="modal-title">{{ selectedItem.title }}</h1>
                        <div
                            class="full-description"
                            v-html="selectedItem.description"
                        ></div>
                    </div>
                </div>

                <div class="playlist-sidebar">
                    <div class="sidebar-header">
                        <h3>
                            Antrean:
                            {{
                                getPlaylistName(selectedItem.playlist_id) ||
                                "Semua Tutor"
                            }}
                        </h3>
                    </div>
                    <div class="playlist-items">
                        <div
                            v-for="item in sidebarList"
                            :key="item.id"
                            :class="[
                                'playlist-card',
                                {
                                    'active-playing':
                                        item.id === selectedItem.id,
                                },
                            ]"
                            @click="selectedItem = item"
                        >
                            <div class="mini-thumbnail">
                                <img
                                    v-if="getYoutubeID(item.attachment)"
                                    :src="`https://img.youtube.com/vi/${getYoutubeID(item.attachment)}/default.jpg`"
                                />
                                <video
                                    v-else-if="isVideo(item.attachment)"
                                    :src="fileUrl + item.attachment"
                                ></video>
                                <img
                                    v-else-if="isImage(item.attachment)"
                                    :src="fileUrl + item.attachment"
                                />
                                <div v-else class="mini-icon">📄</div>
                            </div>
                            <div class="mini-info">
                                <h4>{{ item.title }}</h4>
                                <small>{{
                                    getYoutubeID(item.attachment)
                                        ? "YouTube"
                                        : "Tutor"
                                }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from "@/plugins/axios";
import Swal from "sweetalert2";

export default {
    data() {
        return {
            list: [],
            playlists: [],
            search: "",
            filter: "all",
            fileUrl: "http://localhost:8000/storage/",
            selectedItem: null,
            // Pagination
            currentPage: 1,
            perPage: 10,
        };
    },
    computed: {
        filteredList() {
            let filtered = this.list;

            // Filter by search
            if (this.search) {
                const searchLower = this.search.toLowerCase();
                filtered = filtered.filter(
                    (item) =>
                        item.title.toLowerCase().includes(searchLower) ||
                        (item.description &&
                            item.description
                                .toLowerCase()
                                .includes(searchLower)),
                );
            }

            // Filter by playlist
            if (this.filter !== "all") {
                filtered = filtered.filter(
                    (item) => item.playlist_id === this.filter,
                );
            }

            return filtered;
        },
        paginatedList() {
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            return this.filteredList.slice(start, end);
        },
        totalPages() {
            return Math.ceil(this.filteredList.length / this.perPage);
        },
        sidebarList() {
            if (!this.selectedItem) return [];
            const plId = this.selectedItem.playlist_id;
            return plId
                ? this.list.filter((i) => i.playlist_id === plId)
                : this.list;
        },
    },
    watch: {
        search() {
            this.currentPage = 1;
        },
        filter() {
            this.currentPage = 1;
        },
        perPage() {
            this.currentPage = 1;
        },
    },
    mounted() {
        this.fetchData();
        this.fetchPlaylists();
    },
    methods: {
        async fetchData() {
            try {
                const res = await axios.get("/knowledge", {
                    params: { search: this.search },
                });
                this.list = res.data;
            } catch (e) {
                console.error("Gagal ambil data tutor", e);
            }
        },

        handleSearch() {
            this.currentPage = 1;
            this.fetchData();
        },

        async fetchPlaylists() {
            try {
                const res = await axios.get("/playlists");
                this.playlists = res.data;
            } catch (e) {
                console.error("Gagal ambil data playlist", e);
            }
        },

        goToEdit(id) {
            this.$router.push({
                name: "admin.knowledge.edit",
                params: { id: id },
            });
        },

        getYoutubeID(url) {
            if (!url) return null;
            const regExp =
                /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/;
            const match = url.match(regExp);
            return match && match[2].length === 11 ? match[2] : null;
        },

        async showCreatePlaylist() {
            const { value: name } = await Swal.fire({
                title: "Nama Playlist Baru",
                input: "text",
                inputPlaceholder: "Contoh: Tutorial Excel Dasar",
                showCancelButton: true,
            });

            if (name) {
                try {
                    const res = await axios.post("/playlists", { name: name });
                    this.playlists.push(res.data);
                    Swal.fire(
                        "Berhasil",
                        "Playlist disimpan secara permanen",
                        "success",
                    );
                } catch (e) {
                    Swal.fire(
                        "Gagal",
                        "Terjadi kesalahan saat menyimpan",
                        "error",
                    );
                }
            }
        },

        async openAddToPlaylist(item) {
            if (this.playlists.length === 0) {
                return Swal.fire(
                    "Oops",
                    "Buat playlist terlebih dahulu!",
                    "info",
                );
            }

            const options = {};
            this.playlists.forEach((pl) => (options[pl.id] = pl.name));

            const { value: playlistId } = await Swal.fire({
                title: "Pilih Playlist",
                input: "select",
                inputOptions: options,
                inputPlaceholder: "Pilih satu...",
                showCancelButton: true,
            });

            if (playlistId) {
                try {
                    await axios.put(`/knowledge/${item.id}`, {
                        playlist_id: parseInt(playlistId),
                    });
                    item.playlist_id = parseInt(playlistId);
                    Swal.fire(
                        "Berhasil!",
                        `Tutor dipindahkan ke playlist`,
                        "success",
                    );
                } catch (e) {
                    Swal.fire("Gagal", "Gagal update data ke server", "error");
                }
            }
        },

        showDetail(item) {
            this.selectedItem = item;
            document.body.style.overflow = "hidden";
        },

        closeDetail() {
            this.selectedItem = null;
            document.body.style.overflow = "auto";
        },

        playNext() {
            const currentIndex = this.sidebarList.findIndex(
                (i) => i.id === this.selectedItem.id,
            );
            if (currentIndex < this.sidebarList.length - 1) {
                this.selectedItem = this.sidebarList[currentIndex + 1];
            }
        },

        getPlaylistName(id) {
            const pl = this.playlists.find((p) => p.id === id);
            return pl ? pl.name : null;
        },

        formatDate(dateString) {
            if (!dateString) return "-";
            return new Date(dateString).toLocaleDateString("id-ID", {
                day: "2-digit",
                month: "short",
                year: "numeric",
            });
        },

        isImage(path) {
            return path?.match(/\.(jpg|jpeg|png|gif|webp)$/i);
        },

        isVideo(path) {
            return path?.match(/\.(mp4|webm|ogg)$/i);
        },

        remove(id) {
            Swal.fire({
                title: "Hapus Tutor?",
                text: "Data yang dihapus tidak bisa dikembalikan!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Ya, Hapus!",
            }).then((result) => {
                if (result.isConfirmed) {
                    axios.delete(`/knowledge/${id}`).then(() => {
                        this.fetchData();
                        Swal.fire("Dihapus!", "Data telah dihapus.", "success");
                    });
                }
            });
        },
    },
};
</script>

<style scoped>
.wrapper {
    max-width: 1300px;
    margin: 20px auto;
    padding: 0 20px;
    font-family: "Inter", sans-serif;
    color: #1e293b;
}

.header-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.header-section h2 {
    font-size: 24px;
    font-weight: 700;
}

.action-buttons {
    display: flex;
    gap: 10px;
}

.filter-bar {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    overflow-x: auto;
    padding-bottom: 10px;
    scrollbar-width: thin;
}

.filter-bar button {
    padding: 8px 18px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    cursor: pointer;
    white-space: nowrap;
    transition: 0.2s;
    font-weight: 500;
}

.filter-bar button.active {
    background: #0f172a;
    color: #fff;
    border-color: #0f172a;
}

.topbar {
    margin-bottom: 15px;
}

.search-wrapper {
    position: relative;
    max-width: 500px;
}

.search-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
}

.search-wrapper input {
    width: 100%;
    padding: 12px 15px 12px 45px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    outline: none;
}

.per-page-wrapper {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 20px;
}

.per-page {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    color: #475569;
}

.per-page-select {
    padding: 6px 10px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: white;
    font-size: 13px;
    color: #0f172a;
    cursor: pointer;
    outline: none;
}

.per-page-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
}

.knowledge-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}

.card {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    cursor: pointer;
    transition: 0.3s;
    border: 1px solid #f1f5f9;
    display: flex;
    flex-direction: column;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
}

.media-container {
    width: 100%;
    height: 160px;
    background: #0f172a;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.preview-media {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.file-icon {
    font-size: 40px;
}

.card-content {
    padding: 15px;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
}

.card-content h3 {
    font-size: 1.1rem;
    margin: 10px 0 5px;
    color: #0f172a;
}

.playlist-tag {
    font-size: 11px;
    background: #dcfce7;
    color: #166534;
    padding: 3px 10px;
    border-radius: 5px;
    font-weight: 600;
    text-transform: uppercase;
    align-self: flex-start;
}

.date-info {
    color: #64748b;
    margin-bottom: 15px;
}

.action {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: auto;
}

.pagination-footer {
    margin-top: 30px;
    display: flex;
    justify-content: center;
}

.pagination-controls {
    display: flex;
    align-items: center;
    gap: 12px;
}

.pagination-btn {
    padding: 6px 12px;
    border: 1px solid #e2e8f0;
    background: white;
    color: #475569;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
}

.pagination-btn:hover:not(:disabled) {
    background: #f8fafc;
    border-color: #94a3b8;
}

.pagination-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.page-info {
    font-size: 13px;
    color: #475569;
}

/* YouTube Container */
.youtube-container {
    position: relative;
    width: 100%;
    padding-bottom: 56.25%;
    height: 0;
}

.youtube-container iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border-radius: 12px;
}

.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.85);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: 20px;
}

.playlist-layout {
    display: flex;
    width: 100%;
    max-width: 1200px;
    height: 90vh;
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
}

.main-player {
    flex: 3;
    overflow-y: auto;
    background: #fff;
}

.modal-header {
    padding: 15px 20px;
    display: flex;
    justify-content: flex-end;
}

.close-btn {
    font-size: 30px;
    background: none;
    border: none;
    cursor: pointer;
    color: #64748b;
}

.modal-body {
    padding: 0 30px 30px;
}

.modal-media video,
.modal-media img {
    width: 100%;
    aspect-ratio: 16/9;
    border-radius: 12px;
    background: #000;
    object-fit: contain;
}

.modal-title {
    font-size: 1.75rem;
    margin-top: 20px;
    color: #0f172a;
}

.full-description {
    margin-top: 15px;
    line-height: 1.6;
    color: #334155;
}

.playlist-sidebar {
    flex: 1.2;
    background: #f1f5f9;
    border-left: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
}

.sidebar-header {
    padding: 20px;
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
}

.sidebar-header h3 {
    font-size: 1rem;
    margin: 0;
    color: #0f172a;
}

.playlist-items {
    overflow-y: auto;
    padding: 10px;
    flex: 1;
}

.playlist-card {
    display: flex;
    gap: 12px;
    padding: 10px;
    cursor: pointer;
    border-radius: 10px;
    margin-bottom: 8px;
    transition: 0.2s;
}

.playlist-card:hover {
    background: #e2e8f0;
}

.playlist-card.active-playing {
    background: #fff;
    border: 2px solid #3b82f6;
}

.mini-thumbnail {
    width: 110px;
    height: 62px;
    background: #000;
    border-radius: 6px;
    overflow: hidden;
    flex-shrink: 0;
}

.mini-thumbnail video,
.mini-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.mini-info h4 {
    font-size: 0.85rem;
    margin: 0 0 4px;
    color: #0f172a;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.btn-primary {
    background: #3b82f6;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
}

.btn-outline {
    background: white;
    border: 1px solid #e2e8f0;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
}

.btn-small {
    border: 1px solid #3b82f6;
    color: #3b82f6;
    background: transparent;
    padding: 5px 10px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
}

.btn-danger-icon,
.btn-edit-icon {
    background: transparent;
    border: none;
    font-size: 18px;
    cursor: pointer;
    filter: grayscale(1);
    transition: 0.2s;
}

.btn-danger-icon:hover,
.btn-edit-icon:hover {
    filter: grayscale(0);
    transform: scale(1.1);
}

.empty-state {
    text-align: center;
    padding: 60px;
    color: #94a3b8;
}

@media (max-width: 900px) {
    .playlist-layout {
        flex-direction: column;
    }
    .playlist-sidebar {
        height: 350px;
        border-left: none;
        border-top: 1px solid #e2e8f0;
    }
}
</style>
