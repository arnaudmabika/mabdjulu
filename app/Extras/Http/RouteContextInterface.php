<?php

declare(strict_types=1);

namespace App\Extras\Http;

/** Contrat minimal du contexte de routage exposé aux middlewares. */
interface RouteContextInterface
{
    public function classe(): string;

    public function methode(): string;

    public function param(int $index): ?string;
}
