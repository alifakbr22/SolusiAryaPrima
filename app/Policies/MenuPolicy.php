<?php

namespace App\Policies;

class MenuPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'menus';
    }
}
