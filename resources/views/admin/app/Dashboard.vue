<script setup>
    import { onMounted, ref, watch, computed } from 'vue'
    import { useTicketStore } from '@/stores/ticket'
    import { storeToRefs } from 'pinia'
    import { debounce, capitalize } from 'lodash'
    import feather from 'feather-icons'
    import { DateTime } from 'luxon'

    const ticketStore = useTicketStore()
    const { tickets, success } = storeToRefs(ticketStore)
    const { fetchTickets } = ticketStore

    const filters = ref({
        search: '',
        status: '',
        priority: '',
        date: '',
    })

    // Hitung jumlah tiket berdasarkan status
    const countByStatus = (status) => {
        if (!tickets.value) return 0
        return tickets.value.filter(t => t.status === status).length
    }

    watch(filters, debounce(async () => {
        await fetchTickets(filters.value)
    }, 300), { deep: true })

    onMounted(async () => {
        await fetchTickets()
        feather.replace()
    })
    </script>

    <template>
  <div class="px-6 py-6">

    <!-- HEADER -->
    <div class="flex items-start justify-between mb-6">
      <div>
        <h2 class="text-2xl font-bold text-gray-900">My Tickets</h2>
      </div>
      <div class="flex items-center gap-3">
        <button class="inline-flex items-center px-4 py-2 bg-green-500 text-white text-sm font-semibold rounded-lg shadow hover:bg-green-600 transition">
          <i data-feather="message-circle" class="w-4 h-4 mr-2"></i>
          Chat Whatsapp
        </button>
        <RouterLink
          :to="{ name: 'app.ticket.create' }"
          class="inline-flex items-center px-4 py-2 bg-[#1D4ED8] text-white text-sm font-semibold rounded-lg shadow hover:bg-blue-800 transition"
        >
          <i data-feather="plus" class="w-4 h-4 mr-2"></i>
          Create Tickets
        </RouterLink>
      </div>
    </div>

    <!-- 4 CARDS STAT -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">

      <!-- MENUNGGU (Biru) -->
      <div class="relative rounded-2xl overflow-hidden shadow-md" style="background: linear-gradient(135deg, #5B9EF5 0%, #3D7FE0 50%, #5B8FE8 100%); min-height: 110px;">
        <!-- Decorative circle -->
        <div class="absolute -right-6 -top-6 w-28 h-28 rounded-full opacity-20 bg-white"></div>
        <div class="absolute -right-2 top-6 w-16 h-16 rounded-full opacity-10 bg-white"></div>

        <div class="relative p-5 h-full flex flex-col justify-between">
          <!-- Top: label + icon box -->
          <div class="flex items-start justify-between">
            <p class="text-xs font-bold text-white uppercase tracking-widest opacity-90">Menunggu</p>
            <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center">
              <i data-feather="clock" class="w-5 h-5 text-white"></i>
            </div>
          </div>
          <!-- Bottom: angka -->
          <p class="text-5xl font-bold text-white mt-3">{{ countByStatus('open') }}</p>
        </div>
      </div>

      <!-- DIPROSES (Orange) -->
      <div class="relative rounded-2xl overflow-hidden shadow-md" style="background: linear-gradient(135deg, #F5A623 0%, #E8891A 50%, #D4760F 100%); min-height: 110px;">
        <div class="absolute -right-6 -top-6 w-28 h-28 rounded-full opacity-20 bg-white"></div>
        <div class="absolute -right-2 top-6 w-16 h-16 rounded-full opacity-10 bg-white"></div>

        <div class="relative p-5 h-full flex flex-col justify-between">
          <div class="flex items-start justify-between">
            <p class="text-xs font-bold text-white uppercase tracking-widest opacity-90">Diproses</p>
            <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center">
              <i data-feather="activity" class="w-5 h-5 text-white"></i>
            </div>
          </div>
          <p class="text-5xl font-bold text-white mt-3">{{ countByStatus('onprogress') }}</p>
        </div>
      </div>

      <!-- DIBATALKAN (Merah) -->
      <div class="relative rounded-2xl overflow-hidden shadow-md" style="background: linear-gradient(135deg, #E86B6B 0%, #D44F4F 50%, #C43A3A 100%); min-height: 110px;">
        <div class="absolute -right-6 -top-6 w-28 h-28 rounded-full opacity-20 bg-white"></div>
        <div class="absolute -right-2 top-6 w-16 h-16 rounded-full opacity-10 bg-white"></div>

        <div class="relative p-5 h-full flex flex-col justify-between">
          <div class="flex items-start justify-between">
            <p class="text-xs font-bold text-white uppercase tracking-widest opacity-90">Dibatalkan</p>
            <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center">
              <i data-feather="x-circle" class="w-5 h-5 text-white"></i>
            </div>
          </div>
          <p class="text-5xl font-bold text-white mt-3">{{ countByStatus('rejected') }}</p>
        </div>
      </div>

      <!-- DISELESAIKAN (Hijau) -->
      <div class="relative rounded-2xl overflow-hidden shadow-md" style="background: linear-gradient(135deg, #3DBF7F 0%, #28A86A 50%, #1E9458 100%); min-height: 110px;">
        <div class="absolute -right-6 -top-6 w-28 h-28 rounded-full opacity-20 bg-white"></div>
        <div class="absolute -right-2 top-6 w-16 h-16 rounded-full opacity-10 bg-white"></div>

        <div class="relative p-5 h-full flex flex-col justify-between">
          <div class="flex items-start justify-between">
            <p class="text-xs font-bold text-white uppercase tracking-widest opacity-90">Diselesaikan</p>
            <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center">
              <i data-feather="check-circle" class="w-5 h-5 text-white"></i>
            </div>
          </div>
          <p class="text-5xl font-bold text-white mt-3">{{ countByStatus('resolved') }}</p>
        </div>
      </div>

    </div>

    <!-- FILTER ROW -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
      <div class="relative">
        <i data-feather="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input
          v-model="filters.search"
          type="text"
          placeholder="Cari Tiket..."
          class="w-full h-10 pl-10 pr-3 rounded-md border border-gray-200 bg-white text-sm
                 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
        />
      </div>

      <select v-model="filters.status" class="w-full h-10 rounded-md border border-gray-200 bg-white px-3 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
        <option value="">Semua Status</option>
        <option value="open">Open</option>
        <option value="onprogress">In Progress</option>
        <option value="resolved">Resolved</option>
        <option value="rejected">Rejected</option>
      </select>

      <select v-model="filters.priority" class="w-full h-10 rounded-md border border-gray-200 bg-white px-3 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
        <option value="">Semua Prioritas</option>
        <option value="low">Low</option>
        <option value="medium">Medium</option>
        <option value="high">High</option>
      </select>

      <select v-model="filters.date" class="w-full h-10 rounded-md border border-gray-200 bg-white px-3 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
        <option value="">Semua Tanggal</option>
        <option value="today">Hari Ini</option>
        <option value="week">Minggu Ini</option>
        <option value="month">Bulan Ini</option>
      </select>
    </div>

    <!-- LIST TICKETS -->
    <div class="space-y-4">
      <div
        v-for="ticket in tickets"
        :key="ticket.code"
        class="bg-white border border-gray-200 rounded-lg"
      >
        <RouterLink
          :to="{ name: 'app.ticket.detail', params: { code: ticket.code } }"
          class="block p-5 hover:no-underline"
        >
          <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="font-semibold text-gray-900 truncate">{{ ticket.title }}</h3>

                <span class="px-3 py-1 text-xs font-medium rounded-full"
                  :class="{
                    'text-blue-700 bg-blue-100': ticket.status === 'open',
                    'text-yellow-700 bg-yellow-100': ticket.status === 'onprogress',
                    'text-green-700 bg-green-100': ticket.status === 'resolved',
                    'text-red-700 bg-red-100': ticket.status === 'rejected'
                  }">
                  {{ capitalize(ticket.status) }}
                </span>

                <span class="px-3 py-1 text-xs font-medium rounded-full"
                  :class="{
                    'text-red-700 bg-red-100': ticket.priority === 'high',
                    'text-yellow-700 bg-yellow-100': ticket.priority === 'medium',
                    'text-green-700 bg-green-100': ticket.priority === 'low'
                  }">
                  {{ capitalize(ticket.priority) }}
                </span>
              </div>

              <p class="text-xs text-gray-500 mt-2">
                #{{ ticket.code }} • Dibuat pada
                {{ DateTime.fromISO(ticket.created_at).toFormat('dd MMMM yyyy, HH:mm') }}
              </p>

              <p class="text-sm text-gray-600 mt-2">{{ ticket.description }}</p>

              <div class="flex items-center gap-4 mt-4 text-xs text-gray-500">
                <div class="flex items-center">
                  <i data-feather="message-square" class="w-4 h-4 mr-1"></i>
                  <span>{{ ticket.ticket_replies?.length || 0 }} balasan</span>
                </div>
                <div class="flex items-center">
                  <i data-feather="clock" class="w-4 h-4 mr-1"></i>
                  <span>Terakhir diupdate {{ DateTime.fromISO(ticket.updated_at).toFormat('dd MMMM yyyy, HH:mm') }}</span>
                </div>
              </div>
            </div>

            <i data-feather="chevron-right" class="w-5 h-5 text-gray-300 mt-1"></i>
          </div>
        </RouterLink>
      </div>
    </div>

  </div>
</template>