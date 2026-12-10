let reportDetailOpenStates = null;

window.addEventListener('beforeprint', () => {
    if (reportDetailOpenStates !== null) {
        return;
    }

    const details = Array.from(document.querySelectorAll('details.report-row-details'));

    if (details.length === 0) {
        return;
    }

    reportDetailOpenStates = new Map(details.map((detail) => [detail, detail.open]));
    details.forEach((detail) => {
        detail.open = true;
    });
});

window.addEventListener('afterprint', () => {
    if (reportDetailOpenStates === null) {
        return;
    }

    for (const [detail, wasOpen] of reportDetailOpenStates) {
        if (detail.isConnected) {
            detail.open = wasOpen;
        }
    }

    reportDetailOpenStates = null;
});
