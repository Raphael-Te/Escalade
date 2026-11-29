<?php
declare(strict_types=1);

function topoStorageDirectory(): string
{
    $configured = getenv('TOPO_STORAGE_DIR');
    $documentRoot = realpath(__DIR__);

    if ($configured === false || $configured === '' || !str_starts_with($configured, DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('TOPO_STORAGE_DIR doit désigner un dossier absolu hors du site.');
    }

    $storageDirectory = realpath($configured);
    if ($documentRoot === false || $storageDirectory === false || !is_dir($storageDirectory) || !is_writable($storageDirectory)) {
        throw new RuntimeException('Le dossier de stockage configuré est introuvable ou non accessible en écriture.');
    }

    if ($storageDirectory === $documentRoot || str_starts_with($storageDirectory, $documentRoot . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('Le stockage des propositions doit être hors du dossier public du site.');
    }

    return $storageDirectory;
}

function withTopoStorageLock(callable $operation): mixed
{
    $directory = topoStorageDirectory();
    $lock = fopen($directory . DIRECTORY_SEPARATOR . '.topos.lock', 'c');

    if ($lock === false || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        throw new RuntimeException('Impossible de verrouiller le stockage des propositions.');
    }

    try {
        return $operation($directory);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function readTopoJsonFile(string $path): array
{
    if (!is_file($path)) {
        return [];
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Impossible de lire un fichier de données.');
    }

    $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new RuntimeException('Le fichier de données ne contient pas une liste JSON valide.');
    }

    return $decoded;
}

function writeTopoJsonFile(string $path, array $data, int $permissions = 0600): void
{
    $encoded = json_encode(
        $data,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    ) . PHP_EOL;
    $temporaryFile = tempnam(dirname($path), '.topos-');

    if ($temporaryFile === false) {
        throw new RuntimeException('Impossible de créer un fichier temporaire pour les données.');
    }

    $bytesWritten = file_put_contents($temporaryFile, $encoded, LOCK_EX);
    if ($bytesWritten !== strlen($encoded) || !chmod($temporaryFile, $permissions) || !rename($temporaryFile, $path)) {
        unlink($temporaryFile);
        throw new RuntimeException('Impossible d’enregistrer les données des topos.');
    }
}

function topoEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
