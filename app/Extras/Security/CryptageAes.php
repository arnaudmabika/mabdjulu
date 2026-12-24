<?php

declare(strict_types=1);

namespace App\Extras\Security;

use RuntimeException;
use Stringable;

/**
 * Chiffrement AES-256-GCM des colonnes sensibles, au niveau applicatif.
 *
 * Le chiffrement n'est pas délégué au moteur SQLite (SQLCipher) : chaque
 * valeur est chiffrée par PHP avant d'être écrite, puis exposée aux requêtes
 * par les fonctions SQL ENCODE()/DECODE() (voir SQLPerso::encodage()).
 * Balance sécurité/perf : AES-GCM authentifie chaque valeur, sans dépendre
 * d'une extension ni d'un format de fichier propriétaire.
 *
 * Format stocké (compatible avec les bases existantes) :
 *   base64( IV 16 octets | tag GCM 16 octets | texte chiffré )
 *
 * Clés lues dans l'environnement :
 *   - DB_CRYPT_KEY        clé courante ;
 *   - DB_CRYPT_KEY_OLD    anciennes clés (séparées par des virgules) pour la
 *                        rotation : les valeurs sont déchiffrées avec, puis
 *                        réécrites avec la clé courante au prochain enregistrement.
 */
final class CryptageAes
{
    public const CIPHER = 'aes-256-gcm';
    private const LONGUEUR_TAG = 16;
    private const LONGUEUR_IV = 16;

    private static ?self $instance = null;

    /** @var list<string>|null */
    private ?array $cles = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * Indique si le chiffrement des colonnes est actif (CRYPTAGE_BDD).
     */
    public function actif(): bool
    {
        return defined('CRYPTAGE_BDD') && (bool) CRYPTAGE_BDD;
    }

    /**
     * Chiffre une chaîne avec la clé courante.
     */
    public function crypter(Stringable|string $chaine): string
    {
        if (!$this->actif()) {
            return (string) $chaine;
        }

        $iv = random_bytes(self::LONGUEUR_IV);
        $tag = '';

        $chiffre = openssl_encrypt(
            (string) $chaine,
            self::CIPHER,
            $this->cle(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::LONGUEUR_TAG
        );

        if ($chiffre === false) {
            throw new RuntimeException('Chiffrement AES-256-GCM impossible.');
        }

        return base64_encode($iv . $tag . $chiffre);
    }

    /**
     * Déchiffre une valeur. Une valeur non chiffrée (legacy) est retournée
     * telle quelle : la migration se fait à la réécriture.
     */
    public function decrypter(string $valeur): string
    {
        if (!$this->actif()) {
            return $valeur;
        }

        $data = base64_decode($valeur, true);
        if ($data === false || strlen($data) < self::LONGUEUR_IV + self::LONGUEUR_TAG) {
            return $valeur;
        }

        $iv = substr($data, 0, self::LONGUEUR_IV);
        $tag = substr($data, self::LONGUEUR_IV, self::LONGUEUR_TAG);
        $chiffre = substr($data, self::LONGUEUR_IV + self::LONGUEUR_TAG);

        foreach ($this->cles() as $cle) {
            $clair = openssl_decrypt(
                $chiffre,
                self::CIPHER,
                $cle,
                OPENSSL_RAW_DATA,
                $iv,
                $tag
            );

            if ($clair !== false) {
                return $clair;
            }
        }

        return $valeur;
    }

    /**
     * Vrai si la valeur est un chiffré lisible avec une clé connue.
     */
    public function estChiffre(string $valeur): bool
    {
        if (!$this->actif()) {
            return false;
        }

        $data = base64_decode($valeur, true);
        if ($data === false || strlen($data) < self::LONGUEUR_IV + self::LONGUEUR_TAG) {
            return false;
        }

        $iv = substr($data, 0, self::LONGUEUR_IV);
        $tag = substr($data, self::LONGUEUR_IV, self::LONGUEUR_TAG);
        $chiffre = substr($data, self::LONGUEUR_IV + self::LONGUEUR_TAG);

        foreach ($this->cles() as $cle) {
            if (openssl_decrypt($chiffre, self::CIPHER, $cle, OPENSSL_RAW_DATA, $iv, $tag) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Réécrit une valeur avec la clé courante (rotation de clé).
     */
    public function rechiffrer(string $valeur): string
    {
        return $this->estChiffre($valeur) ? $this->crypter($this->decrypter($valeur)) : $valeur;
    }

    /**
     * Clé binaire courante (32 octets).
     */
    public function cle(): string
    {
        return $this->cles()[0];
    }

    /**
     * Toutes les clés connues : courante puis anciennes.
     *
     * @return list<string>
     */
    public function cles(): array
    {
        if ($this->cles !== null) {
            return $this->cles;
        }

        $lire = static fn (string $nom, string $defaut = ''): string => (string) (
            function_exists('env') ? (env($nom, $defaut) ?? $defaut) : $defaut
        );

        $courante = trim($lire('DB_CRYPT_KEY'));
        if ($courante === '') {
            $courante = trim($lire('ENCRYPTION_KEY'));
        }

        if ($courante === '') {
            $environnement = trim($lire('APP_ENV', 'production'));
            if ($environnement === 'production') {
                throw new RuntimeException(
                    "DB_CRYPT_KEY est absent : définissez cette variable d'environnement "
                    . 'avant d\'activer le chiffrement des colonnes en production.'
                );
            }

            error_log('MabDJULU : DB_CRYPT_KEY absent, utilisation de la clé historique (développement uniquement).');
            $courante = 'FIDEL ET VERITABLE';
        }

        $anciennes = array_filter(array_map(
            'trim',
            explode(',', $lire('DB_CRYPT_KEY_OLD'))
        ));

        $cles = [hash('sha256', $courante, true)];
        foreach ($anciennes as $ancienne) {
            $cles[] = hash('sha256', $ancienne, true);
        }

        return $this->cles = $cles;
    }

    /**
     * Réinitialise le cache de clés (tests, changement d'environnement).
     */
    public function reinitialiser(): void
    {
        $this->cles = null;
        self::$instance = null;
    }
}
