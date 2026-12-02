# Pet Care Expert System

The Pet Care Expert System is a local website that helps dog and cat owners decide what to do when their pets show signs of illness. It uses Prolog facts and rules to evaluate the symptoms selected by the user, recommend the next step, and explain why that action is suggested.

IT405 Logic Programming group project.

## Setup on Windows

1. Install XAMPP and SWI-Prolog.
2. Clone or extract this repository to `C:\xampp\htdocs\pet-care-expert-system`.
3. Start **Apache** in the XAMPP Control Panel. The project does not use MySQL.
4. Open <http://localhost/pet-care-expert-system/>.

If SWI-Prolog is installed somewhere other than the locations in `index.php`, set the `PET_CARE_SWIPL` environment variable to the full path to `swipl.exe` and restart Apache.

## User’s manual

1. Open **Symptom checker**.
2. Choose **Dog** or **Cat**.
3. Select every listed sign you observed. If you noticed a sign that is missing, select **A sign not listed here**.
4. Select **Get recommendation**. Read the recommended next step and the reasons, if provided.
5. Select **Clear** to start another check.

The result explains when to contact a veterinarian. A veterinarian can diagnose illness and recommend treatment.

## How the rules work

PHP validates the selected values and passes them as arguments to SWI-Prolog. The facts in `rules.pl` assign an urgency level to each supported sign. The assessment rule selects the highest urgency level, collects the reasons at that level, and returns a JSON result.

Veterinary reference: [Merck Veterinary Manual — When to See a Veterinarian](https://www.merckvetmanual.com/multimedia/table/when-to-see-a-veterinarian).
