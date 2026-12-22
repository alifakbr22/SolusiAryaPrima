<?php

namespace App\Policies;

class TestimonialPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'testimonials';
    }
}
