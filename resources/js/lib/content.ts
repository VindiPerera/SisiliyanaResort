export type Room = { id: number; slug: string; name: string; bed: string; sleeps: number; tags: string[]; price: number | null; summary: string; amenities: string[] };
export type Dish = { name: string; text: string; price: number | null };
export type Dayout = { id: number; name: string; photo: string; hours: string; unit: string; price: number | null; text: string; includes: Record<string, string> };
export type Wedding = { id: number; name: string; photo: string; price: number | null; text: string };
export type Offer = { title: string; photo: string; text: string; code: string };
export type Activity = { name: string; photo: string };
export type Shot = { photo: string; category: string; alt: string };

export const photo = (name: string) => `/images/photos/${name}.webp`;

/** No room-interior photos yet, so rooms show the room block. */
export const roomPhoto = photo('rooms-exterior');

/** Prices are never invented: until one is set the site asks guests to call. */
export const price = (amount: number | null, unit = '') =>
    amount === null ? 'Call for rates' : `LKR ${amount.toLocaleString('en-LK')}${unit && ` ${unit}`}`;
