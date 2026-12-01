// PHP provides the data. JavaScript only improves feedback in the browser.
const timestamp = document.querySelector('[data-local-time]');
if (timestamp) {
    timestamp.textContent = new Intl.DateTimeFormat('en-GB', {
        dateStyle: 'medium', timeStyle: 'medium',
    }).format(new Date(timestamp.dateTime));
}

document.querySelector('#refresh-form').addEventListener('submit', (event) => {
    const button = event.currentTarget.querySelector('button');
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.querySelector('[data-button-label]').textContent = 'Reading…';
    document.querySelector('#loading-status').textContent = 'Waiting for the SNMP agent…';
});

document.querySelectorAll('.edit-form').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button');
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.querySelector('[data-button-label]').textContent = 'Saving…';
        form.querySelector('.edit-status').textContent = 'Sending SET and verifying the saved value…';
    });
});
