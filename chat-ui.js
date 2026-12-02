const question = document.querySelector('#question');
question.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229) return;
    event.preventDefault();
    if (!event.repeat && question.value.trim()) question.form.requestSubmit();
});

const conversation = document.querySelector('.messages');
if (document.querySelector('#latest')) conversation.scrollTop = conversation.scrollHeight;

let pendingForm = null;
let allowSubmission = false;

for (const form of [question.form, document.querySelector('.prompts')].filter(Boolean)) {
    form.addEventListener('submit', (event) => {
        if (allowSubmission) return;
        event.preventDefault();
        if (pendingForm) return;

        const submitter = event.submitter;
        const text = form === question.form ? question.value.trim() : submitter?.value;
        if (!text) return;

        pendingForm = form;
        const message = document.createElement('article');
        message.className = 'pending-reply';

        const bubble = document.createElement('p');
        bubble.className = 'question';
        bubble.textContent = text;

        const status = document.createElement('p');
        status.className = 'thinking';
        status.setAttribute('role', 'status');
        status.innerHTML = 'Pet Care is thinking<span aria-hidden="true"><i>.</i><i>.</i><i>.</i></span>';
        message.append(bubble, status);
        conversation.append(message);
        conversation.scrollTop = conversation.scrollHeight;

        window.setTimeout(() => {
            allowSubmission = true;
            try {
                if (submitter) form.requestSubmit(submitter);
                else form.requestSubmit();
            } finally {
                allowSubmission = false;
            }
        }, 800);
    });
}

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    pendingForm = null;
    document.querySelector('.pending-reply')?.remove();
});
