INSERT INTO Cars (id, slug, brand, model, production_year, mileage, transmission, horsepower, is_used,
                  car_category, engine_type, number_of_gears, price, description, vin, status, salesman_id,
                  variant, colour, engine, drivetrain, previous_owners, consumption, equipment, cutout_url, created_at)
VALUES
(1001, 'volkswagen-golf-2022', 'Volkswagen', 'Golf', 2022, 31500, 'manual', 130, 1, 'hatchback', 'petrol', 6,
 23400, 'Full Volkswagen service history.', 'WVWZZZCDZNW118305', 'available', 2, 'Style 1.5 TSI', 'Reflex Silver',
 '1.5 TSI', 'Front-wheel drive', 1, '5.3 l/100 km', '["Digital cockpit","Lane assist"]',
 'images/cars/volkswagen-golf-2022/cutout.webp', '2026-10-17 09:40:00'),
(1002, 'toyota-yaris-hybrid-2023', 'Toyota', 'Yaris', 2023, 18200, 'automatic', 116, 1, 'hatchback', 'hybrid', 1,
 19800, 'Hybrid.', NULL, 'available', 2, NULL, NULL, NULL, NULL, 1, NULL, '[]', NULL, '2026-10-18 09:40:00'),
(1003, 'tesla-model-3-2024', 'Tesla', 'Model 3', 2024, 10000, 'automatic', 283, 1, 'saloon', 'electric', 1,
 35000, 'Electric.', NULL, 'reserved', 2, NULL, NULL, NULL, NULL, 1, NULL, '[]', NULL, '2026-10-19 09:40:00'),
(1004, 'bmw-320-2020', 'BMW', '320', 2020, 80000, 'automatic', 190, 1, 'saloon', 'diesel', 8,
 25000, 'Sold.', NULL, 'sold', 2, NULL, NULL, NULL, NULL, 2, NULL, '[]', NULL, '2026-10-20 09:40:00'),
(1005, 'skoda-kodiaq-2026', 'Škoda', 'Kodiaq', 2026, 0, 'automatic', 193, 0, 'suv', 'diesel', 7,
 45000, 'New SUV.', NULL, 'available', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, '2026-10-21 09:40:00'),
(1006, 'skoda-octavia-2021', 'Škoda', 'Octavia', 2021, 60000, 'manual', 150, 1, 'estate', 'diesel', 6,
 18000, 'Estate.', NULL, 'available', 2, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL, '2026-10-16 09:40:00');

INSERT INTO CarImages (car_id, image_url, is_primary) VALUES
(1001, 'images/cars/volkswagen-golf-2022/2.jpg', 0),
(1001, 'images/cars/volkswagen-golf-2022/1.jpg', 1),
(1002, 'public/uploads/yaris.jpg', 1);

INSERT INTO Additions (id, name, description, price, is_active) VALUES
(1, 'Winter tyres on alloy wheels', 'A full set fitted and stored for you between seasons.', 890, 1),
(5, 'All-weather floor mats', NULL, 95, 1),
(7, 'Home wallbox', 'Home charging.', 1200, 1),
(9, 'Retired extra', NULL, 10, 0);

INSERT INTO CarAdditions (car_id, addition_id) VALUES
(1001, 1), (1001, 5), (1001, 9), (1002, 1), (1003, 7);
