const chat = document.querySelector('#pet-chat');
const question = chat.querySelector('#question');
const conversation = chat.querySelector('.messages');
let replying = false;

question.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229) return;
    event.preventDefault();
    if (!event.repeat && question.value.trim() && !replying) question.form.requestSubmit();
});

if (conversation.querySelector('#latest')) conversation.scrollTop = conversation.scrollHeight;

chat.addEventListener('submit', async (event) => {
    const form = event.target;
    const submitter = event.submitter;
    if (replying) {
        event.preventDefault();
        return;
    }
    if (form !== question.form && !form.matches('.prompts')) return;
    event.preventDefault();

    const text = (form === question.form ? question.value : submitter?.value)?.trim();
    if (!text) return;

    replying = true;
    const payload = new FormData();
    payload.set('question', text);
    const send = question.form.querySelector('button[type="submit"]');
    send.disabled = true;
    const pending = document.createElement('article');
    const bubble = document.createElement('p');
    bubble.className = 'question';
    bubble.textContent = text;
    const status = document.createElement('p');
    status.className = 'thinking';
    status.setAttribute('role', 'status');
    status.innerHTML = 'Pet Care is thinking<span aria-hidden="true"><i>.</i><i>.</i><i>.</i></span>';
    pending.append(bubble, status);
    if (form === question.form) question.value = '';
    conversation.append(pending);
    conversation.scrollTop = conversation.scrollHeight;

    const minimumDisplay = new Promise((resolve) => window.setTimeout(resolve, 1400));
    try {
        const response = await fetch(form.action, { method: 'POST', body: payload });
        if (!response.ok) throw new Error('Chat request failed');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const updated = page.querySelector('#pet-chat .messages');
        const answer = updated?.querySelector('#latest .answer');
        if (!answer) throw new Error('Chat reply missing');

        await minimumDisplay;
        status.remove();
        answer.classList.add('reply-enter');
        updated.querySelector('#latest').replaceChild(bubble, updated.querySelector('#latest .question'));
        conversation.replaceChildren(...updated.childNodes);
        chat.querySelector('.chat-head').replaceChildren(...page.querySelector('#pet-chat .chat-head').childNodes);
        conversation.scrollTop = answer.offsetTop - 14;
    } catch {
        await minimumDisplay;
        pending.remove();
        const failure = document.createElement('p');
        failure.setAttribute('role', 'alert');
        failure.textContent = 'The reply could not be displayed. Check the connection and try again.';
        conversation.append(failure);
        conversation.scrollTop = conversation.scrollHeight;
        if (!question.value && form === question.form) question.value = text;
    } finally {
        send.disabled = false;
        replying = false;
    }
});
