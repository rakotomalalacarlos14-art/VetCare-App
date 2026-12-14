// node tests/perte-connexion.mjs — perte de connexion, testée dans un vrai navigateur.
//
// Le script crée une base temporaire (schema.sql + seed.sql), lance son propre serveur PHP
// (port 8092) et un Chrome sans fenêtre, qu'il pilote par le protocole DevTools : il coupe
// et rétablit le réseau comme le ferait l'onglet « Réseau » des outils du navigateur.
// La vraie base n'est pas touchée.
//
// Prérequis : Node 22 ou plus (WebSocket intégré) et Google Chrome ou Chromium.
// Autre navigateur : CHROME=/chemin/vers/chromium node tests/perte-connexion.mjs

import { spawn, spawnSync } from 'node:child_process';
import { mkdtempSync, rmSync, readFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const PORT = 8092;
const DEBUG_PORT = 9334;
const BASE = `http://127.0.0.1:${PORT}`;
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

let checks = 0;
function check(ok, label) {
    if (!ok) throw new Error('ÉCHEC : ' + label);
    checks++;
}

// --- Base, serveur PHP et Chrome temporaires ------------------------------------------
const tmp = mkdtempSync(join(tmpdir(), 'vetcare-reseau-'));
const dbPath = join(tmp, 'test.sqlite');
const created = spawnSync('php', ['-r',
    '$db = new PDO("sqlite:" . $argv[1]);'
    + '$db->exec(file_get_contents($argv[2])); $db->exec(file_get_contents($argv[3]));',
    dbPath, join(ROOT, 'database/schema.sql'), join(ROOT, 'database/seed.sql')]);
if (created.status !== 0) throw new Error('Base temporaire impossible : ' + created.stderr);

const server = spawn('php', ['-S', `127.0.0.1:${PORT}`, '-t', join(ROOT, 'public')], {
    env: { ...process.env, VETCARE_DB: dbPath, VETCARE_MAIL_LOG: join(tmp, 'mails.log') },
    stdio: 'ignore',
});
const chrome = spawn(process.env.CHROME || 'google-chrome', [
    '--headless=new', `--remote-debugging-port=${DEBUG_PORT}`, `--user-data-dir=${join(tmp, 'chrome')}`,
    '--no-first-run', '--no-default-browser-check', '--window-size=1000,800', 'about:blank',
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

/** Évalue une expression JavaScript dans la page et renvoie sa valeur. */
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

/** Clique sur un bouton et attend la page suivante. */
async function clickAndWait(selector) {
    const loaded = waitFor('Page.loadEventFired');
    await evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
    await loaded;
}

async function login(email) {
    await open('/connexion');
    await evaluate(`document.getElementById('email').value = ${JSON.stringify(email)};
                    document.getElementById('password').value = 'password';`);
    await clickAndWait('main form button[type="submit"]');
}

async function network(online) {
    await send('Network.emulateNetworkConditions', {
        offline: !online, latency: 0, downloadThroughput: -1, uploadThroughput: -1,
    });
    await sleep(300); // laisse le temps aux événements online / offline d'arriver dans la page
}

const banner = () => evaluate(`(() => {
    const b = document.getElementById('network-status');
    return { hidden: b.hidden, text: b.textContent, offline: b.classList.contains('network-offline'),
             role: b.getAttribute('role'), live: b.getAttribute('aria-live') };
})()`);

// --- Scénarios -------------------------------------------------------------------------
try {
    for (let i = 0; i < 50; i++) {
        try { await fetch(BASE + '/'); break; } catch { await sleep(100); }
    }
    await connect();

    // 1. Détection de l'état en ligne ou hors ligne
    await login('gestionnaire@example.com');
    await open('/clients/nouveau');
    let state = await banner();
    check(state.hidden, 'en ligne : pas de bandeau');
    check(state.role === 'status' && state.live === 'polite', 'bandeau annoncé aux lecteurs d’écran (role="status")');

    await network(false);
    state = await banner();
    check(!state.hidden && state.offline, 'réseau coupé : bandeau « hors ligne » affiché');
    check(state.text.startsWith('⚠ Vous êtes hors ligne'), 'réseau coupé : texte avec icône, pas seulement une couleur');

    await network(true);
    state = await banner();
    check(!state.hidden && !state.offline && state.text === '✔ Connexion rétablie.', 'réseau rétabli : « Connexion rétablie »');
    await sleep(5500);
    check((await banner()).hidden, 'réseau rétabli : le message disparaît après quelques secondes');

    await network(false);
    await network(true);
    await network(false);
    state = await banner();
    check(!state.hidden && state.offline, 'coupures répétées : le dernier état est affiché');
    await network(true);

    check(errors.length === 0, 'aucune erreur JavaScript : ' + errors.join(' | '));
    console.log(`${checks} contrôles réussis dans le navigateur.`);
} finally {
    ws?.close();
    server.kill();
    chrome.kill();
    await sleep(300);
    rmSync(tmp, { recursive: true, force: true });
}
