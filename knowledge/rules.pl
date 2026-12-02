:- use_module(library(http/json)).
:- initialization(main, main).

pet(dog).
pet(cat).
pet(unknown).

sign(breathing, 3, 'Trouble breathing can become life-threatening quickly.').
sign(collapse, 3, 'Collapse or loss of consciousness requires immediate veterinary assessment.').
sign(seizure, 3, 'Seizures require immediate veterinary assessment.').
sign(bleeding, 3, 'Heavy bleeding requires immediate veterinary care.').
sign(urine, 3, 'Straining to urinate with little or no urine may indicate a blockage.').
sign(poison, 3, 'Suspected poisoning needs immediate professional advice.').
sign(repeated_digestion, 3, 'Repeated vomiting or diarrhea can require emergency veterinary care.').
sign(no_intake, 3, 'Going 24 hours without eating or drinking requires immediate veterinary assessment.').
sign(digestion, 2, 'Vomiting or diarrhea can have several causes. Frequency, duration, and other signs help a veterinarian determine how urgent it is.').
sign(watery_eyes, 2, 'Watery eyes or eye discharge can have several causes. A veterinarian can examine the eyes.').
sign(cough, 2, 'Persistent coughing or sneezing should be assessed by a veterinarian.').
sign(appetite, 2, 'Reduced appetite can be an early sign of illness.').
sign(itching, 2, 'Persistent itching or scratching can have several causes that need assessment.').

sign(bloody_stool, 3, 'Bloody diarrhea or black, tarry stool needs immediate veterinary assessment.').
sign(abdominal_distension, 3, 'Sudden or severe swelling of the abdomen needs immediate veterinary assessment.').
sign(severe_mobility, 3, 'Staggering, inability to stand or walk, or sudden severe lameness needs immediate veterinary assessment.').
sign(extreme_lethargy, 3, 'Extreme lethargy or difficulty waking your pet needs immediate veterinary assessment.').
sign(ear_discharge, 2, 'Ear discharge or persistent head shaking needs veterinary assessment.').
sign(skin_changes, 2, 'A rash, irritated skin, or patches of hair loss can have several causes.').
sign(persistent_limp, 2, 'Lameness lasting more than a day needs veterinary assessment.').
sign(lethargy, 2, 'An unusual decrease in activity or increased sleep can be a sign of illness.').
sign(weight_change, 2, 'Sudden weight change needs veterinary assessment.').

species_reason(cat, urine, 'A urinary blockage in a cat can be life-threatening.').
species_reason(Pet, Key, Reason) :-
    \+ (Pet = cat, Key = urine),
    sign(Key, _, Reason).

action(3, 'Seek emergency veterinary care now',
       'Contact the nearest emergency veterinary clinic and tell them what you observed.').
action(2, 'Contact a veterinarian within 24 hours',
       'Describe the signs and when they started. Ask the clinic how soon your pet should be seen.').
action(1, 'Ask a veterinarian for guidance',
       'This checker does not cover every symptom. Describe what you observed to a veterinarian.').

assessment(Pet, Signs, Result) :-
    pet(Pet),
    findall(Level, (member(Key, Signs), sign(Key, Level, _)), Levels),
    max_list([1|Levels], Priority),
    findall(Reason, (member(Key, Signs), sign(Key, Priority, _),
                     species_reason(Pet, Key, Reason)), Reasons),
    action(Priority, Title, Advice),
    Result = _{priority:Priority, title:Title, advice:Advice, reasons:Reasons}.

main(Args) :-
    Args = [Pet|Signs],
    assessment(Pet, Signs, Result),
    json_write_dict(current_output, Result).
