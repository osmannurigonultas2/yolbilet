<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Router;
use App\Core\View;
use App\Service\CatalogService;

final class HomeController
{
    public function __construct(private View $view, private CatalogService $catalog)
    {
    }
    public function register(Router $router): void
    {
        $router->add('GET', '/', fn () => $this->view->render('home', ['cities' => $this->catalog->cities()]));
    }
}
