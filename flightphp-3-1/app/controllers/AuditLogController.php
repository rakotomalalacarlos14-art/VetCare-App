<?php

declare(strict_types=1);

class AuditLogController
{
    public function index(): void
    {
        $model = new AuditLogModel(Flight::db());
        $error = null;
        try {
            $filters = AuditLogModel::filters([
                'action' => Flight::request()->query['action'] ?? '',
                'user' => Flight::request()->query['user'] ?? '',
                'date' => Flight::request()->query['date'] ?? '',
            ]);
        } catch (RuntimeException $e) {
            Flight::response()->status(422);
            $error = $e->getMessage();
            $filters = ['action' => '', 'user' => '', 'date' => ''];
        }
        $total = $error === null ? $model->count($filters) : 0;
        $pageCount = max(1, (int) ceil($total / 20));
        $requested = filter_var(Flight::request()->query['page'] ?? '1', FILTER_VALIDATE_INT);
        $page = min(max($requested ?: 1, 1), $pageCount);
        render('audit/index', [
            'title' => 'Journal des actions', 'filters' => $filters, 'error' => $error,
            'items' => $error === null ? $model->page($filters, $page) : [],
            'total' => $total, 'page' => $page, 'pageCount' => $pageCount,
        ]);
    }
}
