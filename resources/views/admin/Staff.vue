<script>
import axios from "@/plugins/axios";
import Swal from "sweetalert2";

export default {
    data() {
        return {
            staffList: [],
            search: "",
            showModal: false,
            isEdit: false,
            selectedFile: null,
            imagePreview: null,
            loading: false,
            form: {
                id: null,
                name: "",
                email: "",
                phone_number: "",
                password: "",
                avatar: null,
                role: "admin",
            },
            // Pagination
            currentPage: 1,
            perPage: 10,
        };
    },
    computed: {
        filteredList() {
            if (!this.search) return this.staffList;
            const searchLower = this.search.toLowerCase();
            return this.staffList.filter(
                (staff) =>
                    staff.name?.toLowerCase().includes(searchLower) ||
                    staff.email?.toLowerCase().includes(searchLower) ||
                    staff.phone_number?.toLowerCase().includes(searchLower),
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
            this.getStaffData();
        },
        perPage() {
            this.currentPage = 1;
        },
    },
    mounted() {
        this.getStaffData();
    },
    methods: {
        async getStaffData() {
            try {
                const response = await axios.get("/staff", {
                    params: { search: this.search },
                });
                this.staffList = Array.isArray(response.data)
                    ? response.data
                    : response.data.data || [];
            } catch (error) {
                console.error("Error fetching data:", error);
                this.staffList = [];
            }
        },
        handleFileUpload(event) {
            const file = event.target.files[0];
            if (file) {
                this.selectedFile = file;
                this.imagePreview = URL.createObjectURL(file);
            }
        },
        openModal(staff = null) {
            this.showModal = true;
            this.selectedFile = null;
            this.imagePreview = null;

            if (staff) {
                this.isEdit = true;
                this.form = {
                    id: staff.id,
                    name: staff.name,
                    email: staff.email,
                    phone_number: staff.phone_number || "",
                    avatar: staff.avatar,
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
                    avatar: null,
                    role: "admin",
                };
            }
        },
        closeModal() {
            this.showModal = false;
        },
        async saveStaff() {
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

                if (this.selectedFile) data.append("avatar", this.selectedFile);

                const config = {
                    headers: { "Content-Type": "multipart/form-data" },
                };

                if (this.isEdit) {
                    await axios.post(`/staff/${this.form.id}`, data, config);
                } else {
                    await axios.post("/staff", data, config);
                }

                Swal.fire({
                    icon: "success",
                    title: "Berhasil!",
                    text: "Data telah disimpan.",
                    timer: 1500,
                    showConfirmButton: false,
                });

                this.closeModal();
                this.getStaffData();
            } catch (error) {
                const errorMsg =
                    error.response?.data?.message ||
                    "Terjadi kesalahan sistem.";
                Swal.fire({
                    icon: "error",
                    title: "Gagal Menyimpan",
                    text: errorMsg,
                });
            } finally {
                this.loading = false;
            }
        },
        confirmDelete(id) {
            Swal.fire({
                title: "Hapus data?",
                text: "Data tidak bisa dikembalikan!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#e74c3c",
                confirmButtonText: "Ya, Hapus!",
            }).then(async (result) => {
                if (result.isConfirmed) {
                    try {
                        await axios.delete(`/staff/${id}`);
                        this.getStaffData();
                        Swal.fire(
                            "Terhapus!",
                            "Staff berhasil dihapus.",
                            "success",
                        );
                    } catch (error) {
                        Swal.fire("Gagal!", "Gagal menghapus data.", "error");
                    }
                }
            });
        },
    },
};
</script>

<template>
    <div class="staff-container">
        <div class="header-section">
            <h2>Data Staff Admin</h2>
            <div class="header-actions">
                <div class="search-wrapper">
                    <span class="search-icon">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </span>
                    <input
                        v-model="search"
                        @input="getStaffData"
                        type="text"
                        placeholder="Cari staff..."
                        class="search-input"
                    />
                </div>

                <button @click="openModal()" class="btn btn-add">
                    + Tambah Staff
                </button>
            </div>
        </div>

        <div v-if="staffList.length > 0" class="staff-count">
            Terdeteksi {{ staffList.length }} Staff Admin
        </div>

        <div v-if="showModal" class="modal-overlay">
            <div class="modal-content">
                <h3>{{ isEdit ? "Edit Staff" : "Tambah Staff Baru" }}</h3>
                <form @submit.prevent="saveStaff">
                    <div class="form-group">
                        <label>Nama</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Nama lengkap"
                        />
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            placeholder="email@contoh.com"
                        />
                    </div>

                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input
                            v-model="form.phone_number"
                            type="text"
                            placeholder="0812..."
                        />
                    </div>

                    <div class="form-group">
                        <label>Avatar (Foto)</label>
                        <div class="preview-wrapper">
                            <img
                                :src="
                                    imagePreview ||
                                    (form.avatar
                                        ? `http://127.0.0.1:8000/storage/${form.avatar}`
                                        : 'https://ui-avatars.com/api/?name=No+Image')
                                "
                                class="preview-img-large"
                            />
                            <div class="file-input-wrapper">
                                <input
                                    type="file"
                                    @change="handleFileUpload"
                                    accept="image/*"
                                />
                                <small v-if="isEdit" class="help-text"
                                    >*Biarkan kosong jika tidak ingin ganti
                                    foto</small
                                >
                            </div>
                        </div>
                    </div>

                    <div v-if="!isEdit" class="form-group">
                        <label>Password</label>
                        <input
                            v-model="form.password"
                            type="password"
                            required
                            placeholder="Min. 6 karakter"
                        />
                    </div>

                    <div class="modal-actions">
                        <button
                            type="button"
                            @click="closeModal"
                            class="btn btn-cancel"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="btn btn-save"
                            :disabled="loading"
                        >
                            {{ loading ? "Memproses..." : "Simpan" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Table with Pagination -->
        <div class="table-container">
            <table class="staff-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Avatar</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>No. Telepon</th>
                        <th>Dibuat Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(staff, index) in paginatedData"
                        :key="staff.id || index"
                    >
                        <td>{{ staff.id }}</td>
                        <td>
                            <img
                                :src="
                                    staff.avatar
                                        ? `http://127.0.0.1:8000/storage/${staff.avatar}`
                                        : `https://ui-avatars.com/api/?name=${staff.name}&background=random`
                                "
                                class="avatar-img"
                                alt="Avatar"
                            />
                        </td>
                        <td class="text-bold">{{ staff.name }}</td>
                        <td class="text-dark">{{ staff.email }}</td>
                        <td>{{ staff.phone_number || "-" }}</td>
                        <td>
                            <span class="creator-badge">
                                {{
                                    staff.creator
                                        ? staff.creator.name
                                        : "System"
                                }}
                            </span>
                        </td>
                        <td>
                            <button
                                @click="openModal(staff)"
                                class="btn btn-edit"
                            >
                                Edit
                            </button>
                            <button
                                @click="confirmDelete(staff.id)"
                                class="btn btn-delete"
                            >
                                Hapus
                            </button>
                        </td>
                    </tr>

                    <tr v-if="staffList.length === 0">
                        <td colspan="7" class="empty-state">
                            Data tidak ditemukan di sistem.
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Pagination & Per Page -->
            <div v-if="staffList.length > 0" class="pagination-footer">
                <div class="per-page">
                    <span>Tampilkan</span>
                    <select v-model="perPage" class="per-page-select">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                    <span>data</span>
                </div>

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
        </div>
    </div>
</template>

<style scoped>
.staff-container {
    padding: 24px;
    font-family: "Inter", "Segoe UI", sans-serif;
    max-width: 1400px;
    margin: 0 auto;
    background: transparent; /* ganti ini */
}

.header-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.header-section h2 {
    font-size: 24px;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
}

.header-actions {
    display: flex;
    gap: 12px;
    align-items: center;
}

.search-wrapper {
    position: relative;
}

.search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 14px;
}

.search-input {
    padding: 10px 12px 10px 36px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    width: 260px;
    font-size: 14px;
    background: white;
    transition: all 0.2s;
}

.search-input:focus {
    border-color: #3b82f6;
    outline: none;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.staff-count {
    font-size: 12px;
    color: #64748b;
    margin-bottom: 16px;
    background: #f1f5f9;
    display: inline-block;
    padding: 6px 14px;
    border-radius: 20px;
}

.table-container {
    background: white;
    border-radius: 16px;
    box-shadow:
        0 4px 6px -2px rgba(0, 0, 0, 0.05),
        0 2px 4px -1px rgba(0, 0, 0, 0.03);
    border: 1px solid #f1f5f9;
    overflow: hidden;
}

.staff-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

.staff-table th {
    padding: 16px;
    background: #f8fafc;
    color: #475569;
    font-weight: 600;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}

.staff-table td {
    padding: 16px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    font-size: 14px;
}

.staff-table tr:hover td {
    background-color: #f8fafc;
}

.avatar-img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #f1f5f9;
}

.text-bold {
    font-weight: 600;
    color: #0f172a;
}

.text-dark {
    color: #475569;
}

.empty-state {
    text-align: center;
    padding: 48px !important;
    color: #94a3b8;
    font-style: italic;
}

.creator-badge {
    background: #eff6ff;
    color: #2563eb;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
    display: inline-block;
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
    backdrop-filter: blur(4px);
}

.modal-content {
    background: white;
    padding: 32px;
    border-radius: 20px;
    width: 520px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow:
        0 20px 25px -5px rgba(0, 0, 0, 0.1),
        0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

.modal-content h3 {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin-top: 0;
    margin-bottom: 24px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 13px;
    color: #334155;
}

.form-group input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-sizing: border-box;
    font-size: 14px;
    transition: all 0.2s;
}

.form-group input:focus {
    border-color: #3b82f6;
    outline: none;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.preview-wrapper {
    display: flex;
    align-items: center;
    gap: 16px;
    background: #f8fafc;
    padding: 16px;
    border-radius: 12px;
    border: 1px dashed #cbd5e1;
}

.preview-img-large {
    width: 80px;
    height: 80px;
    border-radius: 12px;
    object-fit: cover;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
}

.file-input-wrapper {
    flex: 1;
}

.file-input-wrapper input[type="file"] {
    padding: 8px 0;
    font-size: 13px;
}

.help-text {
    display: block;
    font-size: 11px;
    color: #f59e0b;
    margin-top: 6px;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 28px;
}

/* Button Styles */
.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.2s;
}

.btn-add {
    background: #3b82f6;
    color: white;
    box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.2);
}

.btn-add:hover {
    background: #2563eb;
    transform: translateY(-1px);
}

.btn-save {
    background: #3b82f6;
    color: white;
}

.btn-save:hover {
    background: #2563eb;
}

.btn-cancel {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
}

.btn-cancel:hover {
    background: #e2e8f0;
}

.btn-edit {
    background: #fef9c3;
    color: #854d0e;
    border: none;
    padding: 6px 14px;
    border-radius: 8px;
    margin-right: 8px;
    font-size: 13px;
    font-weight: 500;
}

.btn-edit:hover {
    background: #fde047;
}

.btn-delete {
    background: #fee2e2;
    color: #b91c1c;
    border: none;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
}

.btn-delete:hover {
    background: #fecaca;
}

/* Pagination Styles */
.pagination-footer {
    padding: 16px 20px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
    background: white;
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
</style>
