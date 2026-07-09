let backgroundedAt = null;

document.addEventListener('visibilitychange', () => {
    const { body } = document;

    if (body?.dataset.appLockEnabled !== 'true') {
        return;
    }

    if (document.visibilityState === 'hidden') {
        backgroundedAt = Date.now();

        return;
    }

    const timeout = Number(body.dataset.appLockTimeout || 300) * 1000;

    if (backgroundedAt && Date.now() - backgroundedAt >= timeout) {
        window.location.assign(body.dataset.appLockUrl);
    }

    backgroundedAt = null;
});
