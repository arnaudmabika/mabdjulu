<?php

declare(strict_types=1);

namespace App\Extras\Services;

/**
 * Résultat typé d'une validation de formulaire.
 *
 * Remplace le retour polymorphe « valeur ou message d'erreur » pour le
 * nouveau code : l'appelant lit toujours les valeurs et les erreurs.
 */
final class ValidationResult
{
    /**
     * @param array<string, mixed>  $valeurs
     * @param array<string, string> $erreurs Clé = nom du champ, valeur = message.
     */
    public function __construct(
        private array $valeurs = [],
        private array $erreurs = []
    ) {}

    public function estValide(): bool
    {
        return $this->erreurs === [];
    }

    /** @return array<string, mixed> */
    public function valeurs(): array
    {
        return $this->valeurs;
    }

    public function valeur(string $champ, mixed $defaut = null): mixed
    {
        return $this->valeurs[$champ] ?? $defaut;
    }

    /** @return array<string, string> */
    public function erreurs(): array
    {
        return $this->erreurs;
    }

    public function premiereErreur(): ?string
    {
        return $this->erreurs === [] ? null : (string) reset($this->erreurs);
    }
}
