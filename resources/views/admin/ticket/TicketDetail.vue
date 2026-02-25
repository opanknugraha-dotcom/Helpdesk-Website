<script setup>
import { ref, onMounted, computed, nextTick } from "vue";
import { useTicketStore } from "@/stores/ticket";
import { storeToRefs } from "pinia";
import { DateTime } from "luxon";
import { useRoute, useRouter } from "vue-router";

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

// ── Modal loading, sukses, error & peringatan custom ──
const showLoadingModal   = ref(false);
const loadingMessage     = ref("Mohon tunggu...");
const showSuccessModal   = ref(false);
const successMessage     = ref("");
const showErrorModal     = ref(false);
const errorMessage       = ref("");
const _pendingRedirect   = ref(false);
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

const formatStatus = (status) => ({ pending:"Menunggu", on_progress:"Diproses", resolved:"Selesai", rejected:"Dibatalkan" }[status] || status);
const formatPriority = (priority) => ({ low:"Mudah", medium:"Sedang", high:"Tinggi" }[priority] || priority);

const showStatusModal = ref(false);
const openStatusModal = () => { showStatusModal.value = true; };
const cancelStatusModal = () => { showStatusModal.value = false; };
const proceedStatusUpdate = async () => { showStatusModal.value = false; await doUpdateStatus(); };

const statusModalColor = computed(() => ({ resolved:"#16a34a", rejected:"#ef4444", on_progress:"#d97706" }[statusForm.value.status] || "#1d4ed8"));
const statusModalLabel = computed(() => ({ resolved:"Selesaikan Tiket", rejected:"Tolak Tiket", on_progress:"Proses Tiket" }[statusForm.value.status] || "Perbarui Status"));
const statusModalText  = computed(() => `Status tiket akan diubah menjadi <strong>${formatStatus(statusForm.value.status)}</strong>.`);
const statusModalBtnClass = computed(() => ({ resolved:"btn-confirm-yes--green", rejected:"btn-confirm-yes--red", on_progress:"btn-confirm-yes--yellow" }[statusForm.value.status] || "btn-confirm-yes--blue"));
const statusButtonText = computed(() => ({ resolved:"Selesaikan Tiket", rejected:"Tolak Tiket", on_progress:"Proses Tiket" }[statusForm.value.status] || "Perbarui Status"));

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

const discussionReplies = computed(() => {
    if (!ticket.value.ticket_replies?.length) return [];
    const ownerId = ticket.value.user?.id;
    if (!ownerId) return ticket.value.ticket_replies;
    const ownerReplies = ticket.value.ticket_replies.filter(r => r.user?.id === ownerId).sort((a,b) => new Date(a.created_at)-new Date(b.created_at));
    const firstOwnerReply = ownerReplies[0];
    const isSystemReply = (reply) => firstOwnerReply && reply.id === firstOwnerReply.id && (!reply.content || reply.content.trim()==='' || reply.content==='Lampiran tiket baru');
    return ticket.value.ticket_replies.filter(reply => !isSystemReply(reply));
});

const isAdminReply = (reply) => reply.user?.role === 'admin';

const previewFiles = computed(() => replyAttachments.value.map(file => ({ file, url: URL.createObjectURL(file) })));
const handleFileChange = (event) => { replyAttachments.value.push(...Array.from(event.target.files)); event.target.value = ""; };
const removeAttachment = (index) => { URL.revokeObjectURL(previewFiles.value[index].url); replyAttachments.value.splice(index, 1); };

const openFilePreview = (item) => {
    const isOffice = item.file.type.includes("msword")||item.file.type.includes("wordprocessingml")||item.file.type.includes("officedocument")||item.file.type.includes("excel")||item.file.type.includes("spreadsheetml");
    if (isOffice) { const l=document.createElement("a"); l.href=item.url; l.download=item.file.name; document.body.appendChild(l); l.click(); document.body.removeChild(l); }
    else window.open(item.url,"_blank");
};

const openReplyAttachment = (att) => {
    const url = `/storage/${att.file_path}`;
    const isOffice = att.mime_type.includes("msword")||att.mime_type.includes("wordprocessingml")||att.mime_type.includes("officedocument")||att.mime_type.includes("excel")||att.mime_type.includes("spreadsheetml");
    if (isOffice) window.open(`https://docs.google.com/gview?url=${encodeURIComponent(window.location.origin+url)}&embedded=true`,"_blank");
    else window.open(url,"_blank");
};

const fetchTicketDetail = async () => {
    const data = await ticketStore.fetchTicket(route.params.code);
    if (data) { ticket.value = data; statusForm.value.status = data.status; scrollToBottom(); }
};

const ticketAttachments = computed(() => {
    if (!ticket.value.ticket_replies?.length) return [];
    const ownerId = ticket.value.user?.id;
    if (!ownerId) return [];
    const ownerReplies = ticket.value.ticket_replies.filter(r => r.user && r.user.id===ownerId && r.attachments?.length);
    if (!ownerReplies.length) return [];
    ownerReplies.sort((a,b) => new Date(a.created_at)-new Date(b.created_at));
    return ownerReplies[0].attachments || [];
});

const handleReplySubmit = async () => {
    const hasContent = replyForm.value.content?.trim();
    const hasAttachments = replyAttachments.value.length > 0;
    if (!hasContent && !hasAttachments) {
        warningMessage.value = "Silakan isi pesan atau lampirkan file terlebih dahulu.";
        showWarningModal.value = true;
        return;
    }
    const formData = new FormData();
    if (hasContent) formData.append("content", replyForm.value.content.trim());
    replyAttachments.value.forEach(file => formData.append("attachments[]", file));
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

onMounted(() => { fetchTicketDetail(); });
</script>

<template>
    <div class="td-wrap">

        <!-- Kembali -->
        <button @click="goBack" class="td-back-btn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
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
                                    <template v-if="statusForm.status === 'resolved'"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></template>
                                    <template v-else-if="statusForm.status === 'rejected'"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></template>
                                    <template v-else-if="statusForm.status === 'on_progress'"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></template>
                                    <template v-else><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></template>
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
                        <div class="loading-icon-wrap"><div class="loading-spinner"></div></div>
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
                            <svg class="confirm-icon-circle" viewBox="0 0 100 100" fill="none"><circle cx="50" cy="50" r="46" stroke="#16a34a" stroke-width="4" stroke-dasharray="289" stroke-dashoffset="289" class="circle-draw"/></svg>
                            <div class="confirm-icon-inner"><svg class="confirm-icon-svg" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></div>
                        </div>
                        <h2 class="confirm-title">Berhasil!</h2>
                        <p class="confirm-text">{{ successMessage }}</p>
                        <div class="confirm-actions confirm-actions--center"><button @click="closeSuccessModal" class="btn-confirm-yes btn-confirm-yes--green">OK</button></div>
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
                        <div class="confirm-actions confirm-actions--center"><button @click="closeErrorModal" class="btn-confirm-yes btn-confirm-yes--red">OK</button></div>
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

                <!-- Lampiran tiket -->
                <div v-if="ticketAttachments.length" class="td-attachments">
                    <h5 class="td-attach-label">Lampiran</h5>
                    <div class="td-attach-grid">
                        <div v-for="att in ticketAttachments" :key="att.id" class="attach-item" @click="openReplyAttachment(att)">
                            <div class="attach-thumb">
                                <template v-if="att.mime_type.includes('image')"><img :src="`/storage/${att.file_path}`" class="attach-thumb-img" /></template>
                                <template v-else-if="att.mime_type.includes('pdf')"><span class="file-badge file-badge--red">PDF</span></template>
                                <template v-else-if="att.mime_type.includes('msword')||att.mime_type.includes('wordprocessingml')"><span class="file-badge file-badge--blue">DOC</span></template>
                                <template v-else-if="att.mime_type.includes('excel')||att.mime_type.includes('spreadsheet')"><span class="file-badge file-badge--green">XLS</span></template>
                                <template v-else><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></template>
                            </div>
                            <div class="attach-info">
                                <p class="attach-name">{{ att.file_name }}</p>
                                <p class="attach-size">{{ (att.file_size/1024).toFixed(1) }} KB</p>
                            </div>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="attach-dl"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        </div>
                    </div>
                </div>

                <!-- Badges status & prioritas -->
                <div class="td-badges">
                    <span class="badge" :class="{
                        'badge--blue':   ticket?.status==='pending',
                        'badge--yellow': ticket?.status==='on_progress',
                        'badge--green':  ticket?.status==='resolved',
                        'badge--red':    ticket?.status==='rejected',
                    }">{{ formatStatus(ticket?.status) }}</span>
                    <span class="badge" :class="{
                        'badge--red':    ticket?.priority==='high',
                        'badge--yellow': ticket?.priority==='medium',
                        'badge--green':  ticket?.priority==='low',
                    }">{{ formatPriority(ticket?.priority) }}</span>
                </div>

                <div v-if="ticket?.completed_by" class="td-completed">
                    <span v-if="ticket?.status==='resolved'">Diselesaikan oleh <strong class="td-completed--green">{{ ticket.completed_by.name }}</strong></span>
                    <span v-else-if="ticket?.status==='rejected'">Dibatalkan oleh <strong class="td-completed--red">{{ ticket.completed_by.name }}</strong></span>
                    <span v-else-if="ticket?.status==='on_progress'">Status diubah ke Proses oleh <strong class="td-completed--yellow">{{ ticket.completed_by.name }}</strong></span>
                </div>
            </div>
        </div>

        <!-- ── Diskusi & Reply ── -->
        <div class="td-card">

            <!-- Header diskusi -->
            <div class="td-chat-header">
                <span class="td-chat-header-label">Diskusi Tiket</span>
            </div>

            <!-- Chat messages -->
            <div ref="chatContainer" class="td-chat-body">
                <div
                    v-for="reply in discussionReplies"
                    :key="reply.id"
                    class="chat-row"
                    :class="isAdminReply(reply) ? 'chat-row--right' : 'chat-row--left'"
                >
                    <!-- USER (kiri) -->
                    <template v-if="!isAdminReply(reply)">
                        <div class="chat-group chat-group--left">
                            <img :src="`https://ui-avatars.com/api/?name=${reply.user.name}&background=0D8ABC&color=fff`" class="chat-avatar" />
                            <div class="chat-content">
                                <div class="chat-meta chat-meta--left">
                                    <span class="chat-name">{{ reply.user.name }}</span>
                                    <span class="chat-time">{{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat("HH:mm") : "-" }}</span>
                                </div>
                                <div class="chat-bubble chat-bubble--user">
                                    <p v-if="reply.content" class="chat-text">{{ reply.content }}</p>
                                    <div v-if="reply.attachments?.length" class="chat-attachments">
                                        <div v-for="att in reply.attachments" :key="att.id" class="chat-attach-item" @click="openReplyAttachment(att)">
                                            <div class="chat-attach-thumb"><AttachThumb :att="att" /></div>
                                            <div class="chat-attach-info"><p class="chat-attach-name">{{ att.file_name }}</p><p class="chat-attach-size">{{ (att.file_size/1024).toFixed(1) }} KB</p></div>
                                        </div>
                                    </div>
                                </div>
                                <span class="chat-date">{{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat("dd MMM yyyy") : "" }}</span>
                            </div>
                        </div>
                    </template>

                    <!-- ADMIN (kanan) -->
                    <template v-else>
                        <div class="chat-group chat-group--right">
                            <img :src="`https://ui-avatars.com/api/?name=${reply.user.name}&background=1d4ed8&color=fff`" class="chat-avatar" />
                            <div class="chat-content">
                                <div class="chat-meta chat-meta--right">
                                    <span class="chat-time">{{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat("HH:mm") : "-" }}</span>
                                    <span class="chat-name">{{ reply.user.name }}</span>
                                </div>
                                <div class="chat-bubble chat-bubble--admin">
                                    <p v-if="reply.content" class="chat-text">{{ reply.content }}</p>
                                    <div v-if="reply.attachments?.length" class="chat-attachments">
                                        <div v-for="att in reply.attachments" :key="att.id" class="chat-attach-item chat-attach-item--admin" @click="openReplyAttachment(att)">
                                            <div class="chat-attach-thumb"><AttachThumb :att="att" dark /></div>
                                            <div class="chat-attach-info"><p class="chat-attach-name chat-attach-name--white">{{ att.file_name }}</p><p class="chat-attach-size chat-attach-size--light">{{ (att.file_size/1024).toFixed(1) }} KB</p></div>
                                        </div>
                                    </div>
                                </div>
                                <span class="chat-date chat-date--right">{{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat("dd MMM yyyy") : "" }}</span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Reply form -->
            <div class="td-reply-wrap">
                <h4 class="td-reply-title">Kirim Balasan Tiket</h4>
                <form @submit.prevent="handleReplySubmit">

                    <!-- Textarea -->
                    <textarea
                        v-model="replyForm.content"
                        rows="4"
                        placeholder="Tulis jawaban..."
                        class="td-textarea"
                    ></textarea>

                    <!-- Status + tombol update status -->
                    <div class="td-status-row">
                        <div class="td-status-group">
                            <label class="td-status-label">Ubah Status</label>
                            <select v-model="statusForm.status" class="td-status-select">
                                <option v-if="ticket?.status==='pending'" value="pending" disabled>Menunggu</option>
                                <option value="on_progress">Diproses</option>
                                <option value="resolved">Diselesaikan</option>
                                <option value="rejected">Dibatalkan</option>
                            </select>
                        </div>
                        <button type="button" @click="openStatusModal" :disabled="loading" class="btn-status">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            {{ statusButtonText }}
                        </button>
                    </div>

                    <!-- Lampiran + kirim -->
                    <div class="td-action-row">
                        <label class="btn-attach">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                            Lampiran
                            <input type="file" multiple class="td-file-hidden" @change="handleFileChange" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.mp4" />
                        </label>
                        <button type="submit" :disabled="loading" class="btn-send">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            Kirim
                        </button>
                    </div>

                    <!-- Preview lampiran -->
                    <div v-if="previewFiles.length" class="td-preview-list">
                        <div v-for="(item, index) in previewFiles" :key="index" class="preview-item" @click="openFilePreview(item)">
                            <div class="preview-thumb">
                                <template v-if="item.file.type.includes('image')"><img :src="item.url" class="preview-thumb-img" /></template>
                                <template v-else-if="item.file.type.includes('pdf')"><span class="file-badge file-badge--red">PDF</span></template>
                                <template v-else-if="item.file.type.includes('msword')||item.file.type.includes('wordprocessingml')"><span class="file-badge file-badge--blue">DOC</span></template>
                                <template v-else-if="item.file.type.includes('video')"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg></template>
                                <template v-else><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></template>
                            </div>
                            <div class="preview-info">
                                <p class="preview-name">{{ item.file.name }}</p>
                                <p class="preview-size">{{ (item.file.size/1024).toFixed(1) }} KB</p>
                            </div>
                            <button type="button" class="preview-remove" @click.stop="removeAttachment(index)">&times;</button>
                        </div>
                    </div>

                </form>
            </div>
        </div>

    </div>
</template>

<style scoped>
* { box-sizing: border-box; }

/* ===== Page wrap ===== */
.td-wrap {
    padding: 16px;
    font-family: "Inter", "Segoe UI", sans-serif;
    max-width: 1000px;
    margin: 0 auto;
}
@media (min-width: 640px) { .td-wrap { padding: 24px; } }

/* ===== Back btn ===== */
.td-back-btn {
    display: inline-flex; align-items: center; gap: 6px;
    margin-bottom: 16px; padding: 7px 13px;
    background: white; border: 1px solid #e2e8f0; border-radius: 8px;
    font-size: 12.5px; font-weight: 600; color: #475569;
    cursor: pointer; transition: all 0.2s;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
}
.td-back-btn:hover { background: #f0f4ff; color: #2563eb; border-color: #bfdbfe; }

/* ===== Cards ===== */
.td-card {
    background: white; border-radius: 14px;
    border: 1px solid #e8edf3;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
    margin-bottom: 16px; overflow: hidden;
}

/* ===== Ticket info ===== */
.td-card-body { padding: 20px 16px; }
@media (min-width: 640px) { .td-card-body { padding: 24px; } }

.td-title { font-size: clamp(16px, 3vw, 20px); font-weight: 700; color: #0f172a; margin: 0 0 4px; }
.td-reporter { font-size: 12.5px; color: #64748b; margin: 0 0 14px; }
.td-reporter strong { color: #374151; }
.td-desc {
    font-size: 13.5px; color: #475569; white-space: pre-line;
    border-top: 1px solid #e8edf3; padding-top: 14px; margin: 0 0 14px;
    line-height: 1.6;
}

/* Attachments */
.td-attachments { margin-bottom: 14px; }
.td-attach-label { font-size: 12px; font-weight: 600; color: #374151; margin: 0 0 8px; }
.td-attach-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 8px;
}
@media (min-width: 480px) { .td-attach-grid { grid-template-columns: 1fr 1fr; } }
@media (min-width: 768px) { .td-attach-grid { grid-template-columns: 1fr 1fr 1fr; } }

.attach-item {
    display: flex; align-items: center; gap: 10px;
    padding: 8px 10px; border: 1px solid #e2e8f0; border-radius: 9px;
    background: white; cursor: pointer; transition: background 0.15s;
}
.attach-item:hover { background: #f8fafc; }
.attach-thumb {
    width: 40px; height: 40px; flex-shrink: 0;
    background: #f1f5f9; border-radius: 7px;
    display: flex; align-items: center; justify-content: center; overflow: hidden;
}
.attach-thumb-img { width: 100%; height: 100%; object-fit: cover; }
.attach-info { flex: 1; min-width: 0; }
.attach-name { font-size: 12px; font-weight: 500; color: #374151; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 0; }
.attach-size { font-size: 10px; color: #9ca3af; margin: 0; }
.attach-dl { flex-shrink: 0; }

/* Badges */
.td-badges { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
.badge { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 20px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
.badge--blue   { background: #dbeafe; color: #1d4ed8; }
.badge--yellow { background: #fef9c3; color: #92400e; }
.badge--green  { background: #dcfce7; color: #166534; }
.badge--red    { background: #fee2e2; color: #991b1b; }

.td-completed { font-size: 11.5px; color: #64748b; font-style: italic; }
.td-completed--green { color: #16a34a; }
.td-completed--red { color: #dc2626; }
.td-completed--yellow { color: #d97706; }

/* ===== Chat ===== */
.td-chat-header {
    background: #f8fafc; padding: 12px 16px;
    border-bottom: 1px solid #e8edf3;
}
.td-chat-header-label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.06em; }

.td-chat-body {
    padding: 16px;
    max-height: 420px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 14px;
    background: #fafbfc;
}

.chat-row { display: flex; }
.chat-row--left  { justify-content: flex-start; }
.chat-row--right { justify-content: flex-end; }

.chat-group { display: flex; align-items: flex-start; gap: 8px; max-width: 82%; }
@media (min-width: 640px) { .chat-group { max-width: 75%; } }

.chat-group--right { flex-direction: row-reverse; }

.chat-avatar { width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0; object-fit: cover; }

.chat-content { flex: 1; min-width: 0; }

.chat-meta { display: flex; align-items: center; gap: 6px; margin-bottom: 4px; }
.chat-meta--left  { justify-content: flex-start; }
.chat-meta--right { justify-content: flex-end; }
.chat-name { font-size: 11.5px; font-weight: 600; color: #374151; }
.chat-time { font-size: 10px; color: #9ca3af; }

.chat-bubble { border-radius: 16px; padding: 10px 14px; word-break: break-word; }
.chat-bubble--user  { background: #f1f5f9; border-top-left-radius: 4px; }
.chat-bubble--admin { background: #1d4ed8; color: white; border-top-right-radius: 4px; }

.chat-text { font-size: 13px; line-height: 1.55; margin: 0; white-space: pre-line; }

.chat-date { font-size: 9.5px; color: #94a3b8; margin-top: 3px; display: block; }
.chat-date--right { text-align: right; }

/* Chat attachments */
.chat-attachments { margin-top: 8px; display: flex; flex-direction: column; gap: 6px; }
.chat-attach-item {
    display: flex; align-items: center; gap: 8px;
    padding: 7px 8px; border-radius: 9px; cursor: pointer;
    background: white; border: 1px solid #e2e8f0;
    transition: background 0.15s;
}
.chat-attach-item:hover { background: #f8fafc; }
.chat-attach-item--admin { background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.2); }
.chat-attach-item--admin:hover { background: rgba(255,255,255,0.2); }
.chat-attach-thumb { width: 28px; height: 28px; flex-shrink: 0; background: #f1f5f9; border-radius: 6px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.chat-attach-info { flex: 1; min-width: 0; }
.chat-attach-name { font-size: 11px; font-weight: 500; color: #374151; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 0; }
.chat-attach-name--white { color: white; }
.chat-attach-size { font-size: 9.5px; color: #9ca3af; margin: 0; }
.chat-attach-size--light { color: rgba(219,234,254,0.8); }

/* File badges */
.file-badge { font-size: 9px; font-weight: 700; padding: 2px 4px; border-radius: 3px; color: white; }
.file-badge--red   { background: #ef4444; }
.file-badge--blue  { background: #2563eb; }
.file-badge--green { background: #16a34a; }

/* ===== Reply form ===== */
.td-reply-wrap {
    padding: 16px;
    border-top: 1px solid #e8edf3;
    background: white;
}
@media (min-width: 640px) { .td-reply-wrap { padding: 20px 24px; } }

.td-reply-title { font-size: 13px; font-weight: 700; color: #374151; margin: 0 0 12px; }

.td-textarea {
    width: 100%; padding: 12px 14px;
    border: 1.5px solid #e2e8f0; border-radius: 12px;
    font-size: 13.5px; color: #0f172a; font-family: inherit;
    resize: none; outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
    margin-bottom: 12px;
}
.td-textarea:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }

/* Status row */
.td-status-row {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 10px;
}
@media (min-width: 480px) {
    .td-status-row { flex-direction: row; align-items: flex-end; gap: 10px; }
}

.td-status-group { display: flex; flex-direction: column; gap: 5px; flex: 1; }
.td-status-label { font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.06em; }
.td-status-select {
    width: 100%; padding: 9px 12px;
    border: 1.5px solid #e2e8f0; border-radius: 9px;
    font-size: 13px; color: #1e293b; background: white; outline: none;
    appearance: none; cursor: pointer;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center; background-size: 12px;
    padding-right: 30px;
}

.btn-status {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 9px 16px;
    background: #1d4ed8; color: white; border: none; border-radius: 9px;
    font-size: 12.5px; font-weight: 600; cursor: pointer;
    font-family: inherit; white-space: nowrap;
    transition: background 0.15s;
    width: 100%;
}
.btn-status:hover:not(:disabled) { background: #1e40af; }
.btn-status:disabled { opacity: 0.6; cursor: not-allowed; }
@media (min-width: 480px) { .btn-status { width: auto; } }

/* Action row (lampiran + kirim) */
.td-action-row {
    display: flex; align-items: center; gap: 8px;
    margin-bottom: 10px; flex-wrap: wrap;
}

.btn-attach {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 14px;
    background: #f1f5f9; color: #475569; border-radius: 9px;
    font-size: 12.5px; font-weight: 600; cursor: pointer;
    transition: background 0.15s;
}
.btn-attach:hover { background: #e2e8f0; }
.td-file-hidden { display: none; }

.btn-send {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 18px;
    background: #1d4ed8; color: white; border: none; border-radius: 9px;
    font-size: 12.5px; font-weight: 600; cursor: pointer; font-family: inherit;
    transition: background 0.15s;
}
.btn-send:hover:not(:disabled) { background: #1e40af; }
.btn-send:disabled { opacity: 0.6; cursor: not-allowed; }

/* Preview lampiran */
.td-preview-list { display: flex; flex-wrap: wrap; gap: 8px; }

.preview-item {
    display: flex; align-items: center; gap: 8px;
    position: relative;
    padding: 8px 32px 8px 10px;
    border: 1px solid #e2e8f0; border-radius: 9px;
    background: white; cursor: pointer;
    min-width: 150px; max-width: 220px;
    transition: border-color 0.15s;
}
.preview-item:hover { border-color: #93c5fd; }

.preview-thumb { width: 36px; height: 36px; flex-shrink: 0; background: #f1f5f9; border-radius: 7px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.preview-thumb-img { width: 100%; height: 100%; object-fit: cover; }
.preview-info { flex: 1; min-width: 0; }
.preview-name { font-size: 11.5px; font-weight: 500; color: #374151; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 0; }
.preview-size { font-size: 10px; color: #9ca3af; text-transform: uppercase; margin: 0; }

.preview-remove {
    position: absolute; top: 4px; right: 4px;
    width: 18px; height: 18px;
    background: #f1f5f9; color: #64748b; border: none; border-radius: 50%;
    font-size: 14px; line-height: 1; display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: background 0.15s, color 0.15s;
}
.preview-remove:hover { background: #ef4444; color: white; }

/* ===== Modals ===== */
.modal-overlay {
    position: fixed; inset: 0;
    background: rgba(15,23,42,0.55); backdrop-filter: blur(3px);
    display: flex; align-items: center; justify-content: center;
    z-index: 9999; padding: 20px;
}
.confirm-modal-box {
    background: white; border-radius: 16px;
    width: 100%; max-width: 360px;
    padding: 36px 24px 28px; text-align: center;
    box-shadow: 0 20px 60px rgba(0,0,0,0.18);
    animation: modalIn 0.25s ease;
}
@keyframes modalIn { from { opacity:0; transform: translateY(-10px) scale(0.97); } to { opacity:1; transform: none; } }

.loading-icon-wrap { width: 80px; height: 80px; margin: 0 auto 16px; display: flex; align-items: center; justify-content: center; }
.loading-spinner { width: 48px; height: 48px; border: 4px solid #e2e8f0; border-top-color: #1d4ed8; border-radius: 50%; animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

.confirm-icon-wrap { position: relative; width: 80px; height: 80px; margin: 0 auto 16px; }
.confirm-icon-circle { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
.circle-draw { animation: drawCircle 0.5s ease forwards 0.1s; }
@keyframes drawCircle { to { stroke-dashoffset: 0; } }
.confirm-icon-inner { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
.confirm-icon-svg { width: 28px; height: 28px; animation: popIn 0.3s cubic-bezier(0.34,1.56,0.64,1) forwards 0.45s; opacity: 0; transform: scale(0.4); }
@keyframes popIn { to { opacity:1; transform: scale(1); } }

.confirm-title { font-size: 18px; font-weight: 700; color: #0f172a; margin: 0 0 6px; animation: fadeUp 0.3s ease forwards 0.4s; opacity: 0; transform: translateY(8px); }
.confirm-text { font-size: 13.5px; color: #64748b; margin: 0 0 24px; animation: fadeUp 0.3s ease forwards 0.5s; opacity: 0; transform: translateY(8px); }
@keyframes fadeUp { to { opacity:1; transform: translateY(0); } }

.confirm-actions { display: flex; gap: 10px; justify-content: center; animation: fadeUp 0.3s ease forwards 0.55s; opacity: 0; transform: translateY(8px); }
.confirm-actions--center { justify-content: center; }

.btn-confirm-cancel { flex: 1; padding: 10px 0; background: #64748b; color: white; border: none; border-radius: 9px; font-size: 13.5px; font-weight: 700; cursor: pointer; }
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