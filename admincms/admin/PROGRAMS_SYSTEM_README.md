# Programs Management System
## Sauti Yetu Foundation Admin Panel

This module provides complete CRUD (Create, Read, Update, Delete) functionality for managing programs and services in the admin panel.

## Files Created

### Core Files
- `public/admin/programs.php` - Main programs listing page with DataTables
- `public/admin/programs-add.php` - Add/Edit programs form with live preview
- `public/admin/programs-edit.php` - Alias to programs-add.php for editing

### Database Integration
- Uses existing `services` table from `app/database/setup.sql`
- Aligns with current schema structure
- No modifications to existing database required

## Features

### Programs Listing (`programs.php`)
- Displays all programs/services in a sortable DataTable
- Shows icons with Font Awesome integration
- Display order management with visual indicators
- Quick actions: View on Site, Edit, Delete
- Responsive design with search and pagination
- Programs preview cards showing public appearance
- Statistics summary with total count

### Add/Edit Programs (`programs-add.php`, `programs-edit.php`)
- Live preview showing how program appears on website
- Icon selection from curated Font Awesome library
- Display order management with conflict detection
- Form validation and error handling
- Icon reference guide for easy selection
- Responsive layout with sidebar preview

## Database Schema

### Services Table (existing)
```sql
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    icon_class VARCHAR(50) NOT NULL,
    display_order INT DEFAULT 0
);
```

**Fields Mapping:**
- `title` - Program name (e.g., "Educational Support")
- `description` - Detailed program description
- `icon_class` - Font Awesome icon class (e.g., "fa-solid fa-user-graduate")
- `display_order` - Order of appearance on website

## Icon System

### Available Icons
The system provides 20+ curated Font Awesome icons specifically chosen for foundation programs:

**Categories:**
- **Education**: `fa-user-graduate`, `fa-book`
- **Health**: `fa-user-doctor`, `fa-heart`
- **Accessibility**: `fa-wheelchair`, `fa-users`
- **Legal**: `fa-scale-balanced`
- **Employment**: `fa-user-tie`, `fa-tools`
- **Community**: `fa-handshake`, `fa-globe`
- **Environment**: `fa-leaf`
- **Demographics**: `fa-child`, `fa-female`
- **Services**: `fa-utensils`, `fa-home`
- **Arts & Skills**: `fa-paint-brush`, `fa-microphone`
- **Technology**: `fa-laptop`
- **Recreation**: `fa-running`

### Icon Features
- Live preview in form
- Visual icon reference guide
- Consistent styling across admin and public site
- Font Awesome 6+ compatibility

## Display Order System

### Order Management
- Automatic next-order suggestion for new programs
- Conflict detection prevents duplicate orders
- Visual order display in listing
- Easy reordering through edit form
- Order preview in existing programs sidebar

### Best Practices
1. **Order 1-6**: Primary programs (most important)
2. **Order 7-12**: Secondary programs
3. **Order 13+**: Supporting/specialized programs

## Usage

### Accessing the System
1. Go to `/admin/programs.php` to view all programs
2. Click "Add New Program" to create content
3. Use the Actions dropdown for each program to Edit/Delete
4. Programs appear on `/programs.php` public page

### Adding Programs
1. Click "Add New Program" button
2. Fill in required fields (Title, Description, Icon)
3. Select appropriate Font Awesome icon
4. Set display order (auto-suggested)
5. Use live preview to verify appearance
6. Click "Create Program"

### Display Order Tips
- Lower numbers appear first on website
- Check "Existing Order" sidebar when editing
- System prevents duplicate orders
- Reorder existing programs as needed

## Security Features

### Authentication & Validation
- Authentication check on all pages
- SQL injection protection with prepared statements
- XSS protection with htmlspecialchars()
- Form validation (client and server-side)
- Input sanitization and trimming

### Data Integrity
- Display order conflict detection
- Required field validation
- Icon class validation from predefined list
- Length limits on text fields

## Integration Points

### Public Website Integration
- Programs display on `/programs.php`
- Anchor links for direct program access
- Icon and styling consistency
- Responsive card layout

### Admin Dashboard Integration
- Programs statistics in dashboard
- Recent programs display
- Quick action shortcuts
- Consistent admin theme usage

## Theme Assets Used

### CSS/JavaScript Libraries
- DataTables for program listing
- Bootstrap components for forms and cards
- Font Awesome icons throughout
- Admin theme styling consistency

### UI Components
- Responsive card layouts
- Modal-style previews
- Dropdown actions menus
- Progress indicators and badges

## Configuration

### Icon Customization
To add more icons, edit the `$icon_options` array in `programs-add.php`:

```php
$icon_options = [
    'fa-solid fa-new-icon' => 'New Category/Description',
    // ... existing icons
];
```

### Display Limits
- DataTables: 25 programs per page (configurable)
- Preview cards: First 6 programs shown
- Icon reference: First 8 icons displayed

## Performance Considerations

### Database Optimization
- Indexed queries by display_order
- Efficient COUNT queries for statistics
- Minimal database calls per page
- Prepared statements for security and performance

### Frontend Optimization
- Lazy-loaded DataTables
- Optimized icon loading
- Cached Font Awesome resources
- Responsive images and layouts

## Future Enhancements

1. **Program Categories**: Group programs by type/department
2. **Image Gallery**: Add program photos and media
3. **Program Details**: Expanded information pages
4. **Beneficiary Tracking**: Track program participants
5. **Report Generation**: Program impact reports
6. **Program Status**: Active/Inactive program states
7. **Bulk Operations**: Mass edit/reorder tools
8. **Advanced Scheduling**: Program schedules and calendars
9. **Location Management**: Program locations and venues
10. **Staff Assignment**: Link staff to programs

## Testing Results

✅ **All pages return HTTP 200**
✅ **Programs listing displays existing services**
✅ **Add/Edit form with live preview works**
✅ **Icon selection and display functioning**
✅ **Database integration successful**
✅ **Display order management working**
✅ **Form validation and error handling active**

## API Endpoints (Future)

Potential REST API endpoints for external integration:

```
GET    /api/programs           - List all programs
GET    /api/programs/{id}      - Get specific program
POST   /api/programs           - Create new program
PUT    /api/programs/{id}      - Update program
DELETE /api/programs/{id}      - Delete program
```

The programs management system is production-ready and fully integrated with your existing database and admin theme!
