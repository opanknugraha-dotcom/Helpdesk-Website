import { defineStore } from "pinia";
import axios from "@/plugins/axios";
import { handleError } from "@/helpers/errorHelper";

export const useDashboardStore = defineStore("dashboard", {
    state: () => ({
        statistic: null,
        loading: false,
        error: null,
        success: null,
    }),

    actions: {
        async fetchStatistics(filter = 'month') {
            this.loading = true
            this.error = null 

            try {
                const response = await axios.get(`dashboard/statistics`, {
                    params: { filter }
                })

                this.statistic = response.data.data
                this.success = response.data.message
            } catch (error) {
                this.error = handleError(error)
            } finally {
                this.loading = false
            }
        }
    }
})