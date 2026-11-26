import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const ACTOR_COLOURS = { Buyer: '#2563eb', Producer: '#059669', 'Earlier Lead': '#f59e0b' };
const CHANNEL_COLOURS = { MC1: '#0284c7', MC2: '#d97706', MC3: '#6c3483', MC4: '#e11d48' };
const HAZARD_COLOURS = { flood: '#2563eb', typhoon: '#7c3aed', volcano: '#dc2626', drought: '#ca8a04', other: '#475569' };

const map = L.map('map').setView([13.25, 123.5], 8);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
}).addTo(map);

// Panes fix the stacking order: boundaries below hazards, then flows, then points.
['boundaries', 'hazard', 'flows', 'points'].forEach((name, i) => (map.createPane(name).style.zIndex = 410 + i * 10));

// Popups are built from elements and textContent, so sheet text can never run as HTML.
function popup(title, lines, link) {
    const box = document.createElement('div');
    const heading = box.appendChild(document.createElement('strong'));
    heading.textContent = title;
    lines.filter(Boolean).forEach((line) => (box.appendChild(document.createElement('div')).textContent = line));
    if (link) {
        const a = box.appendChild(document.createElement('a'));
        a.href = link;
        a.textContent = 'Open profile →';
    }
    return box;
}

const circle = (latlng, colour, radius) =>
    L.circleMarker(latlng, { pane: 'points', radius, color: '#fff', weight: 2, fillColor: colour, fillOpacity: 0.85 });

const builders = {
    actors: (data) =>
        L.geoJSON(data, {
            pointToLayer: (f, latlng) => circle(latlng, ACTOR_COLOURS[f.properties.type] ?? '#64748b', 7),
            onEachFeature: (f, layer) => {
                const p = f.properties;
                layer.bindPopup(popup(p.organization, [`${p.record_id} · ${p.type}`, [p.municipality, p.province].filter(Boolean).join(', '), p.evidence_stage], p.url));
            },
        }),
    clusters: (data) =>
        L.geoJSON(data, {
            pointToLayer: (f, latlng) => {
                const size = f.properties.area_ha || f.properties.est_volume_mt || 0;
                return circle(latlng, '#6c3483', Math.min(40, 8 + Math.sqrt(size) * 6)).setStyle({ fillOpacity: 0.45 });
            },
            onEachFeature: (f, layer) => {
                const p = f.properties;
                layer.bindPopup(popup(`${p.municipality}, ${p.province}`, [
                    `${p.producers} producer record(s)`,
                    `${p.area_ha} ha · ${p.est_volume_mt} MT estimated`,
                    p.harvests.length && `Harvest: ${p.harvests.join('; ')}`,
                ]));
            },
        }),
    flows: (data) =>
        L.geoJSON(data, {
            pane: 'flows',
            style: (f) => ({
                color: CHANNEL_COLOURS[f.properties.channel],
                weight: Math.min(10, 2 + Math.sqrt(f.properties.volume_mt_per_month || 0)),
                opacity: 0.8,
            }),
            onEachFeature: (f, layer) => {
                const p = f.properties;
                layer.bindPopup(popup(`${p.channel}: ${p.origin} → ${p.destination}`, [p.volume_mt_per_month && `${p.volume_mt_per_month} MT per month`]));
            },
        }),
    boundaries: (data) =>
        L.geoJSON(data, {
            pane: 'boundaries',
            style: (f) => ({ color: '#475569', weight: f.properties.level === 'province' ? 1.5 : 0.5, fill: false }),
            onEachFeature: (f, layer) => layer.bindPopup(popup(f.properties.name, [f.properties.level])),
        }),
    hazard: (data, input) =>
        L.geoJSON(data, {
            pane: 'hazard',
            style: () => ({ color: HAZARD_COLOURS[input.dataset.hazard], weight: 1, fillOpacity: 0.25 }),
        }),
};

const status = document.querySelector('[data-map-status]');
async function getJson(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error(response.status === 401 ? 'Your session ended. Reload and sign in again.' : `The server answered ${response.status}.`);
    return response.json();
}

document.querySelectorAll('input[data-layer]').forEach((input) => {
    let loaded = null;
    async function apply() {
        if (!input.checked) return loaded?.then((layer) => layer.remove());
        loaded ??= getJson(input.dataset.url).then((data) => builders[input.dataset.layer](data, input));
        try {
            const layer = await loaded;
            if (input.checked) layer.addTo(map);
            status.textContent = '';
        } catch (error) {
            loaded = null;
            input.checked = false;
            status.textContent = `Could not load that layer. ${error.message}`;
        }
    }
    input.addEventListener('change', apply);
    if (input.checked) apply();
});

document.querySelectorAll('[data-inside]').forEach((button) => {
    button.addEventListener('click', async () => {
        const target = document.getElementById(button.dataset.target);
        target.textContent = 'Counting…';
        try {
            const data = await getJson(button.dataset.inside);
            target.textContent = `${data.count} actor(s) inside this layer.`;
            const list = target.appendChild(document.createElement('ul'));
            data.actors.forEach((actor) => {
                const link = list.appendChild(document.createElement('li')).appendChild(document.createElement('a'));
                link.href = actor.url;
                link.className = 'text-ube-700 hover:underline';
                link.textContent = `${actor.record_id} ${actor.organization}`;
            });
        } catch (error) {
            target.textContent = `Could not count. ${error.message}`;
        }
    });
});
