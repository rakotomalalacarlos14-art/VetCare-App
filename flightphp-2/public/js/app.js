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

    var button = form.querySelector('button[type="submit"]');
    if (button) {
        button.dataset.label = button.textContent;
        button.textContent = button.dataset.loading || 'Envoi en cours…';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
    }
});

// Bouton « retour » du navigateur : la page peut revenir depuis le cache avec le bouton
// encore désactivé. On remet alors les formulaires dans leur état normal.
window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
        form.dataset.submitting = 'false';
        var button = form.querySelector('button[type="submit"]');
        if (button && button.dataset.label) {
            button.textContent = button.dataset.label;
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    });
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

        function cancelPending() {
            clearTimeout(timer);
            revision++;
            if (pending) {
                pending.abort();
                pending = null;
            }
            results.removeAttribute('aria-busy');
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

            fetch(url, { signal: pending.signal, credentials: 'same-origin' })
                .then(function (response) { return response.text(); })
                .then(function (html) {
                    if (requestRevision !== revision) {
                        return; // une recherche plus récente ou un changement de page l'a remplacée
                    }
                    var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('results');
                    if (!fresh) {
                        window.location.href = url; // session expirée, erreur… : chargement normal
                        return;
                    }
                    results.innerHTML = fresh.innerHTML;
                    results.removeAttribute('aria-busy');
                    history.replaceState(history.state, '', url);
                })
                .catch(function (error) {
                    if (error.name !== 'AbortError' && requestRevision === revision) {
                        window.location.href = url;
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
