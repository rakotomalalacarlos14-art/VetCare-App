<?php

declare(strict_types=1);

class DeletionController
{
    private function model(): DeletionModel { return new DeletionModel(Flight::db()); }

    public function trash(): void
    {
        $total = $this->model()->countDeleted();
        $pageCount = max(1, (int) ceil($total / 10));
        $requested = filter_var(Flight::request()->query['page'] ?? '1', FILTER_VALIDATE_INT);
        $page = min(max($requested ?: 1, 1), $pageCount);
        remember_list('/corbeille', list_url('/corbeille', [], ['page' => $page > 1 ? $page : null]));
        render('deletions/trash', [
            'title' => 'Corbeille', 'items' => $this->model()->deletedPage($page, 10),
            'total' => $total, 'page' => $page, 'pageCount' => $pageCount,
        ]);
    }

    private function fail(RuntimeException $error): void
    {
        if (!in_array($error->getCode(), [403, 404, 409, 422], true)) throw $error;
        Flight::halt($error->getCode(), page('deletions/error', [
            'title' => 'Action impossible', 'message' => $error->getMessage(),
        ]));
    }

    private function find(string $type, string $id): array
    {
        try {
            $item = $this->model()->find($type, (int) $id);
        } catch (RuntimeException $e) {
            $this->fail($e);
            return [];
        }
        if ($item === null) Flight::notFound();
        return $item;
    }

    public function confirmArchive(string $type, string $id): void
    {
        $item = $this->find($type, $id);
        render('deletions/confirm', [
            'title' => 'Supprimer : ' . $item['name'], 'type' => $type, 'item' => $item,
        ]);
    }

    public function archive(string $type, string $id): void
    {
        csrf_check();
        try {
            $this->model()->archive($type, (int) $id, current_user());
        } catch (RuntimeException $e) {
            $this->fail($e);
            return;
        }
        flash('success', 'L’élément a été supprimé de la liste. Ses données sont conservées.');
        Flight::redirect(back_to_list('/' . $type), 303);
    }

    public function confirmRestore(string $type, string $id): void
    {
        try {
            $item = $this->model()->findDeleted($type, (int) $id);
            if ($item === null) {
                Flight::notFound();
                return;
            }
        } catch (RuntimeException $e) {
            $this->fail($e);
            return;
        }
        render('deletions/restore', [
            'title' => 'Restaurer : ' . $item['name'], 'type' => $type, 'item' => $item,
        ]);
    }

    public function restore(string $type, string $id): void
    {
        csrf_check();
        try {
            $this->model()->restore($type, (int) $id, current_user());
        } catch (RuntimeException $e) {
            $this->fail($e);
            return;
        }
        flash('success', 'L’élément a été restauré. Les autres éléments liés restent dans leur état actuel.');
        Flight::redirect(back_to_list('/corbeille'), 303);
    }

    public function confirmPurge(string $type, string $id): void
    {
        try {
            $item = $this->model()->findDeleted($type, (int) $id);
            if ($item === null) {
                Flight::notFound();
                return;
            }
            $blockedReason = $this->model()->blockedReason($type, (int) $id);
        } catch (RuntimeException $e) {
            $this->fail($e);
            return;
        }
        render('deletions/purge', [
            'title' => 'Supprimer définitivement : ' . $item['name'],
            'type' => $type, 'item' => $item, 'blockedReason' => $blockedReason,
        ]);
    }

    public function purge(string $type, string $id): void
    {
        csrf_check();
        if (($_POST['confirm'] ?? '') !== '1') {
            $this->fail(new RuntimeException('Cochez la confirmation avant de supprimer définitivement cet élément.', 422));
            return;
        }
        try {
            $this->model()->purge($type, (int) $id, current_user());
        } catch (RuntimeException $e) {
            $this->fail($e);
            return;
        }
        flash('success', 'L’élément a été supprimé définitivement.');
        Flight::redirect(back_to_list('/corbeille'), 303);
    }
}
