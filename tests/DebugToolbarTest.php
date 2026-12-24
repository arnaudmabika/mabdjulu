<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\DebugToolbarCollector;
use App\Perso\Http\DebugToolbarMiddleware;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\ReponsePerso;
use App\Perso\Http\DebugCollectorInterface;
use App\Perso\Http\Collectors\SummaryCollector;
use App\Perso\Http\Collectors\SqlCollector;
use App\Perso\Http\Collectors\VariablesCollector;
use App\Perso\Http\Collectors\ModelsCollector;
use App\Perso\Http\Collectors\PhpCollector;
use App\Perso\Http\Collectors\RoutesCollector;
use App\Perso\Http\Collectors\LogsCollector;
use App\Perso\Http\Collectors\FilesCollector;
use App\Perso\Http\PerformanceCollector;
use App\Perso\Http\ConfigCollector;
use App\Perso\Http\JsonExporterCollector;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires de la barre de déboggage :
 *   - DebugToolbarCollector : registre, tri par priorité, collecte, injonction HTML ;
 *   - DebugToolbarMiddleware  : injection avant </body>, réponses /debug/*.
 *
 * Aucun de ces tests n'active le mode dev : la barre ne doit jamais s'afficher
 * pour un visiteur ordinaire, ce qui est justement vérifié ici.
 */
final class DebugToolbarTest extends TestCase
{
    protected function setUp(): void
    {
        DebugToolbarCollector::reset();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        DebugToolbarCollector::reset();
        $_SESSION = [];
    }

    // ── Collecteur factice ─────────────────────────────────────────

    /**
     * @param ?string $corps Contenu renvoyé par render(), null = pas de contenu.
     */
    private function collecteur(
        string $id,
        int $priorite,
        bool $visible = true,
        ?string $corps = null,
        ?array &$journal = null
    ): object {
        return new class ($id, $priorite, $visible, $corps, $journal) implements \App\Perso\Http\DebugCollectorInterface {
            public function __construct(
                private string $identifiant,
                private int $priorite,
                private bool $visible,
                private ?string $corps,
                private ?array &$journal
            ) {
            }

            public function id(): string
            {
                return $this->identifiant;
            }

            public function label(): string
            {
                return 'Onglet ' . $this->identifiant;
            }

            public function priority(): int
            {
                return $this->priorite;
            }

            public function shouldDisplay(): bool
            {
                return $this->visible;
            }

            public function collect(): void
            {
                if ($this->journal !== null) {
                    $this->journal[] = $this->identifiant;
                }
            }

            public function render(): string
            {
                return $this->corps ?? '';
            }
        };
    }

    // ── Registre ───────────────────────────────────────────────────

    public function testLeRegistreEstVideAuDepart(): void
    {
        $this->assertSame([], DebugToolbarCollector::all());
        $this->assertSame([], DebugToolbarCollector::visible());
    }

    public function testRegisterAjouteLeCollecteur(): void
    {
        $collecteur = $this->collecteur('sql', 20);
        $retour = DebugToolbarCollector::register($collecteur);

        $this->assertInstanceOf(DebugToolbarCollector::class, $retour, 'register() reste fluide.');
        $this->assertSame([$collecteur], DebugToolbarCollector::all());
    }

    public function testVisibleEcarteLesCollecteursMasques(): void
    {
        $visible = $this->collecteur('sql', 20);
        DebugToolbarCollector::register($visible);
        DebugToolbarCollector::register($this->collecteur('json', 80, false));

        $this->assertCount(2, DebugToolbarCollector::all());
        $this->assertSame([$visible], DebugToolbarCollector::visible());
    }

    public function testVisibleTrieParPrioriteCroissante(): void
    {
        $tard = $this->collecteur('tard', 90);
        $tot = $this->collecteur('tot', 10);
        $moyen = $this->collecteur('moyen', 50);

        DebugToolbarCollector::register($tard);
        DebugToolbarCollector::register($tot);
        DebugToolbarCollector::register($moyen);

        $this->assertSame([$tot, $moyen, $tard], DebugToolbarCollector::visible());
    }

    // ── Collecte et rendu ─────────────────────────────────────────

    public function testCollectAllNeSolliciteQueLesCollecteursVisibles(): void
    {
        $journal = [];
        DebugToolbarCollector::register($this->collecteur('a', 10, true, null, $journal));
        DebugToolbarCollector::register($this->collecteur('cache', 20, false, null, $journal));

        DebugToolbarCollector::collectAll();

        $this->assertSame(['a'], $journal);
    }

    public function testRenderAllIgnoreLesRendusVides(): void
    {
        DebugToolbarCollector::register($this->collecteur('vide', 10, true, ''));
        DebugToolbarCollector::register($this->collecteur('plein', 20, true, '<div class="mab-debug-content">sql</div>'));

        $html = DebugToolbarCollector::renderAll();

        $this->assertStringContainsString('mab-debug-content', $html);
        $this->assertStringNotContainsString('vide', $html);
    }

    public function testRenderTabsMarqueLePremierOngletActif(): void
    {
        DebugToolbarCollector::register($this->collecteur('resume', 10));
        DebugToolbarCollector::register($this->collecteur('sql', 20));

        $html = DebugToolbarCollector::renderTabs();

        $this->assertSame(2, substr_count($html, 'class="mab-debug-tab '));
        $this->assertSame(1, substr_count($html, 'mab-debug-tab active'));
        $this->assertStringContainsString('data-panel="resume"', $html);
        $this->assertStringContainsString('data-panel="sql"', $html);
    }

    public function testRenderTabsEchappeLeLibelle(): void
    {
        DebugToolbarCollector::register($this->collecteur('<script>alert(1)</script>', 10));

        $html = DebugToolbarCollector::renderTabs();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testResetVideLeRegistre(): void
    {
        DebugToolbarCollector::register($this->collecteur('sql', 20));
        DebugToolbarCollector::reset();

        $this->assertSame([], DebugToolbarCollector::all());
    }

    // ── Middleware sans mode dev ──────────────────────────────────

    public function testLeMiddlewareNEchappePasLeContenuSansModeDev(): void
    {
        $requete = new RequetePerso([
            'REQUEST_URI'    => '/employes/index',
            'REQUEST_METHOD' => 'GET',
        ]);

        ob_start();
        (new DebugToolbarMiddleware())->handle($requete, new ReponsePerso(), static function (): void {
            echo '<html><body>Bonjour</body></html>';
        });
        $sortie = ob_get_clean();

        $this->assertSame('<html><body>Bonjour</body></html>', $sortie);
    }

    public function testLeContenuSansBodyEstConserve(): void
    {
        $requete = new RequetePerso([
            'REQUEST_URI'    => '/employes/index',
            'REQUEST_METHOD' => 'GET',
        ]);

        ob_start();
        (new DebugToolbarMiddleware())->handle($requete, new ReponsePerso(), static function (): void {
            echo 'fragment sans body';
        });
        $sortie = ob_get_clean();

        $this->assertSame('fragment sans body', $sortie);
    }

    // ── Contrat de l'interface ────────────────────────────────────

    public function testLesCollecteursLivresRespectentLInterface(): void
    {
        $collecteurs = [
            new SummaryCollector(),
            new SqlCollector(),
            new VariablesCollector(),
            new ModelsCollector(),
            new PhpCollector(),
            new RoutesCollector(),
            new PerformanceCollector(),
            new ConfigCollector(),
            new LogsCollector(),
            new FilesCollector(),
            new JsonExporterCollector(),
        ];

        $ids = [];
        foreach ($collecteurs as $collecteur) {
            $this->assertInstanceOf(DebugCollectorInterface::class, $collecteur);
            $this->assertNotSame('', $collecteur->id(), 'Chaque collecteur doit déclarer un id.');
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $collecteur->id(), 'id = clé CSS data-panel.');
            $this->assertNotSame('', $collecteur->label());
            $ids[] = $collecteur->id();
        }

        $this->assertSame($ids, array_unique($ids), 'Deux collecteurs ne peuvent pas partager un id.');
    }

    public function testLeRegistreTrieSurToutesLesPrioritesLivrees(): void
    {
        DebugToolbarCollector::register(new LogsCollector());
        DebugToolbarCollector::register(new SummaryCollector());
        DebugToolbarCollector::register(new SqlCollector());

        $ids = array_map(
            static fn(DebugCollectorInterface $c): string => $c->id(),
            DebugToolbarCollector::visible()
        );

        $this->assertSame(
            ['debug-overview', 'debug-sql', 'debug-logs'],
            $ids,
            'Le registre doit trier par priorité : résumé (0) < SQL (10) < logs (60).'
        );
    }

    public function testLeRenduLivresEstDuHTMLSansErreur(): void
    {
        foreach ([new SummaryCollector(), new PhpCollector(), new ConfigCollector()] as $collecteur) {
            $collecteur->collect();
            $html = $collecteur->render();

            $this->assertIsString($html);
            $this->assertStringNotContainsString(
                'Warning:',
                $html,
                'Le rendu d\'un collecteur ne doit jamais exposer un warning PHP.'
            );
        }
    }
}
