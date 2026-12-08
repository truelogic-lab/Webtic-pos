import { ref } from 'vue'
import api from '../services/api'

const currentRole = ref(localStorage.getItem('webtic_role') || '')
const isAuthenticated = ref(localStorage.getItem('webtic_auth') === 'true')
const currentUser = ref(JSON.parse(localStorage.getItem('webtic_user') || 'null'))

export function useAuth() {
  const login = async (email: string, password: string) => {
    const response = await api.post('/login', { email, password })
    const { access_token, user } = response.data
    
    currentRole.value = user.role
    currentUser.value = user
    isAuthenticated.value = true
    
    localStorage.setItem('webtic_token', access_token)
    localStorage.setItem('webtic_role', user.role)
    localStorage.setItem('webtic_auth', 'true')
    localStorage.setItem('webtic_user', JSON.stringify(user))
    
    return user
  }

  const logout = async () => {
    try { await api.post('/logout') } catch (e) {}
    
    currentRole.value = ''
    currentUser.value = null
    isAuthenticated.value = false
    
    // IMPORTANT: Only clear auth-related keys, NOT the device_id
    localStorage.removeItem('webtic_token')
    localStorage.removeItem('webtic_role')
    localStorage.removeItem('webtic_auth')
    localStorage.removeItem('webtic_user')
    // DO NOT remove 'webtic_device_id' — this must persist
    
    window.location.href = '/login'
  }

  return { currentRole, isAuthenticated, currentUser, login, logout }
}
