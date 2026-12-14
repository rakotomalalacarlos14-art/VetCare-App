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

/**
 * Cas le plus dangereux : la requête arrive au serveur (qui enregistre), mais la réponse est
 * coupée avant d'atteindre le navigateur. Seule la prochaine requête vers cette adresse est touchée.
 */
async function loseNextResponse(urlPattern) {
    await send('Fetch.enable', { patterns: [{ urlPattern, requestStage: 'Response' }] });
    const paused = await waitFor('Fetch.requestPaused', 15000);
    await send('Fetch.failRequest', { requestId: paused.requestId, errorReason: 'ConnectionReset' });
    await send('Fetch.disable');
    return paused;
}

/** Valeur lue directement dans la base temporaire (requête SQL d'une seule valeur). */
function sql(query) {
    const out = spawnSync('php', ['-r', '$db = new PDO("sqlite:" . $argv[1]); echo $db->query($argv[2])->fetchColumn();', dbPath, query]);
    return out.stdout.toString();
}

/** Clique sur un bouton sans attendre de nouvelle page (l'envoi peut échouer). */
async function click(selector) {
    await evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
    await sleep(800);
}

const page = () => evaluate(`({
    path: location.pathname + location.search,
    h1: document.querySelector('h1')?.textContent ?? '',
    error: document.querySelector('.send-error')?.textContent ?? null,
    errorRole: document.querySelector('.send-error')?.getAttribute('role') ?? null,
    errorFocused: document.activeElement === document.querySelector('.send-error'),
    flash: document.querySelector('.flash')?.textContent.trim() ?? null,
    button: (() => { const b = document.querySelector('main form button[type="submit"]'); return b ? { disabled: b.disabled, text: b.textContent } : null; })(),
})`);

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

    // 2. Message clair lorsqu'un envoi échoue faute de réseau
    await open('/clients/nouveau');
    await evaluate(`document.getElementById('first_name').value = 'Rivo';
                    document.getElementById('last_name').value = 'Rakoto';`);
    const before = sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Rivo'");
    await network(false);
    await click('main form button[type="submit"]');
    let p = await page();
    check(p.path === '/clients/nouveau' && p.h1 === 'Nouveau client', 'réseau coupé : on reste sur la page du formulaire (pas de page d’erreur du navigateur)');
    check(p.error !== null && p.error.startsWith('✖ L’envoi n’a pas abouti'), 'réseau coupé : message d’échec affiché');
    check(p.error.includes('Votre saisie est toujours là'), 'réseau coupé : le message dit que la saisie est gardée');
    check(p.errorRole === 'alert' && p.errorFocused, 'réseau coupé : message annoncé (role="alert") et focus placé dessus');
    check(p.button && !p.button.disabled && p.button.text === 'Enregistrer', 'réseau coupé : le bouton redevient cliquable');
    check(sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Rivo'") === before, 'réseau coupé : aucun client créé');
    await click('main form button[type="submit"]');
    check(await evaluate(`document.querySelectorAll('.send-error').length`) === 1, 'deuxième échec : un seul message, pas d’empilement');

    // Réseau rétabli : l'envoi marche comme avant, message « ✔ » compris
    await network(true);
    await evaluate('window.ancienneFenetre = true');
    await clickAndWait('main form button[type="submit"]');
    p = await page();
    check(await evaluate('window.ancienneFenetre === undefined'), 'réseau rétabli : vraie nouvelle page chargée par le navigateur (pas écrite dans l’ancienne)');
    check(/^\/clients\/\d+$/.test(p.path), 'réseau rétabli : redirection vers la fiche du client');
    check(p.flash === '✔ Succès : Le client a été créé.', 'réseau rétabli : message « Le client a été créé » affiché (pas perdu)');
    check(p.error === null, 'réseau rétabli : plus de message d’échec');
    check(sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Rivo'") === String(Number(before) + 1), 'réseau rétabli : un seul client créé');

    // 4. Bouton pour réessayer
    const retry = () => evaluate(`(() => { const b = document.querySelector('.send-error button');
        return b ? { text: b.textContent, disabled: b.disabled, type: b.type } : null; })()`);
    const hint = () => evaluate(`(() => { const h = document.querySelector('.send-error-hint'); return h && !h.hidden ? h.textContent : null; })()`);
    await open('/clients/nouveau');
    await evaluate(`document.getElementById('first_name').value = 'Fara';
                    document.getElementById('last_name').value = 'Essai';`);
    await network(false);
    await click('main form button[type="submit"]');
    let r = await retry();
    check(r && r.text === 'Réessayer l’envoi' && !r.disabled && r.type === 'button', 'échec : bouton « Réessayer l’envoi » dans le message');
    check(await hint() === null, 'hors ligne : pas encore de rappel « connexion revenue »');
    // Nouvel essai encore sans réseau : on voit l'essai en cours, puis le message revient
    await evaluate(`window.__etats = [];
        new MutationObserver(() => { const b = document.querySelector('.send-error button');
            if (b) window.__etats.push(b.textContent + (b.disabled ? ' (bloqué)' : '')); })
        .observe(document.querySelector('main'), { subtree: true, childList: true, characterData: true, attributes: true });`);
    await click('.send-error button');
    check((await evaluate('window.__etats')).includes('Nouvel essai… (bloqué)'), 'nouvel essai : le bouton affiche « Nouvel essai… » et ne peut pas être recliqué');
    r = await retry();
    check(r && r.text === 'Réessayer l’envoi' && !r.disabled, 'nouvel essai sans réseau : le message et le bouton reviennent');
    check(await evaluate(`document.querySelectorAll('.send-error').length`) === 1, 'nouvel essai sans réseau : un seul message');
    check(sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Fara'") === '0', 'nouvel essai sans réseau : rien créé');
    // Le réseau revient : rappel, mais aucun envoi automatique
    await network(true);
    check(await hint() === '✔ La connexion est revenue : vous pouvez réessayer.', 'réseau rétabli : le message rappelle qu’on peut réessayer');
    await sleep(1000);
    check(sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Fara'") === '0' && (await page()).path === '/clients/nouveau',
        'réseau rétabli : rien n’est renvoyé tout seul');
    await network(false);
    check(await hint() === null, 'réseau recoupé : le rappel disparaît');
    await network(true);
    await evaluate('window.ancienneFenetre = true');
    const loaded = waitFor('Page.loadEventFired');
    await evaluate(`document.querySelector('.send-error button').click()`);
    await loaded;
    p = await page();
    check(await evaluate('window.ancienneFenetre === undefined') && /^\/clients\/\d+$/.test(p.path) && p.flash === '✔ Succès : Le client a été créé.',
        'clic sur « Réessayer » avec réseau : client créé, fiche affichée');
    check(sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Fara'") === '1', 'clic sur « Réessayer » : un seul client');
    await evaluate('sessionStorage.clear()');

    // 3. Saisie conservée après l'échec, même si la page est rechargée
    const field = (id) => evaluate(`document.getElementById(${JSON.stringify(id)}).value`);
    const storage = () => evaluate('JSON.stringify(Object.assign({}, sessionStorage))');
    await open('/clients/nouveau');
    const oldFormToken = await evaluate(`document.querySelector('main form input[name="form_token"]').value`);
    const csrfToken = await evaluate(`document.querySelector('main form input[name="csrf_token"]').value`);
    await evaluate(`document.getElementById('first_name').value = 'Hanta';
                    document.getElementById('last_name').value = 'Rabe';
                    document.getElementById('phone').value = '034 00 000 00';`);
    await network(false);
    await click('main form button[type="submit"]');
    check((await storage()).includes('Hanta'), 'échec : saisie copiée dans l’onglet (sessionStorage)');
    check(!(await storage()).includes(csrfToken), 'échec : le jeton CSRF n’est pas copié');
    check((await storage()).includes(oldFormToken), 'échec : le jeton du formulaire (form_token, anti-doublon) est copié');
    await network(true);
    await open('/clients/nouveau');                       // page rechargée
    check(await field('first_name') === 'Hanta' && await field('last_name') === 'Rabe' && await field('phone') === '034 00 000 00',
        'page rechargée : la saisie est remise dans le formulaire');
    check((await evaluate(`document.querySelector('.draft-notice')?.textContent ?? ''`)).startsWith('↺ Votre saisie précédente'),
        'page rechargée : un message explique que la saisie a été remise');
    check(await evaluate(`document.querySelector('main form input[name="form_token"]').value`) === oldFormToken,
        'page rechargée : le jeton du formulaire d’origine est remis (le serveur reconnaîtra un premier envoi)');
    await clickAndWait('main form button[type="submit"]');
    check(/^\/clients\/\d+$/.test((await page()).path) && sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Hanta'") === '1',
        'saisie remise puis envoyée : le client est créé');
    check(!(await storage()).includes('Hanta'), 'envoi réussi : la copie est effacée');
    await open('/clients/nouveau');
    check(await field('first_name') === '' && await evaluate(`!document.querySelector('.draft-notice')`), 'envoi réussi : le formulaire suivant est vide');

    // Mots de passe jamais copiés
    await open('/profil');
    await evaluate(`document.getElementById('name').value = 'Gestionnaire Brouillon';
                    document.getElementById('current_password_email').value = 'SecretNonCopie1';
                    document.getElementById('current_password').value = 'SecretNonCopie2';
                    document.getElementById('new_password').value = 'SecretNonCopie3';
                    document.getElementById('new_password_confirm').value = 'SecretNonCopie3';`);
    await network(false);
    await click('main form[action="/profil"] button[type="submit"]');
    await click('main form[action="/profil/mot-de-passe"] button[type="submit"]');
    const saved = await storage();
    check(saved.includes('Gestionnaire Brouillon') && !saved.includes('SecretNonCopie'), 'échec : le nom est copié, aucun mot de passe');
    await network(true);
    await open('/profil');
    check(await field('name') === 'Gestionnaire Brouillon' && await field('current_password_email') === '' && await field('new_password') === '',
        'page rechargée : nom remis, champs mot de passe vides');
    await open('/');   // on quitte le profil sans l'envoyer
    await evaluate('sessionStorage.clear()');

    // Commande à deux lignes de produits
    await open('/commandes/nouveau');
    const options = await evaluate(`[...document.querySelectorAll('#product-0 option')].map((o) => o.value).filter(Boolean)`);
    await evaluate(`document.getElementById('client_id').selectedIndex = 1;
                    document.getElementById('product-0').value = ${JSON.stringify(options[0])};
                    document.getElementById('quantity-0').value = '2';
                    document.querySelector('[data-add-order-line]').click();
                    document.getElementById('product-1').value = ${JSON.stringify(options[1])};
                    document.getElementById('quantity-1').value = '3';`);
    const client = await evaluate(`document.getElementById('client_id').value`);
    await network(false);
    await click('main form button[type="submit"]');
    await network(true);
    await open('/commandes/nouveau');
    check(await evaluate(`document.querySelectorAll('[data-order-line]').length`) === 2, 'commande rechargée : les deux lignes de produits sont recréées');
    check(await field('client_id') === client && await field('product-0') === options[0] && await field('quantity-0') === '2'
        && await field('product-1') === options[1] && await field('quantity-1') === '3', 'commande rechargée : client, produits et quantités remis');
    await evaluate('sessionStorage.clear()');

    // 5. Aucun doublon quand on réessaie après une réponse perdue
    await evaluate('sessionStorage.clear()');
    await open('/clients/nouveau');
    await evaluate(`document.getElementById('first_name').value = 'Perte';
                    document.getElementById('last_name').value = 'Reponse';`);
    let lost = loseNextResponse('*/clients');
    await click('main form button[type="submit"]');
    check((await lost).request.method === 'POST', 'réponse perdue : c’est bien l’envoi du formulaire qui est coupé');
    await sleep(500);
    p = await page();
    check(p.error !== null && p.path === '/clients/nouveau', 'réponse perdue : le navigateur affiche l’échec');
    check(sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Perte'") === '1', 'réponse perdue : le serveur a pourtant créé le client');
    let navigated = waitFor('Page.loadEventFired');
    await evaluate(`document.querySelector('.send-error button').click()`);
    await navigated;
    p = await page();
    const firstClient = sql("SELECT id FROM clients WHERE first_name = 'Perte'");
    check(sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Perte'") === '1', 'clic sur « Réessayer » : toujours un seul client, pas de doublon');
    check(p.path === '/clients/' + firstClient && p.flash === '✔ Succès : Ce formulaire avait déjà été envoyé : le client n\'a pas été créé une deuxième fois.',
        'clic sur « Réessayer » : on arrive sur le client créé la première fois, avec un message clair');

    // Commande : réponse perdue, page rechargée, puis nouvel envoi
    const orders = () => Number(sql('SELECT COUNT(*) FROM orders'));
    await open('/commandes/nouveau');
    check(await evaluate(`!!document.querySelector('main form input[name="form_token"]')`), 'nouvelle commande : jeton anti-doublon dans le formulaire');
    await evaluate(`document.getElementById('client_id').selectedIndex = 1;
                    document.getElementById('product-0').selectedIndex = 1;
                    document.getElementById('quantity-0').value = '4';`);
    const ordersBefore = orders();
    lost = loseNextResponse('*/commandes');
    await click('main form button[type="submit"]');
    await lost;
    await sleep(500);
    check(orders() === ordersBefore + 1 && (await page()).error !== null, 'commande, réponse perdue : créée côté serveur, échec côté navigateur');
    await open('/commandes/nouveau');                    // l'utilisateur recharge la page
    check(await field('quantity-0') === '4', 'commande rechargée : saisie remise');
    navigated = waitFor('Page.loadEventFired');
    await evaluate(`document.querySelector('main form button[type="submit"]').click()`);
    await navigated;
    p = await page();
    check(orders() === ordersBefore + 1, 'commande renvoyée après rechargement : pas de deuxième commande');
    check(/^\/commandes\/\d+$/.test(p.path) && p.flash.includes('la commande n\'a pas été créée une deuxième fois'),
        'commande renvoyée : message « déjà envoyé » et fiche de la commande');

    // Sans incident, une nouvelle commande est toujours créée normalement
    await open('/commandes/nouveau');
    await evaluate(`document.getElementById('client_id').selectedIndex = 1;
                    document.getElementById('product-0').selectedIndex = 1;`);
    await clickAndWait('main form button[type="submit"]');
    check(orders() === ordersBefore + 2 && (await page()).flash === '✔ Succès : La commande a été enregistrée.', 'nouvelle commande sans incident : créée normalement');
    // Double clic très rapide : une seule commande
    await open('/commandes/nouveau');
    await evaluate(`document.getElementById('client_id').selectedIndex = 1;
                    document.getElementById('product-0').selectedIndex = 1;`);
    navigated = waitFor('Page.loadEventFired');
    await evaluate(`const b = document.querySelector('main form button[type="submit"]'); b.click(); b.click(); document.querySelector('main form').requestSubmit();`);
    await navigated;
    check(orders() === ordersBefore + 3, 'double clic : une seule commande de plus');

    // Réponses du serveur inchangées : erreurs de formulaire, page 403, déconnexion
    await open('/clients/nouveau');
    await evaluate(`document.querySelectorAll('[required]').forEach((f) => f.removeAttribute('required'));`);
    await clickAndWait('main form button[type="submit"]');
    p = await page();
    check(p.path.startsWith('/clients/nouveau?saisie=') && (await evaluate(`!!document.querySelector('.error-summary')`)), 'champs vides : erreurs du formulaire affichées comme avant');
    await open('/clients/nouveau');
    await evaluate(`document.querySelector('main form input[name="csrf_token"]').value = 'faux';
                    document.getElementById('first_name').value = 'Jeton';
                    document.getElementById('last_name').value = 'Faux';`);
    await click('main form button[type="submit"]');
    p = await page();
    check(p.h1.includes('Formulaire expiré') && p.error === null, 'jeton CSRF faux : la page d’erreur 403 du serveur est affichée');
    check(sql("SELECT COUNT(*) FROM clients WHERE first_name = 'Jeton'") === '0', 'jeton CSRF faux : rien créé');
    await open('/');
    await clickAndWait('header form button[type="submit"]');
    check((await evaluate(`!!document.querySelector('a[href="/connexion"]')`)), 'déconnexion (formulaire du menu) : marche comme avant');

    check(errors.length === 0, 'aucune erreur JavaScript : ' + errors.join(' | '));
    console.log(`${checks} contrôles réussis dans le navigateur.`);
} finally {
    ws?.close();
    server.kill();
    chrome.kill();
    await sleep(300);
    rmSync(tmp, { recursive: true, force: true });
}
