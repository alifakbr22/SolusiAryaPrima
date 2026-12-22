<?php

namespace App\Policies;

class BranchPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'branches';
    }
}
