import { api, perbaruiBadgePending, toast } from './admin-common.js?v=7';

export async function muatLaporanAdmin() {
  try {
    const { data } = await api('/api/reports', { auth: true });
    void perbaruiBadgePending();
    return data;
  } catch (err) {
    toast(`Gagal memuat laporan: ${err.message}`, 'gagal');
    return null;
  }
}
