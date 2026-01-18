# TechStore - Modern E-Commerce Platform

A full-featured e-commerce website built with PHP and SQLite, specializing in technology products. Features include product browsing, shopping cart, user authentication, admin dashboard, and order management.

## Features

### Customer Features
- 🛍️ **Product Catalog**: Browse 37+ products across multiple categories
- 🔍 **Advanced Search**: Search products with filters by brand, category, and price
- 🛒 **Shopping Cart**: Add, update, and remove items
- 👤 **User Authentication**: Register, login, and manage profile
- 📦 **Order Management**: Place orders and track order history
- 📱 **Responsive Design**: Mobile-friendly interface
- 💳 **Checkout Process**: Simple and secure checkout flow
- 📄 **PDF Invoices**: Automatic invoice generation for orders

### Admin Features
- 📊 **Dashboard**: Overview of sales, orders, and users
- 📦 **Product Management**: Add, edit, and delete products
- 👥 **User Management**: View and manage customer accounts
- 🎯 **Order Management**: View and update order status
- 💬 **Message Center**: View and respond to customer inquiries
- 📈 **Sales Reports**: Track revenue and product performance

### Product Categories
- 💻 **Laptops**: MacBook, Dell, HP, Lenovo
- 📱 **Smartphones**: iPhone, Samsung Galaxy
- 📲 **Tablets**: iPad, Samsung Tab, Lenovo
- 🎧 **Accessories**: AirPods, keyboards, mice, chargers

## Tech Stack

- **Backend**: PHP 8.0+
- **Database**: SQLite (portable, no server needed)
- **Frontend**: HTML5, CSS3, JavaScript
- **CSS Framework**: Bootstrap 5.3
- **Icons**: Font Awesome 6.0
- **PDF Generation**: TCPDF & FPDF

## Installation

### Prerequisites
- PHP 8.0 or higher
- SQLite extension enabled (usually enabled by default)
- Composer (for PDF generation libraries)

### Setup Instructions

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/techstore.git
   cd techstore
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Database Setup**
   The database is automatically created on first run with sample data including:
   - 5 brands (Apple, Dell, HP, Lenovo, Samsung)
   - 4 categories (Laptops, Smartphones, Tablets, Accessories)
   - 37 products with images and descriptions
   - 1 admin user (credentials below)

4. **Start the development server**
   ```bash
   php -S localhost:8000
   ```

5. **Access the application**
   - **Website**: http://localhost:8000
   - **Admin Panel**: http://localhost:8000/admin

## Default Credentials

### Admin Account
- **Username**: `admin`
- **Email**: `admin@techstore.com`
- **Password**: `admin123`

## Project Structure

```
techstore/
├── admin/                  # Admin panel files
│   ├── index.php          # Admin dashboard
│   ├── products.php       # Product management
│   ├── orders.php         # Order management
│   ├── users.php          # User management
│   └── messages.php       # Message management
├── assets/                # Static assets
│   ├── css/              # Stylesheets
│   ├── js/               # JavaScript files
│   ├── images/           # Image assets
│   └── videos/           # Video assets
├── config/               # Configuration files
│   └── database.php      # Database connection
├── includes/             # Reusable components
│   ├── navbar.php        # Navigation bar
│   ├── footer.php        # Footer
│   ├── head.php          # HTML head section
│   └── generate_invoice_pdf.php  # Invoice generator
├── invoices/             # Generated invoices (PDF)
├── uploads/              # Uploaded files
│   ├── brands/          # Brand logos
│   ├── categories/      # Category images
│   └── products/        # Product images
├── vendor/               # Composer dependencies
├── index.php             # Homepage
├── products.php          # Product listing
├── product.php           # Product details
├── cart.php              # Shopping cart
├── checkout.php          # Checkout page
├── login.php             # Login page
├── register.php          # Registration page
├── profile.php           # User profile
├── orders.php            # User orders
├── brands.php            # Brand listing
├── categories.php        # Category listing
├── search.php            # Search results
├── contact.php           # Contact form
├── techstore.db          # SQLite database
└── README.md             # This file
```

## Key Features Explained

### Shopping Cart
- Session-based cart storage
- Real-time quantity updates
- Price calculations with totals
- Remove items functionality

### User Authentication
- Secure password hashing (bcrypt)
- Session management
- Role-based access (user/admin)
- Profile management

### Product Management
- Advanced filtering (brand, category, price)
- Sorting options (newest, price low/high)
- Pagination for large product lists
- Image upload support

### Order Processing
- Multi-step checkout
- Order status tracking (pending, processing, completed)
- PDF invoice generation
- Order history for customers

### Admin Dashboard
- Real-time statistics
- Recent orders overview
- User management
- Product inventory tracking

## Database Schema

### Main Tables
- **users**: Customer and admin accounts
- **products**: Product catalog
- **brands**: Product manufacturers
- **categories**: Product categories
- **cart**: Shopping cart items
- **orders**: Customer orders
- **order_items**: Order line items
- **contact_messages**: Customer inquiries

## Security Features

- ✅ Password hashing with bcrypt
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ XSS protection (htmlspecialchars)
- ✅ Session management
- ✅ CSRF protection ready
- ✅ Input validation

## API Endpoints

### AJAX Endpoints
- `ajax_search.php`: Live product search
- `add_to_cart.php`: Add items to cart
- `update_cart.php`: Update cart quantities

## Customization

### Adding Products
Products can be added through the admin panel or by modifying the database initialization in `config/database.php`.

### Changing Styles
Edit `assets/css/style.css` to customize the appearance.

### Database Location
The SQLite database file is located at `techstore.db` in the root directory.

## Deployment

### Production Deployment

1. **Update database path** (if needed)
2. **Set proper permissions**
   ```bash
   chmod 755 uploads invoices
   chmod 644 techstore.db
   ```
3. **Use a production web server** (Apache/Nginx)
4. **Enable HTTPS**
5. **Change default admin credentials**

### Recommended Web Server Configuration

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [L]
```

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers

## Known Issues

- File upload size limited by PHP configuration
- Session timeout on shared hosting may vary

## Future Enhancements

- [ ] Payment gateway integration (Stripe/PayPal)
- [ ] Email notifications
- [ ] Product reviews and ratings
- [ ] Wishlist functionality
- [ ] Multi-language support
- [ ] Product variants (size, color)
- [ ] Advanced analytics
- [ ] Customer support chat

## Contributing

Contributions are welcome! Please follow these steps:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## License

This project is open source and available under the [MIT License](LICENSE).

## Support

For issues and questions:
- Create an issue in the GitHub repository
- Email: support@techstore.com

## Credits

- **Developer**: Your Name
- **Design**: Bootstrap Team
- **Icons**: Font Awesome
- **Images**: Unsplash

## Changelog

### Version 1.0.0 (January 2026)
- Initial release
- 37 products across 4 categories
- Full e-commerce functionality
- Admin dashboard
- PDF invoice generation
- SQLite database

---

**Made with ❤️ by [Your Name]**
