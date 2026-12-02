<?php
declare(strict_types=1);

function veterinaryLibrary(): array
{
    $cornell = 'https://www.vet.cornell.edu/departments-centers-and-institutes/cornell-feline-health-center/health-information/feline-health-topics/';
    $merck = 'https://www.merckvetmanual.com/';
    return [
        ['topic' => 'Urgent signs', 'pet' => 'any', 'match' => '', 'signs' => ['breathing', 'collapse', 'seizure', 'bleeding', 'repeated_digestion', 'no_intake', 'appetite', 'cough', 'itching', 'digestion', 'urine'], 'publisher' => 'Merck Veterinary Manual', 'title' => 'When to See a Veterinarian', 'url' => $merck . 'multimedia/table/when-to-see-a-veterinarian', 'note' => ''],
        ['topic' => 'Emergency first aid', 'pet' => 'any', 'match' => '', 'signs' => ['poison', 'breathing', 'collapse', 'seizure', 'bleeding'], 'publisher' => 'AVMA', 'title' => 'First Aid Tips for Pet Owners', 'url' => 'https://avma.org/resources/pet-owners/emergencycare/13-animal-emergencies-require-immediate-veterinary-consultation-andor-care', 'note' => ''],
        ['topic' => 'Vomiting', 'pet' => 'dog', 'match' => '', 'signs' => ['digestion', 'repeated_digestion'], 'publisher' => 'Merck Veterinary Manual', 'title' => 'Vomiting in Dogs', 'url' => $merck . 'dog-owners/digestive-disorders-of-dogs/vomiting-in-dogs', 'note' => 'Tell the clinic if your dog may have eaten something unusual. Depending on the exam, a veterinarian may check for dehydration or recommend tests or X-rays.'],
        ['topic' => 'Vomiting', 'pet' => 'cat', 'match' => '', 'signs' => ['digestion', 'repeated_digestion'], 'publisher' => 'Cornell Feline Health Center', 'title' => 'Vomiting in Cats', 'url' => $cornell . 'vomiting', 'note' => 'Tell your vet about any changes in appetite, energy, thirst, or litter box habits along with the vomiting.'],
        ['topic' => 'Urinary signs', 'pet' => 'cat', 'match' => '\b(?:blood in (?:the |its |his |her )?(?:urine|pee)|bloody urine|painful urination)\b', 'signs' => ['urine'], 'publisher' => 'Cornell Feline Health Center', 'title' => 'Feline Lower Urinary Tract Disease', 'url' => $cornell . 'feline-lower-urinary-tract-disease', 'note' => 'Contact a veterinarian promptly about painful or bloody urination. If your cat strains and passes little or no urine, seek emergency veterinary care immediately. The vet can check for a blockage and determine the cause.'],
        ['topic' => 'Fleas', 'pet' => 'cat', 'match' => '\bfleas?\b', 'signs' => [], 'publisher' => 'Cornell Feline Health Center', 'title' => 'Fleas in Cats', 'url' => $cornell . 'fleas', 'note' => 'Ask your veterinarian which flea product is safe for your cat’s age and weight. Flea control may also require addressing bedding, carpeting, and other places the cat spends time.'],
        ['topic' => 'Ear problems', 'pet' => 'dog', 'match' => '\b(?:ear infections?|ear discharge|shak(?:es|ing) (?:its |his |her |their )?head|smelly ears?)\b', 'signs' => [], 'publisher' => 'Merck Veterinary Manual', 'title' => 'Ear Infections and Otitis Externa in Dogs', 'url' => $merck . 'dog-owners/ear-disorders-of-dogs/ear-infections-and-otitis-externa-in-dogs?hl=en_US', 'note' => 'Head shaking, odor, or discharge can occur when the outer ear canal is inflamed. Ask your vet to examine the ear. Treatment depends on the underlying cause, which can include allergies, parasites, or infection.'],
        ['topic' => 'Scratching furniture', 'pet' => 'cat', 'match' => '\b(?:sofa|couch|furniture|scratching post)\b', 'signs' => [], 'publisher' => 'VCA Animal Hospitals', 'title' => 'Why Cats Scratch Furniture', 'url' => 'https://vcahospitals.com/resources/behavior-cat/concerns/why-cats-scratch-furniture-and-how-to-stop-it', 'note' => 'Scratching is normal for cats. Try a sturdy scratching post next to the spot your cat already scratches. Try a flat scratcher if the cat prefers horizontal surfaces.'],
        ['topic' => 'Routine checkups', 'pet' => 'dog', 'match' => '\b(?:check[- ]?ups?|routine vet visits?|wellness exams?)\b', 'signs' => [], 'publisher' => 'Merck Veterinary Manual', 'title' => 'Routine Health Care of Dogs', 'url' => $merck . 'dog-owners/routine-care-of-dogs/routine-health-care-of-dogs?autoredirectid=34183', 'note' => 'Ask your vet to recommend a checkup schedule for your dog’s age and health. Routine appointments are a chance to discuss vaccines, parasite prevention, dental care, and changes you have noticed.'],
        ['topic' => 'Rabies exposure', 'pet' => 'any', 'match' => '', 'signs' => [], 'publisher' => 'World Health Organization', 'title' => 'Rabies and Exposure Care', 'url' => 'https://www.who.int/news-room/fact-sheets/detail/rabies/', 'note' => ''],
    ];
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
