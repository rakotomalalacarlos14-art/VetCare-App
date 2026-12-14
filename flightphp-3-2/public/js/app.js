// Retour visuel pendant l'envoi d'un formulaire + protection contre le double envoi.
// Au premier envoi : le bouton est désactivé et affiche son texte de chargement
// (attribut data-loading, ex. « Enregistrement… »). Un second clic est ignoré.

document.addEventListener('submit', function (event) {
    var form = event.target;

    // Envoi déjà pris en charge ailleurs (recherche en direct) : rien à faire ici.
    if (event.defaultPrevented) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault(); // déjà envoyé : on ignore le 2e clic
        return;
    }
    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');

    var button = form.querySelector('button[type="submit"]');
    if (button) {
        button.dataset.label = button.textContent;
        button.textContent = button.dataset.loading || 'Envoi en cours…';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
    }

    // Formulaire POST : envoyé en arrière-plan, pour rester sur la page si le réseau manque.
    if (form.method.toLowerCase() === 'post' && window.fetch && window.URLSearchParams) {
        event.preventDefault();
        sendInBackground(form);
    }
});

/** Remet un formulaire dans son état normal (bouton de nouveau cliquable). */
function resetForm(form) {
    form.dataset.submitting = 'false';
    form.removeAttribute('aria-busy');
    var button = form.querySelector('button[type="submit"]');
    if (button && button.dataset.label) {
        button.textContent = button.dataset.label;
        button.disabled = false;
        button.removeAttribute('aria-busy');
    }
}

/**
 * Envoie un formulaire POST avec fetch.
 * - Le serveur répond par une redirection (en-tête X-Redirect-To, voir public/index.php) :
 *   on ouvre la nouvelle page, comme un envoi normal.
 * - Le serveur répond par une page (erreur 403, 400…) : on l'affiche à la place de la page actuelle.
 * - Pas de réponse (réseau coupé, serveur injoignable) : on reste sur la page, la saisie est
 *   intacte, et un message explique quoi faire.
 */
function sendInBackground(form) {
    hideSendError(form);
    fetch(form.action, {
        method: 'POST',
        body: new URLSearchParams(new FormData(form)),
        credentials: 'same-origin',
        headers: { 'X-Background-Submit': '1' },
    }).then(function (response) {
        var target = response.headers.get('X-Redirect-To');
        if (target) {
            window.location.assign(target);
            return;
        }
        return response.text().then(function (html) {
            history.replaceState(null, '', response.url);
            document.open();
            document.write(html);
            document.close();
        });
    }).catch(function () {
        resetForm(form);
        showSendError(form);
    });
}

/** Message d'échec placé juste avant le formulaire (en haut de la page pour celui du menu). */
function showSendError(form) {
    var banner = document.getElementById('network-status');
    var message = document.createElement('div');
    message.className = 'send-error';
    message.setAttribute('role', 'alert');
    message.setAttribute('tabindex', '-1');
    message.textContent = banner ? banner.dataset.sendFailed : 'L’envoi n’a pas abouti.';
    form._sendError = message;
    var main = document.querySelector('main');
    if (main && main.contains(form)) {
        form.parentNode.insertBefore(message, form);
    } else if (main) {
        main.insertBefore(message, main.firstChild);
    }
    message.focus();
}

function hideSendError(form) {
    if (form._sendError) {
        form._sendError.remove();
        form._sendError = null;
    }
}

// Bouton « retour » du navigateur : la page peut revenir depuis le cache avec le bouton
// encore désactivé. On remet alors les formulaires dans leur état normal.
window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-submitting="true"]').forEach(resetForm);
});

// Rendre le message principal atteignable immédiatement au clavier et à la lecture vocale.
document.addEventListener('DOMContentLoaded', function () {
    var feedback = document.querySelector('main .form-error[role="alert"], main .flash');
    if (feedback) {
        feedback.setAttribute('tabindex', '-1');
        feedback.focus();
    }
});

// Recherche « en direct » avec délai de déclenchement (debounce).
// On attend 300 ms après la DERNIÈRE frappe avant d'interroger le serveur :
// taper « croquettes » envoie 1 requête au lieu de 10.
// La page est redemandée au serveur (le tri et le filtrage restent faits en SQL),
// puis seule la zone #results est remplacée et l'adresse est mise à jour.
// Sans JavaScript, le bouton « Rechercher » envoie le formulaire normalement.
(function () {
    var DELAY = 300;

    document.querySelectorAll('form[data-live-search]').forEach(function (form) {
        var results = document.getElementById('results');
        if (!results || !window.fetch || !window.URLSearchParams) {
            return;
        }
        var timer = null;
        var pending = null; // requête en cours, annulée si une nouvelle arrive
        var revision = 0;
        var feedback = document.createElement('p');
        feedback.className = 'search-feedback';
        feedback.setAttribute('role', 'status');
        feedback.setAttribute('aria-live', 'polite');
        feedback.hidden = true;
        form.insertAdjacentElement('afterend', feedback);

        function announce(message, isError) {
            feedback.textContent = message;
            feedback.hidden = false;
            feedback.classList.toggle('form-error', isError);
            feedback.setAttribute('role', isError ? 'alert' : 'status');
            feedback.setAttribute('aria-live', isError ? 'assertive' : 'polite');
        }

        function cancelPending() {
            clearTimeout(timer);
            revision++;
            if (pending) {
                pending.abort();
                pending = null;
            }
            results.removeAttribute('aria-busy');
            feedback.hidden = true;
        }

        function load() {
            cancelPending();
            var requestRevision = revision;
            var params = new URLSearchParams();
            new FormData(form).forEach(function (value, name) {
                if (value !== '') {
                    params.append(name, value);
                }
            });
            var query = params.toString();
            var url = form.getAttribute('action') + (query ? '?' + query : '');

            pending = new AbortController();
            results.setAttribute('aria-busy', 'true');
            announce('Recherche en cours…', false);

            fetch(url, { signal: pending.signal, credentials: 'same-origin' })
                .then(function (response) {
                    if (requestRevision !== revision) return null;
                    if (response.redirected) {
                        window.location.href = response.url;
                        return null;
                    }
                    if (!response.ok) throw new Error('Recherche indisponible');
                    return response.text();
                })
                .then(function (html) {
                    if (html === null || requestRevision !== revision) {
                        return; // une recherche plus récente ou un changement de page l'a remplacée
                    }
                    var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('results');
                    if (!fresh) {
                        window.location.href = url; // session expirée, erreur… : chargement normal
                        return;
                    }
                    results.innerHTML = fresh.innerHTML;
                    results.removeAttribute('aria-busy');
                    announce('Recherche terminée.', false);
                    history.replaceState(history.state, '', url);
                })
                .catch(function (error) {
                    if (error.name !== 'AbortError' && requestRevision === revision) {
                        results.removeAttribute('aria-busy');
                        announce('✖ La recherche n’a pas abouti. Vérifiez votre connexion puis cliquez sur Appliquer pour réessayer. Les résultats précédents sont conservés.', true);
                    }
                });
        }

        form.addEventListener('input', function (event) {
            if (event.target.type === 'search') {
                cancelPending();
                timer = setTimeout(load, DELAY);
            }
        });

        // Filtres (listes déroulantes, dates) : appliqués dès qu'on change la valeur.
        form.addEventListener('change', function (event) {
            if (event.target.tagName === 'SELECT' || event.target.type === 'date') {
                clearTimeout(timer);
                load();
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault(); // pas de rechargement complet de la page
            clearTimeout(timer);
            load();
        });

        // Une page de liste restaurée depuis l'historique peut contenir des champs
        // restaurés par le navigateur et des résultats AJAX d'un autre état.
        // Recharger son URL GET remet champs, résultats et contexte serveur d'accord.
        window.addEventListener('pagehide', cancelPending);
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                cancelPending();
                window.location.reload();
            }
        });
        window.addEventListener('popstate', function () {
            cancelPending();
            window.location.reload();
        });
    });
})();

// Formulaire réaffiché avec des erreurs : on place le focus sur le résumé des erreurs
// (liste de liens vers chaque champ à corriger).
document.addEventListener('DOMContentLoaded', function () {
    var summary = document.querySelector('.error-summary');
    if (summary) {
        summary.focus();
    }
});

// Perte de connexion : bandeau « hors ligne » tant que le navigateur n'a plus de réseau,
// puis « connexion rétablie » pendant quelques secondes. Les textes viennent de la page
// (attributs data-offline et data-online), donc dans la langue de l'utilisateur.
(function () {
    var banner = document.getElementById('network-status');
    if (!banner) {
        return;
    }
    var timer = null;

    function show(offline) {
        clearTimeout(timer);
        banner.textContent = offline ? banner.dataset.offline : banner.dataset.online;
        banner.classList.toggle('network-offline', offline);
        banner.hidden = false;
        if (!offline) {
            timer = setTimeout(function () { banner.hidden = true; }, 5000);
        }
    }

    window.addEventListener('offline', function () { show(true); });
    window.addEventListener('online', function () { show(false); });
    if (navigator.onLine === false) {
        show(true); // page ouverte (depuis le cache) alors que le réseau est déjà coupé
    }
})();
