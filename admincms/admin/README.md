# Sauti Yetu Foundation - Admin Panel

This is the administrative dashboard for managing the Sauti Yetu Foundation website content.

## Features

- **Dashboard Overview**: Real-time CMS content summary with statistics
- **Content Management**: Manage news articles, programs, team members, and gallery
- **Communication Hub**: Handle contact messages and newsletter management
- **Financial Tracking**: Monitor donations and generate reports
- **System Management**: User management, settings, and backups

## Directory Structure

```
admin/
├── assets/
│   ├── css/
│   │   ├── style.css (Theme CSS)
│   │   └── admin-custom.css (Custom admin styles)
│   ├── js/ (JavaScript files)
│   ├── plugins/ (Third-party plugins)
│   ├── images/ (Admin images and assets)
│   └── icons/ (Icon fonts)
├── components/
│   ├── head.php (HTML head with assets)
│   ├── header.php (Top navigation header)
│   ├── sidebar.php (Left sidebar navigation)
│   ├── footer.php (Footer with scripts)
│   ├── dashboard-cards.php (Dashboard summary cards)
│   ├── recent-activity.php (Recent activity widget)
│   ├── quick-actions.php (Quick action buttons)
│   └── content-overview.php (Content statistics chart)
├── config.php (Admin configuration)
└── index.php (Main dashboard page)
```

## Components

### Reusable Components

1. **Head Component** (`components/head.php`)
   - HTML head section with all CSS assets
   - Meta tags and page titles
   - Theme and custom stylesheets

2. **Header Component** (`components/header.php`)
   - Top navigation bar
   - Search functionality
   - User notifications and profile menu

3. **Sidebar Component** (`components/sidebar.php`)
   - Left navigation menu
   - Organized by content type and functionality
   - Dynamic active state management

4. **Footer Component** (`components/footer.php`)
   - Footer content and copyright
   - JavaScript assets and dependencies
   - Dashboard initialization scripts

5. **Dashboard Cards** (`components/dashboard-cards.php`)
   - CMS content summary cards
   - Real-time statistics from database
   - Color-coded gradient cards

6. **Recent Activity** (`components/recent-activity.php`)
   - Timeline of recent CMS activities
   - Displays latest news and contact messages
   - Scrollable activity feed

7. **Quick Actions** (`components/quick-actions.php`)
   - Shortcut buttons for common tasks
   - System status indicators
   - Easy access to important functions

8. **Content Overview** (`components/content-overview.php`)
   - Content distribution chart
   - Detailed content statistics
   - Visual representation of CMS data

## Configuration

The admin panel uses `config.php` for:
- Database connection functions
- Asset URL generation
- Navigation menu structure
- Content summary retrieval
- Recent activity tracking

## Usage

1. Navigate to `/admin/` to access the dashboard
2. Use the sidebar navigation to access different sections
3. The dashboard provides an overview of all CMS content
4. Quick actions allow rapid content management
5. Real-time statistics help monitor site activity

## Security

- Authentication checks (placeholder implemented)
- Proper escaping of output data
- Database query protection
- Session management ready for implementation

## Dependencies

- Theme assets from parent theme directory
- PHP 7.4+ with MySQLi extension
- Chart.js for data visualization
- Bootstrap 4+ for responsive design
- Font Awesome for icons

## Future Enhancements

- User authentication system
- Role-based permissions
- Advanced analytics integration
- Email notification system
- Automated backup scheduling
- Multi-language support

## Development

To extend the admin panel:
1. Add new components to the `components/` directory
2. Update navigation in `config.php`
3. Create new pages following the existing structure
4. Use reusable components for consistency
5. Follow the established naming conventions

---

**Developed for Sauti Yetu Foundation**  
*Professional CMS Administration Panel*
