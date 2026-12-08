const STORAGE_KEY = 'webtic_device_id'

export function useDevice() {
  const getDeviceId = (): string => {
    let id = localStorage.getItem(STORAGE_KEY)
    if (!id) {
      // Generate a stable ID with a timestamp prefix for uniqueness
      id = 'device-' + Date.now().toString(36) + '-' + Math.random().toString(36).substring(2, 6)
      localStorage.setItem(STORAGE_KEY, id)
    }
    return id
  }

  return { getDeviceId }
}
