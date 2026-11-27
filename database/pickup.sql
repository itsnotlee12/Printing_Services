-- Database modifications for pickup scheduling system

-- 1. Modify Orders Table to include pickup_datetime instead of delivery_date
ALTER TABLE orders DROP COLUMN IF EXISTS delivery_date;
ALTER TABLE orders ADD COLUMN pickup_datetime TIMESTAMP;

-- 2. Update payment method values to align with cash-only system
-- The payment table already supports this, just ensuring consistent values

-- 3. Add indexes for better performance on pickup queries
CREATE INDEX IF NOT EXISTS idx_orders_pickup_datetime ON orders(pickup_datetime);
CREATE INDEX IF NOT EXISTS idx_orders_user_status ON orders(user_id, order_status);
CREATE INDEX IF NOT EXISTS idx_payment_status ON payment(status);

-- 4. Sample data updates - Insert some sample orders with pickup times
INSERT INTO users (username, email, password, first_name, last_name, phone, address) VALUES
('testuser', 'test@example.com', '$2y$10$sdgUKd9k1eDjOdU8g4gIZePvyMw/qktNlR2TxQCZLI26nLGjsVIYG', 'Test', 'User', '09123456789', 'Test Address')
ON CONFLICT (username) DO NOTHING;

-- Sample order with pickup datetime
INSERT INTO orders (user_id, total_amount, order_status, payment_status, pickup_datetime, special_instructions) VALUES
(1, 150.00, 'confirmed', 'pending', '2025-05-27 14:00:00', 'Please prepare order 30 minutes before pickup')
ON CONFLICT DO NOTHING;