<?php
/* ============================================================================
   autogallery — settings

   This is the only file you need to edit. Change a value, save, reload the
   page. There is no build step and nothing to compile.
   ============================================================================ */

// Refuse to run if loaded directly rather than through the application.
if (!defined('AUTOGALLERY')) {
    http_response_code(404);
    exit;
}

return [

    /* ------------------------------------------------------------------
       Identity
       ------------------------------------------------------------------ */

    // The wordmark in the top-left corner. This is your logo.
    'logo_text' => 'autogallery',

    // The small line beneath it. Set to '' to hide it.
    'logo_tagline' => 'an automated gallery engine',

    // Use an image instead of text. Put the file in assets/ and write
    // 'assets/my-logo.svg' here. Leave '' to use the text above.
    'logo_image' => '',

    // Shown in the browser tab and in search results.
    'site_title' => 'autogallery',
    'site_description' => 'An automated gallery engine.',

    // The big heading and the line under it on the home page.
    'home_heading' => 'Pictures',
    'intro' => 'Everything below is a folder of photographs. Add a folder to gallery/ and it appears here.',

    // Shown at the bottom of every page.
    'footer_note' => 'Built with autogallery.',

    /* ------------------------------------------------------------------
       Colour
       Three values re-tone the whole site. Any CSS colour works.
       ------------------------------------------------------------------ */

    'accent' => '#1f4a7a',   // links, focus rings, the active menu underline
    'paper'  => '#e8e9e9',   // page background
    'ink'    => '#15181b',   // text

    /* ------------------------------------------------------------------
       Gallery
       ------------------------------------------------------------------ */

    // Where your folders of pictures live, relative to this file.
    'gallery_dir' => 'gallery',

    // Width in pixels of the thumbnails in the grid.
    'thumb_width' => 800,

    // Width of the picture shown when a visitor clicks a thumbnail.
    // Set to 0 to serve the original file untouched.
    'large_width' => 1800,

    // JPEG/WebP quality for generated images, 1-100.
    'thumb_quality' => 82,

    // Show the picture count beside each album name.
    'show_counts' => true,

    // Write menu entries as paths (gallery/kitchen) rather than names
    // (Kitchen). This is the house style; set false for plain titles.
    'path_style_nav' => true,

    // Which file extensions count as pictures.
    'extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'],

    /* ------------------------------------------------------------------
       Contact
       Put your email address here and it becomes a link in the footer and
       on a small contact page in the menu. Leave it '' and both disappear.
       ------------------------------------------------------------------ */

    'contact_email' => 'hello@example.com',

    // Optional extra details shown on the contact page, under the email.
    'contact_phone' => '',
    'contact_address' => '',

    // The contact page in the menu. Set to false to keep the footer email
    // link but drop the separate page.
    'contact_page' => true,
    'contact_heading' => 'Contact',
    'contact_intro' => 'Get in touch about prints, commissions, or anything you saw here.',

    /* ------------------------------------------------------------------
       URLs
       ------------------------------------------------------------------ */

    // true  -> /gallery/kitchen        (needs the included .htaccess)
    // false -> /index.php?album=kitchen  (works on any host)
    // If your links 404 after installing, set this to false.
    'pretty_urls' => true,
];
