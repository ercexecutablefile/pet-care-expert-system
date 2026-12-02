<?php
declare(strict_types=1);

function chatReply(string $question, array &$context): array
{
    $text = strtolower(str_replace('’', "'", $question));
    $matches = static fn(string $pattern): bool => preg_match('~' . $pattern . '~', $text) === 1;
    $dog = $matches('\b(dogs?|pupp(?:y|ies))\b');
    $cat = $matches('\b(cats?|kittens?)\b');
    if ($dog xor $cat) {
        $pet = $dog ? 'dog' : 'cat';
        if (($context['pet'] ?? null) !== $pet) {
            $context = ['pet' => $pet];
        }
    } elseif ($dog && $cat) {
        $context = [];
    }

    $patterns = [
        'breathing' => "\\b(?:can(?:not|'t) breathe|(?:trouble|difficulty|struggl\w+|hard time) (?:to breathe|breathing)|gasp(?:ing|s)? for (?:air|breath)|choking)\\b",
        'collapse' => '\b(?:collaps(?:e[ds]?|ing)|unconscious|passed out|unresponsive)\b',
        'seizure' => '\bseizures?\b',
        'bleeding' => '\b(?:heavy bleeding|bleeding (?:heavily|a lot|won.t stop))\b',
        'urine' => "\\b(?:can(?:not|'t)|unable to|trying to but can(?:not|'t)) (?:pee|urinate)\b|\b(?:straining|trying) to (?:pee|urinate).{0,35}\b(?:nothing|no urine|only drops)\\b",
        'poison' => '\b(?:poison(?:ed|ing)?|(?:ate|swallowed|licked) (?:some )?(?:chocolate|rat poison|antifreeze))\b',
        'repeated_digestion' => '\b(?:repeated(?:ly)?|keeps|multiple times|several times)\b.{0,30}\b(?:vomit\w*|throwing up|diarrh(?:ea|oea))\b|\b(?:vomit\w*|throwing up|diarrh(?:ea|oea))\b.{0,30}\b(?:repeatedly|multiple times|several times|all day)\b',
        'digestion' => '\b(?:vomit\w*|throw(?:s|ing)? up|threw up|diarrh(?:ea|oea))\b',
        'cough' => '\b(?:cough\w*|sneez\w*)\b',
        'appetite' => "\\b(?:appetite|(?:won't|stopped|not|isn't|doesn't|didn't) eat(?:ing)?|refus\w* to eat)\\b",
        'itching' => '\b(?:itch\w*|scratch\w*)\b',
    ];
    // Keep urgent matches even if the species is unknown.
    $signs = array_keys(array_filter($patterns, $matches));
    if (in_array('itching', $signs, true) && $matches('\bscratch\w* (?:the |my )?(?:sofa|couch|furniture|carpet)\b')) {
        $signs = array_values(array_diff($signs, ['itching']));
    }
    if ($matches('\b(?:hasn.t|has not|not) (?:been )?(?:eaten|drunk|eating|drinking)\b.{0,35}\b(?:24 hours|a day|since yesterday|two days|2 days)\b')) {
        $signs[] = 'no_intake';
    }
    $pet = $context['pet'] ?? 'unknown';

    if ($signs !== []) {
        $result = assess($pet, $signs);
        if ($result === null) {
            return ['I couldn’t reach the rule engine. Contact a veterinarian for guidance. If your pet may be in immediate danger, seek emergency veterinary care now.', true];
        }
        $context['assessment'] = $result;
        return [formatAssessment($result), true];
    }
    if (isset($context['assessment']) && $matches('^(?:why\b|is (?:it|that) (?:bad|serious|urgent)|can (?:i|it) wait|what (?:do i do|should i do|now))')) {
        return [formatAssessment($context['assessment']), true];
    }

    if ($matches('\b(?:sofa|couch|furniture|scratching post)\b') && ($pet === 'cat' || $matches('\bscratch\w*\b'))) {
        return ["Scratching is a normal cat behavior. It helps cats stretch and mark their space.\n\nTry putting a sturdy scratching post next to the spot your cat uses. Offer a horizontal scratcher too if they prefer scratching flat surfaces, and reward them when they use it.", false];
    }
    if ($matches('\b(?:train\w*|teach|sit|reward\w*)\b') && $pet === 'dog') {
        return ["For a cue like “sit,” reward your dog as soon as they sit. Start somewhere quiet with short practice sessions, then try the same cue with more distractions once it’s familiar.\n\nWhat would you like to teach your dog?", false];
    }
    if ($matches('\b(?:play\w*|bored\w*|enrichment|toys?)\b')) {
        if ($pet === 'cat') {
            return ["Try playing with a wand toy and moving it like prey so your cat can stalk, chase, and pounce. Give them chances to catch it, then put the toy away when play ends.", false];
        }
        if ($pet === 'dog') {
            return ["Try a sniffing game. Hide a few pieces of your dog’s regular kibble around a room and let them find it. Start with easy hiding spots and make them harder as your dog learns.", false];
        }
        return ['Is this for a dog or a cat? I can suggest a game for either.', false];
    }
    return ["I don’t have a reliable answer for that question yet. I can help with common signs like vomiting, itching, trouble breathing, or changes in appetite, plus basic play, training, and scratching questions.\n\nIf your pet is unwell, tell me whether it’s a dog or cat, what you observed, and when it started. If you’re worried about a new or worsening sign, contact a veterinarian.", false];
}

function formatAssessment(array $result): string
{
    $reply = $result['title'] . ".\n\n" . $result['advice'];
    if ($result['reasons'] !== []) {
        $reply .= "\n\nWhy: " . implode(' ', $result['reasons']);
    }
    return $reply;
}
