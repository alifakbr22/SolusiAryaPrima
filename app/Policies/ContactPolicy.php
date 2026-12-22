<?php

namespace App\Policies;

class ContactPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'messages';
    }
}
