// assets/js/tracking.js

let map;
let kurirMarker;
let restaurantMarker;

/** Inisialisasi Peta */
function initMap(orderId) {
    map = L.map('map').setView([-10.1718, 123.5974], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    loadTracking(orderId);
    setInterval(() => loadTracking(orderId), 10000); // auto-refresh tiap 10 detik
}

/** Ambil data lokasi dari server */
function loadTracking(orderId) {
    fetch(`../customer/ajax/get_tracking.php?order_id=${orderId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                updateMap(data);
                updateStatus(data);
            } else {
                console.warn('Tracking data not found:', data.message);
            }
        })
        .catch(err => console.error('Error loading tracking:', err));
}

/** Update peta */
function updateMap(data) {
    const bounds = [];

    if (data.restaurant_location) {
        const restPos = [
            data.restaurant_location.latitude,
            data.restaurant_location.longitude
        ];
        if (!restaurantMarker) {
            restaurantMarker = L.marker(restPos, {
                icon: L.icon({
                    iconUrl: 'https://cdn-icons-png.flaticon.com/512/1046/1046784.png',
                    iconSize: [40, 40],
                    iconAnchor: [20, 40]
                })
            }).addTo(map);
            restaurantMarker.bindPopup(`<b>${data.restaurant_location.name}</b><br>${data.restaurant_location.address}`);
        }
        bounds.push(restPos);
    }

    if (data.current_location) {
        const kurirPos = [
            data.current_location.latitude,
            data.current_location.longitude
        ];
        if (!kurirMarker) {
            kurirMarker = L.marker(kurirPos, {
                icon: L.icon({
                    iconUrl: 'https://cdn-icons-png.flaticon.com/512/854/854894.png',
                    iconSize: [40, 40],
                    iconAnchor: [20, 40]
                })
            }).addTo(map);
        } else {
            kurirMarker.setLatLng(kurirPos);
        }
        kurirMarker.bindPopup(`<b>Kurir</b><br>${data.current_location.status}`);
        bounds.push(kurirPos);
    }

    if (bounds.length > 0) map.fitBounds(bounds, { padding: [50, 50] });
}

/** Update status teks */
function updateStatus(data) {
    const statusDiv = document.getElementById('trackingStatus');
    if (!statusDiv) return;

    if (data.current_location) {
        const updatedTime = new Date(data.current_location.updated_at).toLocaleTimeString('id-ID');
        statusDiv.innerHTML = `
            <div style="text-align:center;">
                <i class="fas fa-shipping-fast" style="font-size:3rem;color:var(--primary);margin-bottom:15px;"></i>
                <h5 style="font-weight:700;color:var(--dark);">${data.current_location.status}</h5>
                <p style="color:#666;">${data.current_location.keterangan || 'Kurir dalam perjalanan'}</p>
                <small style="color:#999;"><i class="far fa-clock"></i> Update terakhir: ${updatedTime}</small>
            </div>`;
    } else {
        statusDiv.innerHTML = '<p style="color:#999;">Menunggu lokasi kurir...</p>';
    }
}

/** Jalankan setelah halaman dimuat */
document.addEventListener('DOMContentLoaded', () => {
    const mapElement = document.getElementById('map');
    if (!mapElement) return;
    const orderId = mapElement.dataset.order;
    if (orderId) initMap(orderId);
});
