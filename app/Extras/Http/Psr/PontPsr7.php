<?php

declare(strict_types=1);

namespace App\Extras\Http\Psr;

use App\Perso\Http\RequetePerso;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Pont entre RequetePerso (HTTP interne) et PSR-7 / PSR-17.
 *
 * Les fabriques PSR-17 utilisées sont celles de Nyholm\Psr7\Factory\Psr17Factory.
 */
final class PontPsr7
{
    /**
     * Lit un flux PSR-7 sans le consommer définitivement (rewind si possible).
     */
    public static function lireFlux(StreamInterface $flux): string
    {
        if ($flux->isSeekable()) {
            $flux->rewind();
        }
        $contenu = $flux->getContents();
        if ($flux->isSeekable()) {
            $flux->rewind();
        }
        return $contenu;
    }

    /**
     * Construit une RequetePerso depuis une requête PSR-7.
     */
    public static function depuisPsr(ServerRequestInterface $requete): RequetePerso
    {
        $uri = $requete->getUri();
        $chemin = $uri->getPath() !== '' ? $uri->getPath() : '/';
        $query = $uri->getQuery();

        $serveur = [
            'REQUEST_METHOD'  => $requete->getMethod(),
            'REQUEST_URI'     => $chemin . ($query !== '' ? '?' . $query : ''),
            'SERVER_PROTOCOL' => 'HTTP/' . $requete->getProtocolVersion(),
        ];

        $host = $requete->getHeaderLine('Host');
        if ($host === '' && $uri->getHost() !== '') {
            $host = $uri->getHost() . ($uri->getPort() !== null ? ':' . $uri->getPort() : '');
        }
        if ($host !== '') {
            $serveur['HTTP_HOST'] = $host;
        }
        if ($uri->getScheme() === 'https') {
            $serveur['HTTPS'] = 'on';
        }

        foreach ($requete->getHeaders() as $nom => $valeurs) {
            $serveur['HTTP_' . strtoupper(str_replace('-', '_', $nom))] = implode(', ', $valeurs);
        }
        if ($requete->hasHeader('Content-Type')) {
            $serveur['CONTENT_TYPE'] = $requete->getHeaderLine('Content-Type');
        }
        if ($requete->hasHeader('Content-Length')) {
            $serveur['CONTENT_LENGTH'] = $requete->getHeaderLine('Content-Length');
        }

        $paramsServeur = $requete->getServerParams();
        if (isset($paramsServeur['REMOTE_ADDR']) && is_string($paramsServeur['REMOTE_ADDR'])) {
            $serveur['REMOTE_ADDR'] = $paramsServeur['REMOTE_ADDR'];
        }
        if (isset($paramsServeur['REQUEST_TIME']) && is_int($paramsServeur['REQUEST_TIME'])) {
            $serveur['REQUEST_TIME'] = $paramsServeur['REQUEST_TIME'];
        }

        $parsed = $requete->getParsedBody();
        $post = is_array($parsed) ? $parsed : [];

        $fichiers = [];
        foreach ($requete->getUploadedFiles() as $cle => $fichier) {
            if ($fichier instanceof UploadedFileInterface) {
                $fichiers[(string) $cle] = self::fichierVersTableau($fichier);
            } elseif (is_array($fichier)) {
                $fichiers[(string) $cle] = self::fichiersVersTableaux($fichier);
            }
        }

        return new RequetePerso(
            $serveur,
            $requete->getQueryParams(),
            $post,
            $requete->getCookieParams(),
            $fichiers,
            self::lireFlux($requete->getBody())
        );
    }

    /**
     * Construit une requête PSR-7 depuis une RequetePerso.
     */
    public static function versPsr(RequetePerso $requete, ?Psr17Factory $fabrique = null): ServerRequestInterface
    {
        $fabrique ??= new Psr17Factory();
        $psr = $fabrique->createServerRequest($requete->methode(), $requete->urlComplete());

        $query = $requete->query();
        if (is_array($query) && $query !== []) {
            $psr = $psr->withQueryParams($query);
        }
        $post = $requete->post();
        if (is_array($post) && $post !== []) {
            $psr = $psr->withParsedBody($post);
        }
        foreach ($requete->toutesEnTetetes() as $nom => $valeur) {
            $psr = $psr->withHeader($nom, $valeur);
        }
        $corps = $requete->corpsBrut();
        if ($corps !== '') {
            $psr = $psr->withBody($fabrique->createStream($corps));
        }

        return $psr;
    }

    /**
     * @return array{name: string, type: string, tmp_name: string, error: int, size: int}
     */
    private static function fichierVersTableau(UploadedFileInterface $fichier): array
    {
        $tmp = '';
        if ($fichier->getError() === UPLOAD_ERR_OK) {
            try {
                $uri = $fichier->getStream()->getMetadata('uri');
                if (is_string($uri)) {
                    $tmp = $uri;
                }
            } catch (\Throwable) {
                $tmp = '';
            }
        }
        return [
            'name'     => $fichier->getClientFilename() ?? '',
            'type'     => $fichier->getClientMediaType() ?? '',
            'tmp_name' => $tmp,
            'error'    => $fichier->getError(),
            'size'     => $fichier->getSize() ?? 0,
        ];
    }

    /**
     * @param array<array-key, mixed> $fichiers
     * @return array<array-key, mixed>
     */
    private static function fichiersVersTableaux(array $fichiers): array
    {
        $resultat = [];
        foreach ($fichiers as $cle => $fichier) {
            if ($fichier instanceof UploadedFileInterface) {
                $resultat[$cle] = self::fichierVersTableau($fichier);
            } elseif (is_array($fichier)) {
                $resultat[$cle] = self::fichiersVersTableaux($fichier);
            }
        }
        return $resultat;
    }
}
