<script setup>
import { onMounted, ref, computed } from "vue";
import { useProfileStore } from "@/stores/profile";
import { useAuthStore } from "@/stores/auth";
import { storeToRefs } from "pinia";
import feather from "feather-icons";
import { useRouter } from "vue-router";

const profileStore = useProfileStore();
const authStore = useAuthStore();
const router = useRouter();
const { profile, loading, error, success } = storeToRefs(profileStore);
const { fetchProfile, updateProfile } = profileStore;

const showEditModal = ref(false);
const showChangePasswordModal = ref(false);

const showPassword = ref(false);
const showPasswordConfirm = ref(false);
const showRealPassword = ref(false);

const editForm = ref({
    name: "",
    email: "",
    phone_number: "",
    avatar: null,
});

const passwordForm = ref({
    password: "",
    password_confirmation: "",
});

const avatarPreview = ref(null);
const removeAvatar = ref(false);

// ── Modal konfirmasi custom ──
const showConfirmSaveProfile = ref(false);
const showConfirmSavePassword = ref(false);
const showConfirmCancelProfile = ref(false);
const showConfirmCancelPassword = ref(false);
const showSuccessProfile = ref(false);
const showSuccessPassword = ref(false);
const showErrorModal = ref(false);
const errorMessage = ref("");
const actionLoading = ref(false);

const hasRealAvatar = computed(() => {
    return (
        profile.value?.avatar_url &&
        !profile.value.avatar_url.includes("ui-avatars.com")
    );
});

const currentAvatar = computed(() => {
    if (removeAvatar.value) {
        return (
            "https://ui-avatars.com/api/?name=" +
            encodeURIComponent(profile.value?.name || "User") +
            "&background=3B82F6&color=fff"
        );
    }
    if (avatarPreview.value) return avatarPreview.value;
    return (
        profile.value?.avatar_url ||
        "https://ui-avatars.com/api/?name=" +
            encodeURIComponent(profile.value?.name || "User") +
            "&background=3B82F6&color=fff"
    );
});

const openEditModal = () => {
    editForm.value = {
        name: profile.value.name,
        email: profile.value.email,
        phone_number: profile.value.phone_number,
        avatar: null,
    };
    avatarPreview.value = null;
    removeAvatar.value = false;
    showEditModal.value = true;
    setTimeout(() => feather.replace(), 0);
};

const closeEditModal = () => {
    showEditModal.value = false;
    avatarPreview.value = null;
    removeAvatar.value = false;
    profileStore.clearMessages();
};

const openChangePasswordModal = () => {
    passwordForm.value = { password: "", password_confirmation: "" };
    showChangePasswordModal.value = true;
    showPassword.value = false;
    showPasswordConfirm.value = false;
    setTimeout(() => feather.replace(), 0);
};

const closeChangePasswordModal = () => {
    showChangePasswordModal.value = false;
    profileStore.clearMessages();
};

const handleAvatarChange = (event) => {
    const file = event.target.files[0];
    if (file) {
        editForm.value.avatar = file;
        removeAvatar.value = false;
        const reader = new FileReader();
        reader.onload = (e) => {
            avatarPreview.value = e.target.result;
        };
        reader.readAsDataURL(file);
    }
};

const handleRemoveAvatar = () => {
    editForm.value.avatar = null;
    avatarPreview.value = null;
    removeAvatar.value = true;
    setTimeout(() => feather.replace(), 0);
};

// ── Batal Edit Profil ──
const confirmCancelProfile = () => {
    showEditModal.value = false;
    showConfirmCancelProfile.value = true;
};
const backToEditModal = () => {
    showConfirmCancelProfile.value = false;
    showEditModal.value = true;
    setTimeout(() => feather.replace(), 0);
};
const proceedCancelProfile = () => {
    showConfirmCancelProfile.value = false;
    closeEditModal();
};

// ── Batal Ubah Password ──
const confirmCancelPassword = () => {
    showChangePasswordModal.value = false;
    showConfirmCancelPassword.value = true;
};
const backToPasswordModal = () => {
    showConfirmCancelPassword.value = false;
    showChangePasswordModal.value = true;
    setTimeout(() => feather.replace(), 0);
};
const proceedCancelPassword = () => {
    showConfirmCancelPassword.value = false;
    closeChangePasswordModal();
};

// ── Simpan Profil ──
const handleUpdateProfile = () => {
    showEditModal.value = false;
    showConfirmSaveProfile.value = true;
};
const cancelSaveProfile = () => {
    showConfirmSaveProfile.value = false;
    showEditModal.value = true;
    setTimeout(() => feather.replace(), 0);
};
const proceedSaveProfile = async () => {
    actionLoading.value = true;
    try {
        const payload = {
            name: editForm.value.name,
            email: editForm.value.email,
            phone_number: editForm.value.phone_number,
            avatar: editForm.value.avatar,
        };
        if (removeAvatar.value) payload.remove_avatar = "1";
        await updateProfile(payload);
        showConfirmSaveProfile.value = false;
        showSuccessProfile.value = true;
        await fetchProfile();
        setTimeout(() => feather.replace(), 0);
    } catch (err) {
        showConfirmSaveProfile.value = false;
        errorMessage.value =
            "Terjadi kesalahan saat memperbarui profil. Pastikan format file benar.";
        showErrorModal.value = true;
        console.error("Update failed:", err);
    } finally {
        actionLoading.value = false;
    }
};
const closeSuccessProfile = () => {
    showSuccessProfile.value = false;
    closeEditModal();
    feather.replace();
};

// ── Ubah Password ──
const handleChangePassword = () => {
    showChangePasswordModal.value = false;
    showConfirmSavePassword.value = true;
};
const cancelSavePassword = () => {
    showConfirmSavePassword.value = false;
    showChangePasswordModal.value = true;
    setTimeout(() => feather.replace(), 0);
};
const proceedSavePassword = async () => {
    actionLoading.value = true;
    try {
        const payload = {
            name: profile.value.name,
            email: profile.value.email,
            phone_number: profile.value.phone_number,
            password: passwordForm.value.password,
            password_confirmation: passwordForm.value.password_confirmation,
        };
        await updateProfile(payload);
        showConfirmSavePassword.value = false;
        showSuccessPassword.value = true;
        await fetchProfile();
    } catch (e) {
        showConfirmSavePassword.value = false;
        errorMessage.value =
            "Konfirmasi password tidak cocok atau data tidak valid.";
        showErrorModal.value = true;
    } finally {
        actionLoading.value = false;
    }
};
const closeSuccessPassword = () => {
    showSuccessPassword.value = false;
    closeChangePasswordModal();
};

const closeErrorModal = () => {
    showErrorModal.value = false;
};

const goBack = () => {
    const isAdmin = authStore.user?.role === "admin";
    router.push({ name: isAdmin ? "admin.dashboard" : "app.dashboard" });
};

onMounted(async () => {
    await fetchProfile();
    feather.replace();
});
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
                    <div class="pf-avatar-wrap">
                        <img
                            :src="currentAvatar"
                            :alt="profile?.name"
                            class="pf-avatar"
                        />
                        <div class="pf-avatar-ring"></div>
                    </div>
                    <div class="pf-hero-info">
                        <h1 class="pf-hero-name">{{ profile?.name }}</h1>
                        <div class="pf-hero-sub">
                            <p class="pf-hero-email">{{ profile?.email }}</p>
                            <span
                                class="pf-role-badge"
                                :class="
                                    profile?.role === 'admin'
                                        ? 'pf-role-badge--admin'
                                        : 'pf-role-badge--user'
                                "
                            >
                                <i
                                    :data-feather="
                                        profile?.role === 'admin'
                                            ? 'shield'
                                            : 'user'
                                    "
                                    style="
                                        width: 12px;
                                        height: 12px;
                                        margin-right: 4px;
                                    "
                                ></i>
                                {{
                                    profile?.role === "admin"
                                        ? "Administrator"
                                        : "Pengguna"
                                }}
                            </span>
                        </div>
                    </div>
                </div>

                <button @click="openEditModal" class="pf-edit-btn">
                    <i
                        data-feather="edit-2"
                        style="width: 15px; height: 15px; margin-right: 6px"
                    ></i>
                    Edit Profil
                </button>
            </div>
        </div>

        <div class="pf-info-grid">
            <div class="pf-card">
                <div class="pf-card__header">
                    <div class="pf-card__header-icon">
                        <i data-feather="user"></i>
                    </div>
                    <h2 class="pf-card__title">Informasi Personal</h2>
                </div>

                <div class="pf-info-list">
                    <div class="pf-info-item">
                        <div class="pf-info-item__icon">
                            <i data-feather="user"></i>
                        </div>
                        <div class="pf-info-item__content">
                            <span class="pf-info-item__label"
                                >Nama Lengkap</span
                            >
                            <span class="pf-info-item__value">{{
                                profile?.name
                            }}</span>
                        </div>
                    </div>
                    <div class="pf-info-item">
                        <div class="pf-info-item__icon">
                            <i data-feather="mail"></i>
                        </div>
                        <div class="pf-info-item__content">
                            <span class="pf-info-item__label">Email</span>
                            <span class="pf-info-item__value">{{
                                profile?.email
                            }}</span>
                        </div>
                    </div>
                    <div class="pf-info-item">
                        <div class="pf-info-item__icon">
                            <i data-feather="phone"></i>
                        </div>
                        <div class="pf-info-item__content">
                            <span class="pf-info-item__label"
                                >Nomor Telepon</span
                            >
                            <span class="pf-info-item__value">{{
                                profile?.phone_number || "-"
                            }}</span>
                        </div>
                    </div>
                    <div class="pf-info-item">
                        <div class="pf-info-item__icon">
                            <i data-feather="lock"></i>
                        </div>
                        <div class="pf-info-item__content">
                            <span class="pf-info-item__label">Password</span>
                            <div class="pf-password-row">
                                <span class="pf-info-item__value">
                                    {{
                                        showRealPassword
                                            ? profile?.password_asli ||
                                              "Data Kosong"
                                            : "••••••••"
                                    }}
                                </span>
                                <button
                                    @click="
                                        showRealPassword = !showRealPassword
                                    "
                                    class="pf-eye-btn"
                                >
                                    <svg
                                        v-if="!showRealPassword"
                                        xmlns="http://www.w3.org/2000/svg"
                                        width="14"
                                        height="14"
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
                                        xmlns="http://www.w3.org/2000/svg"
                                        width="14"
                                        height="14"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path
                                            d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"
                                        />
                                        <line x1="1" y1="1" x2="23" y2="23" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pf-card__footer">
                    <button
                        @click="openChangePasswordModal"
                        class="pf-change-pass-btn"
                    >
                        <i
                            data-feather="key"
                            style="width: 14px; height: 14px; margin-right: 6px"
                        ></i>
                        Ubah Password
                    </button>
                </div>
            </div>

            <div class="pf-card pf-card--accent">
                <div class="pf-card__header">
                    <div class="pf-card__header-icon">
                        <i data-feather="activity"></i>
                    </div>
                    <h2 class="pf-card__title">Informasi Akun</h2>
                </div>
                <div class="pf-account-stats">
                    <div class="pf-stat-item">
                        <div
                            class="pf-stat-item__icon pf-stat-item__icon--blue"
                        >
                            <i data-feather="shield"></i>
                        </div>
                        <div>
                            <div class="pf-stat-item__label">Peran</div>
                            <div class="pf-stat-item__value">
                                {{
                                    profile?.role === "admin"
                                        ? "Administrator"
                                        : "Pengguna"
                                }}
                            </div>
                        </div>
                    </div>
                    <div class="pf-stat-item">
                        <div
                            class="pf-stat-item__icon pf-stat-item__icon--green"
                        >
                            <i data-feather="check-circle"></i>
                        </div>
                        <div>
                            <div class="pf-stat-item__label">Status Akun</div>
                            <div class="pf-stat-item__value">Aktif</div>
                        </div>
                    </div>
                    <div class="pf-stat-item">
                        <div
                            class="pf-stat-item__icon pf-stat-item__icon--orange"
                        >
                            <i data-feather="image"></i>
                        </div>
                        <div>
                            <div class="pf-stat-item__label">Avatar</div>
                            <div class="pf-stat-item__value">
                                {{ hasRealAvatar ? "Foto Pribadi" : "Default" }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ════════════════════════════════
             MODAL EDIT PROFIL
             ════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showEditModal" class="pf-modal-overlay">
                <div class="pf-modal">
                    <div class="pf-modal__header">
                        <div class="pf-modal__header-title">
                            <div class="pf-modal__header-icon">
                                <i data-feather="edit-2"></i>
                            </div>
                            <h3>Edit Profil</h3>
                        </div>
                        <button
                            @click="confirmCancelProfile"
                            class="pf-modal__close"
                        >
                            <i data-feather="x"></i>
                        </button>
                    </div>

                    <form
                        @submit.prevent="handleUpdateProfile"
                        class="pf-modal__body"
                    >
                        <div class="pf-modal__avatar-section">
                            <div class="pf-modal__avatar-wrap">
                                <img
                                    :src="currentAvatar"
                                    class="pf-modal__avatar"
                                />
                                <label
                                    for="modal-avatar"
                                    class="pf-modal__avatar-overlay"
                                >
                                    <i
                                        data-feather="camera"
                                        style="
                                            width: 20px;
                                            height: 20px;
                                            color: white;
                                        "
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
                                    class="pf-modal__avatar-remove"
                                >
                                    <i
                                        data-feather="x"
                                        style="width: 10px; height: 10px"
                                    ></i>
                                </button>
                            </div>
                            <input
                                type="file"
                                id="modal-avatar"
                                class="hidden"
                                accept="image/*"
                                @change="handleAvatarChange"
                            />
                            <p class="pf-modal__avatar-hint">
                                Klik gambar untuk ubah foto
                            </p>
                        </div>

                        <div class="pf-form-group">
                            <label class="pf-form-label">Nama Lengkap</label>
                            <div class="pf-input-wrap">
                                <i
                                    data-feather="user"
                                    class="pf-input-icon"
                                ></i>
                                <input
                                    v-model="editForm.name"
                                    type="text"
                                    required
                                    class="pf-input"
                                    placeholder="Nama lengkap"
                                />
                            </div>
                        </div>
                        <div class="pf-form-group">
                            <label class="pf-form-label">Email</label>
                            <div class="pf-input-wrap">
                                <i
                                    data-feather="mail"
                                    class="pf-input-icon"
                                ></i>
                                <input
                                    v-model="editForm.email"
                                    type="email"
                                    required
                                    class="pf-input"
                                    placeholder="Email"
                                />
                            </div>
                        </div>
                        <div class="pf-form-group">
                            <label class="pf-form-label">Nomor Telepon</label>
                            <div class="pf-input-wrap">
                                <i
                                    data-feather="phone"
                                    class="pf-input-icon"
                                ></i>
                                <input
                                    v-model="editForm.phone_number"
                                    type="tel"
                                    required
                                    class="pf-input"
                                    placeholder="Nomor telepon"
                                />
                            </div>
                        </div>

                        <div class="pf-modal__actions">
                            <button
                                type="submit"
                                :disabled="loading"
                                class="pf-btn pf-btn--primary"
                            >
                                <i
                                    data-feather="save"
                                    style="
                                        width: 14px;
                                        height: 14px;
                                        margin-right: 6px;
                                    "
                                ></i>
                                {{
                                    loading
                                        ? "Menyimpan..."
                                        : "Simpan Perubahan"
                                }}
                            </button>
                            <button
                                type="button"
                                @click="confirmCancelProfile"
                                class="pf-btn pf-btn--ghost"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- ════════════════════════════════
             MODAL UBAH PASSWORD
             ════════════════════════════════ -->
        <Teleport to="body">
            <div v-if="showChangePasswordModal" class="pf-modal-overlay">
                <div class="pf-modal">
                    <div class="pf-modal__header">
                        <div class="pf-modal__header-title">
                            <div
                                class="pf-modal__header-icon pf-modal__header-icon--orange"
                            >
                                <i data-feather="key"></i>
                            </div>
                            <h3>Ubah Password</h3>
                        </div>
                        <button
                            @click="confirmCancelPassword"
                            class="pf-modal__close"
                        >
                            <i data-feather="x"></i>
                        </button>
                    </div>

                    <form
                        @submit.prevent="handleChangePassword"
                        class="pf-modal__body"
                    >
                        <div class="pf-form-group">
                            <label class="pf-form-label">Password Baru</label>
                            <div class="pf-input-wrap">
                                <i
                                    data-feather="lock"
                                    class="pf-input-icon"
                                ></i>
                                <input
                                    :type="showPassword ? 'text' : 'password'"
                                    v-model="passwordForm.password"
                                    required
                                    minlength="6"
                                    class="pf-input pf-input--padded-right"
                                    placeholder="Masukkan password baru"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="pf-input-eye"
                                >
                                    <svg
                                        v-if="!showPassword"
                                        xmlns="http://www.w3.org/2000/svg"
                                        width="15"
                                        height="15"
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
                                        xmlns="http://www.w3.org/2000/svg"
                                        width="15"
                                        height="15"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path
                                            d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"
                                        />
                                        <line x1="1" y1="1" x2="23" y2="23" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="pf-form-group">
                            <label class="pf-form-label"
                                >Konfirmasi Password</label
                            >
                            <div class="pf-input-wrap">
                                <i
                                    data-feather="lock"
                                    class="pf-input-icon"
                                ></i>
                                <input
                                    :type="
                                        showPasswordConfirm
                                            ? 'text'
                                            : 'password'
                                    "
                                    v-model="passwordForm.password_confirmation"
                                    required
                                    minlength="6"
                                    class="pf-input pf-input--padded-right"
                                    placeholder="Ulangi password baru"
                                />
                                <button
                                    type="button"
                                    @click="
                                        showPasswordConfirm =
                                            !showPasswordConfirm
                                    "
                                    class="pf-input-eye"
                                >
                                    <svg
                                        v-if="!showPasswordConfirm"
                                        xmlns="http://www.w3.org/2000/svg"
                                        width="15"
                                        height="15"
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
                                        xmlns="http://www.w3.org/2000/svg"
                                        width="15"
                                        height="15"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path
                                            d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"
                                        />
                                        <line x1="1" y1="1" x2="23" y2="23" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="pf-modal__actions">
                            <button
                                type="submit"
                                :disabled="loading"
                                class="pf-btn pf-btn--primary"
                            >
                                <i
                                    data-feather="check"
                                    style="
                                        width: 14px;
                                        height: 14px;
                                        margin-right: 6px;
                                    "
                                ></i>
                                {{
                                    loading
                                        ? "Memperbarui..."
                                        : "Update Password"
                                }}
                            </button>
                            <button
                                type="button"
                                @click="confirmCancelPassword"
                                class="pf-btn pf-btn--ghost"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- ════════════════════════════════
             KONFIRMASI BATAL EDIT PROFIL
             ════════════════════════════════ -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showConfirmCancelProfile" class="pf-modal-overlay">
                    <div class="confirm-box">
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
                                @click="backToEditModal"
                                class="cancel-btn-tidak"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedCancelProfile"
                                class="cancel-btn-ya"
                            >
                                Ya
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ════════════════════════════════
             KONFIRMASI BATAL UBAH PASSWORD
             ════════════════════════════════ -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showConfirmCancelPassword" class="pf-modal-overlay">
                    <div class="confirm-box">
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
                                @click="backToPasswordModal"
                                class="cancel-btn-tidak"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedCancelPassword"
                                class="cancel-btn-ya"
                            >
                                Ya
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ════════════════════════════════
             KONFIRMASI SIMPAN PROFIL
             ════════════════════════════════ -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showConfirmSaveProfile" class="pf-modal-overlay">
                    <div class="confirm-box">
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
                                    stroke="#2563eb"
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
                                    stroke="#2563eb"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path
                                        d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v14z"
                                    />
                                    <polyline points="17 21 17 13 7 13 7 21" />
                                    <polyline points="7 3 7 8 15 8" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Simpan Perubahan?</h2>
                        <p class="confirm-text">
                            Data profil Anda akan diperbarui.
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="cancelSaveProfile"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedSaveProfile"
                                class="btn-confirm-yes btn-confirm-yes--blue"
                                :disabled="actionLoading"
                            >
                                <svg
                                    v-if="actionLoading"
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
                                    actionLoading
                                        ? "Memproses..."
                                        : "Ya, Simpan!"
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ════════════════════════════════
             KONFIRMASI UBAH PASSWORD
             ════════════════════════════════ -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showConfirmSavePassword" class="pf-modal-overlay">
                    <div class="confirm-box">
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
                                    <rect
                                        x="3"
                                        y="11"
                                        width="18"
                                        height="11"
                                        rx="2"
                                        ry="2"
                                    />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Ubah Password?</h2>
                        <p class="confirm-text">
                            Pastikan Anda mengingat password baru Anda.
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="cancelSavePassword"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedSavePassword"
                                class="btn-confirm-yes btn-confirm-yes--yellow"
                                :disabled="actionLoading"
                            >
                                <svg
                                    v-if="actionLoading"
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
                                    actionLoading ? "Memproses..." : "Ya, Ubah!"
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ════════════════════════════════
             SUKSES SIMPAN PROFIL
             ════════════════════════════════ -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showSuccessProfile" class="pf-modal-overlay">
                    <div class="confirm-box">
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
                        <p class="confirm-text">
                            Profil dan Avatar Anda telah diperbarui.
                        </p>
                        <div class="confirm-actions confirm-actions--center">
                            <button
                                @click="closeSuccessProfile"
                                class="btn-confirm-yes btn-confirm-yes--green"
                            >
                                OK
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ════════════════════════════════
             SUKSES UBAH PASSWORD
             ════════════════════════════════ -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showSuccessPassword" class="pf-modal-overlay">
                    <div class="confirm-box">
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
                        <h2 class="confirm-title">Sukses!</h2>
                        <p class="confirm-text">
                            Password berhasil diperbarui.
                        </p>
                        <div class="confirm-actions confirm-actions--center">
                            <button
                                @click="closeSuccessPassword"
                                class="btn-confirm-yes btn-confirm-yes--green"
                            >
                                OK
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ════════════════════════════════
             MODAL ERROR — tampilan sama dengan sukses, warna merah
             ════════════════════════════════ -->
        <Teleport to="body">
            <Transition name="confirm-fade">
                <div v-if="showErrorModal" class="pf-modal-overlay">
                    <div class="confirm-box">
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
                            <!-- Icon X pop animasi -->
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
                                    <polyline points="20 6 9 17 4 12" />
                                    <!-- Override: pakai X bukan centang -->
                                </svg>
                            </div>
                            <!-- Overlay X icon terpisah agar tidak bentrok dengan polyline sukses -->
                            <div
                                class="confirm-icon-inner confirm-icon-inner--override"
                            >
                                <svg
                                    class="confirm-icon-svg confirm-icon-svg--error"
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
                                class="btn-confirm-yes btn-confirm-yes--red"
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
/* ===== PAGE ===== */
.pf-page {
    max-width: 860px;
    margin: 0 auto;
    padding: 20px 16px 40px;
    font-family: "Segoe UI", sans-serif;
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
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
}
.pf-back-btn:hover {
    background: #f0f4ff;
    color: #2563eb;
    border-color: #bfdbfe;
}
.pf-back-btn__icon {
    width: 14px;
    height: 14px;
}

/* ===== HERO CARD ===== */
.pf-hero-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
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
    background: rgba(255, 255, 255, 0.07);
}
.pf-hero-circle--1 {
    width: 180px;
    height: 180px;
    top: -60px;
    right: -40px;
}
.pf-hero-circle--2 {
    width: 100px;
    height: 100px;
    top: 20px;
    right: 160px;
    background: rgba(255, 255, 255, 0.05);
}
.pf-hero-circle--3 {
    width: 60px;
    height: 60px;
    bottom: -20px;
    left: 200px;
}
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
.pf-hero-identity {
    display: flex;
    align-items: flex-end;
    gap: 20px;
    position: relative;
    z-index: 10;
    flex: 1;
}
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
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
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
.pf-hero-info {
    display: flex;
    flex-direction: column;
    padding-bottom: 6px;
    flex: 1;
}
.pf-hero-name {
    font-size: 26px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 8px 0;
    line-height: 1.2;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    position: relative;
    top: -35px;
    margin-bottom: -15px;
}
.pf-hero-sub {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 5px;
}
.pf-hero-email {
    font-size: 14px;
    color: #475569;
    margin-top: -20px;
    font-weight: 500;
}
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
.pf-role-badge svg {
    display: inline-block;
}
.pf-role-badge--admin {
    background: #ede9fe;
    color: #6d28d9;
    border: 1px solid #c4b5fd;
}
.pf-role-badge--user {
    background: #dbeafe;
    color: #1e40af;
    border: 1px solid #bfdbfe;
}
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
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
    margin-bottom: 5px;
    align-self: flex-end;
}
.pf-edit-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 18px rgba(37, 99, 235, 0.4);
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
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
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
    background: rgba(255, 255, 255, 0.2);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pf-card__header-icon svg {
    width: 16px;
    height: 16px;
    color: white;
}
.pf-card__title {
    font-size: 14px;
    font-weight: 700;
    color: white;
    margin: 0;
    letter-spacing: 0.3px;
}
.pf-info-list {
    padding: 10px 0;
}
.pf-info-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 22px;
    transition: background 0.15s;
    border-bottom: 1px solid #f8fafc;
}
.pf-info-item:last-child {
    border-bottom: none;
}
.pf-info-item:hover {
    background: #f8fafc;
}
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
.pf-info-item__icon svg {
    width: 16px;
    height: 16px;
    color: #2563eb;
}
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
.pf-stat-item__icon svg {
    width: 18px;
    height: 18px;
}
.pf-stat-item__icon--blue {
    background: #dbeafe;
}
.pf-stat-item__icon--blue svg {
    color: #2563eb;
}
.pf-stat-item__icon--green {
    background: #dcfce7;
}
.pf-stat-item__icon--green svg {
    color: #16a34a;
}
.pf-stat-item__icon--orange {
    background: #fff7ed;
}
.pf-stat-item__icon--orange svg {
    color: #ea580c;
}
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

/* ===== MODAL EDIT / PASSWORD ===== */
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
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.3);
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
    background: rgba(255, 255, 255, 0.2);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pf-modal__header-icon svg {
    width: 16px;
    height: 16px;
    color: white;
}
.pf-modal__header-icon--orange {
    background: rgba(251, 146, 60, 0.3);
}
.pf-modal__close {
    width: 32px;
    height: 32px;
    background: rgba(255, 255, 255, 0.15);
    border: none;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.2s;
}
.pf-modal__close:hover {
    background: rgba(255, 255, 255, 0.25);
}
.pf-modal__close svg {
    width: 16px;
    height: 16px;
    color: white;
}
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
    background: rgba(0, 0, 0, 0.5);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.2s;
    cursor: pointer;
}
.pf-modal__avatar-wrap:hover .pf-modal__avatar-overlay {
    opacity: 1;
}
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
    box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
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
    transition:
        border-color 0.2s,
        box-shadow 0.2s;
}
.pf-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    background: white;
}
.pf-input--padded-right {
    padding-right: 40px;
}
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
.pf-input-eye:hover {
    color: #3b82f6;
}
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
    box-shadow: 0 3px 10px rgba(36, 117, 208, 0.25);
}
.pf-btn--primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 5px 14px rgba(36, 117, 208, 0.35);
}
.pf-btn--primary:disabled {
    opacity: 0.65;
    cursor: not-allowed;
    transform: none;
}
.pf-btn--ghost {
    background: #f1f5f9;
    color: #475569;
}
.pf-btn--ghost:hover {
    background: #e2e8f0;
}

/* ══════════════════════════════════════════
   TOMBOL BATAL
   ══════════════════════════════════════════ */
.cancel-btn-tidak {
    flex: 1;
    padding: 13px 0;
    background: #6c7a8d;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
}
.cancel-btn-tidak:hover {
    background: #4b5563;
}
.cancel-btn-ya {
    flex: 1;
    padding: 13px 0;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
}
.cancel-btn-ya:hover {
    background: #c0392b;
}

/* ══════════════════════════════════════
   MODAL KONFIRMASI — POP ANIMATION STYLE
   ══════════════════════════════════════ */
.confirm-box {
    background: white;
    border-radius: 20px;
    width: 100%;
    max-width: 360px;
    padding: 40px 28px 32px;
    text-align: center;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.22);
    animation: modalIn 0.22s ease;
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
    opacity: 0;
    transform: scale(0.4);
    animation: popIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards 0.45s;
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
    opacity: 0;
    transform: translateY(8px);
    animation: fadeUp 0.3s ease forwards 0.4s;
}
.confirm-text {
    font-size: 14px;
    color: #64748b;
    margin: 0 0 28px;
    opacity: 0;
    transform: translateY(8px);
    animation: fadeUp 0.3s ease forwards 0.5s;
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
    opacity: 0;
    transform: translateY(8px);
    animation: fadeUp 0.3s ease forwards 0.55s;
}
.confirm-actions--center {
    justify-content: center;
}
.btn-confirm-cancel {
    flex: 1;
    max-width: 140px;
    padding: 11px 0;
    background: #64748b;
    color: white;
    border: none;
    border-radius: 10px;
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
    max-width: 140px;
    padding: 11px 0;
    color: white;
    border: none;
    border-radius: 10px;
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
    background: #2563eb;
}
.btn-confirm-yes--blue:hover:not(:disabled) {
    background: #1d4ed8;
}
.btn-confirm-yes--yellow {
    background: #d97706;
}
.btn-confirm-yes--yellow:hover:not(:disabled) {
    background: #b45309;
}
.btn-confirm-yes--green {
    background: #16a34a;
    min-width: 120px;
}
.btn-confirm-yes--green:hover {
    background: #15803d;
}
.btn-confirm-yes--red {
    background: #ef4444;
    min-width: 120px;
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
    opacity: 0;
    transform: scale(0.4);
    animation: popIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards 0.45s;
}
@keyframes popIn {
    to {
        opacity: 1;
        transform: scale(1);
    }
}

/* Error icon: sembunyikan polyline sukses bawaan, tampilkan hanya X */
.confirm-icon-inner--override {
    z-index: 2;
}
.confirm-icon-svg--error {
    width: 34px;
    height: 34px;
    opacity: 0;
    transform: scale(0.4);
    animation: popIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards 0.45s;
}

/* Khusus di confirm-box error, sembunyikan svg pertama (centang) */
.confirm-box--error .confirm-icon-svg {
    display: none;
}

.confirm-title {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 8px;
    opacity: 0;
    transform: translateY(8px);
    animation: fadeUp 0.3s ease forwards 0.4s;
}
.confirm-text {
    font-size: 14px;
    color: #64748b;
    margin: 0 0 28px;
    opacity: 0;
    transform: translateY(8px);
    animation: fadeUp 0.3s ease forwards 0.5s;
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
    opacity: 0;
    transform: translateY(8px);
    animation: fadeUp 0.3s ease forwards 0.55s;
}
.confirm-actions--center {
    justify-content: center;
}
.btn-confirm-cancel {
    flex: 1;
    max-width: 140px;
    padding: 11px 0;
    background: #64748b;
    color: white;
    border: none;
    border-radius: 10px;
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
    max-width: 140px;
    padding: 11px 0;
    color: white;
    border: none;
    border-radius: 10px;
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
    background: #2563eb;
}
.btn-confirm-yes--blue:hover:not(:disabled) {
    background: #1d4ed8;
}
.btn-confirm-yes--yellow {
    background: #d97706;
}
.btn-confirm-yes--yellow:hover:not(:disabled) {
    background: #b45309;
}
.btn-confirm-yes--green {
    background: #16a34a;
    min-width: 120px;
}
.btn-confirm-yes--green:hover {
    background: #15803d;
}
.btn-confirm-yes--red {
    background: #ef4444;
    min-width: 120px;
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

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .pf-info-grid {
        grid-template-columns: 1fr;
    }
    .pf-hero-identity {
        flex-direction: column;
        align-items: center;
        margin-top: -50px;
    }
    .pf-hero-body {
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding-bottom: 20px;
    }
    .pf-hero-info {
        text-align: center;
        align-items: center;
    }
}
</style>
