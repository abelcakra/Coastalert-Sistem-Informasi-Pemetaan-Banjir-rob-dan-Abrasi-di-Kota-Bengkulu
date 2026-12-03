const KUNCI = 'coastalert_laporan';
const MAKS = 100;

export function normalisasiKode(teks) {
  let kode = String(teks || '').trim().toUpperCase().replace(/\s+/g, '');
  if (/^\d{6}$/.test(kode)) kode = `CL-${kode}`;
  return kode;
}

export function ambilKode() {
  try {
    const data = JSON.parse(localStorage.getItem(KUNCI) || '[]');
    if (!Array.isArray(data)) return [];
    return data.map(normalisasiKode).filter(Boolean);
  } catch {
    return [];
  }
}

export function simpanKode(kode) {
  const k = normalisasiKode(kode);
  const daftar = ambilKode();
  if (!k) return daftar;

  const baru = [k, ...daftar.filter((x) => x !== k)].slice(0, MAKS);
  localStorage.setItem(KUNCI, JSON.stringify(baru));
  return baru;
}

export function hapusKode(kode) {
  const k = normalisasiKode(kode);
  const baru = ambilKode().filter((x) => x !== k);
  localStorage.setItem(KUNCI, JSON.stringify(baru));
  return baru;
}
