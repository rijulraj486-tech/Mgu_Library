# Koha Membership Integration

The website is the application intake system. Koha is the circulation/member authority that issues the final card number. The integration is handled as a CSV round trip plus optional live Koha no-due verification.

## Workflow

1. Applicant submits `membership_form.php`.
2. Admin opens `admin/manage_temporary_memberships.php` or `admin/manage_permanent_memberships.php`.
3. Admin selects applications and clicks **Download Koha CSV**.
4. Koha staff import that CSV through Koha patron import. The website leaves `cardnumber` blank so Koha can issue the number.
5. Koha staff export/return a CSV containing:
   - `cardnumber`
   - `application_id`, or `sort1`, or `userid` in the format `MGUAPP-123`
   - optional `patron_id` / `borrowernumber`
6. Admin uploads that returned CSV through **Import Returned CSV**.
7. The website saves the Koha card number, marks the membership approved, and can mail the approval notice.
8. Admin sends receipt PDFs in bulk from **Bulk Receipt Mail**.
9. Members can view approved details at `membership_status.php` using card number plus date of birth.

## CSV Fields Exported To Koha

The website exports these columns:

```text
application_id, cardnumber, surname, firstname, dateofbirth, sex, address,
phone, email, categorycode, branchcode, dateenrolled, userid, sort1, sort2,
borrowernotes
```

Important matching fields:

- `application_id` is the website `library_membership.id`.
- `userid` is `MGUAPP-{application_id}`.
- `sort1` also stores the application ID.

Any one of those fields can be returned by Koha to match the card number back to the website application.

## Optional Live Koha API Verification

For no-due/final verification, configure the Koha REST API.

Copy:

```php
config/koha.sample.php
```

to:

```php
config/koha.local.php
```

Then fill:

```php
return [
    'base_url' => 'https://YOUR-KOHA-HOST',
    'client_id' => 'YOUR_KOHA_API_CLIENT_ID',
    'client_secret' => 'YOUR_KOHA_API_CLIENT_SECRET',
    'library_id' => '',
    'verify_tls' => true,
    'timeout' => 20,
];
```

Koha REST endpoints used for live verification:

- `POST /api/v1/oauth/token`
- `GET /api/v1/patrons?q={"cardnumber":"..."}`
- `GET /api/v1/patrons/{patron_id}`
- `GET /api/v1/patrons/{patron_id}/checkouts`
- `GET /api/v1/patrons/{patron_id}/account`
