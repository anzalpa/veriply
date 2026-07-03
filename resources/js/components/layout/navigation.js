import { dashboard } from '@/routes';
import { general as settingsGeneral } from '@/routes/settings';
import { product, quality, resin } from '@/routes/reports';

export const reportNavigationItems = [
    {
        title: 'Resin',
        description: 'Track resin test reports and batch outcomes.',
        href: resin().url,
    },
    {
        title: 'Quality',
        description: 'Review quality checks recorded against each license.',
        href: quality().url,
    },
    {
        title: 'Product',
        description: 'Maintain product-level test records and summaries.',
        href: product().url,
    },
];

export const primaryNavigationItems = [
    {
        type: 'link',
        label: 'Dashboard',
        href: dashboard().url,
        matches: ['/dashboard'],
    },
    {
        type: 'dropdown',
        label: 'Reports',
        matches: ['/reports'],
        items: reportNavigationItems,
    },
    {
        type: 'link',
        label: 'Settings',
        href: settingsGeneral().url,
        matches: ['/settings'],
    },
];
