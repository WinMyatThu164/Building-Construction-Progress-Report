(function () {
    'use strict';

    const mapElement = document.getElementById('projectMap');

    if (!mapElement || typeof L === 'undefined') {
        return;
    }

    const projects = Array.isArray(window.BCMS_PROJECTS)
        ? window.BCMS_PROJECTS
        : [];

    const statusLabels = window.BCMS_STATUS_LABELS || {};

    // Myanmar geographical bounds
    const MYANMAR_BOUNDS = L.latLngBounds(
        [9.75, 92.15],
        [28.55, 101.20]
    );

    const OUTER_BOUNDS = L.latLngBounds(
        [8.8, 91.2],
        [29.5, 102.2]
    );

    const map = L.map('projectMap', {
        zoomControl: true,
        scrollWheelZoom: true,
        minZoom: 5,
        maxZoom: 18,
        maxBounds: OUTER_BOUNDS,
        maxBoundsViscosity: 1.0
    });

    // Clean map without foreign country labels
    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            minZoom: 5,
            maxZoom: 19,
            attribution:
                '&copy; OpenStreetMap contributors &copy; CARTO'
        }
    ).addTo(map);

    // Project status colors
    const markerColors = {
        planned: '#7c3aed',
        ongoing: '#1688ed',
        completed: '#13ae78',
        on_hold: '#ff941f',
        cancelled: '#ed4545'
    };

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (character) {
            const entities = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };

            return entities[character];
        });
    }

    // Map layers
    const boundaryGroup = L.featureGroup().addTo(map);
    const markerGroup = L.featureGroup().addTo(map);

    // Reliable Myanmar focus function
    function focusMyanmar() {
        map.stop();
        map.invalidateSize();

        map.fitBounds(MYANMAR_BOUNDS, {
            padding: [15, 15],
            maxZoom: 7,
            animate: false
        });
    }

    // Load Myanmar boundary
    fetch('/maps/myanmar-boundary.geojson')
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Boundary loading failed');
            }

            return response.json();
        })
        .then(function (geojson) {
            const boundary = L.geoJSON(geojson, {
                style: {
                    color: '#2563eb',
                    weight: 4,
                    opacity: 1,
                    fillColor: '#60a5fa',
                    fillOpacity: 0.20,
                    lineJoin: 'round'
                },
                interactive: false
            });

            boundary.addTo(boundaryGroup);

            console.log('Myanmar boundary loaded successfully.');

            focusMyanmar();
        })
        .catch(function (error) {
            console.error(error);
            focusMyanmar();
        });

    // Myanmar country label
    const countryLabel = L.marker(
        [20.5, 96.5],
        {
            interactive: false,
            icon: L.divIcon({
                className: 'myanmar-country-label',
                html: '<span>MYANMAR</span>',
                iconSize: [150, 30],
                iconAnchor: [75, 15]
            })
        }
    );

    countryLabel.addTo(map);

    // Group projects by their original coordinates
    const projectGroups = new Map();

    projects.forEach(function (project) {
        const latitude = Number(project.latitude);
        const longitude = Number(project.longitude);

        if (
            !Number.isFinite(latitude) ||
            !Number.isFinite(longitude) ||
            !MYANMAR_BOUNDS.contains([latitude, longitude])
        ) {
            return;
        }

        const key = latitude + ',' + longitude;

        if (!projectGroups.has(key)) {
            projectGroups.set(key, []);
        }

        projectGroups.get(key).push(project);
    });

    // Create project markers with duplicate-coordinate separation
    projectGroups.forEach(function (group) {
        const total = group.length;

        group.forEach(function (project, index) {
            const latitude = Number(project.latitude);
            const longitude = Number(project.longitude);

            let markerPosition = L.latLng(latitude, longitude);

            if (total > 1) {
                const angle = (2 * Math.PI * index / total) - (Math.PI / 2);
                const centerPoint = map.latLngToLayerPoint(markerPosition);
                const offsetDistance = 22;

                const separatedPoint = L.point(
                    centerPoint.x + Math.cos(angle) * offsetDistance,
                    centerPoint.y + Math.sin(angle) * offsetDistance
                );

                markerPosition = map.layerPointToLatLng(separatedPoint);
            }

            const status = String(project.project_status || '');
            const color = markerColors[status] || '#17243a';

            const statusLabel =
                statusLabels[status] || status || 'မသတ်မှတ်ရသေးပါ';

            const progress = Number(project.completion_percentage);

            const safeProgress = Number.isFinite(progress)
                ? Math.min(100, Math.max(0, progress))
                : 0;

            const popupContent = `
                <div class="map-popup">
                    <div class="map-popup-code">
                        ${escapeHTML(project.project_code)}
                    </div>

                    <div class="map-popup-name">
                        ${escapeHTML(project.project_name)}
                    </div>

                    <div class="map-popup-detail">
                        တည်နေရာ - ${escapeHTML(project.location || 'မရှိပါ')}
                    </div>

                    <div class="map-popup-detail">
                        အခြေအနေ - ${escapeHTML(statusLabel)}
                    </div>

                    <div class="map-popup-detail">
                        ပြီးစီးမှု - ${safeProgress}%
                    </div>

                    <a
                        class="map-popup-link"
                        href="/projects/show.php?id=${encodeURIComponent(project.id)}"
                    >
                        အသေးစိတ်ကြည့်ရန်
                    </a>
                </div>
            `;

            const marker = L.circleMarker(
                markerPosition,
                {
                    radius: 12,
                    color: '#ffffff',
                    weight: 3,
                    opacity: 1,
                    fillColor: color,
                    fillOpacity: 0.95,
                    className: 'bcms-project-marker'
                }
            );

            marker.bindPopup(popupContent);

            marker.bindTooltip(
                escapeHTML(project.project_name || 'Project'),
                {
                    direction: 'top',
                    offset: [0, -12]
                }
            );

            marker.on('mouseover', function () {
                this.setStyle({
                    radius: 16,
                    weight: 4,
                    fillOpacity: 1
                });

                this.bringToFront();
            });

            marker.on('mouseout', function () {
                this.setStyle({
                    radius: 12,
                    weight: 3,
                    fillOpacity: 0.95
                });
            });

            marker.addTo(markerGroup);
        });
    });
    // Myanmar View button
    const resetButton = document.getElementById('resetMapView');

    if (resetButton) {
        resetButton.textContent = 'Myanmar View';

        resetButton.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            focusMyanmar();
        });
    }

    window.addEventListener('load', function () {
        focusMyanmar();
    });

    window.addEventListener('resize', function () {
        map.invalidateSize();
    });

    // Initial country view
    focusMyanmar();

})();
