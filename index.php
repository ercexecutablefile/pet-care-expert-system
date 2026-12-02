<?php
declare(strict_types=1);

$groups = [
    'Urgent signs' => [
        'breathing' => 'Trouble breathing',
        'collapse' => 'Collapse or loss of consciousness',
        'seizure' => 'Seizure',
        'bleeding' => 'Heavy bleeding',
        'urine' => 'Straining with little or no urine',
        'poison' => 'Possible poisoning',
    ],
    'Other signs' => [
        'digestion' => 'Vomiting or diarrhea for more than 24 hours',
        'cough' => 'Persistent coughing or sneezing',
        'appetite' => 'Reduced appetite',
        'itching' => 'Persistent itching or scratching',
        'other' => 'A sign not listed here',
    ],
];
$pet = '';
$selected = [];
$result = null;
$error = '';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowedSigns = $groups['Urgent signs'] + $groups['Other signs'];
    $petInput = $_POST['pet'] ?? '';
    $signInput = $_POST['signs'] ?? [];
    $pet = in_array($petInput, ['dog', 'cat'], true) ? $petInput : '';
    if (is_array($signInput)) {
        foreach ($signInput as $sign) {
            if (is_string($sign) && isset($allowedSigns[$sign])) {
                $selected[$sign] = $sign;
            }
        }
    }
    if ($pet === '' || $selected === []) {
        $error = 'Choose a dog or cat and select at least one sign.';
    } else {
        $result = assess($pet, array_values($selected));
        if ($result === null) {
            $error = 'The checker is unavailable. Contact a veterinarian for guidance.';
        }
    }
}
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
<header class="top wrap">
    <a class="brand" href="./"><span aria-hidden="true">♥</span> Pet Care Expert System</a>
    <nav aria-label="Main navigation"><a href="#check">Symptom checker</a><a href="#about">About</a></nav>
</header>
<main class="wrap">
<section class="hero">
    <div class="intro">
        <h1>What’s wrong<br>with <em>your pet?</em></h1>
        <p>Choose your pet and the signs you’ve noticed. Get a recommended next step and see why it was suggested.</p>
        <a class="button" href="#check">Check symptoms <span aria-hidden="true">↗</span></a>
    </div>
    <div class="illustration" aria-hidden="true">
        <span class="sparkle first">✦</span><span class="sparkle second">✧</span>
        <span class="animal dog">🐶</span><span class="animal cat">🐱</span>
        <span class="heart">♥</span>
    </div>
</section>
<aside class="notice"><strong>Urgent signs?</strong> If your pet is struggling to breathe, has collapsed, or is bleeding heavily, seek emergency veterinary care now.</aside>
<div class="workspace" id="check">
<form class="card form" method="post" action="#result">
    <h2>Symptom checker</h2>
    <fieldset>
        <legend>Which pet needs help?</legend>
        <div class="pets">
        <?php foreach (['dog' => '🐶', 'cat' => '🐱'] as $value => $icon): ?>
            <label><input type="radio" required name="pet" value="<?= escape($value) ?>" <?= $pet === $value ? 'checked' : '' ?>><span aria-hidden="true"><?= escape($icon) ?></span> <?= escape(ucfirst($value)) ?></label>
        <?php endforeach ?>
        </div>
    </fieldset>
    <?php foreach ($groups as $label => $signs): ?>
        <fieldset>
            <legend><?= escape($label) ?></legend>
            <div class="signs">
            <?php foreach ($signs as $value => $text): ?>
                <label><input type="checkbox" name="signs[]" value="<?= escape($value) ?>" <?= isset($selected[$value]) ? 'checked' : '' ?>> <?= escape($text) ?></label>
            <?php endforeach ?>
            </div>
        </fieldset>
    <?php endforeach ?>
    <div class="actions"><button class="button">Get recommendation</button><a href="./#check">Clear</a></div>
</form>
<section class="card result" id="result" aria-label="Recommendation">
    <h2>Recommended next step</h2>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= escape($error) ?></p>
    <?php elseif ($result !== null): ?>
        <h3 class="priority level-<?= (int) $result['priority'] ?>"><?= escape($result['title']) ?></h3>
        <p><?= escape($result['advice']) ?></p>
        <?php if ($result['reasons'] !== []): ?>
            <h3>Why this was suggested</h3>
            <ul><?php foreach ($result['reasons'] as $reason): ?><li><?= escape($reason) ?></li><?php endforeach ?></ul>
        <?php endif ?>
    <?php else: ?>
        <p>Your recommendation will appear here after you select your pet’s symptoms.</p>
    <?php endif ?>
    <p class="boundary">For guidance only. A veterinarian can examine your pet, diagnose the problem, and recommend treatment.</p>
</section>
</div>
<section class="card about" id="about">
    <h2>How it works</h2>
    <p>SWI-Prolog checks your selected signs against veterinary guidance. When several signs match, the most urgent one determines the recommendation.</p>
    <a href="https://www.merckvetmanual.com/multimedia/table/when-to-see-a-veterinarian">Source: Merck Veterinary Manual</a>
</section>
</main>
<footer class="wrap">IT405 Logic Programming</footer>
</body>
</html>
