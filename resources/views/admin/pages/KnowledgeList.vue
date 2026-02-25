<template>
    <div class="page-wrap">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <div class="page-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
                <div>
                    <h1 class="page-title">Bantuan & Panduan</h1>
                    <p class="page-subtitle">
                        Kelola tutorial dan konten edukasi sistem Anda di sini
                    </p>
                </div>
            </div>
            <div class="header-actions">
                <button class="btn-secondary" @click="showCreatePlaylist">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    Buat Playlist
                </button>
                <router-link
                    :to="{ name: 'admin.knowledge.create' }"
                    class="no-underline"
                >
                    <button class="btn-primary">
                        <svg
                            width="15"
                            height="15"
                            viewBox="0 0 24 24"
                            fill="none"
                        >
                            <path
                                d="M12 5v14M5 12h14"
                                stroke="currentColor"
                                stroke-width="2.5"
                                stroke-linecap="round"
                            />
                        </svg>
                        Unggah Tutor
                    </button>
                </router-link>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-card">
            <div class="filter-bar">
                <button
                    :class="[
                        'filter-btn',
                        { 'filter-btn--active': filter === 'all' },
                    ]"
                    @click="filter = 'all'"
                >
                    Semua Konten
                </button>
                <button
                    v-for="pl in playlists"
                    :key="pl.id"
                    :class="[
                        'filter-btn',
                        { 'filter-btn--active': filter === pl.id },
                    ]"
                    @click="filter = pl.id"
                >
                    {{ pl.name }}
                </button>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="search-wrap">
                <svg
                    class="search-icon-svg"
                    width="15"
                    height="15"
                    viewBox="0 0 24 24"
                    fill="none"
                >
                    <circle
                        cx="11"
                        cy="11"
                        r="8"
                        stroke="currentColor"
                        stroke-width="2"
                    />
                    <path
                        d="m21 21-4.35-4.35"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    />
                </svg>
                <input
                    v-model="search"
                    @input="handleSearch"
                    placeholder="Cari tutorial berdasarkan judul atau deskripsi..."
                    class="search-input"
                />
            </div>
            <div class="per-page-wrap">
                <span>Tampilkan</span>
                <select v-model="perPage" class="per-page-select">
                    <option value="10">10</option>
                    <option value="20">20</option>
                    <option value="50">50</option>
                </select>
                <span>data</span>
            </div>
        </div>

        <!-- Knowledge Grid -->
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
                    <div v-else class="file-placeholder">
                        <svg
                            width="44"
                            height="44"
                            viewBox="0 0 24 24"
                            fill="none"
                        >
                            <path
                                d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <polyline
                                points="13 2 13 9 20 9"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </div>
                    <div class="media-badge">VIDEO</div>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <h3 class="card-title">{{ item.title }}</h3>
                        <p class="card-desc" v-if="item.description">
                            {{ truncateText(stripHtml(item.description), 80) }}
                        </p>
                    </div>
                    <div class="card-footer">
                        <div class="date-info">
                            <svg
                                width="13"
                                height="13"
                                viewBox="0 0 24 24"
                                fill="none"
                            >
                                <rect
                                    x="3"
                                    y="4"
                                    width="18"
                                    height="18"
                                    rx="2"
                                    stroke="currentColor"
                                    stroke-width="2"
                                />
                                <line
                                    x1="16"
                                    y1="2"
                                    x2="16"
                                    y2="6"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                />
                                <line
                                    x1="8"
                                    y1="2"
                                    x2="8"
                                    y2="6"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                />
                                <line
                                    x1="3"
                                    y1="10"
                                    x2="21"
                                    y2="10"
                                    stroke="currentColor"
                                    stroke-width="2"
                                />
                            </svg>
                            <span>{{ formatDate(item.created_at) }}</span>
                        </div>
                        <div class="card-actions" @click.stop>
                            <button
                                @click="confirmGoToEdit(item)"
                                class="btn-action btn-action--edit"
                                title="Edit"
                            >
                                <svg
                                    width="13"
                                    height="13"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <path
                                        d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                <span>Edit</span>
                            </button>
                            <button
                                @click="openAddToPlaylist(item)"
                                class="btn-action btn-action--playlist"
                                title="Tambah ke Playlist"
                            >
                                <svg
                                    width="13"
                                    height="13"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <path
                                        d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <line
                                        x1="12"
                                        y1="11"
                                        x2="12"
                                        y2="17"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                    <line
                                        x1="9"
                                        y1="14"
                                        x2="15"
                                        y2="14"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                <span>Playlist</span>
                            </button>
                            <button
                                @click="remove(item.id)"
                                class="btn-action btn-action--delete"
                                title="Hapus"
                            >
                                <svg
                                    width="13"
                                    height="13"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <polyline
                                        points="3 6 5 6 21 6"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                <span>Hapus</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div v-else class="empty-state">
            <svg
                width="52"
                height="52"
                viewBox="0 0 24 24"
                fill="none"
                class="empty-icon"
            >
                <path
                    d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
            <h3>Data tidak ditemukan</h3>
            <p>Cobalah kata kunci lain atau periksa filter Anda</p>
        </div>

        <!-- Pagination -->
        <div v-if="filteredList.length > perPage" class="pagination-bar">
            <div class="page-nav">
                <button
                    @click="currentPage--"
                    :disabled="currentPage === 1"
                    class="page-btn"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                        <polyline
                            points="15 18 9 12 15 6"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </button>
                <span class="page-info"
                    >Halaman <strong>{{ currentPage }}</strong> dari
                    <strong>{{ totalPages }}</strong></span
                >
                <button
                    @click="currentPage++"
                    :disabled="currentPage === totalPages"
                    class="page-btn"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                        <polyline
                            points="9 18 15 12 9 6"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Modal Konfirmasi Playlist -->
        <Teleport to="body">
            <transition name="confirm-fade">
                <div
                    v-if="showConfirmModal && confirmType === 'playlist'"
                    class="modal-overlay"
                    @click.self="cancelConfirm"
                >
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <svg
                                class="confirm-icon-circle"
                                viewBox="0 0 100 100"
                                fill="none"
                            >
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="46"
                                    stroke="#7c3aed"
                                    stroke-width="4"
                                    stroke-dasharray="289"
                                    stroke-dashoffset="289"
                                    class="circle-draw"
                                />
                            </svg>
                            <div class="confirm-icon-inner">
                                <svg
                                    class="confirm-icon-svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="#7c3aed"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path
                                        d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"
                                    />
                                    <line x1="12" y1="11" x2="12" y2="17" />
                                    <line x1="9" y1="14" x2="15" y2="14" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">
                            <template v-if="!showPlaylistSelect"
                                >Tambah ke Playlist?</template
                            >
                            <template v-else>Pilih Playlist</template>
                        </h2>
                        <p class="confirm-text">
                            <template v-if="!showPlaylistSelect"
                                >Pindahkan
                                <strong>{{ confirmTarget?.title }}</strong> ke
                                salah satu playlist.</template
                            >
                            <template v-else
                                >Pilih playlist tujuan untuk
                                <strong>{{ confirmTarget?.title }}</strong
                                >.</template
                            >
                        </p>
                        <div
                            v-if="showPlaylistSelect"
                            class="playlist-select-wrap"
                        >
                            <select
                                v-model="selectedPlaylistId"
                                class="playlist-select"
                            >
                                <option value="" disabled selected>
                                    -- Pilih Playlist --
                                </option>
                                <option
                                    v-for="pl in playlists"
                                    :key="pl.id"
                                    :value="pl.id"
                                >
                                    {{ pl.name }}
                                </option>
                            </select>
                        </div>
                        <div class="confirm-actions">
                            <button
                                @click="cancelConfirm"
                                class="btn-confirm-cancel"
                            >
                                Batal
                            </button>
                            <button
                                @click="doConfirm"
                                class="btn-confirm-yes btn-confirm-yes--purple"
                                :disabled="
                                    confirmLoading ||
                                    (showPlaylistSelect && !selectedPlaylistId)
                                "
                            >
                                <svg
                                    v-if="confirmLoading"
                                    class="btn-spinner"
                                    width="14"
                                    height="14"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <path
                                        d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                <template v-if="confirmLoading"
                                    >Memproses...</template
                                >
                                <template v-else-if="!showPlaylistSelect"
                                    >Lanjutkan</template
                                >
                                <template v-else>Simpan</template>
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </Teleport>

        <!-- Modal Konfirmasi Hapus -->
        <Teleport to="body">
            <transition name="confirm-fade">
                <div
                    v-if="showConfirmModal && confirmType === 'delete'"
                    class="modal-overlay"
                    @click.self="cancelConfirm"
                >
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <svg
                                class="confirm-icon-circle"
                                viewBox="0 0 100 100"
                                fill="none"
                            >
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="46"
                                    stroke="#ef4444"
                                    stroke-width="4"
                                    stroke-dasharray="289"
                                    stroke-dashoffset="289"
                                    class="circle-draw"
                                />
                            </svg>
                            <div class="confirm-icon-inner">
                                <svg
                                    class="confirm-icon-svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="#ef4444"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <polyline points="3 6 5 6 21 6" />
                                    <path
                                        d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                                    />
                                    <line x1="10" y1="11" x2="10" y2="17" />
                                    <line x1="14" y1="11" x2="14" y2="17" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Hapus data?</h2>
                        <p class="confirm-text">
                            Data tidak bisa dikembalikan!
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="cancelConfirm"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="doConfirm"
                                class="btn-confirm-yes btn-confirm-yes--red"
                                :disabled="confirmLoading"
                            >
                                <svg
                                    v-if="confirmLoading"
                                    class="btn-spinner"
                                    width="14"
                                    height="14"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <path
                                        d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                {{
                                    confirmLoading
                                        ? "Menghapus..."
                                        : "Ya, Hapus!"
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </Teleport>

        <!-- =============================================
             ✅ MODAL SUKSES — DESAIN BARU
             Pakai .success-modal-box, bukan .confirm-modal-box
             ============================================= -->
        <Teleport to="body">
            <transition name="confirm-fade">
                <div v-if="showSuccessModal" class="modal-overlay">
                    <div class="success-modal-box">
                        <div class="success-icon-wrap">
                            <svg
                                class="success-circle-svg"
                                viewBox="0 0 110 110"
                                fill="none"
                            >
                                <circle
                                    cx="55"
                                    cy="55"
                                    r="50"
                                    stroke="#22c55e"
                                    stroke-width="5"
                                    stroke-linecap="round"
                                    stroke-dasharray="314"
                                    stroke-dashoffset="314"
                                    class="circle-draw-success"
                                />
                            </svg>
                            <div class="success-icon-inner">
                                <svg
                                    class="success-check-svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="#22c55e"
                                    stroke-width="2.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="success-title">Berhasil!</h2>
                        <p class="success-text">{{ successMessage }}</p>
                        <button
                            @click="closeSuccessModal"
                            class="btn-success-ok"
                        >
                            OK
                        </button>
                    </div>
                </div>
            </transition>
        </Teleport>

        <!-- Detail Modal -->
        <div
            v-if="selectedItem"
            class="modal-overlay"
            @click.self="closeDetail"
        >
            <div class="modal-box">
                <div class="main-player">
                    <div class="player-body">
                        <div class="modal-media">
                            <div
                                v-if="getYoutubeID(selectedItem.attachment)"
                                class="youtube-wrap"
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
                                ></iframe>
                            </div>
                            <video
                                v-else-if="isVideo(selectedItem.attachment)"
                                :src="fileUrl + selectedItem.attachment"
                                controls
                                autoplay
                                @ended="playNext"
                                class="media-video"
                            ></video>
                            <img
                                v-else-if="isImage(selectedItem.attachment)"
                                :src="fileUrl + selectedItem.attachment"
                                class="media-img"
                            />
                            <div v-else class="no-preview">
                                <svg
                                    width="56"
                                    height="56"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <path
                                        d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <polyline
                                        points="13 2 13 9 20 9"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                <span>Lampiran Dokumen</span>
                            </div>
                        </div>
                        <div class="player-info-header">
                            <div class="player-info-left">
                                <span
                                    class="playlist-label"
                                    v-if="
                                        getPlaylistName(
                                            selectedItem.playlist_id,
                                        )
                                    "
                                    >{{
                                        getPlaylistName(
                                            selectedItem.playlist_id,
                                        )
                                    }}</span
                                >
                                <h2 class="player-title">
                                    {{ selectedItem.title }}
                                </h2>
                            </div>
                            <button class="close-btn" @click="closeDetail">
                                <svg
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <line
                                        x1="18"
                                        y1="6"
                                        x2="6"
                                        y2="18"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                    <line
                                        x1="6"
                                        y1="6"
                                        x2="18"
                                        y2="18"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                </svg>
                            </button>
                        </div>
                        <div class="modal-divider"></div>
                        <div
                            class="player-description"
                            v-html="selectedItem.description"
                        ></div>
                    </div>
                </div>
                <div class="sidebar">
                    <div class="sidebar-header">
                        <p class="sidebar-label">Daftar Putar</p>
                        <h3 class="sidebar-playlist-name">
                            {{
                                getPlaylistName(selectedItem.playlist_id) ||
                                "Semua Tutor"
                            }}
                        </h3>
                    </div>
                    <div class="sidebar-list">
                        <div
                            v-for="item in sidebarList"
                            :key="item.id"
                            :class="[
                                'sidebar-item',
                                {
                                    'sidebar-item--active':
                                        item.id === selectedItem.id,
                                },
                            ]"
                            @click="selectedItem = item"
                        >
                            <div class="mini-thumb">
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
                                <div v-else class="mini-icon">
                                    <svg
                                        width="22"
                                        height="22"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                    >
                                        <path
                                            d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                        />
                                        <polyline
                                            points="13 2 13 9 20 9"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                        />
                                    </svg>
                                </div>
                            </div>
                            <div class="mini-info">
                                <p class="mini-title">{{ item.title }}</p>
                                <span
                                    :class="
                                        getYoutubeID(item.attachment)
                                            ? 'tag-video'
                                            : 'tag-doc'
                                    "
                                    >{{
                                        getYoutubeID(item.attachment)
                                            ? "Video"
                                            : "Dokumen"
                                    }}</span
                                >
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
            currentPage: 1,
            perPage: 10,
            showConfirmModal: false,
            confirmType: "",
            confirmTarget: null,
            confirmLoading: false,
            showPlaylistSelect: false,
            selectedPlaylistId: null,
            showSuccessModal: false,
            successMessage: "",
        };
    },
    computed: {
        filteredList() {
            let filtered = this.list;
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
            if (this.filter !== "all") {
                filtered = filtered.filter(
                    (item) => item.playlist_id === this.filter,
                );
            }
            return filtered;
        },
        paginatedList() {
            const start = (this.currentPage - 1) * this.perPage;
            return this.filteredList.slice(start, start + this.perPage);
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
                const res = await axios.get("/knowledge");
                this.list = res.data;
            } catch (e) {
                console.error("Gagal ambil data tutor", e);
            }
        },
        handleSearch() {
            this.currentPage = 1;
        },
        async fetchPlaylists() {
            try {
                const res = await axios.get("/playlists");
                this.playlists = res.data;
            } catch (e) {
                console.error("Gagal ambil data playlist", e);
            }
        },
        confirmGoToEdit(item) {
            this.$router.push({
                name: "admin.knowledge.edit",
                params: { id: item.id },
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
                title: "Buat Playlist Baru",
                input: "text",
                inputPlaceholder: "Nama playlist...",
                showCancelButton: true,
                confirmButtonColor: "#1d4ed8",
            });
            if (name) {
                try {
                    const res = await axios.post("/playlists", { name });
                    this.playlists.push(res.data);
                    Swal.fire("Berhasil", "Playlist ditambahkan", "success");
                } catch (e) {
                    Swal.fire("Gagal", "Terjadi kesalahan", "error");
                }
            }
        },
        async openAddToPlaylist(item) {
            if (this.playlists.length === 0)
                return Swal.fire(
                    "Oops",
                    "Buat playlist terlebih dahulu!",
                    "info",
                );
            this.confirmTarget = item;
            this.confirmType = "playlist";
            this.selectedPlaylistId = null;
            this.showPlaylistSelect = false;
            this.showConfirmModal = true;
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
            const idx = this.sidebarList.findIndex(
                (i) => i.id === this.selectedItem.id,
            );
            if (idx < this.sidebarList.length - 1)
                this.selectedItem = this.sidebarList[idx + 1];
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
        stripHtml(html) {
            const tmp = document.createElement("DIV");
            tmp.innerHTML = html;
            return tmp.textContent || tmp.innerText || "";
        },
        truncateText(text, maxLength) {
            if (!text) return "";
            return text.length > maxLength
                ? text.substring(0, maxLength) + "..."
                : text;
        },
        isImage(path) {
            return path?.match(/\.(jpg|jpeg|png|gif|webp)$/i);
        },
        isVideo(path) {
            return path?.match(/\.(mp4|webm|ogg)$/i);
        },
        remove(id) {
            this.confirmTarget = this.list.find((i) => i.id === id);
            this.confirmType = "delete";
            this.showConfirmModal = true;
        },
        cancelConfirm() {
            this.showConfirmModal = false;
            this.confirmTarget = null;
            this.confirmType = "";
            this.showPlaylistSelect = false;
            this.selectedPlaylistId = null;
        },
        closeSuccessModal() {
            this.showSuccessModal = false;
            this.successMessage = "";
        },
        async doConfirm() {
            if (this.confirmType === "delete") {
                this.confirmLoading = true;
                try {
                    await axios.delete(`/knowledge/${this.confirmTarget.id}`);
                    await this.fetchData();
                    this.showConfirmModal = false;
                    this.successMessage = "Data telah dihapus.";
                    this.showSuccessModal = true;
                } catch (e) {
                    Swal.fire("Gagal", "Gagal menghapus data.", "error");
                } finally {
                    this.confirmLoading = false;
                }
            } else if (this.confirmType === "playlist") {
                if (!this.showPlaylistSelect) {
                    this.showPlaylistSelect = true;
                    return;
                }
                if (!this.selectedPlaylistId) return;
                this.confirmLoading = true;
                try {
                    await axios.put(`/knowledge/${this.confirmTarget.id}`, {
                        playlist_id: this.selectedPlaylistId,
                    });
                    await this.fetchData();
                    this.showConfirmModal = false;
                    this.showPlaylistSelect = false;
                    this.selectedPlaylistId = null;
                    this.successMessage =
                        "Konten berhasil ditambahkan ke playlist.";
                    this.showSuccessModal = true;
                } catch (e) {
                    Swal.fire("Gagal", "Gagal menyimpan ke playlist.", "error");
                } finally {
                    this.confirmLoading = false;
                }
            }
        },
    },
};
</script>

<style scoped>
.page-wrap {
    padding: 32px;
    font-family: "Inter", "Segoe UI", sans-serif;
    color: #1e293b;
    max-width: 1400px;
    margin: 0 auto;
}
.no-underline {
    text-decoration: none;
}
.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 14px;
}
.page-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.page-icon {
    width: 46px;
    height: 46px;
    background: #1d4ed8;
    color: white;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(29, 78, 216, 0.25);
}
.page-title {
    font-size: 22px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
    line-height: 1.2;
}
.page-subtitle {
    font-size: 13px;
    color: #64748b;
    margin: 3px 0 0;
}
.header-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}
.btn-primary {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 10px 18px;
    background: #1d4ed8;
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    transition:
        background 0.2s,
        box-shadow 0.2s;
    box-shadow: 0 2px 8px rgba(29, 78, 216, 0.2);
    white-space: nowrap;
}
.btn-primary:hover {
    background: #1e40af;
    box-shadow: 0 4px 14px rgba(29, 78, 216, 0.3);
}
.btn-secondary {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 10px 18px;
    background: white;
    color: #475569;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
    white-space: nowrap;
}
.btn-secondary:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}
.filter-card {
    background: white;
    border: 1px solid #e8edf3;
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 18px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    overflow-x: auto;
    scrollbar-width: none;
}
.filter-card::-webkit-scrollbar {
    display: none;
}
.filter-bar {
    display: flex;
    gap: 8px;
}
.filter-btn {
    padding: 8px 18px;
    border-radius: 8px;
    border: 1px solid transparent;
    background: transparent;
    cursor: pointer;
    white-space: nowrap;
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
    transition: all 0.15s;
}
.filter-btn:hover {
    color: #1d4ed8;
    background: #eff6ff;
    border-color: #dbeafe;
}
.filter-btn--active {
    background: #1d4ed8;
    color: white;
    border-color: #1d4ed8;
    box-shadow: 0 2px 8px rgba(29, 78, 216, 0.2);
}
.toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}
.search-wrap {
    position: relative;
    flex: 1;
    max-width: 480px;
}
.search-icon-svg {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}
.search-input {
    width: 100%;
    padding: 10px 14px 10px 36px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    font-size: 13.5px;
    color: #1e293b;
    background: white;
    outline: none;
    transition:
        border-color 0.2s,
        box-shadow 0.2s;
    box-sizing: border-box;
}
.search-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}
.per-page-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: #64748b;
    white-space: nowrap;
}
.per-page-select {
    padding: 6px 10px;
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    font-size: 13px;
    outline: none;
    color: #1e293b;
    background: white;
    cursor: pointer;
}
.knowledge-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
}
.card {
    background: white;
    border-radius: 14px;
    overflow: hidden;
    cursor: pointer;
    transition:
        transform 0.25s,
        box-shadow 0.25s;
    border: 1px solid #e8edf3;
    display: flex;
    flex-direction: column;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
}
.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.09);
    border-color: #dbeafe;
}
.media-container {
    width: 100%;
    height: 190px;
    background: #f1f5f9;
    position: relative;
    overflow: hidden;
}
.preview-media {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s;
}
.card:hover .preview-media {
    transform: scale(1.04);
}
.file-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
}
.media-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #f59e0b;
    color: white;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.5px;
}
.card-content {
    padding: 18px;
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 14px;
}
.card-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 8px;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.card-desc {
    font-size: 12.5px;
    color: #64748b;
    line-height: 1.6;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.card-footer {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-top: 12px;
    border-top: 1px solid #f1f5f9;
}
.date-info {
    display: flex;
    align-items: center;
    gap: 5px;
    color: #94a3b8;
    font-size: 12px;
    font-weight: 500;
}
.card-actions {
    display: flex;
    gap: 6px;
}
.btn-action {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 7px 8px;
    border-radius: 8px;
    border: none;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.18s ease;
    white-space: nowrap;
    overflow: hidden;
}
.btn-action span {
    line-height: 1;
}
.btn-action--edit {
    background: #2563eb;
    color: #fff;
    box-shadow: 0 1px 4px rgba(37, 99, 235, 0.35);
}
.btn-action--edit:hover {
    background: #1d4ed8;
    transform: translateY(-1px);
}
.btn-action--playlist {
    background: #7c3aed;
    color: #fff;
    box-shadow: 0 1px 4px rgba(124, 58, 237, 0.35);
}
.btn-action--playlist:hover {
    background: #6d28d9;
    transform: translateY(-1px);
}
.btn-action--delete {
    background: #ef4444;
    color: #fff;
    box-shadow: 0 1px 4px rgba(239, 68, 68, 0.35);
}
.btn-action--delete:hover {
    background: #dc2626;
    transform: translateY(-1px);
}
.empty-state {
    text-align: center;
    padding: 80px 0;
    color: #94a3b8;
}
.empty-icon {
    margin: 0 auto 16px;
    display: block;
    opacity: 0.25;
}
.empty-state h3 {
    font-size: 18px;
    color: #1e293b;
    margin: 0 0 8px;
    font-weight: 700;
}
.empty-state p {
    font-size: 13.5px;
    margin: 0;
}
.pagination-bar {
    margin-top: 32px;
    display: flex;
    justify-content: center;
}
.page-nav {
    display: flex;
    align-items: center;
    gap: 16px;
    background: white;
    padding: 8px 20px;
    border-radius: 50px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
}
.page-info {
    font-size: 13px;
    color: #64748b;
}
.page-info strong {
    color: #0f172a;
}
.page-btn {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    border-radius: 50%;
    background: white;
    cursor: pointer;
    color: #475569;
    transition: all 0.15s;
}
.page-btn:hover:not(:disabled) {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: white;
}
.page-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

/* ===== Overlay & Detail Modal ===== */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(3px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 20px;
}
.modal-box {
    display: flex;
    width: 100%;
    max-width: 1160px;
    height: 85vh;
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
    animation: modalIn 0.22s ease;
}
@keyframes modalIn {
    from {
        opacity: 0;
        transform: scale(0.96);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}
.main-player {
    flex: 2.5;
    overflow-y: auto;
    background: white;
}
.player-body {
    padding: 28px;
}
.modal-media {
    border-radius: 14px;
    overflow: hidden;
    background: #000;
    margin-bottom: 22px;
}
.youtube-wrap {
    position: relative;
    padding-bottom: 56.25%;
    height: 0;
}
.youtube-wrap iframe {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}
.media-video {
    width: 100%;
    max-height: 420px;
    object-fit: contain;
    display: block;
}
.media-img {
    width: 100%;
    max-height: 420px;
    object-fit: contain;
    display: block;
}
.no-preview {
    width: 100%;
    height: 280px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 14px;
    color: #64748b;
    font-weight: 600;
    font-size: 14px;
}
.player-info-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
}
.player-info-left {
    flex: 1;
}
.playlist-label {
    font-size: 11.5px;
    font-weight: 700;
    color: #1d4ed8;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}
.player-title {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin: 5px 0 0;
    line-height: 1.3;
}
.modal-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 18px 0;
}
.player-description {
    font-size: 14px;
    line-height: 1.8;
    color: #475569;
}
.close-btn {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    border: 1px solid #e2e8f0;
    background: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #64748b;
    transition: all 0.15s;
    flex-shrink: 0;
}
.close-btn:hover {
    background: #fef2f2;
    border-color: #fecaca;
    color: #dc2626;
}
.sidebar {
    flex: 1;
    background: #f8fafc;
    border-left: 1px solid #e8edf3;
    display: flex;
    flex-direction: column;
    min-width: 280px;
}
.sidebar-header {
    padding: 22px 18px 16px;
    background: white;
    border-bottom: 1px solid #f1f5f9;
}
.sidebar-label {
    font-size: 10.5px;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    margin: 0 0 4px;
}
.sidebar-playlist-name {
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.sidebar-list {
    overflow-y: auto;
    padding: 12px;
    flex: 1;
}
.sidebar-item {
    display: flex;
    gap: 11px;
    padding: 10px;
    cursor: pointer;
    border-radius: 11px;
    margin-bottom: 6px;
    transition: background 0.15s;
    border: 1.5px solid transparent;
}
.sidebar-item:hover {
    background: #f1f5f9;
}
.sidebar-item--active {
    background: white;
    border-color: #1d4ed8;
    box-shadow: 0 2px 8px rgba(29, 78, 216, 0.1);
}
.mini-thumb {
    width: 100px;
    height: 58px;
    border-radius: 8px;
    overflow: hidden;
    flex-shrink: 0;
    background: #e8edf3;
    display: flex;
    align-items: center;
    justify-content: center;
}
.mini-thumb img,
.mini-thumb video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.mini-icon {
    color: #94a3b8;
}
.mini-info {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 4px;
}
.mini-title {
    font-size: 12.5px;
    font-weight: 600;
    color: #0f172a;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.4;
}
.tag-video {
    font-size: 10.5px;
    font-weight: 700;
    color: #dc2626;
}
.tag-doc {
    font-size: 10.5px;
    font-weight: 700;
    color: #1d4ed8;
}

@media (max-width: 1024px) {
    .modal-box {
        flex-direction: column;
        height: 95vh;
    }
    .sidebar {
        border-left: none;
        border-top: 1px solid #e8edf3;
        max-height: 320px;
    }
    .knowledge-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    }
}
@media (max-width: 640px) {
    .page-wrap {
        padding: 20px 16px;
    }
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    .toolbar {
        flex-direction: column;
        align-items: stretch;
    }
    .search-wrap {
        max-width: 100%;
    }
    .knowledge-grid {
        grid-template-columns: 1fr;
    }
    .btn-action span {
        display: none;
    }
    .btn-action {
        padding: 8px;
    }
}

/* ===== Modal Konfirmasi (Playlist & Hapus) ===== */
.confirm-modal-box {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 380px;
    padding: 40px 28px 32px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
    animation: modalIn 0.25s ease;
}
.confirm-icon-wrap {
    position: relative;
    width: 90px;
    height: 90px;
    margin: 0 auto 20px;
}
.confirm-icon-circle {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}
.circle-draw {
    animation: drawCircle 0.5s ease forwards 0.1s;
}
@keyframes drawCircle {
    to {
        stroke-dashoffset: 0;
    }
}
.confirm-icon-inner {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.confirm-icon-svg {
    width: 32px;
    height: 32px;
    animation: popIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards 0.45s;
    opacity: 0;
    transform: scale(0.4);
}
@keyframes popIn {
    to {
        opacity: 1;
        transform: scale(1);
    }
}
.confirm-title {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 8px;
    animation: fadeUp 0.3s ease forwards 0.4s;
    opacity: 0;
    transform: translateY(8px);
}
.confirm-text {
    font-size: 14px;
    color: #64748b;
    margin: 0 0 28px;
    animation: fadeUp 0.3s ease forwards 0.5s;
    opacity: 0;
    transform: translateY(8px);
}
@keyframes fadeUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.playlist-select-wrap {
    margin-bottom: 22px;
    animation: fadeUp 0.3s ease forwards 0.5s;
    opacity: 0;
    transform: translateY(8px);
}
.playlist-select {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    font-size: 13.5px;
    color: #1e293b;
    background: white;
    outline: none;
    cursor: pointer;
    transition: border-color 0.2s;
}
.playlist-select:focus {
    border-color: #7c3aed;
    box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
}
.confirm-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    animation: fadeUp 0.3s ease forwards 0.55s;
    opacity: 0;
    transform: translateY(8px);
}
.btn-confirm-cancel {
    flex: 1;
    padding: 11px 0;
    background: #64748b;
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-confirm-cancel:hover {
    background: #475569;
}
.btn-confirm-yes {
    flex: 1;
    padding: 11px 0;
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.btn-confirm-yes--purple {
    background: #7c3aed;
}
.btn-confirm-yes--purple:hover:not(:disabled) {
    background: #6d28d9;
}
.btn-confirm-yes--red {
    background: #ef4444;
}
.btn-confirm-yes--red:hover:not(:disabled) {
    background: #dc2626;
}
.btn-confirm-yes:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.btn-spinner {
    animation: spin 0.8s linear infinite;
}
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}
.confirm-fade-enter-active {
    transition: opacity 0.2s ease;
}
.confirm-fade-leave-active {
    transition: opacity 0.15s ease;
}
.confirm-fade-enter-from,
.confirm-fade-leave-to {
    opacity: 0;
}

/* ================================================================
   ✅ MODAL SUKSES — DESAIN BARU
   Berbeda total dari .confirm-modal-box di atas:
   - Box lebih besar & rounded
   - Circle hijau cerah #22c55e, 112px, animasi dari jam 12
   - Checkmark 44px dengan spring animation
   - Tombol OK compact, tidak full-width
   ================================================================ */
.success-modal-box {
    background: white;
    border-radius: 20px;
    width: 100%;
    max-width: 360px;
    padding: 52px 36px 44px;
    text-align: center;
    box-shadow: 0 24px 64px rgba(0, 0, 0, 0.14);
    animation: modalIn 0.25s ease;
}
.success-icon-wrap {
    position: relative;
    width: 112px;
    height: 112px;
    margin: 0 auto 28px;
}
.success-circle-svg {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    transform: rotate(-90deg); /* mulai dari jam 12 */
}
.circle-draw-success {
    animation: drawSuccessCircle 0.6s cubic-bezier(0.4, 0, 0.2, 1) forwards 0.1s;
}
@keyframes drawSuccessCircle {
    to {
        stroke-dashoffset: 0;
    }
}
.success-icon-inner {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.success-check-svg {
    width: 44px;
    height: 44px;
    opacity: 0;
    transform: scale(0.3);
    animation: popInCheck 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) forwards 0.55s;
}
@keyframes popInCheck {
    to {
        opacity: 1;
        transform: scale(1);
    }
}
.success-title {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 10px;
    opacity: 0;
    transform: translateY(10px);
    animation: fadeUpSuccess 0.3s ease forwards 0.5s;
}
.success-text {
    font-size: 14px;
    color: #64748b;
    line-height: 1.6;
    margin: 0 0 32px;
    opacity: 0;
    transform: translateY(10px);
    animation: fadeUpSuccess 0.3s ease forwards 0.58s;
}
@keyframes fadeUpSuccess {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.btn-success-ok {
    display: inline-block;
    background: #16a34a;
    color: white;
    border: none;
    border-radius: 10px;
    padding: 13px 56px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    letter-spacing: 0.02em;
    transition:
        background 0.2s,
        transform 0.15s,
        box-shadow 0.2s;
    box-shadow: 0 4px 14px rgba(22, 163, 74, 0.35);
    opacity: 0;
    transform: translateY(10px);
    animation: fadeUpSuccess 0.3s ease forwards 0.65s;
}
.btn-success-ok:hover {
    background: #15803d;
    box-shadow: 0 6px 20px rgba(22, 163, 74, 0.45);
    transform: translateY(-1px);
}
.btn-success-ok:active {
    transform: translateY(0);
    box-shadow: 0 2px 8px rgba(22, 163, 74, 0.3);
}
</style>
