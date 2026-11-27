USE neomotors_db;

INSERT IGNORE INTO users (id, name, email, phone, address, city, pincode, status, vip_tier, total_orders, total_spent) VALUES
(1, 'Vikramaditya Rao', 'vikram.rao@collector.in', '+91 98201 44521', 'Apt 14B, Sea Face Towers, Worli', 'Mumbai', '400018', 'active', 'Purist VIP', 3, 7650.00),
(2, 'Aisha Sharma', 'aisha.s@autodesign.org', '+91 98112 33490', '42 Lavelle Road, Indiranagar', 'Bangalore', '560038', 'active', 'Vault Member', 1, 2200.00),
(3, 'Kabir Singhania', 'kabir.singhania@apexmotors.in', '+91 99882 12093', 'Penthouse 3, Golf Links', 'New Delhi', '110003', 'active', 'Patron', 2, 4050.00),
(4, 'Rohan Mehta', 'rohan.m@scalevelocity.com', '+91 97234 56789', '88 Riverfront Boulevard', 'Ahmedabad', '380009', 'active', 'Collector', 1, 1850.00),
(5, 'Natasha Cooper', 'n.cooper@vaultarchive.com', '+44 7911 123456', 'Flat 7, Kensington Gate', 'London', 'W8 5NA', 'active', 'Purist VIP', 2, 4150.00);

INSERT IGNORE INTO orders (id, user_id, customer_name, customer_email, customer_phone, shipping_address, city, pincode, shipping_method, payment_method, subtotal, discount_amount, shipping_fee, grand_total, status, tracking_number, notes) VALUES
('ORD-2026-8801', 1, 'Vikramaditya Rao', 'vikram.rao@collector.in', '+91 98201 44521', 'Apt 14B, Sea Face Towers, Worli', 'Mumbai', '400018', 'express', 'upi', 3499.00, 350.00, 0.00, 3149.00, 'delivered', 'DTDC-IND-902148', 'Requested acrylic display casing verification.'),
('ORD-2026-8802', 2, 'Aisha Sharma', 'aisha.s@autodesign.org', '+91 98112 33490', '42 Lavelle Road, Indiranagar', 'Bangalore', '560038', 'express', 'card', 2200.00, 0.00, 0.00, 2200.00, 'processing', 'BLUEDART-889102', 'Gift packaging with personalized wax seal certificate.'),
('ORD-2026-8803', 3, 'Kabir Singhania', 'kabir.singhania@apexmotors.in', '+91 99882 12093', 'Penthouse 3, Golf Links', 'New Delhi', '110003', 'express', 'upi', 1850.00, 0.00, 199.00, 2049.00, 'shipped', 'FEDEX-IN-771239', 'Leave with building security if unavailable.'),
('ORD-2026-8804', 4, 'Rohan Mehta', 'rohan.m@scalevelocity.com', '+91 97234 56789', '88 Riverfront Boulevard', 'Ahmedabad', '380009', 'standard', 'cod', 1750.00, 175.00, 99.00, 1674.00, 'pending', NULL, 'Customer confirmed phone number via WhatsApp.');

INSERT IGNORE INTO order_items (order_id, product_id, product_name, scale, unit_price, quantity, subtotal, image_url) VALUES
('ORD-2026-8801', 'ferrari-f40-competizione', 'Ferrari F40 Competizione', '1:64', 2200.00, 1, 2200.00, 'https://images.unsplash.com/photo-1493238792000-8113da705763?auto=format&fit=crop&w=1200&q=85'),
('ORD-2026-8801', 'lamborghini-countach-lpi800-4', 'Lamborghini Countach LPI 800-4', '1:64', 1299.00, 1, 1299.00, 'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?auto=format&fit=crop&w=1200&q=85'),
('ORD-2026-8802', 'ferrari-f40-competizione', 'Ferrari F40 Competizione', '1:64', 2200.00, 1, 2200.00, 'https://images.unsplash.com/photo-1493238792000-8113da705763?auto=format&fit=crop&w=1200&q=85'),
('ORD-2026-8803', 'chevrolet-corvette-c2-sting-ray', '1963 Chevrolet Corvette C2 Split-Window', '1:64', 1850.00, 1, 1850.00, 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=1200&q=85'),
('ORD-2026-8804', 'ford-mustang-shelby-gt500-1967', '1967 Shelby GT500 Eleanor', '1:64', 1750.00, 1, 1750.00, 'https://images.unsplash.com/photo-1584345604476-8ec5e12e42dd?auto=format&fit=crop&w=1200&q=85');
