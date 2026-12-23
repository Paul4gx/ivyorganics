<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Product categories
    |--------------------------------------------------------------------------
    |
    | The single source of truth for categories. Keys are what is stored in
    | products.category and used in ?category= links; values are labels.
    |
    */

    'categories' => [
        'face' => 'Face Care',
        'body' => 'Body Care',
        'hair' => 'Hair Care',
        'wellness' => 'Wellness',
        'package' => 'Packages',
    ],

    /*
    | Old category slugs from products.json and old links. They redirect to
    | the canonical key and are normalised in the database by a migration.
    */

    'legacy_categories' => [
        'face-care' => 'face',
        'body-care' => 'body',
        'hair-care' => 'hair',
        'full-package' => 'package',
    ],

    /*
    | Skin and hair concerns used for "Shop by concern". Products are tagged
    | in admin; a concern with no active products is hidden.
    */

    'concerns' => [
        'acne-dark-spots' => 'Acne & dark spots',
        'hair-loss' => 'Hair loss',
        'dry-skin' => 'Dry skin',
        'wellness' => 'General wellness',
    ],

    /*
    | Product types. Courses are sold on the Academy page, are not listed in
    | the shop and never add a delivery fee.
    */

    'types' => [
        'product' => 'Physical product',
        'course' => 'Academy course (no delivery)',
    ],

    'sorts' => [
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'name' => 'Name: A to Z',
    ],

    'per_page' => 12,

];
