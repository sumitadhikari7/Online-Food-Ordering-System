<?php
/*
 * Site-wide settings. Change the text here and it updates everywhere
 * (header, footer, contact page, emails, etc.).
 */
define('SITE_NAME',    'Bhokluma');
define('SITE_TAGLINE', 'Fast and fresh, delicious meals');
define('SITE_ADDRESS', 'Kathmandu, Nepal');
define('SITE_EMAIL',   getenv('SITE_EMAIL') ?: 'youremail@gmail.com');
define('SITE_PHONE',   '98xxxxxxxxx');

define('CURRENCY', 'Rs.');   // shown before every price
define('MAX_QTY',  10);      // most of one item a customer can order

// Menu categories. These must match the `category` ENUM in the foods table.
define('CATEGORIES', ['Starters', 'Main Course', 'Desserts', 'Beverages', 'Specials']);
