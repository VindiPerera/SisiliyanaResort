export type Room = { id: number; slug: string; name: string; bed: string; sleeps: number; tags: string[]; price: number | null; summary: string; amenities: string[]; photos: string[] | null };
export type Dish = { name: string; text: string; price: number | null };
export type Package = { id: number; name: string; photo: string | null; hours: string | null; unit: string; price: number | null; text: string; includes: Record<string, string> | null; event_date: string | null };
export type Dayout = Package;
export type Wedding = Package;
export type Activity = { name: string; photo: string };
export type Shot = { id: number; path: string; category: string; alt: string };

export const photo = (name: string) => `/images/photos/${name}.webp`;

/** Shown until a room or package has its own photo. */
export const fallbackPhoto = photo('garden-lawn');

export const roomPhoto = (room: { photos: string[] | null }) => room.photos?.[0] ?? fallbackPhoto;

/** Prices are never invented: until one is set the site asks guests to call. */
export const price = (amount: number | null, unit = '') =>
    amount === null ? 'Call for rates' : `LKR ${amount.toLocaleString('en-LK')}${unit && ` ${unit}`}`;
