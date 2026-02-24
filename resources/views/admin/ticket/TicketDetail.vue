<script setup>
import { ref, onMounted, computed, nextTick, watch } from "vue";
import { useTicketStore } from "@/stores/ticket";
import { useAuthStore } from "@/stores/auth";
import { storeToRefs } from "pinia";
import { DateTime } from "luxon";
import { useRoute, useRouter } from "vue-router";
import feather from "feather-icons";

const route = useRoute();
const router = useRouter();
const ticketStore = useTicketStore();
const authStore = useAuthStore();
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

// ── Modal loading, sukses, error & peringatan custom ──
const showLoadingModal   = ref(false);
const loadingMessage     = ref("Mohon tunggu...");
const showSuccessModal   = ref(false);
const successMessage     = ref("");
const showErrorModal     = ref(false);
const errorMessage       = ref("");
const showWarningModal   = ref(false);
const warningMessage     = ref("");

const closeSuccessModal = () => {
    showSuccessModal.value = false;
    if (_pendingRedirect.value) {
        _pendingRedirect.value = false;
        router.push({ name: "admin.ticket" });
    }
};
const closeErrorModal   = () => { showErrorModal.value   = false; };
const closeWarningModal = () => { showWarningModal.value = false; };

// flag untuk redirect setelah sukses status
const _pendingRedirect = ref(false);

// Formatter Status & Prioritas
const formatStatus = (status) => {
    const map = {
        pending: "Menunggu",
        on_progress: "Diproses",
        resolved: "Selesai",
        rejected: "Dibatalkan",
    };
    return map[status] || status;
};

const formatPriority = (priority) => {
    const map = {
        low: "Mudah",
        medium: "Sedang",
        high: "Tinggi",
    };
    return map[priority] || priority;
};

// ── Modal konfirmasi status ──
const showStatusModal = ref(false);
const openStatusModal = () => { showStatusModal.value = true; };
const cancelStatusModal = () => { showStatusModal.value = false; };
const proceedStatusUpdate = async () => {
    showStatusModal.value = false;
    await doUpdateStatus();
};

const statusModalColor = computed(() => {
    if (statusForm.value.status === "resolved") return "#16a34a";
    if (statusForm.value.status === "rejected") return "#ef4444";
    if (statusForm.value.status === "on_progress") return "#d97706";
    return "#1d4ed8";
});

const statusModalLabel = computed(() => {
    if (statusForm.value.status === "resolved") return "Selesaikan Tiket";
    if (statusForm.value.status === "rejected") return "Tolak Tiket";
    if (statusForm.value.status === "on_progress") return "Proses Tiket";
    return "Perbarui Status";
});

const statusModalText = computed(() => {
    const label = formatStatus(statusForm.value.status);
    return `Status tiket akan diubah menjadi <strong>${label}</strong>.`;
});

const statusModalBtnClass = computed(() => {
    if (statusForm.value.status === "resolved") return "btn-confirm-yes--green";
    if (statusForm.value.status === "rejected") return "btn-confirm-yes--red";
    if (statusForm.value.status === "on_progress") return "btn-confirm-yes--yellow";
    return "btn-confirm-yes--blue";
});

const doUpdateStatus = async () => {
    try {
        loadingMessage.value = "Memperbarui status...";
        showLoadingModal.value = true;
        const updated = await ticketStore.updateTicketStatus(route.params.code, statusForm.value.status);
        if (updated) ticket.value = updated;
        showLoadingModal.value = false;
        successMessage.value = `Status berhasil diubah ke ${formatStatus(statusForm.value.status)}`;
        _pendingRedirect.value = true;
        showSuccessModal.value = true;
    } catch (e) {
        showLoadingModal.value = false;
        errorMessage.value = e.response?.data?.message || "Gagal memperbarui status";
        showErrorModal.value = true;
    }
};

// Filter reply sistem (lampiran awal tanpa konten)
const discussionReplies = computed(() => {
    if (!ticket.value.ticket_replies?.length) return [];
    const ownerId = ticket.value.user?.id;
    if (!ownerId) return ticket.value.ticket_replies;
    const ownerReplies = ticket.value.ticket_replies
        .filter(r => r.user?.id === ownerId)
        .sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
    const firstOwnerReply = ownerReplies[0];
    const isSystemReply = (reply) =>
        firstOwnerReply &&
        reply.id === firstOwnerReply.id &&
        (!reply.content || reply.content.trim() === '' || reply.content === 'Lampiran tiket baru');
    return ticket.value.ticket_replies.filter(reply => !isSystemReply(reply));
});

const isAdminReply = (reply) => reply.user?.role === 'admin';

const previewFiles = computed(() =>
    replyAttachments.value.map((file) => ({ file, url: URL.createObjectURL(file) })),
);
const handleFileChange = (event) => {
    replyAttachments.value.push(...Array.from(event.target.files));
    event.target.value = "";
};
const removeAttachment = (index) => {
    URL.revokeObjectURL(previewFiles.value[index].url);
    replyAttachments.value.splice(index, 1);
};

const openFilePreview = (item) => {
    const isOfficeDoc = item.file.type.includes("msword") || item.file.type.includes("wordprocessingml") || item.file.type.includes("officedocument") || item.file.type.includes("excel") || item.file.type.includes("spreadsheetml");
    if (isOfficeDoc) {
        const link = document.createElement("a");
        link.href = item.url; link.download = item.file.name;
        document.body.appendChild(link); link.click(); document.body.removeChild(link);
    } else { window.open(item.url, "_blank"); }
};

const openReplyAttachment = (attachment) => {
    const url = `/storage/${attachment.file_path}`;
    const type = attachment.mime_type;
    const isOfficeDoc = type.includes("msword") || type.includes("wordprocessingml") || type.includes("officedocument") || type.includes("excel") || type.includes("spreadsheetml");
    if (isOfficeDoc) {
        window.open(`https://docs.google.com/gview?url=${encodeURIComponent(window.location.origin + url)}&embedded=true`, "_blank");
    } else { window.open(url, "_blank"); }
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
        (r) => r.user && r.user.id === ownerId && r.attachments && r.attachments.length,
    );
    if (!ownerReplies.length) return [];
    ownerReplies.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
    return ownerReplies[0].attachments || [];
});

const statusButtonText = computed(() => {
    if (statusForm.value.status === "resolved") return "Selesaikan Tiket";
    if (statusForm.value.status === "rejected") return "Tolak Tiket";
    if (statusForm.value.status === "on_progress") return "Proses Tiket";
    return "Perbarui Status";
});

const handleReplySubmit = async () => {
    const hasContent = replyForm.value.content && replyForm.value.content.trim();
    const hasAttachments = replyAttachments.value.length > 0;
    if (!hasContent && !hasAttachments) {
        warningMessage.value = "Silakan isi pesan atau lampirkan file terlebih dahulu.";
        showWarningModal.value = true;
        return;
    }
    const formData = new FormData();
    if (hasContent) formData.append("content", replyForm.value.content.trim());
    replyAttachments.value.forEach((file) => formData.append("attachments[]", file));
    if (statusForm.value.status) formData.append("status", statusForm.value.status);
    try {
        loadingMessage.value = "Mengirim balasan...";
        showLoadingModal.value = true;
        await ticketStore.addTicketReply(route.params.code, formData);
        replyForm.value.content = "";
        replyAttachments.value = [];
        showLoadingModal.value = false;
        successMessage.value = "Balasan berhasil dikirim";
        _pendingRedirect.value = false;
        showSuccessModal.value = true;
        await fetchTicketDetail();
        scrollToBottom();
    } catch (e) {
        showLoadingModal.value = false;
        errorMessage.value = e.response?.data?.message || "Gagal mengirim balasan";
        showErrorModal.value = true;
    }
};

const goBack = () => { router.push({ name: "admin.ticket" }); };

onMounted(() => {
    fetchTicketDetail();
    feather.replace();
});
</script>

<template>
    <div class="p-6">

        <!-- ── TOMBOL KEMBALI ── -->
        <button @click="goBack" class="td-back-btn">
            <i data-feather="arrow-left" class="td-back-btn__icon"></i>
            Kembali ke Daftar Tiket
        </button>

        <!-- ── Modal Konfirmasi Status ── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div v-if="showStatusModal" class="modal-overlay" @click.self="cancelStatusModal">
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <svg class="confirm-icon-circle" viewBox="0 0 100 100" fill="none">
                                <circle cx="50" cy="50" r="46" :stroke="statusModalColor" stroke-width="4" stroke-dasharray="289" stroke-dashoffset="289" class="circle-draw"/>
                            </svg>
                            <div class="confirm-icon-inner">
                                <svg class="confirm-icon-svg" viewBox="0 0 24 24" fill="none" :stroke="statusModalColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <template v-if="statusForm.status === 'resolved'">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                        <polyline points="22 4 12 14.01 9 11.01"/>
                                    </template>
                                    <template v-else-if="statusForm.status === 'rejected'">
                                        <circle cx="12" cy="12" r="10"/>
                                        <line x1="15" y1="9" x2="9" y2="15"/>
                                        <line x1="9" y1="9" x2="15" y2="15"/>
                                    </template>
                                    <template v-else-if="statusForm.status === 'on_progress'">
                                        <circle cx="12" cy="12" r="10"/>
                                        <polyline points="12 6 12 12 16 14"/>
                                    </template>
                                    <template v-else>
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                    </template>
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">{{ statusModalLabel }}?</h2>
                        <p class="confirm-text" v-html="statusModalText"></p>
                        <div class="confirm-actions">
                            <button @click="cancelStatusModal" class="btn-confirm-cancel">Tidak</button>
                            <button @click="proceedStatusUpdate" class="btn-confirm-yes" :class="statusModalBtnClass" :disabled="loading">Ya, Lanjutkan!</button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- ── Modal Loading ── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div v-if="showLoadingModal" class="modal-overlay">
                    <div class="confirm-modal-box">
                        <div class="loading-icon-wrap">
                            <div class="loading-spinner"></div>
                        </div>
                        <h2 class="confirm-title">Memproses...</h2>
                        <p class="confirm-text">{{ loadingMessage }}</p>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- ── Modal Sukses ── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div v-if="showSuccessModal" class="modal-overlay">
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <svg class="confirm-icon-circle" viewBox="0 0 100 100" fill="none">
                                <circle cx="50" cy="50" r="46" stroke="#16a34a" stroke-width="4" stroke-dasharray="289" stroke-dashoffset="289" class="circle-draw"/>
                            </svg>
                            <div class="confirm-icon-inner">
                                <svg class="confirm-icon-svg" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Berhasil!</h2>
                        <p class="confirm-text">{{ successMessage }}</p>
                        <div class="confirm-actions confirm-actions--center">
                            <button @click="closeSuccessModal" class="btn-confirm-yes btn-confirm-yes--green">OK</button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- ── Modal Gagal ── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div v-if="showErrorModal" class="modal-overlay">
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <svg class="confirm-icon-circle" viewBox="0 0 100 100" fill="none">
                                <circle cx="50" cy="50" r="46" stroke="#ef4444" stroke-width="4" stroke-dasharray="289" stroke-dashoffset="289" class="circle-draw"/>
                            </svg>
                            <div class="confirm-icon-inner">
                                <svg class="confirm-icon-svg" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"/>
                                    <line x1="6" y1="6" x2="18" y2="18"/>
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Gagal!</h2>
                        <p class="confirm-text">{{ errorMessage }}</p>
                        <div class="confirm-actions confirm-actions--center">
                            <button @click="closeErrorModal" class="btn-confirm-yes btn-confirm-yes--red">OK</button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <!-- ── Modal Peringatan ── -->
        <teleport to="body">
            <transition name="confirm-fade">
                <div v-if="showWarningModal" class="modal-overlay">
                    <div class="confirm-modal-box">
                        <div class="confirm-icon-wrap">
                            <!-- Lingkaran animasi kuning/oranye -->
                            <svg class="confirm-icon-circle" viewBox="0 0 100 100" fill="none">
                                <circle cx="50" cy="50" r="46" stroke="#d97706" stroke-width="4" stroke-dasharray="289" stroke-dashoffset="289" class="circle-draw"/>
                            </svg>
                            <!-- Icon segitiga peringatan dengan animasi pop -->
                            <div class="confirm-icon-inner">
                                <svg class="confirm-icon-svg" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                    <line x1="12" y1="9" x2="12" y2="13"/>
                                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                                </svg>
                            </div>
                        </div>
                        <h2 class="confirm-title">Peringatan!</h2>
                        <p class="confirm-text">{{ warningMessage }}</p>
                        <div class="confirm-actions confirm-actions--center">
                            <button @click="closeWarningModal" class="btn-confirm-yes btn-confirm-yes--warning">OK</button>
                        </div>
                    </div>
                </div>
            </transition>
        </teleport>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
            <div class="p-6">
                <h3 class="text-xl font-bold text-gray-800">{{ ticket?.title || "Memuat..." }}</h3>
                <div class="text-[13px] text-gray-700 mt-1 mb-4">
                    Dilaporkan oleh <span class="font-semibold text-gray-600">{{ ticket?.user?.name || "-" }}</span>
                </div>
                <p class="mt-4 text-sm text-gray-600 whitespace-pre-line border-t border-gray-300 pt-4">
                    {{ ticket?.description || "-" }}
                </p>

                <div v-if="ticketAttachments.length" class="mt-4">
                    <h5 class="text-sm font-medium text-gray-700 mb-2">Lampiran</h5>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div v-for="att in ticketAttachments" :key="att.id" class="flex items-center p-2 bg-white border border-gray-200 rounded transition hover:bg-gray-50 cursor-pointer" @click="openReplyAttachment(att)">
                            <div class="w-12 h-12 flex-shrink-0 flex items-center justify-center bg-gray-100 rounded overflow-hidden">
                                <template v-if="att.mime_type.includes('image')"><img :src="`/storage/${att.file_path}`" class="object-cover w-full h-full" /></template>
                                <template v-else-if="att.mime_type.includes('pdf')"><div class="bg-red-500 text-white text-[9px] font-bold px-1 py-0.5 rounded">PDF</div></template>
                                <template v-else-if="att.mime_type.includes('msword') || att.mime_type.includes('wordprocessingml')"><div class="bg-blue-600 text-white text-[9px] font-bold px-1 py-0.5 rounded">DOC</div></template>
                                <template v-else-if="att.mime_type.includes('excel') || att.mime_type.includes('spreadsheet')"><div class="bg-green-600 text-white text-[9px] font-bold px-1 py-0.5 rounded">XLS</div></template>
                                <template v-else-if="att.mime_type.includes('video')"><i data-feather="video" class="w-4 h-4 text-blue-500"></i></template>
                                <template v-else><i data-feather="file" class="w-4 h-4 text-gray-400"></i></template>
                            </div>
                            <div class="ml-3 min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-700 truncate">{{ att.file_name }}</p>
                                <p class="text-xs text-gray-400">{{ (att.file_size / 1024).toFixed(1) }} KB</p>
                            </div>
                            <i data-feather="download" class="w-4 h-4 text-gray-400 ml-2"></i>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex items-center space-x-3">
                    <span class="px-3 py-1 text-xs font-medium rounded-lg" :class="{
                        'text-blue-700 bg-blue-100': ticket?.status === 'pending',
                        'text-yellow-700 bg-yellow-100': ticket?.status === 'on_progress',
                        'text-green-700 bg-green-100': ticket?.status === 'resolved',
                        'text-red-700 bg-red-100': ticket?.status === 'rejected',
                    }">{{ formatStatus(ticket?.status) }}</span>
                    <span class="px-3 py-1 text-xs font-medium rounded-lg" :class="{
                        'text-red-700 bg-red-100': ticket?.priority === 'high',
                        'text-yellow-700 bg-yellow-100': ticket?.priority === 'medium',
                        'text-green-700 bg-green-100': ticket?.priority === 'low',
                    }">{{ formatPriority(ticket?.priority) }}</span>
                </div>
                <div v-if="ticket?.completed_by" class="mt-2 text-[12px] text-gray-500 italic">
                    <span v-if="ticket?.status === 'resolved'">Diselesaikan oleh <span class="font-bold text-green-600">{{ ticket.completed_by.name }}</span></span>
                    <span v-else-if="ticket?.status === 'rejected'">Dibatalkan oleh <span class="font-bold text-red-600">{{ ticket.completed_by.name }}</span></span>
                    <span v-else-if="ticket?.status === 'on_progress'">Status diubah ke Proses oleh <span class="font-bold text-yellow-600">{{ ticket.completed_by.name }}</span></span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="bg-gray-50 px-6 py-3 border-b border-gray-100">
                <h4 class="text-xs font-bold text-gray-500 uppercase">Diskusi Tiket</h4>
            </div>

            <div ref="chatContainer" class="px-6 py-4 space-y-4 max-h-[500px] overflow-y-auto bg-gray-80">
                <div
                    v-for="reply in discussionReplies"
                    :key="reply.id"
                    class="flex"
                    :class="isAdminReply(reply) ? 'justify-end' : 'justify-start'"
                >
                    <!-- Pesan dari USER (kiri) -->
                    <template v-if="!isAdminReply(reply)">
                        <div class="flex items-start space-x-3 max-w-[75%]">
                            <img :src="`https://ui-avatars.com/api/?name=${reply.user.name}&background=0D8ABC&color=fff`" class="w-8 h-8 rounded-full flex-shrink-0" />
                            <div class="flex-1">
                                <div class="flex items-center space-x-2 mb-1">
                                    <h4 class="text-xs font-semibold text-gray-700">{{ reply.user.name }}</h4>
                                    <span class="text-[10px] text-gray-400">{{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat("HH:mm") : "-" }}</span>
                                </div>
                                <div class="bg-gray-100 rounded-2xl rounded-tl-none px-4 py-2.5">
                                    <p v-if="reply.content" class="text-sm text-gray-800 whitespace-pre-line">{{ reply.content }}</p>
                                    <div v-if="reply.attachments?.length" class="mt-2 space-y-2">
                                        <div v-for="attachment in reply.attachments" :key="attachment.id" class="flex items-center p-2 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-all cursor-pointer" @click="openReplyAttachment(attachment)">
                                            <div class="flex-shrink-0 w-8 h-8 flex items-center justify-center bg-gray-100 rounded overflow-hidden">
                                                <template v-if="attachment.mime_type.includes('image')"><img :src="`/storage/${attachment.file_path}`" class="object-cover w-full h-full" /></template>
                                                <template v-else-if="attachment.mime_type.includes('pdf')"><div class="bg-red-500 text-white text-[9px] font-bold px-1 py-0.5 rounded">PDF</div></template>
                                                <template v-else-if="attachment.mime_type.includes('msword') || attachment.mime_type.includes('wordprocessingml')"><div class="bg-blue-600 text-white text-[9px] font-bold px-1 py-0.5 rounded">DOC</div></template>
                                                <template v-else-if="attachment.mime_type.includes('excel') || attachment.mime_type.includes('spreadsheet')"><div class="bg-green-600 text-white text-[9px] font-bold px-1 py-0.5 rounded">XLS</div></template>
                                                <template v-else-if="attachment.mime_type.includes('video')"><i data-feather="video" class="w-4 h-4 text-blue-500"></i></template>
                                                <template v-else><i data-feather="file" class="w-4 h-4 text-gray-400"></i></template>
                                            </div>
                                            <div class="ml-2 flex-1 min-w-0">
                                                <p class="text-[11px] font-medium text-gray-700 truncate">{{ attachment.file_name }}</p>
                                                <p class="text-[9px] text-gray-400">{{ (attachment.file_size / 1024).toFixed(1) }} KB</p>
                                            </div>
                                            <i data-feather="download" class="w-3.5 h-3.5 text-gray-400 ml-2 flex-shrink-0"></i>
                                        </div>
                                    </div>
                                </div>
                                <span class="text-[9px] text-gray-400 mt-1 block">{{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat("dd MMM yyyy") : "" }}</span>
                            </div>
                        </div>
                    </template>

                    <!-- Pesan dari ADMIN (kanan) -->
                    <template v-else>
                        <div class="flex items-start flex-row-reverse space-x-3 space-x-reverse max-w-[75%]">
                            <img :src="`https://ui-avatars.com/api/?name=${reply.user.name}&background=0D8ABC&color=fff`" class="w-8 h-8 rounded-full flex-shrink-0" />
                            <div class="flex-1">
                                <div class="flex items-center justify-end space-x-2 mb-1">
                                    <span class="text-[10px] text-gray-400">{{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat("HH:mm") : "-" }}</span>
                                    <h4 class="text-xs font-semibold text-gray-700">{{ reply.user.name }}</h4>
                                </div>
                                <div class="text-white rounded-2xl rounded-tr-none px-4 py-2.5" style="background-color: #1d4ed8;">
                                    <p v-if="reply.content" class="text-sm whitespace-pre-line">{{ reply.content }}</p>
                                    <div v-if="reply.attachments?.length" class="mt-2 space-y-2">
                                        <div v-for="attachment in reply.attachments" :key="attachment.id" class="flex items-center p-2 rounded-lg hover:opacity-80 transition-all cursor-pointer border border-white border-opacity-20" style="background-color: #1e40af;" @click="openReplyAttachment(attachment)">
                                            <div class="flex-shrink-0 w-8 h-8 flex items-center justify-center bg-white bg-opacity-20 rounded overflow-hidden">
                                                <template v-if="attachment.mime_type.includes('image')"><img :src="`/storage/${attachment.file_path}`" class="object-cover w-full h-full" /></template>
                                                <template v-else-if="attachment.mime_type.includes('pdf')"><div class="bg-red-500 text-white text-[9px] font-bold px-1 py-0.5 rounded">PDF</div></template>
                                                <template v-else-if="attachment.mime_type.includes('msword') || attachment.mime_type.includes('wordprocessingml')"><div class="bg-white text-blue-600 text-[9px] font-bold px-1 py-0.5 rounded">DOC</div></template>
                                                <template v-else-if="attachment.mime_type.includes('excel') || attachment.mime_type.includes('spreadsheet')"><div class="bg-green-600 text-white text-[9px] font-bold px-1 py-0.5 rounded">XLS</div></template>
                                                <template v-else-if="attachment.mime_type.includes('video')"><i data-feather="video" class="w-4 h-4 text-white"></i></template>
                                                <template v-else><i data-feather="file" class="w-4 h-4 text-white"></i></template>
                                            </div>
                                            <div class="ml-2 flex-1 min-w-0">
                                                <p class="text-[11px] font-medium text-white truncate">{{ attachment.file_name }}</p>
                                                <p class="text-[9px] text-blue-100">{{ (attachment.file_size / 1024).toFixed(1) }} KB</p>
                                            </div>
                                            <i data-feather="download" class="w-3.5 h-3.5 text-white ml-2 flex-shrink-0"></i>
                                        </div>
                                    </div>
                                </div>
                                <span class="text-[9px] text-gray-400 mt-1 block text-right">{{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat("dd MMM yyyy") : "" }}</span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="p-6 bg-white border-t border-gray-100">
                <h4 class="text-sm font-bold text-gray-700 mb-3">Kirim Balasan Tiket</h4>
                <form @submit.prevent="handleReplySubmit" class="space-y-3">

                    <div class="flex gap-4 items-start">
                        <textarea
                        v-model="replyForm.content"
                        rows="4"
                        placeholder="Tulis jawaban..."
                        class="flex-1 w-full px-4 py-3 border rounded-xl text-sm focus:ring-2 focus:ring-blue-500 resize-none">
                        </textarea>

                        <div class="flex flex-col items-stretch gap-2 flex-shrink-0 w-80">
                            <div>
                                <label class="text-[11px] font-bold text-gray-700 uppercase mb-1 block">Ubah Status</label>
                                <select v-model="statusForm.status" class="px-3 py-2 border border-gray-200 rounded-lg text-sm w-full">
                                    <option v-if="ticket?.status === 'pending'" value="pending" disabled>Menunggu</option>
                                    <option value="on_progress">Diproses</option>
                                    <option value="resolved">Diselesaikan</option>
                                    <option value="rejected">Dibatalkan</option>
                                </select>
                            </div>
                            <button type="button" @click="openStatusModal" :disabled="loading" class="btn-primary justify-center w-full">
                                <i data-feather="check-circle" class="w-4 h-4"></i>
                                <span>{{ statusButtonText }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <label class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-lg cursor-pointer hover:bg-gray-200 text-sm space-x-1">
                            <i data-feather="paperclip" class="w-4 h-4"></i>
                            <span>Lampiran</span>
                            <input type="file" multiple class="hidden" @change="handleFileChange" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.mp4" />
                        </label>
                        <button type="submit" :disabled="loading" class="btn-primary">Kirim</button>
                    </div>

                    <div v-if="previewFiles.length" class="flex flex-wrap gap-3">
                        <div v-for="(item, index) in previewFiles" :key="index" class="relative group flex items-center p-2 pr-8 bg-white border border-gray-200 rounded-lg shadow-sm hover:border-blue-300 transition-all cursor-pointer" style="min-width: 180px; max-width: 240px" @click="openFilePreview(item)">
                            <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center bg-gray-50 rounded overflow-hidden">
                                <template v-if="item.file.type.includes('image')"><img :src="item.url" class="object-cover w-full h-full" /></template>
                                <template v-else-if="item.file.type.includes('pdf')"><div class="bg-red-500 text-white text-[10px] font-bold px-1 py-0.5 rounded">PDF</div></template>
                                <template v-else-if="item.file.type.includes('msword') || item.file.type.includes('wordprocessingml')"><div class="bg-blue-600 text-white text-[10px] font-bold px-1 py-0.5 rounded">DOCX</div></template>
                                <template v-else-if="item.file.type.includes('video')"><i data-feather="video" class="w-5 h-5 text-blue-500"></i></template>
                                <template v-else><i data-feather="file" class="w-5 h-5 text-gray-400"></i></template>
                            </div>
                            <div class="ml-3 overflow-hidden">
                                <p class="text-xs font-medium text-gray-700 truncate">{{ item.file.name }}</p>
                                <p class="text-[10px] text-gray-400 uppercase">{{ (item.file.size / 1024).toFixed(1) }} KB</p>
                            </div>
                            <button type="button" class="absolute top-1 right-1 w-5 h-5 flex items-center justify-center bg-gray-100 text-gray-400 rounded-full hover:bg-red-500 hover:text-white transition-colors" @click.stop="removeAttachment(index)">
                                <span class="leading-none text-lg">&times;</span>
                            </button>
                        </div>
                    </div>

                </form>
            </div>
        </div>

    </div>
</template>

<style scoped>
/* ===== TOMBOL KEMBALI ===== */
.td-back-btn {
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
.td-back-btn:hover {
    background: #f0f4ff;
    color: #2563eb;
    border-color: #bfdbfe;
}
.td-back-btn__icon { width: 14px; height: 14px; }

/* ===== BUTTON PRIMARY ===== */
.btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    background: #1d4ed8;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.15s, box-shadow 0.15s;
    white-space: nowrap;
    box-shadow: 0 1px 4px rgba(29, 78, 216, 0.2);
}
.btn-primary:hover:not(:disabled) {
    background: #1e40af;
    box-shadow: 0 3px 10px rgba(29, 78, 216, 0.3);
}
.btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }

/* ===== MODAL OVERLAY ===== */
.modal-overlay {
    position: fixed; inset: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(3px);
    display: flex; align-items: center; justify-content: center;
    z-index: 9999; padding: 20px;
}
.confirm-modal-box {
    background: white; border-radius: 16px;
    width: 100%; max-width: 380px;
    padding: 40px 28px 32px; text-align: center;
    box-shadow: 0 20px 60px rgba(0,0,0,0.18);
    animation: modalIn 0.25s ease;
}
@keyframes modalIn {
    from { opacity: 0; transform: translateY(-10px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

/* ── Loading spinner ── */
.loading-icon-wrap {
    width: 90px; height: 90px;
    margin: 0 auto 20px;
    display: flex; align-items: center; justify-content: center;
}
.loading-spinner {
    width: 52px; height: 52px;
    border: 4px solid #e2e8f0;
    border-top-color: #1d4ed8;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ── Konfirmasi animasi ── */
.confirm-icon-wrap { position: relative; width: 90px; height: 90px; margin: 0 auto 20px; }
.confirm-icon-circle { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
.circle-draw { animation: drawCircle 0.5s ease forwards 0.1s; }
@keyframes drawCircle { to { stroke-dashoffset: 0; } }
.confirm-icon-inner { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
.confirm-icon-svg {
    width: 32px; height: 32px;
    animation: popIn 0.3s cubic-bezier(0.34,1.56,0.64,1) forwards 0.45s;
    opacity: 0; transform: scale(0.4);
}
@keyframes popIn { to { opacity: 1; transform: scale(1); } }
.confirm-title {
    font-size: 20px; font-weight: 700; color: #0f172a; margin: 0 0 8px;
    animation: fadeUp 0.3s ease forwards 0.4s; opacity: 0; transform: translateY(8px);
}
.confirm-text {
    font-size: 14px; color: #64748b; margin: 0 0 28px;
    animation: fadeUp 0.3s ease forwards 0.5s; opacity: 0; transform: translateY(8px);
}
@keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }
.confirm-actions {
    display: flex; gap: 10px; justify-content: center;
    animation: fadeUp 0.3s ease forwards 0.55s; opacity: 0; transform: translateY(8px);
}
.confirm-actions--center { justify-content: center; }
.btn-confirm-cancel {
    flex: 1; padding: 11px 0; background: #64748b; color: white;
    border: none; border-radius: 9px; font-size: 14px; font-weight: 700;
    cursor: pointer; transition: background 0.2s;
}
.btn-confirm-cancel:hover { background: #475569; }
.btn-confirm-yes {
    flex: 1; max-width: 140px; padding: 11px 0; color: white; border: none; border-radius: 9px;
    font-size: 14px; font-weight: 700; cursor: pointer; transition: background 0.2s;
    display: flex; align-items: center; justify-content: center; gap: 6px;
}
.btn-confirm-yes--blue    { background: #1d4ed8; }  .btn-confirm-yes--blue:hover:not(:disabled)    { background: #1e40af; }
.btn-confirm-yes--green   { background: #16a34a; min-width: 120px; } .btn-confirm-yes--green:hover:not(:disabled)   { background: #15803d; }
.btn-confirm-yes--yellow  { background: #d97706; }  .btn-confirm-yes--yellow:hover:not(:disabled)  { background: #b45309; }
.btn-confirm-yes--red     { background: #ef4444; min-width: 120px; } .btn-confirm-yes--red:hover:not(:disabled)     { background: #dc2626; }
.btn-confirm-yes--warning { background: #d97706; min-width: 120px; } .btn-confirm-yes--warning:hover                { background: #b45309; }
.btn-confirm-yes:disabled { opacity: 0.6; cursor: not-allowed; }

.confirm-fade-enter-active { transition: opacity 0.2s ease; }
.confirm-fade-leave-active { transition: opacity 0.15s ease; }
.confirm-fade-enter-from, .confirm-fade-leave-to { opacity: 0; }
</style>