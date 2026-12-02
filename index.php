<?php
declare(strict_types=1);

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function prologExecutable(): ?string
{
    $candidates = [
        getenv('PET_CARE_SWIPL'),
        '/usr/bin/swipl',
        'D:\Program Files\swipl\bin\swipl.exe',
        'C:\Program Files\swipl\bin\swipl.exe',
        'D:\Program\swipl\bin\swipl.exe',
        'C:\Program Files (x86)\swipl\bin\swipl.exe',
    ];
    foreach ($candidates as $candidate) {
        if (is_string($candidate) && is_file($candidate)) {
            return $candidate;
        }
    }
    return null;
}

function assess(string $pet, array $signs): ?array
{
    $exe = prologExecutable();
    if ($exe === null || !function_exists('proc_open')) {
        return null;
    }
    $command = [$exe, '-q', '-s', __DIR__ . '/knowledge/rules.pl', '--', $pet, ...$signs];
    $process = @proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, __DIR__, null, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        return null;
    }
    $output = stream_get_contents($pipes[1]);
    $diagnostics = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0 || $output === false) {
        error_log('Pet Care Prolog failed: ' . $diagnostics);
        return null;
    }
    $data = json_decode($output, true);
    return is_array($data) ? $data : null;
}

require __DIR__ . '/app/chat.php';
require __DIR__ . '/app/pet-articles.php';
$articles = petArticles();
$category = $_GET['category'] ?? 'all';
$categories = ['all' => 'All topics', 'dog' => 'Dogs', 'cat' => 'Cats', 'health' => 'Symptoms', 'care' => 'Everyday care', 'prevention' => 'Prevention', 'emergency' => 'Emergencies'];
if (!is_string($category) || !isset($categories[$category])) {
    $category = 'all';
}
$query = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 120)) : '';
$id = $_GET['article'] ?? '';
$article = is_string($id) ? ($articles[$id] ?? null) : null;
$current = http_build_query(array_filter(['category' => $category === 'all' ? '' : $category, 'q' => $query, 'article' => $article['id'] ?? '']));
$pageUrl = './' . ($current === '' ? '' : '?' . $current);
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reset'])) {
        unset($_SESSION['chat'], $_SESSION['context']);
    } elseif (isset($_POST['question']) && is_string($_POST['question'])) {
        $question = trim($_POST['question']);
        if ($question !== '' && strlen($question) <= 4000) {
            $context = $_SESSION['context'] ?? [];
            $recent = array_map(static fn(array $turn): array => [
                'question' => mb_substr($turn['question'], 0, 500),
                'answer' => mb_substr($turn['answer'], 0, 700),
            ], array_slice($_SESSION['chat'] ?? [], -3));
            $reply = chatReply($question, $context, $recent);
            [$answer, $medical] = $reply;
            $citations = $reply[2] ?? [];
            if ($citations === [] && $medical !== 'rabies') {
                foreach (matchingVeterinaryReferences($question, $context, $medical === true) as $reference) {
                    $citations[] = referenceLink($reference, mb_strlen($answer, 'UTF-8'));
                }
            }
            $_SESSION['context'] = $context;
            $_SESSION['chat'][] = compact('question', 'answer', 'medical', 'citations');
            $_SESSION['chat'] = array_slice($_SESSION['chat'], -20);
        }
    }
    header('Location: ' . $pageUrl . '#pet-chat', true, 303);
    exit;
}
$chat = $_SESSION['chat'] ?? [];
session_write_close();
$visible = array_filter($articles, static function (array $entry) use ($category, $query): bool {
    $petMatches = in_array($category, ['dog', 'cat'], true) && in_array($entry['pet'], [$category, 'any'], true);
    $haystack = implode(' ', [$entry['title'], $entry['topic'], $entry['pet'], ...array_values($entry['sections'])]);
    return ($category === 'all' || $petMatches || $category === $entry['category'])
        && ($query === '' || mb_stripos($haystack, $query) !== false
            || ($entry['match'] !== '' && preg_match('~' . $entry['match'] . '~i', $query)));
});
$photos = [
    'dog' => ['https://upload.wikimedia.org/wikipedia/commons/6/6a/GoldenRetrieverPortrait.jpg', 'Golden retriever', 'https://commons.wikimedia.org/wiki/File:GoldenRetrieverPortrait.jpg', 'Ltshears', 'https://creativecommons.org/licenses/by/3.0/', 'CC BY 3.0'],
    'cat' => ['https://thumb.wikimedia.org/wikipedia/commons/thumb/1/15/Cat_August_2010-4.jpg/330px-Cat_August_2010-4.jpg', 'Tabby cat', 'https://commons.wikimedia.org/wiki/File:Cat_August_2010-4.jpg', 'Alvesgaspar', 'https://creativecommons.org/licenses/by-sa/3.0/', 'CC BY-SA 3.0'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($article['title'] ?? 'Pet Care Expert System') ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/images/favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css?v=reply-2">
    <script src="assets/js/chat-ui.js?v=reply-2" defer></script>
</head>
<body>
<header class="top">
    <a class="brand" href="./"><span aria-hidden="true">♥</span> Pet Care Expert System</a>
    <nav aria-label="Main navigation"><a href="./#library">Pet library</a><a href="./#faq">FAQ</a><a href="#pet-chat">Ask Pet Care</a></nav>
</header>
<div class="shell">
<main id="library">
    <?php if ($article === null): ?>
    <section class="hero">
        <div><h1>Pet care<br><em>starts here.</em></h1><p>Find reliable guidance on symptoms, prevention, and daily care for dogs and cats.</p><a class="hero-action" href="#topic-search">Browse care guides ↓</a></div>
        <div class="pet-photos">
            <?php foreach ($photos as $pet => [$src, $alt]): ?>
                <a href="?category=<?= escape($pet) ?>#library"><img src="<?= escape($src) ?>" alt="<?= escape($alt) ?>" width="180" height="150"><span><?= $pet === 'dog' ? 'Dogs' : 'Cats' ?></span></a>
            <?php endforeach ?>
        </div>
    </section>
    <?php endif ?>
    <div class="library-tools" id="topic-search">
        <form action="./#library" method="get" class="search">
            <input type="hidden" name="category" value="<?= escape($category) ?>">
            <label class="sr-only" for="search">Search pet care articles</label>
            <input id="search" type="search" name="q" maxlength="120" value="<?= escape($query) ?>" placeholder="Search vomiting, fleas, checkups…">
            <button>Search</button>
        </form>
        <nav class="filters" aria-label="Article categories">
            <?php foreach ($categories as $key => $label): ?>
                <a href="?<?= escape(http_build_query(['category' => $key, 'q' => $query])) ?>#library" <?= $key === $category ? 'aria-current="true"' : '' ?>><?= escape($label) ?></a>
            <?php endforeach ?>
        </nav>
    </div>
    <?php if ($article !== null): ?>
        <article class="guide">
            <a href="?<?= escape(http_build_query(['category' => $category, 'q' => $query])) ?>#library">← Back to library</a>
            <h1><?= escape($article['title']) ?></h1>
            <nav class="contents" aria-label="Article contents">
                <?php foreach (array_keys($article['sections']) as $i => $heading): ?>
                    <a href="#section-<?= $i ?>"><?= escape($heading) ?></a>
                <?php endforeach ?>
            </nav>
            <?php $i = 0; foreach ($article['sections'] as $heading => $paragraph): ?>
                <section id="section-<?= $i++ ?>"><h2><?= escape($heading) ?></h2><p><?= escape($paragraph) ?></p></section>
            <?php endforeach ?>
            <section><h2>Reference</h2><a href="<?= escape($article['url']) ?>" target="_blank" rel="noopener noreferrer"><?= escape($article['publisher']) ?> · <?= escape($article['title']) ?> ↗</a></section>
        </article>
    <?php else: ?>
        <section aria-labelledby="topics-title">
            <h2 id="topics-title"><?= $query === '' ? 'Pet care topics' : 'Search results' ?></h2>
            <?php if ($visible === []): ?><p>No articles matched. Try a shorter search or another category.</p><?php endif ?>
            <div class="cards">
            <?php foreach ($visible as $entry): ?>
                <article class="card <?= escape($entry['category']) ?>">
                    <small><?= escape($entry['pet'] === 'any' ? 'Dogs & cats' : ($entry['pet'] === 'dog' ? 'Dogs' : 'Cats')) ?> · <?= escape($categories[$entry['category']]) ?></small>
                    <h3><a href="?<?= escape(http_build_query(['article' => $entry['id'], 'category' => $category, 'q' => $query])) ?>#library"><?= escape($entry['title']) ?></a></h3>
                    <p><?= escape($entry['note'] ?: reset($entry['sections'])) ?></p>
                    <small><?= escape($entry['publisher']) ?></small>
                </article>
            <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>
    <?php if ($article === null && $query === '' && $category === 'all'): ?>
    <section class="faq" id="faq" aria-labelledby="faq-title">
        <h2 id="faq-title">Frequently asked questions</h2>
        <?php foreach ([
            'When does my pet need urgent help?' => 'urgent-signs-any',
            'What food and water does my pet need?' => 'nutrition-and-hydration-any',
            'Which vaccinations does my pet need?' => 'vaccinations-any',
            'How do I choose a flea or tick preventive?' => 'flea-and-tick-prevention-any',
        ] as $question => $faqId):
            $faq = $articles[$faqId]; ?>
            <details><summary><?= escape($question) ?></summary>
                <p><?= escape(implode(' ', $faq['sections'])) ?></p>
                <a href="?article=<?= escape($faqId) ?>#library">Read the guide and source ↗</a>
            </details>
        <?php endforeach ?>
    </section>
    <?php endif ?>
    <footer class="credits">Photos cropped for display.
        <?php foreach ($photos as [, , $source, $author, $licenseUrl, $license]): ?>
            <a href="<?= escape($source) ?>" target="_blank" rel="noopener noreferrer"><?= escape($author) ?></a> (<a href="<?= escape($licenseUrl) ?>" target="_blank" rel="noopener noreferrer"><?= escape($license) ?></a>)
        <?php endforeach ?>
    </footer>
</main>
<aside class="chat" id="pet-chat" aria-labelledby="chat-title">
    <header class="chat-head"><h2 id="chat-title">Ask Pet Care</h2>
        <?php if ($chat !== []): ?><form method="post" action="<?= escape($pageUrl) ?>"><button class="quiet" name="reset" value="1">New chat</button></form><?php endif ?>
    </header>
    <div class="messages" aria-label="Conversation" tabindex="0">
        <?php if ($chat === []): ?>
            <p>Ask about a symptom or everyday care.</p>
            <form class="prompts" method="post" action="<?= escape($pageUrl) ?>">
                <button name="question" value="Why is my dog vomiting?">Why is my dog vomiting?</button>
                <button name="question" value="My cat scratches the sofa. What can I do?">Why does my cat scratch the sofa?</button>
            </form>
        <?php endif ?>
        <?php foreach ($chat as $i => $message): ?>
            <article <?= $i === array_key_last($chat) ? 'id="latest"' : '' ?>>
                <p class="question"><?= escape($message['question']) ?></p>
                <div class="answer"><strong>♥ Pet Care</strong>
                    <p><?= renderCitedReply($message['answer'], $message['citations'] ?? []) ?></p>
                    <?php if ($message['medical'] === 'rabies'): ?>
                        <a href="https://www.who.int/news-room/fact-sheets/detail/rabies/" target="_blank" rel="noopener noreferrer">WHO rabies guidance</a>
                    <?php elseif ($message['medical'] === true && empty($message['citations'])): ?>
                        <a href="https://www.merckvetmanual.com/multimedia/table/when-to-see-a-veterinarian" target="_blank" rel="noopener noreferrer">Merck Veterinary Manual</a>
                    <?php endif ?>
                </div>
            </article>
        <?php endforeach ?>
    </div>
    <div class="composer">
        <form method="post" action="<?= escape($pageUrl) ?>">
            <label class="sr-only" for="question">Your question</label>
            <textarea id="question" name="question" required maxlength="1000" rows="2" placeholder="Ask about your dog or cat…"></textarea>
            <button type="submit" aria-label="Send question">↑</button>
        </form>
        <?php if (getenv('OPENAI_API_KEY')): ?><p>Online search can send the question, recent replies, and pet details to a search service. Leave out personal information.</p><?php endif ?>
        <p>Enter to send · Shift+Enter for a new line</p>
    </div>
</aside>
</div>
</body>
</html>
