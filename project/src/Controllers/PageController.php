<?php

declare(strict_types=1);

namespace App\Controllers;

use App\View;

class PageController
{
    public function __construct(private View $view) {}

    // GET /team
    public function team(): void
    {
        $this->view->show('team', [
            'title'      => 'Study Group Finder - Team Page',
            'teamNumber' => '9',
            'section'    => '104 (CRN: 15556)',
        ]);
    }
}