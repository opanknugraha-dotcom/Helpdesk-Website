import { handleError } from "@/helpers/errorHelper";
// PERBAIKAN 1: Import tanpa kurung kurawal karena menggunakan 'export default'
import axios from "@/plugins/axios"; 
import { defineStore } from "pinia";
import router from "@/router";

export const useAuthStore = defineStore("auth", {
    state: () => ({
        user: null,
        loading: false,
        error: null,
        success: null,
    }),
    getters: {
        token: () => sessionStorage.getItem('token'),
        isAuthenticated: (state) => !!state.user,
    },
    actions: {
        async login(credentials) {
            this.loading = true
            this.error = null

            try {
                // PERBAIKAN 2: Ganti axiosInstance menjadi axios
                const response = await axios.post('/login', credentials)

                const token = response.data.data.token

                sessionStorage.setItem('token', token)

                this.user = response.data.data.user
                this.success = response.data.message

                if (response.data.data.user.role === 'admin') {
                    router.push({ name: 'admin.dashboard' })
                } else {
                    router.push({ name: 'app.dashboard' })
                }
            } catch (error) {
                this.error = handleError(error)
            } finally {
                this.loading = false
            }
        },

        async checkAuth() {
            this.loading = true;
            try {
                // PERBAIKAN 3: Ganti axiosInstance menjadi axios
                const response = await axios.get('/me');
                this.user = response.data.data;
                return this.user;
            } catch (error) {
                if (error.response && error.response.status === 401) {
                    sessionStorage.removeItem('token');
                    throw new Error("Unauthorized");
                }
                this.error = handleError(error);
            } finally {
                this.loading = false;
            }
        },

        async register(formData) {
            this.loading = true
            this.error = null

            try {
                // PERBAIKAN 4: Ganti axiosInstance menjadi axios
                const response = await axios.post('/register', formData)

                this.success = response.data.message

                router.push({ name: 'login' })
            } catch (error) {
                this.error = handleError(error)
            } finally {
                this.loading = false
            }
        },

        async logout() {
            this.loading = true

            try {
                // PERBAIKAN 5: Ganti axiosInstance menjadi axios
                await axios.post('/logout')

                sessionStorage.removeItem('token')

                this.user = null
                this.error = null

                router.push({ name: 'login' })
            } catch (error) {
                this.error = handleError(error)
            } finally {
                this.loading = false
            }
        }
    }
})