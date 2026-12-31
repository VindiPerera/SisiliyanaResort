<?php

/*
 * Website content. To publish a price, replace null with a number in rupees,
 * for example 'price' => 12500. While null, the site shows "Call for rates".
 * Then run: php artisan config:clear
 *
 * Rooms, facilities and house rules: taken from the resort's HotelsHippo listing.
 * Menu dishes, day-out, wedding and offer details: design samples, confirm before launch.
 * This file moves into the database when the staff portal is built.
 */

$bath = ['Private bathroom', 'Free toiletries', 'Bathrobe', 'Towels'];
$tech = ['Air conditioning', 'Flat-screen TV', 'Telephone', 'Electric kettle'];

return [
    'rooms' => [
        ['slug' => 'king-suite', 'name' => 'King Suite', 'bed' => '1 king bed', 'sleeps' => 2, 'tags' => ['couple', 'suite'], 'price' => null,
            'summary' => 'A suite with its own living room and a king bed.',
            'amenities' => [...$tech, ...$bath, 'Living room', 'Seating area', 'Desk', 'Safety deposit box', 'Satellite channels', 'Hairdryer', 'Wake-up service']],
        ['slug' => 'deluxe-suite', 'name' => 'Deluxe Suite', 'bed' => '1 queen bed', 'sleeps' => 2, 'tags' => ['couple', 'suite', 'view'], 'price' => null,
            'summary' => 'A queen bed, a separate living room and a view.',
            'amenities' => [...$tech, ...$bath, 'Living room', 'Seating area', 'Dressing room', 'Safety deposit box', 'View']],
        ['slug' => 'deluxe-double', 'name' => 'Deluxe Double Room', 'bed' => '1 double bed', 'sleeps' => 2, 'tags' => ['couple'], 'price' => null,
            'summary' => 'A comfortable double with a desk, seating and a dining area.',
            'amenities' => [...$tech, ...$bath, 'Desk', 'Seating area', 'Dining area', 'Safety deposit box']],
        ['slug' => 'double-room', 'name' => 'Double Room', 'bed' => '1 double bed', 'sleeps' => 2, 'tags' => ['couple', 'view'], 'price' => null,
            'summary' => 'A simple, bright double room with a view.',
            'amenities' => [...$tech, ...$bath, 'Desk', 'Dressing room', 'Tiled floor', 'View']],
        ['slug' => 'classic-triple', 'name' => 'Classic Triple Room', 'bed' => 'Single and larger beds', 'sleeps' => 3, 'tags' => ['family', 'view'], 'price' => null,
            'summary' => 'Room for three friends or a small family.',
            'amenities' => [...$tech, ...$bath, 'Seating area', 'Dressing room', 'Safety deposit box', 'View']],
        ['slug' => 'deluxe-family', 'name' => 'Deluxe Family Room', 'bed' => '3 double beds', 'sleeps' => 6, 'tags' => ['family', 'view'], 'price' => null,
            'summary' => 'Three double beds, so the whole family stays together.',
            'amenities' => [...$tech, ...$bath, 'Dressing room', 'Wardrobe', 'Mosquito net', 'View']],
    ],

    'menu' => [
        'Sri Lankan' => [
            ['name' => 'Rice and curry', 'text' => 'Served with seasonal curries', 'price' => null],
            ['name' => 'Devilled prawns', 'text' => 'Onion, capsicum, chilli', 'price' => null],
            ['name' => 'Watalappan', 'text' => 'Jaggery and coconut', 'price' => null],
        ],
        'Chinese' => [
            ['name' => 'Chicken fried rice', 'text' => 'Full or half portion', 'price' => null],
        ],
        'Western' => [
            ['name' => 'Grilled chicken', 'text' => 'With chips and salad', 'price' => null],
        ],
        'Drinks' => [
            ['name' => 'Fresh juice', 'text' => 'Fruit of the day', 'price' => null],
        ],
    ],

    'dayouts' => [
        ['name' => 'Couple day-out', 'photo' => 'stone-path', 'hours' => '9 am to 5 pm', 'unit' => 'per couple', 'price' => null,
            'text' => 'Lunch, pool time and a quiet corner in the garden.',
            'includes' => ['Welcome drink' => '✓', 'Lunch' => 'Set menu', 'Evening tea' => '✓', 'Pool' => '✓', 'Room to change' => '✓']],
        ['name' => 'Family day-out', 'photo' => 'pool', 'hours' => '9 am to 5 pm', 'unit' => 'per adult', 'price' => null,
            'text' => 'Buffet lunch, the pool and space for the children to run.',
            'includes' => ['Welcome drink' => '✓', 'Lunch' => 'Buffet', 'Evening tea' => '✓', 'Pool' => '✓', 'Room to change' => 'On request']],
        ['name' => 'Group and office day-out', 'photo' => 'lawn-cricket', 'hours' => '9 am to 5 pm', 'unit' => 'per person', 'price' => null,
            'text' => 'Meals, lawn games and group seating.',
            'includes' => ['Welcome drink' => '✓', 'Lunch' => 'Buffet', 'Evening tea' => '✓', 'Pool' => '✓', 'Room to change' => 'On request']],
    ],

    'weddings' => [
        ['name' => 'Silver', 'photo' => 'buffet', 'price' => null, 'text' => 'Hall, buffet menu and basic décor.'],
        ['name' => 'Gold', 'photo' => 'wedding-hall', 'price' => null, 'text' => 'Silver plus stage décor, welcome drinks and a room for the couple.'],
        ['name' => 'Signature', 'photo' => 'garden-lawn', 'price' => null, 'text' => 'Gold plus a premium menu and full décor.'],
    ],

    'offers' => [
        ['title' => 'Weekday stay', 'photo' => 'rooms-exterior', 'text' => 'Staying Monday to Thursday? Ask for our weekday rate.', 'code' => 'STAY'],
        ['title' => 'Family day-out', 'photo' => 'pool', 'text' => 'Bringing children? Ask about family pricing.', 'code' => 'FAMILY'],
        ['title' => 'Early wedding booking', 'photo' => 'wedding-hall', 'text' => 'Planning months ahead? Ask what we can include.', 'code' => 'WED'],
        ['title' => 'Dinner for two', 'photo' => 'food-fried-rice', 'text' => 'Ask for tonight\'s set menu for two.', 'code' => 'DINE'],
    ],

    'activities' => [
        ['name' => 'Swimming pool', 'photo' => 'pool'],
        ['name' => 'Quad bike rides', 'photo' => 'quad-bike'],
        ['name' => 'Target shooting', 'photo' => 'target-shooting'],
        ['name' => 'Lawn cricket', 'photo' => 'lawn-cricket'],
    ],

    'facilities' => [
        'Outdoors' => ['Swimming pool', 'Garden', 'Terrace', 'Picnic area', 'BBQ', 'Outdoor fireplace'],
        'Family and fun' => ['Children\'s playground', 'Board games', 'Karaoke', 'Archery', 'Cycling'],
        'Food and drink' => ['Restaurant', 'Pool bar', 'Room service', 'Breakfast in the room', 'Packed lunches'],
        'Services' => ['Meeting and banquet hall', 'Daily housekeeping', 'Laundry', 'Dry cleaning', 'Air conditioning', 'Family rooms'],
    ],

    'gallery' => [
        ['photo' => 'entrance', 'category' => 'Resort', 'alt' => 'Entrance wall with the resort name'],
        ['photo' => 'name-sign', 'category' => 'Resort', 'alt' => 'Gold name sign on a stone wall'],
        ['photo' => 'garden-lawn', 'category' => 'Resort', 'alt' => 'Lawn and coconut palms'],
        ['photo' => 'garden-walk', 'category' => 'Resort', 'alt' => 'Path through the garden'],
        ['photo' => 'stone-path', 'category' => 'Resort', 'alt' => 'Stone wall and walkway'],
        ['photo' => 'elephant-statue', 'category' => 'Resort', 'alt' => 'Elephant statue'],
        ['photo' => 'water-lilies', 'category' => 'Resort', 'alt' => 'Water lilies'],
        ['photo' => 'rooms-exterior', 'category' => 'Rooms', 'alt' => 'Stone room block with verandah'],
        ['photo' => 'food-fried-rice', 'category' => 'Food', 'alt' => 'Fried rice served at the table'],
        ['photo' => 'buffet', 'category' => 'Food', 'alt' => 'Buffet line'],
        ['photo' => 'pool', 'category' => 'Day-outs', 'alt' => 'Swimming pool'],
        ['photo' => 'quad-bike', 'category' => 'Day-outs', 'alt' => 'Riding a quad bike'],
        ['photo' => 'target-shooting', 'category' => 'Day-outs', 'alt' => 'Target shooting'],
        ['photo' => 'lawn-cricket', 'category' => 'Day-outs', 'alt' => 'Cricket on the lawn'],
        ['photo' => 'wedding-hall', 'category' => 'Weddings', 'alt' => 'Wedding hall set for a reception'],
    ],

    'faqs' => [
        ['q' => 'What are the check-in and check-out times?', 'a' => 'Check in from 1 pm to 2 pm. Check out from 11 am to 12 noon.'],
        ['q' => 'How do I cancel?', 'a' => 'Cancellation and prepayment terms depend on the room and rate. Call us and we will confirm yours before you book.'],
        ['q' => 'Are children welcome?', 'a' => 'Children of any age are welcome. Cots and extra beds are not available, so tell us how many are coming and their ages.'],
        ['q' => 'Are pets allowed?', 'a' => 'No, pets are not allowed.'],
        ['q' => 'Can I smoke or host a party?', 'a' => 'Smoking and parties are allowed. Ask us when booking if you would like a non-smoking room.'],
        ['q' => 'How do I pay?', 'a' => 'Cash, Visa, Mastercard, Maestro or American Express.'],
        ['q' => 'Can I bring outside food or drinks?', 'a' => 'Please call us before your visit to check.'],
        ['q' => 'Privacy', 'a' => 'We count taps on our call and WhatsApp links, with the page they were on, but not who tapped. Details you type into an enquiry form are placed in a WhatsApp message that you choose whether to send.'],
        ['q' => 'Booking terms', 'a' => 'A booking is final once we confirm it by phone or WhatsApp.'],
    ],
];
