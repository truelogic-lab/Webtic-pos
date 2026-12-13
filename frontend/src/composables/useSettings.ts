import { reactive } from 'vue'
import api from '../services/api'

const state = reactive({
  company_name: 'Webtic POS',
  logo_path: null as string | null,
  logo_url: null as string | null,
  phone: '+254 700 000 000',
  address: 'Nairobi, Kenya',
  receipt_footer: 'Thank you for dining with us!',
  tax_rate: 16,
  tax_inclusive: true,
  show_tax: true,
  show_discount: true,
  receipt_header: '',
  receipt_show_logo: true,
  receipt_show_business_info: true,
  receipt_show_qr: false,
  receipt_qr_content: '',
  isLoaded: false
})

export function useSettings() {
  const fetchSettings = async () => {
    try {
      const res = await api.get('/public-settings')
      Object.assign(state, res.data, { isLoaded: true })
    } catch (err) {
      console.error('Failed to load global settings')
    }
  }

  const updateSettings = (newSettings: any) => {
    Object.assign(state, newSettings)
  }

  return { settings: state, fetchSettings, updateSettings }
}
