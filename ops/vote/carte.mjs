// Fabrique wp-content/plugins/bigm-vote/inc/carte-donnees.php : contour de la France et des pays
// voisins (Natural Earth, domaine public, paquet npm world-atlas), villes et itinéraire
// Paris → Chambéry → Tignes du trajet animé.
//
//   cd ops/vote && npm install world-atlas@2.0.2 topojson-client@3.1.0 && node carte.mjs
//
// Projection : équirectangulaire corrigée à 46,5° de latitude, 100 unités par degré de latitude
// (1 unité ≈ 1,11 km), origine en haut à gauche du cadre.
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const topojson = require('topojson-client');
const monde = JSON.parse(readFileSync(require.resolve('world-atlas/countries-10m.json'), 'utf8'));

const LAT0 = 46.5, K = 100, COS = Math.cos(LAT0 * Math.PI / 180);
// Cadre plus large que la France : les pays voisins s'effacent en dégradé autour d'elle (rayon de
// 700 unités autour du centre), leur coupe au bord du cadre ne se voit donc jamais.
const CADRE = { ouest: -8.6, est: 12.6, nord: 53.8, sud: 39.0 };
const proj = ([lon, lat]) => [ (lon - CADRE.ouest) * COS * K, (CADRE.nord - lat) * K ];
const L = (CADRE.est - CADRE.ouest) * COS * K, H = (CADRE.nord - CADRE.sud) * K;

// Douglas-Peucker (tolérance en unités de la carte).
function simplifier(pts, tol) {
	if (pts.length < 3) return pts;
	const garder = new Uint8Array(pts.length); garder[0] = garder[pts.length - 1] = 1;
	const pile = [[0, pts.length - 1]];
	while (pile.length) {
		const [a, b] = pile.pop(); let max = 0, idx = -1;
		const [x1, y1] = pts[a], [x2, y2] = pts[b]; const dx = x2 - x1, dy = y2 - y1, d2 = dx * dx + dy * dy || 1;
		for (let i = a + 1; i < b; i++) {
			const t = Math.max(0, Math.min(1, ((pts[i][0] - x1) * dx + (pts[i][1] - y1) * dy) / d2));
			const d = Math.hypot(pts[i][0] - x1 - t * dx, pts[i][1] - y1 - t * dy);
			if (d > max) { max = d; idx = i; }
		}
		if (max > tol && idx > 0) { garder[idx] = 1; pile.push([a, idx], [idx, b]); }
	}
	return pts.filter((_, i) => garder[i]);
}
// Découpe d'un polygone par le cadre (Sutherland-Hodgman), marge de 30 unités.
function decouper(pts) {
	const M = 30, bords = [ [p => p[0] >= -M, (a, b) => inter(a, b, 0, -M)], [p => p[0] <= L + M, (a, b) => inter(a, b, 0, L + M)], [p => p[1] >= -M, (a, b) => inter(a, b, 1, -M)], [p => p[1] <= H + M, (a, b) => inter(a, b, 1, H + M)] ];
	function inter(a, b, axe, v) { const t = (v - a[axe]) / (b[axe] - a[axe]); return [a[0] + t * (b[0] - a[0]), a[1] + t * (b[1] - a[1])]; }
	let sortie = pts;
	for (const [dedans, coupe] of bords) {
		const entree = sortie; sortie = [];
		for (let i = 0; i < entree.length; i++) {
			const a = entree[i], b = entree[(i + 1) % entree.length];
			if (dedans(a)) { sortie.push(a); if (!dedans(b)) sortie.push(coupe(a, b)); }
			else if (dedans(b)) sortie.push(coupe(a, b));
		}
		if (!sortie.length) return [];
	}
	return sortie;
}
const chemin = (polys) => polys.map(p => 'M' + p.map(([x, y]) => x.toFixed(1) + ' ' + y.toFixed(1)).join('L') + 'Z').join('');
const aire = (p) => Math.abs(p.reduce((s, [x, y], i) => { const [x2, y2] = p[(i + 1) % p.length]; return s + x * y2 - x2 * y; }, 0) / 2);

function pays(noms, tol, aireMin) {
	const out = [];
	for (const g of monde.objects.countries.geometries) {
		if (!noms.includes(g.properties.name)) continue;
		const f = topojson.feature(monde, g);
		const polys = f.geometry.type === 'Polygon' ? [f.geometry.coordinates] : f.geometry.coordinates;
		for (const poly of polys) {
			const [lon, lat] = poly[0][0];
			if (lon < CADRE.ouest - 6 || lon > CADRE.est + 6 || lat < CADRE.sud - 5 || lat > CADRE.nord + 5) continue; // outre-mer, îles lointaines
			let pts = decouper(poly[0].map(proj));
			if (pts.length < 3) continue;
			pts = simplifier(pts, tol);
			if (pts.length >= 3 && aire(pts) >= aireMin) out.push(pts);
		}
	}
	return out;
}
const france = pays(['France'], 1.0, 8);
const voisins = pays(['Spain', 'Andorra', 'Italy', 'Switzerland', 'Germany', 'Belgium', 'Luxembourg', 'Netherlands', 'United Kingdom', 'Monaco', 'Austria', 'Liechtenstein', 'Jersey', 'Guernsey', 'Portugal', 'Ireland', 'Czechia', 'Slovenia', 'Croatia', 'San Marino'], 2.4, 30);

// Itinéraire par la route (A6 puis A43, puis la Tarentaise).
const etapes = [
	['Paris', 48.8566, 2.3522], ['', 48.40, 2.72], ['', 47.80, 3.57], ['', 47.49, 3.91], ['', 47.02, 4.84], ['', 46.78, 4.85], ['', 46.31, 4.83],
	['Lyon', 45.76, 4.84], ['', 45.59, 5.27], ['Chambéry', 45.5638, 5.9203], ['', 45.50, 6.05], ['Albertville', 45.676, 6.39], ['', 45.485, 6.53],
	['', 45.555, 6.65], ['Bourg-Saint-Maurice', 45.618, 6.769], ['', 45.555, 6.89], ['Tignes', 45.468, 6.906],
];
const P = etapes.map(([, lat, lon]) => proj([lon, lat]));
// Courbe de Catmull-Rom → Bézier cubiques.
let d = 'M' + P[0].map(v => v.toFixed(2)).join(' ');
for (let i = 0; i < P.length - 1; i++) {
	const p0 = P[Math.max(0, i - 1)], p1 = P[i], p2 = P[i + 1], p3 = P[Math.min(P.length - 1, i + 2)];
	const c1 = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6], c2 = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6];
	d += 'C' + [c1, c2, p2].map(p => p.map(v => v.toFixed(2)).join(' ')).join(' ');
}
const villes = {};
for (const [nom, lat, lon] of etapes) if (nom) villes[nom] = proj([lon, lat]).map(v => +v.toFixed(2));
// Autres villes repères : sur la route (Auxerre, Beaune, Mâcon), autour, et grandes villes de la vue d'ensemble.
const autres = {
	Auxerre: [47.7979, 3.5714], Beaune: [47.026, 4.84], 'Mâcon': [46.3069, 4.8287], Dijon: [47.322, 5.0415], 'Genève': [46.2044, 6.1432],
	Annecy: [45.8992, 6.1294], Grenoble: [45.1885, 5.7245], Lille: [50.6292, 3.0573], Strasbourg: [48.5734, 7.7521], Nantes: [47.2184, -1.5536],
	Bordeaux: [44.8378, -0.5792], Toulouse: [43.6047, 1.4442], Marseille: [43.2965, 5.3698],
	// Lieu de la panne (entre Beaune et Mâcon) : pas de repère affiché, le van s'y arrête.
	Tournus: [46.5636, 4.9092],
};
for (const [nom, [lat, lon]] of Object.entries(autres)) villes[nom] = proj([lon, lat]).map(v => +v.toFixed(2));
// Repères du décor : sommets et massifs (lat, lon, taille), lacs (lat, lon, rayons, angle).
const sommets = [[45.833, 6.865, 1.5], [45.40, 6.83, 1.25], [45.72, 6.60, 1], [45.67, 6.20, .9], [45.36, 5.80, .9], [45.20, 5.99, 1.1], [44.92, 6.36, 1.3], [45.90, 6.45, 1], [45.52, 7.02, 1.2], [45.30, 6.60, 1.1], [45.05, 6.95, 1.1], [46.40, 5.95, .9], [44.95, 5.40, .9], [45.62, 6.98, 1], [45.35, 6.35, 1], [46.10, 6.80, 1.1], [45.78, 6.72, .85], [45.44, 6.70, .9]]
	.map(([lat, lon, t]) => [...proj([lon, lat]).map(v => +v.toFixed(1)), t]);
const lacs = [[45.73, 5.87, 1.0, 7.5, -8], [45.86, 6.17, 0.9, 6, -25], [46.45, 6.55, 3.2, 17, 62]]
	.map(([lat, lon, rx, ry, a]) => [...proj([lon, lat]).map(v => +v.toFixed(1)), rx, ry, a]);

const php = `<?php
/**
 * Carte du trajet animé : fichier fabriqué par ops/vote/carte.mjs, ne pas modifier à la main.
 * Contours : Natural Earth (domaine public). 1 unité ≈ 1,11 km.
 *
 * @package BigM\\Vote
 */

defined( 'ABSPATH' ) || exit;

return array(
	'largeur' => ${L.toFixed(1)},
	'centre'  => array( ${proj([2.6, 46.6]).map(v => v.toFixed(1)).join(', ')} ),
	'cadre_fr' => array( ${[...proj([-5.2, 51.15]), ...proj([8.3, 42.3])].map(v => v.toFixed(1)).join(', ')} ),
	'hauteur' => ${H.toFixed(1)},
	'france'  => '${chemin(france)}',
	'voisins' => '${chemin(voisins)}',
	'route'   => '${d}',
	'villes'  => ${JSON.stringify(villes).replace(/\{/g, 'array( ').replace(/\}/g, ' )').replace(/\[/g, 'array( ').replace(/\]/g, ' )').replace(/":/g, "' => ").replace(/"/g, "'")},
	'sommets' => ${JSON.stringify(sommets).replace(/\[/g, 'array( ').replace(/\]/g, ' )')},
	'lacs'    => ${JSON.stringify(lacs).replace(/\[/g, 'array( ').replace(/\]/g, ' )')},
);
`;
const sortie = join(dirname(fileURLToPath(import.meta.url)), '../../wp-content/plugins/bigm-vote/inc/carte-donnees.php');
writeFileSync(sortie, php);
console.log('cadre', L.toFixed(0), 'x', H.toFixed(0), '| France', france.length, 'polygones,', france.reduce((s, p) => s + p.length, 0), 'points | voisins', voisins.length, 'polygones,', voisins.reduce((s, p) => s + p.length, 0), 'points |', (php.length / 1024).toFixed(1), 'Ko');
