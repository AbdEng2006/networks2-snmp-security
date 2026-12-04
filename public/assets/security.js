(() => {
    const endpoint = '/security-task2.php';
    const certificate = document.querySelector('#certificate-form');
    const encryption = document.querySelector('#encryption-form');
    const check = document.querySelector('#certificate-check');
    const fallback = document.querySelector('#certificate-fallback');
    const certResults = document.querySelector('#certificate-results');
    const encResults = document.querySelector('#encryption-results');
    let token;
    let maxBytes = 0;
    let job;
    let poll;
    let checking = false;

    try {
        document.documentElement.dataset.theme = localStorage.getItem('netscope-theme') === 'light' ? 'light' : 'dark';
    } catch { /* Theme preferences are optional. */ }
    document.querySelector('.theme-toggle').addEventListener('click', () => {
        const theme = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
        document.documentElement.dataset.theme = theme;
        try { localStorage.setItem('netscope-theme', theme); } catch { /* Optional. */ }
    });
    window.lucide?.createIcons();

    function status(section, state, text) {
        const message = document.querySelector('#' + section + '-status');
        message.dataset.state = state;
        message.textContent = text;
    }

    async function request(body) {
        const response = await fetch(endpoint, {
            cache: 'no-store', credentials: 'same-origin',
            ...(body ? {method: 'POST', body, headers: {'X-CSRF-Token': token}} : {}),
        });
        const data = await response.json();
        if (!response.ok && !Object.hasOwn(data, 'verified')) {
            throw new Error(data.error || 'The local backend did not complete the request.');
        }
        return data;
    }

    function payload(action, id) {
        const body = new FormData();
        body.set('action', action);
        body.set('job', id);
        return body;
    }

    function showResults(container, rows, files = {}) {
        const summary = document.createElement('dl');
        summary.className = 'security-results';
        for (const [label, value] of rows) {
            const term = document.createElement('dt');
            const description = document.createElement('dd');
            term.textContent = label;
            description.textContent = value;
            summary.append(term, description);
        }
        container.replaceChildren(summary);
        const artifacts = document.createElement('ul');
        artifacts.className = 'security-files';
        for (const [kind, file] of Object.entries(files)) {
            const item = document.createElement('li');
            if (typeof file.download === 'string' && file.download.startsWith(endpoint + '?')) {
                const link = document.createElement('a');
                link.href = file.download;
                link.textContent = file.name;
                item.append(link);
            } else {
                item.append(file.name);
            }
            item.append(' · ' + file.bytes + ' bytes' + (kind === 'key' ? ' · local secret, no download' : ''));
            artifacts.append(item);
        }
        if (artifacts.childElementCount) container.append(artifacts);
    }

    async function certificateStatus() {
        if (!job || checking) return;
        clearTimeout(poll);
        const checkedJob = job;
        checking = true;
        check.disabled = true;
        try {
            const result = await request(payload('certificate-status', checkedJob));
            if (job !== checkedJob) return;
            if (['awaiting-console', 'active', 'active-or-unavailable'].includes(result.state)) {
                const message = result.state === 'awaiting-console'
                    ? 'Waiting for CMD to start. Use the manual command if the window did not open.'
                    : 'Waiting for the local console to finish. If it was closed, start a new job.';
                status('certificate', 'pending', message);
                poll = setTimeout(certificateStatus, 2500);
                return;
            }
            const verified = result.state === 'verified';
            status('certificate', verified ? 'success' : 'failure', verified
                ? 'Certificate verified. Share only the certificate with your partner.'
                : 'Certificate generation or verification failed. Check the CMD window.');
            showResults(certResults, [
                ['Exit code', result.exitCode ?? 'Not recorded'],
                ['Subject fields', result.subjectFields ? 'Verified' : 'Unconfirmed'],
                ['Self-signature', result.selfSigned ? 'Verified' : 'Unconfirmed'],
                ['Exported public key', result.exportedPublicKeyMatches ? 'Matches certificate' : 'Unconfirmed'],
                ['Private-key format', result.encryptedPrivateKey ? 'Encrypted' : 'Unconfirmed'],
                ['Private-key match', 'Not checked'],
                ['Valid from', result.notBefore || '—'],
                ['Valid until', result.notAfter || '—'],
                ['SHA-256 fingerprint', result.fingerprint || '—'],
            ], result.files);
            check.hidden = true;
        } catch (error) {
            if (job === checkedJob) status('certificate', 'failure', error.message);
        } finally {
            checking = false;
            check.disabled = false;
        }
    }

    certificate.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearTimeout(poll);
        job = undefined;
        check.hidden = true;
        fallback.hidden = true;
        certResults.replaceChildren();
        const button = certificate.querySelector('[type="submit"]');
        button.disabled = true;
        status('certificate', 'pending', 'Preparing a private certificate workspace…');
        try {
            const body = new FormData(certificate);
            body.set('action', 'certificate-prepare');
            const prepared = await request(body);
            job = prepared.job;
            fallback.hidden = false;
            document.querySelector('#certificate-command').textContent = prepared.manualCommand;
            check.hidden = false;
            const launch = await request(payload('certificate-launch', job));
            status('certificate', 'pending', launch.dispatched
                ? 'CMD launch requested. Complete the prompts in the local window.'
                : 'Use the manual CMD command to start the prompts.');
            poll = setTimeout(certificateStatus, 2500);
        } catch (error) {
            status('certificate', 'failure', error.message);
        } finally {
            button.disabled = false;
        }
    });
    check.addEventListener('click', certificateStatus);

    encryption.addEventListener('submit', async (event) => {
        event.preventDefault();
        encResults.replaceChildren();
        const file = encryption.querySelector('[type="file"]').files[0];
        if (!file || file.size > maxBytes) {
            status('encryption', 'failure', 'Select a file within the local upload limit.');
            return;
        }
        const button = encryption.querySelector('[type="submit"]');
        button.disabled = true;
        status('encryption', 'pending', 'Running the original encryption and comparison script…');
        try {
            const body = new FormData(encryption);
            body.set('action', 'encrypt');
            const result = await request(body);
            status('encryption', result.verified ? 'success' : 'failure', result.verified
                ? 'File and SHA-256 comparisons passed.'
                : result.timedOut ? 'The local script timed out.' : 'The local script did not verify the round trip.');
            showResults(encResults, [
                ['Exit code', result.exitCode ?? 'Not recorded'],
                ['Original vs. decrypted file', result.fileComparison === 'passed' ? 'Byte-for-byte match' : 'Unconfirmed'],
                ['SHA-256 comparison', result.hashComparison === 'passed' ? 'Match' : 'Unconfirmed'],
            ], result.files);
        } catch (error) {
            status('encryption', 'failure', error.message);
        } finally {
            button.disabled = false;
        }
    });

    request().then((settings) => {
        token = settings.csrf;
        maxBytes = settings.maxBytes;
        document.querySelector('#security-limit').textContent =
            'Upload limit: ' + new Intl.NumberFormat(undefined, {maximumFractionDigits: 2}).format(maxBytes / 1048576) + ' MiB.';
        document.querySelectorAll('.security-form [type="submit"]').forEach((button) => { button.disabled = false; });
    }).catch(() => {
        const message = document.querySelector('#security-server');
        message.hidden = false;
        message.textContent = 'The Security backend is unavailable. Open NetScope through its 127.0.0.1 address and try again.';
    });
})();
