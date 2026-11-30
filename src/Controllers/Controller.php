<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Support\Database;
use App\Support\DomainException;
use App\Support\Request;
use App\Support\Session;

abstract class Controller
{
    protected Database $db;
    /** @var array<string,mixed>|null The signed-in user. */
    protected ?array $user;

    public function __construct(Database $db, ?array $user)
    {
        $this->db = $db;
        $this->user = $user;
    }

    protected function userId(): int
    {
        return (int) $this->user['id'];
    }

    /** @return never */
    protected function redirect(string $path, array $query = []): void
    {
        header('Location: ' . url($path, $query), true, 303);
        exit;
    }

    /**
     * Runs a form action and redirects with a success or error message
     * (Post/Redirect/Get, so refreshing never resends the form).
     *
     * @return never
     */
    protected function act(callable $action, string $back, array $query = []): void
    {
        try {
            $message = $action();
            if (is_string($message)) {
                Session::flash('success', $message);
            }
        } catch (DomainException $error) {
            Session::flash('error', $error->getMessage());
        }
        $this->redirect($back, $query);
    }

    protected function audit(string $action, string $details): void
    {
        (new \App\Services\AuditLog($this->db))->record($this->userId(), $action, $details, Request::ip());
    }

    /** @return never */
    protected function notFound(): void
    {
        http_response_code(404);
        \App\Support\View::render('errors/message', [
            'title' => 'Page not found',
            'message' => 'That page or record does not exist.',
        ]);
        exit;
    }

    /** @return array{page:int,pages:int,offset:int,per:int,total:int} */
    protected function paginate(int $total, int $per = 25): array
    {
        $pages = max(1, (int) ceil($total / $per));
        $page = min($pages, max(1, Request::queryInt('page', 1)));
        return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
    }
}
