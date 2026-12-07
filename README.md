# Restaurant Management System — Hotel Miramar

A PHP and MySQL restaurant management application supporting customer reservations, restaurant administration, waiter operations and billing management.

## Features

- Customer: food menu, gallery, table availability, reservations and Razorpay payment integration.
- Admin: dashboard, menu management, bookings, gallery and order management.
- Waiter: table orders, parcel orders and billing requests.
- Manager: billing management.
- Reservation confirmation emails through PHPMailer.

## Technology Stack

PHP, MySQL, HTML5, CSS3, JavaScript, Razorpay and PHPMailer.

## Requirements

See [requirements.txt](requirements.txt). PHP 8.3 is recommended; PHP 8.3.36 was used during development. Other listed versions are recommendations, not a verified compatibility matrix.

## Installation (Windows / XAMPP)

1. Download or clone this repository.
2. Extract the project into `C:\xampp\htdocs\RMSYSTEM` (avoid nested duplicate folders).
3. Start Apache and MySQL from the XAMPP Control Panel.
4. Open `http://localhost/phpmyadmin/` and create a database named `rms`.
5. Select the database and import `rms.sql` from the project folder.
6. Configure the database connection files in the relevant modules. For a default local XAMPP installation, the host is `localhost`, username is `root`, password is empty and database is `rms`. Use your own settings if different. Copy the supplied example configuration files to their expected filenames if available.
7. Configure Razorpay and SMTP as described below.
8. Open `http://localhost/RMSYSTEM/CLIENT/` in your browser. If a module has no default index page, open its actual entry PHP file.

## Payment Configuration

Create your own Razorpay test API keys and enter them in the local `razorpay_config.php` file using the configuration names expected by the application. Never commit your secret key. Test payments before enabling live mode.

## Email Configuration

Configure PHPMailer with your own SMTP credentials. For Gmail, use `smtp.gmail.com`, port `587`, STARTTLS and an App Password where supported. Keep the password outside tracked source code. If PHPMailer is not bundled, install it using the method required by the existing project code.

## Access and Login

Use the customer registration page and the demo staff accounts provided in the sanitized database export, if included. Otherwise create staff accounts using the application's supported account setup process. Actual module entry URLs and demo credentials must be confirmed by the repository maintainer.

## Troubleshooting

- Database errors: check the database name, credentials and SQL import.
- Missing images: preserve the original folder structure and image paths.
- Payment errors: enable PHP cURL and check Razorpay test credentials.
- Email errors: check SMTP authentication and OpenSSL support.

## Security

Use only sample records in the public database export. Never publish real customer details, passwords, API secrets or SMTP credentials. This project is intended for local development and demonstration; review security before production deployment.

## Developer

Dev Makwana — [GitHub](https://github.com/devmak26)
