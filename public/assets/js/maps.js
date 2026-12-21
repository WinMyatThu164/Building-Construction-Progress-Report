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
    const text = window.BCMS_MAP_TEXT || {};

    const MYANMAR_BOUNDS = L.latLngBounds(
        [9.75, 92.15],
        [28.55, 101.20]
    );

    const OUTER_BOUNDS = L.latLngBounds(
        [8.8, 91.2],
        [29.5, 102.2]
    );

    const markerColors = {
        planning: '#7c3aed',
        ongoing: '#1688ed',
        completed: '#13ae78',
        on_hold: '#ff941f',
        cancelled: '#ed4545'
    };

    const map = L.map('projectMap', {
        zoomControl: true,
        scrollWheelZoom: true,
        minZoom: 5,
        maxZoom: 18,
        maxBounds: OUTER_BOUNDS,
        maxBoundsViscosity: 1.0
    });

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            minZoom: 5,
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }
    ).addTo(map);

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

    function displayValue(value) {
        return value === null || value === undefined || value === ''
            ? '—'
            : escapeHTML(value);
    }

    const boundaryGroup = L.featureGroup().addTo(map);
    const markerGroup = L.featureGroup().addTo(map);
    const markerRecords = [];

    function focusMyanmar() {
        map.stop();
        map.invalidateSize();

        map.fitBounds(MYANMAR_BOUNDS, {
            padding: [15, 15],
            maxZoom: 7,
            animate: false
        });
    }

    fetch('/maps/myanmar-boundary.geojson')
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Myanmar boundary loading failed');
            }

            return response.json();
        })
        .then(function (geojson) {
            L.geoJSON(geojson, {
                style: {
                    color: '#2563eb',
                    weight: 4,
                    opacity: 1,
                    fillColor: '#60a5fa',
                    fillOpacity: 0.20,
                    lineJoin: 'round'
                },
                interactive: false
            }).addTo(boundaryGroup);

            focusMyanmar();
        })
        .catch(function (error) {
            console.error(error);
            focusMyanmar();
        });

    L.marker(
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
    ).addTo(map);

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

            const status = String(project.project_status || '').toLowerCase();
            const color = markerColors[status] || '#17243a';
            const statusLabel = statusLabels[status] || status || '—';

            const progressValue = Number(project.completion_percentage);
            const progress = Number.isFinite(progressValue)
                ? Math.min(100, Math.max(0, progressValue))
                : 0;

            const totalBuildings = Number(project.total_buildings) || 0;
            const reportedBuildings = Number(project.reported_buildings) || 0;

            const reportDate = project.latest_report_date
                ? displayValue(project.latest_report_date)
                : displayValue(text.no_report);

            const buildingStatus = totalBuildings > 0
                ? reportedBuildings + ' / ' + totalBuildings
                : displayValue(text.no_buildings);

            const popupContent = `
                <div class="map-popup">
                    <div class="map-popup-code">
                        ${displayValue(project.project_code)}
                    </div>

                    <div class="map-popup-name">
                        ${displayValue(project.project_name)}
                    </div>

                    <div class="map-popup-detail">
                        <strong>${escapeHTML(text.location)}:</strong>
                        ${displayValue(project.location)}
                    </div>

                    <div class="map-popup-detail">
                        <strong>${escapeHTML(text.project_status)}:</strong>
                        ${escapeHTML(statusLabel)}
                    </div>

                    <div class="map-popup-detail">
                        <strong>${escapeHTML(text.total_buildings)}:</strong>
                        ${totalBuildings}
                    </div>

                    <div class="map-popup-detail">
                        <strong>${escapeHTML(text.reported_buildings)}:</strong>
                        ${buildingStatus}
                    </div>

                    <div class="map-popup-detail">
                        <strong>${escapeHTML(text.latest_progress)}:</strong>
                        ${progress.toFixed(2)}%
                    </div>

                    <div class="map-popup-detail">
                        <strong>${escapeHTML(text.latest_report_date)}:</strong>
                        ${reportDate}
                    </div>

                    <a
                        class="map-popup-link"
                        href="/projects/show.php?id=${encodeURIComponent(project.id)}"
                    >
                        ${escapeHTML(text.view_details)}
                    </a>
                </div>
            `;

            const marker = L.circleMarker(markerPosition, {
                radius: 12,
                color: '#ffffff',
                weight: 3,
                opacity: 1,
                fillColor: color,
                fillOpacity: 0.95,
                className: 'bcms-project-marker'
            });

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

            markerRecords.push({
                marker: marker,
                status: status
            });

            marker.addTo(markerGroup);
        });
    });

    const statusFilter = document.getElementById('mapStatusFilter');

    if (statusFilter) {
        statusFilter.addEventListener('change', function () {
            const selectedStatus = this.value;

            markerGroup.clearLayers();

            markerRecords.forEach(function (record) {
                if (
                    selectedStatus === 'all' ||
                    record.status === selectedStatus
                ) {
                    markerGroup.addLayer(record.marker);
                }
            });
        });
    }

    const resetButton = document.getElementById('resetMapView');

    if (resetButton) {
        resetButton.addEventListener('click', function (event) {
            event.preventDefault();
            focusMyanmar();
        });
    }

    function refreshMapSize() {
        map.invalidateSize({ pan: false });
        focusMyanmar();
    }

    window.addEventListener('load', refreshMapSize);

    let resizeTimer = null;
    window.addEventListener('resize', function () {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(refreshMapSize, 120);
    });

    if ('ResizeObserver' in window) {
        const resizeObserver = new ResizeObserver(function () {
            map.invalidateSize({ pan: false });
        });
        resizeObserver.observe(mapElement);
    }

    requestAnimationFrame(function () {
        refreshMapSize();
        setTimeout(refreshMapSize, 150);
        setTimeout(refreshMapSize, 500);
    });
})();
