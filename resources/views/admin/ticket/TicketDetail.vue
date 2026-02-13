<script setup>
import { ref, onMounted, computed, nextTick } from "vue";
import { useTicketStore } from "@/stores/ticket";
import { storeToRefs } from "pinia";
import Swal from "sweetalert2";
import { DateTime } from "luxon";
import { useRoute, useRouter } from "vue-router";
import feather from "feather-icons";

const route = useRoute();
const router = useRouter();
const ticketStore = useTicketStore();
const { loading } = storeToRefs(ticketStore);
const chatContainer = ref(null);

const scrollToBottom = () => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    });
};

const ticket = ref({});
const statusForm = ref({ status: "" });
const replyForm = ref({ content: "" });
const replyAttachments = ref([]);

// Buat URL sekali saja untuk preview
const previewFiles = computed(() =>
    replyAttachments.value.map((file) => ({
        file,
        url: URL.createObjectURL(file),
    })),
);

const handleFileChange = (event) => {
    const files = Array.from(event.target.files);
    replyAttachments.value.push(...files);
    event.target.value = "";
};

const removeAttachment = (index) => {
    // Revoke URL untuk mencegah memory leak
    URL.revokeObjectURL(previewFiles.value[index].url);
    replyAttachments.value.splice(index, 1);
};

const openFilePreview = (item) => {
    const url = item.url;
    const type = item.file.type;

    // Cek apakah file adalah dokumen Office
    const isOfficeDoc =
        type.includes("msword") ||
        type.includes("wordprocessingml") ||
        type.includes("officedocument") ||
        type.includes("excel") ||
        type.includes("spreadsheetml");

    if (isOfficeDoc) {
        const link = document.createElement("a");
        link.href = url;
        link.download = item.file.name;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    } else {
        window.open(url, "_blank");
    }
};

const openReplyAttachment = (attachment) => {
    const url = `/storage/${attachment.file_path}`;
    const type = attachment.mime_type;

    console.log("Opening attachment:", { url, type });

    const isOfficeDoc =
        type.includes("msword") ||
        type.includes("wordprocessingml") ||
        type.includes("officedocument") ||
        type.includes("excel") ||
        type.includes("spreadsheetml");

    if (isOfficeDoc) {
        const fullUrl = `${window.location.origin}${url}`;
        const viewerUrl = `https://docs.google.com/gview?url=${encodeURIComponent(fullUrl)}&embedded=true`;
        window.open(viewerUrl, "_blank");
    } else if (type.includes("image") || type.includes("pdf")) {
        window.open(url, "_blank");
    } else if (type.includes("video")) {
        window.open(url, "_blank");
    } else {
        const link = document.createElement("a");
        link.href = url;
        link.download = attachment.file_name;
        link.target = "_blank";
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
};

const fetchTicketDetail = async () => {
    const data = await ticketStore.fetchTicket(route.params.code);
    if (data) {
        ticket.value = data;
        statusForm.value.status = data.status;
        scrollToBottom();
    }
};

const ticketAttachments = computed(() => {
    if (!ticket.value.ticket_replies?.length) return [];
    const ownerId = ticket.value.user?.id;
    if (!ownerId) return [];
    const ownerReplies = ticket.value.ticket_replies.filter(
        (r) =>
            r.user &&
            r.user.id === ownerId &&
            r.attachments &&
            r.attachments.length,
    );
    if (!ownerReplies.length) return [];
    ownerReplies.sort(
        (a, b) => new Date(a.created_at) - new Date(b.created_at),
    );
    return ownerReplies[0].attachments || [];
});

const statusButtonText = computed(() => {
    if (statusForm.value.status === "resolved") return "Complete Ticket";
    if (statusForm.value.status === "rejected") return "Reject Ticket";
    if (statusForm.value.status === "on_progress") return "Set to Progress";
    return "Update Status";
});

const handleStatusSubmit = async () => {
    const result = await Swal.fire({
        title: "Konfirmasi",
        text: `Ubah status tiket menjadi ${statusForm.value.status
            .replace("_", " ")
            .replace(/\b\w/g, (l) => l.toUpperCase())}?`,
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3B82F6",
        cancelButtonColor: "#6B7280",
        confirmButtonText: "Ya, Ubah!",
        cancelButtonText: "Batal",
    });

    if (!result.isConfirmed) return;

    try {
        const updated = await ticketStore.updateTicketStatus(
            route.params.code,
            statusForm.value.status,
        );
        if (updated) ticket.value = updated;

        await Swal.fire({
            icon: "success",
            title: "Berhasil!",
            text: `Status berhasil diubah ke ${statusForm.value.status
                .replace("_", " ")
                .replace(/\b\w/g, (l) => l.toUpperCase())}`,
            timer: 1500,
            showConfirmButton: false,
        });

        router.push({ name: "admin.ticket" });
    } catch (e) {
        Swal.fire({
            icon: "error",
            title: "Error",
            text: e.response?.data?.message || "Gagal update status",
        });
    }
};

const handleReplySubmit = async () => {
    const hasContent =
        replyForm.value.content && replyForm.value.content.trim();
    const hasAttachments = replyAttachments.value.length > 0;

    if (!hasContent && !hasAttachments) {
        Swal.fire(
            "Peringatan",
            "Silakan isi pesan atau lampirkan file",
            "warning",
        );
        return;
    }

    const formData = new FormData();

    if (hasContent) {
        formData.append("content", replyForm.value.content.trim());
    }

    replyAttachments.value.forEach((file) =>
        formData.append("attachments[]", file),
    );

    if (statusForm.value.status) {
        formData.append("status", statusForm.value.status);
    }

    try {
        Swal.fire({
            title: "Mengirim...",
            text: "Mohon tunggu",
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            },
        });

        await ticketStore.addTicketReply(route.params.code, formData);

        replyForm.value.content = "";
        replyAttachments.value = [];

        await Swal.fire({
            icon: "success",
            title: "Berhasil!",
            text: "Balasan berhasil dikirim",
            timer: 1500,
            showConfirmButton: false,
        });

        await fetchTicketDetail();
        scrollToBottom();
    } catch (e) {
        Swal.fire(
            "Error",
            e.response?.data?.message || "Gagal mengirim reply",
            "error",
        );
    }
};

const goBack = () => {
    router.push({ name: "admin.ticket" });
};

onMounted(() => {
    fetchTicketDetail();
    feather.replace();
});
</script>

<template>
    <div class="p-6">
        <button
            @click="goBack"
            class="mb-6 flex items-center text-gray-600 hover:text-blue-600 transition-colors font-medium"
        >
            <i data-feather="arrow-left" class="w-4 h-4 mr-2"></i>
            Kembali ke Daftar Tiket
        </button>

        <!-- Ticket Detail Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Left: Ticket Info -->
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">
                            {{ ticket?.title || "Loading..." }}
                        </h3>
                        <div class="text-[13px] text-gray-400 mt-1 mb-4">
                            Reported by
                            <span class="font-semibold text-gray-600">{{
                                ticket?.user?.name || "-"
                            }}</span>
                        </div>
                        <p
                            class="mt-4 text-sm text-gray-600 whitespace-pre-line border-t pt-4"
                        >
                            {{ ticket?.description || "-" }}
                        </p>
                        <!-- Ticket-level Attachments -->
                        <div v-if="ticketAttachments.length" class="mt-4">
                            <h5 class="text-sm font-medium text-gray-700 mb-2">
                                Lampiran
                            </h5>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div
                                    v-for="att in ticketAttachments"
                                    :key="att.id"
                                    class="flex items-center p-2 bg-white border border-gray-200 rounded transition hover:bg-gray-50 cursor-pointer"
                                    @click="openReplyAttachment(att)"
                                >
                                    <div
                                        class="w-12 h-12 flex-shrink-0 flex items-center justify-center bg-gray-100 rounded overflow-hidden"
                                    >
                                        <template
                                            v-if="
                                                att.mime_type.includes('image')
                                            "
                                        >
                                            <img
                                                :src="`/storage/${att.file_path}`"
                                                class="object-cover w-full h-full"
                                            />
                                        </template>
                                        <template
                                            v-else-if="
                                                att.mime_type.includes('pdf')
                                            "
                                        >
                                            <div
                                                class="bg-red-500 text-white text-[9px] font-bold px-1 py-0.5 rounded"
                                            >
                                                PDF
                                            </div>
                                        </template>
                                        <template
                                            v-else-if="
                                                att.mime_type.includes(
                                                    'msword',
                                                ) ||
                                                att.mime_type.includes(
                                                    'wordprocessingml',
                                                )
                                            "
                                        >
                                            <div
                                                class="bg-blue-600 text-white text-[9px] font-bold px-1 py-0.5 rounded"
                                            >
                                                DOC
                                            </div>
                                        </template>
                                        <template
                                            v-else-if="
                                                att.mime_type.includes(
                                                    'excel',
                                                ) ||
                                                att.mime_type.includes(
                                                    'spreadsheet',
                                                )
                                            "
                                        >
                                            <div
                                                class="bg-green-600 text-white text-[9px] font-bold px-1 py-0.5 rounded"
                                            >
                                                XLS
                                            </div>
                                        </template>
                                        <template
                                            v-else-if="
                                                att.mime_type.includes('video')
                                            "
                                        >
                                            <i
                                                data-feather="video"
                                                class="w-4 h-4 text-blue-500"
                                            ></i>
                                        </template>
                                        <template v-else>
                                            <i
                                                data-feather="file"
                                                class="w-4 h-4 text-gray-400"
                                            ></i>
                                        </template>
                                    </div>
                                    <div class="ml-3 min-w-0 flex-1">
                                        <p
                                            class="text-sm font-medium text-gray-700 truncate"
                                        >
                                            {{ att.file_name }}
                                        </p>
                                        <p class="text-xs text-gray-400">
                                            {{
                                                (att.file_size / 1024).toFixed(
                                                    1,
                                                )
                                            }}
                                            KB
                                        </p>
                                    </div>
                                    <i
                                        data-feather="download"
                                        class="w-4 h-4 text-gray-400 ml-2"
                                    ></i>
                                </div>
                            </div>
                        </div>
                        <div class="mt-6">
                            <div class="flex items-center space-x-3">
                                <span
                                    class="px-3 py-1 text-xs font-medium rounded-lg"
                                    :class="{
                                        'text-blue-700 bg-blue-100':
                                            ticket?.status === 'pending',
                                        'text-yellow-700 bg-yellow-100':
                                            ticket?.status === 'on_progress',
                                        'text-green-700 bg-green-100':
                                            ticket?.status === 'resolved',
                                        'text-red-700 bg-red-100':
                                            ticket?.status === 'rejected',
                                    }"
                                >
                                    {{
                                        ticket?.status
                                            ? ticket?.status.replace("_", " ")
                                            : ""
                                    }}
                                </span>
                                <span
                                    class="px-3 py-1 text-xs font-medium rounded-lg"
                                    :class="{
                                        'text-red-700 bg-red-100':
                                            ticket?.priority === 'high',
                                        'text-yellow-700 bg-yellow-100':
                                            ticket?.priority === 'medium',
                                        'text-green-700 bg-green-100':
                                            ticket?.priority === 'low',
                                    }"
                                >
                                    {{ ticket?.priority }}
                                </span>
                            </div>
                            <div
                                v-if="ticket?.completed_by"
                                class="mt-3 text-[12px] text-gray-500 italic"
                            >
                                <span v-if="ticket?.status === 'resolved'">
                                    Completed by
                                    <span class="font-bold text-green-600">{{
                                        ticket.completed_by.name
                                    }}</span>
                                </span>
                                <span v-else-if="ticket?.status === 'rejected'">
                                    Rejected by
                                    <span class="font-bold text-red-600">{{
                                        ticket.completed_by.name
                                    }}</span>
                                </span>
                                <span
                                    v-else-if="ticket?.status === 'on_progress'"
                                >
                                    Updated to Progress by
                                    <span class="font-bold text-yellow-600">{{
                                        ticket.completed_by.name
                                    }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Status Update -->
                    <div
                        class="flex flex-col items-end justify-start space-y-4"
                    >
                        <div class="w-full max-w-xs">
                            <label
                                class="text-[11px] font-bold text-gray-400 uppercase mb-1 block"
                                >Change Status</label
                            >
                            <select
                                v-model="statusForm.status"
                                class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm"
                            >
                                <!-- hanya muncul kalau status memang pending -->
                                <option
                                    v-if="ticket?.status === 'pending'"
                                    value="pending"
                                    disabled
                                >
                                    Pending
                                </option>

                                <option value="on_progress">On Progress</option>
                                <option value="resolved">Resolved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <button
                            @click="handleStatusSubmit"
                            :disabled="loading"
                            class="px-5 py-2.5 bg-blue-600 text-white rounded-lg text-sm font-semibold flex items-center"
                        >
                            <i
                                data-feather="check-circle"
                                class="w-4 h-4 mr-2"
                            ></i>
                            <span>{{ statusButtonText }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ticket Discussion -->
        <div
            class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden"
        >
            <div class="bg-gray-50 px-6 py-3 border-b border-gray-100">
                <h4 class="text-xs font-bold text-gray-500 uppercase">
                    Ticket Discussion
                </h4>
            </div>

            <!-- Discussion Replies -->
            <div
                ref="chatContainer"
                class="px-6 py-4 space-y-4 max-h-[500px] overflow-y-auto bg-gray-50"
            >
                <div
                    v-for="reply in ticket.ticket_replies"
                    :key="reply.id"
                    class="flex"
                    :class="
                        reply.user.role === 'admin'
                            ? 'justify-end'
                            : 'justify-start'
                    "
                >
                    <!-- User Message (Left) -->
                    <div
                        v-if="reply.user.role !== 'admin'"
                        class="flex items-start space-x-3 max-w-[75%]"
                    >
                        <!-- Avatar -->
                        <img
                            :src="`https://ui-avatars.com/api/?name=${reply.user.name}&background=0D8ABC&color=fff`"
                            class="w-8 h-8 rounded-full flex-shrink-0"
                        />

                        <!-- Message Bubble -->
                        <div class="flex-1">
                            <div class="flex items-center space-x-2 mb-1">
                                <h4 class="text-xs font-semibold text-gray-700">
                                    {{ reply.user.name }}
                                </h4>
                                <span class="text-[10px] text-gray-400">
                                    {{
                                        reply.created_at
                                            ? DateTime.fromISO(
                                                  reply.created_at,
                                              ).toFormat("HH:mm")
                                            : "-"
                                    }}
                                </span>
                            </div>

                            <!-- Content -->
                            <div
                                class="bg-gray-100 rounded-2xl rounded-tl-none px-4 py-2.5"
                            >
                                <p
                                    v-if="reply.content"
                                    class="text-sm text-gray-800 whitespace-pre-line"
                                >
                                    {{ reply.content }}
                                </p>

                                <!-- Attachments -->
                                <div
                                    v-if="reply.attachments?.length"
                                    class="mt-2 space-y-2"
                                >
                                    <div
                                        v-for="attachment in reply.attachments"
                                        :key="attachment.id"
                                        class="flex items-center p-2 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-all cursor-pointer"
                                        @click="openReplyAttachment(attachment)"
                                    >
                                        <!-- Icon -->
                                        <div
                                            class="flex-shrink-0 w-8 h-8 flex items-center justify-center bg-gray-100 rounded overflow-hidden"
                                        >
                                            <template
                                                v-if="
                                                    attachment.mime_type.includes(
                                                        'image',
                                                    )
                                                "
                                            >
                                                <img
                                                    :src="`/storage/${attachment.file_path}`"
                                                    class="object-cover w-full h-full"
                                                />
                                            </template>
                                            <template
                                                v-else-if="
                                                    attachment.mime_type.includes(
                                                        'pdf',
                                                    )
                                                "
                                            >
                                                <div
                                                    class="bg-red-500 text-white text-[9px] font-bold px-1 py-0.5 rounded"
                                                >
                                                    PDF
                                                </div>
                                            </template>
                                            <template
                                                v-else-if="
                                                    attachment.mime_type.includes(
                                                        'msword',
                                                    ) ||
                                                    attachment.mime_type.includes(
                                                        'wordprocessingml',
                                                    )
                                                "
                                            >
                                                <div
                                                    class="bg-blue-600 text-white text-[9px] font-bold px-1 py-0.5 rounded"
                                                >
                                                    DOC
                                                </div>
                                            </template>
                                            <template
                                                v-else-if="
                                                    attachment.mime_type.includes(
                                                        'excel',
                                                    ) ||
                                                    attachment.mime_type.includes(
                                                        'spreadsheet',
                                                    )
                                                "
                                            >
                                                <div
                                                    class="bg-green-600 text-white text-[9px] font-bold px-1 py-0.5 rounded"
                                                >
                                                    XLS
                                                </div>
                                            </template>
                                            <template
                                                v-else-if="
                                                    attachment.mime_type.includes(
                                                        'video',
                                                    )
                                                "
                                            >
                                                <i
                                                    data-feather="video"
                                                    class="w-4 h-4 text-blue-500"
                                                ></i>
                                            </template>
                                            <template v-else>
                                                <i
                                                    data-feather="file"
                                                    class="w-4 h-4 text-gray-400"
                                                ></i>
                                            </template>
                                        </div>

                                        <!-- File Info -->
                                        <div class="ml-2 flex-1 min-w-0">
                                            <p
                                                class="text-[11px] font-medium text-gray-700 truncate"
                                            >
                                                {{ attachment.file_name }}
                                            </p>
                                            <p class="text-[9px] text-gray-400">
                                                {{
                                                    (
                                                        attachment.file_size /
                                                        1024
                                                    ).toFixed(1)
                                                }}
                                                KB
                                            </p>
                                        </div>

                                        <!-- Download Icon -->
                                        <i
                                            data-feather="download"
                                            class="w-3.5 h-3.5 text-gray-400 ml-2 flex-shrink-0"
                                        ></i>
                                    </div>
                                </div>
                            </div>

                            <span class="text-[9px] text-gray-400 mt-1 block">
                                {{
                                    reply.created_at
                                        ? DateTime.fromISO(
                                              reply.created_at,
                                          ).toFormat("dd MMM yyyy")
                                        : ""
                                }}
                            </span>
                        </div>
                    </div>

                    <!-- Admin Message (Right) -->
                    <div
                        v-else
                        class="flex items-start space-x-3 max-w-[75%] flex-row-reverse"
                    >
                        <!-- Avatar -->
                        <img
                            :src="`https://ui-avatars.com/api/?name=${reply.user.name}&background=3B82F6&color=fff`"
                            class="w-8 h-8 rounded-full flex-shrink-0"
                        />

                        <!-- Message Bubble -->
                        <div class="flex-1">
                            <div
                                class="flex items-center justify-end space-x-2 mb-1"
                            >
                                <span class="text-[10px] text-gray-400">
                                    {{
                                        reply.created_at
                                            ? DateTime.fromISO(
                                                  reply.created_at,
                                              ).toFormat("HH:mm")
                                            : "-"
                                    }}
                                </span>
                                <h4 class="text-xs font-semibold text-gray-700">
                                    {{ reply.user.name }}
                                </h4>
                            </div>

                            <!-- Content -->
                            <div
                                class="bg-blue-600 text-white rounded-2xl rounded-tr-none px-4 py-2.5"
                            >
                                <p
                                    v-if="reply.content"
                                    class="text-sm whitespace-pre-line"
                                >
                                    {{ reply.content }}
                                </p>

                                <!-- Attachments -->
                                <div
                                    v-if="reply.attachments?.length"
                                    class="mt-2 space-y-2"
                                >
                                    <div
                                        v-for="attachment in reply.attachments"
                                        :key="attachment.id"
                                        class="flex items-center p-2 bg-blue-500 bg-opacity-40 border border-blue-400 border-opacity-30 rounded-lg hover:bg-opacity-60 transition-all cursor-pointer"
                                        @click="openReplyAttachment(attachment)"
                                    >
                                        <!-- Icon -->
                                        <div
                                            class="flex-shrink-0 w-8 h-8 flex items-center justify-center bg-white bg-opacity-20 rounded overflow-hidden"
                                        >
                                            <template
                                                v-if="
                                                    attachment.mime_type.includes(
                                                        'image',
                                                    )
                                                "
                                            >
                                                <img
                                                    :src="`/storage/${attachment.file_path}`"
                                                    class="object-cover w-full h-full"
                                                />
                                            </template>
                                            <template
                                                v-else-if="
                                                    attachment.mime_type.includes(
                                                        'pdf',
                                                    )
                                                "
                                            >
                                                <div
                                                    class="bg-red-500 text-white text-[9px] font-bold px-1 py-0.5 rounded"
                                                >
                                                    PDF
                                                </div>
                                            </template>
                                            <template
                                                v-else-if="
                                                    attachment.mime_type.includes(
                                                        'msword',
                                                    ) ||
                                                    attachment.mime_type.includes(
                                                        'wordprocessingml',
                                                    )
                                                "
                                            >
                                                <div
                                                    class="bg-white text-blue-600 text-[9px] font-bold px-1 py-0.5 rounded"
                                                >
                                                    DOC
                                                </div>
                                            </template>
                                            <template
                                                v-else-if="
                                                    attachment.mime_type.includes(
                                                        'excel',
                                                    ) ||
                                                    attachment.mime_type.includes(
                                                        'spreadsheet',
                                                    )
                                                "
                                            >
                                                <div
                                                    class="bg-green-600 text-white text-[9px] font-bold px-1 py-0.5 rounded"
                                                >
                                                    XLS
                                                </div>
                                            </template>
                                            <template
                                                v-else-if="
                                                    attachment.mime_type.includes(
                                                        'video',
                                                    )
                                                "
                                            >
                                                <i
                                                    data-feather="video"
                                                    class="w-4 h-4 text-white"
                                                ></i>
                                            </template>
                                            <template v-else>
                                                <i
                                                    data-feather="file"
                                                    class="w-4 h-4 text-white"
                                                ></i>
                                            </template>
                                        </div>

                                        <!-- File Info -->
                                        <div class="ml-2 flex-1 min-w-0">
                                            <p
                                                class="text-[11px] font-medium text-white truncate"
                                            >
                                                {{ attachment.file_name }}
                                            </p>
                                            <p class="text-[9px] text-blue-100">
                                                {{
                                                    (
                                                        attachment.file_size /
                                                        1024
                                                    ).toFixed(1)
                                                }}
                                                KB
                                            </p>
                                        </div>

                                        <!-- Download Icon -->
                                        <i
                                            data-feather="download"
                                            class="w-3.5 h-3.5 text-white ml-2 flex-shrink-0"
                                        ></i>
                                    </div>
                                </div>
                            </div>

                            <span
                                class="text-[9px] text-gray-400 mt-1 block text-right"
                            >
                                {{
                                    reply.created_at
                                        ? DateTime.fromISO(
                                              reply.created_at,
                                          ).toFormat("dd MMM yyyy")
                                        : ""
                                }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reply Form -->
            <div class="p-6 bg-gray-50 border-t border-gray-100">
                <form @submit.prevent="handleReplySubmit" class="space-y-3">
                    <textarea
                        v-model="replyForm.content"
                        rows="4"
                        placeholder="Write your reply..."
                        class="w-full px-4 py-3 border rounded-xl text-sm focus:ring-2 focus:ring-blue-500"
                    ></textarea>

                    <!-- Attachment + Preview -->
                    <div
                        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2"
                    >
                        <!-- Attachment Button -->
                        <label
                            class="inline-flex items-center px-3 py-1 bg-gray-100 text-gray-700 rounded-lg cursor-pointer hover:bg-gray-200 text-sm space-x-1"
                        >
                            <i data-feather="paperclip" class="w-4 h-4"></i>
                            <span>Attach</span>
                            <input
                                type="file"
                                multiple
                                class="hidden"
                                @change="handleFileChange"
                                accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.mp4"
                            />
                        </label>

                        <!-- Send Reply Button -->
                        <button
                            type="submit"
                            :disabled="loading"
                            class="ml-auto px-5 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold"
                        >
                            Send
                        </button>
                    </div>

                    <!-- Preview Files -->
                    <div
                        v-if="previewFiles.length"
                        class="flex flex-wrap gap-3 mt-4"
                    >
                        <div
                            v-for="(item, index) in previewFiles"
                            :key="index"
                            class="relative group flex items-center p-2 pr-8 bg-white border border-gray-200 rounded-lg shadow-sm hover:border-blue-300 transition-all cursor-pointer"
                            style="min-width: 180px; max-width: 240px"
                            @click="openFilePreview(item)"
                        >
                            <div
                                class="flex-shrink-0 w-10 h-10 flex items-center justify-center bg-gray-50 rounded overflow-hidden"
                            >
                                <template
                                    v-if="item.file.type.includes('image')"
                                >
                                    <img
                                        :src="item.url"
                                        class="object-cover w-full h-full"
                                    />
                                </template>
                                <template
                                    v-else-if="item.file.type.includes('pdf')"
                                >
                                    <div
                                        class="bg-red-500 text-white text-[10px] font-bold px-1 py-0.5 rounded"
                                    >
                                        PDF
                                    </div>
                                </template>
                                <template
                                    v-else-if="
                                        item.file.type.includes('msword') ||
                                        item.file.type.includes(
                                            'wordprocessingml',
                                        )
                                    "
                                >
                                    <div
                                        class="bg-blue-600 text-white text-[10px] font-bold px-1 py-0.5 rounded"
                                    >
                                        DOCX
                                    </div>
                                </template>
                                <template
                                    v-else-if="item.file.type.includes('video')"
                                >
                                    <i
                                        data-feather="video"
                                        class="w-5 h-5 text-blue-500"
                                    ></i>
                                </template>
                                <template v-else>
                                    <i
                                        data-feather="file"
                                        class="w-5 h-5 text-gray-400"
                                    ></i>
                                </template>
                            </div>

                            <div class="ml-3 overflow-hidden">
                                <p
                                    class="text-xs font-medium text-gray-700 truncate"
                                >
                                    {{ item.file.name }}
                                </p>
                                <p class="text-[10px] text-gray-400 uppercase">
                                    {{ (item.file.size / 1024).toFixed(1) }} KB
                                </p>
                            </div>

                            <button
                                type="button"
                                class="absolute top-1 right-1 w-5 h-5 flex items-center justify-center bg-gray-100 text-gray-400 rounded-full hover:bg-red-500 hover:text-white transition-colors"
                                @click.stop="removeAttachment(index)"
                            >
                                <span class="leading-none text-lg"
                                    >&times;</span
                                >
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
