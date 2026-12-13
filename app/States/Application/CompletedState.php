<?php

namespace App\States\Application;

class CompletedState extends ApplicationState
{
    public function name(): string
    {
        return 'selesai';
    }

    public function label(): string
    {
        return 'Selesai Magang';
    }

    public function allowedTransitions(): array
    {
        // Terminal State: Immutable
        return [];
    }
}
