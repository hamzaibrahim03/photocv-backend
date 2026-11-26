# PhotoCV – Backend API

The **Laravel 11 REST API** behind PhotoCV, a platform for **photography clubs and photographers**. Clubs run their website, members, competitions, events and galleries from one dashboard; photographers manage their portfolio, gear and photo sales.

This repository is the API. The web app that uses it is in [**photocv-frontend-react**](https://github.com/hamzaibrahim03/photocv-frontend-react).

## What the API covers

- **Clubs**: multi-step club sign-up, club settings (general, appearance, membership, content, privacy) and a public club website. Each club is served on **its own subdomain**.
- **Members**: membership requests, member profiles, awards, notes, notices, social links and personal website settings.
- **Competitions**: seasons, entries, judges, **image scoring**, comments and published results.
- **Events, news, pages and galleries**: club content with images, plus event bookings.
- **Photographers**: dashboard, **photo sales** and sale requests, notices.
- **Learning tools**: gear library, gear wishlist, practice and class logs, cheat sheets, planned locations and days out.
- **Notifications** and **global search**.
- **Super admin**: all clubs, user profiles, roles and platform-wide settings.

## Roles

Access is role-based ([spatie/laravel-permission](https://spatie.be/docs/laravel-permission)):

| Role | Can do |
|---|---|
| `super_admin` | Manage every club, profile, role and platform setting |
| `club_admin` | Run a club: settings, members, competitions, events, news, pages, galleries |
| `Secretary` | Manage competitions and publish results |
| `judge` | Review competition entries and score images |
| `speaker` | Manage the events they speak at |
| `member` | Enter competitions, manage their own gallery, gear and logs |

## Tech stack

- **PHP 8.2**, **Laravel 11**
- **Laravel Sanctum** (Bearer-token auth) and **tymon/jwt-auth**
- **spatie/laravel-permission** for roles
- **AWS S3** (via the AWS SDK) for image storage, **Intervention Image** for resizing
- **Yajra DataTables** for server-side tables
- MySQL (or any database Laravel supports)

## API structure

All routes are versioned under **`/api/v1`** (see [`routes/api.php`](routes/api.php), about 200 routes). Controllers are grouped by who uses them:

```
app/Http/Controllers/v1/
  ClubAdmin/     club dashboard, settings, competitions, events, news, galleries, roles
  ClubPublic/    public club website data
  Judge/         judging panel and scoring
  Member/        gear, bookings, logs, notes, wishlist, saved library
  Photographer/  dashboard, sales, sale requests, notices
  Public/        public directory
  Super/         super admin
  AuthController, SignUpController, AccountController, GlobalSearchController, ...
app/Models/          50 Eloquent models
app/Repositories/    data-access layer used by the controllers
app/Services/        business logic
database/migrations/ database schema
database/seeders/    roles, demo users, clubs, competitions, events, news and more
```

## Run it locally

**You'll need:** PHP 8.2+, Composer and MySQL.

1. **Get the code and install packages:**
   ```bash
   git clone https://github.com/hamzaibrahim03/photocv-backend.git
   cd photocv-backend
   composer install
   ```
2. **Create a `.env` file** in the project folder with these settings, and create an empty `photocv` database in MySQL:
   ```env
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=photocv
   DB_USERNAME=root
   DB_PASSWORD=

   # Image storage. Use "local" for development, or "s3" with the AWS_* settings below.
   FILESYSTEM_DISK=local
   AWS_ACCESS_KEY_ID=
   AWS_SECRET_ACCESS_KEY=
   AWS_DEFAULT_REGION=
   AWS_BUCKET=
   ```
3. **Generate keys, build the database and start the server:**
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   php artisan migrate --seed
   php artisan serve
   ```

The API is then at `http://127.0.0.1:8000/api/v1`. `migrate --seed` creates the roles and demo data (users, clubs, competitions, events, news, galleries and gear).

## Author

**Hamza Ibrahim** – [GitHub](https://github.com/hamzaibrahim03)
