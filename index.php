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
    $command = [$exe, '-q', '-s', __DIR__ . '/rules.pl', '--', $pet, ...$signs];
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

require __DIR__ . '/chat.php';
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reset'])) {
        unset($_SESSION['chat'], $_SESSION['context']);
    } elseif (isset($_POST['question']) && is_string($_POST['question'])) {
        $question = trim($_POST['question']);
        if ($question !== '' && strlen($question) <= 4000) {
            $context = $_SESSION['context'] ?? [];
            $reply = chatReply($question, $context);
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
    header('Location: ./#latest', true, 303);
    exit;
}
$chat = $_SESSION['chat'] ?? [];
session_write_close();
$prompts = ['Why is my dog vomiting?', 'My cat can’t pee. What should I do?', 'Why does my cat scratch the sofa?', 'How do I teach my dog to sit?'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pet Care Expert System</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="./"><span aria-hidden="true">♥</span> Pet Care</a>
        <form method="post"><button class="new" name="reset" value="1">＋ New chat</button></form>
        <p>Ask about your dog or cat. Follow up in the same chat, or start a new one for another pet.</p>
        <details>
            <summary>Veterinary references</summary>
            <ul>
            <?php foreach (veterinaryLibrary() as $entry): ?>
                <li><a href="<?= escape($entry['url']) ?>" target="_blank" rel="noopener noreferrer"><?= escape($entry['title']) ?> ↗</a></li>
            <?php endforeach ?>
            </ul>
        </details>
    </aside>
    <main>
        <header>Pet Care Expert System</header>
        <?php if ($chat === []): ?>
        <section class="welcome" id="latest">
            <span class="mark" aria-hidden="true">♥</span>
            <h1>What’s on your pet’s mind?</h1>
            <p>Ask about a symptom, a behavior, or everyday care.</p>
            <form class="prompts" method="post" aria-label="Example questions">
                <?php foreach ($prompts as $prompt): ?>
                    <button name="question" value="<?= escape($prompt) ?>"><?= escape($prompt) ?> <span aria-hidden="true">↗</span></button>
                <?php endforeach ?>
            </form>
        </section>
        <?php else: ?>
        <section class="messages" aria-label="Conversation">
            <?php foreach ($chat as $i => $message): ?>
                <article <?= $i === array_key_last($chat) ? 'id="latest"' : '' ?>>
                    <p class="question"><?= escape($message['question']) ?></p>
                    <div class="answer"><strong>♥ Pet Care</strong>
                        <p><?= renderCitedReply($message['answer'], $message['citations'] ?? []) ?></p>
                        <?php if ($message['medical'] === 'rabies'): ?>
                            <a href="https://www.who.int/news-room/fact-sheets/detail/rabies/">WHO rabies guidance</a>
                        <?php elseif ($message['medical'] === true && empty($message['citations'])): ?>
                            <a href="https://www.merckvetmanual.com/multimedia/table/when-to-see-a-veterinarian">Merck Veterinary Manual</a>
                        <?php endif ?>
                    </div>
                </article>
            <?php endforeach ?>
        </section>
        <?php endif ?>
        <div class="composer">
            <form method="post">
                <label for="question" class="sr-only">Your question</label>
                <textarea id="question" name="question" required maxlength="1000" rows="2" placeholder="Ask about your dog or cat…"></textarea>
                <button class="send" type="submit" aria-label="Send question">↑</button>
            </form>
            <?php if (getenv('OPENAI_API_KEY')): ?><p>Online fallback sends the current question and pet details to a search service. Leave out personal information.</p><?php endif ?>
            <p>For guidance only. A veterinarian can diagnose illness and recommend treatment.</p>
        </div>
    </main>
</div>
</body>
</html>
