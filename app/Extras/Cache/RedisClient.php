<?php

declare(strict_types=1);

namespace App\Extras\Cache;

use RuntimeException;

/**
 * Client Redis en PHP pur (protocole RESP, sockets TCP).
 *
 * Aucune extension ni dépendance Composer n'est requise : le framework reste
 * autonome et les tests n'ont rien à télécharger. Pour la production, un
 * serveur Redis (ou compatible, ex. Valkey) doit être joignable.
 */
final class RedisClient implements RedisClientInterface
{
    /** @var resource|null */
    private $flux = null;

    public function connect(
        string $host,
        int $port,
        float $timeout = 1.0,
        ?string $password = null,
        ?int $db = null
    ): bool {
        $errno = 0;
        $errstr = '';
        $flux = @stream_socket_client(
            'tcp://' . $host . ':' . $port,
            $errno,
            $errstr,
            $timeout
        );

        if (!is_resource($flux)) {
            return false;
        }

        stream_set_timeout($flux, (int) max(1, (int) $timeout));
        $this->flux = $flux;

        if ($password !== null && $password !== '') {
            if ($this->commande(['AUTH', $password]) === false) {
                $this->close();
                return false;
            }
        }

        if ($db !== null && $db > 0) {
            $this->commande(['SELECT', (string) $db]);
        }

        return true;
    }

    public function get(string $key): ?string
    {
        $valeur = $this->commande(['GET', $key]);
        return $valeur === null ? null : (string) $valeur;
    }

    public function setEx(string $key, string $value, int $ttl): bool
    {
        return $this->commande(['SET', $key, $value, 'EX', (string) max(1, $ttl)]) === 'OK';
    }

    public function del(string ...$keys): int
    {
        if ($keys === []) {
            return 0;
        }
        return (int) $this->commande(array_values(['DEL', ...$keys]));
    }

    public function sadd(string $key, string ...$members): int
    {
        if ($members === []) {
            return 0;
        }
        return (int) $this->commande(array_values(['SADD', $key, ...$members]));
    }

    public function srem(string $key, string ...$members): int
    {
        if ($members === []) {
            return 0;
        }
        return (int) $this->commande(array_values(['SREM', $key, ...$members]));
    }

    public function smembers(string $key): array
    {
        $membres = $this->commande(['SMEMBERS', $key]);
        return is_array($membres) ? array_values(array_map('strval', $membres)) : [];
    }

    public function scan(string $pattern, int $count = 100): array
    {
        $curseur = '0';
        $cles = [];

        do {
            $reponse = $this->commande(['SCAN', $curseur, 'MATCH', $pattern, 'COUNT', (string) max(1, $count)]);
            if (!is_array($reponse) || count($reponse) < 2) {
                break;
            }
            $curseur = (string) $reponse[0];
            foreach ((array) $reponse[1] as $cle) {
                $cles[] = (string) $cle;
            }
        } while ($curseur !== '0');

        return $cles;
    }

    public function close(): void
    {
        if (is_resource($this->flux)) {
            fclose($this->flux);
        }
        $this->flux = null;
    }

    /**
     * Envoie une commande et lit la réponse.
     *
     * @param list<string> $arguments
     */
    private function commande(array $arguments): mixed
    {
        if (!is_resource($this->flux)) {
            throw new RuntimeException('Client Redis non connecté.');
        }

        $requete = '*' . count($arguments) . "\r\n";
        foreach ($arguments as $argument) {
            $argument = (string) $argument;
            $requete .= '$' . strlen($argument) . "\r\n" . $argument . "\r\n";
        }

        if (@fwrite($this->flux, $requete) === false) {
            throw new RuntimeException('Écriture Redis impossible.');
        }

        return $this->lireReponse();
    }

    private function lireReponse(): mixed
    {
        if (!is_resource($this->flux)) {
            throw new RuntimeException('Client Redis non connecté.');
        }

        $ligne = fgets($this->flux);
        if ($ligne === false) {
            throw new RuntimeException('Lecture Redis impossible.');
        }

        $type = $ligne[0];
        $reste = rtrim(substr($ligne, 1), "\r\n");

        return match ($type) {
            '+' => $reste,
            '-' => throw new RuntimeException('Erreur Redis : ' . $reste),
            ':' => (int) $reste,
            '$' => $this->lireBulk((int) $reste),
            '*' => $this->lireTableau((int) $reste),
            default => throw new RuntimeException('Réponse Redis inconnue : ' . $ligne),
        };
    }

    private function lireBulk(int $longueur): ?string
    {
        if ($longueur < 0) {
            return null;
        }

        $donnees = '';
        $restant = $longueur + 2; // contenu + CRLF
        while ($restant > 0 && is_resource($this->flux)) {
            $bloc = fread($this->flux, $restant);
            if ($bloc === false || $bloc === '') {
                break;
            }
            $donnees .= $bloc;
            $restant -= strlen($bloc);
        }

        return substr($donnees, 0, $longueur);
    }

    /** @return list<mixed> */
    private function lireTableau(int $nombre): array
    {
        if ($nombre < 0) {
            return [];
        }

        $elements = [];
        for ($i = 0; $i < $nombre; $i++) {
            $elements[] = $this->lireReponse();
        }

        return $elements;
    }
}
