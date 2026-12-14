// node tests/affichage.mjs — affichage vérifié sur téléphone (375 px) et sur ordinateur (1280 px).
//
// Chaque page principale est ouverte dans un vrai Chrome sans fenêtre, avec chaque rôle utile
// (visiteur, compte non vérifié, utilisateur, gestionnaire, administrateur), aux deux largeurs.
// Contrôles sur chaque page :
//   - pas de barre de défilement horizontale (la page ne déborde pas de l'écran) ;
//   - aucun élément visible ne sort de l'écran, sauf dans un cadre qui défile (tableaux larges) ;
//   - menu, liens du menu et boutons visibles, entièrement dans l'écran ;
//   - sur téléphone, boutons et liens du menu d'au moins 44 px de haut (règle de style.css) ;
//   - aucune erreur JavaScript.
//
// Base temporaire (schema.sql + seed.sql) et serveur PHP de test (port 8091) : la vraie base n'est pas touchée.
// Captures d'écran (facultatif) : CAPTURES=/un/dossier node tests/affichage.mjs
// Prérequis : Node 22 ou plus et Google Chrome ou Chromium (autre chemin : CHROME=/chemin/vers/chromium).

import { spawn, spawnSync } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const PORT = 8091;
const DEBUG_PORT = 9335;
const BASE = `http://127.0.0.1:${PORT}`;
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

let checks = 0;
function check(ok, label) {
    if (!ok) throw new Error('ÉCHEC : ' + label);
    checks++;
}

// --- Base, serveur PHP et Chrome temporaires ------------------------------------------
const tmp = mkdtempSync(join(tmpdir(), 'vetcare-affichage-'));
const dbPath = join(tmp, 'test.sqlite');
// En plus des données de démonstration : un compte non vérifié et un client dans la corbeille,
// pour que la page de vérification et la corbeille aient quelque chose à montrer.
const created = spawnSync('php', ['-r',
    '$db = new PDO("sqlite:" . $argv[1]);'
    + '$db->exec(file_get_contents($argv[2])); $db->exec(file_get_contents($argv[3]));'
    + '$db->exec("INSERT INTO users (name, email, password_hash) VALUES (\'Compte Non Vérifié\', \'nonverifie@example.com\', " . $db->quote(password_hash("password", PASSWORD_DEFAULT)) . ")");'
    + '$db->exec("INSERT INTO clients (first_name, last_name, email, deleted_at) VALUES (\'Client\', \'Archivé\', \'client.archive.avec.une.adresse.tres.longue@example.com\', \'2026-12-01 10:00:00\')");',
    dbPath, join(ROOT, 'database/schema.sql'), join(ROOT, 'database/seed.sql')]);
if (created.status !== 0) throw new Error('Base temporaire impossible : ' + created.stderr);

const server = spawn('php', ['-S', `127.0.0.1:${PORT}`, '-t', join(ROOT, 'public')], {
    env: { ...process.env, VETCARE_DB: dbPath, VETCARE_MAIL_LOG: join(tmp, 'mails.log') },
    stdio: 'ignore',
});
const chrome = spawn(process.env.CHROME || 'google-chrome', [
    '--headless=new', `--remote-debugging-port=${DEBUG_PORT}`, `--user-data-dir=${join(tmp, 'chrome')}`,
    '--no-first-run', '--no-default-browser-check', '--hide-scrollbars', 'about:blank',
], { stdio: 'ignore' });

// --- Petit client du protocole DevTools -----------------------------------------------
let ws;
let nextId = 0;
const pending = new Map();
const listeners = [];
const errors = [];

function send(method, params = {}) {
    return new Promise((resolve, reject) => {
        const id = ++nextId;
        pending.set(id, { resolve, reject });
        ws.send(JSON.stringify({ id, method, params }));
    });
}

function waitFor(method, timeout = 10000) {
    return new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(new Error('Attente trop longue : ' + method)), timeout);
        listeners.push({ method, resolve: (params) => { clearTimeout(timer); resolve(params); } });
    });
}

async function connect() {
    for (let i = 0; i < 50; i++) {
        try {
            const targets = await (await fetch(`http://127.0.0.1:${DEBUG_PORT}/json/list`)).json();
            const page = targets.find((t) => t.type === 'page');
            if (page) {
                ws = new WebSocket(page.webSocketDebuggerUrl);
                break;
            }
        } catch { /* Chrome démarre encore */ }
        await sleep(200);
    }
    if (!ws) throw new Error('Chrome ne répond pas');
    await new Promise((resolve) => { ws.onopen = resolve; });
    ws.onmessage = (event) => {
        const message = JSON.parse(event.data);
        if (message.id && pending.has(message.id)) {
            const { resolve, reject } = pending.get(message.id);
            pending.delete(message.id);
            message.error ? reject(new Error(message.error.message)) : resolve(message.result);
            return;
        }
        if (message.method === 'Runtime.exceptionThrown') {
            errors.push(message.params.exceptionDetails.exception?.description || message.params.exceptionDetails.text);
        }
        for (let i = listeners.length - 1; i >= 0; i--) {
            if (listeners[i].method === message.method) {
                listeners.splice(i, 1)[0].resolve(message.params);
            }
        }
    };
    await send('Page.enable');
    await send('Runtime.enable');
    await send('Network.enable');
}

async function evaluate(expression) {
    const result = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (result.exceptionDetails) throw new Error('Erreur dans la page : ' + result.exceptionDetails.text);
    return result.result.value;
}

async function open(path) {
    const loaded = waitFor('Page.loadEventFired');
    await send('Page.navigate', { url: BASE + path });
    await loaded;
}

async function login(email) {
    await send('Network.clearBrowserCookies');
    if (email === null) return;
    await open('/connexion');
    await evaluate(`document.getElementById('email').value = ${JSON.stringify(email)};
                    document.getElementById('password').value = 'password';`);
    const loaded = waitFor('Page.loadEventFired');
    await evaluate(`document.querySelector('main form button[type="submit"]').click()`);
    await loaded;
}

/** Largeur d'écran : téléphone (375 × 667, tactile) ou ordinateur (1280 × 800). */
async function screen(device) {
    const phone = device === 'téléphone';
    await send('Emulation.setDeviceMetricsOverride', {
        width: phone ? 375 : 1280, height: phone ? 667 : 800, deviceScaleFactor: phone ? 2 : 1, mobile: phone,
    });
    await send('Emulation.setTouchEmulationEnabled', { enabled: phone });
}

// Mesures faites dans la page : tout ce qui dépasse de l'écran, et la taille du menu et des boutons.
const MEASURE = `(() => {
    const width = document.documentElement.clientWidth;
    const visible = (el) => {
        const r = el.getBoundingClientRect();
        const style = getComputedStyle(el);
        return r.width > 0 && r.height > 0 && style.visibility !== 'hidden' && style.display !== 'none';
    };
    // Un élément dans un cadre qui défile horizontalement (tableau large) peut dépasser : on le fait glisser.
    const inScrollBox = (el) => {
        for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) {
            if (['auto', 'scroll'].includes(getComputedStyle(p).overflowX)) return true;
        }
        return false;
    };
    const name = (el) => el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\\s+/).join('.') : '')
        + (el.textContent.trim() ? ' « ' + el.textContent.trim().slice(0, 40) + ' »' : '');
    const outside = [];
    for (const el of document.body.querySelectorAll('*')) {
        if (!visible(el) || inScrollBox(el)) continue;
        const r = el.getBoundingClientRect();
        if (r.left < -1 || r.right > width + 1) outside.push(name(el) + ' : ' + Math.round(r.left) + '→' + Math.round(r.right) + ' px');
    }
    const controls = [...document.querySelectorAll('.site-header nav a, .user-menu a, .user-menu button, main button, main .btn')]
        .filter((el) => visible(el) && !el.closest('[hidden]'));
    return {
        status: document.title,
        h1: document.querySelector('h1')?.textContent.trim() ?? '',
        scrollWidth: document.documentElement.scrollWidth,
        width,
        viewport: !!document.querySelector('meta[name="viewport"][content*="width=device-width"]'),
        outside: outside.slice(0, 5),
        navLinks: document.querySelectorAll('.site-header nav a').length,
        controls: controls.length,
        controlsOutside: controls.filter((el) => { const r = el.getBoundingClientRect(); return r.left < -1 || r.right > width + 1; }).map(name),
        controlsSmall: controls.filter((el) => el.getBoundingClientRect().height < 44)
            .map((el) => name(el) + ' : ' + Math.round(el.getBoundingClientRect().height) + ' px'),
        overlapping: (() => {
            // Le menu ne doit pas recouvrir le titre de la page.
            const header = document.querySelector('.site-header')?.getBoundingClientRect();
            const title = document.querySelector('main h1')?.getBoundingClientRect();
            return !!(header && title && title.top < header.bottom - 1);
        })(),
    };
})()`;

// Pages vérifiées, avec le compte qui les ouvre (null = visiteur).
const ACCOUNTS = {
    visiteur: null,
    'non vérifié': 'nonverifie@example.com',
    utilisateur: 'utilisateur@example.com',
    gestionnaire: 'gestionnaire@example.com',
    administrateur: 'admin@example.com',
};
const PAGES = {
    visiteur: ['/', '/connexion', '/inscription', '/mot-de-passe-oublie', '/verifier-email?jeton=inconnu'],
    'non vérifié': ['/verification-email', '/profil'],
    utilisateur: ['/clients', '/clients/1', '/clients/nouveau', '/clients/1/modifier', '/produits', '/produits/1',
        '/commandes', '/commandes/1', '/commandes/nouveau', '/commandes/1/modifier', '/profil', '/profil/preferences',
        '/clients/999'],
    gestionnaire: ['/tableau-de-bord', '/produits/nouveau', '/produits/1/modifier', '/clients/2/supprimer', '/admin/journal'],
    administrateur: ['/corbeille', '/admin/journal', '/corbeille/clients/3/restaurer', '/corbeille/clients/3/supprimer'],
};
// Pages d'erreur volontaires : leur mise en page est vérifiée aussi.
const EXPECTED_ERRORS = { '/clients/999': 'introuvable', '/admin/journal@gestionnaire': 'Accès refusé', '/verifier-email?jeton=inconnu': 'Vérification' };

// Captures prises pour la relecture par le binôme (si CAPTURES est donné).
const SHOTS = ['/clients', '/commandes/1', '/tableau-de-bord', '/corbeille', '/connexion'];

try {
    await connect();
    const archivedId = spawnSync('php', ['-r', '$db = new PDO("sqlite:" . $argv[1]); echo $db->query("SELECT id FROM clients WHERE deleted_at IS NOT NULL")->fetchColumn();', dbPath]).stdout.toString();
    check(archivedId === '3', 'client de la corbeille créé pour l’essai (n° 3)');

    let pages = 0;
    for (const [role, email] of Object.entries(ACCOUNTS)) {
        await login(email);
        for (const device of ['téléphone', 'ordinateur']) {
            await screen(device);
            for (const path of PAGES[role]) {
                await open(path);
                await sleep(50);
                const m = await evaluate(MEASURE);
                const where = `${role}, ${device}, ${path}`;
                const expectedError = EXPECTED_ERRORS[path + '@' + role] ?? EXPECTED_ERRORS[path];
                if (expectedError) {
                    check(m.h1.includes(expectedError) || m.status.includes(expectedError), `${where} : page d’erreur attendue « ${expectedError} » (titre « ${m.h1} »)`);
                } else {
                    check(m.h1 !== '' && !/Accès refusé|introuvable|Erreur/i.test(m.h1), `${where} : la page s’ouvre normalement (titre « ${m.h1} »)`);
                }
                check(m.viewport, `${where} : balise viewport présente`);
                check(m.scrollWidth <= m.width, `${where} : pas de défilement horizontal (${m.scrollWidth} px pour ${m.width} px)`);
                check(m.outside.length === 0, `${where} : aucun élément hors de l’écran : ${m.outside.join(' | ')}`);
                check(m.navLinks >= 1 && m.controls >= 1, `${where} : menu et boutons présents`);
                check(m.controlsOutside.length === 0, `${where} : menu et boutons entièrement dans l’écran : ${m.controlsOutside.join(' | ')}`);
                check(!m.overlapping, `${where} : le menu ne recouvre pas le titre`);
                if (device === 'téléphone') {
                    check(m.controlsSmall.length === 0, `${where} : boutons et liens du menu d’au moins 44 px : ${m.controlsSmall.join(' | ')}`);
                }
                if (process.env.CAPTURES && SHOTS.includes(path) && !(role === 'visiteur' && path !== '/connexion') && !expectedError) {
                    const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true });
                    const file = `${device}-${role}${path.replaceAll('/', '-')}.png`;
                    writeFileSync(join(process.env.CAPTURES, file), Buffer.from(shot.data, 'base64'));
                }
                pages++;
            }
        }
    }
    check(errors.length === 0, 'aucune erreur JavaScript : ' + errors.join(' | '));
    console.log(`${checks} contrôles réussis : ${pages} pages ouvertes (téléphone 375 px et ordinateur 1280 px, 5 profils).`);
} finally {
    ws?.close();
    server.kill();
    chrome.kill();
    await sleep(300);
    rmSync(tmp, { recursive: true, force: true });
}
