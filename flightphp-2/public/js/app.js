// Retour visuel pendant l'envoi d'un formulaire + protection contre le double envoi.
// Au premier envoi : le bouton est désactivé et affiche son texte de chargement
// (attribut data-loading, ex. « Enregistrement… »). Un second clic est ignoré.

document.addEventListener('submit', function (event) {
    var form = event.target;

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
