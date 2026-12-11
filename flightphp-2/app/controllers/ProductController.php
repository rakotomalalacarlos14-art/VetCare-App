<?php
// Reçoit les requêtes sur /produits, utilise ProductModel, puis affiche une vue.
// Les droits (lecture : utilisateur, écriture : gestionnaire) sont vérifiés dans public/index.php.

declare(strict_types=1);

class ProductController
{
    private function model(): ProductModel
    {
        return new ProductModel(Flight::db());
    }

    /** Champs du formulaire, nettoyés (seules les chaînes sont acceptées). */
    private function formInput(): array
    {
        $input = [];
        foreach (['name', 'category_id', 'kind', 'price', 'stock'] as $field) {
            $value = $_POST[$field] ?? '';
            $input[$field] = is_string($value) ? trim($value) : '';
        }
        return $input;
    }

    /** Affiche le formulaire (création ou modification). */
    private function renderForm(string $title, array $product, array $errors, string $formToken = ''): void
    {
        render('products/form', [
            'title'      => $title,
            'product'    => $product,
            'errors'     => $errors,
            'categories' => $this->model()->categories(),
            'formToken'  => $formToken,
        ]);
    }

    // ================= LECTURE (utilisateur et plus) =================

    /** GET /produits : liste paginée avec la catégorie. */
    public function index(): void
    {
        $perPage = 10;
        $model = $this->model();
        // Paramètres de l'adresse, vérifiés un par un (valeur inconnue = ignorée).
        $categories = $model->categories();
        $params = [
            'q'         => read_search(),
            'categorie' => read_choice('categorie', array_map('strval', array_keys($categories))),
            'type'      => read_choice('type', array_keys(ProductModel::KINDS)),
            'stock'     => read_choice('stock', array_keys(ProductModel::STOCK_FILTERS)),
        ] + read_sort(array_keys(ProductModel::SORTS), 'nom');

        $total = $model->count($params);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $page = (int) (Flight::request()->query['page'] ?? 1);
        $page = min(max($page, 1), $pageCount);

        // On retient cette adresse pour que « Retour à la liste » ramène au même endroit.
        remember_list('/produits', list_url('/produits', $params, ['page' => $page > 1 ? $page : null]));

        render('products/list', [
            'title'     => 'Produits et prestations',
            'products'  => $model->findPage($params, $page, $perPage),
            'params'     => $params,
            'categories' => $categories,
            'total'     => $total,
            'page'      => $page,
            'pageCount' => $pageCount,
        ]);
    }

    /** GET /produits/@id : fiche détail. */
    public function show(string $id): void
    {
        $product = $this->model()->findById((int) $id);
        if ($product === null) {
            Flight::notFound();
            return;
        }

        render('products/show', ['title' => $product['name'], 'product' => $product]);
    }

    // ================= ÉCRITURE (gestionnaire et plus) =================

    /** GET /produits/nouveau : formulaire vide. */
    public function create(): void
    {
        $state = form_error_state('/produits/nouveau');
        $this->renderForm('Nouveau produit', $state['data'] ?? ['kind' => 'produit'], $state['errors'] ?? [], new_form_token());
    }

    /** POST /produits : valide puis crée, ou redirige vers le formulaire d'erreur en GET. */
    public function store(): void
    {
        csrf_check();

        // Double envoi : ce formulaire a déjà créé un produit → on y renvoie (voir helpers.php).
        $token = posted_form_token();
        $done = form_token_result($token);
        if ($done !== null && $done !== '') {
            flash('success', "Ce formulaire avait déjà été envoyé : le produit n'a pas été créé une deuxième fois.");
            Flight::redirect($done, 303);
            return;
        }

        $input = $this->formInput();
        [$data, $errors] = $this->model()->validate($input);
        if ($done === null) {
            $errors = ['_form' => FORM_EXPIRED] + $errors;
        }

        if ($errors !== []) {
            form_error_redirect('/produits/nouveau', $input, $errors);
            return;
        }

        $id = $this->model()->create($data);
        use_form_token($token, '/produits/' . $id);
        forget_form_errors('/produits/nouveau');
        flash('success', 'Le produit a été créé.');
        Flight::redirect('/produits/' . $id, 303);
    }

    /** GET /produits/@id/modifier : formulaire prérempli. */
    public function edit(string $id): void
    {
        $product = $this->model()->findById((int) $id);
        if ($product === null) {
            Flight::notFound();
            return;
        }

        $state = form_error_state('/produits/' . (int) $id . '/modifier');
        $this->renderForm('Modifier le produit', ($state['data'] ?? []) + $product, $state['errors'] ?? []);
    }

    /** POST /produits/@id : valide puis modifie. */
    public function update(string $id): void
    {
        csrf_check();
        $model = $this->model();
        $product = $model->findById((int) $id);
        if ($product === null) {
            Flight::notFound();
            return;
        }

        $input = $this->formInput();
        [$data, $errors] = $model->validate($input);

        if ($errors !== []) {
            form_error_redirect('/produits/' . (int) $id . '/modifier', $input, $errors);
            return;
        }

        $model->update((int) $id, $data);
        forget_form_errors('/produits/' . (int) $id . '/modifier');
        flash('success', 'Le produit a été modifié.');
        Flight::redirect('/produits/' . (int) $id, 303);
    }
}
