import { defineStore } from 'pinia'
import axiosInstance from '@/plugins/axios'

export const useTicketStore = defineStore('ticket', {
  state: () => ({
    tickets: [],
    loading: false,
    success: null,
    error: null,
  }),

  actions: {
    async fetchTickets(params = {}) {
      this.loading = true
      try {
        const res = await axiosInstance.get('/ticket', { params })
        this.tickets = res.data.data
      } catch (e) {
        this.error = e.response?.data?.message || e.message
      } finally {
        this.loading = false
      }
    },

    async fetchUserTickets(params = {}) {
      this.loading = true
      try {
        const res = await axiosInstance.get('/user/tickets', { params })
        this.tickets = res.data.data
      } catch (e) {
        this.error = e.response?.data?.message || e.message
      } finally {
        this.loading = false
      }
    },

    async fetchTicket(code) {
      this.loading = true
      try {
        const res = await axiosInstance.get(`/ticket/${code}`)
        return res.data.data
      } catch (e) {
        this.error = e.response?.data?.message || e.message
      } finally {
        this.loading = false
      }
    },

    async updateTicketStatus(code, status) {
        this.loading = true
        try {
            console.log('Sending update request:', { code, status })
            
            const res = await axiosInstance.put(`/ticket/${code}/status`, { status })
            
            console.log('Update response:', res.data)

            this.success = res.data.message

            if (res.data.data) {
                this.updateTicketInList(res.data.data)
                return res.data.data
            }
            
        } catch (e) {
            console.error('Store update error:', e.response?.data || e.message)
            this.error = e.response?.data?.message || e.message
            
            // Tampilkan error spesifik dari backend
            if (e.response?.data?.error) {
                throw new Error(e.response.data.message + ': ' + e.response.data.error)
            }
            throw e
        } finally {
            this.loading = false
        }
    },

    updateTicketInList(updatedTicket) {
      const index = this.tickets.findIndex(t => t.code === updatedTicket.code)
      if (index !== -1) {
        this.tickets[index] = updatedTicket
      } else {
        this.tickets.unshift(updatedTicket)
      }
    },
    
    async addTicketReply(code, formData) {
      this.loading = true
      try {
        const res = await axiosInstance.post(`/ticket/${code}/reply`, formData, {
          headers: {
            'Content-Type': 'multipart/form-data'
          }
        })
        this.success = res.data.message
        return res.data.data
      } catch (e) {
        this.error = e.response?.data?.message || e.message
        throw e
      } finally {
        this.loading = false
      }
    },

    async createTicket(data) {
      this.loading = true
      this.error = null
      try {
        let res
        if (data instanceof FormData) {
          res = await axiosInstance.post('/ticket', data, {
            headers: { 'Content-Type': 'multipart/form-data' }
          })
        } else {
          res = await axiosInstance.post('/ticket', data)
        }
        this.success = res.data.message
        return res.data.data
      } catch (e) {
        this.error = e.response?.data?.errors || { message: e.response?.data?.message || e.message }
        throw e
      } finally {
        this.loading = false
      }
    }
  }
})
