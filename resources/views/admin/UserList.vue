<script setup>
import { ref, onMounted, onUpdated, computed, nextTick, watch } from "vue";
import { useUserStore } from "@/stores/users";
import { storeToRefs } from "pinia";
import feather from "feather-icons";

const userStore = useUserStore();
const { users, loading, error, success } = storeToRefs(userStore);
const { fetchUsers, deleteUser } = userStore;

const searchQuery = ref("");
const showAddModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const selectedUser = ref(null);
const visiblePasswords = ref({});
const showNewPassword = ref(false);
const showEditPassword = ref(false);

// Pagination
const currentPage = ref(1);
const perPage = ref(10);

// Modal konfirmasi
const showConfirmAddModal = ref(false);
const showConfirmEditModal = ref(false);
const showConfirmDeleteModal = ref(false);
const showCancelAddModal = ref(false);
const showCancelEditModal = ref(false);
const confirmDeleteTarget = ref(null);
const deleteLoading = ref(false);

// Modal sukses custom
const showSuccessModal = ref(false);
const successMessage = ref("");

// Modal gagal custom
const showErrorModal = ref(false);
const errorMessage = ref("");

const newUser = ref({
    name: "",
    email: "",
    phone_number: "",
    password: "",
});

const editUser = ref({
    id: null,
    name: "",
    email: "",
    phone_number: "",
    password: "",
});

onMounted(async () => {
    await fetchUsers();
    await nextTick();
    feather.replace();
});

onUpdated(() => {
    feather.replace();
});

const filteredUsers = computed(() => {
    if (!searchQuery.value) return users.value;
    const search = searchQuery.value.toLowerCase();
    return users.value.filter(
        (user) =>
            user.name.toLowerCase().includes(search) ||
            user.email.toLowerCase().includes(search) ||
            (user.phone_number &&
                user.phone_number.toLowerCase().includes(search)),
    );
});

const paginatedUsers = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    const end = start + perPage.value;
    return filteredUsers.value.slice(start, end);
});

const totalPages = computed(() => {
    return Math.ceil(filteredUsers.value.length / perPage.value);
});

const handleSearch = async () => {
    currentPage.value = 1;
    await fetchUsers(searchQuery.value);
};

const openAddModal = () => {
    newUser.value = { name: "", email: "", phone_number: "", password: "" };
    showNewPassword.value = false;
    showAddModal.value = true;
};

const openEditModal = (user) => {
    editUser.value = {
        id: user.id,
        name: user.name,
        email: user.email,
        phone_number: user.phone_number,
        password: "",
    };
    showEditPassword.value = false;
    showEditModal.value = true;
};

// ── Konfirmasi Batal (Tambah) ──
const confirmCancelAdd = () => {
    showAddModal.value = false;
    showCancelAddModal.value = true;
};
const keepAddModal = () => {
    showCancelAddModal.value = false;
    showAddModal.value = true;
};
const doCloseAddModal = () => {
    showCancelAddModal.value = false;
    showAddModal.value = false;
};

// ── Konfirmasi Batal (Edit) ──
const confirmCancelEdit = () => {
    showEditModal.value = false;
    showCancelEditModal.value = true;
};
const keepEditModal = () => {
    showCancelEditModal.value = false;
    showEditModal.value = true;
};
const doCloseEditModal = () => {
    showCancelEditModal.value = false;
    showEditModal.value = false;
};

// ── Konfirmasi Tambah ──
const handleAddUser = () => {
    showAddModal.value = false;
    showConfirmAddModal.value = true;
};
const cancelConfirmAdd = () => {
    showConfirmAddModal.value = false;
    showAddModal.value = true;
};
const proceedAddSave = async () => {
    showConfirmAddModal.value = false;
    try {
        await userStore.createUser(newUser.value);
        await fetchUsers();
        successMessage.value = "User berhasil ditambahkan.";
        showSuccessModal.value = true;
    } catch (err) {
        errorMessage.value =
            err.response?.data?.message || "Terjadi kesalahan sistem.";
        showErrorModal.value = true;
    }
};

// ── Konfirmasi Edit ──
const handleEditUser = () => {
    showConfirmEditModal.value = true;
};
const cancelConfirmEdit = () => {
    showConfirmEditModal.value = false;
};
const proceedEditSave = async () => {
    showConfirmEditModal.value = false;
    try {
        await userStore.updateUser(editUser.value.id, editUser.value);
        showEditModal.value = false;
        await fetchUsers();
        successMessage.value = "User berhasil diperbarui.";
        showSuccessModal.value = true;
    } catch (err) {
        errorMessage.value =
            err.response?.data?.message || "Terjadi kesalahan sistem.";
        showErrorModal.value = true;
    }
};

// ── Konfirmasi Hapus ──
const confirmDelete = (user) => {
    confirmDeleteTarget.value = user;
    showConfirmDeleteModal.value = true;
};
const cancelConfirmDelete = () => {
    showConfirmDeleteModal.value = false;
    confirmDeleteTarget.value = null;
};
const doDelete = async () => {
    deleteLoading.value = true;
    try {
        await deleteUser(confirmDeleteTarget.value.id);
        showConfirmDeleteModal.value = false;
        confirmDeleteTarget.value = null;
        await fetchUsers();
        successMessage.value = "User berhasil dihapus.";
        showSuccessModal.value = true;
    } catch (err) {
        showConfirmDeleteModal.value = false;
        errorMessage.value = "Gagal menghapus data pengguna.";
        showErrorModal.value = true;
    } finally {
        deleteLoading.value = false;
    }
};

const closeSuccessModal = () => {
    showSuccessModal.value = false;
    successMessage.value = "";
};

const closeErrorModal = () => {
    showErrorModal.value = false;
    errorMessage.value = "";
};

const togglePasswordVisibility = (userId) => {
    visiblePasswords.value[userId] = !visiblePasswords.value[userId];
};

const formatDate = (date) => {
    if (!date) return "-";
    const d = new Date(date);
    const day = String(d.getDate()).padStart(2, "0");
    const month = String(d.getMonth() + 1).padStart(2, "0");
    const year = d.getFullYear();
    const hours = String(d.getHours()).padStart(2, "0");
    const minutes = String(d.getMinutes()).padStart(2, "0");
    return `${day}-${month}-${year}, ${hours}:${minutes}`;
};

watch(searchQuery, () => {
    currentPage.value = 1;
    handleSearch();
});
watch(perPage, () => {
    currentPage.value = 1;
});
</script>

<template>
    <div class="page-wrap">
        <!-- Kepala Halaman -->
        <div class="page-header">
            <div class="page-header-left">
                <div class="page-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <circle
                            cx="9"
                            cy="7"
                            r="4"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M23 21v-2a4 4 0 0 0-3-3.87"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M16 3.13a4 4 0 0 1 0 7.75"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
                <div>
                    <h1 class="page-title">Manajemen Pengguna</h1>
                    <p class="page-subtitle">Kelola data pengguna sistem</p>
                </div>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="search-wrap">
                <svg
                    class="search-icon"
                    width="16"
                    height="16"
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
            <button @click="openAddModal" class="btn-add">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none">
                    <path
                        d="M12 5v14M5 12h14"
                        stroke="currentColor"
                        stroke-width="2.5"
                        stroke-linecap="round"
                    />
                </svg>
                Tambah Pengguna
            </button>
        </div>

        <!-- Memuat Data -->
        <div v-if="loading" class="loading-state">
            <div class="spinner"></div>
            <p>Memuat data...</p>
        </div>

        <!-- Kartu Tabel -->
        <div v-else class="table-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 52px">No</th>
                            <th>Nama Pengguna</th>
                            <th>Email</th>
                            <th>No Telepon</th>
                            <th>Kata Sandi</th>
                            <th style="width: 160px">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="(user, index) in paginatedUsers"
                            :key="user.id"
                            class="table-row"
                        >
                            <td class="cell-no">
                                {{ (currentPage - 1) * perPage + index + 1 }}
                            </td>

                            <td>
                                <div class="user-cell">
                                    <div class="avatar">
                                        {{ user.name.charAt(0).toUpperCase() }}
                                    </div>
                                    <div class="user-info">
                                        <span class="user-name">{{
                                            user.name
                                        }}</span>
                                        <span class="user-role">{{
                                            user.role
                                        }}</span>
                                    </div>
                                </div>
                            </td>

                            <td class="cell-text">{{ user.email }}</td>
                            <td class="cell-text">{{ user.phone_number }}</td>

                            <td>
                                <div class="password-cell">
                                    <span class="password-text">
                                        {{
                                            visiblePasswords[user.id]
                                                ? user.password_asli ||
                                                  "••••••••"
                                                : "••••••••"
                                        }}
                                    </span>
                                    <button
                                        @click="
                                            togglePasswordVisibility(user.id)
                                        "
                                        class="eye-btn"
                                        type="button"
                                    >
                                        <svg
                                            v-if="!visiblePasswords[user.id]"
                                            width="15"
                                            height="15"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                        >
                                            <path
                                                d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                            <circle
                                                cx="12"
                                                cy="12"
                                                r="3"
                                                stroke="currentColor"
                                                stroke-width="2"
                                            />
                                        </svg>
                                        <svg
                                            v-else
                                            width="15"
                                            height="15"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                        >
                                            <path
                                                d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                            <line
                                                x1="1"
                                                y1="1"
                                                x2="23"
                                                y2="23"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                            />
                                        </svg>
                                    </button>
                                </div>
                            </td>

                            <td>
                                <div class="action-cell">
                                    <div class="action-buttons">
                                        <button
                                            @click="openEditModal(user)"
                                            class="btn-edit"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            @click="confirmDelete(user)"
                                            class="btn-delete"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                    <div class="meta-info">
                                        <span class="meta-label">
                                            Dibuat oleh
                                            <strong>{{
                                                user.created_by?.name ||
                                                "Sistem"
                                            }}</strong>
                                        </span>
                                        <span class="meta-date">{{
                                            formatDate(user.created_at)
                                        }}</span>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="paginatedUsers.length === 0">
                            <td colspan="6" class="empty-state">
                                Tidak ada data ditemukan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="filteredUsers.length > 0" class="pagination-bar">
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
                        ‹
                    </button>
                    <span class="page-info">
                        Halaman <strong>{{ currentPage }}</strong> dari
                        <strong>{{ totalPages || 1 }}</strong>
                    </span>
                    <button
                        @click="currentPage++"
                        :disabled="
                            currentPage === totalPages || totalPages === 0
                        "
                        class="page-btn"
                    >
                        ›
                    </button>
                </div>
            </div>
        </div>

        <!-- =============================================
             MODAL: Tambah Pengguna
             ============================================= -->
        <Teleport to="body">
            <div v-if="showAddModal" class="modal-overlay">
                <div class="modal-box">
                    <div class="modal-header">
                        <div class="modal-header-left">
                            <div class="modal-icon modal-icon--blue">
                                <svg
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <path
                                        d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <circle
                                        cx="9"
                                        cy="7"
                                        r="4"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <line
                                        x1="19"
                                        y1="8"
                                        x2="19"
                                        y2="14"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                    <line
                                        x1="22"
                                        y1="11"
                                        x2="16"
                                        y2="11"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                    />
                                </svg>
                            </div>
                            <div>
                                <h3 class="modal-title">
                                    Tambah Pengguna Baru
                                </h3>
                                <p class="modal-subtitle">
                                    Isi formulir berikut untuk menambahkan
                                    pengguna baru
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="modal-divider"></div>
                    <form
                        @submit.prevent="handleAddUser"
                        class="modal-body"
                        autocomplete="off"
                    >
                        <div class="field-group">
                            <label class="field-label"
                                >Nama Pengguna
                                <span class="required">*</span></label
                            >
                            <input
                                v-model="newUser.name"
                                type="text"
                                required
                                autocomplete="off"
                                class="field-input"
                                placeholder="Masukkan nama pengguna"
                            />
                        </div>
                        <div class="field-group">
                            <label class="field-label"
                                >Email <span class="required">*</span></label
                            >
                            <input
                                v-model="newUser.email"
                                type="email"
                                required
                                autocomplete="off"
                                class="field-input"
                                placeholder="contoh@email.com"
                            />
                        </div>
                        <div class="field-group">
                            <label class="field-label"
                                >No Telepon
                                <span class="required">*</span></label
                            >
                            <input
                                v-model="newUser.phone_number"
                                type="tel"
                                required
                                autocomplete="off"
                                class="field-input"
                                placeholder="08xxxxxxxxxx"
                            />
                        </div>
                        <div class="field-group">
                            <label class="field-label"
                                >Kata Sandi
                                <span class="required">*</span></label
                            >
                            <div class="input-password-wrap">
                                <input
                                    v-model="newUser.password"
                                    :type="
                                        showNewPassword ? 'text' : 'password'
                                    "
                                    required
                                    autocomplete="new-password"
                                    class="field-input field-input--pass"
                                    placeholder="Masukkan kata sandi"
                                />
                                <button
                                    type="button"
                                    @click="showNewPassword = !showNewPassword"
                                    class="toggle-pass"
                                >
                                    <svg
                                        v-if="!showNewPassword"
                                        width="16"
                                        height="16"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                    >
                                        <path
                                            d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="3"
                                            stroke="currentColor"
                                            stroke-width="2"
                                        />
                                    </svg>
                                    <svg
                                        v-else
                                        width="16"
                                        height="16"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                    >
                                        <path
                                            d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                        <line
                                            x1="1"
                                            y1="1"
                                            x2="23"
                                            y2="23"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                        />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="modal-divider"></div>
                        <div class="modal-footer">
                            <button
                                type="button"
                                @click="confirmCancelAdd"
                                class="btn-cancel"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="loading"
                                class="btn-submit"
                            >
                                <svg
                                    v-if="loading"
                                    class="btn-spinner"
                                    width="15"
                                    height="15"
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
                                    loading ? "Menyimpan..." : "Simpan Pengguna"
                                }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- =============================================
             MODAL: Ubah Pengguna
             ============================================= -->
        <Teleport to="body">
            <div v-if="showEditModal" class="modal-overlay">
                <div class="modal-box">
                    <div class="modal-header">
                        <div class="modal-header-left">
                            <div class="modal-icon modal-icon--yellow">
                                <svg
                                    width="18"
                                    height="18"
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
                            </div>
                            <div>
                                <h3 class="modal-title">Ubah Pengguna</h3>
                                <p class="modal-subtitle">
                                    Perbarui informasi pengguna
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="modal-divider"></div>
                    <form
                        @submit.prevent="handleEditUser"
                        class="modal-body"
                        autocomplete="off"
                    >
                        <div class="field-group">
                            <label class="field-label"
                                >Nama Pengguna
                                <span class="required">*</span></label
                            >
                            <input
                                v-model="editUser.name"
                                type="text"
                                required
                                autocomplete="off"
                                class="field-input"
                            />
                        </div>
                        <div class="field-group">
                            <label class="field-label"
                                >Email <span class="required">*</span></label
                            >
                            <input
                                v-model="editUser.email"
                                type="email"
                                required
                                autocomplete="off"
                                class="field-input"
                            />
                        </div>
                        <div class="field-group">
                            <label class="field-label"
                                >No Telepon
                                <span class="required">*</span></label
                            >
                            <input
                                v-model="editUser.phone_number"
                                type="tel"
                                required
                                autocomplete="off"
                                class="field-input"
                            />
                        </div>
                        <div class="field-group">
                            <label class="field-label"
                                >Kata Sandi Baru
                                <span class="optional">(Opsional)</span></label
                            >
                            <div class="input-password-wrap">
                                <input
                                    v-model="editUser.password"
                                    :type="
                                        showEditPassword ? 'text' : 'password'
                                    "
                                    autocomplete="new-password"
                                    class="field-input field-input--pass"
                                    placeholder="Kosongkan jika tidak ingin mengubah"
                                />
                                <button
                                    type="button"
                                    @click="
                                        showEditPassword = !showEditPassword
                                    "
                                    class="toggle-pass"
                                >
                                    <svg
                                        v-if="!showEditPassword"
                                        width="16"
                                        height="16"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                    >
                                        <path
                                            d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="3"
                                            stroke="currentColor"
                                            stroke-width="2"
                                        />
                                    </svg>
                                    <svg
                                        v-else
                                        width="16"
                                        height="16"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                    >
                                        <path
                                            d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                        <line
                                            x1="1"
                                            y1="1"
                                            x2="23"
                                            y2="23"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                        />
                                    </svg>
                                </button>
                            </div>
                            <p class="field-hint">
                                Kosongkan jika tidak ingin mengubah kata sandi
                            </p>
                        </div>
                        <div class="modal-divider"></div>
                        <div class="modal-footer">
                            <button
                                type="button"
                                @click="confirmCancelEdit"
                                class="btn-cancel"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="loading"
                                class="btn-submit btn-submit--yellow"
                            >
                                <svg
                                    v-if="loading"
                                    class="btn-spinner"
                                    width="15"
                                    height="15"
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
                                    loading
                                        ? "Menyimpan..."
                                        : "Simpan Perubahan"
                                }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- =============================================
             MODAL: Konfirmasi Batal Tambah
             ============================================= -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showCancelAddModal" class="modal-overlay">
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
                                    stroke="#64748b"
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
                                    stroke="#64748b"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <circle cx="12" cy="12" r="10" />
                                    <line x1="15" y1="9" x2="9" y2="15" />
                                    <line x1="9" y1="9" x2="15" y2="15" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Yakin dibatalkan?</h2>
                        <p class="confirm-text">
                            Data yang sudah diisi akan hilang.
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="keepAddModal"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="doCloseAddModal"
                                class="btn-confirm-yes btn-confirm-yes--red"
                            >
                                Ya
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- =============================================
             MODAL: Konfirmasi Batal Edit
             ============================================= -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showCancelEditModal" class="modal-overlay">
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
                                    stroke="#64748b"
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
                                    stroke="#64748b"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <circle cx="12" cy="12" r="10" />
                                    <line x1="15" y1="9" x2="9" y2="15" />
                                    <line x1="9" y1="9" x2="15" y2="15" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Yakin dibatalkan?</h2>
                        <p class="confirm-text">
                            Data yang sudah diisi akan hilang.
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="keepEditModal"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="doCloseEditModal"
                                class="btn-confirm-yes btn-confirm-yes--red"
                            >
                                Ya
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- =============================================
             MODAL: Konfirmasi Tambah User
             ============================================= -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div
                    v-if="showConfirmAddModal"
                    class="modal-overlay"
                    @click.self="cancelConfirmAdd"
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
                                    stroke="#1d4ed8"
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
                                    stroke="#1d4ed8"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path
                                        d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"
                                    />
                                    <circle cx="9" cy="7" r="4" />
                                    <line x1="19" y1="8" x2="19" y2="14" />
                                    <line x1="22" y1="11" x2="16" y2="11" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Tambah pengguna baru?</h2>
                        <p class="confirm-text">
                            Data <strong>{{ newUser.name }}</strong> akan
                            ditambahkan ke sistem.
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="cancelConfirmAdd"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedAddSave"
                                class="btn-confirm-yes btn-confirm-yes--blue"
                                :disabled="loading"
                            >
                                <svg
                                    v-if="loading"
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
                                {{ loading ? "Memproses..." : "Ya, Tambah!" }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- =============================================
             MODAL: Konfirmasi Simpan Perubahan
             ============================================= -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div
                    v-if="showConfirmEditModal"
                    class="modal-overlay"
                    @click.self="cancelConfirmEdit"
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
                                    stroke="#d97706"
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
                                    stroke="#d97706"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path
                                        d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                                    />
                                    <path
                                        d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                                    />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Simpan perubahan?</h2>
                        <p class="confirm-text">
                            Data <strong>{{ editUser.name }}</strong> akan
                            diperbarui.
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="cancelConfirmEdit"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedEditSave"
                                class="btn-confirm-yes btn-confirm-yes--yellow"
                            >
                                Ya, Simpan!
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- =============================================
             MODAL: Konfirmasi Hapus
             ============================================= -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div
                    v-if="showConfirmDeleteModal"
                    class="modal-overlay"
                    @click.self="cancelConfirmDelete"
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
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Hapus data pengguna?</h2>
                        <p class="confirm-text">
                            Pengguna
                            <strong>{{ confirmDeleteTarget?.name }}</strong>
                            tidak bisa dikembalikan!
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="cancelConfirmDelete"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="doDelete"
                                class="btn-confirm-yes btn-confirm-yes--red"
                                :disabled="deleteLoading"
                            >
                                <svg
                                    v-if="deleteLoading"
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
                                    deleteLoading
                                        ? "Menghapus..."
                                        : "Ya, Hapus!"
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- =============================================
             MODAL: Sukses Custom
             ============================================= -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showSuccessModal" class="modal-overlay">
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
                                    stroke="#16a34a"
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
                                    stroke="#16a34a"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Berhasil!</h2>
                        <p class="confirm-text">{{ successMessage }}</p>
                        <div class="confirm-actions confirm-actions--center">
                            <button
                                @click="closeSuccessModal"
                                class="btn-confirm-yes btn-confirm-yes--green"
                            >
                                OK
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- =============================================
             MODAL: Gagal Custom
             ============================================= -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showErrorModal" class="modal-overlay">
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <!-- Lingkaran animasi merah — identik dengan sukses -->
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
                            <!-- Icon X dengan animasi popIn — identik dengan sukses -->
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
                                    <line x1="18" y1="6" x2="6" y2="18" />
                                    <line x1="6" y1="6" x2="18" y2="18" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Gagal!</h2>
                        <p class="confirm-text">{{ errorMessage }}</p>
                        <div class="confirm-actions confirm-actions--center">
                            <button
                                @click="closeErrorModal"
                                class="btn-confirm-yes btn-confirm-yes--red-center"
                            >
                                OK
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
/* ===== Dasar ===== */
.page-wrap {
    padding: 32px;
    font-family: "Inter", "Segoe UI", sans-serif;
    color: #1e293b;
}

/* ===== Kepala Halaman ===== */
.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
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

/* ===== Toolbar ===== */
.toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}
.search-wrap {
    position: relative;
    flex: 1;
    max-width: 420px;
}
.search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}
.search-input {
    width: 100%;
    padding: 10px 14px 10px 38px;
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

/* ===== Tombol Tambah ===== */
.btn-add {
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
    white-space: nowrap;
    box-shadow: 0 2px 8px rgba(29, 78, 216, 0.2);
}
.btn-add:hover {
    background: #1e40af;
    box-shadow: 0 4px 14px rgba(29, 78, 216, 0.3);
}

/* ===== Memuat Data ===== */
.loading-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 80px 0;
    color: #64748b;
    gap: 14px;
}
.spinner {
    width: 38px;
    height: 38px;
    border: 3px solid #e2e8f0;
    border-top-color: #1d4ed8;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

/* ===== Kartu Tabel ===== */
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
.cell-no {
    color: #94a3b8;
    font-weight: 600;
    font-size: 13px;
}
.cell-text {
    color: #475569;
}
.user-cell {
    display: flex;
    align-items: center;
    gap: 11px;
}
.avatar {
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: white;
    font-weight: 700;
    font-size: 14px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.user-info {
    display: flex;
    flex-direction: column;
    gap: 1px;
}
.user-name {
    font-weight: 600;
    color: #0f172a;
    font-size: 13.5px;
}
.user-role {
    font-size: 11.5px;
    color: #94a3b8;
}
.password-cell {
    display: flex;
    align-items: center;
    gap: 8px;
}
.password-text {
    font-family: monospace;
    font-size: 14px;
    color: #475569;
    letter-spacing: 0.05em;
}
.eye-btn {
    background: transparent;
    border: none;
    cursor: pointer;
    color: #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4px;
    transition: color 0.2s ease;
}
.eye-btn:hover {
    color: #3b82f6;
}
.action-cell {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.action-buttons {
    display: flex;
    gap: 6px;
}
.btn-edit {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 5px 10px;
    background: #fef9c3;
    color: #854d0e;
    border: 1px solid #fde68a;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.btn-edit:hover {
    background: #fde047;
    border-color: #facc15;
}
.btn-delete {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 5px 10px;
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.btn-delete:hover {
    background: #fee2e2;
    border-color: #fca5a5;
}
.meta-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.meta-label {
    font-size: 11.5px;
    color: #64748b;
}
.meta-label strong {
    color: #374151;
    font-weight: 600;
}
.meta-date {
    font-size: 11px;
    color: #94a3b8;
}
.empty-state {
    padding: 60px 20px;
    text-align: center;
    color: #94a3b8;
    font-size: 14px;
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

/* ===== Modal Dasar ===== */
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
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 480px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
    overflow: hidden;
    animation: modalIn 0.2s ease;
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
.modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    padding: 24px 24px 0;
    gap: 12px;
}
.modal-header-left {
    display: flex;
    align-items: center;
    gap: 13px;
}
.modal-icon {
    width: 42px;
    height: 42px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.modal-icon--blue {
    background: #dbeafe;
    color: #1d4ed8;
}
.modal-icon--yellow {
    background: #fef9c3;
    color: #92400e;
}
.modal-title {
    font-size: 17px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.modal-subtitle {
    font-size: 12.5px;
    color: #64748b;
    margin: 2px 0 0;
}
.modal-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 20px 0 0;
}
.modal-body {
    padding: 20px 24px 0;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.field-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.field-label {
    font-size: 13px;
    font-weight: 600;
    color: #374151;
}
.required {
    color: #ef4444;
}
.optional {
    font-weight: 400;
    color: #94a3b8;
    font-size: 12px;
}
.field-input {
    width: 100%;
    padding: 10px 13px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    font-size: 13.5px;
    color: #1e293b;
    outline: none;
    background: white;
    transition:
        border-color 0.2s,
        box-shadow 0.2s;
    box-sizing: border-box;
}
.field-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}
.field-input--pass {
    padding-right: 42px;
}
.input-password-wrap {
    position: relative;
}
.toggle-pass {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    color: #94a3b8;
    display: flex;
    align-items: center;
    transition: color 0.15s;
    padding: 2px;
}
.toggle-pass:hover {
    color: #475569;
}
.field-hint {
    font-size: 11.5px;
    color: #94a3b8;
    margin: 3px 0 0;
}
.modal-footer {
    display: flex;
    gap: 10px;
    padding: 20px 24px 24px;
    justify-content: flex-end;
}
.btn-cancel {
    padding: 10px 20px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: white;
    color: #475569;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.btn-cancel:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}
.btn-submit {
    padding: 10px 22px;
    background: #1d4ed8;
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 7px;
    transition: background 0.2s;
}
.btn-submit:hover:not(:disabled) {
    background: #1e40af;
}
.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.btn-submit--yellow {
    background: #d97706;
}
.btn-submit--yellow:hover:not(:disabled) {
    background: #b45309;
}
.btn-spinner {
    animation: spin 0.8s linear infinite;
}

/* ===== Modal Konfirmasi ===== */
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
.confirm-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    animation: fadeUp 0.3s ease forwards 0.55s;
    opacity: 0;
    transform: translateY(8px);
}
.confirm-actions--center {
    justify-content: center;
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
.btn-confirm-yes--yellow {
    background: #d97706;
}
.btn-confirm-yes--yellow:hover {
    background: #b45309;
}
.btn-confirm-yes--red {
    background: #ef4444;
}
.btn-confirm-yes--red:hover:not(:disabled) {
    background: #dc2626;
}
.btn-confirm-yes--green {
    background: #16a34a;
    min-width: 100px;
    max-width: 140px;
    flex: none;
    padding: 11px 32px;
}
.btn-confirm-yes--green:hover {
    background: #15803d;
}
/* Tombol OK merah untuk modal gagal — ukuran sama dengan tombol OK hijau */
.btn-confirm-yes--red-center {
    background: #ef4444;
    min-width: 100px;
    max-width: 140px;
    flex: none;
    padding: 11px 32px;
}
.btn-confirm-yes--red-center:hover {
    background: #dc2626;
}
.btn-confirm-yes:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* ===== Transisi ===== */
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
