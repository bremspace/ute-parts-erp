/**
 * Peta lokasi memakai Leaflet + tile OpenStreetMap (gratis, tanpa API key).
 * Dipakai di CMS (klik untuk pilih titik) dan katalog (titik toko).
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
// Vite harus membundel ikon marker — kalau tidak, browser meminta
// /marker-icon-2x.png di root dan dapat 404.
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    shadowSize: [41, 41],
});

const DEFAULT_CENTER = [-6.2088, 106.8456];
const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors';
const maps = new WeakMap();

function popupNode(point) {
  const box = document.createElement('div');
  box.className = 'text-xs leading-relaxed';
  const nama = document.createElement('div');
  nama.className = 'font-bold mb-0.5';
  nama.textContent = point.nama || 'Lokasi';
  box.appendChild(nama);
  if (point.alamat) {
    const alamat = document.createElement('div');
    alamat.textContent = point.alamat;
    box.appendChild(alamat);
  }
  if (point.telepon) {
    const telepon = document.createElement('div');
    telepon.textContent = point.telepon;
    box.appendChild(telepon);
  }
  return box;
}

function validPoint(point) {
  const lat = Number(point && point.lat);
  const lng = Number(point && point.lng);
  return Number.isFinite(lat) && Number.isFinite(lng)
    && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
}

window.BremspaceMap = {
  /** Tampilkan marker. Return instance Leaflet (atau null bila element tidak ada). */
  create(element, points = [], options = {}) {
    if (!element) return null;
    if (maps.has(element)) return maps.get(element);

    const daftar = (Array.isArray(points) ? points : []).filter(validPoint);
    const map = L.map(element, {
      scrollWheelZoom: false,
      zoomControl: true,
      ...options,
    }).setView(DEFAULT_CENTER, daftar.length ? 13 : 11);

    L.tileLayer(TILE_URL, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(map);

    const markers = daftar.map((point) => L.marker([Number(point.lat), Number(point.lng)])
      .bindPopup(popupNode(point))
      .addTo(map));

    if (markers.length === 1) {
      map.setView(markers[0].getLatLng(), options.zoom || 15);
    } else if (markers.length > 1) {
      map.fitBounds(L.latLngBounds(markers.map((m) => m.getLatLng())).pad(0.25));
    }

    // Container bisa tersembunyi saat modal baru dibuka.
    setTimeout(() => map.invalidateSize(), 200);
    maps.set(element, map);

    return map;
  },

  /** Peta CMS: klik di peta untuk menentukan koordinat. */
  pick(element, initial, onPick) {
    const awal = validPoint(initial)
      ? [{ lat: Number(initial.lat), lng: Number(initial.lng), nama: 'Lokasi cabang' }]
      : [];
    const map = this.create(element, awal, { zoom: 15 });
    if (!map) return null;

    let marker = null;
    map.eachLayer((layer) => {
      if (layer instanceof L.Marker) marker = layer;
    });

    map.on('click', (event) => {
      const { lat, lng } = event.latlng;
      if (marker) {
        marker.setLatLng(event.latlng);
      } else {
        marker = L.marker(event.latlng).addTo(map);
      }
      if (typeof onPick === 'function') onPick(lat, lng);
    });

    return map;
  },
};
