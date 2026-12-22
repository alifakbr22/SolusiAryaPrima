<?php

namespace App\Policies;

class SliderPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'sliders';
    }
}
