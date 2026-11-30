<?php
/*
 * Postavke za slanje upita sa stranice.
 * Ovu datoteku stavite u glavnu mapu hostinga (/home/...), IZVAN public_html.
 * Upišite lozinku adrese web@bunic-automobili.com između navodnika kod smtp_pass.
 */
return [
    'primatelj'   => 'bunic.limarija@gmail.com',   // kamo stižu upiti
    'posiljatelj' => 'web@bunic-automobili.com',   // adresa s koje stranica šalje
    'smtp_host'   => 'mail.bunic-automobili.com',  // vidi cPanel > Email Accounts > Connect Devices
    'smtp_port'   => 465,                          // 465 (SSL) ili 587
    'smtp_user'   => 'web@bunic-automobili.com',
    'smtp_pass'   => '',   // lozinku upišite SAMO na hostingu, nikad u Git
    'provjeri_certifikat' => true,                 // ako javlja grešku certifikata, stavite false
];
