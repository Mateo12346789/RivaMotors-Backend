-- Sample stock: the 12 cars and 7 extras from the frontend team's live site.
-- Run once, after 004. Cars belong to salesman@salesman.com.
USE car_dealership;
SET NAMES utf8mb4;
SET time_zone = '+00:00';

SET @salesman = (SELECT id FROM Users WHERE email = 'salesman@salesman.com');

INSERT INTO Additions (id, name, description, price) VALUES
(1, 'Winter tyres on alloy wheels', 'A full set fitted and stored for you between seasons.', 890),
(2, 'Extended warranty, 24 months', 'Covers engine, gearbox and electrics on top of the standard warranty.', 1190),
(3, 'Removable tow bar', 'Fitted with wiring and registered in the car papers.', 690),
(4, 'Ceramic paint protection', 'Keeps the paint glossy and easier to wash for up to three years.', 450),
(5, 'All-weather floor mats', 'Rubber mats cut for this model, front and rear.', 95),
(6, 'Registration and first tank', 'We register the car in your name and hand it over with a full tank.', 290),
(7, 'Home wallbox, installed', '11 kW charger fitted at your home by a certified electrician.', 1290);

-- 2021 Toyota RAV4
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('toyota-rav4-hybrid-2021', 'Toyota', 'RAV4', 'Hybrid 2.5 AWD-i', 2021, 56300, 'automatic', 222, 1, 'suv', 'hybrid', 1, 33500, 'All-wheel drive hybrid that is just as happy on mountain roads as on the motorway. Recent service with new brake pads and fluids.', 'JTMW43FV40D081624', 'Dark Blue', '2.5 Hybrid', 'All-wheel drive', 2, '5.6 l/100 km', 'images/cars/toyota-rav4-hybrid-2021/cutout.webp', 'available', @salesman, '2026-10-09 15:45:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/toyota-rav4-hybrid-2021/1.jpg', 1), (@car, 'images/cars/toyota-rav4-hybrid-2021/2.jpg', 0);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'All-wheel drive'), (@car, 'JBL sound system'), (@car, 'Heated leather seats'), (@car, 'Power tailgate'), (@car, 'Blind spot monitor'), (@car, 'Parking camera'), (@car, 'Wireless charging');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);

-- 2022 Hyundai Tucson
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('hyundai-tucson-2022', 'Hyundai', 'Tucson', 'Premium 1.6 T-GDi', 2022, 40100, 'automatic', 150, 1, 'suv', 'petrol', 7, 31900, 'Spacious family SUV with the remainder of Hyundai''s five-year unlimited mileage warranty.', 'TMAJ381AGNJ209465', 'Pure White', '1.6 T-GDi', 'Front-wheel drive', 1, '6.9 l/100 km', 'images/cars/hyundai-tucson-2022/cutout.webp', 'available', @salesman, '2026-10-11 10:05:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/hyundai-tucson-2022/1.jpg', 1);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'Five-year warranty'), (@car, 'Parametric LED lights'), (@car, 'Digital instrument cluster'), (@car, 'Heated and ventilated seats'), (@car, 'Smart power tailgate'), (@car, 'Parking camera');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);

-- 2022 Škoda Fabia
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('skoda-fabia-2022', 'Škoda', 'Fabia', 'Style 1.0 TSI', 2022, 22800, 'manual', 95, 1, 'hatchback', 'petrol', 5, 15900, 'A light, easy city car with low running costs. Low mileage for its age and the original paint is in very good condition.', 'TMBEP6PJ1N4027713', 'Magic Black', '1.0 TSI', 'Front-wheel drive', 1, '5.0 l/100 km', 'images/cars/skoda-fabia-2022/cutout.webp', 'available', @salesman, '2026-10-11 10:05:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/skoda-fabia-2022/1.jpg', 1), (@car, 'images/cars/skoda-fabia-2022/2.jpg', 0);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'Parking sensors'), (@car, 'Cruise control'), (@car, 'Apple CarPlay and Android Auto'), (@car, 'LED headlights'), (@car, 'Climate control'), (@car, 'Rain sensor');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);

-- 2019 Mercedes-Benz C-Class
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('mercedes-benz-c220d-2019', 'Mercedes-Benz', 'C-Class', 'C 220 d AMG Line', 2019, 89000, 'automatic', 194, 1, 'saloon', 'diesel', 9, 27500, 'AMG Line styling with a quiet, economical diesel. Recently serviced, with new tyres all round.', 'WDD2050141F847215', 'Polar White', '2.0 diesel', 'Rear-wheel drive', 2, '4.8 l/100 km', 'images/cars/mercedes-benz-c220d-2019/cutout.webp', 'available', @salesman, '2026-10-12 17:30:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/mercedes-benz-c220d-2019/1.jpg', 1);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'AMG Line exterior'), (@car, 'Widescreen cockpit'), (@car, 'Ambient lighting'), (@car, 'Parking camera'), (@car, 'Heated front seats'), (@car, 'Cruise control'), (@car, 'LED headlights');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);

-- 2020 BMW 3 Series Touring
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('bmw-320d-touring-2020', 'BMW', '3 Series Touring', '320d M Sport', 2020, 72000, 'automatic', 190, 1, 'estate', 'diesel', 8, 29900, 'M Sport suspension, sport seats and the eight-speed automatic make this a quick, comfortable long-distance estate. Two keys and a full BMW history.', 'WBA8E5106LFH27139', 'Black Sapphire', '2.0 diesel', 'Rear-wheel drive', 2, '4.6 l/100 km', 'images/cars/bmw-320d-touring-2020/cutout.webp', 'available', @salesman, '2026-10-14 13:55:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/bmw-320d-touring-2020/1.jpg', 1);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'M Sport package'), (@car, 'Sport seats'), (@car, 'Live Cockpit Professional'), (@car, 'Parking assistant'), (@car, 'LED headlights'), (@car, 'Electric tailgate'), (@car, 'Heated front seats');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);

-- 2023 Toyota Yaris
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('toyota-yaris-hybrid-2023', 'Toyota', 'Yaris', 'Hybrid 1.5', 2023, 18200, 'automatic', 116, 1, 'hatchback', 'hybrid', 1, 19800, 'Drives on electric power for much of a city trip, which keeps fuel bills very low. Still under Toyota hybrid warranty.', 'VNKKBAD3X0A118276', 'Platinum White', '1.5 Hybrid', 'Front-wheel drive', 1, '3.8 l/100 km', 'images/cars/toyota-yaris-hybrid-2023/cutout.webp', 'available', @salesman, '2026-10-15 11:10:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/toyota-yaris-hybrid-2023/1.jpg', 1);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'Toyota Safety Sense'), (@car, 'Adaptive cruise control'), (@car, 'Parking camera'), (@car, 'Apple CarPlay and Android Auto'), (@car, 'Climate control'), (@car, 'Keyless entry');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);

-- 2022 Volkswagen Golf
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('volkswagen-golf-2022', 'Volkswagen', 'Golf', 'Style 1.5 TSI', 2022, 31500, 'manual', 130, 1, 'hatchback', 'petrol', 6, 23400, 'The Style trim adds ambient lighting, LED Plus headlights and a larger digital cockpit. Full Volkswagen service history.', 'WVWZZZCDZNW118305', 'Reflex Silver', '1.5 TSI', 'Front-wheel drive', 1, '5.3 l/100 km', 'images/cars/volkswagen-golf-2022/cutout.webp', 'available', @salesman, '2026-10-17 09:40:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/volkswagen-golf-2022/1.jpg', 1), (@car, 'images/cars/volkswagen-golf-2022/2.jpg', 0), (@car, 'images/cars/volkswagen-golf-2022/3.jpg', 0);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'Digital cockpit'), (@car, 'LED Plus headlights'), (@car, 'Lane assist'), (@car, 'Ambient lighting'), (@car, 'Heated front seats'), (@car, 'Wireless App-Connect'), (@car, 'Three-zone climate');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);

-- 2021 Škoda Octavia Combi
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('skoda-octavia-combi-2021', 'Škoda', 'Octavia Combi', 'Style 2.0 TDI', 2021, 48000, 'automatic', 150, 1, 'estate', 'diesel', 7, 24900, 'One owner from new and serviced at a Škoda dealer every year. The boot takes 640 litres with the seats up, so it suits families and anyone who carries a lot.', 'TMBJJ7NX5MY031842', 'Race Blue', '2.0 TDI', 'Front-wheel drive', 1, '4.7 l/100 km', 'images/cars/skoda-octavia-combi-2021/cutout.webp', 'available', @salesman, '2026-10-18 14:05:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/skoda-octavia-combi-2021/1.jpg', 1), (@car, 'images/cars/skoda-octavia-combi-2021/2.jpg', 0);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'Adaptive cruise control'), (@car, 'Heated front seats'), (@car, 'Parking camera'), (@car, 'Apple CarPlay and Android Auto'), (@car, 'LED headlights'), (@car, 'Dual-zone climate'), (@car, 'Keyless entry'), (@car, 'Electric tailgate');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);

-- 2022 Tesla Model 3
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('tesla-model-3-2022', 'Tesla', 'Model 3', 'Long Range AWD', 2022, 39800, 'automatic', 440, 1, 'saloon', 'electric', 1, 34900, 'Dual motor, all-wheel drive and 0 to 100 km/h in 4.4 seconds. Autopilot and the glass roof are included, and the battery is still under warranty.', '5YJ3E7EB4NF190358', 'Deep Blue Metallic', '78 kWh battery', 'All-wheel drive', 1, 'Up to 602 km range', 'images/cars/tesla-model-3-2022/cutout.webp', 'reserved', @salesman, '2026-10-19 16:22:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/tesla-model-3-2022/1.jpg', 1), (@car, 'images/cars/tesla-model-3-2022/2.jpg', 0);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'Autopilot'), (@car, 'Glass roof'), (@car, 'Heated seats front and rear'), (@car, 'Premium audio'), (@car, 'Phone as key'), (@car, 'Supercharger access');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 4), (@car, 5), (@car, 7);

-- 2021 Volkswagen ID.4
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('volkswagen-id4-2021', 'Volkswagen', 'ID.4', 'Pro Performance 77 kWh', 2021, 41200, 'automatic', 204, 1, 'suv', 'electric', 1, 29900, 'Battery health checked at 94% in our workshop. Charges from 10 to 80% in about 38 minutes on a fast charger, and comes with a home charging cable.', 'WVGZZZE2ZMP041177', 'Moonstone Grey', '77 kWh battery', 'Rear-wheel drive', 1, 'Up to 520 km range', 'images/cars/volkswagen-id4-2021/cutout.webp', 'available', @salesman, '2026-10-21 12:30:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/volkswagen-id4-2021/1.jpg', 1), (@car, 'images/cars/volkswagen-id4-2021/2.jpg', 0);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'Heat pump'), (@car, 'Fast charging up to 135 kW'), (@car, 'Adaptive cruise control'), (@car, 'Parking camera'), (@car, 'Heated front seats'), (@car, 'Keyless entry'), (@car, 'Electric tailgate');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 4), (@car, 5), (@car, 7);

-- 2026 Škoda Kodiaq
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('skoda-kodiaq-2026', 'Škoda', 'Kodiaq', 'Sportline 2.0 TDI 4x4', 2026, 12, 'automatic', 193, 0, 'suv', 'diesel', 7, 52900, 'Brand new second-generation Kodiaq with seven seats, all-wheel drive and a 2,000 kg towing limit. Registered in your name on delivery.', 'TMBLJ9NS2T8004417', 'Moon White', '2.0 TDI', 'All-wheel drive', 0, '6.1 l/100 km', 'images/cars/skoda-kodiaq-2026/cutout.webp', 'available', @salesman, '2026-10-30 09:20:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/skoda-kodiaq-2026/1.jpg', 1), (@car, 'images/cars/skoda-kodiaq-2026/2.jpg', 0);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'Seven seats'), (@car, 'Matrix LED headlights'), (@car, 'Head-up display'), (@car, 'Panoramic roof'), (@car, '360° camera'), (@car, 'Heated steering wheel'), (@car, 'Wireless charging'), (@car, 'Tow bar ready');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);

-- 2025 Renault Clio
INSERT INTO Cars (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category, engine_type, number_of_gears, price, description, vin, colour, engine, drivetrain, previous_owners, consumption, cutout_url, status, salesman_id, created_at) VALUES ('renault-clio-2025', 'Renault', 'Clio', 'Evolution TCe 90', 2025, 5, 'manual', 90, 0, 'hatchback', 'petrol', 6, 18900, 'New and ready to drive away. A compact hatchback with a six-speed manual gearbox and a full Renault factory warranty.', 'VF1RJA00X74521983', 'Flame Red', '1.0 TCe', 'Front-wheel drive', 0, '5.2 l/100 km', 'images/cars/renault-clio-2025/cutout.webp', 'available', @salesman, '2026-11-02 08:50:00');
SET @car = LAST_INSERT_ID();
INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (@car, 'images/cars/renault-clio-2025/1.jpg', 1);
INSERT INTO CarEquipment (car_id, name) VALUES (@car, 'Factory warranty'), (@car, 'Lane keeping assist'), (@car, 'Emergency braking'), (@car, 'Apple CarPlay and Android Auto'), (@car, 'Rear parking sensors'), (@car, 'LED headlights');
INSERT INTO CarAdditions (car_id, addition_id) VALUES (@car, 1), (@car, 2), (@car, 3), (@car, 4), (@car, 5), (@car, 6);
