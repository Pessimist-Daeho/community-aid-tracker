CREATE DATABASE IF NOT EXISTS community_aid_tracker;
USE community_aid_tracker;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE beneficiaries (
    beneficiary_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    address TEXT,
    contact VARCHAR(20),
    family_size INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE aid_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    category VARCHAR(50),
    unit VARCHAR(20),
    stock_quantity INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE donations (
    donation_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_name VARCHAR(100),
    item_id INT,
    quantity INT NOT NULL,
    donation_date DATE DEFAULT CURRENT_DATE,
    FOREIGN KEY (item_id) REFERENCES aid_items(item_id) ON DELETE SET NULL
);

CREATE TABLE volunteers (
    volunteer_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    contact VARCHAR(20),
    availability VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE distributions (
    distribution_id INT AUTO_INCREMENT PRIMARY KEY,
    beneficiary_id INT,
    item_id INT,
    volunteer_id INT,
    quantity INT NOT NULL,
    distribution_date DATE DEFAULT CURRENT_DATE,
    notes TEXT,
    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(beneficiary_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES aid_items(item_id) ON DELETE SET NULL,
    FOREIGN KEY (volunteer_id) REFERENCES volunteers(volunteer_id) ON DELETE SET NULL
);

INSERT INTO users (username, password, role) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');



INSERT INTO aid_items (item_name, category, unit, stock_quantity) VALUES
('Rice', 'Food', 'kg', 2450),
('Cooking Oil', 'Food', 'liters', 680),
('Canned Sardines', 'Food', 'cans', 1250),
('Blankets', 'Non-Food', 'pieces', 520),
('Mosquito Nets', 'Non-Food', 'pieces', 310),
('Paracetamol Tablets', 'Health', 'boxes', 420),
('Face Masks (Box of 50)', 'Health', 'boxes', 850),
('Drinking Water', 'Food', 'liters', 4500),
('School Supplies Kit', 'Education', 'sets', 380),
('Hygiene Kits', 'Non-Food', 'kits', 650),
('Instant Noodles', 'Food', 'boxes', 920),
('Childrens Clothes', 'Non-Food', 'sets', 280);

INSERT INTO beneficiaries (full_name, address, contact, family_size) VALUES
('Juan Dela Cruz', 'Brgy. Poblacion, Calamba City', '09123456789', 6),
('Maria Santos', 'Sitio Mangga, Brgy. Canlubang', '09234567890', 8),
('Pedro Reyes', 'Brgy. Real, Calamba City', '09345678901', 4),
('Ana Lopez', 'Brgy. Banadero, Calamba', '09456789012', 7),
('Jose Garcia', 'Brgy. Paciano Rizal, Calamba', '09567890123', 5),
('Lourdes Bautista', 'Sitio Pulong, Brgy. Pansol', '09678901234', 9),
('Ramon Mendoza', 'Brgy. Canlubang Proper', '09789012345', 3),
('Elena Rivera', 'Brgy. Pansol, Calamba', '09890123456', 6),
('Miguel Torres', 'Brgy. Sucol, Calamba City', '09901234567', 5),
('Carmela Santos', 'Sitio Balayong, Calamba', '09112345678', 7),
('Roberto Villanueva', 'Brgy. Masili, Calamba', '09223456789', 4),
('Angelica Cruz', 'Brgy. Puting Kahoy, Silang Border', '09334567890', 8),
('Fernando Lim', 'Brgy. Milagrosa, Calamba', '09445678901', 6),
('Sofia Morales', 'Sitio Lawa, Calamba', '09556789012', 5),
('Daniel Bautista', 'Brgy. San Jose, Calamba', '09667890123', 7);

INSERT INTO volunteers (full_name, contact, availability) VALUES
('Carlos Mendoza', '09111222333', 'Weekends'),
('Liza Garcia', '09222333444', 'Anytime'),
('Roberto Tan', '09333444555', 'Afternoons'),
('Sofia Lim', '09444555666', 'Mornings'),
('Miguel Santos', '09555666777', 'Weekends & Evenings'),
('Anna Reyes', '09666777888', 'Weekdays'),
('Joseph Dela Torre', '09777888999', 'Evenings'),
('Katrina Ong', '09888999000', 'Weekends');

INSERT INTO donations (donor_name, item_id, quantity, donation_date) VALUES
('Red Cross Philippines', 1, 1200, '2026-03-01'),
('Local Church Group - Calamba', 2, 350, '2026-03-05'),
('Barangay Council Calamba', 5, 180, '2026-03-10'),
('Jollibee Foundation', 3, 800, '2026-03-15'),
('Mr. Ricardo Tan', 7, 3000, '2026-03-20'),
('Rotary Club Calamba', 4, 150, '2026-03-25'),
('Mrs. Elena Lopez', 9, 200, '2026-04-01'),
('Philippine Red Cross Laguna', 1, 1500, '2026-04-05'),
('SM Foundation', 11, 500, '2026-04-10'),
('Unilever Philippines', 10, 300, '2026-04-12'),
('Private Donor Group', 6, 250, '2026-04-15'),
('Lazada Cares', 8, 2000, '2026-04-18');

INSERT INTO distributions (beneficiary_id, item_id, volunteer_id, quantity, distribution_date, notes) VALUES
(1, 1, 1, 40, '2026-03-20', 'Monthly rice ration for family of 6'),
(2, 1, 2, 50, '2026-03-22', 'Large family support'),
(3, 2, 1, 12, '2026-03-25', 'Cooking oil for cooking needs'),
(4, 3, 3, 25, '2026-03-28', 'Emergency canned goods'),
(5, 1, 4, 35, '2026-04-02', 'Rice distribution'),
(1, 5, 2, 2, '2026-04-05', 'Mosquito net for children'),
(6, 6, 5, 5, '2026-04-08', 'Medicine for fever and flu'),
(7, 8, 1, 80, '2026-04-10', 'Drinking water supply'),
(2, 4, 3, 2, '2026-04-12', 'Blankets for cold nights'),
(8, 9, 4, 4, '2026-04-15', 'School supplies for 4 children'),
(9, 1, 6, 30, '2026-04-18', 'Rice for family of 5'),
(3, 7, 2, 100, '2026-04-20', 'Face masks for entire household'),
(10, 2, 5, 10, '2026-04-22', 'Cooking oil refill'),
(4, 10, 1, 2, '2026-04-25', 'Hygiene kit distribution'),
(5, 1, 3, 45, '2026-04-28', 'Additional rice support'),
(11, 11, 7, 15, '2026-05-01', 'Instant noodles for quick meals'),
(12, 6, 8, 6, '2026-05-03', 'Paracetamol for sick family members'),
(13, 4, 2, 3, '2026-05-05', 'Warm blankets'),
(14, 9, 4, 2, '2026-05-08', 'School kits'),
(15, 8, 6, 120, '2026-05-10', 'Drinking water for large family'),
(1, 3, 1, 30, '2026-05-12', 'Canned sardines emergency'),
(6, 1, 5, 55, '2026-05-15', 'Rice for 9-member family'),
(8, 10, 3, 3, '2026-05-18', 'Hygiene kits'),
(9, 7, 7, 150, '2026-05-20', 'Face masks donation'),
(2, 2, 8, 15, '2026-05-22', 'Cooking oil for long-term use');