import { defineStore } from 'pinia'
import axios from '@/plugins/axios'

export const useVerificationStore = defineStore('verification', {
    state: () => ({
        pendingCount: 0,
    }),

    actions: {
        async fetchPendingCount() {
            try {
                const res = await axios.get('/verification/pending')
                const data = res.data.data || []
                this.pendingCount = Array.isArray(data) ? data.length : 0
            } catch (error) {
                console.error('Failed to fetch pending verification count:', error)
                this.pendingCount = 0
            }
        },
    },
})