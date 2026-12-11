-- ============================================================================
-- DEVELOPMENT/DEMO DATA ONLY
-- Do not import this file into a production database.
-- All names, phone numbers, addresses, emails and coordinates below are
-- fictitious test data. The shared demo password is for local development
-- testing only. Never use these credentials in production; remove or replace
-- every demo account and record before any real deployment.
-- ============================================================================
SET NAMES utf8mb4;
INSERT INTO divisions (id,name) VALUES (1,'Central Division'),(2,'Kawempe Division') ON DUPLICATE KEY UPDATE name=VALUES(name);
INSERT INTO zones (id,division_id,name,code) VALUES
 (1,1,'Zone 3','CEN-Z3'),(2,1,'Zone 4','CEN-Z4'),(3,2,'Zone 1','KAW-Z1')
ON DUPLICATE KEY UPDATE name=VALUES(name), code=VALUES(code);

INSERT INTO report_categories (id,code,name) VALUES
 (1,'missed_pickup','Missed pickup'),
 (2,'roadside_pile','Roadside pile'),
 (3,'overflowing_bin','Overflowing bin'),
 (4,'hazardous_ewaste','Hazardous e-waste')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Development only: all seeded accounts use the demo password Password123!
INSERT INTO users (id,role,full_name,mobile,email,password_hash,mobile_verified_at,status) VALUES
 (1,'resident','Demo Resident','+256700000001','resident@example.test','$2y$12$cg.WddNqf.BEqFakFTX8UeonRUqXXruW1G/7TyxlKNMFH/WTD.Y.m',NOW(),'active'),
 (2,'collector','Demo Collector','+256700000002','collector@example.test','$2y$12$cg.WddNqf.BEqFakFTX8UeonRUqXXruW1G/7TyxlKNMFH/WTD.Y.m',NOW(),'active'),
 (3,'depot_operator','Demo Depot Operator','+256700000003','depot.operator@example.test','$2y$12$cg.WddNqf.BEqFakFTX8UeonRUqXXruW1G/7TyxlKNMFH/WTD.Y.m',NOW(),'active'),
 (4,'admin','Demo Administrator','+256700000004','admin@example.test','$2y$12$cg.WddNqf.BEqFakFTX8UeonRUqXXruW1G/7TyxlKNMFH/WTD.Y.m',NOW(),'active'),
 (6,'authority','Demo Authority','+256700000005','authority@example.test','$2y$12$cg.WddNqf.BEqFakFTX8UeonRUqXXruW1G/7TyxlKNMFH/WTD.Y.m',NOW(),'active')
ON DUPLICATE KEY UPDATE full_name=VALUES(full_name);

INSERT INTO collector_crews (id,name,truck_number,driver_name,contact_phone,zone_id,rating_avg,rating_count,status) VALUES
 (1,'Demo Crew A','TEST-001','Demo Driver','+256700000002',1,4.7,12,'active')
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO collectors (id,user_id,crew_id,preferred_language) VALUES (1,2,1,'en')
ON DUPLICATE KEY UPDATE crew_id=VALUES(crew_id);

INSERT INTO residents (id,user_id,division_id,zone_id,household_type,household_size,preferred_language,resident_level,kilograms_recycled,pickups_count) VALUES
 (1,1,1,1,'Household',4,'en','Silver',18.50,7)
ON DUPLICATE KEY UPDATE zone_id=VALUES(zone_id);

INSERT INTO notification_preferences (resident_id,channel,language,evening_reminder,truck_en_route,missed_pickup_updates,rewards_statements)
VALUES (1,'sms','en',1,1,1,1)
ON DUPLICATE KEY UPDATE channel=VALUES(channel);

INSERT INTO pickup_schedules (id,zone_id,crew_id,pickup_date,time_window,waste_type,status,notes) VALUES
 (1,1,1,CURDATE(),'08:00 - 10:00','General waste','scheduled','Place bins outside by 7:30 AM'),
 (2,1,1,DATE_ADD(CURDATE(), INTERVAL 3 DAY),'09:00 - 11:00','Recyclables','scheduled','Separate plastics and paper'),
 (3,1,1,DATE_SUB(CURDATE(), INTERVAL 7 DAY),'08:00 - 10:00','General waste','completed','Completed')
ON DUPLICATE KEY UPDATE status=VALUES(status);

INSERT INTO collection_stops (id,schedule_id,resident_id,stop_order,address,landmark,status) VALUES
 (1,1,1,1,'1 Demo Street, Test Zone','Near demo blue gate','pending'),
 (2,1,NULL,2,'2 Demo Street, Test Zone','Opposite demo kiosk','pending')
ON DUPLICATE KEY UPDATE address=VALUES(address);

INSERT INTO depots (id,name,address,latitude,longitude,opening_hours,accepts_batteries,cash_payment_available,contact_phone,active) VALUES
 (1,'Demo E-Waste Depot 1','1 Demo Depot Road, Test Industrial Area',NULL,NULL,'Mon-Sat 08:00-17:00',1,0,'+256700000010',1),
 (2,'Demo Recycling Point 2','2 Demo Depot Road, Test Division',NULL,NULL,'Mon-Fri 09:00-16:00',0,1,'+256700000011',1)
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO depot_materials (depot_id,material_name,points_per_kg,payout_per_kg) VALUES
 (1,'Batteries',20,0),(1,'PCB/Electronic boards',35,0),(1,'Glass',8,0),
 (2,'Plastic',10,0),(2,'Paper',6,0)
ON DUPLICATE KEY UPDATE points_per_kg=VALUES(points_per_kg);

INSERT INTO depot_verifiers (depot_id,user_id)
SELECT d.id,u.id FROM depots d JOIN users u ON u.mobile IN ('+256700000002','+256700000003')
WHERE d.id=1
ON DUPLICATE KEY UPDATE user_id=VALUES(user_id);

INSERT INTO rewards (id,name,description,points_cost,fulfillment_method,active) VALUES
 (1,'Airtime Voucher (Demo)','Mobile airtime reward - demo fulfillment',200,'Voucher code','1'),
 (2,'Waste Bags Pack (Demo)','Household waste bags',120,'Depot pickup','1')
ON DUPLICATE KEY UPDATE points_cost=VALUES(points_cost);

INSERT INTO notifications (resident_id,title,body,type,related_type,related_id,is_read) VALUES
 (1,'Upcoming collection','Your general waste collection is scheduled for today 08:00-10:00.','schedule','pickup',1,0),
 (1,'Welcome to EcoKampala','Complete your profile and set notification preferences.','general',NULL,NULL,1);

INSERT INTO contacts (resident_id,type,name,phone,email,zone_id,is_public) VALUES
 (1,'collector','Demo Collector Contact','+256700000002',NULL,1,0),
 (1,'lc1','Demo LC1 Contact','+256700000020',NULL,1,0),
 (1,'division_officer','Demo Division Officer','+256700000021',NULL,1,0),
 (NULL,'support','Demo Support Contact','+256700000022','support@example.test',NULL,1),
 (NULL,'kcca','Demo KCCA Contact','+256700000000','kcca@example.test',NULL,1);
