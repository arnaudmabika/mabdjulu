<?php

declare(strict_types=1);

namespace App\Perso;

/**
 * Fin normale de la requête courante (redirection, page d'erreur, sortie).
 *
 * En mode worker FrankenPHP, elle est levée au lieu d'appeler exit() pour ne
 * pas terminer le processus worker ; le script public/worker.php l'intercepte.
 */
final class ArretRequete extends \RuntimeException
{
}
