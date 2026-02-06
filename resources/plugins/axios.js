import axios from 'axios'

// 1. Buat Instance
const axiosInstance = axios.create({
    baseURL: 'http://127.0.0.1:8000/api',
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    },
})

// 2. Interceptor untuk Request (Menempelkan Token Otomatis)
axiosInstance.interceptors.request.use(
    (config) => {
        const token = sessionStorage.getItem('token')
        if (token) {
            config.headers.Authorization = `Bearer ${token}`
        }
        return config
    },
    (error) => {
        return Promise.reject(error)
    }
)

// 3. Interceptor untuk Response (Opsional: Handle jika token expired/401)
axiosInstance.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response && error.response.status === 401) {
            // Jika tidak diotorisasi, mungkin mau redirect ke login
            // sessionStorage.removeItem('token');
            // window.location.href = '/login';
        }
        return Promise.reject(error)
    }
)

export default axiosInstance