<?php

declare(strict_types=1);

class DeletionController
{
    private function model(): DeletionModel { return new DeletionModel(Flight::db()); }

    private function fail(RuntimeException $error): void
    {
        if (!in_array($error->getCode(), [403, 404, 409, 422], true)) throw $error;
        Flight::halt($error->getCode(), page('deletions/error', [
            'title' => 'Suppression impossible', 'message' => $error->getMessage(),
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
}
