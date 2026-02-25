<script>
import axios from "@/plugins/axios";

export default {
    data() {
        return {
            karyawanList: [],
            search: "",
            showModal: false,
            isEdit: false,
            loading: false,
            form: {
                id: null,
                name: "",
                email: "",
                phone_number: "",
                password: "",
                role: "admin",
            },
            currentPage: 1,
            perPage: 10,
            showDeleteModal: false,
            showEditModal: false,
            showSaveModal: false,
            showCancelModal: false,
            deleteTargetId: null,
            deleteLoading: false,
            showPasswordInput: false,
            // Modal sukses custom
            showSuccessModal: false,
            successMessage: "",
            // Modal gagal custom
            showErrorModal: false,
            errorMessage: "",
        };
    },

    computed: {
        filteredList() {
            if (!this.search) return this.karyawanList;
            const searchLower = this.search.toLowerCase();
            return this.karyawanList.filter(
                (karyawan) =>
                    karyawan.name?.toLowerCase().includes(searchLower) ||
                    karyawan.email?.toLowerCase().includes(searchLower) ||
                    karyawan.phone_number?.toLowerCase().includes(searchLower),
            );
        },

        paginatedData() {
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            return this.filteredList.slice(start, end);
        },

        totalPages() {
            return Math.ceil(this.filteredList.length / this.perPage);
        },
    },

    watch: {
        search() {
            this.currentPage = 1;
            this.getKaryawanData();
        },
        perPage() {
            this.currentPage = 1;
        },
    },

    mounted() {
        this.getKaryawanData();
    },

    methods: {
        async getKaryawanData() {
            try {
                const response = await axios.get("/staff", {
                    params: { search: this.search },
                });
                this.karyawanList = Array.isArray(response.data)
                    ? response.data
                    : response.data.data || [];
            } catch (error) {
                console.error("Error fetching data:", error);
                this.karyawanList = [];
            }
        },

        openModal(karyawan = null) {
            this.showModal = true;
            if (karyawan) {
                this.isEdit = true;
                this.form = {
                    id: karyawan.id,
                    name: karyawan.name,
                    email: karyawan.email,
                    phone_number: karyawan.phone_number || "",
                    password: "",
                    role: "admin",
                };
            } else {
                this.isEdit = false;
                this.form = {
                    id: null,
                    name: "",
                    email: "",
                    phone_number: "",
                    password: "",
                    role: "admin",
                };
            }
        },

        closeModal() {
            this.showModal = false;
        },

        // Konfirmasi Batal
        confirmCancel() {
            this.showModal = false;
            this.showCancelModal = true;
        },

        // Dipanggil saat submit form
        saveStaff() {
            if (this.isEdit) {
                this.showModal = false;
                this.showEditModal = true;
            } else {
                this.showModal = false;
                this.showSaveModal = true;
            }
        },

        cancelSave() {
            this.showSaveModal = false;
            this.showModal = true;
        },

        async proceedSave() {
            this.showSaveModal = false;
            await this.doSaveStaff();
        },

        cancelEdit() {
            this.showEditModal = false;
            this.showModal = true;
        },

        async proceedEdit() {
            this.showEditModal = false;
            await this.doSaveStaff();
        },

        async doSaveStaff() {
            this.loading = true;
            try {
                const data = new FormData();
                data.append("name", this.form.name);
                data.append("email", this.form.email);
                data.append("phone_number", this.form.phone_number || "");
                data.append("role", "admin");

                if (!this.isEdit) {
                    data.append("password", this.form.password);
                }

                const config = {
                    headers: { "Content-Type": "multipart/form-data" },
                };

                if (this.isEdit) {
                    await axios.post(`/staff/${this.form.id}`, data, config);
                } else {
                    await axios.post("/staff", data, config);
                }

                this.successMessage = "Data karyawan telah disimpan.";
                this.showSuccessModal = true;

                this.closeModal();
                this.getKaryawanData();
            } catch (error) {
                const errorMsg =
                    error.response?.data?.message ||
                    "Terjadi kesalahan sistem.";
                this.errorMessage = errorMsg;
                this.showErrorModal = true;
            } finally {
                this.loading = false;
            }
        },

        confirmDelete(id) {
            this.deleteTargetId = id;
            this.showDeleteModal = true;
        },

        cancelDelete() {
            this.showDeleteModal = false;
            this.deleteTargetId = null;
        },

        async doDelete() {
            this.deleteLoading = true;
            try {
                await axios.delete(`/staff/${this.deleteTargetId}`);
                this.showDeleteModal = false;
                this.deleteTargetId = null;
                this.getKaryawanData();

                this.successMessage = "Karyawan berhasil dihapus.";
                this.showSuccessModal = true;
            } catch (error) {
                this.showDeleteModal = false;
                this.errorMessage = "Gagal menghapus data karyawan.";
                this.showErrorModal = true;
            } finally {
                this.deleteLoading = false;
            }
        },

        closeSuccessModal() {
            this.showSuccessModal = false;
            this.successMessage = "";
        },

        closeErrorModal() {
            this.showErrorModal = false;
            this.errorMessage = "";
        },

        formatDateTime(dateString) {
            if (!dateString) return "-";
            const date = new Date(dateString);
            const day = String(date.getDate()).padStart(2, "0");
            const month = String(date.getMonth() + 1).padStart(2, "0");
            const year = date.getFullYear();
            const hours = String(date.getHours()).padStart(2, "0");
            const minutes = String(date.getMinutes()).padStart(2, "0");
            return `${day}-${month}-${year}, ${hours}:${minutes}`;
        },
    },
};
</script>

<template>
    <div class="page-wrap">
        <!-- ───── Page Header ───── -->
        <div class="page-header">
            <div class="page-header-left">
                <div class="page-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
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
                            d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
                <div>
                    <h1 class="page-title">Data Karyawan Admin</h1>
                    <p class="page-subtitle">
                        Kelola data karyawan administrator sistem
                    </p>
                </div>
            </div>
        </div>

        <!-- ───── Toolbar ───── -->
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
                    @input="getKaryawanData"
                    type="text"
                    placeholder="Cari karyawan..."
                    class="search-input"
                />
            </div>
            <button @click="openModal()" class="btn-add">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none">
                    <path
                        d="M12 5v14M5 12h14"
                        stroke="currentColor"
                        stroke-width="2.5"
                        stroke-linecap="round"
                    />
                </svg>
                Tambah Karyawan
            </button>
        </div>

        <!-- ───── Count Badge ───── -->
        <div v-if="karyawanList.length > 0" class="count-badge">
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
            Terdeteksi {{ karyawanList.length }} Karyawan Admin
        </div>

        <!-- ───── Modal: Tambah / Edit Karyawan ───── -->
        <teleport to="body">
            <div v-if="showModal" class="modal-overlay">
                <div class="modal-box">
                    <div class="modal-header">
                        <div class="modal-header-left">
                            <div
                                class="modal-icon"
                                :class="
                                    isEdit
                                        ? 'modal-icon--yellow'
                                        : 'modal-icon--blue'
                                "
                            >
                                <svg
                                    v-if="!isEdit"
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
                                </svg>
                                <svg
                                    v-else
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
                                <h3 class="modal-title">
                                    {{
                                        isEdit
                                            ? "Edit Karyawan"
                                            : "Tambah Karyawan Baru"
                                    }}
                                </h3>
                                <p class="modal-subtitle">
                                    {{
                                        isEdit
                                            ? "Perbarui informasi karyawan"
                                            : "Isi formulir untuk menambahkan karyawan baru"
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="modal-divider"></div>

                    <form @submit.prevent="saveStaff" class="modal-body">
                        <div class="field-group">
                            <label class="field-label"
                                >Nama <span class="required">*</span></label
                            >
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                placeholder="Nama lengkap"
                                class="field-input"
                            />
                        </div>

                        <div class="field-group">
                            <label class="field-label"
                                >Email <span class="required">*</span></label
                            >
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                placeholder="email@contoh.com"
                                class="field-input"
                            />
                        </div>

                        <div class="field-group">
                            <label class="field-label">No. Telepon</label>
                            <input
                                v-model="form.phone_number"
                                type="text"
                                placeholder="08xx-xxxx-xxxx"
                                class="field-input"
                            />
                        </div>

                        <div v-if="!isEdit" class="field-group">
                            <div class="field-label-row">
                                <span class="field-label-left">
                                    <span class="field-label-text"
                                        >Kata Sandi</span
                                    >
                                    <span class="required">*</span>
                                </span>
                                <span class="field-hint"
                                    >Default: Svara123#</span
                                >
                            </div>
                            <div class="password-field-wrap">
                                <input
                                    v-model="form.password"
                                    :type="
                                        showPasswordInput ? 'text' : 'password'
                                    "
                                    required
                                    placeholder="Min. 6 karakter"
                                    class="field-input password-field-input"
                                />
                                <button
                                    type="button"
                                    class="password-eye-btn"
                                    @click="
                                        showPasswordInput = !showPasswordInput
                                    "
                                >
                                    <svg
                                        v-if="!showPasswordInput"
                                        width="16"
                                        height="16"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path
                                            d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"
                                        />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <svg
                                        v-else
                                        width="16"
                                        height="16"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path
                                            d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"
                                        />
                                        <path
                                            d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"
                                        />
                                        <line x1="1" y1="1" x2="23" y2="23" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="modal-divider"></div>

                        <div class="modal-footer">
                            <button
                                type="button"
                                @click="confirmCancel"
                                class="btn-cancel"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="btn-submit"
                                :class="{ 'btn-submit--yellow': isEdit }"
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
                                {{ loading ? "Memproses..." : "Simpan" }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </teleport>

        <!-- =============================================
             Modal Konfirmasi Batal
             ============================================= -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div v-if="showCancelModal" class="modal-overlay">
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
                                @click="
                                    showCancelModal = false;
                                    showModal = true;
                                "
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="
                                    showCancelModal = false;
                                    closeModal();
                                "
                                class="btn-confirm-yes btn-confirm-yes--red"
                            >
                                Ya
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- =============================================
             Modal Konfirmasi Simpan (mode Tambah)
             ============================================= -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div
                    v-if="showSaveModal"
                    class="modal-overlay"
                    @click.self="cancelSave"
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
                        <h2 class="confirm-title">Tambah karyawan baru?</h2>
                        <p class="confirm-text">
                            Data <strong>{{ form.name }}</strong> akan
                            ditambahkan ke sistem.
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="cancelSave"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedSave"
                                class="btn-confirm-yes btn-confirm-yes--blue"
                                :disabled="loading"
                            >
                                {{ loading ? "Memproses..." : "Ya, Simpan!" }}
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- ───── Modal Konfirmasi: Edit ───── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div
                    v-if="showEditModal"
                    class="modal-overlay"
                    @click.self="cancelEdit"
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
                            Data <strong>{{ form.name }}</strong> akan
                            diperbarui.
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="cancelEdit"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedEdit"
                                class="btn-confirm-yes btn-confirm-yes--yellow"
                            >
                                Ya, Simpan!
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- ───── Modal Konfirmasi: Hapus ───── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div
                    v-if="showDeleteModal"
                    class="modal-overlay"
                    @click.self="cancelDelete"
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
                                @click="cancelDelete"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="doDelete"
                                class="btn-confirm-yes btn-confirm-yes--red"
                                :disabled="deleteLoading"
                            >
                                {{
                                    deleteLoading
                                        ? "Menghapus..."
                                        : "Ya, Hapus!"
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- ───── Modal Sukses Custom ───── -->
        <teleport to="body">
            <transition name="confirm-fade">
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
            </transition>
        </teleport>

        <!-- ───── Modal Gagal Custom ───── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div v-if="showErrorModal" class="modal-overlay">
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <!-- Lingkaran animasi merah -->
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
                            <!-- Icon X dengan animasi pop — identik dengan sukses -->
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
                                class="btn-confirm-yes btn-confirm-yes--errored"
                            >
                                OK
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- ───── Tabel Data ───── -->
        <div class="table-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 52px">No</th>
                            <th>Nama Karyawan</th>
                            <th>Email</th>
                            <th>No Telepon</th>
                            <th>Kata Sandi</th>
                            <th style="width: 180px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(karyawan, index) in paginatedData"
                            :key="karyawan.id || index"
                            class="table-row"
                        >
                            <td class="cell-no">
                                {{ (currentPage - 1) * perPage + index + 1 }}
                            </td>
                            <td>
                                <div class="staff-cell">
                                    <div class="staff-avatar-initial">
                                        {{
                                            karyawan.name
                                                ?.charAt(0)
                                                .toUpperCase()
                                        }}
                                    </div>
                                    <span class="staff-name">{{
                                        karyawan.name
                                    }}</span>
                                </div>
                            </td>
                            <td class="cell-text">{{ karyawan.email }}</td>
                            <td class="cell-text">
                                {{ karyawan.phone_number || "-" }}
                            </td>
                            <td><span class="password-dots">••••••••</span></td>
                            <td>
                                <div class="action-cell">
                                    <div class="action-buttons">
                                        <button
                                            @click="openModal(karyawan)"
                                            class="btn-edit"
                                        >
                                            Ubah
                                        </button>
                                        <button
                                            @click="confirmDelete(karyawan.id)"
                                            class="btn-delete"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                    <div class="meta-text">
                                        Dibuat oleh
                                        <strong>{{
                                            karyawan.creator
                                                ? karyawan.creator.name
                                                : "Admin Utama"
                                        }}</strong>
                                        <br />
                                        {{
                                            formatDateTime(karyawan.created_at)
                                        }}
                                    </div>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="karyawanList.length === 0">
                            <td colspan="6" class="empty-state">
                                <p>Data karyawan tidak ditemukan</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="karyawanList.length > 0" class="pagination-bar">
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
                        Sebelumnya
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
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>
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
    margin-bottom: 14px;
}
.search-wrap {
    position: relative;
    flex: 1;
    max-width: 380px;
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

/* ===== Count Badge ===== */
.count-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #475569;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    padding: 5px 12px;
    border-radius: 20px;
    margin-bottom: 16px;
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
.cell-no {
    color: #94a3b8;
    font-weight: 600;
    font-size: 13px;
}
.cell-text {
    color: #475569;
}
.staff-cell {
    display: flex;
    align-items: center;
    gap: 11px;
}
.staff-avatar-initial {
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
.staff-name {
    font-weight: 600;
    color: #0f172a;
    font-size: 13.5px;
}
.password-dots {
    font-family: monospace;
    font-size: 15px;
    color: #94a3b8;
    letter-spacing: 2px;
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
.meta-text {
    font-size: 11px;
    color: #94a3b8;
    line-height: 1.5;
}
.meta-text strong {
    color: #64748b;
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
    height: 32px;
    padding: 0 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    background: white;
    cursor: pointer;
    color: #475569;
    font-size: 13px;
    white-space: nowrap;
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

/* ===== Modal Tambah/Edit ===== */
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
    max-width: 460px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
    animation: modalIn 0.2s ease;
}
@keyframes modalIn {
    from {
        opacity: 0;
        transform: translateY(-10px) scale(0.97);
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
    padding: 22px 22px 0;
    gap: 12px;
}
.modal-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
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
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.modal-subtitle {
    font-size: 12px;
    color: #64748b;
    margin: 2px 0 0;
}
.modal-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 18px 0 0;
}
.modal-body {
    padding: 18px 22px 0;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.field-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.field-label-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.field-label-left {
    display: inline-flex;
    align-items: center;
    gap: 3px;
}
.field-label-text {
    font-size: 13px;
    font-weight: 600;
    color: #374151;
}
.field-hint {
    font-size: 11px;
    font-weight: 500;
    color: #94a3b8;
    background: #f1f5f9;
    padding: 2px 8px;
    border-radius: 20px;
}
.password-field-wrap {
    position: relative;
}
.password-field-input {
    padding-right: 42px !important;
}
.password-eye-btn {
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
    justify-content: center;
    padding: 0;
    transition: color 0.15s;
}
.password-eye-btn:hover {
    color: #475569;
}
.required {
    color: #ef4444;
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
.field-label {
    font-size: 13px;
    font-weight: 600;
    color: #374151;
}
.modal-footer {
    display: flex;
    gap: 10px;
    padding: 18px 22px 22px;
    justify-content: flex-end;
}
.btn-cancel {
    padding: 10px 18px;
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
    padding: 10px 20px;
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
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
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
.btn-confirm-yes--errored {
    background: #ef4444;
    min-width: 100px;
    max-width: 140px;
    flex: none;
    padding: 11px 32px;
}
.btn-confirm-yes--errored:hover {
    background: #dc2626;
}
.btn-confirm-yes:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* ===== Transition ===== */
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
