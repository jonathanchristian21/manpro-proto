const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export function savePlan(entries, route) {
    return fetch(route ?? '/study-plan', {
        method: 'PUT',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify({ items: entries }),
    }).then(async (response) => {
        if (!response.ok) {
            const error = await response.json().catch(() => null);
            const message = error?.errors
                ? Object.values(error.errors).flat()[0]
                : error?.message ?? 'The study plan could not be saved.';

            throw new Error(message);
        }

        return response.json();
    });
}

export function initialEntries(initialPlan) {
    return (initialPlan ?? []).map(({ code, status }) => ({ code, status }));
}

export function resolvePlan(pageData) {
    const allowedCodes = new Set([
        ...(pageData.recommendations ?? []).map((course) => course.code),
        ...(pageData.initialPlan ?? []).map((course) => course.code),
    ]);
    const statuses = new Set(pageData.studyPlan?.statuses ?? ['Planned', 'Priority', 'Backup']);

    return initialEntries(pageData.initialPlan)
        .filter((entry) => entry && typeof entry.code === 'string' && allowedCodes.has(entry.code))
        .map((entry) => ({
            code: entry.code,
            status: statuses.has(entry.status) ? entry.status : 'Planned',
        }));
}

export function addCourse(plan, code, status = 'Planned') {
    if (plan.some((entry) => entry.code === code)) {
        return { plan, added: false };
    }

    return {
        plan: [...plan, { code, status }],
        added: true,
    };
}

export function removeCourse(plan, code) {
    return plan.filter((entry) => entry.code !== code);
}

export function updateCourseStatus(plan, code, status) {
    return plan.map((entry) => (entry.code === code ? { ...entry, status } : entry));
}
