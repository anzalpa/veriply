<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppNavigationDropdown from '@/components/layout/AppNavigationDropdown.vue';
import AppNavigationLink from '@/components/layout/AppNavigationLink.vue';
import {
    companyNavigationItems,
    licenseNavigationItems,
    primaryNavigationItems,
    qcReportNavigationItems,
    qcSettingsNavigationItems,
} from '@/components/layout/navigation';
import { general as settingsGeneral } from '@/routes/settings';

const page = usePage();

const currentUrl = computed(() => page.url);
const roles = computed(() => page.props.auth?.roles ?? []);

const isVisible = (item) => {
    if (item.roles) {
        return item.roles.some((role) => roles.value.includes(role));
    }

    if (item.hiddenForRoles) {
        return !item.hiddenForRoles.some((role) => roles.value.includes(role));
    }

    return true;
};

// Inside a license "room" (/company/{id}/licenses/{licenseId}) the menu
// switches to the license-scoped items. The edit page is excluded so it
// stays part of the company room.
const licenseRoom = computed(() => {
    const match = currentUrl.value.match(
        /^\/company\/(\d+)\/licenses\/(\d+)(?:\/([^/?]+))?/,
    );

    if (!match || match[3] === 'edit') {
        return null;
    }

    return { companyId: match[1], licenseId: match[2] };
});

// Inside the company "room" (/company/{id}/...) the menu switches to the
// company-scoped items; everywhere else the primary menu applies.
const activeCompanyId = computed(
    () => currentUrl.value.match(/^\/company\/(\d+)/)?.[1] ?? null,
);

// Quality controllers get the report menu scoped to their current license,
// so every test report lives under the Reports dropdown.
const qcLicenseId = computed(
    () => page.props.auth?.qcContext?.licenses?.[0]?.id ?? null,
);

// The lists in the quality controller's Settings menu are company-scoped;
// use the current license's company.
const qcCompanyId = computed(
    () => page.props.auth?.qcContext?.licenses?.[0]?.company?.id ?? null,
);

const visibleItems = computed(() => {
    if (licenseRoom.value) {
        return licenseNavigationItems(
            licenseRoom.value.companyId,
            licenseRoom.value.licenseId,
        );
    }

    if (activeCompanyId.value) {
        return companyNavigationItems(activeCompanyId.value);
    }

    let items = primaryNavigationItems.filter(isVisible);

    // Fill the quality controller's Settings menu with the lists of their
    // company. Without a company there are no lists to keep, so the menu
    // falls back to the plain settings link.
    items = items.map((item) => {
        if (!item.qcSettings) {
            return item;
        }

        return qcCompanyId.value
            ? { ...item, items: qcSettingsNavigationItems(qcCompanyId.value) }
            : {
                  ...item,
                  type: 'link',
                  href: settingsGeneral().url,
                  matches: ['/settings'],
              };
    });

    if (qcLicenseId.value) {
        items = items.map((item) =>
            item.label === 'Reports'
                ? { ...item, items: qcReportNavigationItems(qcLicenseId.value) }
                : item,
        );
    }

    return items;
});

const isActive = (item) => {
    const path = currentUrl.value.split('?')[0];

    // `excludes` keeps an item inactive on deeper pages that belong to a
    // sibling menu (e.g. the QC dashboard vs. its report pages).
    if (item.excludes?.some((fragment) => path.includes(fragment))) {
        return false;
    }

    // An `exact` item (e.g. a room's Overview) matches only its own path, so
    // it doesn't stay lit on deeper sibling pages like its scoped reports.
    if (item.exact) {
        const trimmed = path.replace(/\/+$/, '');

        return item.matches.some(
            (match) => trimmed === match.replace(/\/+$/, ''),
        );
    }

    if (item.contains?.some((fragment) => path.includes(fragment))) {
        return true;
    }

    return item.matches.some((prefix) => path.startsWith(prefix));
};
</script>

<template>
    <nav class="bg-card" aria-label="Main navigation">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <ul class="flex gap-8">
                <li v-for="item in visibleItems" :key="item.label">
                    <AppNavigationLink
                        v-if="item.type === 'link'"
                        :href="item.href"
                        :label="item.label"
                        :active="isActive(item)"
                    />

                    <AppNavigationDropdown
                        v-else
                        :label="item.label"
                        :items="item.items"
                        :active="isActive(item)"
                        :current-url="currentUrl"
                    />
                </li>
            </ul>
        </div>
    </nav>
</template>
