<script setup>
import { ref, onMounted, computed, watch } from "vue";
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

const handleVerify = async (userId, status) => {
    const result = await Swal.fire({
        title: status === "approved" ? "Terima user ini?" : "Tolak user ini?",
        text:
            status === "approved"
                ? "User akan dapat login ke sistem"
                : "User tidak akan dapat mengakses sistem",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: status === "approved" ? "#3B82F6" : "#EF4444",
        confirmButtonText:
            "Ya, " + (status === "approved" ? "Terima" : "Tolak"),
        cancelButtonText: "Batal",
    });

    if (result.isConfirmed) {
        try {
            await axios.post(`/verification/${userId}`, { status });

            pendingUsers.value = pendingUsers.value.filter(
                (u) => u.id !== userId,
            );
            updatePaginatedData();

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
        }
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
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">
                    Verifikasi Pendaftar Baru
                </h2>
                <p class="text-sm text-gray-600 mt-1">
                    Setujui atau tolak permintaan pembuatan akun user baru
                </p>
            </div>
            <span
                class="bg-blue-100 text-blue-700 text-xs font-bold px-3 py-1 rounded-full"
            >
                {{ pendingUsers.length }} Antrean
            </span>
        </div>

        <!-- Search Bar -->
        <div
            class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6"
        >
            <div class="relative">
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari nama, email, atau no telepon..."
                    class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                />
                <i
                    data-feather="search"
                    class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"
                ></i>
            </div>
        </div>

        <!-- Table -->
        <div
            class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden"
        >
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 text-gray-600 text-sm uppercase">
                    <tr>
                        <th class="p-4 border-b font-semibold">Nama</th>
                        <th class="p-4 border-b font-semibold">Email</th>
                        <th class="p-4 border-b font-semibold">No. Telepon</th>
                        <th class="p-4 border-b font-semibold">
                            Tanggal Daftar
                        </th>
                        <th class="p-4 border-b font-semibold text-center">
                            Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr
                        v-for="user in paginatedData"
                        :key="user.id"
                        class="hover:bg-gray-50 transition"
                    >
                        <td class="p-4 font-medium text-gray-900">
                            {{ user.name }}
                        </td>
                        <td class="p-4 text-gray-600">{{ user.email }}</td>
                        <td class="p-4 text-gray-600">
                            {{ user.phone_number }}
                        </td>
                        <td class="p-4 text-gray-500 text-sm">
                            {{ formatDate(user.created_at) }}
                        </td>
                        <td class="p-4 flex justify-center gap-3">
                            <button
                                @click="handleVerify(user.id, 'approved')"
                                class="bg-blue-600 text-white px-5 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 transition shadow-sm flex items-center gap-2"
                            >
                                <i data-feather="check" class="w-4 h-4"></i>
                                Verifikasi
                            </button>
                            <button
                                @click="handleVerify(user.id, 'rejected')"
                                class="bg-red-50 border border-red-200 text-red-600 px-5 py-2 rounded-lg text-sm font-medium hover:bg-red-100 transition flex items-center gap-2"
                            >
                                <i data-feather="x" class="w-4 h-4"></i>
                                Tolak
                            </button>
                        </td>
                    </tr>

                    <tr v-if="loading">
                        <td colspan="5" class="p-10 text-center text-gray-400">
                            Menyinkronkan data...
                        </td>
                    </tr>

                    <tr v-else-if="paginatedData.length === 0">
                        <td colspan="5" class="p-10 text-center">
                            <i
                                data-feather="inbox"
                                class="w-12 h-12 mx-auto mb-4 text-gray-300"
                            ></i>
                            <p class="text-gray-500 italic">
                                Belum ada permintaan akun baru.
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Pagination & Per Page -->
            <div
                v-if="pendingUsers.length > 0"
                class="p-4 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-4"
            >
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

                <div class="flex items-center gap-2">
                    <button
                        @click="currentPage--"
                        :disabled="currentPage === 1"
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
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
                        class="px-3 py-1 rounded border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <i data-feather="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
