<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Services\Conteneur;
use App\Extras\Services\Echappeur;
use App\Extras\Services\Formatteur;
use PHPUnit\Framework\TestCase;

/**
 * Tests de l'étage « services » (app/Extras/Services) et de sa façade globale.
 *
 * Les fonctions globales escape(), sure(), formatMil()… sont désormais des
 * façades d'une ligne : on vérifie ici le service et le contrat conservé.
 */
final class ServicesDeuxEtagesTest extends TestCase
{
    public function testEchappeurEchappeTexteEtAttributs(): void
    {
        $echappeur = new Echappeur();

        $this->assertSame('&lt;b&gt;x&lt;/b&gt;', $echappeur->echapper('<b>x</b>'));
        $this->assertSame('&quot;a&quot; &amp; b', $echappeur->echapper('"a" & b'));
        $this->assertSame(['titre' => '&lt;i&gt;t&lt;/i&gt;'], $echappeur->echapper((object) ['titre' => '<i>t</i>']));
    }

    public function testEchappeurTraiteLesTableaux(): void
    {
        $resultat = (new Echappeur())->echapper(['titre' => '<h1>x</h1>', 'nombre' => 3]);

        $this->assertSame('&lt;h1&gt;x&lt;/h1&gt;', $resultat['titre']);
        $this->assertSame('3', $resultat['nombre']);
    }

    public function testNettoyageRefuseLesFonctionsHorsListeBlanche(): void
    {
        $echappeur = new Echappeur();

        // system() n'est pas dans la liste blanche : elle est ignorée.
        $this->assertSame('x', $echappeur->nettoyer('x', 'system'));
        $this->assertSame('abc', $echappeur->nettoyer('  abc  ', 'trim'));
    }

    public function testFacadeGlobaleConserveLeComportement(): void
    {
        $this->assertSame('&lt;i&gt;y&lt;/i&gt;', escape('<i>y</i>'));
        $this->assertSame(escape('<i>y</i>'), secure('<i>y</i>'));
        $this->assertSame(escape('<i>y</i>'), echappe('<i>y</i>'));
    }

    public function testFormatteurFormateLesNombres(): void
    {
        $formatteur = new Formatteur();

        $this->assertSame('1 234,50', $formatteur->formatMil(1234.5, 2));
        $this->assertSame('0', $formatteur->formatMil(0));
        $this->assertSame('1 234,50', $formatteur->montant('1234.5', 2));
    }

    public function testNombreEnLettres(): void
    {
        $formatteur = new Formatteur();

        $this->assertSame('zéro', $formatteur->nombreEnLettres(0));
        $this->assertSame('vingt et un', $formatteur->nombreEnLettres(21));
        $this->assertSame('quatre-vingts', $formatteur->nombreEnLettres(80));
        $this->assertSame('deux mille', $formatteur->nombreEnLettres(2000));
    }

    public function testDeviseActiveParDefautEtEnSession(): void
    {
        $formatteur = new Formatteur();
        $avant = $_SESSION['devise_user'] ?? null;

        unset($_SESSION['devise_user']);
        $this->assertSame('EUR', $formatteur->deviseActive());

        $_SESSION['devise_user'] = 'USD';
        $this->assertSame('USD', $formatteur->deviseActive());
        $this->assertSame('1 000 USD', $formatteur->montantDevise(1000));

        if ($avant === null) {
            unset($_SESSION['devise_user']);
        } else {
            $_SESSION['devise_user'] = $avant;
        }
    }

    public function testArgentEtMoisCourant(): void
    {
        $formatteur = new Formatteur();
        $devise = $formatteur->deviseActive();

        $this->assertSame('1 235 ' . $devise, $formatteur->argent(1234.5, true));
        $this->assertSame('1 235', $formatteur->argent(1234.5, false));

        $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $this->assertContains($formatteur->moisCourant(), $mois);
        $this->assertSame($formatteur->moisCourant(), moisFr2());
    }

    public function testDateDuJourEstEnFrancais(): void
    {
        $this->assertMatchesRegularExpression(
            '/^(Lundi|Mardi|Mercredi|Jeudi|Vendredi|Samedi|Dimanche), le \d{2} [a-zéû]+ \d{4}$/u',
            dateDuJour()
        );
        $this->assertSame(dateDuJour(), dateEntiere());
    }

    public function testConteneurRetourneUneInstanceUnique(): void
    {
        Conteneur::reinitialiser();

        $premier = Conteneur::obtenir(Echappeur::class);
        $second = Conteneur::obtenir(Echappeur::class);

        $this->assertSame($premier, $second);
        $this->assertSame($premier, service(Echappeur::class));

        Conteneur::definir(Echappeur::class, new Echappeur());
        $this->assertNotSame($premier, Conteneur::obtenir(Echappeur::class));

        Conteneur::reinitialiser();
    }
}
