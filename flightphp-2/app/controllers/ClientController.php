<?php
// Reçoit les requêtes sur /clients, utilise ClientModel, puis affiche une vue.

declare(strict_types=1);

class ClientController
{
    private function model(): ClientModel
    {
        return new ClientModel(Flight::db());
    }

    private function formData(): array
    {
        $data = [];
        foreach (['first_name', 'last_name', 'email', 'phone', 'address'] as $field) {
            $value = $_POST[$field] ?? '';
            $data[$field] = is_string($value) ? trim($value) : '';
        }
        return $data;
    }

    private function checkCsrf(): bool
    {
        // csrf_check() (helpers.php) affiche une page 403 claire et arrête si le jeton est invalide.
        csrf_check();
        return true;
    }

    // ================= LECTURE (membre 1) =================

    /** GET /clients : liste paginée (?page=2). */
    public function index(): void
    {
        $perPage = 10;
        $model = $this->model();
        // Paramètres de l'adresse, vérifiés un par un (valeur inconnue = ignorée).
        $params = [
            'q'  => read_search(),
            'du' => read_date('du'),
            'au' => read_date('au'),
        ] + read_sort(array_keys(ClientModel::SORTS), 'nom');

        $total = $model->count($params);
        $pageCount = max(1, (int) ceil($total / $perPage));

        // ?page=… vient de l'adresse : on le force entre 1 et le nombre de pages.
        $page = (int) (Flight::request()->query['page'] ?? 1);
        $page = min(max($page, 1), $pageCount);

        // On retient cette adresse pour que « Retour à la liste » ramène au même endroit.
        remember_list('/clients', list_url('/clients', $params, ['page' => $page > 1 ? $page : null]));

        render('clients/list', [
            'title'     => 'Clients',
            'clients'   => $model->findPage($params, $page, $perPage),
            'params'    => $params,
            'total'     => $total,
            'page'      => $page,
            'pageCount' => $pageCount,
        ]);
    }

    /** GET /clients/@id : fiche détail avec les animaux. */
    public function show(string $id): void
    {
        $model = $this->model();
        $client = $model->findById((int) $id);

        // Client inexistant ou supprimé : page 404 (et on arrête là).
        if ($client === null) {
            Flight::notFound();
            return;
        }

        render('clients/show', [
            'title'   => $client['first_name'] . ' ' . $client['last_name'],
            'client'  => $client,
            'animals' => $model->findAnimals((int) $client['id']),
        ]);
    }

    // ================= ÉCRITURE (membre 2) =================

    /** GET /clients/nouveau : formulaire vide. */
    public function create(): void
    {
        $state = form_error_state('/clients/nouveau');
        render('clients/form', ['title' => 'Nouveau client', 'client' => $state['data'] ?? [], 'errors' => $state['errors'] ?? [], 'formToken' => new_form_token()]);
    }

    /** POST /clients : valide puis crée, ou redirige vers le formulaire d'erreur en GET. */
    public function store(): void
    {
        if (!$this->checkCsrf()) return;

        // Double envoi : ce formulaire a déjà créé un client → on y renvoie, sans en créer un 2e.
        $token = posted_form_token();
        $done = form_token_result($token);
        if ($done !== null && $done !== '') {
            flash('success', "Ce formulaire avait déjà été envoyé : le client n'a pas été créé une deuxième fois.");
            Flight::redirect($done, 303);
            return;
        }

        $data = $this->formData();
        $model = $this->model();
        $errors = $model->validate($data);
        if ($done === null) {
            $errors = ['_form' => FORM_EXPIRED] + $errors;
        }
        if ($errors !== []) {
            form_error_redirect('/clients/nouveau', $data, $errors);
            return;
        }
        $id = $model->create($data);
        use_form_token($token, '/clients/' . $id);
        forget_form_errors('/clients/nouveau');
        flash('success', 'Le client a été créé.');
        Flight::redirect('/clients/' . $id, 303);
    }

    /** GET /clients/@id/modifier : formulaire prérempli. */
    public function edit(string $id): void
    {
        $client = $this->model()->findById((int) $id);
        if ($client === null) {
            Flight::notFound();
            return;
        }
        $state = form_error_state('/clients/' . (int) $id . '/modifier');
        render('clients/form', ['title' => 'Modifier le client', 'client' => ($state['data'] ?? []) + $client, 'errors' => $state['errors'] ?? []]);
    }

    /** POST /clients/@id : valide puis modifie. */
    public function update(string $id): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $model = $this->model();
        $client = $model->findById((int) $id);
        if ($client === null) {
            Flight::notFound();
            return;
        }
        $data = $this->formData();
        $errors = $model->validate($data);
        if ($errors !== []) {
            form_error_redirect('/clients/' . (int) $id . '/modifier', $data, $errors);
            return;
        }
        $model->update((int) $id, $data);
        forget_form_errors('/clients/' . (int) $id . '/modifier');
        flash('success', 'Le client a été modifié.');
        Flight::redirect('/clients/' . (int) $id, 303);
    }

    /** GET /clients/@id/supprimer : page « Voulez-vous vraiment supprimer… ? ». */
    public function confirmDelete(string $id): void
    {
        $client = $this->model()->findById((int) $id);
        if ($client === null) {
            Flight::notFound();
            return;
        }
        render('clients/delete', ['title' => 'Supprimer le client', 'client' => $client]);
    }

    /** POST /clients/@id/supprimer : suppression logique puis retour à la liste. */
    public function delete(string $id): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $model = $this->model();
        if ($model->findById((int) $id) === null) {
            Flight::notFound();
            return;
        }
        $model->softDelete((int) $id);
        flash('success', 'Le client a été supprimé.');
        Flight::redirect(back_to_list('/clients'), 303);
    }
}
