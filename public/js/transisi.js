const KELAS_KELUAR = 'ca-halaman-keluar';
const DURASI_KELUAR = 200; // Samakan dengan durasi animasi keluar di style.css.
const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)');

let sedangKeluar = false;

function tautanBolehDianimasikan(tautan, peristiwa) {
  if (peristiwa.defaultPrevented) return false;
  if (peristiwa.button !== 0 || peristiwa.ctrlKey || peristiwa.metaKey || peristiwa.shiftKey || peristiwa.altKey) {
    return false;
  }
  if (tautan.target && tautan.target !== '_self') return false;
  if (tautan.hasAttribute('download')) return false;

  const href = tautan.getAttribute('href');
  if (!href || href.startsWith('#')) return false;
  if (/^(mailto:|tel:|javascript:)/i.test(href)) return false;

  let url;
  try {
    url = new URL(tautan.href, location.href);
  } catch {
    return false;
  }
  if (url.origin !== location.origin) return false;
  if (url.pathname === location.pathname && url.search === location.search) return false;
  if (/\.(png|jpe?g|gif|svg|webp|ico|css|js|json|geojson|tif|tiff|pdf|zip|rar|csv)$/i.test(url.pathname)) return false;

  return true;
}

export function pindahHalaman(tujuan) {
  if (sedangKeluar) return;
  sedangKeluar = true;

  let url;
  try {
    url = new URL(tujuan, location.href).href;
  } catch {
    url = tujuan;
  }

  if (!document.body || kurangiGerak.matches) {
    location.href = url;
    return;
  }

  document.body.classList.add(KELAS_KELUAR);
  setTimeout(() => {
    location.href = url;
  }, DURASI_KELUAR);
}

window.transisiKe = pindahHalaman;

document.addEventListener('click', (peristiwa) => {
  const tautan = peristiwa.target.closest?.('a[href]');
  if (!tautan || !tautanBolehDianimasikan(tautan, peristiwa)) return;
  peristiwa.preventDefault();
  pindahHalaman(tautan.href);
});

window.addEventListener('pageshow', (peristiwa) => {
  if (!peristiwa.persisted) return;
  sedangKeluar = false;
  document.body.classList.remove(KELAS_KELUAR);
});
