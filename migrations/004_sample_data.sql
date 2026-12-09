-- Sample stock so the website (Group 1) and the backoffice have something to show.
-- Safe to run more than once: rows that already exist are skipped.
-- Run AFTER script.sql (or after migrations 001-003).
-- Images are static URLs, which the project brief allows.
USE car_dealership;

-- ---------------------------------------------------------------
-- Cars (all owned by the sample salesman)
-- engine_type: petrol, diesel, hybrid, electric
-- car_category: suv, estate, hatchback, sedan (the API shows sedan as "saloon")
-- ---------------------------------------------------------------
INSERT IGNORE INTO Cars
    (slug, brand, model, variant, production_year, mileage, transmission, horsepower, is_used, car_category,
     engine_type, number_of_gears, price, description, colour, engine, drivetrain, previous_owners, consumption,
     equipment, status, salesman_id)
VALUES
('volkswagen-golf-2022', 'Volkswagen', 'Golf', '1.5 TSI Life', 2022, 28500, 'manual', 150, 1, 'hatchback',
 'petrol', 6, 24900.00, 'Well kept Golf with full service history. One owner, non-smoker, two keys.',
 'Moonstone Grey', '1.5 TSI', 'Front-wheel drive', 1, '5.6 l/100 km',
 '["Adaptive cruise control", "Apple CarPlay", "LED headlights", "Parking sensors"]', 'available',
 (SELECT id FROM Users WHERE email = 'salesman@salesman.com')),

('bmw-3-series-2021', 'BMW', '3 Series', '320d M Sport', 2021, 41000, 'automatic', 190, 1, 'sedan',
 'diesel', 8, 32500.00, 'Sporty and economical saloon. Serviced at BMW, new brakes in 2026.',
 'Alpine White', '2.0 diesel', 'Rear-wheel drive', 1, '4.7 l/100 km',
 '["M Sport package", "Heated seats", "Navigation Professional", "Reversing camera"]', 'available',
 (SELECT id FROM Users WHERE email = 'salesman@salesman.com')),

('toyota-rav4-2023', 'Toyota', 'RAV4', '2.5 Hybrid Style', 2023, 12000, 'automatic', 222, 1, 'suv',
 'hybrid', 1, 38900.00, 'Nearly new hybrid SUV with remaining factory warranty.',
 'Pearl White', '2.5 hybrid', 'All-wheel drive', 1, '5.0 l/100 km',
 '["Toyota Safety Sense", "Wireless charging", "Power tailgate", "360 camera"]', 'available',
 (SELECT id FROM Users WHERE email = 'salesman@salesman.com')),

('tesla-model-3-2024', 'Tesla', 'Model 3', 'Long Range', 2024, 0, 'automatic', 394, 0, 'sedan',
 'electric', 1, 42990.00, 'Brand new Model 3 Long Range, ready for immediate delivery.',
 'Midnight Silver', 'Dual motor', 'All-wheel drive', 0, '14.9 kWh/100 km',
 '["Autopilot", "Glass roof", "Premium audio", "Heated rear seats"]', 'available',
 (SELECT id FROM Users WHERE email = 'salesman@salesman.com')),

('skoda-octavia-combi-2020', 'Skoda', 'Octavia Combi', '2.0 TDI Style', 2020, 89000, 'manual', 150, 1, 'estate',
 'diesel', 6, 17800.00, 'Spacious family estate with a huge boot. Timing belt replaced.',
 'Race Blue', '2.0 TDI', 'Front-wheel drive', 2, '4.5 l/100 km',
 '["Climatronic", "Tow bar preparation", "Roof rails", "Cruise control"]', 'available',
 (SELECT id FROM Users WHERE email = 'salesman@salesman.com')),

('audi-q5-2022', 'Audi', 'Q5', '40 TDI quattro', 2022, 35000, 'automatic', 204, 1, 'suv',
 'diesel', 7, 44500.00, 'Premium SUV with quattro all-wheel drive and virtual cockpit.',
 'Navarra Blue', '2.0 TDI', 'All-wheel drive', 1, '6.1 l/100 km',
 '["Virtual cockpit", "Matrix LED", "Leather seats", "Electric tailgate"]', 'available',
 (SELECT id FROM Users WHERE email = 'salesman@salesman.com')),

('renault-clio-2023', 'Renault', 'Clio', 'TCe 90 Evolution', 2023, 10, 'manual', 90, 0, 'hatchback',
 'petrol', 5, 18490.00, 'New city car, low running costs, perfect first car.',
 'Flame Red', '1.0 TCe', 'Front-wheel drive', 0, '5.3 l/100 km',
 '["Touchscreen", "Lane keeping assist", "Automatic lights"]', 'available',
 (SELECT id FROM Users WHERE email = 'salesman@salesman.com')),

('mercedes-c-class-estate-2021', 'Mercedes-Benz', 'C-Class Estate', 'C 300 e', 2021, 52000, 'automatic', 313, 1, 'estate',
 'hybrid', 9, 39900.00, 'Plug-in hybrid estate: electric for the city, petrol for long trips.',
 'Obsidian Black', '2.0 plug-in hybrid', 'Rear-wheel drive', 1, '1.8 l/100 km',
 '["MBUX", "Burmester sound", "Ambient lighting", "Keyless go"]', 'available',
 (SELECT id FROM Users WHERE email = 'salesman@salesman.com'));

-- ---------------------------------------------------------------
-- Additions (the "car additions" step on the website)
-- ---------------------------------------------------------------
INSERT INTO Additions (name, description, price, is_active)
SELECT * FROM (
    SELECT 'GPS navigation' AS name, 'Built-in navigation with 3 years of map updates' AS description, 690.00 AS price, 1 AS is_active
    UNION ALL SELECT 'Premium radio', 'DAB+ radio with premium speakers', 450.00, 1
    UNION ALL SELECT 'Winter tyre set', 'Four winter tyres on alloy rims', 890.00, 1
    UNION ALL SELECT 'Tow bar', 'Detachable tow bar, fitted and registered', 750.00, 1
    UNION ALL SELECT 'Extended warranty', '3 extra years of warranty', 1200.00, 1
    UNION ALL SELECT 'Paint protection', 'Ceramic coating for the paint', 390.00, 1
    UNION ALL SELECT 'Rear parking camera', 'Camera with guide lines on the screen', 520.00, 1
) AS new_additions
WHERE NOT EXISTS (SELECT 1 FROM Additions WHERE Additions.name = new_additions.name);

-- Every sample car offers every addition except the tow bar, which only estates and SUVs offer
INSERT IGNORE INTO CarAdditions (car_id, addition_id)
SELECT Cars.id, Additions.id
FROM Cars
JOIN Additions
WHERE Cars.slug IN ('volkswagen-golf-2022', 'bmw-3-series-2021', 'toyota-rav4-2023', 'tesla-model-3-2024',
                    'skoda-octavia-combi-2020', 'audi-q5-2022', 'renault-clio-2023', 'mercedes-c-class-estate-2021')
  AND (Additions.name <> 'Tow bar' OR Cars.car_category IN ('estate', 'suv'));

-- ---------------------------------------------------------------
-- Images (static URLs). The first image of each car is the primary one.
-- ---------------------------------------------------------------
INSERT INTO CarImages (car_id, image_url, is_primary)
SELECT Cars.id, images.url, images.is_primary
FROM (
    SELECT 'volkswagen-golf-2022' AS slug, 'https://placehold.co/1200x800/1f3a5f/ffffff/png?text=Volkswagen+Golf+2022' AS url, 1 AS is_primary
    UNION ALL SELECT 'volkswagen-golf-2022', 'https://placehold.co/1200x800/2c5282/ffffff/png?text=Golf+interior', 0
    UNION ALL SELECT 'bmw-3-series-2021', 'https://placehold.co/1200x800/1f3a5f/ffffff/png?text=BMW+3+Series+2021', 1
    UNION ALL SELECT 'toyota-rav4-2023', 'https://placehold.co/1200x800/1f3a5f/ffffff/png?text=Toyota+RAV4+2023', 1
    UNION ALL SELECT 'tesla-model-3-2024', 'https://placehold.co/1200x800/1f3a5f/ffffff/png?text=Tesla+Model+3+2024', 1
    UNION ALL SELECT 'skoda-octavia-combi-2020', 'https://placehold.co/1200x800/1f3a5f/ffffff/png?text=Skoda+Octavia+Combi+2020', 1
    UNION ALL SELECT 'audi-q5-2022', 'https://placehold.co/1200x800/1f3a5f/ffffff/png?text=Audi+Q5+2022', 1
    UNION ALL SELECT 'renault-clio-2023', 'https://placehold.co/1200x800/1f3a5f/ffffff/png?text=Renault+Clio+2023', 1
    UNION ALL SELECT 'mercedes-c-class-estate-2021', 'https://placehold.co/1200x800/1f3a5f/ffffff/png?text=Mercedes+C-Class+Estate+2021', 1
) AS images
JOIN Cars ON Cars.slug = images.slug
WHERE NOT EXISTS (SELECT 1 FROM CarImages WHERE CarImages.car_id = Cars.id AND CarImages.image_url = images.url);
