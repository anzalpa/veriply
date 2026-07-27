import { computed } from 'vue';
import { setLayoutProps } from '@inertiajs/vue3';
import {
    licenseReportNavigationItems,
    reportNavigationItems,
} from '@/components/layout/navigation';
import {
    index as licensesIndex,
    show as licenseShow,
} from '@/routes/company/licenses';

/**
 * When a report page is opened inside a license room, re-establish the
 * license context (header switchers) and scope the report submenu to the
 * license so navigating between reports stays in the room. Outside a license
 * room it falls back to the global reports.
 */
export function useLicenseRoomReports(props) {
    if (props.license) {
        setLayoutProps({
            contextCompany: {
                name: props.company.name,
                href: licensesIndex.url(props.company.id),
                color: props.company.color,
            },
            contextCompanies: props.companies.map((company) => ({
                id: company.id,
                name: company.name,
                href: licensesIndex.url(company.id),
                color: company.color,
            })),
            contextLicense: {
                name: props.license.standard,
                href: licenseShow.url({
                    company: props.company.id,
                    license: props.license.id,
                }),
                color: props.license.color,
            },
            contextLicenses: props.licenses.map((license) => ({
                id: license.id,
                name: license.standard,
                href: licenseShow.url({
                    company: props.company.id,
                    license: license.id,
                }),
                color: license.color,
            })),
        });
    }

    return computed(() =>
        props.license
            ? licenseReportNavigationItems(props.company.id, props.license.id)
            : reportNavigationItems,
    );
}
