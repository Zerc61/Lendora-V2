/*
 * Jumlah notifikasi belum dibaca dipakai bersama oleh shell dan pusat
 * notifikasi di dashboard. Satu ref reaktif, tanpa Pinia.
 */
import { ref } from 'vue'
import { apiGet } from './http'

export const unreadCount = ref(0)

export async function refreshUnread() {
  try {
    const payload = await apiGet('/notifications/unread-count')
    unreadCount.value = payload.count ?? 0
  } catch {
    // Lencana hanya penanda; kegagalan memuatnya tidak perlu mengganggu shell.
  }
}

export function setUnreadCount(count) {
  unreadCount.value = Number(count) || 0
}
