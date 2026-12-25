import L from 'leaflet';

const BASEMAPS = {
    satellite: {
        label: 'Satelit + Jalan & Toko',
        url: 'https://mt{s}.google.com/vt/lyrs=y&hl=id&x={x}&y={y}&z={z}',
        attribution: '&copy; Google Maps',
        subdomains: ['0', '1', '2', '3'],
        maxNativeZoom: 20,
        maxZoom: 21,
    },
    roadmap: {
        label: 'Peta Jalan & Toko',
        url: 'https://mt{s}.google.com/vt/lyrs=m&hl=id&x={x}&y={y}&z={z}',
        attribution: '&copy; Google Maps',
        subdomains: ['0', '1', '2', '3'],
        maxNativeZoom: 20,
        maxZoom: 21,
    },
    esri: {
        label: 'Satelit Esri + Label',
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles &copy; Esri, Maxar &mdash; Labels &copy; CARTO',
        maxNativeZoom: 17,
        maxZoom: 21,
        overlayUrl: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager_only_labels/{z}/{x}/{y}{r}.png',
        overlayMaxNativeZoom: 18,
    },
    street: {
        label: 'OpenStreetMap (POI)',
        url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxNativeZoom: 19,
        maxZoom: 21,
    },
    dark: {
        label: 'NOC Dark (+ Label)',
        url: 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/attributions">CARTO</a>',
        maxNativeZoom: 19,
        maxZoom: 21,
    },
};

const DEFAULT_VIEW = [-6.5, 107.6];
const mapInstances = new WeakMap();

function destroyMapIfPresent(element) {
    const existing = mapInstances.get(element);
    if (existing) {
        existing.remove();
        mapInstances.delete(element);
    }
}

function createTileLayer(key) {
    const cfg = BASEMAPS[key] ?? BASEMAPS.satellite;
    const baseOptions = {
        maxNativeZoom: cfg.maxNativeZoom ?? 19,
        maxZoom: cfg.maxZoom ?? 21,
        attribution: cfg.attribution,
    };

    if (cfg.subdomains) {
        baseOptions.subdomains = cfg.subdomains;
    }

    const baseTile = L.tileLayer(cfg.url, baseOptions);

    if (cfg.overlayUrl) {
        const labelTile = L.tileLayer(cfg.overlayUrl, {
            maxNativeZoom: cfg.overlayMaxNativeZoom ?? 18,
            maxZoom: cfg.maxZoom ?? 21,
            pane: 'overlayPane',
        });

        return L.layerGroup([baseTile, labelTile]);
    }

    return baseTile;
}

function addThemeAwareTiles(map, withSwitcher = false, preferredBasemap = 'satellite') {
    const satelliteLayer = createTileLayer('satellite');
    const roadmapLayer = createTileLayer('roadmap');
    const esriLayer = createTileLayer('esri');
    const streetLayer = createTileLayer('street');
    const darkLayer = createTileLayer('dark');

    const layersByKey = {
        satellite: satelliteLayer,
        roadmap: roadmapLayer,
        esri: esriLayer,
        street: streetLayer,
        dark: darkLayer,
    };

    const selectedKey = layersByKey[preferredBasemap] ? preferredBasemap : 'satellite';
    const defaultLayer = layersByKey[selectedKey];
    defaultLayer.addTo(map);

    // Fallback automatically to Esri+Labels if Google tiles are unreachable on restricted networks
    if (selectedKey === 'satellite' || selectedKey === 'roadmap') {
        let errorCount = 0;
        let loadedAny = false;
        let fallbackTriggered = false;

        defaultLayer.on('tileload', () => {
            loadedAny = true;
        });

        defaultLayer.on('tileerror', () => {
            errorCount += 1;
            if (!loadedAny && !fallbackTriggered && errorCount >= 4 && map.hasLayer(defaultLayer)) {
                fallbackTriggered = true;
                map.removeLayer(defaultLayer);
                esriLayer.addTo(map);
            }
        });
    }

    if (withSwitcher) {
        L.control.layers(
            {
                [BASEMAPS.satellite.label]: satelliteLayer,
                [BASEMAPS.roadmap.label]: roadmapLayer,
                [BASEMAPS.esri.label]: esriLayer,
                [BASEMAPS.street.label]: streetLayer,
                [BASEMAPS.dark.label]: darkLayer,
            },
            null,
            { position: 'topright', collapsed: true },
        ).addTo(map);
    }
}

function markerColor(classification) {
    switch (classification) {
        case 'available':
            return '#0284c7';
        case 'near_full':
            return '#eab308';
        case 'full':
            return '#dc2626';
        default:
            return '#64748b';
    }
}

function createPulseIcon(classification) {
    const isFull = classification === 'full';
    const dotColor = isFull ? '#dc2626' : '#eab308';
    const pulseColor = isFull ? 'rgba(220, 38, 38, 0.58)' : 'rgba(234, 179, 8, 0.52)';

    return L.divIcon({
        className: 'ftth-pulse-wrapper',
        html: `<div class="ftth-pulse-ring" style="--dot-color:${dotColor};--pulse-color:${pulseColor}"><span class="ftth-pulse-dot"></span></div>`,
        iconSize: [22, 22],
        iconAnchor: [11, 11],
        popupAnchor: [0, -10],
    });
}

function customerStatusColors(status) {
    switch (status) {
        case 'active':
            return { fill: '#10b981', stroke: '#ffffff' };
        case 'pending':
            return { fill: '#8b5cf6', stroke: '#ffffff' };
        case 'isolated':
            return { fill: '#ec4899', stroke: '#ffffff' };
        default:
            return { fill: '#cbd5e1', stroke: '#334155' };
    }
}

function createCustomerIcon(status) {
    const { fill, stroke } = customerStatusColors(status);

    return L.divIcon({
        className: 'ftth-customer-pin',
        html: `<span style="display:block;width:12px;height:12px;border-radius:3px;background:${fill};border:2px solid ${stroke};box-shadow:0 1px 4px rgba(15,23,42,0.45);"></span>`,
        iconSize: [12, 12],
        iconAnchor: [6, 6],
        popupAnchor: [0, -8],
    });
}

function initDetailMaps() {
    document.querySelectorAll('[data-odp-detail-map]').forEach((el) => {
        destroyMapIfPresent(el);

        const lat = parseFloat(el.dataset.lat);
        const lng = parseFloat(el.dataset.lng);
        if (Number.isNaN(lat) || Number.isNaN(lng)) {
            return;
        }

        const map = L.map(el, { zoomControl: true, maxZoom: 21 }).setView([lat, lng], 16);
        addThemeAwareTiles(map, true);

        const marker = L.circleMarker([lat, lng], {
            radius: 9,
            color: '#ffffff',
            weight: 2.5,
            fillColor: '#0284c7',
            fillOpacity: 0.92,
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

        const map = L.map(el, { zoomControl: true, maxZoom: 21 }).setView(
            hasInitial ? [initialLat, initialLng] : DEFAULT_VIEW,
            hasInitial ? 16 : 8,
        );
        addThemeAwareTiles(map, true);

        let marker = null;
        if (hasInitial) {
            marker = L.circleMarker([initialLat, initialLng], {
                radius: 9,
                color: '#ffffff',
                weight: 2.5,
                fillColor: '#f59e0b',
                fillOpacity: 0.92,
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
                    color: '#ffffff',
                    weight: 2.5,
                    fillColor: '#f59e0b',
                    fillOpacity: 0.92,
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

        let customerMarkers = [];
        try {
            customerMarkers = JSON.parse(el.dataset.customerMarkers || '[]');
        } catch {
            customerMarkers = [];
        }

        const parsedLat = parseFloat(el.dataset.defaultLat || '');
        const parsedLng = parseFloat(el.dataset.defaultLng || '');
        const parsedZoom = parseInt(el.dataset.defaultZoom || '', 10);
        const parsedRxCrit = parseFloat(el.dataset.rxCriticalThreshold || '');

        const defaultLat = Number.isFinite(parsedLat) ? parsedLat : DEFAULT_VIEW[0];
        const defaultLng = Number.isFinite(parsedLng) ? parsedLng : DEFAULT_VIEW[1];
        const defaultZoom = Number.isFinite(parsedZoom) ? parsedZoom : 8;
        const preferredBasemap = el.dataset.basemap || 'satellite';
        const rxCriticalThreshold = Number.isFinite(parsedRxCrit) ? parsedRxCrit : -27;

        const map = L.map(el, { zoomControl: true, maxZoom: 21 }).setView([defaultLat, defaultLng], defaultZoom);
        addThemeAwareTiles(map, true, preferredBasemap);

        const bounds = [];

        if (markers.length > 0 && customerMarkers.length > 0) {
            customerMarkers.forEach((cust) => {
                if (typeof cust.odp_lat === 'number' && typeof cust.odp_lng === 'number') {
                    L.polyline(
                        [[cust.odp_lat, cust.odp_lng], [cust.lat, cust.lng]],
                        {
                            color: '#34d399',
                            weight: 1.8,
                            opacity: 0.72,
                            dashArray: '4 4',
                        },
                    ).addTo(map);
                }
            });
        }

        customerMarkers.forEach((item) => {
            const marker = L.marker([item.lat, item.lng], {
                icon: createCustomerIcon(item.status),
                zIndexOffset: 100,
            }).addTo(map);

            const odpLine = item.odp_code
                ? `<div style="font-size:11px;margin-top:4px">ODP: <strong>${escapeHtml(item.odp_code)}</strong>${item.port_number ? ` &middot; Port ${escapeHtml(item.port_number)}` : ''}</div>`
                : `<div style="font-size:11px;opacity:0.75;margin-top:4px">ODP: Belum terhubung</div>`;

            const rxColor = item.rx_power_dbm && parseFloat(item.rx_power_dbm) < rxCriticalThreshold ? '#f97316' : '#06b6d4';
            const rxLine = item.rx_power_dbm
                ? `<div style="font-size:11px;margin-top:2px">RX ONU: <strong style="color:${rxColor}">${escapeHtml(item.rx_power_dbm)} dBm</strong></div>`
                : '';

            const addrLine = item.address
                ? `<div style="font-size:11px;opacity:0.8;margin-top:3px">${escapeHtml(item.address)}</div>`
                : '';

            const mapsUrl = `https://www.google.com/maps?q=${encodeURIComponent(item.lat)},${encodeURIComponent(item.lng)}`;

            marker.bindPopup(
                `<div style="min-width:190px;max-width:250px">` +
                `<div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#10b981">Pelanggan &middot; ${escapeHtml(item.status_label)}</div>` +
                `<div style="font-size:13px;font-weight:700;margin-top:2px">${escapeHtml(item.name)}</div>` +
                addrLine +
                odpLine +
                rxLine +
                `<div style="margin-top:8px;display:flex;gap:10px;flex-wrap:wrap">` +
                `<a href="${escapeHtml(item.detail_url)}" style="font-size:12px;font-weight:700;color:#059669;text-decoration:none">Detail pelanggan &rarr;</a>` +
                `<a href="${mapsUrl}" target="_blank" rel="noopener noreferrer" style="font-size:12px;font-weight:600;color:#f59e0b;text-decoration:none">Google Maps &nearr;</a>` +
                `</div>` +
                `</div>`,
            );

            bounds.push([item.lat, item.lng]);
        });

        markers.forEach((item) => {
            const isCritical = item.classification === 'full' || item.classification === 'near_full';
            let marker;

            if (isCritical) {
                marker = L.marker([item.lat, item.lng], {
                    icon: createPulseIcon(item.classification),
                    zIndexOffset: 250,
                }).addTo(map);
            } else {
                const color = markerColor(item.classification);
                marker = L.circleMarker([item.lat, item.lng], {
                    radius: 8.5,
                    color: '#ffffff',
                    weight: 2.5,
                    fillColor: color,
                    fillOpacity: 0.92,
                }).addTo(map);
            }

            const splitterLine = item.has_splitter
                ? `<div style="font-size:11px;font-weight:700;color:#f59e0b;margin-top:3px">Splitter tambahan ${escapeHtml(item.splitter_ratio || '')}</div>`
                : '';

            const mapsUrl = `https://www.google.com/maps?q=${encodeURIComponent(item.lat)},${encodeURIComponent(item.lng)}`;

            marker.bindPopup(
                `<div style="min-width:190px;max-width:250px">` +
                `<div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:${isCritical ? '#dc2626' : '#0284c7'}">ODP &middot; ${escapeHtml(item.code)}</div>` +
                `<div style="font-size:13px;font-weight:700;margin-top:2px">${escapeHtml(item.name)}</div>` +
                `<div style="font-size:12px;margin-top:4px">Status: <strong>${escapeHtml(item.label)}</strong> (${item.available_ports}/${item.total_ports} port tersedia)</div>` +
                splitterLine +
                `<div style="margin-top:8px;display:flex;gap:10px;flex-wrap:wrap">` +
                `<a href="${escapeHtml(item.detail_url)}" style="font-size:12px;font-weight:700;color:#0ea5e9;text-decoration:none">Detail ODP &rarr;</a>` +
                `<a href="${mapsUrl}" target="_blank" rel="noopener noreferrer" style="font-size:12px;font-weight:600;color:#f59e0b;text-decoration:none">Google Maps &nearr;</a>` +
                `</div>` +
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
window.addEventListener('theme-changed', () => requestAnimationFrame(initAllOdpMaps));
document.addEventListener('livewire:init', () => {
    if (window.Livewire && typeof window.Livewire.hook === 'function') {
        window.Livewire.hook('morph.updated', () => {
            requestAnimationFrame(initAllOdpMaps);
        });
    }
});
