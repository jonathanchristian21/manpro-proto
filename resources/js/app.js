import { initFilterBars } from './filters';
import { initMotion } from './motion';
import { initNavigation } from './navigation';
import { initPathways } from './pathways';
import { initProfile } from './profile';
import { initRecommendations } from './recommendations';
import { initStudyPlan } from './study-plan';
import { initTheme } from './theme';
import { initDialogs } from './ui';

const boot = () => {
    initTheme();
    initNavigation();
    initDialogs();
    initFilterBars();
    initProfile();
    initRecommendations();
    initPathways();
    initStudyPlan();
    initMotion();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
