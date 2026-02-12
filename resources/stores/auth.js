import { handleError } from "@/helpers/errorHelper";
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
                // Tangani error dengan lebih spesifik
                if (error.response) {
                    // Error dari server dengan response
                    if (error.response.status === 401) {
                        this.error = error.response.data.message || 'Email atau password salah'
                    } else if (error.response.status === 403) {
                        this.error = error.response.data.message || 'Akses ditolak'
                    } else if (error.response.status === 422) {
                        // Validation errors
                        const errors = error.response.data.errors
                        if (errors) {
                            this.error = Object.values(errors).flat().join(', ')
                        } else {
                            this.error = error.response.data.message || 'Validasi gagal'
                        }
                    } else {
                        this.error = error.response.data.message || 'Terjadi kesalahan'
                    }
                } else if (error.request) {
                    // Request dibuat tapi tidak ada response
                    this.error = 'Tidak dapat terhubung ke server'
                } else {
                    // Error lainnya
                    this.error = error.message || 'Terjadi kesalahan'
                }
            } finally {
                this.loading = false
            }
        },

        async checkAuth() {
            this.loading = true;
            try {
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
                const response = await axios.post('/register', formData)
                
                // SIMPAN TOKEN!
                const token = response.data.data.token
                sessionStorage.setItem('token', token)
                
                // SIMPAN USER DATA
                this.user = response.data.data.user
                this.success = response.data.message

                // Redirect ke waiting verification
                router.push({ name: 'waiting-verification' })
            } catch (error) {
                this.error = handleError(error)
            } finally {
                this.loading = false
            }
        },

        async logout() {
            this.loading = true

            try {
                await axios.post('/logout')

                sessionStorage.removeItem('token')

                this.user = null
                this.error = null

                router.push({ name: 'landing' })
            } catch (error) {
                this.error = handleError(error)
            } finally {
                this.loading = false
            }
        },

        // Method untuk clear error
        clearError() {
            this.error = null
        }
    }
})