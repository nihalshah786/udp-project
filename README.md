# 🛒 TechNova – Online Tech Store

### A Modern Online Electronics Shopping Platform

TechNova is a web-based online electronics shopping platform developed using PHP, MySQL, HTML, CSS, and JavaScript. The platform provides customers with a convenient way to explore electronic products, view product details, manage shopping carts, place orders, and track their purchases.

The project includes separate customer and administrator functionality, providing an organized shopping experience and an administrative environment for managing the store.

---

## 📌 Table of Contents

1. About the Project
2. Project Objectives
3. Key Features
4. Customer Module
5. Admin Module
6. AI Chatbot
7. Shopping Cart System
8. Checkout and Payment System
9. Order Management
10. User Profile Management
11. Technology Stack
12. Project Structure
13. Database Structure
14. Installation and Setup
15. Configuration
16. Security Features
17. Future Enhancements
18. Screenshots
19. Developer Information
20. License

---

# 📖 1. About the Project

TechNova is an online technology store designed to make purchasing electronic products easier and more convenient.

The website provides an interactive shopping environment where customers can browse different electronic products, explore available categories, check prices and discounts, add products to their shopping cart, and complete purchases through the checkout system.

The platform also includes an administrator section for managing store operations and maintaining product information.

The website focuses on:

- Simple and user-friendly navigation.
- Modern technology-inspired user interface.
- Organized product management.
- Secure customer authentication.
- Convenient shopping cart functionality.
- Online order processing.
- Customer order history.
- Interactive chatbot assistance.

---

# 🎯 2. Project Objectives

The main objectives of TechNova are:

- To develop a fully functional online electronics shopping website.
- To provide customers with an easy product browsing experience.
- To implement secure registration and login functionality.
- To simplify the online purchasing process.
- To provide product categories and discount information.
- To maintain customer and order information using MySQL.
- To provide administrative control over store operations.
- To improve customer interaction through a chatbot.
- To implement an organized shopping cart and checkout system.

---

# ⭐ 3. Key Features

| Feature | Description |
|---|---|
| Modern Homepage | Attractive homepage with promotional sections. |
| Product Catalogue | Displays available electronic products. |
| Product Categories | Organizes products into different categories. |
| Product Discounts | Displays discounted product prices. |
| User Registration | Allows new customers to create accounts. |
| User Login | Provides authentication for registered customers and administrators. |
| Shopping Cart | Allows customers to add and manage products. |
| Buy Now | Provides direct checkout for individual products. |
| Quantity Management | Allows customers to increase or decrease product quantities. |
| Checkout System | Collects customer and delivery information. |
| Payment Options | Supports Cash on Delivery and demo QR payment options. |
| Razorpay Integration | Includes a Razorpay order-creation endpoint requiring API configuration. |
| Order History | Displays previously placed customer orders. |
| Profile Management | Allows customers to update personal information. |
| Order Confirmation | Displays order details after successful order placement. |
| Chatbot | Provides automated responses to customer queries. |
| Admin Panel | Provides an administrative interface for store management. |
| Responsive Interface | Provides layouts suitable for different screen sizes. |

---

# 👤 4. Customer Module

The customer module provides all the functionality required for customers to interact with the online store.

## 4.1 Homepage

The homepage is the main entry point of the website.

Features:

- Modern TechNova branding.
- Navigation menu.
- Promotional hero banner.
- Featured electronic products.
- Product information and pricing.
- Product discount information.
- Product images.
- Add to Cart option.
- Buy Now option.
- Shopping cart indicator.
- Login and account navigation.

The homepage is designed to provide customers with quick access to important shopping sections.

## 4.2 User Registration

New customers can create an account using the registration page.

Registration includes:

- Full name.
- Email address.
- Mobile number.
- Password.
- Confirm password.

Validation includes:

- Required name validation.
- Email format validation.
- Ten-digit mobile number validation.
- Minimum password length validation.
- Password confirmation validation.
- Duplicate email checking.

Passwords are stored using PHP's password hashing functionality.

## 4.3 User Login

Registered customers can log in using their email address and password.

Features:

- Email and password authentication.
- Password verification.
- Session-based login.
- User dashboard navigation.
- Separate administrator authentication.
- Session regeneration after successful login.

## 4.4 Product Browsing

Customers can explore the electronic products available in the store.

Product information includes:

- Product name.
- Brand.
- Product image.
- Product price.
- Discount percentage.
- Product description.
- Available stock.
- Product category.

Customers can browse the available products and select items for purchase.

## 4.5 Product Categories

Products are organized into different categories.

Features:

- Category-based product organization.
- Category selection.
- Display products belonging to a selected category.
- View all available products.
- Organized product browsing.

## 4.6 Product Discounts

The website supports product discounts.

Features:

- Discount percentage.
- Original product price.
- Discounted product price.
- Automatic discounted price calculation during checkout.

## 4.7 Buy Now

The Buy Now feature allows customers to purchase a product directly without adding it to their existing shopping cart.

Workflow:

1. Select a product.
2. Click Buy Now.
3. Proceed directly to checkout.
4. Enter delivery information.
5. Select a payment method.
6. Place the order.

The Buy Now item is maintained separately from the customer's saved shopping cart.

## 4.8 Shopping Cart

The shopping cart allows customers to manage selected products before purchasing.

Features:

- Add products to cart.
- View cart products.
- Display product images.
- Display product prices.
- Increase product quantity.
- Decrease product quantity.
- Update product quantity.
- Remove products from cart.
- Calculate subtotal.
- Calculate total amount.
- Continue shopping.
- Proceed to checkout.

The cart also checks product availability and stock limits.

## 4.9 My Profile

Customers can view and update their account information.

Profile information includes:

- Customer name.
- Email address.
- Mobile number.
- Delivery address.
- Account creation date.

Features:

- View personal information.
- Update customer name.
- Update mobile number.
- Update delivery address.
- Save updated profile information.

## 4.10 My Orders

Customers can view their previous purchases.

Order information includes:

- Order ID.
- Order date.
- Total amount.
- Delivery address.
- Payment method.
- Order status.
- Purchased products.

Supported order status labels include:

- Pending
- Processing
- Shipped
- Delivered
- Cancelled

Customers can access their order history from their account.

## 4.11 Logout

Customers can securely end their current session using the logout functionality.

---

# 🛠️ 5. Admin Module

The administrator module is designed to manage the online store.

The administrator accesses the administrative area through the separate admin authentication session.

Administrative functionality includes the following store-management areas, where the corresponding admin modules are installed:

### 5.1 Admin Dashboard

- Administrative overview.
- Store management navigation.
- Quick access to management sections.
- Organized administrative interface.

### 5.2 Product Management

- Add new electronic products.
- Update product information.
- Manage product prices.
- Manage product descriptions.
- Manage product images.
- Set discount percentages.
- Maintain product stock.

### 5.3 Category Management

- Create product categories.
- Organize electronic products.
- Maintain category information.

### 5.4 Order Management

- View customer orders.
- Check order information.
- Review purchased products.
- Manage order processing.
- Update order status.

### 5.5 Customer Management

- View registered customers.
- Access customer information.
- Manage customer-related records.

### 5.6 Promotional Banner Management

- Display promotional banners.
- Highlight electronic products.
- Promote seasonal shopping campaigns.
- Maintain homepage promotional content.

---

# 🤖 6. TechNova Chatbot

TechNova includes a basic automated chatbot to improve customer interaction.

The chatbot provides an interactive chat interface where customers can enter questions and receive predefined responses.

Features:

- Interactive chat interface.
- User message display.
- Automated chatbot responses.
- Quick-reply buttons.
- Message input field.
- Send message functionality.
- Clear chat functionality.
- Scrollable conversation area.
- Responsive chat layout.

The current `basic_chatbot.php` implementation uses predefined response logic. It is not a live generative AI service.

---

# 🛍️ 7. Shopping Cart System

The shopping cart is connected with the MySQL database.

Each cart record is associated with a customer and a product.

Shopping cart workflow:

1. Customer selects a product.
2. Product is added to the cart.
3. Cart information is stored in the database.
4. Customer can update the quantity.
5. The system checks available stock.
6. The total amount is calculated.
7. Customer proceeds to checkout.

The cart maintains individual shopping information for registered customers.

---

# 💳 8. Checkout and Payment System

TechNova provides a checkout interface for completing purchases.

## 8.1 Checkout Features

- Customer name.
- Contact number.
- Delivery address.
- Product summary.
- Product quantity.
- Discounted product price.
- Total order amount.
- Payment method selection.

## 8.2 Cash on Delivery

Customers can select Cash on Delivery as their payment method.

The order is recorded with the selected payment method.

## 8.3 QR Code Payment (Demo)

The checkout system includes a demo QR Code payment option.

This option is intended for demonstration purposes and should not be considered a verified live payment gateway.

## 8.4 Razorpay Integration

The project also includes a Razorpay order-creation endpoint.

The payment module:

- Validates customer login.
- Checks cart information.
- Validates product quantities.
- Checks product availability.
- Calculates the payment amount.
- Creates a Razorpay order.
- Uses INR as the payment currency.

Razorpay requires valid API credentials and the appropriate payment verification workflow before production use.

---

# 📦 9. Order Management System

The order management system handles customer purchases.

Order processing includes:

1. Customer selects products.
2. Customer enters delivery information.
3. Customer selects a payment method.
4. The system validates product quantities.
5. The total order amount is calculated.
6. Order information is saved in MySQL.
7. Purchased product information is recorded.
8. Stock information is updated.
9. The customer receives an order confirmation page.

The system uses database transactions while processing order placement to help maintain data consistency.

---

# 💻 10. Technology Stack

The following technologies are used in the project.

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Website styling and layouts |
| JavaScript | Interactive frontend functionality |
| PHP | Backend development and server-side processing |
| MySQL | Database management |
| MySQLi | Database connectivity |
| XAMPP | Local development environment |
| Apache | Local web server |
| Razorpay API | Payment order creation |
| Git | Version control |
| GitHub | Source code hosting |

---

# 📁 11. Project Structure

The repository contains the following main application files:

```text
udp-project/
│
├── index.php
│
├── register.php
├── login.php
├── logout.php
│
├── products.php
│
├── add_to_cart.php
├── cart.php
├── update_cart.php
├── remove_from_cart.php
│
├── checkout.php
├── place_order.php
├── payment_order.php
├── order_success.php
│
├── my_profile.php
├── my_orders.php
│
├── basic_chatbot.php
│
├── set_admin.php
├── test.php
│
├── config/
│   ├── database.php
│   └── payment_config.php
│
├── css/
│   └── style.css
│
├── admin/
│   ├── dashboard.php
│   └── [Other admin modules]
│
├── assets/
│   └── [Website images and banners]
│
└── README.md
```

**Note:** The configuration, CSS, assets and admin directories shown above represent the application structure expected by the PHP files. Ensure these directories and their required files are included in your repository.

---

# 🗄️ 12. Database Structure

TechNova uses MySQL to store and manage application information.

The application references the following main database tables:

| Table | Purpose |
|---|---|
| users | Stores customer account information. |
| admins | Stores administrator account information. |
| products | Stores electronic product information. |
| categories | Stores product category information. |
| cart | Stores customer shopping cart items. |
| orders | Stores customer order information. |
| order_items | Stores individual products associated with orders. |

### Important Database Fields

**Users**
- id
- name
- email
- password
- phone
- address
- created_at

**Products**
- id
- name
- brand
- category_id
- price
- discount_percent
- description
- image
- stock

**Categories**
- id
- name

**Cart**
- id
- user_id
- product_id
- quantity

**Orders**
- id
- user_id
- total_amount
- status
- address
- payment_method
- created_at

The exact database schema should match the SQL queries used by the application.

---

# ⚙️ 13. Installation and Setup

Follow these steps to run TechNova on your local computer.

### Step 1: Install XAMPP

Download and install XAMPP.

Start the following services:

- Apache
- MySQL

### Step 2: Clone the Repository

Open your terminal and execute:

```bash
git clone https://github.com/nihalshah786/udp-project.git
```

### Step 3: Move the Project

Move the downloaded project folder into the XAMPP `htdocs` directory.

Example:

```text
C:\xampp\htdocs\udp-project
```

### Step 4: Create the Database

1. Open phpMyAdmin.
2. Create a new database.
3. Use the database name configured in your application.
4. Create the required tables.
5. Import your project database SQL file if available.

### Step 5: Configure Database Connection

Open:

```text
config/database.php
```

Configure the MySQL connection according to your local environment.

Example:

```php
<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "technova";

$conn = new mysqli(
    $host,
    $user,
    $password,
    $database
);

if ($conn->connect_error) {
    die("Database Connection Failed: " .
        $conn->connect_error);
}

?>
```

Use the actual database name and credentials configured on your computer.

### Step 6: Configure Razorpay (Optional)

If using the Razorpay payment endpoint, configure the required credentials in:

```text
config/payment_config.php
```

Keep API secrets private. Never upload real payment credentials to GitHub.

### Step 7: Run the Website

Open your browser and visit:

```text
http://localhost/udp-project/
```

The TechNova homepage should now load.

---

# 🔐 14. Security Features

The project includes several security-related implementations.

- PHP session-based authentication.
- Password hashing using `password_hash()`.
- Password verification using `password_verify()`.
- Prepared SQL statements for important database operations.
- Email validation.
- Input validation.
- Product stock validation.
- Customer-specific cart records.
- Server-side price calculations.
- Separate administrator and customer sessions.
- HTML output escaping using `htmlspecialchars()`.
- Database transactions during order placement.

For production deployment, additional security measures such as CSRF protection, secure session cookies, access-control checks and verified payment callbacks should also be implemented.

---

# 🚀 15. Future Enhancements

The following improvements can make TechNova more advanced:

- Real AI-powered shopping assistant.
- Advanced product search.
- Product sorting and filtering.
- Customer product reviews.
- Wishlist functionality.
- Product comparison.
- Live order tracking.
- Email order notifications.
- Verified online payment integration.
- Product recommendation system.
- Advanced sales analytics.
- Improved mobile shopping experience.
- Customer feedback system.
- Automated inventory notifications.

---

# 📸 16. Screenshots

Screenshots can be added to the repository to demonstrate the website's interface.

Suggested screenshot sections:

### Homepage
```text
screenshots/homepage.png
```

### Products Page
```text
screenshots/products.png
```

### Shopping Cart
```text
screenshots/cart.png
```

### Checkout Page
```text
screenshots/checkout.png
```

### User Login
```text
screenshots/login.png
```

### User Registration
```text
screenshots/register.png
```

### Admin Dashboard
```text
screenshots/admin-dashboard.png
```

### Chatbot
```text
screenshots/chatbot.png
```

To display screenshots in this README, use:

```markdown
![TechNova Homepage](screenshots/homepage.png)
```

---

# 👨‍💻 17. Developer Information

**Project Name:** TechNova – Online Tech Store

**Developer:** Nihal Shah

**Project Type:** College Academic Project

**Domain:** Web Development / E-Commerce

**Backend:** PHP

**Frontend:** HTML, CSS, JavaScript

**Database:** MySQL

**Repository:** 

https://github.com/nihalshah786/udp-project

---

# 📜 18. License

This project is developed for educational and academic purposes.

You are welcome to explore the source code and learn from the implementation.

---

# ❤️ 19. Acknowledgement

TechNova was developed as an academic project to demonstrate practical knowledge of web development, database management, backend programming, frontend design, and e-commerce functionality.

The project represents the implementation of an online electronics shopping platform with customer management, product management, shopping cart functionality, order processing, and administrative features.

---

### ⭐ If you find this project interesting, consider giving the repository a star!

**Developed by Nihal Shah**
