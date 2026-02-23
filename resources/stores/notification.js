import { defineStore } from 'pinia'
import axios from '@/plugins/axios'

export const useNotificationStore = defineStore('notification', {
    state: () => ({
        notifications: [],
        groupedNotifications: [],
        unreadCount: 0,
        loading: false,
        error: null
    }),

    actions: {
        async fetchNotifications(filters = {}) {
            this.loading = true
            try {
                const response = await axios.get('/notifications', { params: filters })
                this.notifications = response.data.data.data
                return response.data
            } catch (error) {
                this.error = error.response?.data?.message || 'Gagal memuat notifikasi'
                throw error
            } finally {
                this.loading = false
            }
        },

        async fetchGroupedNotifications(filters = {}) {
            this.loading = true
            try {
                const response = await axios.get('/notifications/grouped', { params: filters })
                this.groupedNotifications = response.data.data
                return response.data
            } catch (error) {
                this.error = error.response?.data?.message || 'Gagal memuat notifikasi'
                throw error
            } finally {
                this.loading = false
            }
        },

        async fetchGroupDetails(relatedType, relatedId, type) {
            try {
                const response = await axios.get('/notifications/group-details', {
                    params: { related_type: relatedType, related_id: relatedId, type }
                })
                return response.data.data
            } catch (error) {
                this.error = error.response?.data?.message || 'Gagal memuat detail'
                throw error
            }
        },

        async fetchUnreadCount() {
            try {
                const response = await axios.get('/notifications/unread-count')
                this.unreadCount = response.data.data.count
            } catch (error) {
                console.error('Failed to fetch unread count:', error)
            }
        },

        async markAsRead(id) {
            try {
                await axios.post(`/notifications/${id}/read`)
                await this.fetchUnreadCount()
                await this.fetchGroupedNotifications()
            } catch (error) {
                this.error = error.response?.data?.message || 'Gagal menandai sebagai dibaca'
                throw error
            }
        },

        async markAllAsRead() {
            try {
                await axios.post('/notifications/mark-all-read')
                this.unreadCount = 0
                await this.fetchGroupedNotifications()
            } catch (error) {
                this.error = error.response?.data?.message || 'Gagal menandai semua sebagai dibaca'
                throw error
            }
        },

        async deleteNotification(id) {
            try {
                await axios.delete(`/notifications/${id}`)
                await this.fetchUnreadCount()
                await this.fetchGroupedNotifications()
            } catch (error) {
                this.error = error.response?.data?.message || 'Gagal menghapus notifikasi'
                throw error
            }
        }
    }
})