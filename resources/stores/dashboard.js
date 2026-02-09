import { defineStore } from "pinia";
import axios from "@/plugins/axios"; // Menggunakan plugin axios kamu
import { handleError } from "@/helpers/errorHelper";

export const useDashboardStore = defineStore("dashboard", {
    state: () => ({
        statistic: null,
        loading: false,
        error: null,
        success: null,
    }),

    actions: {
        // Tambahkan parameter filter dengan default 'month'
        async fetchStatistics(filter = 'month') {
            this.loading = true
            this.error = null // Reset error setiap kali fetch baru

            try {
                // Gunakan variable 'axios' sesuai import di atas
                // Tambahkan query parameter ?filter agar backend tahu range datanya
                const response = await axios.get(`dashboard/statistics`, {
                    params: { filter }
                })

                // Pastikan struktur ini sesuai dengan return response()->json() di Laravel
                this.statistic = response.data.data
                this.success = response.data.message
            } catch (error) {
                // Menggunakan helper error kamu
                this.error = handleError(error)
            } finally {
                this.loading = false
            }
        }
    }
})