-- PostgreSQL Database Schema for a Simple Printing Services System

-- Drop tables if they exist (for clean setup)
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS cart;
DROP TABLE IF EXISTS files;
DROP TABLE IF EXISTS print_jobs;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS administrators;

-- Create tables

-- Users Table
CREATE TABLE users (
    user_id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Administrators Table
CREATE TABLE administrators (
    admin_id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products Table
CREATE TABLE products (
    product_id SERIAL PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50) NOT NULL,
    base_price DECIMAL(10, 2) NOT NULL,
    dimensions VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    image_path VARCHAR(255)
);

-- Orders Table
CREATE TABLE orders (
    order_id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(user_id),
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10, 2) NOT NULL,
    order_status VARCHAR(20) DEFAULT 'pending',
    payment_status VARCHAR(20) DEFAULT 'unpaid',
    delivery_date TIMESTAMP,
    special_instructions TEXT
);

-- Order Items Table
CREATE TABLE order_items (
    order_item_id SERIAL PRIMARY KEY,
    order_id INTEGER REFERENCES orders(order_id) ON DELETE CASCADE,
    product_id INTEGER REFERENCES products(product_id),
    quantity INTEGER NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    customizations TEXT
);

-- Files Table
CREATE TABLE files (
    file_id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(user_id),
    order_item_id INTEGER REFERENCES order_items(order_item_id) ON DELETE CASCADE,
    file_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(50) NOT NULL,
    file_size INTEGER NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cart Table
CREATE TABLE cart (
    cart_id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(user_id) ON DELETE CASCADE,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cart Items Table
CREATE TABLE cart_items (
    cart_item_id SERIAL PRIMARY KEY,
    cart_id INTEGER REFERENCES cart(cart_id) ON DELETE CASCADE,
    product_id INTEGER REFERENCES products(product_id),
    quantity INTEGER NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    customizations TEXT
);

-- Payment Table
CREATE TABLE payment (
    payment_id SERIAL PRIMARY KEY,
    order_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    amount NUMERIC(10, 2) NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);


-- Print Jobs Table
CREATE TABLE print_jobs (
    job_id SERIAL PRIMARY KEY,
    order_item_id INTEGER REFERENCES order_items(order_item_id),
    admin_id INTEGER REFERENCES administrators(admin_id),
    start_time TIMESTAMP,
    end_time TIMESTAMP,
    status VARCHAR(20) DEFAULT 'pending'
);

-- Insert sample data

-- Sample Administrators
INSERT INTO administrators (username, email, password, first_name, last_name, role) VALUES
('admin', 'admin@printshop.com', '$2y$10$sdgUKd9k1eDjOdU8g4gIZePvyMw/qktNlR2TxQCZLI26nLGjsVIYG', 'Admin', 'User', 'admin'), -- password: admin123
('staff', 'staff@printshop.com', '$2y$10$lsigvfjSofH/vciSI0O61.kA65y/yPbXhUzSIfELI2SKc5bkODqoy', 'Staff', 'User', 'staff'); -- password: staff123

-- Sample Products
INSERT INTO products (product_name, description, category, base_price, dimensions, image_path) VALUES
('Business Cards', 'Professional business cards, 300gsm', 'Stationery', 25.00, '3.5" x 2"', '../assets/images/business_cards.jpg'),
('Flyers', 'Full color flyers, 150gsm', 'Marketing', 45.00, '8.5" x 11"', '../assets/images/flyers.jpg'),
('Brochures', 'Tri-fold brochures, glossy finish', 'Marketing', 75.00, '8.5" x 11"', '../assets/images/brochures.jpg'),
('Posters', 'Large format posters, 200gsm', 'Signage', 35.00, '24" x 36"', '../assets/images/posters.jpg');

