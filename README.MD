# FurniEra – Furniture E-Commerce Website

## About the Project

FurniEra is a furniture e-commerce website that I developed as part of my Web Programming course at International Burch University.

The main idea of this project is to create an online furniture store where users can browse products, explore different furniture categories, add products to their shopping cart, place orders and leave reviews.

The website also includes an admin dashboard where administrators can manage products, categories, users, orders, order items and reviews.

Throughout the project, I worked on different parts of web development, starting with the frontend design and continuing with the database, backend, authentication and frontend-backend integration.

## Project Milestones

### Milestone 1 – Frontend Development

During the first milestone, I focused on the website design and the basic project structure.

- Created a responsive website using HTML, CSS and Bootstrap.
- Implemented a Single Page Application (SPA) using jQuery SPApp.
- Created Home, Shop, About, Blog, Contact, Cart and Checkout pages.
- Implemented navigation without refreshing the entire page.
- Organized the frontend and backend folders.

### Milestone 2 – Database and DAO Layer

In the second milestone, I worked on the database structure and the connection between PHP and MySQL.

- Created a relational MySQL database.
- Established a database connection using PDO.
- Implemented the BaseDAO class.
- Created DAO classes for the database entities.
- Implemented CRUD operations.
- Used prepared statements for database queries.
- Defined database relationships and foreign keys.

### Milestone 3 – Service Layer and REST API

During this milestone, I focused on developing the backend and implementing the business logic of the application.

- Implemented service classes for the database entities.
- Created REST API endpoints using FlightPHP.
- Added input validation and error handling.
- Implemented CRUD operations through the API.
- Documented API endpoints using Swagger and OpenAPI.
- Integrated an external currency exchange API.
- Implemented order total calculation and stock management.
- Added database transactions for order operations.

### Milestone 4 – Authentication and Frontend-Backend Integration

In the fourth milestone, I connected the frontend with the backend and implemented authentication, authorization, logging and administrative features.

The website now retrieves data directly from the database through API requests instead of relying on static product data.

#### Authentication and Authorization

- User registration and login.
- Password hashing.
- JWT authentication.
- Authentication and authorization middleware.
- Admin and customer roles.
- Protected API endpoints.
- Resource ownership validation.
- Handling unauthorized and forbidden requests.

#### Customer Features

- Browse products and categories.
- View product details.
- Add products to the shopping cart.
- Place orders through checkout.
- View personal order history.
- Edit profile information.
- Create, edit and delete personal reviews.
- View product prices in different currencies.

#### Admin Dashboard

I created an admin dashboard that allows administrators to manage the following resources:

- Products
- Categories
- Users
- Orders
- Order items
- Reviews

The dashboard allows administrators to search records, add and edit supported resources, delete eligible records and update order statuses.

Regular customers do not have access to administrative operations. Administrators are also prevented from deleting their own accounts.

#### Logging and Error Handling

I implemented logging and error handling components to make it easier to monitor requests and identify problems in the application.

The middleware files include:

- AuthMiddleware.php
- LoggingMiddleware.php
- ErrorMiddleware.php

The application generates two log files:

- logs/info.log
- logs/error.log

The logs contain information such as:

- Request date and time.
- Request ID.
- HTTP method.
- Requested endpoint.
- HTTP response status.
- User ID and role when available.
- Request execution time.

Passwords, JWT tokens and request bodies are not included in these logs.

The application uses route-level error handling together with a centralized error handler for uncaught exceptions.

## Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Website styling |
| Bootstrap | Responsive design |
| JavaScript | Frontend functionality |
| jQuery | AJAX and dynamic content |
| jQuery SPApp | Single Page Application |
| PHP | Backend development |
| FlightPHP | REST API development |
| MySQL | Database |
| PDO | Database connection |
| Composer | PHP dependencies |
| JWT | User authentication |
| Swagger / OpenAPI | API documentation |
| ExchangeRate-API | Currency conversion |
| Git and GitHub | Version control |

## Project Structure

```text
FurniEra-1/
├── furni-1.0.0/
│   ├── Frontend/
│   │   ├── css/
│   │   ├── images/
│   │   ├── js/
│   │   └── views/
│   │
│   ├── Backend/
│   │   ├── config/
│   │   ├── dao/
│   │   ├── database/
│   │   │   └── furniera.sql
│   │   ├── docs/
│   │   ├── logs/
│   │   ├── middleware/
│   │   ├── services/
│   │   ├── composer.json
│   │   ├── composer.lock
│   │   ├── index.php
│   │   └── openapi.json
│   │
│   └── colorlib-regform-7/
│       ├── Sign In.html
│       └── Sign Up.html
│
├── .gitignore
└── README.MD
```

## Database

The project uses a MySQL database named `furniera_db`.

The database contains six main entities:

| Entity | Description |
|---|---|
| Users | Stores customer and administrator information |
| Categories | Stores furniture categories |
| Products | Stores product information, prices and stock |
| Orders | Stores customer orders |
| Order Items | Stores products included in each order |
| Reviews | Stores customer ratings and comments |

The database schema can be found in:

```text
furni-1.0.0/Backend/database/furniera.sql
```

## Installation and Setup

### 1. Clone the repository

```bash
git clone -b milestone-4 https://github.com/FatmaIbu/Web-prog.git
cd Web-prog/furni-1.0.0/Backend
```

### 2. Install dependencies

Make sure PHP, Composer and MySQL are installed.

Run the following command inside the Backend folder:

```bash
composer install
```

The PDO MySQL and cURL PHP extensions should also be enabled.

### 3. Set up the database

Create a MySQL database named:

```text
furniera_db
```

Import the SQL file located in:

```text
database/furniera.sql
```

Copy `config/config.example.php` to `config/config.php` and update the database settings according to your local MySQL configuration.

### 4. Configure JWT authentication

Copy:

```text
config/jwt.example.php
```

To:

```text
config/jwt.php
```

Generate a secure JWT secret using:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Add the generated secret to your local JWT configuration file.

### 5. Configure the external API

The project uses ExchangeRate-API for currency conversion.

An API key can be obtained from:

https://www.exchangerate-api.com/

Add the API key and the required settings to your local `config/config.php` file.

### 6. Run the backend

Inside the Backend folder, run:

```bash
php -S localhost:8000 index.php
```

The backend will be available at:

http://localhost:8000

### 7. Run the frontend

- Open the project root folder in Visual Studio Code.
- Install the Live Server extension if it is not already installed.
- Start Live Server on port 5500.
- Open the following address:

```text
http://127.0.0.1:5500/furni-1.0.0/Frontend/views/index.html
```

Make sure the backend server is running while using the frontend.

### 8. Generate Swagger documentation

Inside the Backend folder, run:

```bash
composer dump-autoload
php vendor/bin/openapi --bootstrap vendor/autoload.php docs --output openapi.json
```

## API Documentation

I used Swagger and OpenAPI to document and test the REST API endpoints.

Swagger UI:

http://localhost:8000/swagger

OpenAPI JSON:

http://localhost:8000/openapi.json

### Main API Endpoints

| Resource | Endpoint |
|---|---|
| System | / |
| Authentication | /auth |
| Users | /users |
| Products | /products |
| Categories | /categories |
| Orders | /orders |
| Personal Orders | /orders/me |
| Order Items | /order-items |
| Reviews | /reviews |
| Currency | /currency |

The API supports GET, POST, PUT and DELETE requests depending on the resource and the user's permissions.

## Authentication

The application uses JSON Web Tokens (JWT) to authenticate users.

The main authentication endpoints are:

```text
POST /auth/register
POST /auth/login
GET /auth/me
```

After a successful login, the backend returns a JWT token. The frontend includes this token in the Authorization header when making authenticated requests.

```text
Authorization: Bearer YOUR_JWT_TOKEN
```

There are two user roles in the application:

| Role | Permissions |
|---|---|
| Admin | Manage administrative resources and orders |
| Customer | Browse products, place orders, manage their own profile and reviews |

Authorization is checked on the backend, not only through the frontend interface.

## External API Integration

For the external API requirement, I integrated ExchangeRate-API.

This allows users to view product prices in different currencies using exchange rates retrieved from the external service.

Example API request:

```text
GET /currency?from=USD&to=BAM
```

The integration also includes currency validation, request timeouts and error handling in case the external service is unavailable.

## Order Management

Order management was one of the main parts of the backend implementation.

When a customer places an order, the backend checks product availability, calculates the total price and updates the product stock.

The order management functionality includes:

- Product availability checks.
- Quantity validation.
- Automatic order total calculation.
- Automatic stock deduction.
- Duplicate product prevention within an order.
- Order status management.
- Order item quantity updates.
- Stock restoration for eligible cancellations and deletions.
- Database transactions and rollback handling.

The supported order statuses are:

- Pending
- Processing
- Shipped
- Delivered
- Completed
- Cancelled

## Security

During development, I implemented several security features to protect the application and its data.

- Password hashing.
- JWT token verification.
- Role-based access control.
- Order ownership validation.
- Prepared SQL statements.
- Input validation.
- Protected API endpoints.
- CORS configuration.
- Private configuration files excluded from Git.
- Application logs excluded from Git.

The frontend also handles HTTP 401 and 403 responses and redirects users to the login page when required.

## Testing

Throughout the development process, I tested the application using Swagger, PowerShell, the browser developer tools and the website interface.

Some of the tested features include:

- User registration and login.
- JWT authentication.
- Admin and customer permissions.
- Product and category retrieval.
- Customer checkout.
- Customer order history.
- Profile management.
- Review management.
- Administrative operations.
- Currency conversion.
- INFO and ERROR log generation.
- Authenticated request logging.

I also tested the following HTTP response codes:

| Status Code | Meaning |
|---|---|
| 200 | Successful request |
| 201 | Resource created |
| 400 | Invalid request |
| 401 | Unauthorized |
| 403 | Forbidden |
| 404 | Resource not found |
| 500 | Internal server error |

The final customer authorization test passed all seven tested endpoints, confirming that customers can access permitted resources but cannot access administrator-only resources.

## Conclusion

Working on FurniEra helped me understand how different parts of a full-stack web application work together.

Through the four milestones, I gained practical experience with frontend development, relational databases, PHP, REST APIs, AJAX, authentication, authorization and application security.

The project allowed me to apply the concepts covered during the Web Programming course to a furniture e-commerce application.

## Author

**Fatma Younes**

International Burch University

Department of Information Technology

Course: Web Programming

Project: FurniEra – Furniture E-Commerce Website

Academic Year: 2026/2027