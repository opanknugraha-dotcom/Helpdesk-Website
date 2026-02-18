<template>
    <div class="wrapper">
        <h2>{{ editMode ? "Edit Tutor" : "Upload Tutor" }}</h2>

        <form @submit.prevent="submit">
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
                        @click="attachmentType = 'file'"
                    >
                        <!-- Folder Icon -->
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M3 7C3 5.89543 3.89543 5 5 5H10.5858C10.851 5 11.1054 5.10536 11.2929 5.29289L12.7071 6.70711C12.8946 6.89464 13.149 7 13.4142 7H19C20.1046 7 21 7.89543 21 9V18C21 19.1046 20.1046 20 19 20H5C3.89543 20 3 19.1046 3 18V7Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        File / Video Device
                    </button>
                    <button
                        type="button"
                        :class="[
                            'tab-btn',
                            { active: attachmentType === 'youtube' },
                        ]"
                        @click="attachmentType = 'youtube'"
                    >
                        <!-- Link Icon -->
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M10 13C10.4295 13.5741 10.9774 14.0492 11.6066 14.3929C12.2357 14.7367 12.9315 14.9411 13.6467 14.9923C14.3618 15.0435 15.0796 14.9403 15.7513 14.6897C16.4231 14.4392 17.0331 14.047 17.54 13.54L20.54 10.54C21.4508 9.59699 21.9548 8.33397 21.9434 7.02299C21.932 5.71201 21.4061 4.45794 20.4791 3.5309C19.5521 2.60386 18.298 2.07802 16.987 2.06663C15.676 2.05523 14.413 2.55921 13.47 3.46997L11.75 5.17997" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M14 11C13.5705 10.4259 13.0226 9.95083 12.3934 9.60706C11.7643 9.26329 11.0685 9.05889 10.3533 9.00768C9.63816 8.95646 8.92037 9.05969 8.24864 9.31025C7.5769 9.5608 6.96689 9.953 6.46001 10.46L3.46001 13.46C2.54917 14.403 2.04519 15.666 2.05659 16.977C2.06798 18.288 2.59383 19.5421 3.52087 20.4691C4.4479 21.3961 5.70198 21.922 7.01296 21.9334C8.32394 21.9448 9.58696 21.4408 10.53 20.53L12.24 18.82" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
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
                        <p class="preview-label">Preview Lampiran:</p>
                        <button
                            v-if="previewUrl || form.youtube_url"
                            type="button"
                            class="btn-remove"
                            @click="resetAttachment"
                        >
                            Hapus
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
                            >
                            </iframe>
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
                            <div
                                v-else-if="currentPreviewSrc"
                                class="file-placeholder"
                            >
                                <a
                                    :href="currentPreviewSrc"
                                    target="_blank"
                                    class="file-link-wrapper"
                                >
                                    <div class="file-info-card">
                                        <!-- File Doc SVG Icon (menggantikan emoji 📄) -->
                                        <span class="file-icon">
                                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#2d6cdf" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M14 2V8H20" stroke="#2d6cdf" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M16 13H8" stroke="#2d6cdf" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M16 17H8" stroke="#2d6cdf" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M10 9H9H8" stroke="#2d6cdf" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </span>
                                        <div class="file-text-wrapper">
                                            <span class="filename-text">{{
                                                fileName
                                            }}</span>
                                            <small class="file-type-hint"
                                                >Klik untuk melihat
                                                dokumen</small
                                            >
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="btn-row">
                <button type="submit" class="btn-primary" :disabled="loading">
                    <span
                        v-if="loading && uploadProgress === 0"
                        class="loader"
                    ></span>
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
                    @click="confirmBack"
                    :disabled="loading"
                >
                    Kembali
                </button>
            </div>
        </form>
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
        };
    },
    computed: {
        currentPreviewSrc() {
            if (this.previewUrl) return this.previewUrl;
            if (this.oldAttachment && !this.oldAttachment.startsWith("http"))
                return this.storageUrl + this.oldAttachment;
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
            return "";
        },
        isImage() {
            const src = this.currentPreviewSrc?.toLowerCase() || "";
            return (
                src.match(/\.(jpg|jpeg|png|gif|webp)$/) ||
                this.form.attachment?.type.startsWith("image/")
            );
        },
        isVideo() {
            const src = this.currentPreviewSrc?.toLowerCase() || "";
            return (
                src.match(/\.(mp4|webm|ogg)$/) ||
                this.form.attachment?.type.startsWith("video/")
            );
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
                console.error("Gagal mengambil playlist:", err);
            }
        },
        async loadData() {
            this.loading = true;
            try {
                const res = await axios.get(`/knowledge/${this.id}`);
                this.form.title = res.data.title;
                this.form.description = res.data.description;
                this.form.playlist_id = res.data.playlist_id || null; 

                if (
                    res.data.attachment &&
                    (res.data.attachment.includes("youtube.com") ||
                        res.data.attachment.includes("youtu.be"))
                ) {
                    this.form.youtube_url = res.data.attachment;
                    this.attachmentType = "youtube";
                } else {
                    this.oldAttachment = res.data.attachment;
                    this.attachmentType = "file";
                }
            } catch (err) {
                Swal.fire({
                    icon: "error",
                    title: "Gagal",
                    text: "Data tidak ditemukan!",
                });
                this.$router.push({ name: "admin.knowledge.list" });
            } finally {
                this.loading = false;
            }
        },
        handleFile(e) {
            const file = e.target.files[0];
            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            if (file) {
                this.form.attachment = file;
                this.previewUrl = URL.createObjectURL(file);
                this.form.youtube_url = "";
            }
        },
        resetAttachment() {
            this.form.attachment = null;
            this.form.youtube_url = "";
            this.previewUrl = null;
            const input = document.querySelector(".file-input");
            if (input) input.value = "";
        },
        confirmBack() {
            Swal.fire({
                title: "Konfirmasi",
                text: "Perubahan belum disimpan!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#2d6cdf",
                confirmButtonText: "Ya, Kembali",
            }).then((result) => {
                if (result.isConfirmed)
                    this.$router.push({ name: "admin.knowledge.list" });
            });
        },
        async submit() {
            if (this.loading) return;
            const result = await Swal.fire({
                title: "Simpan Data?",
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#2d6cdf",
                confirmButtonText: "Ya, Simpan",
            });
            if (!result.isConfirmed) return;

            this.loading = true;
            const fd = new FormData();
            fd.append("title", this.form.title);
            fd.append("description", this.form.description);

            if (this.form.playlist_id) {
                fd.append("playlist_id", this.form.playlist_id);
            } else {
                fd.append("playlist_id", "");
            }

            if (this.attachmentType === "file" && this.form.attachment) {
                fd.append("attachment", this.form.attachment);
            } else if (
                this.attachmentType === "youtube" &&
                this.form.youtube_url
            ) {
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
                        if (this.attachmentType === "file") {
                            this.uploadProgress = Math.round(
                                (p.loaded * 100) / p.total,
                            );
                        }
                    },
                });
                await Swal.fire({
                    icon: "success",
                    title: "Berhasil!",
                    timer: 1500,
                    showConfirmButton: false,
                });
                this.$router.push({ name: "admin.knowledge.list" });
            } catch (err) {
                Swal.fire({
                    icon: "error",
                    title: "Gagal",
                    text: err.response?.data?.message || "Error saat upload.",
                });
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
    max-width: 600px;
    margin: 40px auto;
    padding: 20px;
    border: 1px solid #eee;
    border-radius: 12px;
    background: white;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    font-family: "Inter", sans-serif;
}
.form-group {
    margin-bottom: 20px;
    display: flex;
    flex-direction: column;
}
label {
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
}
input,
.select-input {
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    transition: 0.3s;
}
input:focus,
.select-input:focus {
    border-color: #2d6cdf;
}

.select-input {
    background-color: #fff;
    cursor: pointer;
}

.tab-container {
    display: flex;
    gap: 10px;
    margin-bottom: 12px;
}
.tab-btn {
    flex: 1;
    padding: 10px 14px;
    border: 1px solid #ddd;
    background: #f8fafc;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    color: #64748b;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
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
}
.tab-btn svg {
    flex-shrink: 0;
    display: block;
}

.input-section {
    margin-top: 5px;
}
.youtube-input {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #cbd5e1;
}

.upload-status-container {
    display: flex;
    align-items: center;
    gap: 20px;
    background: #f0f7ff;
    padding: 15px;
    border-radius: 12px;
    margin: 15px 0;
    border: 1px solid #d0e4ff;
}
.circular-progress {
    width: 60px;
    height: 60px;
}
.circular-chart {
    display: block;
    margin: 0 auto;
    max-width: 100%;
    max-height: 100%;
}
.circle-bg {
    fill: none;
    stroke: #e2e8f0;
    stroke-width: 3.8;
}
.circle {
    fill: none;
    stroke: #2d6cdf;
    stroke-width: 3.8;
    stroke-linecap: round;
    transition: stroke-dasharray 0.3s ease;
}
.percentage {
    fill: #2d6cdf;
    font-size: 0.5em;
    font-weight: bold;
    text-anchor: middle;
}
.status-text {
    display: flex;
    flex-direction: column;
}
.status-text strong {
    color: #2d6cdf;
    font-size: 14px;
}
.status-text small {
    color: #64748b;
    font-size: 12px;
}

.editor-container {
    background: white;
    border-radius: 8px;
}
.custom-quill {
    min-height: 200px;
    border-bottom-left-radius: 8px;
    border-bottom-right-radius: 8px;
}
:deep(.ql-toolbar) {
    border-top-left-radius: 8px;
    border-top-right-radius: 8px;
    border-color: #ddd !important;
}
:deep(.ql-container) {
    border-bottom-left-radius: 8px;
    border-bottom-right-radius: 8px;
    border-color: #ddd !important;
    font-size: 14px;
}

.preview-container {
    margin-top: 15px;
    padding: 15px;
    border: 2px dashed #cbd5e1;
    border-radius: 10px;
    background-color: #f8fafc;
}
.preview-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}
.preview-label {
    font-size: 13px;
    font-weight: bold;
    color: #64748b;
    margin: 0;
}
.btn-remove {
    background: #fee2e2;
    color: #ef4444;
    border: none;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 11px;
    cursor: pointer;
}
.preview-media {
    max-width: 100%;
    max-height: 300px;
    display: block;
    margin: 0 auto;
    border-radius: 6px;
    object-fit: contain;
}
.video-container {
    position: relative;
    padding-bottom: 56.25%;
    height: 0;
    overflow: hidden;
    border-radius: 8px;
}
.video-container iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}
.file-info-card {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    padding: 12px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}
.file-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.file-link-wrapper {
    text-decoration: none;
    color: inherit;
}
.filename-text {
    font-weight: 600;
    font-size: 14px;
    color: #1e293b;
    display: block;
}
.file-type-hint {
    font-size: 12px;
    color: #64748b;
}

.btn-row {
    display: flex;
    gap: 12px;
    margin-top: 30px;
}
.btn-primary {
    background: #2d6cdf;
    color: white;
    border: none;
    padding: 14px;
    border-radius: 8px;
    flex: 2;
    font-weight: bold;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.btn-primary:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}
.btn-secondary {
    background: #f8f9fa;
    border: 1px solid #ddd;
    padding: 14px;
    border-radius: 8px;
    flex: 1;
    cursor: pointer;
    transition: 0.2s;
}
.btn-secondary:hover {
    background: #f1f5f9;
}

.loader {
    border: 2px solid #f3f3f3;
    border-top: 2px solid #2d6cdf;
    border-radius: 50%;
    width: 14px;
    height: 14px;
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
</style>