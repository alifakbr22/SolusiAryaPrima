<?php

namespace App\Policies;

class ServicePolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'services';
    }
}
