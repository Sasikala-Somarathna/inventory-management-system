# Inventory Management System

A web-based Inventory Management System developed using PHP and MySQL. This project helps manage products, customers, suppliers, orders, and inventory records through a centralized system.

## Project Overview

The Inventory Management System is designed to simplify inventory-related operations, maintain organized records, and manage product stock and customer orders.

This project was developed as a practical application of PHP programming, MySQL database management, relational database design, and database administration concepts.

## Technologies Used

- PHP
- MySQL 8.4.7
- HTML
- CSS
- JavaScript
- Bootstrap
- WAMP Server

## Main Features

### Product Management
- Add new products
- View product details
- Update product information
- Delete products
- Manage stock quantities

### Customer Management
- Add and manage customer records
- Update customer details
- View customer information

### Supplier Management
- Add and manage suppliers
- Update supplier information
- View supplier details

### Order Management
- Create and manage customer orders
- Manage order items
- Calculate order totals
- Handle stock updates

### Reports and Dashboard
- Dashboard overview
- Inventory and sales reports

## Database Design

Database name: `inventory_db`

### Main Tables

- `customers`
- `orders`
- `order_items`
- `products`
- `suppliers`

### Supporting Tables

- `users`
- `audit_log`
- `binlog_test` (used for PITR practice)

### Database Objects

- Primary keys
- Foreign keys
- Unique indexes
- Database views
- Stored procedures
- Triggers

All eight base tables use the InnoDB storage engine.

## Database Security

- Restricted database user privileges
- Prepared statements
- Input validation
- CSRF protection
- Output escaping to help prevent XSS
- Protected database configuration
- Database error logging

## Backup and Recovery

- Automated daily database backups
- Dedicated backup database account
- Backup success and failure logging
- Backup retention management
- Secondary local backup copies
- MySQL binary logging
- Database restoration testing
- Point-in-Time Recovery (PITR) practice

## Performance and Monitoring

- SQL query analysis using EXPLAIN
- Index analysis
- EXPLAIN ANALYZE
- MySQL server status monitoring
- InnoDB health checks
- Database table integrity checks

## Project Setup

1. Install WAMP Server.
2. Clone or download this repository.
3. Place the project folder inside the WAMP `www` directory.
4. Create a MySQL database named `inventory_db`.
5. Import your own database SQL script or create the required database tables.
6. Configure your local database credentials using `config/database.example.php` as a reference.
7. Start Apache and MySQL through WAMP.
8. Open the project in your browser:

`http://localhost/inventory-system/`

Note:Database credentials and backup files are not included in this public repository.

## ER Diagram

The database ER diagram is available in:

`docs/ERD/inventory_db_erd.png`

## Project Purpose

This project demonstrates practical knowledge and skills in:

- PHP web application development
- MySQL database design and administration
- Relational database management
- Database security
- Backup and recovery strategies
- Query optimization
- Database monitoring

## Author

Sasikala Somarathna

BICT Undergraduate  
Rajarata University of Sri Lanka
