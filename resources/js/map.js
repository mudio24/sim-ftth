import L from 'leaflet';

const OSM_TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const OSM_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
const DEFAULT_VIEW = [-6.5, 107.6];

const mapInstances = new WeakMap();

function destroyMapIfPresent(element) {
    const existing = mapInstances.get(element);
    if (existing) {
        existing.remove();
        mapInstances.delete(element);
    }
}

function addTileLayer(map) {
    L.tileLayer(OSM_TILE_URL, {
        maxZoom: 19,
        attribution: OSM_ATTRIBUTION,
    }).addTo(map);
}

function markerColor(classification) {
    switch (classification) {
        case 'available':
            return '#059669';
        case 'near_full':
            return '#d97706';
        case 'full':
            return '#e11d48';
        default:
            return '#475569';
    }
}

function initDetailMaps() {
    document.querySelectorAll('[data-odp-detail-map]').forEach((el) => {
        destroyMapIfPresent(el);

        const lat = parseFloat(el.dataset.lat);
        const lng = parseFloat(el.dataset.lng);
        if (Number.isNaN(lat) || Number.isNaN(lng)) {
            return;
        }

        const map = L.map(el, { zoomControl: true }).setView([lat, lng], 16);
        addTileLayer(map);

        const marker = L.circleMarker([lat, lng], {
            radius: 9,
            color: '#0369a1',
            weight: 2,
            fillColor: '#0284c7',
            fillOpacity: 0.85,
        }).addTo(map);

        const title = el.dataset.name || 'ODP';
        const code = el.dataset.code || '';
        marker.bindPopup(`<strong>${escapeHtml(code)}</strong><br>${escapeHtml(title)}`).openPopup();

        mapInstances.set(el, map);
        setTimeout(() => map.invalidateSize(), 100);
    });
}

function initPickerMaps() {
    document.querySelectorAll('[data-odp-map-picker]').forEach((el) => {
        destroyMapIfPresent(el);

        const coordInput = document.getElementById(el.dataset.coordinatesInputId || 'odp-coordinates');
        const rawValue = coordInput ? coordInput.value.trim() : '';
        const pairMatch = rawValue.match(/^\s*([+-]?\d+(?:\.\d+)?)\s*[,;\s]\s*([+-]?\d+(?:\.\d+)?)\s*$/);

        const initialLat = pairMatch ? parseFloat(pairMatch[1]) : NaN;
        const initialLng = pairMatch ? parseFloat(pairMatch[2]) : NaN;
        const hasInitial = !Number.isNaN(initialLat) && !Number.isNaN(initialLng);

        const map = L.map(el, { zoomControl: true }).setView(
            hasInitial ? [initialLat, initialLng] : DEFAULT_VIEW,
            hasInitial ? 16 : 8,
        );
        addTileLayer(map);

        let marker = null;
        if (hasInitial) {
            marker = L.circleMarker([initialLat, initialLng], {
                radius: 9,
                color: '#0369a1',
                weight: 2,
                fillColor: '#0284c7',
                fillOpacity: 0.85,
            }).addTo(map);
        }

        map.on('click', (event) => {
            const lat = event.latlng.lat.toFixed(7);
            const lng = event.latlng.lng.toFixed(7);
            const formatted = `${lat}, ${lng}`;

            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.circleMarker([lat, lng], {
                    radius: 9,
                    color: '#0369a1',
                    weight: 2,
                    fillColor: '#0284c7',
                    fillOpacity: 0.85,
                }).addTo(map);
            }

            if (coordInput) {
                coordInput.value = formatted;
                coordInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            el.dispatchEvent(new CustomEvent('odp-coordinates-picked', {
                bubbles: true,
                detail: { coordinates: formatted, latitude: lat, longitude: lng },
            }));
        });

        mapInstances.set(el, map);
        setTimeout(() => map.invalidateSize(), 100);
    });
}

function initNetworkMaps() {
    document.querySelectorAll('[data-odp-network-map]').forEach((el) => {
        destroyMapIfPresent(el);

        let markers = [];
        try {
            markers = JSON.parse(el.dataset.markers || '[]');
        } catch {
            markers = [];
        }

        const map = L.map(el, { zoomControl: true }).setView(DEFAULT_VIEW, 8);
        addTileLayer(map);

        const bounds = [];
        markers.forEach((item) => {
            const color = markerColor(item.classification);
            const marker = L.circleMarker([item.lat, item.lng], {
                radius: 8,
                color,
                weight: 2,
                fillColor: color,
                fillOpacity: 0.85,
            }).addTo(map);

            marker.bindPopup(
                `<div style="min-width:160px">` +
                `<div style="font-weight:700;font-size:12px;color:#0f172a">${escapeHtml(item.code)}</div>` +
                `<div style="font-size:13px;font-weight:600;margin-top:2px">${escapeHtml(item.name)}</div>` +
                `<div style="font-size:12px;color:#475569;margin-top:4px">Status: ${escapeHtml(item.label)} (${item.available_ports}/${item.total_ports} port tersedia)</div>` +
                `<a href="${escapeHtml(item.detail_url)}" style="display:inline-block;margin-top:6px;font-size:12px;font-weight:600;color:#0369a1;text-decoration:none">Lihat detail ODP &rarr;</a>` +
                `</div>`,
            );

            bounds.push([item.lat, item.lng]);
        });

        if (bounds.length === 1) {
            map.setView(bounds[0], 16);
        } else if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [32, 32], maxZoom: 16 });
        }

        mapInstances.set(el, map);
        setTimeout(() => map.invalidateSize(), 100);
    });
}

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function initAllOdpMaps() {
    initDetailMaps();
    initPickerMaps();
    initNetworkMaps();
}

document.addEventListener('DOMContentLoaded', initAllOdpMaps);
document.addEventListener('livewire:navigated', initAllOdpMaps);
document.addEventListener('livewire:init', () => {
    if (window.Livewire && typeof window.Livewire.hook === 'function') {
        window.Livewire.hook('morph.updated', () => {
            requestAnimationFrame(initAllOdpMaps);
        });
    }
});
