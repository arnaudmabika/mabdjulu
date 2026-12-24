<?php

declare(strict_types=1);

namespace Tests;

use App\Controllers\BaseControllers;
use PHPUnit\Framework\TestCase;

/**
 * Tests de la persistance de l'état des listes : BaseControllers::etatListe()
 * fusionne les entrées de la requête (input, GET + POST) avec l'état mémorisé
 * en session — un chargement sans paramètre (menu, nouvel onglet, reconnexion)
 * restaure le dernier état (section 33 — persistance de l'état des listes).
 */
final class EtatListeTest extends TestCase
{
    protected function setUp(): void
    {
        // Environnement serveur minimal pour RouteurPerso (parseRequest).
        $_SERVER['REQUEST_URI'] = '/etat-test';
        $_SERVER['HTTP_HOST'] = 'localhost';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET = [];
        $_POST = [];
        // On ne détruit PAS la session (le jeton CSRF du singleton serait
        // perdu pour les autres tests) : on efface seulement la clé d'état.
        session()->delete('etat_liste_employes');
    }

    /** Contrôleur minimal qui expose etatListe() avec les champs « employes ». */
    private function controleur(): BaseControllers
    {
        return new class extends BaseControllers {
            public function etat(): array
            {
                return $this->etatListe('employes', [
                    'q' => '', 'departement' => 0, 'statut' => 0, 'page' => 1,
                    'tri' => 'nom', 'sens' => 'asc', 'tri2' => '', 'sens2' => 'asc',
                ], [
                    'q' => 'q', 'departement_id' => 'departement', 'statut' => 'statut', 'page' => 'page',
                    'tri' => 'tri', 'sens' => 'sens', 'tri2' => 'tri2', 'sens2' => 'sens2',
                ]);
            }
        };
    }

    public function testDefautsSansParametreDeListe(): void
    {
        $etat = $this->controleur()->etat();

        $this->assertSame('', $etat['q']);
        $this->assertSame(0, $etat['departement']);
        $this->assertSame(0, $etat['statut']);
        $this->assertSame(1, $etat['page']);
        $this->assertSame('nom', $etat['tri']);
        $this->assertSame('asc', $etat['sens']);
    }

    public function testRestaureLeDernierEtatSurChargementNu(): void
    {
        // Un chargement avec paramètres mémorise l'état.
        $_GET = ['q' => 'mabika', 'departement_id' => '2', 'statut' => '1', 'tri' => 'salaire', 'sens' => 'desc'];
        $etat = $this->controleur()->etat();
        $this->assertSame('mabika', $etat['q']);
        $this->assertSame(2, (int) $etat['departement']); // les contrôleurs castent
        $this->assertSame('salaire', $etat['tri']);
        $this->assertSame('desc', $etat['sens']);

        // Chargement nu (menu, reconnexion) : le dernier état est restauré.
        $_GET = [];
        $etat2 = $this->controleur()->etat();
        $this->assertSame('mabika', $etat2['q']);
        $this->assertSame(2, (int) $etat2['departement']);
        $this->assertSame('salaire', $etat2['tri']);
        $this->assertSame('desc', $etat2['sens']);
    }

    public function testLesParametresDeRequetePrimentSurLEtatMemorise(): void
    {
        $_GET = ['q' => 'ancien'];
        $this->controleur()->etat();

        // Nouvelle requête avec paramètres : ils priment sur l'état mémorisé.
        $_GET = ['q' => 'nouveau', 'statut' => '3'];
        $etat = $this->controleur()->etat();
        $this->assertSame('nouveau', $etat['q']);
        $this->assertSame(3, (int) $etat['statut']);

        // Le nouvel état est mémorisé (le chargement suivant le restaure).
        $_GET = [];
        $etat2 = $this->controleur()->etat();
        $this->assertSame('nouveau', $etat2['q']);
        $this->assertSame(3, (int) $etat2['statut']);
    }
}
