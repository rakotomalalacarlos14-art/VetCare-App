'use strict';

const orderForm = document.querySelector('[data-order-form]');
if (orderForm) {
    const container = orderForm.querySelector('[data-order-lines]');
    const feedback = orderForm.querySelector('[data-order-feedback]');
    let nextIndex = container.querySelectorAll('[data-order-line]').length;

    orderForm.querySelector('[data-add-order-line]').addEventListener('click', () => {
        if (container.querySelectorAll('[data-order-line]').length >= 100) {
            feedback.textContent = 'Une commande peut contenir au maximum 100 lignes.';
            return;
        }
        const template = document.getElementById('order-line-template');
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex++)));
        container.lastElementChild.querySelector('select').focus();
        feedback.textContent = 'Ligne ajoutée.';
    });

    container.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-order-line]');
        if (!button) return;
        if (container.querySelectorAll('[data-order-line]').length === 1) {
            feedback.textContent = 'La commande doit contenir au moins une ligne.';
            return;
        }
        button.closest('[data-order-line]').remove();
        // Renuméroter pour que les erreurs du serveur correspondent aux champs affichés.
        container.querySelectorAll('[data-order-line]').forEach((row, index) => {
            row.querySelectorAll('[name], [id], [for], [aria-describedby]').forEach(element => {
                for (const attr of ['name', 'id', 'for', 'aria-describedby']) {
                    if (element.hasAttribute(attr)) {
                        element.setAttribute(attr, element.getAttribute(attr)
                            .replace(/lines\[\d+\]/g, 'lines[' + index + ']')
                            .replace(/(product-|quantity-|product_|quantity_)\d+/g, '$1' + index));
                    }
                }
            });
        });
        nextIndex = container.querySelectorAll('[data-order-line]').length;
        orderForm.querySelector('[data-add-order-line]').focus();
        feedback.textContent = 'Ligne retirée. Enregistrez pour confirmer la modification.';
    });
}
