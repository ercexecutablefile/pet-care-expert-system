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

1. Type a dog or cat question, or choose an example question.
2. Use the arrow button to send it. Read the recommendation and the reason when a health rule matches.
3. Ask a follow-up such as “Why is it serious?” or use **New chat** to clear the conversation.

The chat runs locally. It answers a limited set of symptoms, behavior questions, and everyday care topics. A veterinarian can diagnose illness and recommend treatment.

## How the rules work

PHP recognizes supported words and phrases and passes symptom codes to SWI-Prolog. Prolog returns the most urgent matching recommendation and its reasons. The current conversation is kept in the PHP session.

Veterinary reference: [Merck Veterinary Manual — When to See a Veterinarian](https://www.merckvetmanual.com/multimedia/table/when-to-see-a-veterinarian).

## How the project fits the three subjects

| Subject | Component |
| --- | --- |
| Logic Programming | SWI-Prolog uses facts and rules to rank matched symptoms and explain the recommendation. |
| Deep Learning | A text classifier with two ReLU hidden layers learns everyday-care topics from a small labeled dataset. PHP runs the trained weights locally. |
| Application Development and Emerging Technologies | The PHP web app connects the chat interface, session state, local model, and Prolog engine. |

The classifier selects from curated replies. It does not handle medical decisions or generate free-form text. The small dataset demonstrates the architecture. Run the training script scripts/train-care-model.cjs with Node.js to regenerate the model JSON on standard output.

## Veterinary reference library

The sidebar lists the curated articles. Each entry records its source URL, relevant species, matching phrases or Prolog symptom codes, and a short summary where appropriate. Supported questions can use these summaries locally, and the conversation links to the matching articles.

## Pet information library

The site opens to a searchable library with article categories and a chat panel. The shared veterinary catalog lives in datasets/pet-care.json, and app/pet-articles.php adds readable article sections. Both are versioned with the project and read locally by PHP. Chat history is stored in the current PHP session. Enter sends a chat message, and Shift+Enter inserts a new line. The two credited Wikimedia photos load over the internet.

## Scope and references

The system provides educational guidance for domestic dogs and cats. The catalog covers symptoms, emergencies, prevention, nutrition, shelter, exercise, and other daily routines. AVMA and The Animal Foundation are additional sources. Each guide links to its source. An expert-system recommendation can suggest when to seek care and what to discuss at the visit. Diagnosis and treatment plans require veterinary assessment.

## Project layout

| Location | Purpose |
| --- | --- |
| `index.php` | Website entry point |
| `app/` | PHP chat, article catalog, and inference code |
| `assets/` | Styles, browser scripts, and favicon |
| `knowledge/` | Prolog rules |
| `datasets/` | Versioned dog and cat knowledge dataset |
| `models/` | Trained model data |
| `scripts/` | Model training script |

## Conversation model

The offline conversation classifier recognizes greetings, thanks, uncertainty, and requests for help. It uses the same two-hidden-layer architecture as the care classifier. Run `node scripts/train-conversation-model.cjs` to print regenerated weights for `models/conversation-intents.json`. The PHP session retains relevant pet and symptom details. When configured, online search can use up to three recent turns to understand follow-ups.

## Online deployment

The Render Blueprint runs Apache, PHP, and SWI-Prolog in Docker. Render reads published entries from the Supabase `pet_care_knowledge` table. The Blueprint configures the project URL and a read-only publishable key. The Docker build also imports `datasets/pet-care.json` into SQLite so the catalog stays available if the remote table is unavailable. When updating knowledge, keep the Supabase table and the versioned dataset in sync.

On XAMPP, enable PHP's `pdo_sqlite` extension. The site loads the JSON dataset into SQLite in memory when the bundled database file is absent. Chat sessions are separate from the knowledge database.

## Dataset evaluation

Keep source archives in `datasets/raw/clinical/` on your local machine. The symptom-recognition update used examples from the Veterinary Clinical Dataset and the synthetic Pet Health Symptoms Dataset. Owner observations helped identify wording gaps. Merck Veterinary Manual guidance informed the Prolog urgency rules. The sample cases do not supply diagnosis or triage labels for the website.

Sources: [Veterinary Clinical Dataset](https://www.kaggle.com/datasets/lolhaterbro/veteriary-clinical-dataset), [Pet Health Symptoms Dataset](https://huggingface.co/datasets/karenwky/pet-health-symptoms-dataset), [When to See a Veterinarian](https://www.merckvetmanual.com/multimedia/table/when-to-see-a-veterinarian), and [Disorders of the Stomach and Intestines in Dogs](https://www.merckvetmanual.com/dog-owners/digestive-disorders-of-dogs/disorders-of-the-stomach-and-intestines-in-dogs).

### How the raw datasets are used

| Local archive | Use in this project |
| --- | --- |
| Veteriary Clinical Dataset.zip | Check which clinical symptom labels the text matcher recognizes. |
| Pet Health Symptoms Dataset.zip | Check symptom wording in dog and cat owner observations. |
| Veterinary Health Dataset.zip | Review the labeled ear and skin research data for evaluation. Some labels, including `ah`, require a source glossary before scoring or training. |
| pet_clinic_chatbot.zip | Exercise misspellings, clinic requests, and questions about species outside the chat scope. |
| AI medical chatbot.zip | Identify human medical questions for out-of-scope checks. |
| Chatbot dataset.zip | Identify school FAQ requests for out-of-scope checks. |
| Dataset for chatbot.zip | Identify general greeting wording for conversation tests. |
| Cat and Dog.zip and kagglecatsanddogs_5340.zip | Review species-image inputs for a future photo workflow. The current chat explains how to describe the animal in text. |
| Pet Disease images.zip | Review disease-image inputs for a future photo workflow. The current chat asks for a text description of visible signs. |

The live chatbot uses curated knowledge from Supabase or its bundled SQLite dataset and evaluates signs through Prolog. Raw conversations, labeled cases, and photos stay in the local dataset folder.
