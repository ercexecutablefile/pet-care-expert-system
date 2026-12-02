<?php
declare(strict_types=1);

function seedVeterinaryDatabase(PDO $database): void
{
    $entries = json_decode(
        file_get_contents(__DIR__ . '/../datasets/pet-care.json'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    $database->exec('CREATE TABLE veterinary_entries (id INTEGER PRIMARY KEY, entry TEXT NOT NULL)');
    $insert = $database->prepare('INSERT INTO veterinary_entries (entry) VALUES (?)');
    $database->beginTransaction();
    foreach ($entries as $entry) {
        $insert->execute([json_encode($entry, JSON_THROW_ON_ERROR)]);
    }
    $database->commit();
}

function veterinaryLibrary(): array
{
    static $entries;
    if ($entries !== null) {
        return $entries;
    }

    $remote = supabaseVeterinaryEntries();
    if ($remote !== []) {
        return $entries = $remote;
    }

    $path = __DIR__ . '/../datasets/pet-care.sqlite';
    if (is_file($path)) {
        $database = new PDO('sqlite:' . $path);
        $database->exec('PRAGMA query_only = ON');
    } else {
        $database = new PDO('sqlite::memory:');
        seedVeterinaryDatabase($database);
    }

    $records = $database->query('SELECT entry FROM veterinary_entries ORDER BY id');
    return $entries = array_map(
        static fn(string $entry): array => json_decode($entry, true, 512, JSON_THROW_ON_ERROR),
        $records->fetchAll(PDO::FETCH_COLUMN)
    );
}

function supabaseVeterinaryEntries(): array
{
    $url = getenv('SUPABASE_URL');
    $key = getenv('SUPABASE_PUBLISHABLE_KEY');
    if (!$url || !$key || !function_exists('curl_init')) {
        return [];
    }

    $request = curl_init(rtrim($url, '/') . '/rest/v1/pet_care_knowledge?select=entry&order=id.asc');
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 1500,
        CURLOPT_TIMEOUT_MS => 3000,
        CURLOPT_HTTPHEADER => ['apikey: ' . $key, 'Accept: application/json'],
    ]);
    $body = curl_exec($request);
    if (!is_string($body) || curl_getinfo($request, CURLINFO_RESPONSE_CODE) !== 200) {
        error_log('Pet Care could not read the Supabase knowledge table.');
        return [];
    }

    $rows = json_decode($body, true);
    return is_array($rows) ? array_column($rows, 'entry') : [];
}

function matchingVeterinaryReferences(string $question, array $context, bool $includeSigns): array
{
    $pet = $context['pet'] ?? 'unknown';
    $signs = $includeSigns ? ($context['signs'] ?? []) : [];
    $matches = [];
    foreach (veterinaryLibrary() as $entry) {
        if ($entry['pet'] !== 'any' && $entry['pet'] !== $pet) {
            continue;
        }
        if (array_intersect($signs, $entry['signs']) !== []
            || ($entry['match'] !== '' && preg_match('~' . $entry['match'] . '~i', $question))) {
            $matches[] = $entry;
        }
    }
    return $matches;
}

function referenceLink(array $entry, int $end): array
{
    return ['end' => $end, 'url' => $entry['url'], 'title' => $entry['publisher'] . ' · ' . $entry['title']];
}

function renderCitedReply(string $answer, array $citations): string
{
    usort($citations, static fn(array $a, array $b): int => $a['end'] <=> $b['end']);
    $html = '';
    $offset = 0;
    foreach ($citations as $citation) {
        $end = $citation['end'];
        $html .= nl2br(escape(mb_substr($answer, $offset, $end - $offset, 'UTF-8')));
        $html .= ' <a href="' . escape($citation['url']) . '" target="_blank" rel="noopener noreferrer">'
            . escape($citation['title']) . ' ↗</a>';
        $offset = $end;
    }
    return $html . nl2br(escape(mb_substr($answer, $offset, null, 'UTF-8')));
}
