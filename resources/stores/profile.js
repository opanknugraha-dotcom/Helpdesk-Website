import { handleError } from "@/helpers/errorHelper";
import { axiosInstance } from "@/plugins/axios";
import { defineStore } from "pinia";

export const useProfileStore = defineStore("profile", {
    state: () => ({
        profile: null,
        loading: false,
        error: null,
        success: null,
    }),
    actions: {
        async fetchProfile() {
            this.loading = true;
            this.error = null;

            try {
                const response = await axiosInstance.get('/profile');
                this.profile = response.data.data;
                return response.data;
            } catch (error) {
                this.error = handleError(error);
                throw error;
            } finally {
                this.loading = false;
            }
        },

        async updateProfile(profileData) {
            this.loading = true;
            this.error = null;

            try {
                const formData = new FormData();
                
                for (const key in profileData) {
                    if (profileData[key] !== null && profileData[key] !== undefined) {
                        formData.append(key, profileData[key]);
                    }
                }

                const response = await axiosInstance.post('/profile', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data',
                    },
                });
                
                this.success = response.data.message;
                this.profile = response.data.data;
                
                // Update user in auth store
                const authStore = useAuthStore();
                authStore.user = response.data.data;
                
                return response.data;
            } catch (error) {
                this.error = handleError(error);
                throw error;
            } finally {
                this.loading = false;
            }
        },

        async updateProfile(profileData) {
            this.loading = true;
            this.error = null;
            try {
                const formData = new FormData();
                
                // Loop data, jika ada file (avatar), dia akan masuk sebagai binary
                for (const key in profileData) {
                    if (profileData[key] !== null && profileData[key] !== undefined) {
                        formData.append(key, profileData[key]);
                    }
                }

                // Gunakan POST untuk update profile karena mengandung file
                const response = await axiosInstance.post('/profile', formData, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                });

                this.profile = response.data.data;
                const authStore = useAuthStore();
                authStore.user = response.data.data;
                return response.data;
            } catch (error) {
                this.error = handleError(error);
                throw error;
            } finally {
                this.loading = false;
            }
        },

        async deleteAvatar() {
            this.loading = true;
            this.error = null;

            try {
                const response = await axiosInstance.delete('/profile/avatar');
                
                this.success = response.data.message;
                this.profile = response.data.data;
                
                // Update user in auth store
                const authStore = useAuthStore();
                authStore.user = response.data.data;
                
                return response.data;
            } catch (error) {
                this.error = handleError(error);
                throw error;
            } finally {
                this.loading = false;
            }
        },

        clearMessages() {
            this.error = null;
            this.success = null;
        }
    }
});

// Import useAuthStore at the top level to avoid circular dependency
import { useAuthStore } from './auth';