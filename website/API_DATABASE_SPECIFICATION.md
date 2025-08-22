# Sauti Yetu Foundation - API & Database Specification

## Overview
This document outlines the recommended database structure and API endpoints for the Sauti Yetu Foundation website backend.

## Database Schema Design

### 1. Pages Table
**Purpose**: Store basic page content and metadata
```sql
CREATE TABLE pages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    slug VARCHAR(100) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    body_html TEXT,
    meta_description TEXT,
    meta_keywords TEXT,
    status ENUM('draft', 'published', 'archived') DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### 2. News/Articles Table
**Purpose**: Store news articles and blog posts
```sql
CREATE TABLE news_articles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    slug VARCHAR(100) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    excerpt TEXT,
    content TEXT,
    featured_image VARCHAR(500),
    author_id INT,
    publish_date DATE,
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    views_count INT DEFAULT 0,
    instagram_link VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status_date (status, publish_date),
    INDEX idx_slug (slug)
);
```

### 3. Team Members Table
**Purpose**: Store team member information
```sql
CREATE TABLE team_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    position VARCHAR(255) NOT NULL,
    department ENUM('leadership', 'management', 'staff') NOT NULL,
    bio TEXT,
    photo_url VARCHAR(500),
    email VARCHAR(255),
    phone VARCHAR(50),
    facebook_url VARCHAR(500),
    instagram_url VARCHAR(500),
    youtube_url VARCHAR(500),
    linkedin_url VARCHAR(500),
    display_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_department_order (department, display_order),
    INDEX idx_status (status)
);
```

### 4. Programs/Services Table
**Purpose**: Store organization programs and services
```sql
CREATE TABLE programs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    slug VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    icon_class VARCHAR(100), -- Font Awesome class name
    category VARCHAR(100),
    full_description TEXT,
    image_url VARCHAR(500),
    status ENUM('active', 'inactive') DEFAULT 'active',
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category_order (category, display_order),
    INDEX idx_status (status)
);
```

### 5. Gallery Images Table
**Purpose**: Store gallery images and albums
```sql
CREATE TABLE gallery_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255),
    description TEXT,
    image_url VARCHAR(500) NOT NULL,
    thumbnail_url VARCHAR(500),
    album_id INT,
    alt_text VARCHAR(255),
    display_order INT DEFAULT 0,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active',
    INDEX idx_album_order (album_id, display_order),
    INDEX idx_status (status)
);

CREATE TABLE gallery_albums (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    cover_image_id INT,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active'
);
```

### 6. Carousel Slides Table
**Purpose**: Store homepage carousel slides
```sql
CREATE TABLE carousel_slides (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    subtitle VARCHAR(255),
    image_url VARCHAR(500) NOT NULL,
    link_url VARCHAR(500),
    link_text VARCHAR(100),
    display_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_status (display_order, status)
);
```

### 7. Statistics/Counters Table
**Purpose**: Store organization statistics for homepage counters
```sql
CREATE TABLE organization_stats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    stat_key VARCHAR(100) UNIQUE NOT NULL,
    stat_value VARCHAR(50) NOT NULL,
    stat_label VARCHAR(100) NOT NULL,
    display_order INT DEFAULT 0,
    icon_class VARCHAR(100),
    status ENUM('active', 'inactive') DEFAULT 'active',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Sample data
INSERT INTO organization_stats (stat_key, stat_value, stat_label, display_order) VALUES
('students', '5000+', 'Students', 1),
('schools', '200+', 'Schools', 2),
('individuals', '3000+', 'Individuals', 3),
('families', '2000+', 'Families', 4);
```

### 8. Contact Information Table
**Purpose**: Store contact details and office information
```sql
CREATE TABLE contact_info (
    id INT PRIMARY KEY AUTO_INCREMENT,
    office_name VARCHAR(255) NOT NULL,
    address TEXT,
    city VARCHAR(100),
    region VARCHAR(100),
    country VARCHAR(100),
    phone VARCHAR(50),
    whatsapp VARCHAR(50),
    email VARCHAR(255),
    website VARCHAR(255),
    facebook_url VARCHAR(500),
    instagram_url VARCHAR(500),
    youtube_url VARCHAR(500),
    is_primary BOOLEAN DEFAULT FALSE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### 9. Donations Table
**Purpose**: Store donation records and payment methods
```sql
CREATE TABLE donation_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    donor_name VARCHAR(255),
    donor_email VARCHAR(255),
    donor_phone VARCHAR(50),
    amount DECIMAL(10,2),
    currency VARCHAR(3) DEFAULT 'TZS',
    payment_method ENUM('bank_transfer', 'm_pesa', 'airtel_money', 'halopesa', 'other'),
    transaction_reference VARCHAR(255),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    notes TEXT,
    donated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    verified_at TIMESTAMP NULL,
    INDEX idx_status_date (status, donated_at)
);

CREATE TABLE payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    method_name VARCHAR(100) NOT NULL,
    method_type ENUM('bank', 'mobile_money', 'online') NOT NULL,
    instructions TEXT,
    account_details JSON,
    is_active BOOLEAN DEFAULT TRUE,
    display_order INT DEFAULT 0
);
```

### 10. Newsletter Subscriptions Table
**Purpose**: Store newsletter subscriptions
```sql
CREATE TABLE newsletter_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    name VARCHAR(255),
    status ENUM('active', 'unsubscribed') DEFAULT 'active',
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at TIMESTAMP NULL,
    INDEX idx_email_status (email, status)
);
```

### 11. Contact Form Submissions Table
**Purpose**: Store contact form submissions
```sql
CREATE TABLE contact_submissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    subject VARCHAR(255),
    message TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    status ENUM('new', 'read', 'replied', 'archived') DEFAULT 'new',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status_date (status, submitted_at)
);
```

## API Endpoints Specification

### Base URL
```
https://api.sautiyetufoundation.or.tz/api
```

### Authentication
- **Type**: Bearer Token (JWT)
- **Header**: `Authorization: Bearer <token>`
- **Admin routes**: Require authentication
- **Public routes**: No authentication required

### 1. Home Page Endpoints

#### GET /pages/home
**Purpose**: Fetch home page content
```json
{
  "title": "Sauti Yetu Foundation - Home",
  "bodyHtml": "<div>...</div>",
  "images": ["/path/to/image1.jpg"],
  "meta": {
    "description": "...",
    "keywords": "...",
    "author": "Sauti Yetu Foundation"
  }
}
```

#### GET /content/carousel
**Purpose**: Fetch carousel slides
```json
{
  "slides": [
    {
      "id": 1,
      "title": "Let's Build The Better World Together",
      "subtitle": "Sisi Ndio Sauti Yao",
      "image_url": "/path/to/slide1.jpg",
      "link_url": "/about",
      "link_text": "Learn More",
      "display_order": 1
    }
  ]
}
```

#### GET /stats/counters
**Purpose**: Fetch organization statistics
```json
{
  "counters": [
    {
      "key": "students",
      "value": "5000+",
      "label": "Students",
      "icon": "fa-user-graduate"
    }
  ]
}
```

### 2. News Endpoints

#### GET /news
**Purpose**: Fetch news articles with pagination
**Parameters**: 
- `page` (int): Page number (default: 1)
- `limit` (int): Items per page (default: 12)
- `status` (string): Article status (default: 'published')

```json
{
  "data": [
    {
      "id": 1,
      "slug": "visit-nishike-mkono-institute",
      "title": "A visit To Nishike Mkono Institute in Tanzania",
      "excerpt": "Earlier on this day leaders...",
      "featured_image": "/path/to/image.jpg",
      "publish_date": "2025-04-22",
      "instagram_link": "https://instagram.com/...",
      "author": "Staff Writer"
    }
  ],
  "pagination": {
    "current_page": 1,
    "total_pages": 5,
    "total_items": 45,
    "per_page": 12
  },
  "meta": {
    "description": "Latest news and events...",
    "keywords": "news, events, foundation"
  }
}
```

#### GET /news/{slug}
**Purpose**: Fetch single news article
```json
{
  "id": 1,
  "slug": "visit-nishike-mkono-institute",
  "title": "A visit To Nishike Mkono Institute in Tanzania",
  "content": "<p>Full article content...</p>",
  "featured_image": "/path/to/image.jpg",
  "publish_date": "2025-04-22",
  "instagram_link": "https://instagram.com/...",
  "views_count": 150,
  "meta": {
    "description": "...",
    "keywords": "..."
  }
}
```

#### GET /news/recent
**Purpose**: Fetch recent news for homepage
**Parameters**: `limit` (int): Number of articles (default: 3)

### 3. Team Endpoints

#### GET /team/members
**Purpose**: Fetch all team members organized by department
```json
{
  "departments": {
    "leadership": [
      {
        "id": 1,
        "name": "Hon. Hajjat Riziki",
        "position": "Org. Chairperson",
        "photo_url": "/path/to/photo.jpg",
        "social_links": {
          "facebook": "#",
          "instagram": "https://instagram.com/...",
          "youtube": "https://youtube.com/..."
        }
      }
    ],
    "management": [...],
    "staff": [...]
  },
  "meta": {
    "description": "Meet our dedicated team...",
    "keywords": "team, staff, leadership"
  }
}
```

#### GET /team/members/{id}
**Purpose**: Fetch single team member details

### 4. Programs Endpoints

#### GET /programs
**Purpose**: Fetch all programs/services
```json
{
  "services": [
    {
      "id": 1,
      "slug": "educational-support",
      "name": "Educational Support",
      "description": "We provide educational support...",
      "icon_class": "fa-solid fa-user-graduate",
      "category": "education",
      "image_url": "/path/to/image.jpg"
    }
  ],
  "categories": ["education", "health", "community", "advocacy"],
  "meta": {
    "description": "Our comprehensive programs...",
    "keywords": "programs, services, education"
  }
}
```

#### GET /programs/{slug}
**Purpose**: Fetch single program details

### 5. Gallery Endpoints

#### GET /gallery
**Purpose**: Fetch gallery images
**Parameters**:
- `album_id` (int): Filter by album
- `page` (int): Page number
- `limit` (int): Items per page

```json
{
  "images": [
    {
      "id": 1,
      "title": "Community Engagement",
      "image_url": "/path/to/image.jpg",
      "thumbnail_url": "/path/to/thumb.jpg",
      "alt_text": "Description",
      "album": {
        "id": 1,
        "name": "Community Events",
        "slug": "community-events"
      }
    }
  ],
  "albums": [
    {
      "id": 1,
      "name": "Community Events",
      "slug": "community-events",
      "image_count": 15,
      "cover_image": "/path/to/cover.jpg"
    }
  ],
  "pagination": {...}
}
```

### 6. Contact Endpoints

#### GET /contact/info
**Purpose**: Fetch contact information
```json
{
  "offices": [
    {
      "office_name": "Head Office",
      "address": "Kizota Street",
      "city": "Dodoma",
      "country": "Tanzania",
      "phone": "+255 622 606 041",
      "whatsapp": "+255 716 632 555",
      "email": "Sautiyetufoundation@gmail.com",
      "is_primary": true
    }
  ],
  "social_links": {
    "facebook": "#",
    "instagram": "https://instagram.com/sautiyetufoundation",
    "youtube": "https://youtube.com/@sautiyetutv8889"
  }
}
```

#### POST /contact/submit
**Purpose**: Submit contact form
**Request Body**:
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "phone": "+255...",
  "subject": "Volunteer Inquiry",
  "message": "I would like to..."
}
```

### 7. Donation Endpoints

#### GET /donations/info
**Purpose**: Fetch donation information
```json
{
  "bank_details": {
    "bank_name": "NMB Bank",
    "account_number": "51710082625",
    "account_name": "Sauti Yetu Foundation"
  },
  "mobile_money_methods": [
    {
      "name": "M-Pesa",
      "steps": [
        "Dial *150*00#",
        "Select 1 > Send Money",
        "..."
      ]
    }
  ]
}
```

#### POST /donations/submit
**Purpose**: Record donation information
**Request Body**:
```json
{
  "donor_name": "John Doe",
  "donor_email": "john@example.com",
  "amount": 50000,
  "payment_method": "m_pesa",
  "transaction_reference": "ABC123456"
}
```

### 8. Newsletter Endpoints

#### POST /newsletter/subscribe
**Purpose**: Subscribe to newsletter
**Request Body**:
```json
{
  "email": "user@example.com",
  "name": "John Doe"
}
```

### 9. Search Endpoints

#### GET /search
**Purpose**: Search across content
**Parameters**:
- `q` (string): Search query
- `type` (string): Content type filter ('news', 'programs', 'team')
- `limit` (int): Results limit

### 10. Admin Endpoints (Protected)

#### POST /admin/login
**Purpose**: Admin authentication
**Request Body**:
```json
{
  "email": "admin@sautiyetufoundation.or.tz",
  "password": "secure_password"
}
```

#### GET /admin/analytics
**Purpose**: Fetch website analytics

## API Response Standards

### Success Response Format
```json
{
  "success": true,
  "data": {...},
  "message": "Operation successful",
  "timestamp": "2025-08-22T10:30:00Z"
}
```

### Error Response Format
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Invalid input provided",
    "details": {...}
  },
  "timestamp": "2025-08-22T10:30:00Z"
}
```

### Pagination Format
```json
{
  "current_page": 1,
  "per_page": 12,
  "total_pages": 5,
  "total_items": 58,
  "has_next": true,
  "has_previous": false
}
```

## Performance Optimization Recommendations

### 1. Database Indexing
- Add indexes on frequently queried columns
- Use composite indexes for multi-column queries
- Index foreign keys and status fields

### 2. Caching Strategy
- Cache static content (pages, team info) for 1 hour
- Cache news listings for 15 minutes
- Cache gallery images for 6 hours
- Use Redis or similar for caching

### 3. Image Optimization
- Generate multiple image sizes (thumbnail, medium, large)
- Use WebP format with JPEG fallback
- Implement lazy loading for galleries

### 4. API Rate Limiting
- Implement rate limiting (100 requests/minute per IP)
- Use different limits for authenticated vs public endpoints

### 5. Content Delivery Network (CDN)
- Serve static assets through CDN
- Cache API responses at edge locations

## Security Considerations

### 1. Input Validation
- Sanitize all user inputs
- Use parameterized queries to prevent SQL injection
- Validate file uploads

### 2. Authentication & Authorization
- Use JWT tokens with short expiration times
- Implement role-based access control
- Hash passwords with bcrypt

### 3. HTTPS & CORS
- Force HTTPS for all API endpoints
- Configure proper CORS policies
- Use security headers

### 4. Data Protection
- Encrypt sensitive data at rest
- Log access to sensitive operations
- Implement backup and recovery procedures

This specification provides a solid foundation for building a robust, scalable backend system for the Sauti Yetu Foundation website.
