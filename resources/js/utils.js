export function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => {
        const entities = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        };

        return entities[character];
    });
}

export function getPageData(id = 'pathway-data') {
    const element = document.getElementById(id);

    if (!element) {
        return null;
    }

    try {
        return JSON.parse(element.textContent);
    } catch (error) {
        return null;
    }
}

export function padNumber(value, length = 2) {
    return String(value).padStart(length, '0');
}

export function formatDecimal(value, digits = 2) {
    const number = Number(value);

    return Number.isFinite(number) ? number.toFixed(digits) : '0.00';
}

export function downloadFile(content, filename, type = 'text/plain;charset=utf-8') {
    const blob = new Blob([content], { type });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = filename;
    link.style.display = 'none';
    document.body.append(link);
    link.click();
    link.remove();

    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

export function csvCell(value) {
    return `"${String(value).replaceAll('"', '""')}"`;
}
