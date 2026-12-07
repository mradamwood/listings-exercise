const priceFormatter = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
    maximumFractionDigits: 0,
});

export function formatPrice(price) {
    return priceFormatter.format(price);
}

export function formatDate(iso) {
    if (!iso) {
        return null;
    }

    return new Intl.DateTimeFormat('en-GB', { dateStyle: 'long' }).format(new Date(iso));
}

/**
 * A one-line summary of a search's criteria, e.g.
 * "£200,000 – £300,000 · 2+ beds · Flat · Manchester".
 *
 * Takes the snake_case criteria as the server sends them. The property type is
 * looked up in the server's `propertyTypes` options, so labels stay defined in
 * one place (the PropertyType enum).
 */
export function describeCriteria(criteria, propertyTypes = []) {
    const { min_price, max_price, min_bedrooms, property_type, region } = criteria;
    const parts = [];

    if (min_price && max_price) {
        parts.push(`${formatPrice(min_price)} – ${formatPrice(max_price)}`);
    } else if (max_price) {
        parts.push(`Up to ${formatPrice(max_price)}`);
    } else if (min_price) {
        parts.push(`From ${formatPrice(min_price)}`);
    }

    if (min_bedrooms) {
        parts.push(`${min_bedrooms}+ beds`);
    }

    if (property_type) {
        parts.push(propertyTypes.find((type) => type.value === property_type)?.label ?? property_type);
    }

    if (region) {
        parts.push(region);
    }

    return parts.length ? parts.join(' · ') : 'Any property';
}
