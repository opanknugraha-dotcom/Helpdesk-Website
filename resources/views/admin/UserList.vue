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

// Computed untuk filter dan pagination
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
    newUser.value = {
        name: "",
        email: "",
        phone_number: "",
        password: "",
    };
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

const openDeleteModal = (user) => {
    selectedUser.value = user;
    showDeleteModal.value = true;
};

const handleAddUser = async () => {
    try {
        await userStore.createUser(newUser.value);
        showAddModal.value = false;
        await fetchUsers();
        Swal.fire({
            icon: "success",
            title: "Berhasil!",
            text: "User berhasil ditambahkan",
            timer: 1500,
            showConfirmButton: false,
        });
    } catch (err) {
        // Error handled by store
    }
};

const handleEditUser = async () => {
    try {
        await userStore.updateUser(editUser.value.id, editUser.value);
        showEditModal.value = false;
        await fetchUsers();
        Swal.fire({
            icon: "success",
            title: "Berhasil!",
            text: "User berhasil diupdate",
            timer: 1500,
            showConfirmButton: false,
        });
    } catch (err) {
        // Error handled by store
    }
};

const handleDeleteUser = async () => {
    try {
        await deleteUser(selectedUser.value.id);
        showDeleteModal.value = false;
        await fetchUsers();
        Swal.fire({
            icon: "success",
            title: "Berhasil!",
            text: "User berhasil dihapus",
            timer: 1500,
            showConfirmButton: false,
        });
    } catch (err) {
        Swal.fire({
            icon: "error",
            title: "Gagal!",
            text: "Gagal menghapus user",
        });
    }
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

// Watchers
watch(searchQuery, () => {
    currentPage.value = 1;
    handleSearch();
});

watch(perPage, () => {
    currentPage.value = 1;
});
</script>

<template>
    <div class="p-8">
        <!-- Header -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold text-gray-800">Manajemen Users</h2>
            <p class="text-gray-600 mt-2">Kelola data pengguna sistem</p>
        </div>

        <!-- Search and Add Button -->
        <div class="mb-6 flex justify-between items-center gap-4">
            <div class="relative flex-1 max-w-md">
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari nama, email, atau no telepon..."
                    class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                />
                <div
                    class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none"
                >
                    <i data-feather="search" class="w-4 h-4 text-gray-400"></i>
                </div>
            </div>

            <button
                @click="openAddModal"
                class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 flex items-center gap-2"
            >
                <i data-feather="plus" class="w-4 h-4"></i>
                Tambah User
            </button>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="text-center py-12">
            <div
                class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"
            ></div>
            <p class="mt-4 text-gray-600">Memuat data...</p>
        </div>

        <!-- Data Table -->
        <div v-else class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                No
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                Username
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                Email
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                No Telepon
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                Password
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                            >
                                Action
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr
                            v-for="(user, index) in paginatedUsers"
                            :key="user.id"
                            class="hover:bg-gray-50"
                        >
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                            >
                                {{ (currentPage - 1) * perPage + index + 1 }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div
                                        class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-full flex items-center justify-center"
                                    >
                                        <span
                                            class="text-blue-600 font-semibold"
                                            >{{
                                                user.name
                                                    .charAt(0)
                                                    .toUpperCase()
                                            }}</span
                                        >
                                    </div>
                                    <div class="ml-4">
                                        <div
                                            class="text-sm font-medium text-gray-900"
                                        >
                                            {{ user.name }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ user.role }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"
                            >
                                {{ user.email }}
                            </td>
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"
                            >
                                {{ user.phone_number }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-sm text-gray-600 font-mono"
                                    >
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
                                        class="text-gray-400 hover:text-gray-600 focus:outline-none"
                                        :title="
                                            visiblePasswords[user.id]
                                                ? 'Sembunyikan password'
                                                : 'Tampilkan password'
                                        "
                                    >
                                        <i
                                            :data-feather="
                                                visiblePasswords[user.id]
                                                    ? 'eye-off'
                                                    : 'eye'
                                            "
                                            class="w-4 h-4"
                                        ></i>
                                    </button>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <div class="flex flex-col gap-2">
                                    <div class="flex gap-2">
                                        <button
                                            @click="openEditModal(user)"
                                            class="px-3 py-1 bg-yellow-500 text-white rounded hover:bg-yellow-600 focus:outline-none text-xs flex items-center gap-1"
                                        >
                                            <i
                                                data-feather="edit-2"
                                                class="w-3 h-3"
                                            ></i>
                                            Edit
                                        </button>
                                        <button
                                            @click="openDeleteModal(user)"
                                            class="px-3 py-1 bg-red-500 text-white rounded hover:bg-red-600 focus:outline-none text-xs flex items-center gap-1"
                                        >
                                            <i
                                                data-feather="trash-2"
                                                class="w-3 h-3"
                                            ></i>
                                            Hapus
                                        </button>
                                    </div>
                                    <div
                                        class="text-xs text-gray-500 text-center"
                                    >
                                        Created by
                                        <span class="font-medium">
                                            {{
                                                user.created_by?.name ||
                                                "System"
                                            }}
                                        </span>
                                        <br />
                                        at {{ formatDate(user.created_at) }}
                                    </div>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="paginatedUsers.length === 0">
                            <td
                                colspan="6"
                                class="px-6 py-12 text-center text-gray-500"
                            >
                                <i
                                    data-feather="inbox"
                                    class="w-12 h-12 mx-auto mb-4 text-gray-300"
                                ></i>
                                <p>Tidak ada data user</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination & Per Page -->
            <div
                v-if="filteredUsers.length > 0"
                class="p-4 border-t border-gray-200 flex flex-col sm:flex-row justify-between items-center gap-4"
            >
                <div class="flex items-center gap-2 text-sm text-gray-600">
                    <span>Tampilkan</span>
                    <select
                        v-model="perPage"
                        class="px-2 py-1 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500"
                    >
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                    <span>data</span>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        @click="currentPage--"
                        :disabled="currentPage === 1"
                        class="px-3 py-1 rounded border border-gray-300 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <i data-feather="chevron-left" class="w-4 h-4"></i>
                    </button>

                    <span class="text-sm text-gray-600">
                        Halaman {{ currentPage }} dari {{ totalPages || 1 }}
                    </span>

                    <button
                        @click="currentPage++"
                        :disabled="
                            currentPage === totalPages || totalPages === 0
                        "
                        class="px-3 py-1 rounded border border-gray-300 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <i data-feather="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Add User Modal -->
        <div
            v-if="showAddModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        >
            <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-gray-800">
                        Tambah User Baru
                    </h3>
                    <button
                        @click="showAddModal = false"
                        class="text-gray-400 hover:text-gray-600"
                    >
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <form
                    @submit.prevent="handleAddUser"
                    class="space-y-4"
                    autocomplete="off"
                >
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Username</label
                        >
                        <input
                            v-model="newUser.name"
                            type="text"
                            required
                            autocomplete="off"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            placeholder="Masukkan nama user"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Email</label
                        >
                        <input
                            v-model="newUser.email"
                            type="email"
                            required
                            autocomplete="off"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            placeholder="Masukkan email"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >No Telepon</label
                        >
                        <input
                            v-model="newUser.phone_number"
                            type="tel"
                            required
                            autocomplete="off"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            placeholder="Masukkan nomor telepon"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Password</label
                        >
                        <div class="relative">
                            <input
                                v-model="newUser.password"
                                :type="showNewPassword ? 'text' : 'password'"
                                required
                                autocomplete="new-password"
                                class="w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                placeholder="Masukkan password"
                            />
                            <button
                                type="button"
                                @click="showNewPassword = !showNewPassword"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                            >
                                <i
                                    :data-feather="
                                        showNewPassword ? 'eye-off' : 'eye'
                                    "
                                    class="w-4 h-4"
                                ></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="flex-1 px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 focus:outline-none"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 focus:outline-none disabled:opacity-50"
                        >
                            {{ loading ? "Menyimpan..." : "Simpan" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit User Modal -->
        <div
            v-if="showEditModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        >
            <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-gray-800">Edit User</h3>
                    <button
                        @click="showEditModal = false"
                        class="text-gray-400 hover:text-gray-600"
                    >
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <form
                    @submit.prevent="handleEditUser"
                    class="space-y-4"
                    autocomplete="off"
                >
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Username</label
                        >
                        <input
                            v-model="editUser.name"
                            type="text"
                            required
                            autocomplete="off"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Email</label
                        >
                        <input
                            v-model="editUser.email"
                            type="email"
                            required
                            autocomplete="off"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >No Telepon</label
                        >
                        <input
                            v-model="editUser.phone_number"
                            type="tel"
                            required
                            autocomplete="off"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Password Baru (Opsional)</label
                        >
                        <div class="relative">
                            <input
                                v-model="editUser.password"
                                :type="showEditPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                class="w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                placeholder="Kosongkan jika tidak ingin mengubah"
                            />
                            <button
                                type="button"
                                @click="showEditPassword = !showEditPassword"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                            >
                                <i
                                    :data-feather="
                                        showEditPassword ? 'eye-off' : 'eye'
                                    "
                                    class="w-4 h-4"
                                ></i>
                            </button>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            Kosongkan jika tidak ingin mengubah password
                        </p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button
                            type="button"
                            @click="showEditModal = false"
                            class="flex-1 px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 focus:outline-none"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 focus:outline-none disabled:opacity-50"
                        >
                            {{ loading ? "Menyimpan..." : "Update" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div
            v-if="showDeleteModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        >
            <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
                <div class="flex items-center justify-center mb-4">
                    <div
                        class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center"
                    >
                        <i
                            data-feather="alert-triangle"
                            class="w-8 h-8 text-red-600"
                        ></i>
                    </div>
                </div>
                <h3 class="text-xl font-bold text-gray-800 text-center mb-2">
                    Hapus User
                </h3>
                <p class="text-gray-600 text-center mb-6">
                    Apakah Anda yakin ingin menghapus user
                    <strong>{{ selectedUser?.name }}</strong
                    >? <br />Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="flex gap-3">
                    <button
                        type="button"
                        @click="showDeleteModal = false"
                        class="flex-1 px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 focus:outline-none"
                    >
                        Batal
                    </button>
                    <button
                        @click="handleDeleteUser"
                        :disabled="loading"
                        class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 focus:outline-none disabled:opacity-50"
                    >
                        {{ loading ? "Menghapus..." : "Hapus" }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
</style>
