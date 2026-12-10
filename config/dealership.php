<?php
// Addresses used inside the API answers
return [
    // this backend: links to uploaded photos and to sales
    'api_url' => env('APP_URL', 'http://localhost:8000'),
    // the frontend's live site: car pages, sample photos and "self" links (the API documentation wants live-site links)
    'website_url' => env('PUBLIC_LINK_BASE_URL', 'https://dk129213.github.io/FrontEndProject'),
];
