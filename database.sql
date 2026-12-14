-- WARNING: this deletes the old waste_collection database and builds the new one.
-- Run it once in phpMyAdmin (Import) or: mysql -u root < database.sql
DROP DATABASE IF EXISTS waste_collection;
CREATE DATABASE waste_collection;
USE waste_collection;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'collector', 'client') NOT NULL DEFAULT 'client',
    -- 0 = the admin removed this account. It cannot log in, and a removed company is hidden
    -- from clients, but its old pickups and payments stay for the receipts and the report.
    is_active TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE location_address (
    address_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address VARCHAR(255) NOT NULL,
    area VARCHAR(100) NOT NULL,
    house_number VARCHAR(20) NOT NULL,
    street VARCHAR(100) NOT NULL,
    city VARCHAR(60) NOT NULL,
    region VARCHAR(60) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE types_of_waste (
    waste_type_id INT AUTO_INCREMENT PRIMARY KEY,
    waste_name VARCHAR(100) NOT NULL,
    description TEXT
);

-- A collector is a company: a login (users.role = 'collector') plus this profile row.
-- Two columns were added to your ERD here:
--   user_id = the login of the company (so requests reach the company by themselves)
--   areas   = a comma list like "Osu, Madina" that the "Check area" search looks at
CREATE TABLE collection_companies (
    company_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    company_name VARCHAR(100) NOT NULL,
    contact_phone VARCHAR(20),
    email VARCHAR(100),
    description TEXT,
    areas VARCHAR(255) NOT NULL,
    -- When the company does extra (immediate) pickups, e.g. "Tue 10am-5pm, Fri 10am-4pm".
    -- It belongs to the company, not to a plan: any client can order an extra pickup
    -- from any company, with or without a plan.
    immediate_pickup_days VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE collection_plans (
    plan_id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    plan_name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    pickup_days VARCHAR(100) NOT NULL,
    pickup_weeks VARCHAR(50) NOT NULL,
    -- The waste the plan collects, so the regular pickups know what to pick up
    waste_type_id INT NOT NULL,
    -- 0 = the company removed the plan. Old subscriptions keep pointing at it,
    -- but nobody new can choose it.
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (company_id) REFERENCES collection_companies(company_id),
    FOREIGN KEY (waste_type_id) REFERENCES types_of_waste(waste_type_id)
);

CREATE TABLE subscriptions (
    subscription_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    -- Where the regular pickups happen (one of the client's saved locations)
    address_id INT NOT NULL,
    start_date DATE NOT NULL,
    -- The last day that has been paid for. Each monthly payment moves it one month later.
    -- When a plan is cancelled it becomes the last day of the plan.
    end_date DATE,
    -- active = running, cancelled = the client stopped it (or the admin removed the company),
    -- expired = the client did not pay for the next month
    status ENUM('active', 'cancelled', 'expired') NOT NULL DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (plan_id) REFERENCES collection_plans(plan_id),
    FOREIGN KEY (address_id) REFERENCES location_address(address_id)
);

CREATE TABLE pickup_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address_id INT NOT NULL,
    waste_type_id INT NOT NULL,
    company_id INT NOT NULL,
    -- Only filled in for scheduled pickups: the plan they come from
    subscription_id INT NULL,
    -- pending = waiting for the company, accepted = company said yes,
    -- rejected = company said no, completed = waste collected,
    -- cancelled = the client's plan stopped, or the admin removed the client or company, before this date
    status ENUM('pending', 'accepted', 'rejected', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    request_type ENUM('scheduled', 'immediate') NOT NULL DEFAULT 'immediate',
    pickup_date DATE NOT NULL,
    date_requested DATE NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (address_id) REFERENCES location_address(address_id),
    FOREIGN KEY (waste_type_id) REFERENCES types_of_waste(waste_type_id),
    FOREIGN KEY (company_id) REFERENCES collection_companies(company_id),
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(subscription_id)
);

-- A payment is for ONE of these: an extra pickup (request_id) or a plan (subscription_id).
-- The other column stays empty (NULL).
-- UNIQUE on request_id makes payments the "0..1" side of the ERD
-- A plan has one payment per month, so subscription_id is not unique.
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NULL UNIQUE,
    subscription_id INT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    -- refunded = the money went back to the client (pickup rejected, or plan never started)
    status ENUM('paid', 'pending', 'refunded') NOT NULL DEFAULT 'pending',
    transaction_ref VARCHAR(50),
    payment_date DATETIME,
    FOREIGN KEY (request_id) REFERENCES pickup_requests(request_id),
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(subscription_id)
);

-- ---------- Starter data ----------
INSERT INTO types_of_waste (waste_name, description) VALUES
('Household waste', 'General rubbish from your home.'),
('Recyclables', 'Sorted plastic, paper, glass and cans.'),
('Garden waste', 'Leaves, grass and branches.');

-- Starter accounts (password for all of them is: password123)
-- The three collector accounts are the three companies.
INSERT INTO users (full_name, email, phone, password, role) VALUES
('Site Admin', 'admin@nyansapo.com', '0200000001', '$2y$10$IgepTGd3whx.2QbGQ/zHG.oJN38MUDzj2ujuEBpyCP320Jl8eK3Pa', 'admin'),
('Clean City Ltd', 'cleancity@nyansapo.com', '0302000001', '$2y$10$IgepTGd3whx.2QbGQ/zHG.oJN38MUDzj2ujuEBpyCP320Jl8eK3Pa', 'collector'),
('GreenBin Services', 'greenbin@nyansapo.com', '0302000002', '$2y$10$IgepTGd3whx.2QbGQ/zHG.oJN38MUDzj2ujuEBpyCP320Jl8eK3Pa', 'collector'),
('EcoPickup Ghana', 'ecopickup@nyansapo.com', '0302000003', '$2y$10$IgepTGd3whx.2QbGQ/zHG.oJN38MUDzj2ujuEBpyCP320Jl8eK3Pa', 'collector');

INSERT INTO collection_companies (user_id, company_name, contact_phone, email, description, areas, immediate_pickup_days) VALUES
(2, 'Clean City Ltd', '0302000001', 'hello@cleancity.com', 'Reliable household collection.', 'Osu, East Legon', 'Tue 10am-5pm, Fri 10am-4pm'),
(3, 'GreenBin Services', '0302000002', 'info@greenbin.com', 'Recycling specialists.', 'Osu, Madina', 'Wed 9am-3pm'),
(4, 'EcoPickup Ghana', '0302000003', 'team@ecopickup.com', 'Affordable weekly pickups.', 'East Legon, Madina', 'Sat 10am-2pm');

INSERT INTO collection_plans (company_id, plan_name, description, price, pickup_days, pickup_weeks, waste_type_id) VALUES
(1, 'Weekly Household', 'General household waste collected twice a week.', 120.00, 'Mon, Thu', '1, 2, 3, 4', 1),
(2, 'Recycling Plan', 'Sorted recyclables collected every two weeks.', 60.00, 'Wed', '1, 3', 2),
(3, 'Eco Basic', 'One pickup a week for household waste.', 80.00, 'Tue', '1, 2, 3, 4', 1);
