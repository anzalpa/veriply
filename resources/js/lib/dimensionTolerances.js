/**
 * The pass ranges of IS 303 Table 3 (clause 8.4), worked out from the
 * tolerances stored against the license's standard. Mirrors
 * App\Models\DimensionTolerance so the step shows the same ranges the
 * database states.
 */

/** A tolerance as millimetres, resolving percentages against what it measures. */
const toleranceAmount = (tolerance, unit, reference) =>
    unit === 'percent' ? (reference * tolerance) / 100 : tolerance;

/**
 * The tolerance covering an attribute at the given board thickness. Only
 * thickness itself is banded; every other attribute has a single row.
 */
export const toleranceFor = (tolerances, attribute, thickness) =>
    tolerances.find(
        (tolerance) =>
            tolerance.attribute === attribute &&
            Number(tolerance.min_thickness_mm) <= thickness &&
            (tolerance.max_thickness_mm === null ||
                Number(tolerance.max_thickness_mm) > thickness),
    ) ?? null;

/**
 * The range a measurement has to fall inside to pass, against the value it
 * is measured on: the nominal length, width or thickness of the board, and
 * the length of the edge for squareness and edge straightness.
 *
 * A tolerance with no lower bound states a maximum, so anything from zero up
 * to the limit passes. Null when the standard states no such tolerance.
 */
export const allowedRange = (tolerance, reference) => {
    if (!tolerance) {
        return null;
    }

    const upper = toleranceAmount(
        Number(tolerance.upper),
        tolerance.unit,
        reference,
    );

    if (tolerance.lower === null || tolerance.lower === undefined) {
        return [0, upper];
    }

    const lower = toleranceAmount(
        Number(tolerance.lower),
        tolerance.unit,
        reference,
    );

    return [reference + lower, reference + upper];
};

/**
 * The pass range of a tolerance left in percentage terms, for the
 * measurements that are recorded as a percentage rather than resolved to
 * millimetres. Null when the tolerance is not stated as a percentage.
 */
export const allowedPercentRange = (tolerance) => {
    if (!tolerance || tolerance.unit !== 'percent') {
        return null;
    }

    return [Number(tolerance.lower ?? 0), Number(tolerance.upper)];
};

/** Whether a measurement falls inside a pass range. */
export const inRange = (value, range) => {
    if (!range) {
        return true;
    }

    const number = Number(value);

    return Number.isFinite(number) && number >= range[0] && number <= range[1];
};

/** A pass range as "2437.00 – 2446.00", for showing under the field. */
export const formatRange = (range, decimals = 2) =>
    range
        ? `${range[0].toFixed(decimals)} – ${range[1].toFixed(decimals)}`
        : '';
