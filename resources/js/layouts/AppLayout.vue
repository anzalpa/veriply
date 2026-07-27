<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppHeader from '@/components/layout/AppHeader.vue';
import AppNavigation from '@/components/layout/AppNavigation.vue';
import { Toaster } from '@/components/ui/sonner';
import { getInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import { show as qcLicenseShow } from '@/routes/qc/licenses';

type ContextValue = {
    name: string;
    href?: string | null;
    // One of the App\Enums\ChipColor values; null tints the chip from the name.
    color?: string | null;
};

type ContextItem = {
    id: string | number;
    name: string;
    href?: string | null;
    color?: string | null;
};

// Prefixed so they never collide with page props of the same name
// (Inertia passes page props to the persistent layout as well).
type Props = {
    contextCompany?: ContextValue | null;
    contextCompanies?: ContextItem[];
    contextLicense?: ContextValue | null;
    contextLicenses?: ContextItem[];
};

const props = withDefaults(defineProps<Props>(), {
    contextCompany: null,
    contextCompanies: () => [],
    contextLicense: null,
    contextLicenses: () => [],
});

const page = usePage();

const isAdmin = computed(() =>
    (page.props.auth?.roles ?? []).includes('admin'),
);

// Quality controllers can't change their org/company/license, so their
// breadcrumb is shown without the switcher dropdowns.
const isQualityController = computed(() =>
    (page.props.auth?.roles ?? []).includes('quality-controller'),
);

const user = computed(() => ({
    name: page.props.auth.user.name,
    email: page.props.auth.user.email,
    avatar: page.props.auth.user.avatar ?? null,
    initials: getInitials(page.props.auth.user.name),
}));

const organisation = computed(() => page.props.auth?.organisation ?? null);

// Clicking the organisation text returns to the organisation dashboard.
const organization = computed(() =>
    organisation.value
        ? {
              name: organisation.value.name,
              href: dashboard().url,
              color: organisation.value.color ?? null,
          }
        : null,
);

const organizations = computed(() =>
    organisation.value
        ? [
              {
                  id: String(organisation.value.id),
                  name: organisation.value.name,
                  href: dashboard().url,
                  color: organisation.value.color ?? null,
              },
          ]
        : [],
);

// Quality controllers have no rooms: their assigned licenses and companies
// are shared on every page, so the header switchers never go empty.
const qcContext = computed(() => page.props.auth?.qcContext ?? null);

const qcCurrentLicense = computed(() => qcContext.value?.licenses[0] ?? null);

const company = computed<ContextValue | null>(() => {
    if (props.contextCompany) {
        return props.contextCompany;
    }

    return qcCurrentLicense.value?.company
        ? {
              name: qcCurrentLicense.value.company.name,
              href: null,
              color: qcCurrentLicense.value.company.color ?? null,
          }
        : null;
});

const companies = computed<ContextItem[]>(() => {
    if (props.contextCompanies.length > 0) {
        return props.contextCompanies;
    }

    if (props.contextCompany) {
        return [{ id: 'current', ...props.contextCompany }];
    }

    return (qcContext.value?.companies ?? []).map((item) => ({
        id: item.id,
        name: item.name,
        href: null,
        color: item.color ?? null,
    }));
});

const license = computed<ContextValue | null>(() => {
    if (props.contextLicense) {
        return props.contextLicense;
    }

    return qcCurrentLicense.value
        ? {
              name: qcCurrentLicense.value.standard ?? '—',
              href: qcLicenseShow.url(qcCurrentLicense.value.id),
              color: qcCurrentLicense.value.color ?? null,
          }
        : null;
});

const licenses = computed<ContextItem[]>(() => {
    if (props.contextLicenses.length > 0) {
        return props.contextLicenses;
    }

    return (qcContext.value?.licenses ?? []).map((item) => ({
        id: item.id,
        name: item.standard ?? '—',
        href: qcLicenseShow.url(item.id),
        color: item.color ?? null,
    }));
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background">
        <Toaster />
        <!-- Top Header Row: Logo + Org/Company/License + Avatar -->
        <AppHeader
            :organization="organization"
            :company="company"
            :license="license"
            :user="user"
            :organizations="organizations"
            :companies="companies"
            :licenses="licenses"
            :show-context-switchers="!isAdmin"
            :switchable="!isQualityController"
        />

        <!-- Navigation Menu Row -->
        <AppNavigation />

        <!-- Main Content Area -->
        <div class="flex flex-1 flex-col bg-card p-[5px] pt-0">
            <main
                class="flex flex-1 flex-col rounded-lg border bg-page-background px-4 pb-6 sm:px-6 lg:px-8"
            >
                <div class="mx-auto w-full max-w-7xl px-4 pt-6 pb-6 lg:px-8">
                    <slot />
                </div>
            </main>
        </div>

        <!-- Footer -->
        <footer class="shrink-0 bg-card px-4 py-3 sm:px-6 lg:px-8">
            <div
                class="mx-auto max-w-7xl text-center text-sm text-muted-foreground"
            >
                <p>© 2026 Laravel · Crafted by Artisans</p>
            </div>
        </footer>
    </div>
</template>
