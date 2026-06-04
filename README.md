# AI-Powered E-commerce Platform

A modern e-commerce platform with intelligent product recommendations built using PHP, MySQL, JavaScript, and Stripe payment integration.

## Features

### 🛍️ Core E-commerce Features
- **Product Catalog**: Browse and search products with filtering
- **Shopping Cart**: Add, update, and remove items with real-time updates
- **User Authentication**: Secure login/registration system
- **Order Management**: Complete order history and tracking
- **Admin Dashboard**: Product and order management interface

### 🤖 AI-Powered Features
- **Personalized Recommendations**: Machine learning-based product suggestions
- **Behavior Tracking**: User browsing and purchase pattern analysis
- **Collaborative Filtering**: "Users who bought this also bought" recommendations
- **Content-Based Filtering**: Similar product recommendations
- **Real-time Analytics**: Product popularity and trending items

### 💳 Payment & Security
- **Stripe Integration**: Secure online payment processing
- **CSRF Protection**: Cross-site request forgery prevention
- **Password Encryption**: Secure password hashing
- **SQL Injection Protection**: Prepared statements throughout

## Technology Stack

- **Backend**: PHP 8.0+
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Payment**: Stripe API
- **AI Engine**: Custom JavaScript recommendation algorithms
- **Security**: Modern PHP security practices

## Project Structure

```
ai-ecommerce/
├── admin/                  # Admin dashboard
│   ├── dashboard.php
│   └── add_product.php
├── api/                    # API endpoints
│   ├── recommendations.php
│   ├── add_to_cart.php
│   └── tracking.php
├── cart/                   # Shopping cart
│   └── cart.php
├── checkout/               # Checkout process
│   └── checkout.php
├── config/                 # Configuration
│   └── db.php
├── css/                    # Stylesheets
│   └── style.css
├── includes/               # Common components
│   ├── header.php
│   └── footer.php
├── js/                     # JavaScript
│   └── recommendation.js
├── orders/                 # Order management
│   └── order_history.php
├── products/               # Product pages
│   └── product_details.php
├── index.php               # Homepage
├── login.php               # User login
├── register.php            # User registration
├── logout.php              # User logout
├── database_schema.sql     # Database structure
└── README.md              # This file
```

## Installation

### Prerequisites
- PHP 8.0 or higher
- MySQL/MariaDB
- Web server (Apache/Nginx)
- Stripe account (for payments)

### Setup Steps

1. **Clone/Download the Project**
   ```bash
   cd "d:/xampp/v/htdocs/AI-Powered E-commerce Platform"
   ```

2. **Database Setup**
   - Import `database_schema.sql` into your MySQL database
   - Update database credentials in `config/db.php`

3. **Configure Stripe**
   - Get your Stripe API keys from the Stripe Dashboard
   - Update Stripe credentials in the checkout files

4. **File Permissions**
   - Ensure the web server can write to necessary directories
   - Create an `images/` directory for product uploads

5. **Web Server Configuration**
   - Point your web server to the project root
   - Ensure mod_rewrite is enabled for clean URLs

## Database Schema

The platform uses the following main tables:

- **users**: Customer and admin accounts
- **products**: Product catalog
- **categories**: Product categories
- **orders**: Order information
- **order_items**: Order line items
- **cart**: Shopping cart data
- **browsing_history**: User behavior tracking
- **product_views**: View analytics
- **product_reviews**: Customer reviews
- **wishlist**: Customer wishlists

## AI Recommendation System

The platform includes a sophisticated recommendation engine with multiple algorithms:

### 1. Personalized Recommendations
- Based on user browsing history
- Purchase pattern analysis
- Category preferences
- Price range preferences

### 2. Collaborative Filtering
- "Users who bought X also bought Y"
- Similar user behavior patterns
- Purchase correlations

### 3. Content-Based Filtering
- Product similarity based on:
  - Category matching
  - Price range similarity
  - Feature similarity
  - Description keyword matching

### 4. Popular/Trending Products
- Most viewed products
- Best-selling items
- Recently added products

## Security Features

- **CSRF Tokens**: Prevent cross-site request forgery
- **Password Hashing**: bcrypt encryption for user passwords
- **SQL Injection Prevention**: All queries use prepared statements
- **Input Sanitization**: All user inputs are sanitized
- **Session Security**: Secure session management
- **HTTPS Ready**: SSL/TLS support for secure transactions

## API Endpoints

### Recommendations API
```
GET /api/recommendations.php?type=personalized&limit=6
GET /api/recommendations.php?type=popular&limit=6
GET /api/recommendations.php?type=similar&product_id=123&limit=4
```

### Cart API
```
POST /api/add_to_cart.php
{
  "product_id": 123,
  "quantity": 2
}
```

### Tracking API
```
POST /api/tracking.php
{
  "event_type": "product_view",
  "data": {...},
  "user_id": 123
}
```

## Admin Features

The admin dashboard includes:
- **Product Management**: Add, edit, delete products
- **Order Management**: View and process orders
- **User Management**: Manage customer accounts
- **Analytics Dashboard**: Sales and traffic statistics
- **Inventory Management**: Stock level monitoring

## Payment Integration

The platform integrates with Stripe for secure payment processing:
- Credit/debit card payments
- Secure tokenization
- Payment confirmation
- Order status updates
- Refund processing

## Responsive Design

The platform is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones
- Modern browsers (Chrome, Firefox, Safari, Edge)

## Performance Optimization

- **Database Indexing**: Optimized queries with proper indexes
- **Caching**: Session-based caching for frequent data
- **Lazy Loading**: Images and content loaded as needed
- **Minified Assets**: Optimized CSS and JavaScript
- **CDN Ready**: Asset delivery optimization

## Future Enhancements

Planned features for future versions:
- **Advanced Search**: Full-text search with filters
- **Product Reviews**: Customer rating system
- **Wishlist**: Save products for later
- **Live Chat**: Customer support integration
- **Email Notifications**: Order status updates
- **Multi-language Support**: Internationalization
- **Mobile App**: Native mobile applications
- **Advanced Analytics**: Business intelligence dashboard

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License.

## Support

For support and questions:
- Email: support@ai-ecommerce.com
- Documentation: Check the code comments
- Issues: Report bugs via the issue tracker

---

**Built with ❤️ using PHP, MySQL, JavaScript, and AI**
