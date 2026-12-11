-- ============================================================
-- Adds sample beds and equipment to your existing hospital.
-- Touches only the Bed and Equipment tables - nothing else.
-- ============================================================

USE er_bed_tracker;

SET @hospital_id = (SELECT id FROM Hospital WHERE hospital_name LIKE '%Fabella%' LIMIT 1);

-- Beds: a mix of types and statuses
INSERT INTO Bed (hospital_id, bed_type, status, last_updated_at) VALUES
(@hospital_id, 'er',        'available', NOW()),
(@hospital_id, 'er',        'occupied',  NOW()),
(@hospital_id, 'icu',       'available', NOW()),
(@hospital_id, 'general',   'cleaning',  NOW()),
(@hospital_id, 'general',   'available', NOW()),
(@hospital_id, 'pediatric', 'available', NOW());

-- Equipment: a mix of types and statuses
INSERT INTO Equipment (hospital_id, equipment_name, equipment_type, location, status, last_updated_at) VALUES
(@hospital_id, 'CT Scanner 1', 'CT scan',    'Radiology', 'available',         NOW()),
(@hospital_id, 'X-Ray Unit 1', 'X-ray',      'Radiology', 'in_use',            NOW()),
(@hospital_id, 'Ventilator 1', 'ventilator', 'ER Bay 2',  'available',         NOW()),
(@hospital_id, 'Ventilator 2', 'ventilator', 'Storage',   'under_maintenance', NOW());

-- Confirm what was added
SELECT * FROM Bed WHERE hospital_id = @hospital_id;
SELECT * FROM Equipment WHERE hospital_id = @hospital_id;