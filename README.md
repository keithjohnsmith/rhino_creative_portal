# 🦏 Rhino Creative Portal

A stunning, futuristic credit-based agency management system built with modern design principles.

## ✨ Features

- **Credit Wallet System** - Manage credits with a beautiful glassmorphism interface
- **Service Booking** - Book video editing, photoshoots, and creative services
- **Transaction Ledger** - Complete history of all credit activity
- **Responsive Design** - Optimized for all screen sizes
- **Real-time Updates** - Dynamic credit balance updates

## 🎨 Design System

### Color Palette
- **Primary Navy**: `#0F172A` - Deep, sophisticated navy for primary elements
- **Secondary White**: `#FFFFFF` - Clean white backgrounds
- **Accent Grey**: `#F1F5F9` - Subtle grey for secondary elements
- **Gradient Background**: Soft slate gradient for luxury feel

### UI Philosophy
- **Futuristic & Clean** - "Apple meets Cyberpunk" aesthetic
- **Generous Whitespace** - Creates sense of luxury and breathing room
- **Soft Shadows** - Floating, diffuse shadows for depth
- **Rounded Corners** - Modern `rounded-2xl` and `rounded-3xl` styling
- **Smooth Transitions** - All interactions feel fluid and premium

## 🚀 Installation

### Prerequisites
- PHP 8.2 or higher
- XAMPP, WAMP, or any PHP development environment with MySQL/MariaDB
- MySQL/MariaDB database server

### Setup Instructions

1. **Clone or extract** the project to your web server directory:
   ```
   c:\xampp\htdocs\rhino_creative_portal\
   ```

2. **Start your web server** (Apache via XAMPP)

3. **Access the portal** in your browser:
   ```
   http://localhost/rhino_creative_portal/
   ```

4. **Database initialization** happens automatically on first load!

## 📁 Project Structure

```
rhino_creative_portal/
├── api/                    # API endpoints
│   ├── book-service.php   # Service booking handler
│   └── purchase-credits.php # Credit purchase handler
├── config/                 # Configuration files
│   └── database.php       # Database connection & setup

├── includes/              # Core PHP files
│   ├── layout/           # Layout components
│   │   ├── header.php   # HTML head & styles
│   │   ├── sidebar.php  # Navigation sidebar
│   │   ├── topnav.php   # Top navigation bar
│   │   └── footer.php   # Footer
│   ├── Router.php        # URL routing
│   └── functions.php     # Helper functions
├── views/                 # Page views
│   ├── dashboard.php     # Main dashboard
│   ├── ledger.php        # Transaction history
│   ├── services.php      # Service catalog
│   └── 404.php           # Error page
├── index.php             # Application entry point
├── schema.sql            # Database schema
└── README.md             # This file
```

## 🎯 Key Pages

### Dashboard (`/`)
- **Hero Credit Card** - Large glassmorphism card displaying available credits
- **Quick Actions** - Fast access to book shoots, request edits, browse services
- **Recent Activity** - Latest transactions at a glance
- **Quick Stats** - Monthly spending and support access

### Ledger (`/ledger`)
- **Stats Overview** - Total credits, spent, balance, and averages
- **Transaction Table** - Complete history with filters and export
- **Status Badges** - Color-coded transaction statuses
- **Pagination** - Easy navigation through transaction history

### Services (`/services`)
- **Service Catalog** - All available creative services
- **Category Filters** - Filter by video, shoots, design
- **Booking Modal** - Smooth booking experience with credit calculation
- **Balance Check** - Automatic validation of sufficient credits

## 🛠️ Technology Stack

### Backend
- **PHP 8.2+** - Modern PHP with clean, modular architecture
- **MySQL/MariaDB** - Robust relational database
- **MVC Pattern** - Organized code structure

### Frontend
- **Tailwind CSS** - Utility-first CSS framework (via CDN)
- **Alpine.js** - Lightweight JavaScript for interactions
- **Phosphor Icons** - Beautiful, consistent iconography
- **Google Fonts (Inter)** - Premium typography

## 📊 Database Schema

### Tables
- **clients** - Client information and credit balance
- **transactions** - Complete ledger of all credit activity
- **services** - Available services catalog
- **bookings** - Service booking records

## 🎨 Customization

### Colors
Edit the Tailwind config in `includes/layout/header.php`:
```javascript
tailwind.config = {
    theme: {
        extend: {
            colors: {
                navy: {
                    DEFAULT: '#0F172A',
                    // Add custom shades
                }
            }
        }
    }
}
```

### Services
Add new services in `schema.sql` or via database:
```sql
INSERT INTO services (name, description, credit_cost, category, icon)
VALUES ('New Service', 'Description', 5, 'video', 'video');
```

## 🔒 Security Notes

This is a **showcase prototype** designed for visual demonstration. For production use:

- Implement proper authentication and session management
- Add CSRF protection for forms
- Validate and sanitize all user inputs
- Use prepared statements (already implemented)
- Add rate limiting for API endpoints
- Implement proper error logging
- Use environment variables for sensitive data

## 📝 Mock Data

The system includes pre-seeded mock data:
- **Client**: Slab Sales Africa
- **Balance**: 13 Credits
- **Transactions**: Sample credit purchases and service bookings

## 🎭 Design Highlights

### Glassmorphism Effect
```css
.glass {
    background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(10px);
}
```

### Floating Animation
```css
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-10px); }
}
```

### Hover Effects
All interactive elements feature smooth lift effects:
- `-translate-y-1` on hover
- Increased shadow depth
- Smooth 200ms transitions

## 🚀 Future Enhancements

- User authentication system
- Payment gateway integration
- Email notifications
- File upload for project briefs
- Calendar integration for bookings
- Admin dashboard
- Analytics and reporting
- Multi-client support
- API documentation

## 📄 License

This is a showcase prototype. All rights reserved.

## 🤝 Support

For questions or support, contact the Rhino Creative team.

---

**Built with ❤️ using modern web technologies**

*Designed for 2026 and beyond*
