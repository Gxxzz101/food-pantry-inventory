-- ============================================================
-- Community Food Pantry Management System
-- database.sql — schema + sample data (import via phpMyAdmin)
-- ============================================================

-- Import once into a new empty database.
-- Table 1: food items in the pantry
CREATE TABLE food_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    quantity_available INT NOT NULL DEFAULT 0
);

-- Table 2: client collection requests
-- item_id is a FOREIGN KEY referencing food_items(item_id):
-- every request must point to a real food item.
CREATE TABLE client_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    client_name VARCHAR(100) NOT NULL,
    contact_number VARCHAR(15) NOT NULL,   -- stored as TEXT, not number
    item_id INT NOT NULL,
    requested_quantity INT NOT NULL,
    pickup_date DATE NOT NULL,
    CONSTRAINT fk_item FOREIGN KEY (item_id)
        REFERENCES food_items(item_id)
);

-- At least 5 sample items, incl. ONE low-stock (<5) and ONE out-of-stock (0)
INSERT INTO food_items (item_name, quantity_available) VALUES
('Rice', 20),
('Cooking Oil', 10),
('Canned Sardines', 4),   -- low stock
('Instant Noodles', 15),
('Milk Powder', 0);       -- out of stock

