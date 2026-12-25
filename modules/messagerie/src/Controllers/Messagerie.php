<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Controllers;

use App\Controllers\BaseControllers;
use MabDJULU\Modules\Messagerie\Models\Message;

/**
 * Contrôleur du module Messagerie.
 *
 * Pages et fragments en Bootstrap 5 + HTMX : les actions renvoient le
 * fragment de liste, jamais une page complète.
 */
class Messagerie extends BaseControllers
{
    /** @return list<string> */
    public function actions(): array
    {
        return ['index', 'liste', 'envoyer', 'supprimer'];
    }

    /** Page complète : formulaire et fil de messages. */
    public function index(): void
    {
        $titrePage = \App\AppConfigurations::NOM_APPLICATION . ' | ' . laLang('messagerie_titre');
        viewsAll('messagerie/index', [
            'app' => $this,
            'titre' => $titrePage,
            'messages' => (new Message())->tous(),
        ]);
    }

    /** Fragment HTMX : liste seule. */
    public function liste(): void
    {
        echo vue('messagerie/liste', [
            'app' => $this,
            'messages' => (new Message())->tous(),
        ]);
    }

    /** POST : ajoute un message puis renvoie le fragment de liste. */
    public function envoyer(): void
    {
        $contenu = trim((string) $this->input('contenu', ''));
        $auteur = trim((string) $this->input('auteur', ''));
        if ($auteur === '') {
            $auteur = trim((string) (getSess('name_user') ?? ''));
        }
        if ($contenu !== '' && $auteur !== '') {
            (new Message())->ajouter($auteur, $contenu);
        }
        $this->liste();
    }

    /** POST : supprime un message (id en segment ou en champ). */
    public function supprimer(): void
    {
        $id = (int) ($this->param(1) ?? $this->input('id', 0));
        if ($id > 0) {
            (new Message())->supprimer($id);
        }
        $this->liste();
    }
}
