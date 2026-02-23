<script setup>
import { onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import { useTicketStore } from "@/stores/ticket";
import { storeToRefs } from "pinia";
import feather from "feather-icons";

const router = useRouter();
const ticketStore = useTicketStore();
const { success, error, loading } = storeToRefs(ticketStore);
const { createTicket } = ticketStore;

const form = ref({
    title: "",
    description: "",
    priority: "",
});

const files = ref([]);
const fileInput = ref(null);

const handleFiles = (e) => {
    const selected = Array.from(e.target.files || []);
    selected.forEach((f) => {
        // create preview only for images
        if (f.type && f.type.startsWith("image/")) {
            f.preview = URL.createObjectURL(f);
        } else {
            f.preview = null;
        }
        files.value.push(f);
    });
    // clear input
    e.target.value = "";
};

const removeFile = (idx) => {
    const f = files.value[idx];
    if (f && f.preview) URL.revokeObjectURL(f.preview);
    files.value.splice(idx, 1);
};

const handleSubmit = async () => {
    try {
        const fd = new FormData();
        fd.append("title", form.value.title);
        fd.append("description", form.value.description);
        fd.append("priority", form.value.priority);
        files.value.forEach((f) => fd.append("attachments[]", f));

        const result = await createTicket(fd);
        // Redirect ke daftar tiket setelah berhasil
        setTimeout(() => {
            router.push({ name: "app.dashboard" });
        }, 800);
    } catch (err) {
        console.error("Error membuat tiket:", err);
    }
};

onMounted(async () => {
    feather.replace();
});
</script>

<template>
    <div class="mb-6">
        <RouterLink
            :to="{ name: 'app.dashboard' }"
            class="inline-flex items-center text-sm text-gray-600 hover:text-gray-800"
        >
            <i data-feather="arrow-left" class="w-4 h-4 mr-2"></i>
            Kembali ke Daftar Tiket
        </RouterLink>
    </div>

    <!-- Success Alert -->
    <div
        class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg flex items-center"
        role="alert"
        v-if="success"
    >
        <i data-feather="check-circle" class="w-5 h-5 mr-2"></i>
        <span>{{ success }}</span>
    </div>

    <!-- Create Ticket Form -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-6 border-b border-gray-100">
            <h1 class="text-2xl font-bold text-gray-800">Buat Tiket Baru</h1>
            <p class="text-sm text-gray-500 mt-1">
                Isi form di bawah ini untuk membuat tiket baru
            </p>
        </div>
        <form @submit.prevent="handleSubmit" class="p-6 space-y-6">
            <!-- Judul Tiket -->
            <div>
                <label
                    for="title"
                    class="block text-sm font-medium text-gray-700 mb-2"
                    >Judul Tiket</label
                >
                <input
                    type="text"
                    id="title"
                    v-model="form.title"
                    placeholder="Contoh: Gangguan Jaringan WiFi"
                    class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                    :class="{ 'border-red-500': error?.title }"
                />
                <div v-if="error?.title" class="flex items-center mt-2">
                    <p class="text-xs text-red-500">
                        {{
                            Array.isArray(error.title)
                                ? error.title[0]
                                : error.title
                        }}
                    </p>
                </div>
            </div>

            <!-- Lampiran -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2"
                    >Lampiran</label
                >
                <div class="flex items-center space-x-4">
                    <button
                        type="button"
                        @click="fileInput && fileInput.click()"
                        class="px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-50 inline-flex items-center"
                    >
                        <i
                            data-feather="paperclip"
                            class="w-4 h-4 inline-block mr-2"
                        ></i>
                        Pilih Lampiran
                    </button>
                    <div class="text-sm text-gray-600">
                        {{
                            files.length
                                ? files.length + " file terpilih"
                                : "Choose Files"
                        }}
                    </div>
                    <input
                        ref="fileInput"
                        type="file"
                        multiple
                        @change="handleFiles"
                        accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt"
                        class="hidden"
                    />
                </div>
                <p class="text-xs text-gray-500 mt-2">
                    Unggah JPG, PNG, PDF, MP4, DOCX, dll. Maks 10MB per file.
                </p>

                <div
                    class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-4"
                    v-if="files.length"
                >
                    <div
                        v-for="(f, idx) in files"
                        :key="idx"
                        class="border rounded p-2 text-center"
                    >
                        <div
                            v-if="f.preview"
                            class="h-24 overflow-hidden rounded"
                        >
                            <img
                                :src="f.preview"
                                class="w-full h-24 object-cover"
                                :alt="f.name"
                            />
                        </div>
                        <div
                            v-else
                            class="h-24 flex items-center justify-center text-sm text-gray-600"
                        >
                            <i data-feather="file" class="w-6 h-6"></i>
                        </div>
                        <p class="text-xs truncate mt-2">{{ f.name }}</p>
                        <div class="mt-2 flex items-center justify-center">
                            <button
                                type="button"
                                @click="removeFile(idx)"
                                class="text-xs text-red-600 hover:underline"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="error?.attachments" class="mt-2">
                    <p class="text-xs text-red-500">
                        {{
                            Array.isArray(error.attachments)
                                ? error.attachments[0]
                                : error.attachments
                        }}
                    </p>
                </div>
            </div>

            <!-- Deskripsi -->
            <div>
                <label
                    for="description"
                    class="block text-sm font-medium text-gray-700 mb-2"
                    >Deskripsi Masalah</label
                >
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="6"
                    placeholder="Jelaskan masalah Anda secara detail. Sertakan informasi seperti:&#10;- Kapan masalah mulai terjadi&#10;- Apa yang sudah Anda coba&#10;- Dampak masalah terhadap pekerjaan"
                    class="w-full px-4 py-3 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                    :class="{ 'border-red-500': error?.description }"
                ></textarea>
                <div v-if="error?.description" class="flex items-center mt-2">
                    <p class="text-xs text-red-500">
                        {{
                            Array.isArray(error.description)
                                ? error.description[0]
                                : error.description
                        }}
                    </p>
                </div>
            </div>

            <!-- Prioritas -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2"
                    >Prioritas</label
                >
                <div class="grid grid-cols-3 gap-4">
                    <label
                        class="relative flex cursor-pointer rounded-lg border"
                        :class="[
                            form.priority === 'low'
                                ? 'border-green-200 bg-green-50'
                                : 'border-gray-200',
                        ]"
                    >
                        <input
                            type="radio"
                            v-model="form.priority"
                            value="low"
                            class="sr-only"
                        />
                        <div
                            class="flex w-full items-center justify-between p-4"
                        >
                            <div class="flex items-center">
                                <div class="text-sm">
                                    <p class="font-medium text-gray-900">
                                        Rendah
                                    </p>
                                    <p class="text-gray-500">Tidak mendesak</p>
                                </div>
                            </div>
                            <div
                                class="shrink-0 text-green-600"
                                v-show="form.priority === 'low'"
                            >
                                <i
                                    data-feather="check-circle"
                                    class="w-6 h-6"
                                ></i>
                            </div>
                        </div>
                    </label>
                    <label
                        class="relative flex cursor-pointer rounded-lg border"
                        :class="[
                            form.priority === 'medium'
                                ? 'border-yellow-200 bg-yellow-50'
                                : 'border-gray-200',
                        ]"
                    >
                        <input
                            type="radio"
                            v-model="form.priority"
                            value="medium"
                            class="sr-only"
                        />
                        <div
                            class="flex w-full items-center justify-between p-4"
                        >
                            <div class="flex items-center">
                                <div class="text-sm">
                                    <p class="font-medium text-gray-900">
                                        Sedang
                                    </p>
                                    <p class="text-gray-500">Normal</p>
                                </div>
                            </div>
                            <div
                                class="shrink-0 text-yellow-600"
                                v-show="form.priority === 'medium'"
                            >
                                <i
                                    data-feather="check-circle"
                                    class="w-6 h-6"
                                ></i>
                            </div>
                        </div>
                    </label>
                    <label
                        class="relative flex cursor-pointer rounded-lg border"
                        :class="[
                            form.priority === 'high'
                                ? 'border-red-200 bg-red-50'
                                : 'border-gray-200',
                        ]"
                    >
                        <input
                            type="radio"
                            v-model="form.priority"
                            value="high"
                            class="sr-only"
                        />
                        <div
                            class="flex w-full items-center justify-between p-4"
                        >
                            <div class="flex items-center">
                                <div class="text-sm">
                                    <p class="font-medium text-gray-900">
                                        Tinggi
                                    </p>
                                    <p class="text-gray-500">Mendesak</p>
                                </div>
                            </div>
                            <div
                                class="shrink-0 text-red-600"
                                v-show="form.priority === 'high'"
                            >
                                <i
                                    data-feather="check-circle"
                                    class="w-6 h-6"
                                ></i>
                            </div>
                        </div>
                    </label>
                </div>
                <div v-if="error?.priority" class="flex items-center mt-2">
                    <p class="text-xs text-red-500">
                        {{
                            Array.isArray(error.priority)
                                ? error.priority[0]
                                : error.priority
                        }}
                    </p>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end space-x-4">
                <RouterLink
                    :to="{ name: 'app.dashboard' }"
                    class="px-6 py-2 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-50"
                >
                    Batal
                </RouterLink>
                <button
                    type="submit"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700"
                    :disabled="loading"
                >
                    <i
                        data-feather="send"
                        class="w-4 h-4 inline-block mr-2"
                    ></i>
                    {{ loading ? "Mengirim..." : "Kirim Tiket" }}
                </button>
            </div>
        </form>
    </div>
</template>
