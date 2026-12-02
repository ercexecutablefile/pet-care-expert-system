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
        [
            'topic' => 'Nutrition and hydration', 'pet' => 'any', 'category' => 'care',
            'match' => '\\b(?:nutrition|diet|feeding|pet food|fresh water|drink(?:ing)? water)\\b', 'signs' => [],
            'publisher' => 'The Animal Foundation', 'title' => 'Basic Necessities of Proper Pet Care', 'url' => 'https://animalfoundation.com/whats-going-on/blog/basic-necessities-proper-pet-care/',
            'note' => 'Choose food formulated for your pet’s species and life stage. Ask your veterinarian about portions and whether your pet’s health calls for a special diet. Keep fresh drinking water available and clean the bowl regularly.',
            'sections' => [
                'Food' => 'Choose food formulated for your pet’s species and life stage. Ask your veterinarian about portions and whether your pet’s health calls for a special diet.',
                'Water' => 'Keep fresh drinking water available and clean the bowl regularly.',
            ],
        ],
        [
            'topic' => 'Shelter and exercise', 'pet' => 'any', 'category' => 'care',
            'match' => '\\b(?:shelter|exercise|litter boxes?|toilet breaks?|safe shelter)\\b', 'signs' => [],
            'publisher' => 'The Animal Foundation', 'title' => 'Basic Necessities of Proper Pet Care', 'url' => 'https://animalfoundation.com/whats-going-on/blog/basic-necessities-proper-pet-care/',
            'note' => 'Provide a sheltered resting area, clean bathroom facilities, and protection from extreme weather. Give your pet regular opportunities to play or exercise suited to their age and ability.',
            'sections' => [
                'Safe space' => 'Provide a sheltered resting area, clean bathroom facilities, and protection from extreme weather.',
                'Activity' => 'Give your pet regular opportunities to play or exercise suited to their age and ability.',
            ],
        ],
        [
            'topic' => 'Vaccinations', 'pet' => 'any', 'category' => 'prevention',
            'match' => '\\b(?:vaccin\\w*|booster shots?)\\b', 'signs' => [],
            'publisher' => 'AVMA', 'title' => 'Vaccinating Your Pet', 'url' => 'https://avma.org/resources-tools/pet-owners/petcare/vaccinations',
            'note' => 'Vaccination helps protect pets against serious infectious diseases. Bring your pet’s vaccine record. The veterinarian can recommend vaccines and timing based on age, health, and exposure risk.',
            'sections' => [
                'Why vaccines matter' => 'Vaccination helps protect pets against serious infectious diseases.',
                'Planning with your vet' => 'Bring your pet’s vaccine record. The veterinarian can recommend vaccines and timing based on age, health, and exposure risk.',
            ],
        ],
        [
            'topic' => 'Flea and tick prevention', 'pet' => 'any', 'category' => 'prevention',
            'match' => '\\b(?:flea (?:and tick )?(?:prevent\\w*|control|products?)|tick(?:s| prevention))\\b', 'signs' => [],
            'publisher' => 'AVMA', 'title' => 'Safe Use of Flea and Tick Preventive Products', 'url' => 'https://avma.org/resources/pet-owners/petcare/safe-use-flea-and-tick-preventive-products',
            'note' => 'Ask your veterinarian which preventive fits your pet’s species, age, and weight. Follow the label and use only a product approved for the species. Tell the vet if your pet has reacted to a preventive before.',
            'sections' => [
                'Choosing a product' => 'Ask your veterinarian which preventive fits your pet’s species, age, and weight.',
                'Safe use' => 'Follow the label and use only a product approved for the species. Tell the vet if your pet has reacted to a preventive before.',
            ],
        ],
        [
            'topic' => 'Kennel cough', 'pet' => 'dog', 'category' => 'health',
            'match' => '\\b(?:kennel cough|canine infectious respiratory disease)\\b', 'signs' => [],
            'publisher' => 'AVMA', 'title' => 'Canine Infectious Respiratory Disease Complex', 'url' => 'https://avma.org/resources-tools/pet-owners/petcare/canine-infectious-respiratory-disease-complex-kennel-cough',
            'note' => 'A persistent cough can be a sign of a contagious respiratory illness. Several infections can cause similar signs. Call your veterinarian and keep your dog away from other dogs while you await advice. Trouble breathing warrants immediate veterinary care.',
            'sections' => [
                'What you may notice' => 'A persistent cough can be a sign of a contagious respiratory illness. Several infections can cause similar signs.',
                'What to do' => 'Call your veterinarian and keep your dog away from other dogs while you await advice. Trouble breathing warrants immediate veterinary care.',
            ],
        ],
        [
            'topic' => 'Warm weather safety', 'pet' => 'any', 'category' => 'prevention',
            'match' => '\\b(?:warm weather|hot weather|hot car|overheat\\w*)\\b', 'signs' => [],
            'publisher' => 'AVMA', 'title' => 'Warm Weather Pet Safety', 'url' => 'https://avma.org/resources/pet-owners/petcare/warm-weather-pet-safety',
            'note' => 'Provide shade and water, and plan outdoor activity for cooler parts of the day. Never leave your pet alone in a parked vehicle. Move your pet out of the heat and call a veterinarian immediately if you suspect heatstroke.',
            'sections' => [
                'Reduce heat exposure' => 'Provide shade and water, and plan outdoor activity for cooler parts of the day. Never leave your pet alone in a parked vehicle.',
                'If your pet seems unwell' => 'Move your pet out of the heat and call a veterinarian immediately if you suspect heatstroke.',
            ],
        ],
        [
            'topic' => 'Wellness exams', 'pet' => 'any', 'category' => 'prevention',
            'match' => '\\b(?:wellness (?:exams?|visits?)|preventive care|routine checkups?)\\b', 'signs' => [],
            'publisher' => 'AVMA', 'title' => 'Importance of Wellness Exams', 'url' => 'https://www.avma.org/resources-tools/pet-owners/petcare/importance-wellness-exams',
            'note' => 'Bring vaccination records and a list of changes you have noticed in appetite, activity, or behavior. Ask your veterinarian about vaccines, dental health, weight, and parasite prevention.',
            'sections' => [
                'Before the visit' => 'Bring vaccination records and a list of changes you have noticed in appetite, activity, or behavior.',
                'At the visit' => 'Ask your veterinarian about vaccines, dental health, weight, and parasite prevention.',
            ],
        ],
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
