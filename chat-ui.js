const question = document.querySelector('#question');
question.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229) return;
    event.preventDefault();
    if (!event.repeat && question.value.trim()) question.form.requestSubmit();
});

const conversation = document.querySelector('.messages');
if (document.querySelector('#latest')) conversation.scrollTop = conversation.scrollHeight;
