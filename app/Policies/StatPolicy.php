<?php

namespace App\Policies;

class StatPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'stats';
    }
}
