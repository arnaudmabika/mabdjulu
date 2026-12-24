<?php

declare(strict_types=1);

namespace App\Extras\Services;

/** Contrat du traducteur de l'interface. */
interface TranslatorInterface
{
    public function laLang(string $cle, ?string $defaut = null, mixed ...$parametres): string;
}
