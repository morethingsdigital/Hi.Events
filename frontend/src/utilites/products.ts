import {Attendee, Product, ProductPriceType} from "../types.ts";

export const getAttendeeProductTitle = (attendee: Attendee, product: Product): string => {
    if (product.type !== ProductPriceType.Tiered) {
        return product.title;
    }

    const productPrice = product.prices
        ?.find(price => price.id === attendee.product_price_id);

    return product.title + (productPrice?.label ? ` - ${productPrice.label}` : '');
}

export const getAttendeeProductPrice = (attendee: Attendee, product: Product): number => {
    const productPrice = product.prices
        ?.find(price => price.id === attendee.product_price_id);

    // EMAH: show the gross price on the ticket instead of the net price
    return productPrice?.price_including_taxes_and_fees ?? productPrice?.price ?? 0;
}
