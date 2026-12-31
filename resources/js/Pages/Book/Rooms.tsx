import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Button, ButtonLink } from '@/Components/ui/Button';
import { Input, Select, Textarea } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import { StateBlock } from '@/Components/ui/States';
import BookingLayout from '@/Layouts/BookingLayout';
import { money, today } from '@/lib/bookings';
import { roomPhoto } from '@/lib/content';
import { useResort } from '@/lib/useResort';

type Search = { check_in?: string; check_out?: string; guests?: string; rooms?: string; type?: string };
type Result = { id: number; slug: string; name: string; bed: string; sleeps: number; price: number | null; free: number; nights: number };

export default function Rooms({ search, results }: { search: Search; results: Result[] | null }) {
    const resort = useResort();
    const [query, setQuery] = useState({ check_in: search.check_in ?? '', check_out: search.check_out ?? '', guests: search.guests ?? '2', rooms: search.rooms ?? '1' });
    const [picked, setPicked] = useState<number | null>(null);
    const form = useForm({ name: '', phone: '', email: '', notes: '' });
    const wanted = Number(search.rooms ?? 1);
    // Coming from a room page, that room is listed first.
    const list = results && [...results].sort((a, b) => Number(b.slug === search.type) - Number(a.slug === search.type));
    const room = list?.find((r) => r.id === picked);

    const find = (e: FormEvent) => {
        e.preventDefault();
        setPicked(null);
        router.get('/book', { ...query, ...(search.type && { type: search.type }) }, { preserveState: true });
    };

    const book = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({ ...data, room_type_id: picked, date: search.check_in, end_date: search.check_out, guests: search.guests, rooms: wanted }));
        form.post('/book/room', { preserveScroll: true });
    };

    const field = (name: keyof typeof query) => ({ value: query[name], onChange: (e: { target: { value: string } }) => setQuery({ ...query, [name]: e.target.value }) });
    const detail = (name: 'name' | 'phone' | 'email' | 'notes') => ({ value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name] });

    return (
        <BookingLayout step={room ? 2 : results ? 1 : 0} title={results ? 'Choose your room' : 'When are you coming?'} intro="Live availability for your dates."
            summary={<div className="flex flex-col gap-3">
                <h2 className="font-display text-3xl font-bold">Your stay</h2>
                <p>{search.check_in ? `${search.check_in} to ${search.check_out}` : 'Pick your dates'}</p>
                {room && <><p className="font-bold">{wanted} × {room.name}</p><p>Total: <b>{money(room.price === null ? null : room.price * room.nights * wanted)}</b></p></>}
                <p className="text-sm text-muted-dark">Faster by phone?</p>
                <ButtonLink href={resort.tel}>Call {resort.phone}</ButtonLink>
            </div>}>
            <Head title="Book a room" />
            <form onSubmit={find} className="grid gap-4 sm:grid-cols-2">
                <Input label="Check in" type="date" required min={today()} {...field('check_in')} />
                <Input label="Check out" type="date" required min={query.check_in || today()} {...field('check_out')} />
                <Input label="Guests" type="number" min={1} required {...field('guests')} />
                <Select label="Rooms" {...field('rooms')}>{[1, 2, 3, 4, 5].map((n) => <option key={n}>{n}</option>)}</Select>
                <Button type="submit" variant="dark" className="sm:col-span-2">Show rooms</Button>
            </form>

            {list && (
                <ul className="mt-6 flex flex-col gap-3">
                    {list.map((r) => {
                        const soldOut = r.free < wanted;

                        return (
                            <li key={r.id} className={`flex flex-wrap items-center gap-4 rounded-2xl border bg-white p-3.5 ${picked === r.id ? 'border-gold-ink ring-2 ring-gold' : 'border-[#d9caa0]'}`}>
                                <img src={roomPhoto} alt="" className="aspect-4/3 w-28 rounded-xl object-cover" />
                                <div className="min-w-40 flex-1">
                                    <b className="text-lg">{r.name}</b>
                                    <div className="text-sm text-muted-light">{r.bed} · sleeps {r.sleeps}</div>
                                    <div className="text-sm font-extrabold">{r.price === null ? 'Rate confirmed by phone' : `${money(r.price)} / night`}</div>
                                </div>
                                <Button variant="dark" disabled={soldOut} onClick={() => setPicked(r.id)}>{soldOut ? 'Sold out' : 'Select'}</Button>
                            </li>
                        );
                    })}
                </ul>
            )}
            {list && list.every((r) => r.free < wanted) && <div className="mt-4"><StateBlock kind="unavailable" /></div>}

            {room && (
                <form onSubmit={book} className="mt-8 grid gap-4 border-t border-field pt-6 sm:grid-cols-2">
                    <h2 className="font-display text-3xl font-bold sm:col-span-2">Your details</h2>
                    <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
                    <Input label="Full name" required autoComplete="name" {...detail('name')} />
                    <Input label="Mobile" type="tel" required autoComplete="tel" {...detail('phone')} />
                    <div className="sm:col-span-2"><Input label="Email (optional)" type="email" autoComplete="email" {...detail('email')} /></div>
                    <div className="sm:col-span-2"><Textarea label="Special requests" {...detail('notes')} /></div>
                    <p className="text-sm text-muted-light sm:col-span-2">No payment now. We call you to confirm, and you pay at the resort.</p>
                    <Button type="submit" className="sm:col-span-2" disabled={form.processing}>Request booking</Button>
                </form>
            )}
        </BookingLayout>
    );
}
