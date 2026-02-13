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
                        @click="changeAttachmentType('file')"
                    >
                        📁 File / Video Device
                    </button>
                    <button
                        type="button"
                        :class="[
                            'tab-btn',
                            { active: attachmentType === 'youtube' },
                        ]"
                        @click="changeAttachmentType('youtube')"
                    >
                        🎬 Link YouTube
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
                            <div v-else class="file-placeholder">
                                <div class="file-info-card">
                                    <span class="file-icon">📄</span>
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
            playlists: [], // Daftar playlist dari API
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
        this.fetchPlaylists(); // Load playlist saat mounted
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
                this.form.playlist_id = res.data.playlist_id || null; // Sinkronkan playlist tutor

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
        confirmBack() {
            Swal.fire({
                title: "Batal?",
                text: "Perubahan belum disimpan!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Ya, Keluar",
            }).then((res) => {
                if (res.isConfirmed) this.$router.back();
            });
        },
        async submit() {
            this.loading = true;
            const fd = new FormData();
            fd.append("title", this.form.title);
            fd.append("description", this.form.description);

            // Kirim playlist_id (jika null, kirim string kosong agar ditangkap nullable oleh backend)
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
                Swal.fire("Berhasil!", "Data tersimpan", "success");
                this.$router.push({ name: "admin.knowledge.list" });
            } catch (err) {
                Swal.fire("Gagal", "Terjadi kesalahan sistem", "error");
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

/* Styling khusus untuk dropdown playlist */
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
    padding: 12px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    transition: 0.3s;
}
.tab-btn.active {
    background: #2d6cdf;
    color: white;
    border-color: #2d6cdf;
    box-shadow: 0 4px 12px rgba(45, 108, 223, 0.2);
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

/* Progress bar style */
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
</style>
