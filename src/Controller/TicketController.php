<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Service\TicketService;
use DomainException;

final class TicketController
{
    public function __construct(private View $view, private TicketService $tickets)
    {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/tickets/lookup', fn () => $this->view->render('tickets/lookup', ['title' => 'Bilet sorgula', 'ticket' => null, 'error' => null, 'old' => []]));
        $router->add('GET', '/tickets/mine', fn () => $this->myTickets());
        $router->add('POST', '/tickets/mine/cancel', fn () => $this->cancelMyTicket());
        $router->add('POST', '/tickets/lookup', fn () => $this->lookup());
        $router->add('POST', '/tickets/cancel', fn () => $this->cancel());
    }

    private function myTickets(): void
    {
        $user = Session::user();
        if (!$user) {
            header('Location: ' . app_url('/login'), true, 303);

            return;
        }
        $this->view->render('tickets/mine', [
            'title' => 'Biletlerim',
            'tickets' => $this->tickets->myTickets((int)$user['id']),
        ]);
    }

    private function cancelMyTicket(): void
    {
        $user = Session::user();
        if (!$user) {
            header('Location: ' . app_url('/login'), true, 303);

            return;
        }
        try {
            $result = $this->tickets->cancelMyTicket((int)($_POST['ticket_id'] ?? 0), (int)$user['id']);
            Session::flash('notice', 'Bilet iptal edildi. Hesaplanan iade: ' . money((int)$result['refund_kurus']));
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        header('Location: ' . app_url('/tickets/mine'), true, 303);
    }

    private function lookup(): void
    {
        $pnr = strtoupper(trim((string)($_POST['pnr'] ?? '')));
        $identity = (string)preg_replace('/\D/', '', (string)($_POST['identity_number'] ?? ''));
        try {
            $ticket = $this->tickets->lookup($pnr, $identity);
            $this->view->render('tickets/lookup', [
                'title' => 'Bilet ayrıntısı',
                'ticket' => $ticket,
                'error' => null,
                'old' => ['pnr' => $pnr],
            ]);
        } catch (DomainException $e) {
            http_response_code(422);
            $this->view->render('tickets/lookup', [
                'title' => 'Bilet sorgula',
                'ticket' => null,
                'error' => $e->getMessage(),
                'old' => ['pnr' => $pnr],
            ]);
        }
    }

    private function cancel(): void
    {
        $pnr = strtoupper(trim((string)($_POST['pnr'] ?? '')));
        $identity = (string)preg_replace('/\D/', '', (string)($_POST['identity_number'] ?? ''));
        $result = $this->tickets->cancel($pnr, $identity);
        $this->view->render('tickets/cancelled', ['title' => 'Bilet iptal edildi'] + $result);
    }
}
