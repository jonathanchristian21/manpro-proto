import { initFilterBars } from './filters';
import { initMotion } from './motion';
import { initNavigation } from './navigation';
import { initProfile } from './profile';
import { initRecommendations } from './recommendations';
import { initResetAll } from './reset-all';
import { initStudyPlan } from './study-plan';
import { initTheme } from './theme';
import { initDialogs } from './ui';

const boot = () => {
    initTheme();
    initNavigation();
    initDialogs();
    initResetAll();
    initFilterBars();
    initProfile();
    initRecommendations();
    initStudyPlan();
    initMotion();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
