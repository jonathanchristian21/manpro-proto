const STORAGE_KEY = 'pathway.demo.plan.v1';

export function readSavedPlan() {
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);

        if (!raw) {
            return null;
        }

        const parsed = JSON.parse(raw);

        return Array.isArray(parsed) ? parsed : null;
    } catch (error) {
        return null;
    }
}

export function hasSavedPlan() {
    return readSavedPlan() !== null;
}

export function savePlan(entries) {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(entries));

        return true;
    } catch (error) {
        return false;
    }
}

export function clearSavedPlan() {
    try {
        window.localStorage.removeItem(STORAGE_KEY);
    } catch (error) {
        // Storage can be unavailable in private browsing contexts.
    }
}

export function initialEntries(initialPlan) {
    return (initialPlan ?? []).map(({ code, status }) => ({ code, status }));
}

export function resolvePlan(pageData) {
    const allowedCodes = new Set((pageData.recommendations ?? []).map((course) => course.code));
    const statuses = new Set(pageData.studyPlan?.statuses ?? ['Planned', 'Priority', 'Backup']);
    const saved = readSavedPlan();
    const source = saved ?? initialEntries(pageData.initialPlan);

    return source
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
