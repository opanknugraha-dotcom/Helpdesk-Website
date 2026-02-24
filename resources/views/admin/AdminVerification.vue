<script setup>
import { ref, onMounted, computed, watch } from "vue";
import { useVerificationStore } from "@/stores/verification";
import axios from "@/plugins/axios";
import Swal from "sweetalert2";
import feather from "feather-icons";

// Data
const pendingUsers = ref([]);
const loading = ref(false);
const searchQuery = ref("");
const currentPage = ref(1);
const perPage = ref(10);
const paginatedData = ref([]);
const showConfirmModal = ref(false);
const confirmType = ref("");
const confirmTarget = ref(null);
const confirmLoading = ref(false);

const verificationStore = useVerificationStore();

// Fetch data
const fetchPendingUsers = async () => {
    loading.value = true;
    try {
        const res = await axios.get("/verification/pending", {
            params: { search: searchQuery.value },
        });
        pendingUsers.value = res.data.data || [];
        updatePaginatedData();
    } catch (error) {
        console.error("Gagal mengambil data pendaftar", error);
        pendingUsers.value = [];
    } finally {
        loading.value = false;
    }
};

// Update paginated data
const updatePaginatedData = () => {
    const start = (currentPage.value - 1) * perPage.value;
    const end = start + perPage.value;
    paginatedData.value = pendingUsers.value.slice(start, end);
};

// Watch for changes
watch([searchQuery], () => {
    currentPage.value = 1;
    fetchPendingUsers();
});

watch([perPage, currentPage], () => {
    updatePaginatedData();
});

// Pagination computed
const totalPages = computed(() => {
    return Math.ceil(pendingUsers.value.length / perPage.value);
});

// Tambahan: buka modal konfirmasi
const handleVerify = (userId, status) => {
    confirmTarget.value = pendingUsers.value.find((u) => u.id === userId);
    confirmType.value = status;
    showConfirmModal.value = true;
};

const cancelConfirm = () => {
    showConfirmModal.value = false;
    confirmTarget.value = null;
    confirmType.value = "";
};

// Tambahan: proses verifikasi setelah konfirmasi
const doVerify = async () => {
    confirmLoading.value = true;
    const userId = confirmTarget.value.id;
    const status = confirmType.value;
    try {
        await axios.post(`/verification/${userId}`, { status });

        pendingUsers.value = pendingUsers.value.filter((u) => u.id !== userId);
        updatePaginatedData();
        showConfirmModal.value = false;
        confirmTarget.value = null;

        // ← Perbarui badge sidebar secara realtime
        verificationStore.fetchPendingCount();

        Swal.fire({
            icon: "success",
            title: "Berhasil!",
            text: `User berhasil di${status === "approved" ? "terima" : "tolak"}`,
            timer: 1500,
            showConfirmButton: false,
        });
    } catch (error) {
        Swal.fire({
            icon: "error",
            title: "Gagal!",
            text: "Gagal memproses verifikasi",
        });
    } finally {
        confirmLoading.value = false;
    }
};

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
};

onMounted(() => {
    fetchPendingUsers();
    feather.replace();
});
</script>

<template>
    <div class="page-wrap">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <div class="page-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M22 11.08V12a10 10 0 1 1-5.93-9.14"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <polyline
                            points="22 4 12 14.01 9 11.01"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
                <div>
                    <h1 class="page-title">Verifikasi Pendaftar Baru</h1>
                    <p class="page-subtitle">
                        Setujui atau tolak permintaan pembuatan akun user baru
                    </p>
                </div>
            </div>
            <div v-if="pendingUsers.length > 0" class="queue-badge">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none">
                    <circle
                        cx="12"
                        cy="12"
                        r="10"
                        stroke="currentColor"
                        stroke-width="2"
                    />
                    <path
                        d="M12 8v4M12 16h.01"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    />
                </svg>
                {{ pendingUsers.length }} Antrean
            </div>
        </div>

        <!-- Search Bar -->
        <div class="filter-card">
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
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari nama, email, atau no telepon..."
                    class="search-input"
                />
            </div>
        </div>

        <!-- Table Card -->
        <div class="table-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>No. Telepon</th>
                            <th>Tanggal Daftar</th>
                            <th style="text-align: center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Loading -->
                        <tr v-if="loading">
                            <td colspan="5" class="loading-cell">
                                <div class="loading-inner">
                                    <div class="spinner"></div>
                                    <span>Menyinkronkan data...</span>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty -->
                        <tr v-else-if="paginatedData.length === 0">
                            <td colspan="5" class="empty-state">
                                <svg
                                    width="38"
                                    height="38"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    class="empty-icon"
                                >
                                    <path
                                        d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <circle
                                        cx="12"
                                        cy="7"
                                        r="4"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                <p>Belum ada permintaan akun baru</p>
                            </td>
                        </tr>

                        <!-- Data -->
                        <tr
                            v-else
                            v-for="user in paginatedData"
                            :key="user.id"
                            class="table-row"
                        >
                            <td>
                                <div class="user-cell">
                                    <div class="avatar">
                                        {{ user.name?.charAt(0).toUpperCase() }}
                                    </div>
                                    <span class="user-name">{{
                                        user.name
                                    }}</span>
                                </div>
                            </td>
                            <td class="cell-text">{{ user.email }}</td>
                            <td class="cell-text">
                                {{ user.phone_number || "-" }}
                            </td>
                            <td class="cell-date">
                                {{ formatDate(user.created_at) }}
                            </td>
                            <td>
                                <div class="action-center">
                                    <!-- Hanya @click yang diubah -->
                                    <button
                                        @click="
                                            handleVerify(user.id, 'approved')
                                        "
                                        class="btn-verify"
                                    >
                                        <svg
                                            width="14"
                                            height="14"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                        >
                                            <polyline
                                                points="20 6 9 17 4 12"
                                                stroke="currentColor"
                                                stroke-width="2.5"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                        Verifikasi
                                    </button>
                                    <button
                                        @click="
                                            handleVerify(user.id, 'rejected')
                                        "
                                        class="btn-reject"
                                    >
                                        <svg
                                            width="14"
                                            height="14"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                        >
                                            <line
                                                x1="18"
                                                y1="6"
                                                x2="6"
                                                y2="18"
                                                stroke="currentColor"
                                                stroke-width="2.5"
                                                stroke-linecap="round"
                                            />
                                            <line
                                                x1="6"
                                                y1="6"
                                                x2="18"
                                                y2="18"
                                                stroke="currentColor"
                                                stroke-width="2.5"
                                                stroke-linecap="round"
                                            />
                                        </svg>
                                        Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="pendingUsers.length > 0" class="pagination-bar">
                <div class="per-page-wrap">
                    <span>Tampilkan</span>
                    <select v-model="perPage" class="per-page-select">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                    <span>data per halaman</span>
                </div>
                <div class="page-nav">
                    <button
                        @click="currentPage--"
                        :disabled="currentPage === 1"
                        class="page-btn"
                    >
                        <svg
                            width="14"
                            height="14"
                            viewBox="0 0 24 24"
                            fill="none"
                        >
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
                        <strong>{{ totalPages || 1 }}</strong></span
                    >
                    <button
                        @click="currentPage++"
                        :disabled="
                            currentPage === totalPages || totalPages === 0
                        "
                        class="page-btn"
                    >
                        <svg
                            width="14"
                            height="14"
                            viewBox="0 0 24 24"
                            fill="none"
                        >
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
        </div>

        <!-- Modal Konfirmasi Verifikasi / Tolak (tambahan) -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div
                    v-if="showConfirmModal"
                    class="modal-overlay"
                    @click.self="cancelConfirm"
                >
                    <div class="confirm-modal-box">
                        <!-- Icon lingkaran animasi -->
                        <div class="confirm-icon-wrap">
                            <svg
                                class="confirm-icon-circle"
                                viewBox="0 0 100 100"
                                fill="none"
                                xmlns="http://www.w3.org/2000/svg"
                            >
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="46"
                                    :stroke="
                                        confirmType === 'approved'
                                            ? '#1d4ed8'
                                            : '#ef4444'
                                    "
                                    stroke-width="4"
                                    stroke-dasharray="289"
                                    stroke-dashoffset="289"
                                    class="circle-draw"
                                />
                            </svg>
                            <div class="confirm-icon-inner">
                                <!-- Icon centang untuk approved -->
                                <svg
                                    v-if="confirmType === 'approved'"
                                    class="confirm-icon-svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="#1d4ed8"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                                <!-- Icon silang untuk rejected -->
                                <svg
                                    v-else
                                    class="confirm-icon-svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="#ef4444"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <line x1="18" y1="6" x2="6" y2="18" />
                                    <line x1="6" y1="6" x2="18" y2="18" />
                                </svg>
                            </div>
                        </div>

                        <h2 class="confirm-title">
                            {{
                                confirmType === "approved"
                                    ? "Terima user ini?"
                                    : "Tolak user ini?"
                            }}
                        </h2>
                        <p class="confirm-text">
                            <template v-if="confirmType === 'approved'">
                                <strong>{{ confirmTarget?.name }}</strong> akan
                                dapat login ke sistem.
                            </template>
                            <template v-else>
                                <strong>{{ confirmTarget?.name }}</strong> tidak
                                akan dapat mengakses sistem.
                            </template>
                        </p>

                        <div class="confirm-actions">
                            <button
                                @click="cancelConfirm"
                                class="btn-confirm-cancel"
                            >
                                Batal
                            </button>
                            <button
                                @click="doVerify"
                                class="btn-confirm-yes"
                                :class="
                                    confirmType === 'approved'
                                        ? 'btn-confirm-yes--blue'
                                        : 'btn-confirm-yes--red'
                                "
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
                                        ? "Memproses..."
                                        : confirmType === "approved"
                                          ? "Ya, Terima!"
                                          : "Ya, Tolak!"
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
/* ===== Base ===== */
.page-wrap {
    padding: 32px;
    font-family: "Inter", "Segoe UI", sans-serif;
    color: #1e293b;
    max-width: 1400px;
    margin: 0 auto;
}

/* ===== Page Header ===== */
.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 12px;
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
.queue-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #dbeafe;
    color: #1d4ed8;
    font-size: 12.5px;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 20px;
    border: 1px solid #bfdbfe;
}

/* ===== Filter Card ===== */
.filter-card {
    background: white;
    border: 1px solid #e8edf3;
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 20px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
}
.search-wrap {
    position: relative;
    max-width: 420px;
}
.search-icon-svg {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}
.search-input {
    width: 100%;
    padding: 10px 14px 10px 34px;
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

/* ===== Table Card ===== */
.table-card {
    background: white;
    border-radius: 14px;
    border: 1px solid #e8edf3;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}
.table-wrap {
    overflow-x: auto;
}
.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
}
.data-table thead tr {
    background: #f8fafc;
    border-bottom: 1px solid #e8edf3;
}
.data-table th {
    padding: 13px 18px;
    text-align: left;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
    white-space: nowrap;
}
.table-row {
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s;
}
.table-row:last-child {
    border-bottom: none;
}
.table-row:hover {
    background: #f8fafc;
}
.data-table td {
    padding: 14px 18px;
    vertical-align: middle;
}

/* ===== Loading ===== */
.loading-cell {
    padding: 48px 20px;
    text-align: center;
}
.loading-inner {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: #64748b;
    font-size: 13.5px;
}
.spinner {
    width: 20px;
    height: 20px;
    border: 2px solid #e2e8f0;
    border-top-color: #1d4ed8;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    flex-shrink: 0;
}
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

/* ===== Empty ===== */
.empty-state {
    padding: 60px 20px;
    text-align: center;
    color: #94a3b8;
    font-size: 14px;
}
.empty-icon {
    margin: 0 auto 12px;
    display: block;
    opacity: 0.3;
}

/* ===== Cells ===== */
.user-cell {
    display: flex;
    align-items: center;
    gap: 11px;
}
.avatar {
    width: 34px;
    height: 34px;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: white;
    font-weight: 700;
    font-size: 13px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.user-name {
    font-weight: 600;
    color: #0f172a;
    font-size: 13.5px;
}
.cell-text {
    color: #475569;
    font-size: 13.5px;
}
.cell-date {
    color: #64748b;
    font-size: 13px;
    white-space: nowrap;
}

/* ===== Action ===== */
.action-center {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.btn-verify {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    background: #1d4ed8;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    transition:
        background 0.15s,
        box-shadow 0.15s;
    box-shadow: 0 1px 4px rgba(29, 78, 216, 0.2);
    white-space: nowrap;
}
.btn-verify:hover {
    background: #1e40af;
    box-shadow: 0 3px 10px rgba(29, 78, 216, 0.3);
}
.btn-reject {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
    white-space: nowrap;
}
.btn-reject:hover {
    background: #fee2e2;
    border-color: #fca5a5;
}

/* ===== Pagination ===== */
.pagination-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 20px;
    border-top: 1px solid #f1f5f9;
    flex-wrap: wrap;
    gap: 12px;
}
.per-page-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: #64748b;
}
.per-page-select {
    padding: 5px 8px;
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    font-size: 13px;
    outline: none;
    color: #1e293b;
    background: white;
}
.page-nav {
    display: flex;
    align-items: center;
    gap: 10px;
}
.page-info {
    font-size: 13px;
    color: #64748b;
}
.page-info strong {
    color: #1e293b;
}
.page-btn {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    background: white;
    cursor: pointer;
    color: #475569;
    transition: all 0.15s;
}
.page-btn:hover:not(:disabled) {
    background: #f1f5f9;
    border-color: #cbd5e1;
}
.page-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

/* ===== Modal Overlay ===== */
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

/* ===== Modal Konfirmasi (tambahan) ===== */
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
@keyframes modalIn {
    from {
        opacity: 0;
        transform: translateY(-12px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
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
    width: 34px;
    height: 34px;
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
.btn-confirm-yes--blue {
    background: #1d4ed8;
}
.btn-confirm-yes--blue:hover:not(:disabled) {
    background: #1e40af;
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

/* Transition */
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
</style>
