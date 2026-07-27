import {
    Activity,
    Boxes,
    Building2,
    FlaskConical,
    Layers,
    Settings,
    ShieldCheck,
    SquareStack,
    Truck,
    Users,
} from '@lucide/vue';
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
import { index as qcConsignees } from '@/routes/qc/companies/consignees';
import { index as qcSpecies } from '@/routes/qc/companies/species';
import { index as qcSuppliers } from '@/routes/qc/companies/suppliers';
import { index as qcInvoices } from '@/routes/qc/invoices';
import { index as staticBendingReports } from '@/routes/qc/licenses/static-bending-reports';
import { product, quality, resin } from '@/routes/reports';
import { general as settingsGeneral } from '@/routes/settings';

export const reportNavigationItems = [
    {
        icon: FlaskConical,
        title: 'Resin',
        description: 'Track resin test reports and batch outcomes.',
        href: resin().url,
    },
    {
        icon: ShieldCheck,
        title: 'Quality',
        description: 'Review quality checks recorded against each license.',
        href: quality().url,
    },
    {
        icon: Boxes,
        title: 'Product',
        description: 'Maintain product-level test records and summaries.',
        href: product().url,
    },
];

export const organisationSettingsNavigationItems = [
    {
        icon: Settings,
        title: 'General',
        description: 'Manage your organisation details.',
        href: organisationSettings().url,
    },
    {
        icon: Users,
        title: 'User',
        description: 'Manage organisation admins and quality controllers.',
        href: organisationUsers().url,
    },
    {
        icon: Truck,
        title: 'Consignee',
        description: 'Manage the recipients goods are delivered to.',
        href: organisationConsignees().url,
    },
    {
        icon: Building2,
        title: 'Supplier',
        description: 'Manage the suppliers materials are bought from.',
        href: organisationSuppliers().url,
    },
];

/**
 * Settings menu for a quality controller, scoped to their company. The
 * lists they maintain live here rather than in the main menu, which is
 * kept for the work itself.
 */
export const qcSettingsNavigationItems = (companyId) => [
    {
        icon: Settings,
        title: 'General',
        description: 'Manage your account details.',
        href: settingsGeneral().url,
    },
    {
        icon: Truck,
        title: 'Consignee',
        description: 'Manage the recipients goods are delivered to.',
        href: qcConsignees.url(companyId),
    },
    {
        icon: Building2,
        title: 'Supplier',
        description: 'Manage the suppliers materials are bought from.',
        href: qcSuppliers.url(companyId),
    },
    {
        icon: Layers,
        title: 'Core veneer species',
        description: 'Order the species used for core veneer by usage.',
        href: qcSpecies.url(companyId, { query: { type: 'core_veneer' } }),
    },
    {
        icon: SquareStack,
        title: 'Face veneer species',
        description: 'Order the species used for face veneer by usage.',
        href: qcSpecies.url(companyId, { query: { type: 'face_veneer' } }),
    },
];

/**
 * Report submenu for the quality controller workflow, scoped to their
 * current license. Every new test report type gets an entry here.
 */
export const qcReportNavigationItems = (licenseId) => [
    {
        icon: Activity,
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
                icon: Settings,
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
        icon: FlaskConical,
        title: 'Resin',
        description: 'Track resin test reports and batch outcomes.',
        href: licenseReportResin.url({
            company: companyId,
            license: licenseId,
        }),
    },
    {
        icon: ShieldCheck,
        title: 'Quality',
        description: 'Review quality checks recorded against each license.',
        href: licenseReportQuality.url({
            company: companyId,
            license: licenseId,
        }),
    },
    {
        icon: Boxes,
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
        type: 'link',
        label: 'Invoice',
        href: qcInvoices().url,
        matches: ['/qc/invoices'],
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
        label: 'Organisations',
        href: organisationsIndex().url,
        matches: ['/admin/organisations'],
        roles: ['admin'],
    },
    {
        type: 'dropdown',
        label: 'Settings',
        matches: [
            '/organisation/settings',
            '/organisation/users',
            '/organisation/consignees',
            '/organisation/suppliers',
        ],
        items: organisationSettingsNavigationItems,
        roles: ['organisation-admin'],
    },
    {
        type: 'dropdown',
        label: 'Settings',
        // The company-scoped lists live under `/qc/companies`; `items` is
        // filled per quality controller with their company id.
        matches: ['/settings', '/qc/companies'],
        items: [],
        roles: ['quality-controller'],
        qcSettings: true,
    },
    {
        type: 'link',
        label: 'Settings',
        href: settingsGeneral().url,
        matches: ['/settings'],
        hiddenForRoles: ['organisation-admin', 'quality-controller'],
    },
];
