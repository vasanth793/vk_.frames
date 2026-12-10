-- =====================================================================
-- Demo data for VK.Frames platform. Install schema.sql FIRST.
-- Never run against a production database: it adds demo records.
-- Demo logins (change immediately after first login):
--   owner@vkframes.test / Owner@123   (Business Owner)
--   admin@vkframes.test / Admin@123   (Super Admin)
--   editor@vkframes.test / Editor@123 (Video Editor)
--   finance@vkframes.test / Finance@123 (Finance Manager)
--   client@airestudio.test / Client@123 (Client portal)
-- =====================================================================

SET NAMES utf8mb4;

INSERT INTO roles (id, slug, name, description) VALUES
 (1,'super_admin','Super Admin','Full platform access including settings and users'),
 (2,'business_owner','Business Owner','Full business access'),
 (3,'admin','Admin','Operational administration'),
 (4,'project_manager','Project Manager','Projects, videos, tasks, schedules'),
 (5,'video_editor','Video Editor','Assigned videos and tasks'),
 (6,'graphic_designer','Graphic Designer','Assigned tasks and assets'),
 (7,'finance_manager','Finance Manager','Invoices, payments, expenses, reports'),
 (8,'client','Client','Client portal access only');

INSERT INTO permissions (slug, label) VALUES
 ('dashboard.view','View dashboard'),
 ('leads.manage','Manage leads'),
 ('clients.manage','Manage clients'),
 ('projects.manage','Manage projects'),
 ('production.manage','Manage video production'),
 ('editing.manage','Manage editing workspace'),
 ('team.manage','Manage team'),
 ('tasks.manage','Manage tasks'),
 ('schedule.manage','Manage schedule'),
 ('deliveries.manage','Manage deliveries'),
 ('approvals.manage','Manage approvals'),
 ('quotations.manage','Manage quotations'),
 ('invoices.manage','Manage invoices'),
 ('payments.manage','Manage payments'),
 ('expenses.manage','Manage expenses'),
 ('reports.view','View reports'),
 ('reminders.manage','Manage reminders'),
 ('notifications.manage','Manage notifications'),
 ('files.manage','Manage files'),
 ('settings.manage','Manage settings'),
 ('backup.manage','Manage backups'),
 ('portal.access','Client portal access');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r, permissions p
WHERE r.slug IN ('super_admin','business_owner');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r, permissions p
WHERE r.slug = 'admin' AND p.slug IN ('dashboard.view','leads.manage','clients.manage','projects.manage','production.manage','editing.manage','team.manage','tasks.manage','schedule.manage','deliveries.manage','approvals.manage','quotations.manage','invoices.manage','payments.manage','expenses.manage','reports.view','reminders.manage','notifications.manage','files.manage');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r, permissions p
WHERE r.slug = 'project_manager' AND p.slug IN ('dashboard.view','clients.manage','projects.manage','production.manage','editing.manage','tasks.manage','schedule.manage','deliveries.manage','approvals.manage','quotations.manage','reminders.manage','notifications.manage','files.manage','reports.view');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r, permissions p
WHERE r.slug IN ('video_editor','graphic_designer') AND p.slug IN ('dashboard.view','editing.manage','tasks.manage','production.manage','notifications.manage','files.manage','reminders.manage');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r, permissions p
WHERE r.slug = 'finance_manager' AND p.slug IN ('dashboard.view','clients.manage','invoices.manage','payments.manage','expenses.manage','quotations.manage','reports.view','reminders.manage','notifications.manage');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r, permissions p
WHERE r.slug = 'client' AND p.slug IN ('portal.access');

-- ------------------------------------------------------------- users
INSERT INTO users (id, role_id, name, email, phone, password_hash, theme) VALUES
 (1,1,'Super Admin','admin@vkframes.test','+919000000001','$2y$10$ogPlASidKxItqUHJnr0JDux4yyqViWP/S7Bi5vgEciEl99zQ24Fra','dark'),
 (2,2,'Vasanth Kumar','owner@vkframes.test','+919000000002','$2y$10$EMt7CA7wtqdrzDh6qcbtmeCkqZcTmZsLfxEPi1EifBD9j1WvTmXYe','dark'),
 (3,7,'Priya Finance','finance@vkframes.test','+919000000003','$2y$10$9aHjFGS9F4d5wJNBjo5breIRrZFMn.A0eOFdXcCRbto2NP.3GXfr2','dark'),
 (4,5,'Arjun Editor','editor@vkframes.test','+919000000004','$2y$10$EJXf2tlGgJsnLbxfQel1w.lZRLInIZ0Hv00TC0NlTzwL/uDK7qVTG','dark');

-- ------------------------------------------------------------- team
INSERT INTO team_members (id, name, email, phone, role, skills, joining_date, employment_type, payment_type, salary_amount, per_video_rate) VALUES
 (1,'Arjun Mehta','arjun@vkframes.test','+919810000001','Video Editor','Premiere Pro, DaVinci Resolve, Color Grading','2024-02-01','full_time','fixed',45000.00,NULL),
 (2,'Divya Nair','divya@vkframes.test','+919810000002','Graphic Designer','Photoshop, Illustrator, Thumbnails','2024-05-10','part_time','per_video',NULL,800.00),
 (3,'Karthik Raja','karthik@vkframes.test','+919810000003','Cinematographer','Sony FX3, Lighting, Gimbal Work','2023-11-20','freelancer','per_video',NULL,6000.00),
 (4,'Meera Iyer','meera@vkframes.test','+919810000004','Video Editor','After Effects, Motion Graphics','2024-08-15','freelancer','per_video',NULL,2500.00),
 (5,'Sanjay Gupta','sanjay@vkframes.test','+919810000005','Project Manager','Client Coordination, Planning','2024-01-05','full_time','fixed',55000.00,NULL);

UPDATE users SET team_member_id = 1 WHERE id = 4;

-- ---------------------------------------------------------- clients
INSERT INTO clients (id, name, brand_name, email, phone, whatsapp, address, city, business_category, website, instagram, gstin, notes, created_by) VALUES
 (1,'Ananya Sharma','Aire Studio','hello@airestudio.in','+919811110001','+919811110001','12 MG Road, Indiranagar','Bengaluru','Fashion & Lifestyle','https://airestudio.in','@aire.studio','29ABCDE1234F1Z5','Prefers reels batch of 4 per month.',2),
 (2,'Rohan Verma','FitFuel Nutrition','rohan@fitfuel.co','+919811110002','+919811110002','5 HSR Layout Sector 2','Bengaluru','Health & Supplements','https://fitfuel.co','@fitfuel.in','29PQRSX5678L1Z2','Product shoots on Thursdays only.',2),
 (3,'Lakshmi Travels','Lakshmi Holidays','booking@lakshmiholidays.com','+919811110003','+919811110003','78 Beach Road','Pondicherry','Travel & Tourism','https://lakshmiholidays.com','@lakshmiholidays',NULL,'Wedding films plus monthly travel vlogs.',2),
 (4,'Nisha Patel','Bloom Cafe','nisha@bloomcafe.in','+919811110004','+919811110004','3 Koramangala 5th Block','Bengaluru','Food & Beverage','https://bloomcafe.in','@bloomcafe.blr',NULL,'Short-form content, fast turnaround needed.',2),
 (5,'Vikram Singh','TechnoEdge Solutions','vikram@technoedge.io','+919811110005','+919811110005','9 Whitefield Main Road','Bengaluru','B2B Technology','https://technoedge.io','@technoedge',NULL,'Corporate films, formal approval chain.',2);

-- Client portal user linked to client 1
INSERT INTO users (id, role_id, client_id, name, email, phone, password_hash) VALUES
 (5,8,1,'Ananya Sharma','client@airestudio.test','+919811110001','$2y$10$9rY4yP4DgbDBV3U.sEz5WePSDL325oa4OLm5dPPKOMHK2GGWrWO7y');

-- ------------------------------------------------------------ leads
INSERT INTO leads (contact_name, business_name, phone, whatsapp, email, service_required, estimated_budget, lead_source, notes, status, follow_up_date, owner_id) VALUES
 ('Deepak Menon','Menon Motors','+919822220001','+919822220001','deepak@menonmotors.in','Product Commercial',60000.00,'Instagram','Wants 3 car showroom reels.','contacted',DATE_ADD(CURDATE(), INTERVAL 3 DAY),2),
 ('Sneha Reddy','Glow Skincare','+919822220002','+919822220002','sneha@glowskin.in','Instagram Reels',25000.00,'Referral','Monthly retainer possibility.','interested',DATE_ADD(CURDATE(), INTERVAL 2 DAY),2),
 ('Imran Khan','Urban Threads','+919822220003','+919822220003','imran@urbanthreads.com','YouTube Long Video',40000.00,'Website','Lookbook video for winter line.','quotation_sent',DATE_ADD(CURDATE(), INTERVAL 5 DAY),2),
 ('Ritu Agarwal','Ritu Events','+919822220004','+919822220004','ritu@rituevents.in','Event Highlights',30000.00,'Walk-in','Corporate annual day coverage.','new',DATE_ADD(CURDATE(), INTERVAL 7 DAY),5),
 ('Farhan Ali','FitZone Gym','+919822220005','+919822220005','farhan@fitzone.fit','Social Media Campaign',50000.00,'Instagram','Asked for sample gym reel.','negotiation',DATE_ADD(CURDATE(), INTERVAL 1 DAY),2);

-- --------------------------------------------------------- projects
INSERT INTO projects (id, project_code, name, client_id, description, category, start_date, deadline, budget, priority, status, manager_id, created_by) VALUES
 (1,'VKF-001','Aire Studio — August Reels Pack',1,'4 Instagram reels for autumn collection.','Instagram Reels',DATE_SUB(CURDATE(), INTERVAL 25 DAY),DATE_ADD(CURDATE(), INTERVAL 5 DAY),32000.00,'high','editing',5,2),
 (2,'VKF-002','FitFuel Protein Launch Ad',2,'30s product commercial for launch campaign.','Product Commercial',DATE_SUB(CURDATE(), INTERVAL 20 DAY),DATE_ADD(CURDATE(), INTERVAL 10 DAY),85000.00,'urgent','production',5,2),
 (3,'VKF-003','Lakshmi Holidays — Kerala Wedding Film',3,'Cinematic destination wedding film.','Wedding Films',DATE_SUB(CURDATE(), INTERVAL 40 DAY),DATE_ADD(CURDATE(), INTERVAL 15 DAY),120000.00,'high','review',5,2),
 (4,'VKF-004','Bloom Cafe Weekly Shorts — Batch 6',4,'6 YouTube shorts from cafe shoot footage.','YouTube Shorts',DATE_SUB(CURDATE(), INTERVAL 12 DAY),DATE_ADD(CURDATE(), INTERVAL 4 DAY),18000.00,'medium','editing',5,2),
 (5,'VKF-005','TechnoEdge Corporate Film',5,'5-minute corporate profile film.','Corporate Films',DATE_SUB(CURDATE(), INTERVAL 50 DAY),DATE_ADD(CURDATE(), INTERVAL 20 DAY),150000.00,'medium','review',5,2),
 (6,'VKF-006','Aire Studio — Festive Campaign',1,'Diwali campaign: 3 reels + 1 long video.','Social Media Campaigns',DATE_SUB(CURDATE(), INTERVAL 8 DAY),DATE_ADD(CURDATE(), INTERVAL 25 DAY),60000.00,'high','scheduled',5,2),
 (7,'VKF-007','FitFuel Athlete Series — Episode 1',2,'YouTube long video, athlete documentary.','YouTube Long Videos',DATE_SUB(CURDATE(), INTERVAL 5 DAY),DATE_ADD(CURDATE(), INTERVAL 30 DAY),75000.00,'medium','planning',5,2),
 (8,'VKF-008','Lakshmi Holidays — Pondicherry Vlog',3,'Monthly travel vlog, September.','Cinematic Videos',DATE_SUB(CURDATE(), INTERVAL 15 DAY),DATE_ADD(CURDATE(), INTERVAL 2 DAY),22000.00,'medium','delivered',5,2),
 (9,'VKF-009','Bloom Cafe Menu Photography + Reel',4,'Menu shoot with 1 launch reel.','Instagram Reels',DATE_SUB(CURDATE(), INTERVAL 35 DAY),DATE_SUB(CURDATE(), INTERVAL 8 DAY),15000.00,'low','completed',5,2),
 (10,'VKF-010','TechnoEdge Product Explainer',5,'2D animated explainer, 90 seconds.','Advertisement Campaigns',DATE_SUB(CURDATE(), INTERVAL 3 DAY),DATE_ADD(CURDATE(), INTERVAL 18 DAY),48000.00,'medium','new',5,2);

INSERT INTO project_services (project_id, service_name, quantity, rate) VALUES
 (1,'Instagram Reels',4,8000.00),
 (2,'Product Commercial',1,85000.00),
 (3,'Wedding Film',1,120000.00),
 (4,'YouTube Shorts',6,3000.00),
 (5,'Corporate Film',1,150000.00),
 (6,'Instagram Reels',3,12000.00),
 (6,'YouTube Long Videos',1,24000.00),
 (8,'Cinematic Vlog',1,22000.00),
 (9,'Instagram Reels',1,9000.00),
 (9,'Product Shoot',1,6000.00),
 (10,'Animated Explainer',1,48000.00);

INSERT INTO project_team (project_id, team_member_id, role_on_project) VALUES
 (1,1,'Lead Editor'),(1,2,'Designer'),(2,3,'Cinematographer'),(2,1,'Editor'),
 (3,3,'Cinematographer'),(3,4,'Editor'),(4,1,'Editor'),(4,4,'Motion Graphics'),
 (5,4,'Editor'),(5,1,'Colorist'),(6,1,'Editor'),(7,3,'Cinematographer'),
 (8,4,'Editor'),(9,2,'Designer'),(10,4,'Editor');

-- ----------------------------------------------------------- videos
INSERT INTO videos (project_id, client_id, title, video_type, duration_seconds, aspect_ratio, resolution, platform, editor_id, priority, deadline, stage, editing_status, estimated_hours, actual_hours, instructions, preview_link) VALUES
 (1,1,'Autumn Lookbook Reel 1','Instagram Reels',35,'9:16','1080x1920','Instagram',1,'high',DATE_ADD(CURDATE(), INTERVAL 2 DAY),'editing','in_progress',6.0,4.5,'Fast cuts, trending audio beat sync.','https://vkframes.test/preview/aire-r1'),
 (1,1,'Autumn Lookbook Reel 2','Instagram Reels',30,'9:16','1080x1920','Instagram',1,'high',DATE_ADD(CURDATE(), INTERVAL 3 DAY),'editing','in_progress',6.0,3.0,NULL,NULL),
 (1,1,'Autumn Lookbook Reel 3','Instagram Reels',28,'9:16','1080x1920','Instagram',4,'medium',DATE_ADD(CURDATE(), INTERVAL 4 DAY),'internal_review','internal_review',5.0,5.5,NULL,NULL),
 (1,1,'Behind The Scenes Reel','Instagram Reels',40,'9:16','1080x1920','Instagram',4,'low',DATE_ADD(CURDATE(), INTERVAL 5 DAY),'footage_received','assigned',4.0,0.0,'Use BTS clips from Oct 2 shoot.',NULL),
 (2,2,'Protein Launch — 30s Hero Ad','Product Commercial',30,'16:9','3840x2160','YouTube',1,'urgent',DATE_ADD(CURDATE(), INTERVAL 8 DAY),'shooting','not_started',14.0,0.0,'Studio lighting, macro product shots.',NULL),
 (2,2,'Protein Launch — 15s Cut','Product Commercial',15,'9:16','1080x1920','Instagram',NULL,'high',DATE_ADD(CURDATE(), INTERVAL 9 DAY),'shoot_planning','not_started',5.0,0.0,NULL,NULL),
 (2,2,'Athlete Testimonial Clip','Product Commercial',45,'16:9','1920x1080','YouTube',NULL,'medium',DATE_ADD(CURDATE(), INTERVAL 10 DAY),'script','not_started',6.0,0.0,NULL,NULL),
 (3,3,'Kerala Wedding — Teaser','Wedding Films',60,'16:9','3840x2160','YouTube',4,'high',DATE_ADD(CURDATE(), INTERVAL 6 DAY),'client_review','client_review',10.0,9.0,'Warm cinematic grade, slow motion highlights.','https://vkframes.test/preview/wed-teaser'),
 (3,3,'Kerala Wedding — Full Film','Wedding Films',480,'16:9','3840x2160','YouTube',4,'high',DATE_ADD(CURDATE(), INTERVAL 15 DAY),'editing','in_progress',40.0,22.0,'Full film with vows audio sync.',NULL),
 (3,3,'Sangeet Highlights','Event Highlights',180,'16:9','1920x1080','YouTube',1,'medium',DATE_ADD(CURDATE(), INTERVAL 12 DAY),'editing','in_progress',12.0,7.0,NULL,NULL),
 (4,4,'Cold Brew Process Short','YouTube Shorts',55,'9:16','1080x1920','YouTube',1,'high',DATE_ADD(CURDATE(), INTERVAL 1 DAY),'revision','revision_required',4.0,3.0,'Client wants warmer color tone.',NULL),
 (4,4,'Barista Signature Short','YouTube Shorts',50,'9:16','1080x1920','YouTube',1,'medium',DATE_ADD(CURDATE(), INTERVAL 2 DAY),'editing','in_progress',4.0,2.0,NULL,NULL),
 (4,4,'Dessert Reveal Short','YouTube Shorts',45,'9:16','1080x1920','YouTube',4,'medium',DATE_ADD(CURDATE(), INTERVAL 3 DAY),'editing','assigned',4.0,0.0,NULL,NULL),
 (4,4,'Latte Art Short','YouTube Shorts',40,'9:16','1080x1920','YouTube',4,'low',DATE_ADD(CURDATE(), INTERVAL 3 DAY),'brief_received','not_started',3.0,0.0,NULL,NULL),
 (4,4,'Weekend Crowd Short','YouTube Shorts',35,'9:16','1080x1920','YouTube',NULL,'low',DATE_ADD(CURDATE(), INTERVAL 4 DAY),'brief_received','not_started',3.0,0.0,NULL,NULL),
 (4,4,'New Menu Teaser Short','YouTube Shorts',60,'9:16','1080x1920','YouTube',NULL,'medium',DATE_ADD(CURDATE(), INTERVAL 4 DAY),'footage_received','assigned',5.0,0.0,NULL,NULL),
 (5,5,'TechnoEdge Corporate Film','Corporate Films',300,'16:9','3840x2160','YouTube',4,'high',DATE_ADD(CURDATE(), INTERVAL 18 DAY),'client_review','client_review',35.0,33.0,'Formal tone, CEO interview central.','https://vkframes.test/preview/techno-corp'),
 (5,5,'TechnoEdge Teaser Cut','Corporate Films',45,'16:9','1920x1080','LinkedIn',1,'medium',DATE_ADD(CURDATE(), INTERVAL 20 DAY),'export','completed',6.0,6.5,NULL,NULL),
 (6,1,'Diwali Collection Reel 1','Instagram Reels',30,'9:16','1080x1920','Instagram',NULL,'high',DATE_ADD(CURDATE(), INTERVAL 12 DAY),'shoot_planning','not_started',6.0,0.0,NULL,NULL),
 (6,1,'Diwali Collection Reel 2','Instagram Reels',30,'9:16','1080x1920','Instagram',NULL,'high',DATE_ADD(CURDATE(), INTERVAL 14 DAY),'script','not_started',6.0,0.0,NULL,NULL),
 (6,1,'Diwali Campaign Film','YouTube Long Videos',120,'16:9','3840x2160','YouTube',NULL,'high',DATE_ADD(CURDATE(), INTERVAL 25 DAY),'script','not_started',18.0,0.0,NULL,NULL),
 (7,2,'Athlete Series Ep 1','YouTube Long Videos',600,'16:9','3840x2160','YouTube',NULL,'medium',DATE_ADD(CURDATE(), INTERVAL 30 DAY),'brief_received','not_started',30.0,0.0,NULL,NULL),
 (8,3,'Pondicherry September Vlog','Cinematic Videos',420,'16:9','3840x2160','YouTube',4,'medium',DATE_SUB(CURDATE(), INTERVAL 2 DAY),'delivered','completed',24.0,26.0,'Beach sunrise opening sequence.','https://vkframes.test/preview/pondy-vlog'),
 (9,4,'Bloom Menu Launch Reel','Instagram Reels',30,'9:16','1080x1920','Instagram',2,'low',DATE_SUB(CURDATE(), INTERVAL 8 DAY),'delivered','completed',5.0,5.0,NULL,NULL),
 (10,5,'TechnoEdge Explainer','Advertisement Campaigns',90,'16:9','1920x1080','YouTube',NULL,'medium',DATE_ADD(CURDATE(), INTERVAL 18 DAY),'script','not_started',20.0,0.0,NULL,NULL);

INSERT INTO editing_logs (video_id, editor_id, hours, note, log_date) VALUES
 (1,1,2.5,'First cut assembly',DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
 (1,1,2.0,'Beat sync pass',DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
 (9,4,8.0,'Full film rough cut',DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
 (17,4,9.0,'Client review cut',DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
 (23,4,10.0,'Vlog final export',DATE_SUB(CURDATE(), INTERVAL 3 DAY));

-- ------------------------------------------------------------- tasks
INSERT INTO tasks (title, description, project_id, video_id, assignee_id, created_by, due_date, priority, status, position) VALUES
 ('Color grade autumn reels 1-2','Warm autumn grade, match reference board.',1,1,1,2,DATE_ADD(CURDATE(), INTERVAL 2 DAY),'high','in_progress',1),
 ('Export reel 3 for internal review',NULL,1,3,4,2,DATE_ADD(CURDATE(), INTERVAL 1 DAY),'medium','review',2),
 ('Book studio for protein shoot','Confirm Thursday slot with FitFuel.',2,NULL,5,2,DATE_ADD(CURDATE(), INTERVAL 2 DAY),'urgent','todo',3),
 ('Prepare shot list for launch ad','Macro + athlete shots, 30s storyboard.',2,5,3,2,DATE_ADD(CURDATE(), INTERVAL 3 DAY),'high','in_progress',4),
 ('Wedding film vows audio sync','Sync dual audio from recorders.',3,9,4,2,DATE_ADD(CURDATE(), INTERVAL 5 DAY),'high','in_progress',5),
 ('Fix color tone on cold brew short','Client asked for warmer tone.',4,11,1,2,DATE_ADD(CURDATE(), INTERVAL 1 DAY),'urgent','in_progress',6),
 ('Design Diwali campaign moodboard',NULL,6,NULL,2,2,DATE_ADD(CURDATE(), INTERVAL 4 DAY),'medium','todo',7),
 ('Send TechnoEdge teaser for approval','Upload to portal and notify.',5,18,4,2,DATE_ADD(CURDATE(), INTERVAL 2 DAY),'medium','done',8),
 ('Archive September vlog project files',NULL,8,23,4,2,DATE_ADD(CURDATE(), INTERVAL 1 DAY),'low','done',9),
 ('Draft October content calendar','Plan next month across clients.',NULL,NULL,5,2,DATE_ADD(CURDATE(), INTERVAL 6 DAY),'medium','todo',10);

INSERT INTO task_checklists (task_id, item, is_done) VALUES
 (1,'Apply base LUT',1),(1,'Shot-match all clips',0),(1,'Final grain pass',0),
 (4,'Storyboard approval',1),(4,'Gear checklist',1),(4,'Location recce',0);

INSERT INTO task_comments (task_id, user_id, comment) VALUES
 (1,2,'Client shared a reference reel — check WhatsApp.'),
 (6,1,'Warm LUT applied, awaiting second pass.');

-- --------------------------------------------------------- schedules
INSERT INTO schedules (title, category, start_at, end_at, location, project_id, client_id, notes, created_by) VALUES
 ('FitFuel protein studio shoot','video_shoot',CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY),' 09:00:00'),CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY),' 17:00:00'),'Studio B, HSR Layout',2,2,'Macro lens kit booked.',2),
 ('Aire Studio campaign kickoff call','client_meeting',CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 11:00:00'),CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 11:45:00'),'Google Meet',6,1,'Diwali campaign brief.',2),
 ('Kerala wedding film review','review_meeting',CONCAT(DATE_ADD(CURDATE(), INTERVAL 3 DAY),' 16:00:00'),CONCAT(DATE_ADD(CURDATE(), INTERVAL 3 DAY),' 17:00:00'),'Office',3,3,NULL,5),
 ('Reels batch 6 deadline','editing_deadline',CONCAT(DATE_ADD(CURDATE(), INTERVAL 4 DAY),' 18:00:00'),NULL,NULL,4,4,NULL,5),
 ('Bloom Cafe payment follow-up','payment_followup',CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY),' 10:00:00'),NULL,NULL,9,4,'Invoice INV-0004 reminder.',3),
 ('Pondicherry vlog final delivery','final_delivery',CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 12:00:00'),NULL,NULL,8,3,NULL,5),
 ('Team weekly sync','team_meeting',CONCAT(DATE_ADD(CURDATE(), INTERVAL 5 DAY),' 10:00:00'),CONCAT(DATE_ADD(CURDATE(), INTERVAL 5 DAY),' 10:30:00'),'Office',NULL,NULL,NULL,2),
 ('TechnoEdge corporate review','review_meeting',CONCAT(DATE_ADD(CURDATE(), INTERVAL 4 DAY),' 15:00:00'),CONCAT(DATE_ADD(CURDATE(), INTERVAL 4 DAY),' 16:00:00'),'Client office',5,5,NULL,5),
 ('Diwali campaign shoot','video_shoot',CONCAT(DATE_ADD(CURDATE(), INTERVAL 9 DAY),' 08:00:00'),CONCAT(DATE_ADD(CURDATE(), INTERVAL 9 DAY),' 18:00:00'),'Aire Studio, Indiranagar',6,1,NULL,2),
 ('Aire invoices due','payment_followup',CONCAT(DATE_ADD(CURDATE(), INTERVAL 6 DAY),' 09:00:00'),NULL,NULL,1,1,'INV-0001 balance.',3);

-- ------------------------------------------------------- quotations
INSERT INTO quotations (id, quotation_no, client_id, project_id, issue_date, valid_until, discount, discount_type, tax_percent, subtotal, tax_amount, total, status, terms, created_by) VALUES
 (1,'QT-0001',2,NULL,DATE_SUB(CURDATE(), INTERVAL 30 DAY),DATE_ADD(CURDATE(), INTERVAL 5 DAY),5000.00,'flat',18.00,85000.00,14400.00,94400.00,'approved','50% advance on approval. 2 revisions included.',2),
 (2,'QT-0002',1,NULL,DATE_SUB(CURDATE(), INTERVAL 15 DAY),DATE_ADD(CURDATE(), INTERVAL 15 DAY),0.00,'flat',18.00,60000.00,10800.00,70800.00,'approved','50% advance. Delivery in 3 weeks.',2),
 (3,'QT-0003',5,NULL,DATE_SUB(CURDATE(), INTERVAL 10 DAY),DATE_ADD(CURDATE(), INTERVAL 20 DAY),10.00,'percent',18.00,48000.00,7992.00,52392.00,'sent','Payment via bank transfer.',2),
 (4,'QT-0004',4,NULL,DATE_SUB(CURDATE(), INTERVAL 20 DAY),DATE_SUB(CURDATE(), INTERVAL 5 DAY),0.00,'flat',18.00,15000.00,2700.00,17700.00,'expired','Quote expired, client went silent.',2),
 (5,'QT-0005',3,NULL,DATE_SUB(CURDATE(), INTERVAL 45 DAY),DATE_SUB(CURDATE(), INTERVAL 30 DAY),0.00,'flat',18.00,120000.00,21600.00,141600.00,'converted','Wedding film package.',2);

INSERT INTO quotation_items (quotation_id, description, video_count, rate_per_video, amount, sort_order) VALUES
 (1,'Product launch commercial (30s + 15s cut)',1,85000.00,85000.00,1),
 (2,'Diwali campaign — 3 reels + 1 film',4,15000.00,60000.00,1),
 (3,'Animated product explainer (90s)',1,48000.00,48000.00,1),
 (4,'Menu launch reel + shoot day',1,15000.00,15000.00,1),
 (5,'Destination wedding film package',1,120000.00,120000.00,1);

-- --------------------------------------------------------- invoices
INSERT INTO invoices (id, invoice_no, client_id, project_id, quotation_id, issue_date, due_date, subtotal, additional_charges, discount, discount_type, tax_percent, tax_amount, grand_total, advance_paid, amount_paid, balance, status, notes, created_by) VALUES
 (1,'INV-0001',1,1,NULL,DATE_SUB(CURDATE(), INTERVAL 22 DAY),DATE_ADD(CURDATE(), INTERVAL 8 DAY),32000.00,0.00,0.00,'flat',18.00,5760.00,37760.00,18880.00,18880.00,18880.00,'partial','50% advance received.',3),
 (2,'INV-0002',2,2,1,DATE_SUB(CURDATE(), INTERVAL 18 DAY),DATE_ADD(CURDATE(), INTERVAL 12 DAY),85000.00,2500.00,5000.00,'flat',18.00,14850.00,97350.00,50000.00,50000.00,47350.00,'sent','Advance received at kickoff.',3),
 (3,'INV-0003',3,3,NULL,DATE_SUB(CURDATE(), INTERVAL 40 DAY),DATE_SUB(CURDATE(), INTERVAL 10 DAY),120000.00,0.00,0.00,'flat',18.00,21600.00,141600.00,70800.00,70800.00,70800.00,'overdue','Balance pending after teaser approval.',3),
 (4,'INV-0004',4,9,NULL,DATE_SUB(CURDATE(), INTERVAL 30 DAY),DATE_SUB(CURDATE(), INTERVAL 15 DAY),15000.00,0.00,0.00,'flat',18.00,2700.00,17700.00,0.00,17700.00,0.00,'paid','',3),
 (5,'INV-0005',5,5,NULL,DATE_SUB(CURDATE(), INTERVAL 5 DAY),DATE_ADD(CURDATE(), INTERVAL 25 DAY),150000.00,0.00,0.00,'flat',18.00,27000.00,177000.00,88500.00,88500.00,88500.00,'partial','50% on signing.',3);

INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, amount, sort_order) VALUES
 (1,'Instagram Reels — 4 videos',4,8000.00,32000.00,1),
 (2,'Product launch commercial',1,85000.00,85000.00,1),
 (2,'Extra actor fee',1,2500.00,2500.00,2),
 (3,'Destination wedding film package',1,120000.00,120000.00,1),
 (4,'Menu shoot + launch reel',1,15000.00,15000.00,1),
 (5,'Corporate profile film',1,150000.00,150000.00,1);

-- --------------------------------------------------------- payments
INSERT INTO payments (invoice_id, client_id, amount, payment_date, payment_method, transaction_ref, kind, notes, created_by) VALUES
 (1,1,18880.00,DATE_SUB(CURDATE(), INTERVAL 20 DAY),'upi','UPI-8831204','advance','50% advance for reels pack.',3),
 (2,2,50000.00,DATE_SUB(CURDATE(), INTERVAL 17 DAY),'bank_transfer','NEFT-552391','advance','Kickoff advance.',3),
 (3,3,70800.00,DATE_SUB(CURDATE(), INTERVAL 38 DAY),'bank_transfer','NEFT-551877','advance','Wedding film advance.',3),
 (4,4,17700.00,DATE_SUB(CURDATE(), INTERVAL 16 DAY),'cash','CASH-0042','payment','Full and final.',3),
 (5,5,88500.00,DATE_SUB(CURDATE(), INTERVAL 4 DAY),'bank_transfer','NEFT-553120','advance','Signing advance.',3),
 (5,5,10000.00,DATE_SUB(CURDATE(), INTERVAL 1 DAY),'upi','UPI-9940232','payment','Part payment towards balance.',3);

-- --------------------------------------------------------- expenses
INSERT INTO expenses (category, title, amount, expense_date, payment_method, project_id, team_member_id, notes, created_by) VALUES
 ('software','Adobe Creative Cloud — September',4499.00,DATE_SUB(CURDATE(), INTERVAL 25 DAY),'card',NULL,NULL,'Annual plan monthly share.',3),
 ('equipment','ND filter set',8200.00,DATE_SUB(CURDATE(), INTERVAL 20 DAY),'upi',2,NULL,'For product shoot.',3),
 ('freelancer','Karthik — FitFuel shoot day 1',6000.00,DATE_SUB(CURDATE(), INTERVAL 12 DAY),'upi',2,3,'Per-day rate.',3),
 ('travel','Kerala wedding travel',12500.00,DATE_SUB(CURDATE(), INTERVAL 35 DAY),'bank_transfer',3,3,'Train + stay.',3),
 ('salary','Arjun — September salary',45000.00,DATE_SUB(CURDATE(), INTERVAL 18 DAY),'bank_transfer',NULL,1,'Monthly salary.',3),
 ('salary','Sanjay — September salary',55000.00,DATE_SUB(CURDATE(), INTERVAL 18 DAY),'bank_transfer',NULL,5,'Monthly salary.',3),
 ('internet','Fiber broadband — September',1180.00,DATE_SUB(CURDATE(), INTERVAL 15 DAY),'upi',NULL,NULL,NULL,3),
 ('marketing','Instagram promotion — Bloom reel',2500.00,DATE_SUB(CURDATE(), INTERVAL 10 DAY),'upi',9,NULL,'Boosted launch reel.',3),
 ('office_rent','Studio rent — September',35000.00,DATE_SUB(CURDATE(), INTERVAL 22 DAY),'bank_transfer',NULL,NULL,NULL,3),
 ('transport','Gear transport — Pondicherry',3200.00,DATE_SUB(CURDATE(), INTERVAL 16 DAY),'cash',8,NULL,NULL,3);

-- -------------------------------------------------------- reminders
INSERT INTO reminders (title, category, remind_at, alert_offsets, repeat_rule, related_type, related_id, notes, created_by) VALUES
 ('FitFuel studio shoot prep','shoot',CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY),' 07:30:00'),'exact,15m,1h','none','project',2,'Gear checklist + call sheets.',2),
 ('Reels batch 6 deadline','editing_deadline',CONCAT(DATE_ADD(CURDATE(), INTERVAL 4 DAY),' 17:00:00'),'exact,1h,1d','none','project',4,NULL,5),
 ('Follow up: Sneha Reddy (Glow Skincare)','client_followup',CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY),' 11:00:00'),'exact','none','lead',2,NULL,2),
 ('INV-0003 balance follow-up (Lakshmi)','payment',CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 10:00:00'),'exact,15m','weekly','invoice',3,'Overdue 10 days.',3),
 ('INV-0001 due date','invoice_due',CONCAT(DATE_ADD(CURDATE(), INTERVAL 8 DAY),' 09:00:00'),'exact,1h,1d','none','invoice',1,NULL,3),
 ('Pondicherry vlog delivery','final_delivery',CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 12:00:00'),'exact','none','delivery',NULL,NULL,5),
 ('Cold brew revision — fix color','team_task',CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY),' 09:00:00'),'exact,15m','none','video',11,'Warm tone requested.',2),
 ('Weekly client pipeline review','custom',CONCAT(DATE_ADD(CURDATE(), INTERVAL 7 DAY),' 09:30:00'),'exact,1h','weekly',NULL,NULL,NULL,2);

-- ---------------------------------------------------- notifications
INSERT INTO notifications (user_id, category, title, body, link, is_read) VALUES
 (2,'payment','New payment received','₹10,000 received from TechnoEdge towards INV-0005.','?m=payments',0),
 (2,'revision','Revision requested','Cold Brew Process Short needs warmer color tone.','?m=approvals',0),
 (3,'payment_overdue','Invoice overdue','INV-0003 balance ₹70,800 is 10 days overdue.','?m=invoices',0),
 (4,'task_update','New editing task assigned','Warm tone fix on Cold Brew Process Short due tomorrow.','?m=editing',0),
 (2,'project','Project completed','Bloom Cafe Menu Photography + Reel marked completed.','?m=projects',1),
 (2,'schedule','Upcoming shoot','FitFuel protein studio shoot in 2 days.','?m=schedule',0);

-- ------------------------------------------------------- media files
INSERT INTO media_files (category, original_name, stored_path, mime_type, size_bytes, project_id, client_id, uploaded_by) VALUES
 ('footage','aire_oct2_shoot_part1.zip','uploads/demo/aire_oct2_shoot_part1.zip','application/zip',52428800,1,1,4),
 ('reference','autumn_grade_reference.mp4','uploads/demo/autumn_grade_reference.mp4','video/mp4',15728640,1,1,2),
 ('export','wedding_teaser_v2.mp4','uploads/demo/wedding_teaser_v2.mp4','video/mp4',104857600,3,3,4),
 ('contract','technoedge_msa_signed.pdf','uploads/demo/technoedge_msa_signed.pdf','application/pdf',524288,5,5,2),
 ('invoice','INV-0004_receipt.pdf','uploads/demo/INV-0004_receipt.pdf','application/pdf',184320,9,4,3);

-- -------------------------------------------------- business settings
INSERT INTO business_settings (setting_key, setting_value) VALUES
 ('business_name','VK.Frames'),
 ('business_tagline','Video Production & Editing Studio'),
 ('business_address','2nd Floor, 100 Feet Road, Indiranagar, Bengaluru 560038'),
 ('business_phone','+91 90000 00002'),
 ('business_email','hello@vkframes.test'),
 ('business_website','https://vkframes.test'),
 ('business_gstin','29AAACV0000F1Z9'),
 ('gst_enabled','1'),
 ('gst_percent','18'),
 ('currency','INR'),
 ('currency_symbol','₹'),
 ('timezone','Asia/Kolkata'),
 ('date_format','d M Y'),
 ('invoice_prefix','INV-'),
 ('quotation_prefix','QT-'),
 ('invoice_counter','6'),
 ('quotation_counter','6'),
 ('project_prefix','VKF-'),
 ('project_counter','11'),
 ('default_revision_limit','2'),
 ('extra_revision_fee','1500'),
 ('upload_max_mb','512'),
 ('allowed_file_types','mp4,mov,zip,pdf,jpg,jpeg,png,mp3,wav,psd,aep,prproj,doc,docx,xlsx'),
 ('whatsapp_default_message','Hello {name}, this is VK.Frames. '),
 ('smtp_enabled','0'),
 ('demo_mode','1');
