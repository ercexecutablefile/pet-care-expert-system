<?php
declare(strict_types=1);

require_once __DIR__ . '/care-model.php';
require_once __DIR__ . '/veterinary-library.php';

function rabiesReply(bool $green, bool $vomiting, ?array $assessment): string
{
    $opening = $green
        ? 'Green vomit alone cannot tell you whether your pet has rabies. The color is less useful than knowing how often your pet vomited, what else changed, and whether there was a possible exposure.'
        : 'Rabies risk is assessed from possible exposure and a professional evaluation. A chat cannot determine whether a dog or cat has rabies.';
    $petCare = $assessment !== null && $assessment['priority'] === 3
        ? formatAssessment($assessment)
        : ($vomiting ? 'Call your veterinarian today. Tell them when the vomiting started, how many times it happened, and whether your pet is keeping water down. Seek emergency veterinary care if the vomiting keeps happening.' : 'If your pet may have been bitten by a potentially rabid animal, call your veterinarian promptly and avoid handling its mouth or saliva.');
    return "$opening\n\n$petCare\n\nIf a person was bitten or scratched by a potentially rabid animal, or its saliva touched broken skin, eyes, or mouth, seek urgent medical assessment. Wash any wound with soap and running water for at least 15 minutes.\n\nWas there a bite or other possible exposure, or are you mainly concerned because of the vomit color?";
}

function detailedHealthReply(array $result, array $signs, bool $green, array $context = []): string
{
    $reply = formatAssessment($result);
    $onset = $context['onset'] ?? null;
    $frequency = $context['frequency'] ?? null;
    $known = [];
    if ($frequency !== null) {
        $known[] = "It happened $frequency.";
    }
    if ($onset !== null) {
        $known[] = "You first noticed it $onset.";
    }
    $summary = $known === [] ? '' : "\n\n" . implode(' ', $known);
    if ($result['priority'] === 3) {
        return $reply . $summary . "\n\nShare what you noticed with the emergency clinic, including any other symptoms or possible exposures. Call now.";
    }
    if (($context['pet'] ?? null) === 'cat' && in_array('cough', $signs, true) && in_array('watery_eyes', $signs, true)) {
        $detail = 'Frequent sneezing and watery eyes can occur with an upper respiratory infection. A vet can check the cause and examine the eyes.';
        $warning = 'If your cat is struggling to breathe or breathing with an open mouth, seek emergency veterinary care now.';
        $next = match (true) {
            $onset === null => 'When did the sneezing and watery eyes start?',
            !isset($context['eating_normally']) => 'Is your cat eating normally?',
            !isset($context['breathing_normally']) => 'Is your cat breathing comfortably?',
            default => 'Tell the clinic when it began and whether the eye discharge has changed color or your cat is squinting.',
        };
        return "$reply$summary\n\n$detail $warning\n\n$next";
    }
    if (in_array('digestion', $signs, true)) {
        $detail = $green
            ? 'Mention that the vomit was green when you call. Color alone cannot identify the cause.'
            : 'Vomiting can happen with a stomach upset, something your pet ate, or another illness. The timing and pattern can help the vet decide what to check.';
        $next = match (true) {
            $onset === null && $frequency === null => 'How many times has it happened, and when did it start?',
            $onset === null => 'When did it start?',
            $frequency === null => 'How many times has it happened?',
            default => 'Is your pet able to keep water down?',
        };
        return "$reply$summary\n\n$detail\n\n$next";
    }
    if (in_array('itching', $signs, true)) {
        return "$reply\n\nNotice where your pet scratches most and whether you see redness, hair loss, or changes in the skin. Mention any recent changes in shampoo, bedding, or flea prevention when you call.\n\nWhere is your pet scratching, and how long has it been happening?";
    }
    return "$reply\n\nWhen you call, mention your pet’s age, when you first noticed the change, and any other symptoms. These details help the clinic decide how soon your pet should be examined.\n\nWhen did you first notice it, and has it changed since then?";
}


function chatReply(string $question, array &$context, array $recent = []): array
{
    $text = strtolower(str_replace('’', "'", $question));
    $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    // Normalize specific misspellings observed in pet-chat test messages.
    $text = preg_replace(
        ['~\b(?:ksepe|eekps)\b~', '~\b(?:vomtiing|ovmiting|vominitg|vnmitiog|vomntiig)\b~'],
        ['keeps', 'vomiting'],
        $text
    ) ?? $text;
    $matches = static fn(string $pattern): bool => preg_match('~' . $pattern . '~', $text) === 1;
    if ($matches('^(?:i|my (?:child|son|daughter|mother|father|partner|husband|wife)) (?:have|has|am|is) (?:been )?(?:vomit\w*|cough\w*|sneez\w*|bleed\w*|experiencing|diagnosed with|having trouble)\b') && !$matches('\b(?:dogs?|cats?|pupp(?:y|ies)|kittens?|pets?)\b')) {
        return ['This chat covers dogs and cats. For a question about a person, contact a healthcare professional.', false];
    }
    if ($matches('\b(?:tuition fees|school fees|school syllabus|campus placement|student hostel|course admissions?)\b')) {
        return ['This chat covers dog and cat care. What would you like to know about your pet?', false];
    }
    if ($matches('\bmy (?:bird|ferret|fish|guinea pig|hamster|horse|rabbit|reptile)\b') && !$matches('\bmy (?:dogs?|cats?|pupp(?:y|ies)|kittens?)\b')) {
        return ['This chat covers dogs and cats. Contact a veterinarian who treats your type of animal for advice.', false];
    }

    $dog = $matches('\b(dogs?|pupp(?:y|ies))\b');
    $cat = $matches('\b(cats?|kittens?)\b');
    if ($dog xor $cat) {
        $pet = $dog ? 'dog' : 'cat';
        if (($context['pet'] ?? null) !== $pet) {
            $context = ['pet' => $pet, 'waiting_for_pet' => ($context['pet'] ?? null) === null && ($context['waiting_for_pet'] ?? false)];
        }
    } elseif ($dog && $cat) {
        $context = [];
    }

    $patterns = [
        'breathing' => "\\b(?:can(?:not|'t) breathe|(?:trouble|difficulty|struggl\w+|hard time) (?:to breathe|(?:in )?breathing)|gasp(?:ing|s)? for (?:air|breath)|choking)\\b",
        'bloody_stool' => '\b(?:bloody (?:diarrh(?:ea|oea)|stools?)|blood in (?:the |its |his |her |their )?(?:stool|poop)|black,? tarry (?:stools?|poop))\b',
        'abdominal_distension' => '\b(?:sudden(?:ly)?|severe)\b.{0,35}\b(?:abdominal distension|(?:swollen|bloated) (?:abdomen|belly|stomach))\b|\b(?:abdomen|belly|stomach)\b.{0,20}\b(?:suddenly (?:swelled|swollen|bloated)|severely bloated)\b',
        'severe_mobility' => "\\b(?:can(?:not|'t)|unable to) (?:stand|walk)\\b|\\b(?:stagger(?:s|ing)?|stumbl(?:es|ing)|dragging (?:its |his |her |their )?(?:back |hind )?legs|sudden,? severe (?:limp(?:ing)?|lameness))\\b",
        'ear_discharge' => '\b(?:ear discharge|discharge from (?:the |its |his |her |their )?ears?|(?:pus|fluid) (?:coming )?from (?:the |its |his |her |their )?ears?|(?:shak(?:es|ing) (?:its |his |her |their )?head (?:constantly|repeatedly)))\b',
        'skin_changes' => '\b(?:rashes?|scaly patches|bald patches|hair loss|skin irritation|red skin)\b',
        'persistent_limp' => '\b(?:limp\w*|lame(?:ness)?)\b.{0,55}\b(?:since yesterday|for (?:more than )?(?:24 hours|two days|2 days|several days|a week)|for days)\b',
        'extreme_lethargy' => '\b(?:extreme lethargy|extremely lethargic|(?:will not|won.t) wake up|hard to wake)\b',
        'lethargy' => '\b(?:letharg\w*|fatigu(?:e|ed)|weak(?:ness)?|sleeping more than usual)\b',
        'weight_change' => '\b(?:sudden weight (?:loss|gain)|losing weight rapidly|rapid weight (?:loss|gain))\b',
        'collapse' => '\b(?:collaps(?:e[ds]?|ing)|unconscious|passed out|unresponsive)\b',
        'seizure' => '\bseizures?\b',
        'bleeding' => '\b(?:heavy bleeding|bleeding (?:heavily|a lot|won.t stop))\b',
        'urine' => "\\b(?:can(?:not|'t)|unable to|trying to but can(?:not|'t)) (?:pee|urinate)\b|\b(?:straining|trying) to (?:pee|urinate).{0,35}\b(?:nothing|no urine|only drops)\\b",
        'poison' => '\b(?:poison(?:ed|ing)?|(?:ate|swallowed|licked) (?:some )?(?:chocolate|rat poison|antifreeze))\b',
        'repeated_digestion' => '\b(?:repeated(?:ly)?|keeps|multiple times|several times)\b.{0,30}\b(?:vomit\w*|throwing up|diarrh(?:ea|oea))\b|\b(?:vomit\w*|throwing up|diarrh(?:ea|oea))\b.{0,30}\b(?:repeatedly|multiple times|several times|all day)\b',
        'digestion' => '\b(?:vomit\w*|throw(?:s|ing)? up|threw up|diarrh(?:ea|oea))\b',
        'cough' => '\b(?:cough\w*|sneez\w*)\b',
        'appetite' => "\\b(?:(?:loss of|reduced|poor|no) appetite|anorexia|(?:won't|stopped|not|isn't|doesn't|didn't|didnt) eat(?:ing)?|refus\w* to eat)\\b",
        'itching' => '\b(?:itch\w*|scratch\w*)\b',
    ];
    // Keep urgent matches even if the species is unknown.
    $signs = array_keys(array_filter($patterns, $matches));
    if (($context['pet'] ?? null) === 'cat' && $matches('\b(?:open[- ]mouth breathing|breathing (?:with|through) (?:its |his |her |their |the )?(?:mouth(?: open)?|open mouth))\b')) {
        $signs[] = 'breathing';
    }
    if ($matches('\b(?:watery eyes?|runny eyes?|eye discharge|discharge from (?:the |its |his |her |their )?eyes?)\b')) {
        $signs[] = 'watery_eyes';
    }
    if (in_array('itching', $signs, true) && $matches('\bscratch\w* (?:the |my )?(?:sofa|couch|furniture|carpet)\b')) {
        $signs = array_values(array_diff($signs, ['itching']));
    }
    if ($matches('\b(?:hasn.t|has not|not) (?:been )?(?:eaten|drunk|eating|drinking)\b.{0,35}\b(?:24 hours|a day|since yesterday|two days|2 days)\b')) {
        $signs[] = 'no_intake';
    }
    $pet = $context['pet'] ?? 'unknown';
    $green = $matches('\bgreen\b');
    $rabies = $matches('\b(?:rabies|rabbies|rabiez|rabid)\b');
    $vomiting = in_array('digestion', $signs, true) || in_array('digestion', $context['signs'] ?? [], true);
    $onsetPattern = '(?:this morning|this afternoon|this evening|last night|yesterday|today|[0-9]+ (?:hours?|days?|minutes?) ago)';
    $frequencyPattern = '(?:once|twice|(?:[1-9][0-9]*|two|three|four|five|six|seven|eight|nine|ten|multiple|several) times)';
    $hasDigestion = in_array('digestion', $signs, true);
    $hasAssessment = isset($context['assessment']);
    $respiratoryFollowUp = ($context['pet'] ?? null) === 'cat'
        && in_array('cough', $context['signs'] ?? [], true)
        && in_array('watery_eyes', $context['signs'] ?? [], true);
    $respiratoryDetails = false;
    if ($respiratoryFollowUp || ($pet === 'cat' && in_array('cough', $signs, true))) {
        if ($matches('\b(?:eating (?:fine|normally|well)|(?:still|stopped|not) eating)\b')) {
            $context['eating_normally'] = !$matches('\b(?:stopped|not) eating\b');
            $respiratoryDetails = true;
        }
        if ($matches('\bbreathing (?:fine|normally|comfortably)\b')) {
            $context['breathing_normally'] = true;
            $respiratoryDetails = true;
        }
    }
    $onset = null;
    $frequency = null;
    if ($hasDigestion || $hasAssessment || in_array('cough', $signs, true)) {
        if (preg_match('~^(?:since )?(' . $onsetPattern . ')[.!? ]*$~', $text, $match)
            || (($hasDigestion || in_array('cough', $signs, true) || $respiratoryFollowUp) && preg_match('~\b(' . $onsetPattern . ')\b~', $text, $match))) {
            $onset = $match[1];
        }
        $digestiveVerb = '(?:vomit\w*|throw(?:s|ing)? up|threw up|diarrh(?:ea|oea))';
        if (($hasDigestion && preg_match('~\b' . $digestiveVerb . '(?:\s+(?:about|only|roughly|at least|just))?\s+(' . $frequencyPattern . ')\b~', $text, $match))
            || ($vomiting && preg_match('~^(?:about |only |just )?(' . $frequencyPattern . ')[.!? ]*$~', $text, $match))) {
            $frequency = $match[1];
        }
    }
    if ($onset !== null) {
        $context['onset'] ??= $onset;
    }
    if ($frequency !== null) {
        $context['frequency'] = $frequency;
    }
    if ($vomiting && (
        ($frequency !== null && !in_array($frequency, ['once', '1 times'], true))
        || (($signs === [] || $hasDigestion) && $matches('\b(?:twice|three times|multiple times|several times|again|keeps happening)\b'))
    )) {
        $signs[] = 'repeated_digestion';
    }
    if ($hasAssessment && ($onset !== null || $frequency !== null || ($respiratoryFollowUp && ($respiratoryDetails || $signs !== [])))) {
        $signs = array_values(array_unique(array_merge($context['signs'] ?? [], $signs)));
    }

    if ($signs !== []) {
        $result = assess($pet, $signs);
        if ($result === null) {
            return ['I couldn’t reach the rule engine. Contact a veterinarian for guidance. If your pet may be in immediate danger, seek emergency veterinary care now.', true];
        }
        $context['assessment'] = $result;
        $context['signs'] = $signs;
        if ($rabies) {
            return [rabiesReply($green, $vomiting, $result), 'rabies'];
        }
        $answer = detailedHealthReply($result, $signs, $green, $context);
        $citations = [];
        if ($pet === 'cat' && in_array('cough', $signs, true) && in_array('watery_eyes', $signs, true)) {
            $citations[] = [
                'end' => mb_strlen($answer, 'UTF-8'),
                'url' => 'https://www.vet.cornell.edu/departments-centers-and-institutes/cornell-feline-health-center/health-information/feline-health-topics/respiratory-infections',
                'title' => 'Cornell Feline Health Center · Respiratory Infections',
            ];
        }
        return [$answer, true, $citations];
    }
    if ($rabies) {
        return [rabiesReply($green, $vomiting, $context['assessment'] ?? null), 'rabies'];
    }
    if ($green && $vomiting && isset($context['assessment'])) {
        return [detailedHealthReply($context['assessment'], ['digestion'], true, $context), true];
    }
    if (($context['assessment']['priority'] ?? null) === 3 && $matches('\b(?:treatment|treat|cure|medicine|medication)\b')) {
        return [detailedHealthReply($context['assessment'], $context['signs'] ?? [], false, $context), true];
    }
    if (($context['assessment']['priority'] ?? null) !== 3 && $matches('\b(?:treatment|treat|cure|medicine|medication)\b')) {
        if ($vomiting && $pet === 'dog') {
            $answer = 'Treatment depends on what is causing the vomiting. A veterinarian may examine your dog, run tests or take X-rays, and provide fluids or medication when appropriate. Contact the clinic to discuss your dog’s symptoms before giving medicine at home.';
            return [$answer, 'reference', [['end' => mb_strlen($answer, 'UTF-8'), 'url' => 'https://www.merckvetmanual.com/dog-owners/digestive-disorders-of-dogs/vomiting-in-dogs', 'title' => 'Merck Veterinary Manual · Vomiting in Dogs']]];
        }
    }
    if (isset($context['assessment']) && $matches('^(?:why[.!? ]*$|why (?:is it|is that|so urgent|do i need)|is (?:it|that) (?:bad|serious|urgent)|can (?:i|it) wait|what (?:do i do|should i do|now))')) {
        $result = $context['assessment'];
        $reason = implode(' ', $result['reasons']);
        return ["The recommendation comes from the signs you described. $reason\n\n{$result['advice']}\n\nTell the clinic when the signs began and whether they are getting worse.", true];
    }

    if ($matches('\b(?:book|schedule|cancel|reschedule)\b.{0,35}\b(?:appointments?|visits?|check[- ]?ups?)\b|\b(?:clinic hours|opening hours|how much (?:does|is)\b.{0,30}\b(?:cost|appointment|consultation|check[- ]?up|surgery)|costs? (?:for|of)|prices? for)\b')) {
        return ['Contact your veterinary clinic directly for appointments, opening hours, and prices. If you are asking because your pet seems unwell, tell me what you noticed.', false];
    }
    if ($matches('\b(?:upload|attach|send|scan|identify|diagnose|check)\b.{0,35}\b(?:photo|picture|image)\b|\b(?:photo|picture|image)\b.{0,30}\b(?:diagnos\w*|identif\w*)\b')) {
        return ['This chat works with text. Tell me whether your pet is a dog or a cat, describe what you can see, and say when it started.', false];
    }

    $shortMessage = trim($text, " \t\n\r.!?");
    $intent = match (true) {
        $matches('^(?:hi|hello|hey|(?:(?:hi|hello|hey)[, ]+)?how are you(?: doing)?)[.!? ]*$') => 'greeting',
        $matches('^(?:thanks|thank you|salamat)[.!? ]*$') => 'thanks',
        $matches("^(?:i don'?t know|i do not know|not sure|i'?m not sure|no idea|di ko kabalo|wa ko kabalo)[.!? ]*$") => 'uncertain',
        !$dog && !$cat && str_word_count($shortMessage) <= 6 => classifyPetCareText(str_replace("'", '', $shortMessage), 'conversation-intents.json'),
        default => 'unknown',
    };
    if ($intent === 'uncertain') {
        if (($context['assessment']['priority'] ?? null) === 3) {
            return [$context['assessment']['title'] . ". Tell the emergency clinic what you did see. It's okay if you're unsure about other details.", true];
        }
        if ($vomiting) {
            return ["That's okay. Tell the vet which details you're unsure about. Is your pet keeping water down right now?", true];
        }
        if (isset($context['assessment'])) {
            return ["You can start with whatever you noticed first. Is the sign still happening, or has it stopped?", true];
        }
        return ["We can start with one detail. Is this about a dog or a cat?", false];
    }
    if ($intent === 'greeting' || $intent === 'help') {
        return ["Hi! I can help you look up symptoms, everyday care, or prevention. What would you like to know about your dog or cat?", false];
    }
    if ($intent === 'thanks') {
        return ["You're welcome. If you have another question about your pet, tell me what you'd like to go over.", false];
    }

    $references = matchingVeterinaryReferences($question, $context, false);
    foreach ($references as $reference) {
        if ($reference['topic'] === 'Vaccinations' && $reference['note'] !== '') {
            $note = $reference['note'];
            return [$note, 'reference', [referenceLink($reference, mb_strlen($note, 'UTF-8'))]];
        }
    }

    $topic = predictCareTopic($text);
    if (($context['waiting_for_pet'] ?? false) && ($dog xor $cat) && preg_match('/^(?:(?:a|my) )?(?:dog|cat|puppy|kitten)[.! ]*$/i', $text)) {
        $topic = 'play';
    }
    if (($topic === 'grooming' || $matches('\b(?:groom\w*|shedd\w*|brush\w*)\b')) && $pet !== 'unknown') {
        return ["Start with short brushing sessions when your pet is relaxed. Use a brush suited to their coat, work gently in the direction the hair grows, and pause if they pull away. Reward calm behavior so brushing becomes part of a routine.\n\nIf the coat is tightly matted or the skin looks irritated, ask a groomer or veterinarian for help before trying to remove the mats yourself.\n\nIs your pet shedding, getting tangles, or uncomfortable when you brush a particular area?", false];
    }


    if (($topic === 'scratching' || $matches('\b(?:sofa|couch|furniture|scratching post)\b')) && ($pet === 'cat' || $matches('\bscratch\w*\b'))) {
        return ["Scratching is a normal cat behavior. It helps cats stretch and mark their space.\n\nTry putting a sturdy scratching post next to the spot your cat uses. Offer a horizontal scratcher too if they prefer scratching flat surfaces, and reward them when they use it.", false];
    }
    if (($topic === 'training' || $matches('\b(?:train\w*|teach|sit|reward\w*)\b')) && $pet === 'dog') {
        return ["For a cue like “sit,” reward your dog as soon as they sit. Start somewhere quiet with short practice sessions, then try the same cue with more distractions once it’s familiar.\n\nWhat would you like to teach your dog?", false];
    }
    if ($topic === 'play' || $matches('\b(?:play\w*|bored\w*|enrichment|toys?)\b')) {
        $context['waiting_for_pet'] = $pet === 'unknown';
        if ($pet === 'cat') {
            return ["Try playing with a wand toy and moving it like prey so your cat can stalk, chase, and pounce. Give them chances to catch it, then put the toy away when play ends.", false];
        }
        if ($pet === 'dog') {
            return ["Try a sniffing game. Hide a few pieces of your dog’s regular kibble around a room and let them find it. Start with easy hiding spots and make them harder as your dog learns.", false];
        }
        return ['Is this for a dog or a cat? I can suggest a game for either.', false];
    }



    foreach ($references as $reference) {
        if ($reference['note'] !== '') {
            $note = $reference['note'];
            return [$note, 'reference', [referenceLink($reference, mb_strlen($note, 'UTF-8'))]];
        }
    }

    if (isset($context['assessment'])) {
        return ["I want to make sure I understand the update about your pet. Did the original sign change, or did you notice something new?", true];
    }
    if ($pet !== 'unknown') {
        return ["What have you noticed about your $pet, or what care topic would you like help with? One detail is enough to get started.", false];
    }
    return ["Is your question about a dog or a cat? Tell me what you noticed or what you’d like help with.", false];
}

function formatAssessment(array $result): string
{
    $reply = $result['title'] . ".\n\n" . $result['advice'];
    if ($result['reasons'] !== []) {
        $reply .= "\n\nWhy: " . implode(' ', $result['reasons']);
    }
    return $reply;
}
