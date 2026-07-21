/**
 * The test date for a report on an invoice: one week before the invoice
 * date, stepped back to the nearest working day on or before it.
 *
 * @param {string} invoiceDate  The invoice date as YYYY-MM-DD.
 * @param {number[]} workingDays  ISO weekdays the company works, 1-7.
 * @returns {string} The test date as YYYY-MM-DD.
 */
export const generateReportDate = (invoiceDate, workingDays = []) => {
    const date = new Date(`${invoiceDate}T00:00:00`);
    date.setDate(date.getDate() - 7);

    const working =
        workingDays.length > 0 ? workingDays : [1, 2, 3, 4, 5, 6, 7];

    for (let step = 0; step < 14; step += 1) {
        const iso = date.getDay() === 0 ? 7 : date.getDay();

        if (working.includes(iso)) {
            break;
        }

        date.setDate(date.getDate() - 1);
    }

    // Format from local parts; toISOString() would shift the day in
    // timezones ahead of UTC.
    const pad = (value) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
};
