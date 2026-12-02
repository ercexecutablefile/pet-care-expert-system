<?php
declare(strict_types=1);

function petArticles(): array
{
    $articles = [];
    foreach (veterinaryLibrary() as $entry) {
        $id = strtolower(preg_replace('/[^a-zA-Z]+/', '-', $entry['topic'])) . '-' . $entry['pet'];
        $entry['id'] = $id;
        $entry['category'] ??= match ($entry['topic']) {
            'Urgent signs', 'Emergency first aid', 'Rabies exposure' => 'emergency',
            'Scratching furniture', 'Routine checkups' => 'care',
            default => 'health',
        };
        $entry['sections'] ??= match ($entry['topic']) {
            'Urgent signs' => [
                'When to act' => 'Seek emergency veterinary care for trouble breathing, heavy bleeding, collapse, seizures, or straining without passing urine.',
                'What to tell the clinic' => 'Describe when it started, how signs changed, and any recent injuries or possible exposures.',
            ],
            'Emergency first aid' => [
                'First step' => 'Call the nearest available emergency veterinarian as soon as you suspect poisoning, severe injury, or difficulty breathing.',
                'Suspected poisoning' => 'Tell the clinic what your pet may have swallowed or touched and when it happened. Follow their instructions before trying first aid.',
            ],
            'Rabies exposure' => [
                'Possible exposure' => 'Contact a veterinarian if your pet may have been bitten by an animal with rabies.',
                'If someone was bitten' => 'Wash the wound with soap and running water for at least 15 minutes and seek urgent medical assessment for rabies prevention.',
            ],
            'Vomiting' => [
                'What to look for' => $entry['pet'] === 'dog'
                    ? 'Note the number of episodes, their timing, and whether you saw blood or unusual material. Tell the veterinarian about possible access to garbage or harmful substances.'
                    : 'Note how often it happens and whether your cat is eating, drinking, and using the litter box normally. Mention blood, weakness, or diarrhea to your vet.',
                'What to do' => $entry['note'],
            ],
            'Urinary signs' => [
                'What to look for' => 'Watch for frequent litter box visits, crying during urination, or blood in the urine.',
                'What to do' => $entry['note'],
            ],
            'Fleas' => [
                'What to look for' => 'Fleas can be difficult to see. If your cat is persistently scratching, ask your vet to check for fleas and other causes of skin irritation.',
                'What to do' => $entry['note'],
            ],
            'Ear problems' => [
                'What to look for' => 'Changes you may notice include repeated head shaking, scratching around the ear, odor, or discharge.',
                'What to do' => $entry['note'],
            ],
            'Scratching furniture' => [
                'Why cats scratch' => 'Scratching leaves visual and scent marks and helps condition the claws.',
                'What to try' => $entry['note'],
            ],
            default => ['What to discuss at a checkup' => $entry['note']],
        };
        $articles[$id] = $entry;
    }
    return $articles;
}
