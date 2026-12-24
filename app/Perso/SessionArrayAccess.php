<?php

declare(strict_types=1);

namespace App\Perso;

/**
 * Accesseur de session encapsulant $_SESSION avec ArrayAccess.
 *
 * Cette classe remplace les accès directs à $_SESSION dans le code métier.
 * Elle offre une interface array-compatible (ArrayAccess) tout en centralisant
 * les opérations sur la session. Elle est utilisable comme un tableau classique :
 *
 * @example
 *   $session = new SessionArrayAccess();
 *   $session['nom'] = 'Dupont';           // Écriture
 *   $nom = $session['nom'];               // Lecture
 *   unset($session['nom']);               // Suppression
 *   isset($session['nom']);               // Vérification
 *   $tous = $session->toArray();          // Copie complète
 *   $session->patch(['a' => 1, 'b' => 2]); // Écriture multiple
 *   $session->pull('clé', 'défaut');      // Lecture + suppression atomique
 *   $session->only(['clé1', 'clé2']);     // Extraire un sous-ensemble
 *   $session->except(['clé3']);           // Tout sauf certaines clés
 *
 * L'objectif est de permettre une migration progressive du code legacy
 * (qui utilise $_SESSION directement) vers un accès encapsulé, sans casser
 * les API existantes.
 */
/**
 * @implements \ArrayAccess<string, mixed>
 */
class SessionArrayAccess implements \ArrayAccess
{

    // ── ArrayAccess ─────────────────────────────────────────────────

    public function offsetExists(mixed $offset): bool
    {
        return isset($_SESSION[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $_SESSION[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $_SESSION[$offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($_SESSION[$offset]);
    }

    // ── Lecture avancée ─────────────────────────────────────────────

    /**
     * Retourne une copie snapshot du tableau de session.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $_SESSION;
    }

    /**
     * Synchronise le cache interne depuis $_SESSION.
     */
    public function synchroniser(): void
    {
        // Lecture directe de $_SESSION : aucun cache interne à synchroniser.
    }

    /**
     * Retourne la valeur d'une clé et la supprime (lecture atomique).
     *
     * @param string     $clé     Clé à lire et supprimer.
     * @param mixed      $défaut  Valeur par défaut si la clé n'existe pas.
     * @return mixed Valeur lue ou valeur par défaut.
     */
    public function pull(string $clé, mixed $défaut = null): mixed
    {
        if (!isset($_SESSION[$clé])) {
            return $défaut;
        }
        $valeur = $_SESSION[$clé];
        unset($_SESSION[$clé]);
        return $valeur;
    }

    /**
     * Retourne uniquement les clés spécifiées.
     *
     * @param list<string> $clés Clés à extraire.
     * @return array<string, mixed> Sous-ensemble des données de session.
     */
    public function only(array $clés): array
    {
        $resultat = [];
        foreach ($clés as $clé) {
            if (isset($_SESSION[$clé])) {
                $resultat[$clé] = $_SESSION[$clé];
            }
        }
        return $resultat;
    }

    /**
     * Retourne toutes les données SAUF les clés spécifiées.
     *
     * @param list<string> $clés Clés à exclure.
     * @return array<string, mixed> Données de session sans les clés exclues.
     */
    public function except(array $clés): array
    {
        $resultat = [];
        foreach ($_SESSION as $clé => $valeur) {
            if (!in_array($clé, $clés, true)) {
                $resultat[$clé] = $valeur;
            }
        }
        return $resultat;
    }

    /**
     * Écrit plusieurs valeurs en une seule opération.
     *
     * @param array<string, mixed> $tableau Paires clé/valeur à écrire.
     */
    public function patch(array $tableau): void
    {
        foreach ($tableau as $clé => $valeur) {
            $_SESSION[$clé] = $valeur;
        }
    }

    // ── Utilitaires ─────────────────────────────────────────────────

    /**
     * Vérifie si la session a des données (au-delà des clés internes du framework).
     */
    public function estVide(): bool
    {
        return empty($_SESSION);
    }

    /**
     * Retourne le nombre de clés dans la session.
     */
    public function count(): int
    {
        return count($_SESSION);
    }

    /**
     * Fournit un accès sécurisé au tableau $_SESSION via une closure.
     * Utile pour le code legacy qui nécessite une manipulation directe.
     *
     * @template T
     * @param callable(array<string, mixed>): T $callable
     * @return T
     */
    public function enregistrer(callable $callable): mixed
    {
        return $callable($_SESSION);
    }

    /**
     * Équivalent du magic isset() de PHP8 pour les clés imbriquées.
     * Retourne la valeur ou null si la clé n'existe pas.
     */
    public function __get(string $clé): mixed
    {
        return $_SESSION[$clé] ?? null;
    }

    public function __set(string $clé, mixed $valeur): void
    {
        $_SESSION[$clé] = $valeur;
    }

    public function __isset(string $clé): bool
    {
        return isset($_SESSION[$clé]);
    }

    public function __unset(string $clé): void
    {
        unset($_SESSION[$clé]);
    }
}
