# 🛍️ Advanced E-Commerce Shopping System

A **professional, full-featured e-commerce web application** built with **PHP, MySQL, Bootstrap 5**, and modern web technologies. Designed for **final-year university projects** with industry-standard architecture and best practices.

---

## ✨ Features

### 👤 User Features
- **Secure Authentication** - Registration, login/logout with password hashing
- **Product Browsing** - Grid layout with search, filter, and sort capabilities
- **Product Details** - Full product pages with images, descriptions, and pricing
- **Shopping Cart** - Add/remove/update items with database persistence
- **Checkout System** - Billing form, shipping details, payment simulation
- **Order Management** - View order history and detailed order information

### 🛠️ Admin Panel
- **Dashboard** - Analytics with revenue, orders, users, and product stats
- **Product Management** - Add/edit/delete products with image uploads
- **Category Management** - Organize products into categories
- **Order Management** - View and update order/payment statuses
- **User Management** - View all registered users

### 🎨 UI/UX Highlights
- **Modern Design** - Gradient colors, smooth animations, hover effects
- **Fully Responsive** - Mobile-first layout that works on all devices
- **Bootstrap 5** - Cards, modals, tables, forms, navigation
- **Font Awesome 6** - Comprehensive icon set
- **Toast Notifications** - User-friendly feedback messages
- **Dark Mode Ready** - CSS variables for easy theming

---

## 🏗️ System Architecture

```
ecommerce/
├── admin/                  # Admin panel pages
│   ├── index.php          # Dashboard
│   ├── products.php       # Product management
│   ├── product-add.php    # Add product
│   ├── product-edit.php   # Edit product
│   ├── categories.php     # Category management
│   ├── category-add.php   # Add category
│   ├── category-edit.php  # Edit category
│   ├── orders.php         # Order management
│   ├── order-details.php  # Order details
│   ├── users.php          # User management
│   ├── login.php          # Admin login
│   ├── logout.php         # Admin logout
│   ├── header.php         # Admin layout header
│   └── footer.php         # Admin layout footer
│
├── assets/
│   ├── css/
│   │   └── style.css      # Custom styles
│   ├── js/
│   │   └── script.js      # Custom JavaScript
│   └── images/            # SVG placeholders & icons
│
├── includes/
│   ├── config.php         # Database config & core functions
│   ├── functions.php      # Helper functions
│   ├── header.php         # Site header
│   ├── footer.php         # Site footer
│   └── navbar.php         # Navigation bar
│
├── database/
│   ├── schema.sql         # Database schema
│   └── seed-data.php      # Sample data seeder
│
├── uploads/
│   └── products/          # Product images
│
├── index.php              # Homepage
├── login.php              # User login
├── register.php           # User registration
├── logout.php             # User logout
├── products.php           # Product listing
├── product.php            # Product details
├── cart.php               # Shopping cart
├── cart-ajax.php          # Cart AJAX endpoint
├── checkout.php           # Checkout process
├── orders.php             # Order history
├── order-details.php      # Order details
└── README.md              # Documentation
```

---

## 💾 Database Design

### Tables
| Table | Description |
|-------|-------------|
| `users` | Customer accounts |
| `admins` | Admin accounts |
| `categories` | Product categories |
| `products` | Product catalog |
| `cart` | Shopping cart items |
| `orders` | Order information |
| `order_items` | Individual items in orders |
| `payments` | Payment transactions |
| `reviews` | Product reviews |

### Relationships
- **Products** → **Categories** (Many-to-One)
- **Cart** → **Users** + **Products** (Many-to-One)
- **Orders** → **Users** (Many-to-One)
- **Order Items** → **Orders** + **Products** (Many-to-One)
- **Payments** → **Orders** + **Users** (Many-to-One)

---

## 🚀 Installation Guide

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (PHP 8.0+, MySQL 8.0+)
- Web browser (Chrome, Firefox, Edge)

### Step 1: Setup XAMPP
1. Install XAMPP and start **Apache** and **MySQL** services
2. Ensure ports 80 and 3306 are available

### Step 2: Install the Project
1. Navigate to XAMPP's `htdocs` directory:
   - Windows: `C:\xampp\htdocs\`
   - macOS: `/Applications/XAMPP/htdocs/`
   - Linux: `/opt/lampp/htdocs/`

2. Copy the `ecommerce` folder to `htdocs`

### Step 3: Import Database

**Option A - phpMyAdmin:**
1. Open `http://localhost/phpmyadmin`
2. Click **New** → Create database `ecommerce_db`
3. Click **Import** → Choose `database/schema.sql` → **Go**
4. Run the seeder:
   - Open a terminal: `php database/seed-data.php`
   - Or run: `http://localhost/ecommerce/database/seed-data.php`

**Option B - Command Line:**
```bash
# Import schema
mysql -u root -p < database/schema.sql

# Seed data
php database/seed-data.php
```

### Step 4: Configure
1. Open `includes/config.php`
2. Update if you use different database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'ecommerce_db');
   ```
3. If your XAMPP runs on a different port, update `SITE_URL`

### Step 5: Run the Application
1. Open your browser and visit:
   ```
   http://localhost/ecommerce
   ```

---

## 🔑 Default Credentials

### Admin Account
| Field | Value |
|-------|-------|
| URL | `http://localhost/ecommerce/admin/login.php` |
| Username | `admin` |
| Password | `admin123` |

### User Account (create your own)
| URL | `http://localhost/ecommerce/register.php` |
|-----|--------------------------------------------|

---

## 🛡️ Security Features

- **Password Hashing** - bcrypt via `password_hash()` / `password_verify()`
- **SQL Injection Prevention** - All queries use prepared statements
- **XSS Prevention** - `htmlspecialchars()` on all output
- **Input Validation** - Server-side validation on all forms
- **Session Security** - Server-side session management
- **File Upload Validation** - Type and size restrictions on images

---

## 🎯 Key Functionality

### User Flow
1. Register an account → Login
2. Browse products with search & filters
3. View product details → Add to cart
4. Manage cart items → Proceed to checkout
5. Fill shipping details → Choose payment method
6. Place order → View order confirmation

### Admin Flow
1. Login to admin panel
2. Dashboard overview with analytics
3. Manage products (CRUD with image upload)
4. Manage categories
5. View and update order statuses
6. View registered users

---

## 🧪 Testing

1. **User Registration**: `/register.php`
2. **Product Search**: Homepage search bar or `/products.php`
3. **Category Filter**: Browse by category in navbar
4. **Add to Cart**: Click "Add to Cart" on any product
5. **Checkout**: Must have items in cart
6. **Admin Panel**: `/admin/login.php` with admin credentials
7. **Order Management**: Place an order, then manage it from admin

---

## 📸 Screenshots

| Page | Description |
|------|-------------|
| **Homepage** | Hero banner, categories, featured products, new arrivals |
| **Products** | Grid layout with sidebar filters |
| **Product Detail** | Image gallery, pricing, add to cart |
| **Cart** | Item list, quantity controls, order summary |
| **Checkout** | Shipping form, payment selection |
| **Orders** | Order history with status badges |
| **Admin Dashboard** | Stats cards, recent orders, quick actions |
| **Admin Products** | Product table with edit/delete actions |

---

## 🌟 Advanced Features

- ✅ Responsive mobile-first design
- ✅ Sticky navigation bar
- ✅ Search with multiple filters
- ✅ Price range filtering
- ✅ Sort by newest, price, name, rating
- ✅ Pagination
- ✅ Product badges (Sale, New)
- ✅ Star ratings display
- ✅ Toast notifications
- ✅ Cart count badge
- ✅ Free shipping threshold
- ✅ Tax calculation
- ✅ Payment simulation (COD & Card)
- ✅ Order status tracking
- ✅ Image upload for products
- ✅ Admin analytics dashboard
- ✅ Breadcrumb navigation
- ✅ Smooth scroll-to-top button
- ✅ CSS animations & transitions

---

## 📝 License

This project is open-source and free to use for educational purposes.

---

## 🤝 Support

For questions, issues, or contributions:
- Email: support@shopcart.com
- GitHub: [Create an issue](https://github.com/yourusername/ecommerce/issues)

---

<div align="center">
  <strong>Built with ❤️ for Final Year University Project</strong>
</div>
