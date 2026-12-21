-- Starting data. Run once, after schema.sql (see "Setting up on a new computer" in CODE_NOTES.txt).

insert into role (role_name, role_key) values
    ('Admin', concat('RID_', upper(substr(md5('Admin'), 1, 10)))),
    ('Staff', concat('RID_', upper(substr(md5('Staff'), 1, 10)))),
    ('Customer', concat('RID_', upper(substr(md5('Customer'), 1, 10))));

insert into tier (tier_name) values ('Bronze'), ('Silver'), ('Gold');

insert into branch_type (type_name) values ('HQ'), ('Branch');

-- purity_percent = karat / 24 x 100, rounded to 2 decimals (the same sum as read_purity() in config/pricing.php)
insert into purity (purity_name, karat, purity_percent) values
    ('999', 24, 100.00),
    ('916', 22, 91.67),
    ('750', 18, 75.00),
    ('583', 14, 58.33);

insert into benefit (tier_id, discount_percent) values
    (1, 5.00),
    (2, 10.00),
    (3, 15.00);

insert into branch (branch_id, branch_name, type_id, markup_percent) values
    ('HQ001', 'HQ', 1, 5.00),
    ('BR001', 'Branch A', 2, 10.00),
    ('BR002', 'Branch B', 2, 15.00),
    ('BR003', 'Branch C', 2, 20.00);

-- Products, like a real gold shop: 999 for bars, coins and a few 24K pieces; 916 for everyday
-- jewellery and the gold dinar; 750 and 583 for lighter pieces. Jewellery weights are per piece.
-- SKUs follow product_sku() in config/products.php.
insert into product (product_type, product_name, weight, purity_id, product_sku) values
    ('coin', 'Gold Coin', 1, 1, 'SKU-COIN-1G-999'),
    ('coin', 'Gold Coin', 5, 1, 'SKU-COIN-5G-999'),
    ('coin', 'Gold Coin', 10, 1, 'SKU-COIN-10G-999'),
    ('coin', 'Gold Coin', 20, 1, 'SKU-COIN-20G-999'),
    ('coin', 'Gold Coin', 50, 1, 'SKU-COIN-50G-999'),
    ('coin', 'Gold Coin 1/4 oz', 7.78, 1, 'SKU-COIN-7.78G-999'),
    ('coin', 'Gold Coin 1/2 oz', 15.55, 1, 'SKU-COIN-15.55G-999'),
    ('coin', 'Gold Coin 1 oz', 31.1, 1, 'SKU-COIN-31.1G-999'),
    ('bar', 'Minted Gold Bar', 1, 1, 'SKU-BAR-1G-999'),
    ('bar', 'Minted Gold Bar', 5, 1, 'SKU-BAR-5G-999'),
    ('bar', 'Minted Gold Bar', 10, 1, 'SKU-BAR-10G-999'),
    ('bar', 'Minted Gold Bar', 20, 1, 'SKU-BAR-20G-999'),
    ('bar', 'Minted Gold Bar', 50, 1, 'SKU-BAR-50G-999'),
    ('bar', 'Minted Gold Bar', 100, 1, 'SKU-BAR-100G-999'),
    ('bar', 'Cast Gold Bar', 250, 1, 'SKU-BAR-250G-999'),
    ('bar', 'Cast Gold Bar', 500, 1, 'SKU-BAR-500G-999'),
    ('bar', 'Cast Gold Bar', 1000, 1, 'SKU-BAR-1KG-999'),
    ('bar', 'Cast Gold Bar', 5000, 1, 'SKU-BAR-5KG-999'),
    ('pendant', 'Lotus Pendant', 2.18, 1, 'SKU-PENDANT-2.18G-999'),
    ('pendant', 'Fu Blessing Pendant', 3.05, 1, 'SKU-PENDANT-3.05G-999'),
    ('bracelet', 'Lucky Bead Bracelet', 5.42, 1, 'SKU-BRACELET-5.42G-999'),
    ('bangle', 'Classic Bangle', 18.76, 1, 'SKU-BANGLE-18.76G-999'),
    ('ring', 'Plain Band Ring', 3.65, 1, 'SKU-RING-3.65G-999'),
    ('coin', 'Gold Dinar', 4.25, 2, 'SKU-COIN-4.25G-916'),
    ('coin', 'Half Dinar', 2.13, 2, 'SKU-COIN-2.13G-916'),
    ('necklace', 'Singapore Chain', 5.18, 2, 'SKU-NECKLACE-5.18G-916'),
    ('necklace', 'Box Chain', 6.32, 2, 'SKU-NECKLACE-6.32G-916'),
    ('necklace', 'Rope Chain', 8.65, 2, 'SKU-NECKLACE-8.65G-916'),
    ('necklace', 'Bangkok Chain', 12.4, 2, 'SKU-NECKLACE-12.4G-916'),
    ('pendant', 'Heart Pendant', 1.86, 2, 'SKU-PENDANT-1.86G-916'),
    ('pendant', 'Crescent and Star Pendant', 2.27, 2, 'SKU-PENDANT-2.27G-916'),
    ('bracelet', 'Pulut Dakap Bracelet', 7.85, 2, 'SKU-BRACELET-7.85G-916'),
    ('bracelet', 'Curb Link Bracelet', 9.12, 2, 'SKU-BRACELET-9.12G-916'),
    ('bangle', 'Twisted Bangle', 11.48, 2, 'SKU-BANGLE-11.48G-916'),
    ('bangle', 'Plain Round Bangle', 15.63, 2, 'SKU-BANGLE-15.63G-916'),
    ('ring', 'Flower Ring', 2.74, 2, 'SKU-RING-2.74G-916'),
    ('ring', 'Belah Rotan Ring', 3.12, 2, 'SKU-RING-3.12G-916'),
    ('earrings', 'Ball Stud Earrings', 1.08, 2, 'SKU-EARRINGS-1.08G-916'),
    ('earrings', 'Classic Hoop Earrings', 2.36, 2, 'SKU-EARRINGS-2.36G-916'),
    ('anklet', 'Bead Anklet', 6.94, 2, 'SKU-ANKLET-6.94G-916'),
    ('necklace', 'Cable Chain', 3.85, 3, 'SKU-NECKLACE-3.85G-750'),
    ('necklace', 'Figaro Chain', 4.62, 3, 'SKU-NECKLACE-4.62G-750'),
    ('pendant', 'Teardrop Pendant', 1.48, 3, 'SKU-PENDANT-1.48G-750'),
    ('pendant', 'Star Pendant', 1.93, 3, 'SKU-PENDANT-1.93G-750'),
    ('bracelet', 'Paperclip Bracelet', 4.21, 3, 'SKU-BRACELET-4.21G-750'),
    ('ring', 'Infinity Ring', 2.15, 3, 'SKU-RING-2.15G-750'),
    ('ring', 'Twist Band Ring', 2.86, 3, 'SKU-RING-2.86G-750'),
    ('earrings', 'Heart Stud Earrings', 1.22, 3, 'SKU-EARRINGS-1.22G-750'),
    ('earrings', 'Small Hoop Earrings', 1.64, 3, 'SKU-EARRINGS-1.64G-750'),
    ('necklace', 'Snake Chain', 3.24, 4, 'SKU-NECKLACE-3.24G-583'),
    ('pendant', 'Moon Pendant', 0.96, 4, 'SKU-PENDANT-0.96G-583'),
    ('bracelet', 'Rope Bracelet', 2.73, 4, 'SKU-BRACELET-2.73G-583'),
    ('ring', 'Stackable Ring', 1.35, 4, 'SKU-RING-1.35G-583'),
    ('ring', 'Dome Ring', 2.08, 4, 'SKU-RING-2.08G-583'),
    ('earrings', 'Mini Stud Earrings', 0.62, 4, 'SKU-EARRINGS-0.62G-583'),
    ('earrings', 'Huggie Hoop Earrings', 1.15, 4, 'SKU-EARRINGS-1.15G-583'),
    ('anklet', 'Satellite Anklet', 2.31, 4, 'SKU-ANKLET-2.31G-583');
