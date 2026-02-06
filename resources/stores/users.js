import { handleError } from "@/helpers/errorHelper";
import { axiosInstance } from "@/plugins/axios";
import { defineStore } from "pinia";

export const useUserStore = defineStore("user", {
    state: () => ({
        users: [],
        loading: false,
        error: null,
        success: null,
    }),
    actions: {
        async fetchUsers(search = '') {
            this.loading = true;
            this.error = null;

            try {
                const response = await axiosInstance.get('/users', {
                    params: { search }
                });
                this.users = response.data.data;
            } catch (error) {
                this.error = handleError(error);
            } finally {
                this.loading = false;
            }
        },

        async createUser(userData) {
            this.loading = true;
            this.error = null;

            try {
                const response = await axiosInstance.post('/users', userData);
                this.success = response.data.message;
                await this.fetchUsers(); // Refresh list
                return response.data;
            } catch (error) {
                this.error = handleError(error);
                throw error;
            } finally {
                this.loading = false;
            }
        },

        async updateUser(id, userData) {
            this.loading = true;
            this.error = null;

            try {
                const response = await axiosInstance.put(`/users/${id}`, userData);
                this.success = response.data.message;
                await this.fetchUsers(); // Refresh list
                return response.data;
            } catch (error) {
                this.error = handleError(error);
                throw error;
            } finally {
                this.loading = false;
            }
        },

        async deleteUser(id) {
            this.loading = true;
            this.error = null;

            try {
                const response = await axiosInstance.delete(`/users/${id}`);
                this.success = response.data.message;
                await this.fetchUsers(); // Refresh list
                return response.data;
            } catch (error) {
                this.error = handleError(error);
                throw error;
            } finally {
                this.loading = false;
            }
        }
    }
});