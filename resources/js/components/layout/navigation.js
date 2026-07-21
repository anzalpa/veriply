import { dashboard } from '@/routes';
import { index as organisationsIndex } from '@/routes/admin/organisations';
import { index as companyRoomConsignees } from '@/routes/company/consignees';
import {
    index as companyLicenses,
    show as licenseShow,
} from '@/routes/company/licenses';
import {
    product as licenseReportProduct,
    quality as licenseReportQuality,
    resin as licenseReportResin,
} from '@/routes/company/licenses/reports';
import { edit as companySettings } from '@/routes/company/settings';
import { index as companyRoomSuppliers } from '@/routes/company/suppliers';
import { index as organisationCompanies } from '@/routes/organisation/companies';
import { index as organisationConsignees } from '@/routes/organisation/consignees';
import { edit as organisationSettings } from '@/routes/organisation/settings';
import { index as organisationSuppliers } from '@/routes/organisation/suppliers';
import { index as organisationUsers } from '@/routes/organisation/users';
import { index as bookKeepIndex } from '@/routes/qc/book-keep';
import { index as staticBendingReports } from '@/routes/qc/licenses/static-bending-reports';
import { product, quality, resin } from '@/routes/reports';
import { general as settingsGeneral } from '@/routes/settings';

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

export const organisationSettingsNavigationItems = [
    {
        title: 'General',
        description: 'Manage your organisation details.',
        href: organisationSettings().url,
    },
    {
        title: 'User',
        description: 'Manage organisation admins and quality controllers.',
        href: organisationUsers().url,
    },
];

/**
 * Report submenu for the quality controller workflow, scoped to their
 * current license. Every new test report type gets an entry here.
 */
export const qcReportNavigationItems = (licenseId) => [
    {
        title: 'Static bending',
        description: 'Record static bending strength test results.',
        href: staticBendingReports.url(licenseId),
    },
];

/**
 * Menu shown inside the company "room". Entered by opening a company;
 * every item is scoped to that company.
 */
export const companyNavigationItems = (companyId) => [
    {
        type: 'link',
        label: 'Licenses',
        href: companyLicenses.url(companyId),
        matches: [`/company/${companyId}/licenses`],
    },
    {
        type: 'link',
        label: 'Consignees',
        href: companyRoomConsignees.url(companyId),
        matches: [`/company/${companyId}/consignees`],
    },
    {
        type: 'link',
        label: 'Suppliers',
        href: companyRoomSuppliers.url(companyId),
        matches: [`/company/${companyId}/suppliers`],
    },
    {
        type: 'dropdown',
        label: 'Settings',
        matches: [`/company/${companyId}/settings`],
        items: [
            {
                title: 'General',
                description: 'Manage the company details.',
                href: companySettings.url(companyId),
            },
        ],
    },
];

/**
 * Report submenu scoped to a single license room, so navigating between
 * report categories keeps the user inside the license.
 */
export const licenseReportNavigationItems = (companyId, licenseId) => [
    {
        title: 'Resin',
        description: 'Track resin test reports and batch outcomes.',
        href: licenseReportResin.url({
            company: companyId,
            license: licenseId,
        }),
    },
    {
        title: 'Quality',
        description: 'Review quality checks recorded against each license.',
        href: licenseReportQuality.url({
            company: companyId,
            license: licenseId,
        }),
    },
    {
        title: 'Product',
        description: 'Maintain product-level test records and summaries.',
        href: licenseReportProduct.url({
            company: companyId,
            license: licenseId,
        }),
    },
];

/**
 * Menu shown inside the license "room". Entered by opening a license tile;
 * every item is scoped to that license.
 */
export const licenseNavigationItems = (companyId, licenseId) => [
    {
        type: 'link',
        label: 'Overview',
        href: licenseShow.url({ company: companyId, license: licenseId }),
        exact: true,
        matches: [`/company/${companyId}/licenses/${licenseId}`],
    },
    {
        type: 'dropdown',
        label: 'Reports',
        matches: [`/company/${companyId}/licenses/${licenseId}/reports`],
        items: licenseReportNavigationItems(companyId, licenseId),
    },
];

/**
 * Items may declare `roles` (only visible to those roles) or
 * `hiddenForRoles` (visible to everyone except those roles).
 */
export const primaryNavigationItems = [
    {
        type: 'link',
        label: 'Company',
        href: organisationCompanies().url,
        matches: ['/organisation/companies'],
        roles: ['organisation-admin'],
    },
    {
        type: 'link',
        label: 'Consignee',
        href: organisationConsignees().url,
        matches: ['/organisation/consignees'],
        roles: ['organisation-admin'],
    },
    {
        type: 'link',
        label: 'Supplier',
        href: organisationSuppliers().url,
        matches: ['/organisation/suppliers'],
        roles: ['organisation-admin'],
    },
    {
        type: 'link',
        label: 'Dashboard',
        href: dashboard().url,
        matches: ['/dashboard', '/qc/licenses'],
        excludes: ['/static-bending-reports'],
        hiddenForRoles: ['admin', 'organisation-admin'],
    },
    {
        type: 'link',
        label: 'Book keep',
        href: bookKeepIndex().url,
        matches: ['/qc/book-keep'],
        roles: ['quality-controller'],
    },
    {
        type: 'dropdown',
        label: 'Reports',
        matches: ['/reports'],
        contains: ['/static-bending-reports'],
        // Populated per quality controller with their license-scoped reports.
        items: [],
        hiddenForRoles: ['admin', 'organisation-admin'],
    },
    {
        type: 'link',
        label: 'Consignee',
        // `href` is filled per quality controller with their company id.
        href: '#',
        matches: ['/consignees'],
        roles: ['quality-controller'],
        qcScoped: 'consignees',
    },
    {
        type: 'link',
        label: 'Supplier',
        // `href` is filled per quality controller with their company id.
        href: '#',
        matches: ['/suppliers'],
        roles: ['quality-controller'],
        qcScoped: 'suppliers',
    },
    {
        type: 'link',
        label: 'Species',
        // `href` is filled per quality controller with their company id.
        href: '#',
        matches: ['/species'],
        roles: ['quality-controller'],
        qcScoped: 'species',
    },
    {
        type: 'link',
        label: 'Organisations',
        href: organisationsIndex().url,
        matches: ['/admin/organisations'],
        roles: ['admin'],
    },
    {
        type: 'dropdown',
        label: 'Settings',
        matches: ['/organisation/settings', '/organisation/users'],
        items: organisationSettingsNavigationItems,
        roles: ['organisation-admin'],
    },
    {
        type: 'link',
        label: 'Settings',
        href: settingsGeneral().url,
        matches: ['/settings'],
        hiddenForRoles: ['organisation-admin'],
    },
];
