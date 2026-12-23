<?php
// Business details, used by the login dashboard and on invoices.
// Change them here if you put this site on another business's hosting.
// (Opening this file in a browser shows nothing.)
const COMPANY = 'Maxcure Pest Control';
const PHONE = '72079 89304';
const EMAIL = 'maxcurepco@gmail.com';
const ADDRESS = 'H.No 2-99, Ground Floor, Behind Panchayat Office, Nizampet, Hyderabad 500090';
const GSTIN = '';                      // GST number. Leave empty if you have none.
const INVOICE_PREFIX = 'MPC-';         // invoices are numbered MPC-0001, MPC-0002, ...
const PAY_NOTE = 'You can pay by UPI, bank transfer or cash. For any question, call ' . PHONE . '.';

// Private folder for saved records, next to public_html, so the internet cannot open it
function data_dir(): string { return getenv('ENQUIRY_DIR') ?: dirname($_SERVER['DOCUMENT_ROOT']) . '/nivaar-data'; }
