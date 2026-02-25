<template>
    <div class="wrapper">
        <h2>{{ editMode ? "Edit Tutor" : "Upload Tutor" }}</h2>

        <form @submit.prevent="openSubmitConfirm">
            <div class="form-group">
                <label>Judul Tutor</label>
                <input
                    v-model="form.title"
                    placeholder="Masukkan judul..."
                    required
                    :disabled="loading"
                />
            </div>

            <div class="form-group">
                <label>Pilih Playlist</label>
                <select
                    v-model="form.playlist_id"
                    :disabled="loading"
                    class="select-input"
                >
                    <option :value="null">
                        -- Tanpa Playlist (Opsional) --
                    </option>
                    <option
                        v-for="item in playlists"
                        :key="item.id"
                        :value="item.id"
                    >
                        {{ item.name }}
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label>Deskripsi</label>
                <div class="editor-container">
                    <quill-editor
                        v-model:content="form.description"
                        content-type="html"
                        :options="editorOptions"
                        :disabled="loading"
                        class="custom-quill"
                    ></quill-editor>
                </div>
            </div>

            <div class="form-group">
                <label>Tipe Lampiran</label>
                <div class="tab-container">
                    <button
                        type="button"
                        :class="[
                            'tab-btn',
                            { active: attachmentType === 'file' },
                        ]"
                        @click="changeAttachmentType('file')"
                    >
                        <svg
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                        >
                            <path
                                d="M3 7C3 5.89543 3.89543 5 5 5H10.5858C10.851 5 11.1054 5.10536 11.2929 5.29289L12.7071 6.70711C12.8946 6.89464 13.149 7 13.4142 7H19C20.1046 7 21 7.89543 21 9V18C21 19.1046 20.1046 20 19 20H5C3.89543 20 3 19.1046 3 18V7Z"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                        File / Video Device
                    </button>
                    <button
                        type="button"
                        :class="[
                            'tab-btn',
                            { active: attachmentType === 'youtube' },
                        ]"
                        @click="changeAttachmentType('youtube')"
                    >
                        <svg
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                        >
                            <path
                                d="M10 13C10.4295 13.5741 10.9774 14.0492 11.6066 14.3929C12.2357 14.7367 12.9315 14.9411 13.6467 14.9923C14.3618 15.0435 15.0796 14.9403 15.7513 14.6897C16.4231 14.4392 17.0331 14.047 17.54 13.54L20.54 10.54C21.4508 9.59699 21.9548 8.33397 21.9434 7.02299C21.932 5.71201 21.4061 4.45794 20.4791 3.5309C19.5521 2.60386 18.298 2.07802 16.987 2.06663C15.676 2.05523 14.413 2.55921 13.47 3.46997L11.75 5.17997"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <path
                                d="M14 11C13.5705 10.4259 13.0226 9.95083 12.3934 9.60706C11.7643 9.26329 11.0685 9.05889 10.3533 9.00768C9.63816 8.95646 8.92037 9.05969 8.24864 9.31025C7.5769 9.5608 6.96689 9.953 6.46001 10.46L3.46001 13.46C2.54917 14.403 2.04519 15.666 2.05659 16.977C2.06798 18.288 2.59383 19.5421 3.52087 20.4691C4.4479 21.3961 5.70198 21.922 7.01296 21.9334C8.32394 21.9448 9.58696 21.4408 10.53 20.53L12.24 18.82"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                        Link YouTube
                    </button>
                </div>

                <div v-if="attachmentType === 'file'" class="input-section">
                    <input
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.mp4"
                        @change="handleFile"
                        :disabled="loading"
                        class="file-input"
                    />
                </div>

                <div v-if="attachmentType === 'youtube'" class="input-section">
                    <input
                        v-model="form.youtube_url"
                        type="url"
                        placeholder="https://www.youtube.com/watch?v=..."
                        :disabled="loading"
                        class="youtube-input"
                    />
                </div>

                <div
                    v-if="uploadProgress > 0 && attachmentType === 'file'"
                    class="upload-status-container"
                >
                    <div class="circular-progress">
                        <svg viewBox="0 0 36 36" class="circular-chart">
                            <path
                                class="circle-bg"
                                d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                            />
                            <path
                                class="circle"
                                :style="{
                                    strokeDasharray: uploadProgress + ', 100',
                                }"
                                d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                            />
                            <text x="18" y="20.35" class="percentage">
                                {{ uploadProgress }}%
                            </text>
                        </svg>
                    </div>
                    <div class="status-text">
                        <strong>Sedang Mengunggah...</strong>
                        <small>Mohon jangan tutup halaman ini</small>
                    </div>
                </div>

                <div
                    class="preview-container"
                    v-if="currentPreviewSrc || youtubeEmbedUrl"
                >
                    <div class="preview-header">
                        <p class="preview-label">
                            Preview Lampiran
                            {{
                                editMode && !previewUrl && !form.youtube_url
                                    ? "(Lama)"
                                    : "(Baru)"
                            }}:
                        </p>
                        <button
                            type="button"
                            class="btn-remove"
                            @click="resetAttachment"
                        >
                            Hapus / Ganti
                        </button>
                    </div>
                    <div class="preview-content">
                        <div
                            v-if="
                                attachmentType === 'youtube' && youtubeEmbedUrl
                            "
                            class="video-container"
                        >
                            <iframe
                                width="100%"
                                height="315"
                                :src="youtubeEmbedUrl"
                                frameborder="0"
                                allow="
                                    accelerometer;
                                    autoplay;
                                    clipboard-write;
                                    encrypted-media;
                                    gyroscope;
                                    picture-in-picture;
                                "
                                allowfullscreen
                            ></iframe>
                        </div>
                        <template v-else-if="attachmentType === 'file'">
                            <img
                                v-if="isImage"
                                :src="currentPreviewSrc"
                                class="preview-media"
                            />
                            <video
                                v-else-if="isVideo"
                                :src="currentPreviewSrc"
                                controls
                                class="preview-media"
                            ></video>
                            <div v-else class="file-placeholder">
                                <div class="file-info-card">
                                    <span class="file-icon">
                                        <svg
                                            width="28"
                                            height="28"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                        >
                                            <path
                                                d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z"
                                                stroke="#2d6cdf"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                            <path
                                                d="M14 2V8H20"
                                                stroke="#2d6cdf"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                            <path
                                                d="M16 13H8"
                                                stroke="#2d6cdf"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                            <path
                                                d="M16 17H8"
                                                stroke="#2d6cdf"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                            <path
                                                d="M10 9H9H8"
                                                stroke="#2d6cdf"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </span>
                                    <div class="file-text-wrapper">
                                        <span class="filename-text">{{
                                            fileName
                                        }}</span>
                                        <small class="file-type-hint"
                                            >Dokumen siap diupload</small
                                        >
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="btn-row">
                <button type="submit" class="btn-primary" :disabled="loading">
                    <span v-if="loading" class="loader"></span>
                    {{
                        loading
                            ? "Memproses..."
                            : editMode
                              ? "Update Data"
                              : "Upload Sekarang"
                    }}
                </button>
                <button
                    type="button"
                    class="btn-secondary"
                    @click="openBackConfirm"
                    :disabled="loading"
                >
                    Kembali
                </button>
            </div>
        </form>

        <!-- Modal Konfirmasi Submit (Upload / Update) -->
        <Teleport to="body">
            <transition name="confirm-fade">
                <div
                    v-if="showSubmitModal"
                    class="modal-overlay"
                    @click.self="showSubmitModal = false"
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
                                    stroke="#2d6cdf"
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
                                    stroke="#2d6cdf"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path
                                        v-if="editMode"
                                        d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                                    />
                                    <path
                                        v-if="editMode"
                                        d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                                    />
                                    <polyline
                                        v-if="!editMode"
                                        points="16 16 12 12 8 16"
                                    />
                                    <line
                                        v-if="!editMode"
                                        x1="12"
                                        y1="12"
                                        x2="12"
                                        y2="21"
                                    />
                                    <path
                                        v-if="!editMode"
                                        d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"
                                    />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">
                            {{
                                editMode
                                    ? "Simpan perubahan?"
                                    : "Upload sekarang?"
                            }}
                        </h2>
                        <p class="confirm-text">
                            {{
                                editMode
                                    ? "Data yang diubah akan langsung diperbarui di sistem."
                                    : "Pastikan data yang diisi sudah benar."
                            }}
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="showSubmitModal = false"
                                class="btn-confirm-cancel"
                            >
                                Batal
                            </button>
                            <button
                                @click="proceedSubmit"
                                class="btn-confirm-yes btn-confirm-yes--blue"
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
                                {{
                                    loading
                                        ? "Memproses..."
                                        : editMode
                                          ? "Ya, Simpan!"
                                          : "Ya, Upload!"
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </Teleport>

        <!-- Modal Konfirmasi Kembali -->
        <Teleport to="body">
            <transition name="confirm-fade">
                <div
                    v-if="showBackModal"
                    class="modal-overlay"
                    @click.self="showBackModal = false"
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
                                    stroke="#f59e0b"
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
                                    stroke="#f59e0b"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path
                                        d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
                                    />
                                    <line x1="12" y1="9" x2="12" y2="13" />
                                    <line x1="12" y1="17" x2="12.01" y2="17" />
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Batal & Kembali?</h2>
                        <p class="confirm-text">
                            Perubahan yang belum disimpan akan hilang!
                        </p>
                        <div class="confirm-actions">
                            <button
                                @click="showBackModal = false"
                                class="btn-confirm-cancel"
                            >
                                Tidak
                            </button>
                            <button
                                @click="proceedBack"
                                class="btn-confirm-yes btn-confirm-yes--yellow"
                            >
                                Ya, Keluar!
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </Teleport>

        <!-- =============================================
             ✅ MODAL SUKSES — DESAIN BARU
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
    </div>
</template>

<script>
import axios from "@/plugins/axios";
import Swal from "sweetalert2";
import { QuillEditor } from "@vueup/vue-quill";
import "@vueup/vue-quill/dist/vue-quill.snow.css";

export default {
    name: "KnowledgeForm",
    components: { QuillEditor },
    data() {
        return {
            editMode: false,
            id: null,
            loading: false,
            uploadProgress: 0,
            attachmentType: "file",
            oldAttachment: null,
            previewUrl: null,
            playlists: [],
            form: {
                title: "",
                playlist_id: null,
                description: "",
                attachment: null,
                youtube_url: "",
            },
            storageUrl: "http://localhost:8000/storage/",
            editorOptions: {
                placeholder: "Tulis deskripsi di sini...",
                modules: {
                    toolbar: [
                        ["bold", "italic", "underline", "strike"],
                        [{ list: "ordered" }, { list: "bullet" }],
                        [{ header: [1, 2, 3, false] }],
                        ["clean"],
                    ],
                },
                theme: "snow",
            },
            // Modal states
            showSubmitModal: false,
            showBackModal: false,
            // ✅ Modal sukses baru
            showSuccessModal: false,
            successMessage: "",
        };
    },
    computed: {
        currentPreviewSrc() {
            if (this.previewUrl) return this.previewUrl;
            if (this.oldAttachment) return this.storageUrl + this.oldAttachment;
            return null;
        },
        youtubeEmbedUrl() {
            if (!this.form.youtube_url) return null;
            const regExp =
                /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/;
            const match = this.form.youtube_url.match(regExp);
            return match && match[2].length === 11
                ? `https://www.youtube.com/embed/${match[2]}`
                : null;
        },
        fileName() {
            if (this.form.attachment) return this.form.attachment.name;
            if (this.oldAttachment) return this.oldAttachment.split("/").pop();
            return "Tidak ada file";
        },
        isImage() {
            const src = this.currentPreviewSrc?.toLowerCase() || "";
            return src.match(/\.(jpg|jpeg|png|gif|webp)$/i);
        },
        isVideo() {
            const src = this.currentPreviewSrc?.toLowerCase() || "";
            return src.match(/\.(mp4|webm|ogg)$/i);
        },
    },
    mounted() {
        this.fetchPlaylists();
        const id = this.$route.params.id;
        if (id) {
            this.editMode = true;
            this.id = id;
            this.loadData();
        }
    },
    methods: {
        async fetchPlaylists() {
            try {
                const res = await axios.get("/playlists");
                this.playlists = res.data.data || res.data;
            } catch (err) {
                console.error("Gagal mengambil playlist", err);
            }
        },
        async loadData() {
            this.loading = true;
            try {
                const res = await axios.get(`/knowledge/${this.id}`);
                this.form.title = res.data.title;
                this.form.description = res.data.description;
                this.form.playlist_id = res.data.playlist_id || null;

                const attach = res.data.attachment;
                if (
                    attach &&
                    (attach.includes("youtube.com") ||
                        attach.includes("youtu.be"))
                ) {
                    this.form.youtube_url = attach;
                    this.attachmentType = "youtube";
                } else if (attach) {
                    this.oldAttachment = attach;
                    this.attachmentType = "file";
                }
            } catch (err) {
                Swal.fire("Gagal", "Data tidak ditemukan", "error");
                this.$router.push({ name: "admin.knowledge.list" });
            } finally {
                this.loading = false;
            }
        },
        changeAttachmentType(type) {
            if (this.attachmentType === type) return;
            this.attachmentType = type;
        },
        handleFile(e) {
            const file = e.target.files[0];
            if (file) {
                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                this.form.attachment = file;
                this.previewUrl = URL.createObjectURL(file);
                this.oldAttachment = null;
            }
        },
        resetAttachment() {
            this.form.attachment = null;
            this.form.youtube_url = "";
            this.previewUrl = null;
            this.oldAttachment = null;
            const input = document.querySelector(".file-input");
            if (input) input.value = "";
        },
        openSubmitConfirm() {
            this.showSubmitModal = true;
        },
        async proceedSubmit() {
            this.showSubmitModal = false;
            await this.submit();
        },
        openBackConfirm() {
            this.showBackModal = true;
        },
        proceedBack() {
            this.showBackModal = false;
            this.$router.back();
        },
        // ✅ Tutup modal sukses lalu redirect
        closeSuccessModal() {
            this.showSuccessModal = false;
            this.successMessage = "";
            this.$router.push({ name: "admin.knowledge.list" });
        },

        // ── Proses ke backend (tidak diubah) ──
        async submit() {
            this.loading = true;
            const fd = new FormData();
            fd.append("title", this.form.title);
            fd.append("description", this.form.description);
            fd.append("playlist_id", this.form.playlist_id || "");

            if (this.attachmentType === "file") {
                if (this.form.attachment) {
                    fd.append("attachment", this.form.attachment);
                } else if (this.oldAttachment) {
                    fd.append("attachment", this.oldAttachment);
                }
            } else {
                fd.append("attachment", this.form.youtube_url);
            }

            if (this.editMode) fd.append("_method", "PUT");

            try {
                const url = this.editMode
                    ? `/knowledge/${this.id}`
                    : `/knowledge`;
                await axios.post(url, fd, {
                    headers: { "Content-Type": "multipart/form-data" },
                    onUploadProgress: (p) => {
                        if (this.form.attachment) {
                            this.uploadProgress = Math.round(
                                (p.loaded * 100) / p.total,
                            );
                        }
                    },
                });

                // ✅ Ganti Swal success → modal sukses baru
                this.successMessage = this.editMode
                    ? "Data berhasil diperbarui."
                    : "Tutor berhasil diupload.";
                this.showSuccessModal = true;
            } catch (err) {
                console.error(err);
                Swal.fire(
                    "Gagal",
                    "Terjadi kesalahan saat menyimpan data",
                    "error",
                );
            } finally {
                this.loading = false;
                this.uploadProgress = 0;
            }
        },
    },
};
</script>

<style scoped>
.wrapper {
    max-width: 700px;
    margin: 40px auto;
    padding: 30px;
    border-radius: 16px;
    background: white;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    font-family: "Inter", sans-serif;
}
.form-group {
    margin-bottom: 25px;
    display: flex;
    flex-direction: column;
}
label {
    font-weight: 700;
    margin-bottom: 10px;
    display: block;
    color: #1e293b;
}
input,
.select-input {
    width: 100%;
    padding: 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    font-size: 14px;
    box-sizing: border-box;
    outline: none;
    transition: 0.3s;
}
input:focus,
.select-input:focus {
    border-color: #2d6cdf;
}
.select-input {
    background: #fff;
    appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2224%22%20height%3D%2224%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22%2364748b%22%20stroke-width%3D%222%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Cpolyline%20points%3D%226%209%2012%2015%2018%209%22%3E%3C%2Fpolyline%3E%3C%2Fsvg%3E");
    background-repeat: no-repeat;
    background-position: right 1rem center;
    background-size: 1em;
}
.tab-container {
    display: flex;
    gap: 12px;
    margin-bottom: 15px;
}
.tab-btn {
    flex: 1;
    padding: 12px 16px;
    border: 1.5px solid #e2e8f0;
    background: #f8fafc;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    color: #64748b;
    transition: all 0.25s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.tab-btn:hover:not(.active) {
    border-color: #93c5fd;
    color: #2d6cdf;
    background: #eff6ff;
}
.tab-btn.active {
    background: #2d6cdf;
    color: white;
    border-color: #2d6cdf;
    box-shadow: 0 4px 12px rgba(45, 108, 223, 0.25);
}
.tab-btn svg {
    flex-shrink: 0;
    display: block;
}
.preview-container {
    margin-top: 20px;
    padding: 20px;
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    background: #f8fafc;
}
.preview-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}
.btn-remove {
    background: #fee2e2;
    color: #ef4444;
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    cursor: pointer;
    font-weight: 600;
}
.preview-media {
    width: 100%;
    max-height: 350px;
    border-radius: 8px;
    object-fit: contain;
    background: #000;
}
.file-info-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 10px;
}
.file-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.file-text-wrapper {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.filename-text {
    font-weight: 600;
    font-size: 14px;
    color: #1e293b;
}
.file-type-hint {
    font-size: 12px;
    color: #64748b;
}
.btn-row {
    display: flex;
    gap: 15px;
    margin-top: 40px;
}
.btn-primary {
    flex: 2;
    background: #2d6cdf;
    color: white;
    border: none;
    padding: 16px;
    border-radius: 12px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}
.btn-secondary {
    flex: 1;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    padding: 16px;
    border-radius: 12px;
    cursor: pointer;
    font-weight: 600;
}
.upload-status-container {
    display: flex;
    align-items: center;
    gap: 15px;
    background: #f0f9ff;
    padding: 15px;
    border-radius: 12px;
    margin-top: 15px;
    border: 1px solid #bae6fd;
}
.circular-progress {
    width: 50px;
    height: 50px;
}
.circle-bg {
    fill: none;
    stroke: #e0f2fe;
    stroke-width: 3.8;
}
.circle {
    fill: none;
    stroke: #0ea5e9;
    stroke-width: 3.8;
    stroke-linecap: round;
    transition: stroke-dasharray 0.3s ease;
}
.percentage {
    fill: #0369a1;
    font-size: 0.5em;
    font-weight: bold;
    text-anchor: middle;
}
.loader {
    border: 3px solid #f3f3f3;
    border-top: 3px solid #fff;
    border-radius: 50%;
    width: 18px;
    height: 18px;
    animation: spin 1s linear infinite;
}
@keyframes spin {
    0% {
        transform: rotate(0deg);
    }
    100% {
        transform: rotate(360deg);
    }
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

/* ===== Modal Konfirmasi (Submit & Kembali) ===== */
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
    background: #2d6cdf;
}
.btn-confirm-yes--blue:hover:not(:disabled) {
    background: #1d4ed8;
}
.btn-confirm-yes--yellow {
    background: #d97706;
}
.btn-confirm-yes--yellow:hover {
    background: #b45309;
}
.btn-confirm-yes:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.btn-spinner {
    animation: spin 0.8s linear infinite;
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
    transform: rotate(-90deg);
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
