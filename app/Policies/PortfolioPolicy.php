<?php

namespace App\Policies;

class PortfolioPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'portfolios';
    }
}
