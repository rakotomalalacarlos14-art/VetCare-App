<?php

declare(strict_types=1);

class OrderController
{
    private function model(): OrderModel { return new OrderModel(Flight::db()); }

    public function index(): void
    {
        $model = $this->model();
        // Filtres de l'adresse, vérifiés un par un (valeur inconnue = ignorée).
        $params = [
            'retard' => AlertModel::readCutoff(Flight::request()->query['retard'] ?? ''),
            'statut' => read_choice('statut', array_keys(OrderModel::statusFilters())),
            'du' => read_date('du'),
            'au' => read_date('au'),
        ] + read_sort(array_keys(OrderModel::SORTS), 'date', 'desc');
        $total = $model->count($params);
        $pageCount = max(1, (int) ceil($total / 10));
        $requested = filter_var(Flight::request()->query['page'] ?? '1', FILTER_VALIDATE_INT);
        $page = min(max($requested ?: 1, 1), $pageCount);
        remember_list('/commandes', list_url('/commandes', $params, ['page' => $page > 1 ? $page : null]));
        render('orders/list', [
            'title' => 'Commandes', 'orders' => $model->findPage($page, 10, $params), 'params' => $params,
            // Le montant global est un chiffre d'affaires : même droit que le tableau de bord.
            'totalAmount' => can('gestionnaire') ? $model->totalAmount($params) : null,
            'total' => $total, 'page' => $page, 'pageCount' => $pageCount,
        ]);
    }

    public function show(string $id): void
    {
        $order = $this->order($id);
        render('orders/show', [
            'title' => 'Commande n°' . $order['id'], 'order' => $order,
            'lines' => $this->model()->lines((int) $id),
            'history' => $this->model()->statusHistory((int) $id),
        ]);
    }

    private function order(string $id, bool $edit = false): array
    {
        $order = $this->model()->findById((int) $id);
        if ($order === null) Flight::notFound();
        if ($edit && !OrderModel::canManage($order, current_user())) {
            $this->fail(403, 'Vous ne pouvez modifier que vos propres commandes.');
        }
        if ($edit && $order['status'] !== 'draft') $this->fail(409, 'Seul un brouillon peut être modifié.');
        return $order;
    }

    private function fail(int $status, string $message): void
    {
        Flight::halt($status, page('orders/error', ['title' => 'Action impossible', 'message' => $message]));
    }

    /** Normalise aussi les requêtes mal formées avant de réafficher les champs. */
    private function input(): array
    {
        $rows = $_POST['lines'] ?? [];
        $lines = [];
        if (is_array($rows)) {
            foreach (array_slice(array_values($rows), 0, 101) as $row) {
                $line = [];
                foreach (['product_id', 'quantity'] as $key) $line[$key] = is_array($row) && is_string($row[$key] ?? null) ? trim($row[$key]) : '';
                $lines[] = $line;
            }
        }
        return ['client_id' => is_string($_POST['client_id'] ?? null) ? trim($_POST['client_id']) : '', 'lines' => $lines];
    }

    private function form(array $order, array $errors = []): void
    {
        $clients = $this->model()->clients();
        $products = $this->model()->products();
        // Inclure les références archivées d'un brouillon pour préserver son historique.
        if (isset($order['id'])) {
            $original = $this->model()->findById((int) $order['id']);
            if (!in_array((int) $original['client_id'], array_column($clients, 'id'))) {
                $clients[] = ['id' => $original['client_id'], 'first_name' => $original['first_name'], 'last_name' => $original['last_name'] . ' (archivé)'];
            }
            foreach ($this->model()->lines((int) $order['id']) as $line) {
                if (!in_array((int) $line['product_id'], array_column($products, 'id'))) {
                    $products[] = ['id' => $line['product_id'], 'name' => $line['product_name'] . ' (archivé)', 'price' => $line['unit_price']];
                }
            }
        }
        render('orders/form', ['title' => isset($order['id']) ? 'Modifier la commande' : 'Nouvelle commande', 'order' => $order, 'errors' => $errors, 'clients' => $clients, 'products' => $products,
            // Création : jeton à usage unique contre le double envoi (même mécanisme que clients et produits).
            'formToken' => isset($order['id']) ? '' : new_form_token()]);
    }

    public function create(): void
    {
        $state = form_error_state('/commandes/nouveau');
        $this->form($state['data'] ?? ['client_id' => '', 'lines' => [['product_id' => '', 'quantity' => '1']]], $state['errors'] ?? []);
    }

    public function edit(string $id): void
    {
        $order = $this->order($id, true);
        $order['lines'] = $this->model()->lines((int) $id);
        $state = form_error_state('/commandes/' . (int) $id . '/modifier');
        $this->form(($state['data'] ?? []) + $order, $state['errors'] ?? []);
    }

    public function store(): void { $this->save(null); }
    public function update(string $id): void { $this->order($id, true); $this->save((int) $id); }

    public function status(string $id): void
    {
        csrf_check();
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        if ($status === 'cancelled' && can('gestionnaire') && ($_POST['confirm_cancel'] ?? '') !== '1') {
            $this->fail(422, 'Veuillez confirmer l’annulation en cochant la case prévue.');
            return;
        }
        try {
            $this->model()->changeStatus((int) $id, $status, current_user());
        } catch (RuntimeException $e) {
            if (!in_array($e->getCode(), [403, 404, 409], true)) throw $e;
            $this->fail($e->getCode(), $e->getMessage());
            return;
        }
        flash('success', 'La commande est maintenant « ' . OrderModel::STATUSES[$status] . ' ».');
        Flight::redirect('/commandes/' . (int) $id, 303);
    }

    private function save(?int $id): void
    {
        csrf_check();
        $input = $this->input();

        // Création déjà reçue (double clic, ou nouvel essai après une réponse perdue sur le réseau) :
        // on renvoie vers la commande créée la première fois, sans en créer une deuxième.
        $token = posted_form_token();
        if ($id === null) {
            $done = form_token_result($token);
            if ($done !== null && $done !== '') {
                flash('success', "Ce formulaire avait déjà été envoyé : la commande n'a pas été créée une deuxième fois.");
                Flight::redirect($done, 303);
                return;
            }
            if ($done === null) {
                form_error_redirect('/commandes/nouveau', $input, ['_form' => FORM_EXPIRED]);
                return;
            }
        }

        try {
            $savedId = $this->model()->save($id, $input, current_user());
        } catch (OrderValidationException $e) {
            form_error_redirect($id === null ? '/commandes/nouveau' : '/commandes/' . $id . '/modifier', $input, $e->errors);
            return;
        } catch (RuntimeException $e) {
            if (!in_array($e->getCode(), [403, 404, 409], true)) throw $e;
            $this->fail($e->getCode(), $e->getMessage());
            return;
        }
        if ($id === null) {
            use_form_token($token, '/commandes/' . $savedId);
        }
        flash('success', 'La commande a été enregistrée.');
        forget_form_errors($id === null ? '/commandes/nouveau' : '/commandes/' . $id . '/modifier');
        Flight::redirect('/commandes/' . $savedId, 303);
    }
}
