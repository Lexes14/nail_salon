
USE nail_salon;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    role ENUM('client', 'admin') DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Services table
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    duration INT NOT NULL COMMENT 'Duration in minutes',
    image VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Appointments table
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_screenshot VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    UNIQUE KEY unique_appointment (appointment_date, appointment_time)
);

-- Transactions table for payment tracking
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'Gcash',
    payment_screenshot VARCHAR(255),
    status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
);

-- Settings table for salon configuration
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_name VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@nailsalon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Insert sample services
INSERT INTO services (name, description, price, duration) VALUES
('Basic Manicure', 'Basic nail care and polish application', 500.00, 60),
('Deluxe Manicure', 'Premium nail care with hand massage and premium polish', 800.00, 90),
('Basic Pedicure', 'Basic foot care and polish application', 600.00, 75),
('Deluxe Pedicure', 'Premium foot care with foot massage and premium polish', 900.00, 105),
('Gel Polish', 'Long-lasting gel polish application', 700.00, 45),
('Nail Art', 'Custom nail art design', 1000.00, 120),
('French Manicure', 'Classic French tip manicure', 650.00, 70),
('Acrylic Extensions', 'Acrylic nail extensions with polish', 1200.00, 150);

-- Insert salon settings
INSERT INTO settings (setting_name, setting_value) VALUES
('gcash_number', '09123456789'),
('gcash_name', 'Nail Salon Philippines'),
('salon_name', 'Glamour Nails Salon'),
('salon_address', '123 Beauty Street, Makati City'),
('salon_phone', '02-8123-4567'),
('business_hours', '9:00 AM - 7:00 PM'),
('downpayment_percentage', '50');

-- Insert shop policies
INSERT INTO settings (setting_name, setting_value) VALUES
('shop_policies', 'SALON POLICIES AND TERMS OF SERVICE

1. APPOINTMENT BOOKING
- All appointments must be booked online through our system
- A 50% downpayment is required to confirm your booking
- Appointments can be rescheduled up to 24 hours before the scheduled time

2. PAYMENT TERMS
- Downpayment must be made via GCash
- Upload proof of payment immediately after booking
- Remaining balance to be paid at the salon
- No refunds for completed services

3. CANCELLATION POLICY
- Free cancellation up to 24 hours before appointment
- Late cancellations or no-shows will forfeit the downpayment
- Emergency cancellations will be handled case by case

4. HEALTH AND SAFETY
- Please inform us of any allergies or medical conditions
- We maintain high hygiene standards and sanitize all equipment
- If you feel unwell, please reschedule your appointment

5. SALON RULES
- Please arrive 5 minutes early for your appointment
- Late arrivals may result in shortened service time
- Children must be accompanied by adults
- No outside food or drinks allowed

6. SERVICE POLICIES
- Service duration may vary based on nail condition
- Additional charges may apply for complex designs
- We reserve the right to refuse service if safety is compromised

By booking an appointment, you agree to these terms and conditions.');