<script setup>
import { ref, onMounted, computed, nextTick, watch } from 'vue'
import { useTicketStore } from '@/stores/ticket'
import { useAuthStore } from '@/stores/auth'
import { storeToRefs } from 'pinia'
import Swal from 'sweetalert2'
import { DateTime } from 'luxon'
import { useRoute, useRouter } from 'vue-router'
import feather from 'feather-icons'

const route = useRoute()
const router = useRouter()

const ticketStore = useTicketStore()
const { loading } = storeToRefs(ticketStore)

const authStore = useAuthStore()
const { user: authUser } = storeToRefs(authStore)

const chatContainer = ref(null)

const scrollToBottom = () => {
  nextTick(() => {
    if (chatContainer.value) {
      chatContainer.value.scrollTop = chatContainer.value.scrollHeight
    }
  })
}

// ===========================
// DATA
// ===========================
const ticket = ref({})
const replyForm = ref({ content: '' })
const replyAttachments = ref([])

// ===========================
// HELPER: cek pesan milik user login (WhatsApp style)
// ===========================
const isMine = (reply) => reply?.user?.id === authUser.value?.id

// Preview URLs for files selected for reply
const previewFiles = computed(() =>
  replyAttachments.value.map((file) => ({ file, url: URL.createObjectURL(file) }))
)

const handleFileChange = (event) => {
  const files = Array.from(event.target.files)
  replyAttachments.value.push(...files)
  event.target.value = ''
}

const removeAttachment = (index) => {
  URL.revokeObjectURL(previewFiles.value[index].url)
  replyAttachments.value.splice(index, 1)
}

const openFilePreview = (item) => {
  const url = item.url
  const type = item.file.type

  const isOfficeDoc =
    type.includes('msword') ||
    type.includes('wordprocessingml') ||
    type.includes('officedocument') ||
    type.includes('excel') ||
    type.includes('spreadsheetml')

  if (isOfficeDoc) {
    const link = document.createElement('a')
    link.href = url
    link.download = item.file.name
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
  } else {
    window.open(url, '_blank')
  }
}

const openReplyAttachment = (attachment) => {
  const url = `/storage/${attachment.file_path}`
  const type = attachment.mime_type

  const isOfficeDoc =
    type.includes('msword') ||
    type.includes('wordprocessingml') ||
    type.includes('officedocument') ||
    type.includes('excel') ||
    type.includes('spreadsheetml')

  if (isOfficeDoc) {
    const fullUrl = `${window.location.origin}${url}`
    const viewerUrl = `https://docs.google.com/gview?url=${encodeURIComponent(fullUrl)}&embedded=true`
    window.open(viewerUrl, '_blank')
  } else if (type.includes('image') || type.includes('pdf')) {
    window.open(url, '_blank')
  } else if (type.includes('video')) {
    window.open(url, '_blank')
  } else {
    const link = document.createElement('a')
    link.href = url
    link.download = attachment.file_name
    link.target = '_blank'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
  }
}

const fetchTicketDetail = async () => {
  const data = await ticketStore.fetchTicket(route.params.code)
  if (data) {
    ticket.value = data
    scrollToBottom()
  }
}

// Compute last updated time: prefer latest reply.created_at, otherwise ticket.updated_at
const lastUpdatedIso = computed(() => {
  if (!ticket.value) return null
  let last = ticket.value.updated_at || ticket.value.created_at || null

  if (ticket.value.ticket_replies && ticket.value.ticket_replies.length) {
    const latestReply = ticket.value.ticket_replies.reduce((a, b) =>
      a.created_at > b.created_at ? a : b
    )
    if (latestReply && latestReply.created_at) {
      if (!last || latestReply.created_at > last) last = latestReply.created_at
    }
  }
  return last
})

// Attachments uploaded at ticket creation are saved on the initial reply; derive them here
const ticketAttachments = computed(() => {
  if (!ticket.value) return []
  const owner = ticket.value.user
  if (!owner) return []

  const ownerReplies = (ticket.value.ticket_replies || []).filter(
    (r) => r.user && r.user.id === owner.id && r.attachments && r.attachments.length
  )
  if (!ownerReplies.length) return []
  const initial = ownerReplies.reduce((a, b) => (a.created_at < b.created_at ? a : b))
  return initial.attachments || []
})

const handleReplySubmit = async () => {
  const hasContent = replyForm.value.content && replyForm.value.content.trim()
  const hasAttachments = replyAttachments.value.length > 0

  if (!hasContent && !hasAttachments) {
    Swal.fire('Peringatan', 'Silakan isi pesan atau lampirkan file', 'warning')
    return
  }

  const formData = new FormData()
  if (hasContent) formData.append('content', replyForm.value.content.trim())
  replyAttachments.value.forEach((file) => formData.append('attachments[]', file))

  try {
    Swal.fire({
      title: 'Mengirim...',
      text: 'Mohon tunggu',
      allowOutsideClick: false,
      didOpen: () => Swal.showLoading()
    })

    await ticketStore.addTicketReply(route.params.code, formData)

    replyForm.value.content = ''
    replyAttachments.value = []

    await Swal.fire({
      icon: 'success',
      title: 'Berhasil!',
      text: 'Balasan berhasil dikirim',
      timer: 1500,
      showConfirmButton: false
    })

    await fetchTicketDetail()
    scrollToBottom()
  } catch (e) {
    Swal.fire('Error', e.response?.data?.message || 'Gagal mengirim reply', 'error')
  }
}

const goBack = () => router.push({ name: 'app.dashboard' })

// setiap ticket berubah → refresh icon feather
watch(
  () => ticket.value?.ticket_replies?.length,
  () => nextTick(() => feather.replace())
)

onMounted(async () => {
  await fetchTicketDetail()
  feather.replace()
})
</script>

<template>
  <div class="p-6 bg-[#F6F7FB] min-h-screen">
    <!-- Back link -->
    <button
      @click="goBack"
      class="mb-4 inline-flex items-center text-sm text-gray-500 hover:text-blue-600 transition"
    >
      <i data-feather="arrow-left" class="w-4 h-4 mr-2"></i>
      Back to Dashboard
    </button>

    <!-- Ticket Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
      <h3 class="text-xl font-bold text-gray-900">{{ ticket?.title || 'Loading...' }}</h3>
      <p class="text-sm text-gray-500 mt-1">{{ ticket?.user?.name || '-' }}</p>

      <div class="flex items-center flex-wrap gap-2 mt-4">
        <span   
          class="px-3 py-1 text-xs font-semibold rounded-full"
          :class="{
            'bg-blue-100 text-blue-700': ticket?.status === 'pending',
            'bg-yellow-100 text-yellow-700': ticket?.status === 'on_progress',
            'bg-green-100 text-green-700': ticket?.status === 'resolved',
            'bg-red-100 text-red-700': ticket?.status === 'rejected'
          }"
        >
          {{ ticket?.status ? ticket?.status.replace('_', ' ') : '' }}
        </span>

        <span
          class="px-3 py-1 text-xs font-semibold rounded-full"
          :class="{
            'bg-red-100 text-red-700': ticket?.priority === 'high',
            'bg-yellow-100 text-yellow-700': ticket?.priority === 'medium',
            'bg-green-100 text-green-700': ticket?.priority === 'low'
          }"
        >
          {{ ticket?.priority }}
        </span>

        <span class="text-xs text-gray-400">
          • Dibuat pada
          <span class="text-gray-600 font-medium">
            {{ ticket?.created_at
              ? DateTime.fromISO(ticket.created_at).toFormat('dd MMMM yyyy, HH:mm')
              : '-' }}
          </span>
        </span>
      </div>

      <div class="mt-5 pt-4 border-t border-gray-200">
        <p class="text-sm text-gray-600 whitespace-pre-line">
          {{ ticket?.description || '-' }}
        </p>

        <p class="text-xs text-gray-400 mt-4">
          Terakhir diupdate:
          <span class="text-gray-600 font-medium">
            {{ lastUpdatedIso ? DateTime.fromISO(lastUpdatedIso).toFormat('dd MMMM yyyy, HH:mm') : '-' }}
          </span>
        </p>
      </div>
    </div>

    <!-- Discussion Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-200">
        <h4 class="text-sm font-semibold text-gray-800">Ticket Discussion</h4>
      </div>

      <!-- Chat area -->
      <div
        ref="chatContainer"
        class="px-6 py-6 space-y-6 max-h-[520px] overflow-y-auto bg-[#F7F9FC]"
      >
        <div
          v-for="reply in ticket.ticket_replies"
          :key="reply.id"
          class="flex"
          :class="isMine(reply) ? 'justify-end' : 'justify-start'"
        >
          <div class="flex items-end gap-3 max-w-[75%]" :class="isMine(reply) ? 'flex-row-reverse' : ''">
            <!-- Avatar (lawan saja) -->
            <img
              v-if="!isMine(reply)"
              :src="`https://ui-avatars.com/api/?name=${reply.user.name}&background=4F46E5&color=fff`"
              class="w-10 h-10 rounded-full flex-shrink-0"
            />

            <div class="min-w-0">
              <div class="flex items-center gap-2 mb-2" :class="isMine(reply) ? 'justify-end text-right' : ''">
                <span v-if="!isMine(reply)" class="text-xs font-semibold text-gray-800">
                  {{ reply.user.name }}
                </span>
                <span class="text-[11px] text-gray-400">
                  {{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat('HH:mm') : '-' }}
                </span>
              </div>

              <!-- Bubble -->
              <div
                class="px-4 py-3 shadow-sm"
                :class="isMine(reply)
                  ? 'bg-[#DCF8C6] rounded-2xl rounded-br-md'
                  : 'bg-white border border-gray-200 rounded-2xl rounded-bl-md'"
              >
                <p v-if="reply.content" class="text-sm text-gray-900 whitespace-pre-line">
                  {{ reply.content }}
                </p>

                <div v-if="reply.attachments?.length" class="mt-3 space-y-2">
                  <button
                    v-for="attachment in reply.attachments"
                    :key="attachment.id"
                    type="button"
                    class="w-full flex items-center gap-3 p-2 bg-white border border-gray-200 rounded-xl hover:bg-gray-50 transition text-left"
                    @click="openReplyAttachment(attachment)"
                  >
                    <div class="w-9 h-9 rounded-lg bg-gray-100 flex items-center justify-center overflow-hidden">
                      <template v-if="attachment.mime_type.includes('image')">
                        <img :src="`/storage/${attachment.file_path}`" class="w-full h-full object-cover" />
                      </template>
                      <template v-else>
                        <i data-feather="file" class="w-4 h-4 text-gray-600"></i>
                      </template>
                    </div>

                    <div class="min-w-0">
                      <p class="text-xs font-semibold text-gray-800 truncate">{{ attachment.file_name }}</p>
                      <p class="text-[10px] text-gray-400">{{ (attachment.file_size / 1024).toFixed(1) }} KB</p>
                    </div>

                    <i data-feather="download" class="w-4 h-4 text-gray-500 ml-auto"></i>
                  </button>
                </div>
              </div>

              <div class="text-[11px] text-gray-400 mt-2" :class="isMine(reply) ? 'text-right' : ''">
                {{ reply.created_at ? DateTime.fromISO(reply.created_at).toFormat('dd MMM yyyy') : '' }}
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Reply Form -->
      <div class="px-6 py-5 border-t border-gray-200 bg-white">
        <form @submit.prevent="handleReplySubmit" class="space-y-3">
          <textarea
            v-model="replyForm.content"
            rows="5"
            placeholder="Write your reply..."
            class="w-full px-4 py-4 border border-gray-300 rounded-2xl text-sm
                   focus:outline-none focus:ring-2 focus:ring-blue-500 bg-gray-50"
          ></textarea>

          <div class="flex items-center justify-between">
            <label
              class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-xl cursor-pointer hover:bg-gray-200 transition text-sm"
            >
              <i data-feather="image" class="w-4 h-4"></i>
              <span>Upload Image</span>
              <input type="file" multiple class="hidden" @change="handleFileChange" />
            </label>

            <button
              type="submit"
              :disabled="loading"
              class="inline-flex items-center gap-2 px-6 py-2.5 bg-[#2F4B79] text-white rounded-xl text-sm font-semibold hover:opacity-95 transition disabled:opacity-60"
            >
              <i data-feather="send" class="w-4 h-4"></i>
              <span v-if="!loading">Send</span>
              <span v-else>Loading...</span>
            </button>
          </div>

          <!-- Preview attachments -->
          <div v-if="previewFiles.length" class="flex flex-wrap gap-3 pt-2">
            <div
              v-for="(item, index) in previewFiles"
              :key="index"
              class="relative group flex items-center gap-3 p-3 pr-10 bg-white border border-gray-200 rounded-xl shadow-sm hover:border-blue-300 transition cursor-pointer"
              style="min-width: 220px; max-width: 280px;"
              @click="openFilePreview(item)"
            >
              <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center overflow-hidden">
                <template v-if="item.file.type.includes('image')">
                  <img :src="item.url" class="w-full h-full object-cover" />
                </template>
                <template v-else>
                  <i data-feather="file" class="w-5 h-5 text-gray-500"></i>
                </template>
              </div>

              <div class="min-w-0">
                <p class="text-xs font-semibold text-gray-800 truncate">{{ item.file.name }}</p>
                <p class="text-[10px] text-gray-400 uppercase">{{ (item.file.size / 1024).toFixed(1) }} KB</p>
              </div>

              <button
                type="button"
                class="absolute top-2 right-2 w-6 h-6 flex items-center justify-center bg-gray-100 text-gray-500 rounded-full hover:bg-red-500 hover:text-white transition"
                @click.stop="removeAttachment(index)"
              >
                ×
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
