# Sauti Yetu Foundation Admin CMS

A modern admin panel built with Laravel 12 backend and Vue 3 frontend for managing the Sauti Yetu Foundation website content.

## Features

- ✅ Laravel 12 backend with Sanctum authentication
- ✅ Vue 3 + Vite frontend admin SPA
- ✅ Role-based access control (RBAC)
- ✅ Responsive admin dashboard
- ✅ REST API for public content
- ✅ Image optimization pipeline (planned)
- ✅ Multi-domain support

## Domain Architecture

- **Main Site**: `https://sautiyetufoundation.or.tz`
- **Admin Panel**: `https://admin.sautiyetufoundation.or.tz`
- **API**: `https://api.sautiyetufoundation.or.tz`

## Prerequisites

- PHP 8.2+
- Node.js 18+
- MySQL 8.0+
- Composer
- npm

## Setup Instructions (PowerShell)

### 1. Install Dependencies

```powershell
# Backend dependencies
composer install

# Frontend dependencies
npm install
```

### 2. Environment Configuration

```powershell
# Copy environment file
copy .env.example .env

# Generate application key
php artisan key:generate
```

### 3. Configure Environment Variables

Edit `.env` file with your settings:

```env
APP_NAME="Sauti Yetu Foundation"
APP_URL=https://api.sautiyetufoundation.or.tz

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sauti_yetu_foundation
DB_USERNAME=root
DB_PASSWORD=your_password

SESSION_DOMAIN=.sautiyetufoundation.or.tz
SANCTUM_STATEFUL_DOMAINS=admin.sautiyetufoundation.or.tz,api.sautiyetufoundation.or.tz
```

### 4. Database Setup

```powershell
# Run migrations (will use existing data if present)
php artisan migrate

# Create storage link for file uploads
php artisan storage:link
```

### 5. Development Server

```powershell
# Start Laravel development server
php artisan serve

# In another terminal, start Vite dev server
npm run dev
```

### 6. Production Build

```powershell
# Build frontend assets for production
npm run build
```

## Testing

```powershell
# Run backend tests
vendor/bin/phpunit

# Run specific test
vendor/bin/phpunit tests/Feature/AdminAuthTest.php
```

## API Documentation

### Authentication Endpoints

- `GET /sanctum/csrf-cookie` - Get CSRF cookie
- `POST /api/admin/login` - Admin login
- `POST /api/admin/logout` - Admin logout  
- `GET /api/admin/me` - Get current user

### Public Endpoints (No Auth Required)

- `GET /api/v1/news` - Get news articles
- `GET /api/v1/pages/{slug}` - Get page content
- `GET /api/v1/sliders` - Get slider images
- `GET /api/v1/gallery` - Get gallery images
- `GET /api/v1/team` - Get team members
- `GET /api/v1/events` - Get events
- `POST /api/v1/contact-messages` - Submit contact form
- `POST /api/v1/donations` - Submit donation

### Admin Endpoints (Auth + Permissions Required)

- `GET /api/admin/users` - List admin users
- `POST /api/admin/users` - Create admin user
- `GET /api/admin/roles` - List roles
- `GET /api/admin/permissions` - List permissions

## User Roles

- **Super Admin**: Full system access (you, the developer)
- **Admin**: General administrative access (IT person)
- **Editor**: Content management access
- **Moderator**: Basic content and communication access
- **Viewer**: Read-only access

## Default Login Credentials

The system uses existing admin users from the database backup. You can login with:

- Email: `admin@sautiyetu.org`
- Password: (check existing password_hash in database)

Or create a new admin user via database seeder (TODO).

## File Structure

```
├── app/
│   ├── Models/
│   │   ├── AdminUser.php          # Admin authentication model
│   │   ├── Role.php               # User roles
│   │   └── Permission.php         # System permissions
│   └── Http/
│       ├── Controllers/Api/Admin/ # Admin API controllers
│       └── Middleware/            # Permission middleware
├── resources/
│   ├── js/admin/                  # Vue 3 admin SPA
│   │   ├── components/           # Vue components
│   │   ├── pages/                # Vue pages
│   │   ├── stores/               # Pinia stores
│   │   └── router/               # Vue Router config
│   └── views/admin/              # Blade templates
├── routes/
│   ├── api.php                   # API routes
│   └── web.php                   # Web routes (includes admin SPA)
└── tests/
    └── Feature/                  # PHPUnit tests
```

## Development Workflow

1. **Backend**: Add new API endpoints in `routes/api.php`
2. **Frontend**: Add new pages in `resources/js/admin/pages/`
3. **Database**: Create migrations for schema changes
4. **Tests**: Add tests in `tests/Feature/`

## Troubleshooting

### CORS Issues
- Verify `SANCTUM_STATEFUL_DOMAINS` in `.env`
- Check `config/cors.php` allowed origins

### Authentication Issues
- Clear config cache: `php artisan config:clear`
- Check session domain configuration
- Verify admin user status is 'active'

### Frontend Issues
- Clear browser cookies
- Check console for JavaScript errors
- Verify Vite dev server is running

## Contributing

1. Create feature branch
2. Make changes with tests
3. Ensure tests pass
4. Submit pull request

## License

Private project for Sauti Yetu Foundation.
