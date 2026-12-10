import axios from 'axios'

const api = axios.create({
  baseURL: `${import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000'}/api`,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

// Attach token and handle multipart uploads
api.interceptors.request.use((config) => {
  if (config.data instanceof FormData) {
    config.headers.delete('Content-Type')
  }

  const token = localStorage.getItem('webtic_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

// Handle auth/role errors globally
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('webtic_token')
      localStorage.removeItem('webtic_role')
      localStorage.removeItem('webtic_auth')
      localStorage.removeItem('webtic_user')
      window.location.href = '/login'
    }

    if (error.response?.status === 403) {
      console.error('Forbidden action:', error.response.data)
    }

    return Promise.reject(error)
  }
)

export default api
