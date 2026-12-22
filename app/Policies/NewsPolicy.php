<?php

namespace App\Policies;

class NewsPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'news';
    }
}
