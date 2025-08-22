# Sauti Yetu Foundation Website

This is the Vue 3 + Vite Single Page Application (SPA) for Sauti Yetu Foundation, converted from the original static website with API integration and fallback data support.

## Features

- **Vue 3 SPA**: Modern single-page application with Vue Router
- **API Integration**: Uses Axios for dynamic content loading
- **Fallback System**: Displays static content when API is unavailable
- **Responsive Design**: Mobile-first responsive design using Bootstrap 5
- **Asset Preservation**: All original images and styles preserved in `/public/Sauti-Yetu-main/`
- **Error Pages**: Custom 404 and 500 error pages
- **Interactive Components**: Bootstrap carousel, lightbox gallery, forms

## Project Structure

```
website/
├── public/
│   ├── Sauti-Yetu-main/          # Original static site assets (unchanged)
│   └── fallback/                 # JSON fallback data for each page
├── src/
│   ├── components/               # Reusable Vue components
│   │   ├── AppHeader.vue        # Navigation header
│   │   ├── AppFooter.vue        # Site footer
│   │   └── DefaultLayout.vue    # Main layout wrapper
│   ├── pages/                   # Page components
│   │   ├── Home.vue            # Homepage (/)
│   │   ├── About.vue           # About Us (/about-us)
│   │   ├── Contact.vue         # Contact (/contact)
│   │   ├── Donate.vue          # Donate (/donate)
│   │   ├── Gallery.vue         # Gallery (/gallery)
│   │   ├── News.vue            # News (/news)
│   │   ├── Team.vue            # Our Team (/team)
│   │   ├── Programs.vue        # Programs (/programs)
│   │   ├── Error404.vue        # 404 error page
│   │   └── Error500.vue        # 500 error page
│   ├── services/
│   │   └── api.js              # Axios API service
│   └── router/
│       └── index.js            # Vue Router configuration
└── e2e/                        # End-to-end tests
```

## Development Setup

### Prerequisites
- Node.js (v16 or higher)
- npm

### Installation & Running

```powershell
# Navigate to project directory
cd website

# Install dependencies
npm install

# Start development server
npm run dev

# Open browser to http://localhost:5173
```

### Build for Production

```powershell
# Build the application
npm run build

# Preview the build locally
npm run preview
```

## API Integration

### Fallback System
Each page loads fallback data immediately, then attempts to fetch updated content from the API:

1. **Fast Load**: Page renders instantly with fallback JSON data
2. **API Fetch**: Attempts to load dynamic content via Axios
3. **Graceful Degradation**: If API fails, fallback content remains visible

### Environment Variables

Create `.env.development` (for development) or `.env.production` (for production):

```env
# Set to true to test fallback data (simulates API failure)
VITE_FAKE_API=false

# API base URL
VITE_API_BASE=https://api.sautiyetu.org/api
```

### API Endpoints

The system expects these API endpoints:

- `GET /api/pages/index` - Homepage data
- `GET /api/pages/about-us` - About page data
- `GET /api/pages/contact` - Contact page data
- `GET /api/pages/donate` - Donate page data
- `GET /api/pages/gallery` - Gallery page data
- `GET /api/pages/news` - News page data
- `GET /api/pages/team` - Team page data
- `GET /api/pages/programs` - Programs page data

Each endpoint should return JSON in this format:
```json
{
  "title": "Page Title",
  "bodyHtml": "<div>Page content HTML</div>",
  "images": ["/Sauti-Yetu-main/image1.jpg"],
  "meta": {
    "description": "Page description",
    "keywords": "page, keywords"
  }
}
```

## Testing

### Manual Testing
1. Start dev server: `npm run dev`
2. Visit each route: `/`, `/about-us`, `/contact`, etc.
3. Verify images load from `/Sauti-Yetu-main/`
4. Test API fallback by setting `VITE_FAKE_API=true`

### Automated Tests
```powershell
# Run end-to-end tests
npm run test:e2e

# Run unit tests
npm run test:unit
```

## Verification Checklist

- [ ] All routes render correctly (/, /about-us, /contact, /donate, /gallery, /news, /team, /programs)
- [ ] Images load from `/Sauti-Yetu-main/` directory
- [ ] Navigation works between all pages
- [ ] Bootstrap carousel functions on homepage
- [ ] Lightbox works in gallery (if implemented)
- [ ] Contact form submits to correct endpoint
- [ ] Newsletter form works in footer
- [ ] 404 page displays for invalid routes
- [ ] Fallback data displays when `VITE_FAKE_API=true`
- [ ] No JavaScript errors in browser console
- [ ] Mobile responsive design works

## Asset Management

- **Original Files**: All files in `public/Sauti-Yetu-main/` remain unchanged
- **Asset URLs**: Reference assets as `/Sauti-Yetu-main/filename.ext`
- **Fallback Data**: Located in `public/fallback/*.json`

## Deployment Notes

### Vite Configuration
The site uses Vite's default configuration with history mode routing. Ensure your web server:

1. **Serves Static Files**: `public/` directory contents served at root
2. **SPA Fallback**: Unknown routes should serve `index.html`
3. **Asset Paths**: Static assets remain accessible at original paths

### Server Configuration Example (Apache)
```apache
<IfModule mod_rewrite.c>
  RewriteEngine On
  RewriteBase /
  RewriteRule ^index\.html$ - [L]
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteRule . /index.html [L]
</IfModule>
```

### Server Configuration Example (Nginx)
```nginx
location / {
  try_files $uri $uri/ /index.html;
}
```

## Support

For questions or issues with this implementation, contact the development team or refer to:
- [Vue.js Documentation](https://vuejs.org)
- [Vite Documentation](https://vitejs.dev)
- [Vue Router Documentation](https://router.vuejs.org)

## License

© Sauti Yetu Foundation. All rights reserved.
