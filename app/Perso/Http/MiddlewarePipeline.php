<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Pipeline de middlewares HTTP pour MabDJULU.
 *
 * Exécute une chaîne de middlewares avant le contrôleur.
 * Chaque middleware reçoit la requête, la réponse et un callable $next
 * (sans argument) qui lance le middleware suivant ou le contrôleur.
 *
 * @example
 *   $pipeline = new MiddlewarePipeline();
 *   $pipeline->pipe(new SecurityHeadersMiddleware());
 *   $pipeline->run($requete, $reponse, function () use ($app) {
 *       $app->go();
 *   });
 */
class MiddlewarePipeline
{
    /** @var list<MiddlewareInterface> */
    protected array $middlewares = [];

    /**
     * Ajoute un middleware en fin de chaîne.
     *
     * @param MiddlewareInterface $middleware Instance du middleware.
     * @return self Pipeline fluide.
     */
    public function pipe(MiddlewareInterface $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    /**
     * Retourne la liste des middlewares enregistrés.
     *
     * @return list<MiddlewareInterface>
     */
    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    /**
     * Nombre de middlewares enregistrés.
     */
    public function count(): int
    {
        return count($this->middlewares);
    }

    /**
     * Exécute la chaîne de middlewares, puis la fin de chaîne ($final).
     *
     * @param RequetePerso $requete  Requête HTTP courante.
     * @param ReponsePerso $reponse  Réponse HTTP courante.
     * @param callable     $final    Callable final (généralement l'exécution du contrôleur).
     */
    public function run(RequetePerso $requete, ReponsePerso $reponse, callable $final): void
    {
        $pipeline = $this->buildChain($this->middlewares, $requete, $reponse, $final);
        $pipeline();
    }

    /**
     * Construit récursivement la chaîne de middlewares.
     *
     * Chaque maillon est un callable() :void qui ferme sur $requete, $reponse
     * et le prochain middleware (ou le final).
     *
     * @param list<MiddlewareInterface> $middlewares Middlewares restants.
     * @param RequetePerso              $requete     Requête (capturée dans les closures).
     * @param ReponsePerso              $reponse     Réponse (capturée dans les closures).
     * @param callable                  $final       Callable final (contrôleur).
     * @return callable():void Chaîne prête à être exécutée.
     */
    private function buildChain(
        array $middlewares,
        RequetePerso $requete,
        ReponsePerso $reponse,
        callable $final
    ): callable {
        if (empty($middlewares)) {
            // $final peut être callable():void ou callable(Requete,Reponse):void.
            // On choisit le mode (0, 1 ou 2 arguments) une seule fois, ici, et
            // non par requête : plus de try/catch ArgumentCountError en série.
            $nombreArguments = ($final instanceof \Closure)
                ? (new \ReflectionFunction($final))->getNumberOfParameters()
                : 2;

            return function () use ($final, $requete, $reponse, $nombreArguments): void {
                match ($nombreArguments) {
                    0 => $final(),
                    1 => $final($requete),
                    default => $final($requete, $reponse),
                };
            };
        }

        $middleware = array_shift($middlewares);

        // Le $next passé au middleware est un callable sans argument
        return function () use ($middleware, $middlewares, $requete, $reponse, $final): void {
            // Construit le prochain maillon (qui chaîne vers le middleware suivant)
            $next = $this->buildChain($middlewares, $requete, $reponse, $final);
            $middleware->handle($requete, $reponse, $next);
        };
    }
}
