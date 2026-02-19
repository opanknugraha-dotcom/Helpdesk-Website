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

const hasRealAvatar = computed(() => {
    return profile.value?.avatar_url && !profile.value.avatar_url.includes('ui-avatars.com')
})

const currentAvatar = computed(() => {
    if (removeAvatar.value) {
        return 'https://ui-avatars.com/api/?name=' + encodeURIComponent(profile.value?.name || 'User') + '&background=3B82F6&color=fff'
    }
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
    passwordForm.value = { password: '', password_confirmation: '' }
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
        reader.onload = (e) => { avatarPreview.value = e.target.result }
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
            if (removeAvatar.value) payload.remove_avatar = '1'

            await updateProfile(payload)
            await Swal.fire({
                title: 'Berhasil!',
                text: 'Profil dan Avatar Anda telah diperbarui.',
                icon: 'success',
                confirmButtonColor: '#3B82F6',
            })
            closeEditModal()
            await fetchProfile()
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
            await fetchProfile()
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
    <div class="pf-page">

        <button @click="goBack" class="pf-back-btn">
            <i data-feather="arrow-left" class="pf-back-btn__icon"></i>
            Kembali ke Dashboard
        </button>

        <div class="pf-hero-card">
            <div class="pf-hero-banner">
                <div class="pf-hero-circle pf-hero-circle--1"></div>
                <div class="pf-hero-circle pf-hero-circle--2"></div>
                <div class="pf-hero-circle pf-hero-circle--3"></div>
            </div>

            <div class="pf-hero-body">
                <div class="pf-hero-identity">
                    <!-- Avatar diposisikan di tengah antara biru dan putih -->
                    <div class="pf-avatar-wrap">
                        <img :src="currentAvatar" :alt="profile?.name" class="pf-avatar" />
                        <div class="pf-avatar-ring"></div>
                    </div>
                    <div class="pf-hero-info">
                        <!-- Nama tetap putih di area biru -->
                        <h1 class="pf-hero-name">{{ profile?.name }}</h1>
                        <!-- Email & badge di area putih -->
                        <div class="pf-hero-sub">
                            <p class="pf-hero-email">{{ profile?.email }}</p>
                            <span class="pf-role-badge" :class="profile?.role === 'admin' ? 'pf-role-badge--admin' : 'pf-role-badge--user'">
                                <i :data-feather="profile?.role === 'admin' ? 'shield' : 'user'" style="width:12px;height:12px;margin-right:4px;"></i>
                                {{ profile?.role === 'admin' ? 'Administrator' : 'Pengguna' }}
                            </span>
                        </div>
                    </div>
                </div>

                <button @click="openEditModal" class="pf-edit-btn">
                    <i data-feather="edit-2" style="width:15px;height:15px;margin-right:6px;"></i>
                    Edit Profil
                </button>
            </div>
        </div>

        <div class="pf-info-grid">
            <div class="pf-card">
                <div class="pf-card__header">
                    <div class="pf-card__header-icon"><i data-feather="user"></i></div>
                    <h2 class="pf-card__title">Informasi Personal</h2>
                </div>

                <div class="pf-info-list">
                    <div class="pf-info-item">
                        <div class="pf-info-item__icon"><i data-feather="user"></i></div>
                        <div class="pf-info-item__content">
                            <span class="pf-info-item__label">Nama Lengkap</span>
                            <span class="pf-info-item__value">{{ profile?.name }}</span>
                        </div>
                    </div>
                    <div class="pf-info-item">
                        <div class="pf-info-item__icon"><i data-feather="mail"></i></div>
                        <div class="pf-info-item__content">
                            <span class="pf-info-item__label">Email</span>
                            <span class="pf-info-item__value">{{ profile?.email }}</span>
                        </div>
                    </div>
                    <div class="pf-info-item">
                        <div class="pf-info-item__icon"><i data-feather="phone"></i></div>
                        <div class="pf-info-item__content">
                            <span class="pf-info-item__label">Nomor Telepon</span>
                            <span class="pf-info-item__value">{{ profile?.phone_number || '-' }}</span>
                        </div>
                    </div>
                    <div class="pf-info-item">
                        <div class="pf-info-item__icon"><i data-feather="lock"></i></div>
                        <div class="pf-info-item__content">
                            <span class="pf-info-item__label">Password Asli</span>
                            <div class="pf-password-row">
                                <span class="pf-info-item__value">
                                    {{ showRealPassword ? (profile?.password_asli || 'Data Kosong') : '••••••••' }}
                                </span>
                                <button @click="showRealPassword = !showRealPassword; setTimeout(() => feather.replace(), 0)" class="pf-eye-btn">
                                    <i :data-feather="!showRealPassword ? 'eye' : 'eye-off'" style="width:14px;height:14px;"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pf-card__footer">
                    <button @click="openChangePasswordModal" class="pf-change-pass-btn">
                        <i data-feather="key" style="width:14px;height:14px;margin-right:6px;"></i>
                        Ubah Password
                    </button>
                </div>
            </div>

            <div class="pf-card pf-card--accent">
                <div class="pf-card__header">
                    <div class="pf-card__header-icon"><i data-feather="activity"></i></div>
                    <h2 class="pf-card__title">Informasi Akun</h2>
                </div>
                <div class="pf-account-stats">
                    <div class="pf-stat-item">
                        <div class="pf-stat-item__icon pf-stat-item__icon--blue"><i data-feather="shield"></i></div>
                        <div>
                            <div class="pf-stat-item__label">Peran</div>
                            <div class="pf-stat-item__value">{{ profile?.role === 'admin' ? 'Administrator' : 'Pengguna' }}</div>
                        </div>
                    </div>
                    <div class="pf-stat-item">
                        <div class="pf-stat-item__icon pf-stat-item__icon--green"><i data-feather="check-circle"></i></div>
                        <div>
                            <div class="pf-stat-item__label">Status Akun</div>
                            <div class="pf-stat-item__value">Aktif</div>
                        </div>
                    </div>
                    <div class="pf-stat-item">
                        <div class="pf-stat-item__icon pf-stat-item__icon--orange"><i data-feather="image"></i></div>
                        <div>
                            <div class="pf-stat-item__label">Avatar</div>
                            <div class="pf-stat-item__value">{{ hasRealAvatar ? 'Foto Pribadi' : 'Default' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL EDIT PROFIL -->
        <div v-if="showEditModal" class="pf-modal-overlay">
            <div class="pf-modal">
                <div class="pf-modal__header">
                    <div class="pf-modal__header-title">
                        <div class="pf-modal__header-icon"><i data-feather="edit-2"></i></div>
                        <h3>Edit Profil</h3>
                    </div>
                    <button @click="closeEditModal" class="pf-modal__close"><i data-feather="x"></i></button>
                </div>

                <form @submit.prevent="handleUpdateProfile" class="pf-modal__body">
                    <div class="pf-modal__avatar-section">
                        <div class="pf-modal__avatar-wrap">
                            <img :src="currentAvatar" class="pf-modal__avatar" />
                            <label for="modal-avatar" class="pf-modal__avatar-overlay">
                                <i data-feather="camera" style="width:20px;height:20px;color:white;"></i>
                            </label>
                            <button
                                v-if="(avatarPreview || (profile?.avatar_url && profile.avatar_url !== '')) && !removeAvatar"
                                type="button"
                                @click="handleRemoveAvatar"
                                class="pf-modal__avatar-remove"
                            >
                                <i data-feather="x" style="width:10px;height:10px;"></i>
                            </button>
                        </div>
                        <input type="file" id="modal-avatar" class="hidden" accept="image/*" @change="handleAvatarChange" />
                        <p class="pf-modal__avatar-hint">Klik gambar untuk ubah foto</p>
                    </div>

                    <div class="pf-form-group">
                        <label class="pf-form-label">Nama Lengkap</label>
                        <div class="pf-input-wrap">
                            <i data-feather="user" class="pf-input-icon"></i>
                            <input v-model="editForm.name" type="text" required class="pf-input" placeholder="Nama lengkap" />
                        </div>
                    </div>
                    <div class="pf-form-group">
                        <label class="pf-form-label">Email</label>
                        <div class="pf-input-wrap">
                            <i data-feather="mail" class="pf-input-icon"></i>
                            <input v-model="editForm.email" type="email" required class="pf-input" placeholder="Email" />
                        </div>
                    </div>
                    <div class="pf-form-group">
                        <label class="pf-form-label">Nomor Telepon</label>
                        <div class="pf-input-wrap">
                            <i data-feather="phone" class="pf-input-icon"></i>
                            <input v-model="editForm.phone_number" type="tel" required class="pf-input" placeholder="Nomor telepon" />
                        </div>
                    </div>

                    <div class="pf-modal__actions">
                        <button type="submit" :disabled="loading" class="pf-btn pf-btn--primary">
                            <i data-feather="save" style="width:14px;height:14px;margin-right:6px;"></i>
                            {{ loading ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                        <button type="button" @click="closeEditModal" class="pf-btn pf-btn--ghost">Batal</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL UBAH PASSWORD -->
        <div v-if="showChangePasswordModal" class="pf-modal-overlay">
            <div class="pf-modal">
                <div class="pf-modal__header">
                    <div class="pf-modal__header-title">
                        <div class="pf-modal__header-icon pf-modal__header-icon--orange"><i data-feather="key"></i></div>
                        <h3>Ubah Password</h3>
                    </div>
                    <button @click="closeChangePasswordModal" class="pf-modal__close"><i data-feather="x"></i></button>
                </div>

                <form @submit.prevent="handleChangePassword" class="pf-modal__body">
                    <div class="pf-form-group">
                        <label class="pf-form-label">Password Baru</label>
                        <div class="pf-input-wrap">
                            <i data-feather="lock" class="pf-input-icon"></i>
                            <input
                                :type="showPassword ? 'text' : 'password'"
                                v-model="passwordForm.password"
                                required minlength="6"
                                class="pf-input pf-input--padded-right"
                                placeholder="Masukkan password baru"
                            />
                            <button type="button" @click="showPassword = !showPassword; setTimeout(() => feather.replace(), 0)" class="pf-input-eye">
                                <i :data-feather="!showPassword ? 'eye' : 'eye-off'" style="width:15px;height:15px;"></i>
                            </button>
                        </div>
                    </div>
                    <div class="pf-form-group">
                        <label class="pf-form-label">Konfirmasi Password</label>
                        <div class="pf-input-wrap">
                            <i data-feather="lock" class="pf-input-icon"></i>
                            <input
                                :type="showPasswordConfirm ? 'text' : 'password'"
                                v-model="passwordForm.password_confirmation"
                                required minlength="6"
                                class="pf-input pf-input--padded-right"
                                placeholder="Ulangi password baru"
                            />
                            <button type="button" @click="showPasswordConfirm = !showPasswordConfirm; setTimeout(() => feather.replace(), 0)" class="pf-input-eye">
                                <i :data-feather="!showPasswordConfirm ? 'eye' : 'eye-off'" style="width:15px;height:15px;"></i>
                            </button>
                        </div>
                    </div>

                    <div class="pf-modal__actions">
                        <button type="submit" :disabled="loading" class="pf-btn pf-btn--primary">
                            <i data-feather="check" style="width:14px;height:14px;margin-right:6px;"></i>
                            {{ loading ? 'Memperbarui...' : 'Update Password' }}
                        </button>
                        <button type="button" @click="closeChangePasswordModal" class="pf-btn pf-btn--ghost">Batal</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</template>

<style scoped>
/* ===== PAGE ===== */
.pf-page {
    max-width: 860px;
    margin: 0 auto;
    padding: 20px 16px 40px;
    font-family: 'Segoe UI', sans-serif;
}

/* ===== BACK BUTTON ===== */
.pf-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 18px;
    padding: 7px 14px;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
}
.pf-back-btn:hover {
    background: #f0f4ff;
    color: #2563eb;
    border-color: #bfdbfe;
}
.pf-back-btn__icon { width: 14px; height: 14px; }

/* ===== HERO CARD ===== */
.pf-hero-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    margin-bottom: 24px;
    border: 1px solid #f1f5f9;
}

.pf-hero-banner {
    height: 120px;
    background: linear-gradient(135deg, #1e3a5f 0%, #1a4f8c 50%, #2475d0 100%);
    position: relative;
    overflow: hidden;
    z-index: 1;
}

.pf-hero-circle {
    position: absolute;
    border-radius: 50%;
    background: rgba(255,255,255,0.07);
}
.pf-hero-circle--1 { width: 180px; height: 180px; top: -60px; right: -40px; }
.pf-hero-circle--2 { width: 100px; height: 100px; top: 20px; right: 160px; background: rgba(255,255,255,0.05); }
.pf-hero-circle--3 { width: 60px; height: 60px; bottom: -20px; left: 200px; }

.pf-hero-body {
    background: white;
    padding: 0 28px 24px;
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    position: relative;
}

/* Identity: container untuk avatar dan info */
.pf-hero-identity {
    display: flex;
    align-items: flex-end;
    gap: 20px;
    position: relative;
    z-index: 10;
    flex: 1;
}

/* Avatar diposisikan di tengah antara biru dan putih */
.pf-avatar-wrap {
    position: relative;
    flex-shrink: 0;
    margin-top: -80px; 
    margin-bottom: 0;
    z-index: 20; 
}

.pf-avatar {
    width: 110px;
    height: 110px;
    border-radius: 50%;
    border: 4px solid white;
    object-fit: cover;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    display: block;
    background: white;
}

.pf-avatar-ring {
    position: absolute;
    inset: -6px;
    border-radius: 50%;
    border: 2px solid rgba(36, 117, 208, 0.3);
    pointer-events: none;
}

/* Info wrapper - diposisikan agar nama di area biru */
.pf-hero-info {
    display: flex;
    flex-direction: column;
    padding-bottom: 6px;
    flex: 1;
}

/* NAMA: tetap putih di area biru */
.pf-hero-name {
    font-size: 26px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 8px 0;
    line-height: 1.2;
    text-shadow: 0 2px 4px rgba(0,0,0,0.2);
    position: relative;

    top: -35px; 
    margin-bottom: -15px; 
}

/* Sub-section: email + badge — di area putih */
.pf-hero-sub {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 5px;
}

/* EMAIL: abu-abu gelap, di area putih */
.pf-hero-email {
    font-size: 14px;
    color: #475569;
    margin-top: -20px;
    font-weight: 500;
}

/* BADGE: di area putih */
.pf-role-badge {
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    padding: 5px 14px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.pf-role-badge svg { display: inline-block; }
.pf-role-badge--admin { background: #ede9fe; color: #6d28d9; border: 1px solid #c4b5fd; }
.pf-role-badge--user  { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }

.pf-edit-btn {
    display: inline-flex;
    align-items: center;
    padding: 10px 22px;
    background: linear-gradient(135deg, #1a4f8c, #2563eb);
    color: white;
    border: none;
    border-radius: 30px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 4px 12px rgba(37,99,235,0.3);
    margin-bottom: 5px;
    align-self: flex-end;
}
.pf-edit-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 18px rgba(37,99,235,0.4);
}

/* ===== INFO GRID ===== */
.pf-info-grid {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 20px;
    margin-top: 10px;
}

/* ===== CARD ===== */
.pf-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    border: 1px solid #f1f5f9;
}

.pf-card__header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 16px 22px;
    border-bottom: 1px solid #f1f5f9;
    background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 100%);
}

.pf-card__header-icon {
    width: 34px;
    height: 34px;
    background: rgba(255,255,255,0.2);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pf-card__header-icon svg { width: 16px; height: 16px; color: white; }

.pf-card__title {
    font-size: 14px;
    font-weight: 700;
    color: white;
    margin: 0;
    letter-spacing: 0.3px;
}

.pf-info-list { padding: 10px 0; }

.pf-info-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 22px;
    transition: background 0.15s;
    border-bottom: 1px solid #f8fafc;
}
.pf-info-item:last-child { border-bottom: none; }
.pf-info-item:hover { background: #f8fafc; }

.pf-info-item__icon {
    width: 36px;
    height: 36px;
    background: #eff6ff;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.pf-info-item__icon svg { width: 16px; height: 16px; color: #2563eb; }

.pf-info-item__content {
    display: flex;
    flex-direction: column;
    gap: 4px;
    flex: 1;
}

.pf-info-item__label {
    font-size: 11px;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.pf-info-item__value {
    font-size: 14px;
    font-weight: 600;
    color: #0f172a;
}

.pf-password-row {
    display: flex;
    align-items: center;
    gap: 10px;
}

.pf-eye-btn {
    background: none;
    border: none;
    cursor: pointer;
    color: #94a3b8;
    padding: 4px;
    display: flex;
    align-items: center;
    transition: color 0.2s;
    border-radius: 6px;
}
.pf-eye-btn:hover { 
    color: #2563eb;
    background: #f1f5f9;
}

.pf-card__footer {
    padding: 16px 22px;
    border-top: 1px solid #f1f5f9;
    background: #fafbff;
}

.pf-change-pass-btn {
    display: inline-flex;
    align-items: center;
    padding: 9px 18px;
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #bfdbfe;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}
.pf-change-pass-btn:hover {
    background: #dbeafe;
    border-color: #93c5fd;
    transform: translateY(-1px);
}

/* ===== ACCOUNT STATS ===== */
.pf-account-stats {
    padding: 18px 22px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.pf-stat-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 16px;
    background: #f8fafc;
    border-radius: 12px;
    border: 1px solid #f1f5f9;
    transition: all 0.2s;
}
.pf-stat-item:hover {
    background: #f1f5f9;
    transform: translateX(3px);
}

.pf-stat-item__icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.pf-stat-item__icon svg { width: 18px; height: 18px; }
.pf-stat-item__icon--blue   { background: #dbeafe; }
.pf-stat-item__icon--blue svg   { color: #2563eb; }
.pf-stat-item__icon--green  { background: #dcfce7; }
.pf-stat-item__icon--green svg  { color: #16a34a; }
.pf-stat-item__icon--orange { background: #fff7ed; }
.pf-stat-item__icon--orange svg { color: #ea580c; }

.pf-stat-item__label {
    font-size: 11px;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.pf-stat-item__value {
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    margin-top: 4px;
}

/* ===== MODAL ===== */
.pf-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 50;
    padding: 16px;
}

.pf-modal {
    background: white;
    border-radius: 20px;
    width: 100%;
    max-width: 440px;
    box-shadow: 0 25px 60px rgba(0,0,0,0.3);
    overflow: hidden;
}

.pf-modal__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 24px;
    background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 100%);
}

.pf-modal__header-title {
    display: flex;
    align-items: center;
    gap: 12px;
}

.pf-modal__header-title h3 {
    font-size: 16px;
    font-weight: 700;
    color: white;
    margin: 0;
    letter-spacing: 0.3px;
}

.pf-modal__header-icon {
    width: 34px;
    height: 34px;
    background: rgba(255,255,255,0.2);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pf-modal__header-icon svg { width: 16px; height: 16px; color: white; }
.pf-modal__header-icon--orange { background: rgba(251,146,60,0.3); }

.pf-modal__close {
    width: 32px;
    height: 32px;
    background: rgba(255,255,255,0.15);
    border: none;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.2s;
}
.pf-modal__close:hover { background: rgba(255,255,255,0.25); }
.pf-modal__close svg { width: 16px; height: 16px; color: white; }

.pf-modal__body {
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.pf-modal__avatar-section {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f1f5f9;
    margin-bottom: 6px;
}

.pf-modal__avatar-wrap {
    position: relative;
    width: 90px;
    height: 90px;
}

.pf-modal__avatar {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #e2e8f0;
}

.pf-modal__avatar-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.5);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.2s;
    cursor: pointer;
}
.pf-modal__avatar-wrap:hover .pf-modal__avatar-overlay { opacity: 1; }

.pf-modal__avatar-remove {
    position: absolute;
    top: -2px;
    right: -2px;
    width: 24px;
    height: 24px;
    background: #ef4444;
    color: white;
    border: none;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 2px 8px rgba(239,68,68,0.4);
}
.pf-modal__avatar-remove:hover { 
    background: #dc2626;
    transform: scale(1.1);
}

.pf-modal__avatar-hint {
    font-size: 12px;
    color: #64748b;
}

.pf-form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.pf-form-label {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}

.pf-input-wrap {
   
    position: relative;
    display: flex;
    align-items: center;
}

.pf-input-icon {
    position: absolute;
    left: 12px;
    width: 15px;
    height: 15px;
    color: #94a3b8;
    pointer-events: none;
}

.pf-input {
    width: 100%;
    padding: 9px 12px 9px 36px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    font-size: 13px;
    color: #1e293b;
    background: #f8fafc;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.pf-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
    background: white;
}
.pf-input--padded-right { padding-right: 40px; }

.pf-input-eye {
    position: absolute;
    right: 12px;
    background: none;
    border: none;
    cursor: pointer;
    color: #94a3b8;
    display: flex;
    align-items: center;
    transition: color 0.2s;
}
.pf-input-eye:hover { color: #3b82f6; }

.pf-modal__actions {
    display: flex;
    gap: 10px;
    padding-top: 4px;
}

.pf-btn {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 9px 14px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
}

.pf-btn--primary {
    background: linear-gradient(135deg, #1a4f8c, #2475d0);
    color: white;
    box-shadow: 0 3px 10px rgba(36,117,208,0.25);
}
.pf-btn--primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 5px 14px rgba(36,117,208,0.35);
}
.pf-btn--primary:disabled { opacity: 0.65; cursor: not-allowed; transform: none; }

.pf-btn--ghost {
    background: #f1f5f9;
    color: #475569;
}
.pf-btn--ghost:hover { background: #e2e8f0; }

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .pf-info-grid { grid-template-columns: 1fr; }
    .pf-hero-identity { flex-direction: column; align-items: center; margin-top: -50px; }
    .pf-hero-body { flex-direction: column; align-items: center; text-align: center; padding-bottom: 20px; }
    .pf-hero-info { text-align: center; align-items: center; }
}
</style>