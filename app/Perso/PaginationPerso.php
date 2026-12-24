<?php 

declare(strict_types=1);

namespace App\Perso;

class PaginationPerso
{
    private int $currentPage;
    private int $totalItems;
    private int $itemsPerPage;
    private int $maxLinks;       // Nombre de liens à afficher (sans les ellipses)
    private string $urlPattern;  // Exemple : "?page=%d" ou "index.php?page=%d"

    /**
     * Constructeur
     *
     * @param int $currentPage     Page courante (1-indexed)
     * @param int $totalItems      Nombre total d'enregistrements
     * @param int $itemsPerPage    Nombre d'items par page
     * @param int $maxLinks        Nombre de liens de page à afficher (défaut : 5)
     * @param string $urlPattern   Motif de l'URL, %d sera remplacé par le numéro de page
     */
    public function __construct(
        int $currentPage,
        int $totalItems,
        int $itemsPerPage,
        int $maxLinks = 5,
        // string $urlPattern = '?page=%d'
        string $urlPattern = '%d'
    ) {
        $this->currentPage = max(1, $currentPage);
        $this->totalItems = max(0, $totalItems);
        $this->itemsPerPage = max(1, $itemsPerPage);
        $this->maxLinks = max(3, $maxLinks);
        $this->urlPattern = $urlPattern;
    }

    /**
     * Nombre total de pages
     */
    public function getTotalPages(): int
    {
        if ($this->totalItems === 0) {
            return 1;
        }
        return (int) ceil($this->totalItems / $this->itemsPerPage);
    }

    /**
     * Offset SQL pour la requête (LIMIT x, y)
     */
    public function getOffset(): int
    {
        return ($this->currentPage - 1) * $this->itemsPerPage;
    }

    /**
     * Retourne le numéro de la page précédente (ou null si inexistante)
     */
    public function getPrevPage(): ?int
    {
        return $this->currentPage > 1 ? $this->currentPage - 1 : null;
    }

    /**
     * Retourne le numéro de la page suivante (ou null si inexistante)
     */
    public function getNextPage(): ?int
    {
        $totalPages = $this->getTotalPages();
        return $this->currentPage < $totalPages ? $this->currentPage + 1 : null;
    }

    /**
     * Génère le HTML complet de la barre de pagination
     */
    /**
     * Données de pagination pour un rendu thémable (vue, JSON, composant).
     *
     * @return array{current_page: int, total_pages: int, pages: list<int|string>, prev: ?int, next: ?int, urls: array<int, string>}
     */
    public function toArray(): array
    {
        $totalPages = $this->getTotalPages();
        $range = $this->getPageRange($totalPages);
        $urls = [];
        foreach ($range as $page) {
            if ($page !== '...') {
                $urls[(int) $page] = $this->buildUrl((int) $page);
            }
        }
        $prev = $this->getPrevPage();
        $next = $this->getNextPage();
        if ($prev !== null && !isset($urls[$prev])) {
            $urls[$prev] = $this->buildUrl($prev);
        }
        if ($next !== null && !isset($urls[$next])) {
            $urls[$next] = $this->buildUrl($next);
        }

        return [
            'current_page' => $this->currentPage,
            'total_pages' => $totalPages,
            'pages' => $range,
            'prev' => $prev,
            'next' => $next,
            'urls' => $urls,
        ];
    }

    /**
     * Génère le HTML complet de la barre de pagination.
     */
    public function render(): string
    {
        $donnees = $this->toArray();
        ob_start();
        extract([
            'totalPages' => $donnees['total_pages'],
            'currentPage' => $donnees['current_page'],
            'range' => $donnees['pages'],
            'prev' => $donnees['prev'],
            'next' => $donnees['next'],
            'urls' => $donnees['urls'],
        ], EXTR_SKIP);
        require dirname(__FILE__, 2) . '/Views/includes/pagination.php';
        return (string) ob_get_clean();
    }

    /**
     * Construit l'URL d'une page donnée
     */
    private function buildUrl(int $page): string
    {
        $app = routeur();
        if ($this->urlPattern !== '%d' && str_contains($this->urlPattern, '%d')) {
            return sprintf($this->urlPattern, $page);
        }
        return $app->base_url($app->classe().'/'.$app->methode().'/'.$page);
    }

    /**
     * Détermine la plage de pages à afficher (avec ellipses)
     * Retourne un tableau contenant soit des entiers soit '...'
     */
    /**
     * @return list<int|string>
     */
    private function getPageRange(int $totalPages): array
    {
        $current = $this->currentPage;
        $max = $this->maxLinks;

        // Si le nombre total de pages est inférieur ou égal au max, on affiche tout
        if ($totalPages <= $max) {
            return range(1, $totalPages);
        }

        // Calcul des bornes (entiers stricts : floor() renverrait des floats,
        // ce qui casserait buildUrl(int $page) et range())
        $half = intdiv($max, 2);
        $start = max(1, $current - $half);
        $end = min($totalPages, $start + $max - 1);

        if ($end - $start + 1 < $max) {
            $start = max(1, $end - $max + 1);
        }

        $pages = range($start, $end);

        // Ajout de l'ellipse au début si nécessaire
        if ($start > 1) {
            array_unshift($pages, '...');
            if ($start > 2) {
                array_unshift($pages, 1);
            }
        }

        // Ajout de l'ellipse à la fin si nécessaire
        if ($end < $totalPages) {
            $pages[] = '...';
            if ($end < $totalPages - 1) {
                $pages[] = $totalPages;
            }
        }

        return $pages;
    }
}