/// <reference types="vite/client" />
import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { initializeTheme } from '@core/composables/useAppearance';

const appName = import.meta.env.VITE_APP_NAME || 'Yum';

router.on('httpException', (event) => {
    const status = event.detail.response?.status;
    const headers = event.detail.response?.headers as Record<string, string> | undefined;
    const isAuthOrAccessInterstitial =
        status === 401 ||
        status === 403 ||
        status === 302 ||
        (status === 200 && !headers?.['x-inertia']);

    if (isAuthOrAccessInterstitial) {
        event.preventDefault();
        window.location.reload();
    }
});

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#d97706',
    },
});

initializeTheme();

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
