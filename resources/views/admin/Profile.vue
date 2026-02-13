<script setup>
import { onMounted, ref, computed } from 'vue'
import { useProfileStore } from '@/stores/profile'
import { useAuthStore } from '@/stores/auth'
import { storeToRefs } from 'pinia'
import feather from 'feather-icons'
import { useRouter } from 'vue-router'
import Swal from 'sweetalert2'

const profileStore = useProfileStore()
const authStore = useAuthStore()
const router = useRouter()
const { profile, loading, error, success } = storeToRefs(profileStore)
const { fetchProfile, updateProfile } = profileStore

const showEditModal = ref(false)
const showChangePasswordModal = ref(false)

// Fitur Show/Hide Password
const showPassword = ref(false)
const showPasswordConfirm = ref(false)
const showRealPassword = ref(false)

const editForm = ref({
    name: '',
    email: '',
    phone_number: '',
    avatar: null,
})

const passwordForm = ref({
    password: '',
    password_confirmation: '',
})

const avatarPreview = ref(null)
const removeAvatar = ref(false)

// Computed untuk cek apakah user punya avatar asli (bukan default/inisial)
const hasRealAvatar = computed(() => {
    return profile.value?.avatar_url && !profile.value.avatar_url.includes('ui-avatars.com')
})

const currentAvatar = computed(() => {
    // Jika avatar dihapus, tampilkan inisial
    if (removeAvatar.value) {
        return 'https://ui-avatars.com/api/?name=' + encodeURIComponent(profile.value?.name || 'User') + '&background=3B82F6&color=fff'
    }
    // Jika ada preview dari file yang baru dipilih, tampilkan itu dulu
    if (avatarPreview.value) return avatarPreview.value
    return profile.value?.avatar_url || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(profile.value?.name || 'User') + '&background=3B82F6&color=fff'
})

const openEditModal = () => {
    editForm.value = {
        name: profile.value.name,
        email: profile.value.email,
        phone_number: profile.value.phone_number,
        avatar: null
    }
    avatarPreview.value = null
    removeAvatar.value = false
    showEditModal.value = true
    setTimeout(() => feather.replace(), 0)
}

const closeEditModal = () => {
    showEditModal.value = false
    avatarPreview.value = null
    removeAvatar.value = false
    profileStore.clearMessages()
}

const openChangePasswordModal = () => {
    passwordForm.value = {
        password: '',
        password_confirmation: '',
    }
    showChangePasswordModal.value = true
    showPassword.value = false
    showPasswordConfirm.value = false
    setTimeout(() => feather.replace(), 0)
}

const closeChangePasswordModal = () => {
    showChangePasswordModal.value = false
    profileStore.clearMessages()
}

const handleAvatarChange = (event) => {
    const file = event.target.files[0]
    if (file) {
        editForm.value.avatar = file
        removeAvatar.value = false
        const reader = new FileReader()
        reader.onload = (e) => {
            avatarPreview.value = e.target.result
        }
        reader.readAsDataURL(file)
    }
}

const handleRemoveAvatar = () => {
    editForm.value.avatar = null
    avatarPreview.value = null
    removeAvatar.value = true
    setTimeout(() => feather.replace(), 0)
}

const handleUpdateProfile = async () => {
    const result = await Swal.fire({
        title: 'Konfirmasi',
        text: "Apakah Anda yakin ingin menyimpan perubahan profil?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3B82F6',
        cancelButtonColor: '#6B7280',
        confirmButtonText: 'Ya, Simpan!',
        cancelButtonText: 'Batal'
    })

    if (result.isConfirmed) {
        try {
            const payload = {
                name: editForm.value.name,
                email: editForm.value.email,
                phone_number: editForm.value.phone_number,
                avatar: editForm.value.avatar
            }

            // Hanya tambahkan remove_avatar jika benar-benar ingin hapus
            if (removeAvatar.value) {
                payload.remove_avatar = '1'
            }

            await updateProfile(payload)

            await Swal.fire({
                title: 'Berhasil!',
                text: 'Profil dan Avatar Anda telah diperbarui.',
                icon: 'success',
                confirmButtonColor: '#3B82F6',
            })

            closeEditModal()
            await fetchProfile() // Refresh data terbaru agar muncul di biodata
            feather.replace()
        } catch (err) {
            Swal.fire({
                title: 'Gagal!',
                text: 'Terjadi kesalahan saat memperbarui profil. Pastikan format file benar.',
                icon: 'error',
                confirmButtonColor: '#EF4444',
            })
            console.error('Update failed:', err)
        }
    }
}

const handleChangePassword = async () => {
    const result = await Swal.fire({
        title: 'Ubah Password?',
        text: "Pastikan Anda mengingat password baru Anda.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3B82F6',
        confirmButtonText: 'Ya, Ubah!',
        cancelButtonText: 'Batal'
    })

    if (result.isConfirmed) {
        try {
            const payload = {
                name: profile.value.name,
                email: profile.value.email,
                phone_number: profile.value.phone_number,
                password: passwordForm.value.password,
                password_confirmation: passwordForm.value.password_confirmation
            }
            await updateProfile(payload)

            await Swal.fire({
                title: 'Sukses!',
                text: 'Password berhasil diperbarui.',
                icon: 'success',
                confirmButtonColor: '#3B82F6',
            })

            showChangePasswordModal.value = false
            await fetchProfile() // Refresh untuk mendapatkan password_asli terbaru
        } catch (e) {
            Swal.fire({
                title: 'Kesalahan!',
                text: 'Konfirmasi password tidak cocok atau data tidak valid.',
                icon: 'error',
                confirmButtonColor: '#EF4444',
            })
        }
    }
}

const goBack = () => {
    const isAdmin = authStore.user?.role === 'admin'
    router.push({ name: isAdmin ? 'admin.dashboard' : 'app.dashboard' })
}

onMounted(async () => {
    await fetchProfile()
    feather.replace()
})
</script>

<template>
    <div class="max-w-4xl mx-auto p-4">
        <button
            @click="goBack"
            class="mb-6 flex items-center text-gray-600 hover:text-blue-600 transition-colors font-medium"
        >
            <i data-feather="arrow-left" class="w-4 h-4 mr-2"></i>
            Kembali ke Dashboard
        </button>

        <div
            class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden"
        >
            <div class="h-32 bg-gradient-to-r from-blue-500 to-blue-600"></div>
            <div class="px-8 pb-8">
                <div
                    class="flex flex-col sm:flex-row items-center sm:items-end -mt-16 sm:-mt-12"
                >
                    <div class="relative">
                        <img
                            :src="currentAvatar"
                            :alt="profile?.name"
                            class="w-32 h-32 rounded-full border-4 border-white shadow-lg object-cover"
                        />
                    </div>
                    <div
                        class="mt-4 sm:mt-0 sm:ml-6 text-center sm:text-left flex-1"
                    >
                        <h1 class="text-2xl font-bold text-gray-900">
                            {{ profile?.name }}
                        </h1>
                        <p class="text-gray-600">{{ profile?.email }}</p>
                        <div class="mt-2">
                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                                :class="
                                    profile?.role === 'admin'
                                        ? 'bg-purple-100 text-purple-800'
                                        : 'bg-blue-100 text-blue-800'
                                "
                            >
                                {{
                                    profile?.role === "admin"
                                        ? "Administrator"
                                        : "User"
                                }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-4 sm:mt-0 flex gap-2">
                        <button
                            @click="openEditModal"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                        >
                            Edit Profile
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="mt-6 bg-white rounded-xl shadow-sm border border-gray-100 p-6"
        >
            <h2 class="text-lg font-semibold text-gray-900 mb-6">
                Informasi Personal
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1"
                        >Nama Lengkap</label
                    >
                    <p class="text-gray-900 font-medium">{{ profile?.name }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1"
                        >Email</label
                    >
                    <p class="text-gray-900 font-medium">
                        {{ profile?.email }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1"
                        >Nomor Telepon</label
                    >
                    <p class="text-gray-900 font-medium">
                        {{ profile?.phone_number }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1"
                        >Password Asli</label
                    >
                    <div class="flex items-center space-x-2">
                        <p class="text-gray-900 font-medium">
                            {{
                                showRealPassword
                                    ? profile?.password_asli || "Data Kosong"
                                    : "••••••••"
                            }}
                        </p>
                        <button
                            @click="
                                showRealPassword = !showRealPassword;
                                setTimeout(() => feather.replace(), 0);
                            "
                            class="text-gray-400 hover:text-blue-600"
                        >
                            <i
                                :data-feather="
                                    !showRealPassword ? 'eye' : 'eye-off'
                                "
                                class="w-4 h-4"
                            ></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-6 border-t border-gray-100">
                <button
                    @click="openChangePasswordModal"
                    class="text-blue-600 hover:text-blue-700 font-medium flex items-center"
                >
                    <i data-feather="lock" class="w-4 h-4 mr-2"></i>
                    Ubah Password
                </button>
            </div>
        </div>

        <div
            v-if="showEditModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
        >
            <div class="bg-white rounded-xl p-6 max-w-md w-full shadow-xl">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-gray-900">
                        Edit Profile
                    </h3>
                    <button
                        @click="closeEditModal"
                        class="text-gray-400 hover:text-gray-600"
                    >
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form @submit.prevent="handleUpdateProfile" class="space-y-4">
                    <div class="flex flex-col items-center mb-4">
                        <div class="relative group">
                            <img
                                :src="currentAvatar"
                                class="w-24 h-24 rounded-full border-2 border-gray-200 object-cover"
                            />
                            <label
                                for="modal-avatar"
                                class="absolute inset-0 flex items-center justify-center bg-black/40 rounded-full opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer"
                            >
                                <i
                                    data-feather="camera"
                                    class="w-6 h-6 text-white"
                                ></i>
                            </label>
                            <button
                                v-if="
                                    (avatarPreview ||
                                        (profile?.avatar_url &&
                                            profile.avatar_url !== '')) &&
                                    !removeAvatar
                                "
                                type="button"
                                @click="handleRemoveAvatar"
                                class="absolute -top-1 -right-1 w-6 h-6 bg-gray-700 hover:bg-gray-800 text-white rounded-full flex items-center justify-center shadow-lg transition-all hover:scale-110"
                            >
                                <i data-feather="x" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <input
                            type="file"
                            id="modal-avatar"
                            class="hidden"
                            accept="image/*"
                            @change="handleAvatarChange"
                        />
                        <p class="text-xs text-gray-500 mt-2">
                            Klik gambar untuk ubah avatar
                        </p>
                    </div>
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Nama Lengkap</label
                        >
                        <input
                            v-model="editForm.name"
                            type="text"
                            required
                            class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Email</label
                        >
                        <input
                            v-model="editForm.email"
                            type="email"
                            required
                            class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Nomor Telepon</label
                        >
                        <input
                            v-model="editForm.phone_number"
                            type="tel"
                            required
                            class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                        />
                    </div>
                    <div class="flex gap-3 mt-8">
                        <button
                            type="submit"
                            :disabled="loading"
                            class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium"
                        >
                            {{ loading ? "Menyimpan..." : "Simpan Perubahan" }}
                        </button>
                        <button
                            type="button"
                            @click="closeEditModal"
                            class="flex-1 bg-gray-100 text-gray-700 py-2 rounded-lg font-medium"
                        >
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div
            v-if="showChangePasswordModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
        >
            <div class="bg-white rounded-xl p-6 max-w-md w-full shadow-xl">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-gray-900">
                        Ubah Password
                    </h3>
                    <button
                        @click="closeChangePasswordModal"
                        class="text-gray-400 hover:text-gray-600"
                    >
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form @submit.prevent="handleChangePassword" class="space-y-4">
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Password Baru</label
                        >
                        <div class="relative">
                            <input
                                :type="showPassword ? 'text' : 'password'"
                                v-model="passwordForm.password"
                                required
                                minlength="6"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                            />
                            <button
                                type="button"
                                @click="
                                    showPassword = !showPassword;
                                    setTimeout(() => feather.replace(), 0);
                                "
                                class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-600"
                            >
                                <i
                                    :data-feather="
                                        !showPassword ? 'eye' : 'eye-off'
                                    "
                                    class="w-5 h-5"
                                ></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Konfirmasi Password</label
                        >
                        <div class="relative">
                            <input
                                :type="
                                    showPasswordConfirm ? 'text' : 'password'
                                "
                                v-model="passwordForm.password_confirmation"
                                required
                                minlength="6"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                            />
                            <button
                                type="button"
                                @click="
                                    showPasswordConfirm = !showPasswordConfirm;
                                    setTimeout(() => feather.replace(), 0);
                                "
                                class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-600"
                            >
                                <i
                                    :data-feather="
                                        !showPasswordConfirm ? 'eye' : 'eye-off'
                                    "
                                    class="w-5 h-5"
                                ></i>
                            </button>
                        </div>
                    </div>
                    <div class="flex gap-3 mt-8">
                        <button
                            type="submit"
                            :disabled="loading"
                            class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium"
                        >
                            Update Password
                        </button>
                        <button
                            type="button"
                            @click="closeChangePasswordModal"
                            class="flex-1 bg-gray-100 text-gray-700 py-2 rounded-lg font-medium"
                        >
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
