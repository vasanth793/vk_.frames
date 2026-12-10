-- =====================================================================
-- VK.Frames — Video Production Business Management Platform
-- MySQL 8+ schema. Charset utf8mb4, InnoDB, foreign keys, indexes.
-- Install: mysql -u USER -p DATABASE_NAME < schema.sql
-- Demo data (optional): mysql -u USER -p DATABASE_NAME < seed.sql
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------- roles
CREATE TABLE roles (
  id          TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug        VARCHAR(40)  NOT NULL UNIQUE,
  name        VARCHAR(80)  NOT NULL,
  description VARCHAR(255) NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug  VARCHAR(80) NOT NULL UNIQUE,
  label VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id       TINYINT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------- users
CREATE TABLE users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id        TINYINT UNSIGNED NOT NULL,
  team_member_id INT UNSIGNED NULL,
  client_id      INT UNSIGNED NULL,
  name           VARCHAR(120) NOT NULL,
  email          VARCHAR(190) NOT NULL UNIQUE,
  phone          VARCHAR(30)  NULL,
  password_hash  VARCHAR(255) NOT NULL,
  avatar_path    VARCHAR(255) NULL,
  theme          ENUM('dark','light') NOT NULL DEFAULT 'dark',
  date_format    VARCHAR(20)  NOT NULL DEFAULT 'd M Y',
  timezone       VARCHAR(60)  NOT NULL DEFAULT 'Asia/Kolkata',
  notif_email    TINYINT(1) NOT NULL DEFAULT 1,
  notif_browser  TINYINT(1) NOT NULL DEFAULT 1,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at  DATETIME NULL,
  remember_selector VARCHAR(64) NULL,
  remember_token_hash VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role  FOREIGN KEY (role_id) REFERENCES roles(id),
  INDEX idx_users_client (client_id),
  INDEX idx_users_team   (team_member_id)
) ENGINE=InnoDB;

CREATE TABLE user_login_history (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  ip_address VARCHAR(45)  NULL,
  user_agent VARCHAR(255) NULL,
  success    TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_lh_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_lh_user_time (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(190) NOT NULL,
  token_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pr_email (email)
) ENGINE=InnoDB;

-- ----------------------------------------------------------- clients
CREATE TABLE clients (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(150) NOT NULL,
  brand_name    VARCHAR(150) NULL,
  email         VARCHAR(190) NULL,
  phone         VARCHAR(30)  NULL,
  whatsapp      VARCHAR(30)  NULL,
  address       VARCHAR(255) NULL,
  city          VARCHAR(80)  NULL,
  business_category VARCHAR(80) NULL,
  website       VARCHAR(190) NULL,
  instagram     VARCHAR(190) NULL,
  youtube       VARCHAR(190) NULL,
  gstin         VARCHAR(20)  NULL,
  notes         TEXT NULL,
  status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_by    INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_clients_status (status),
  INDEX idx_clients_name (name)
) ENGINE=InnoDB;

-- ------------------------------------------------------------- leads
CREATE TABLE leads (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contact_name   VARCHAR(150) NOT NULL,
  business_name  VARCHAR(150) NULL,
  phone          VARCHAR(30)  NULL,
  whatsapp       VARCHAR(30)  NULL,
  email          VARCHAR(190) NULL,
  service_required VARCHAR(120) NULL,
  estimated_budget DECIMAL(12,2) NULL,
  lead_source    VARCHAR(80)  NULL,
  notes          TEXT NULL,
  status         ENUM('new','contacted','interested','quotation_sent','negotiation','converted','lost') NOT NULL DEFAULT 'new',
  follow_up_date DATE NULL,
  owner_id       INT UNSIGNED NULL,
  converted_client_id INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_leads_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_leads_client FOREIGN KEY (converted_client_id) REFERENCES clients(id) ON DELETE SET NULL,
  INDEX idx_leads_status (status),
  INDEX idx_leads_followup (follow_up_date)
) ENGINE=InnoDB;

CREATE TABLE lead_history (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(120) NOT NULL,
  notes      VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_lh_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------- projects
CREATE TABLE projects (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_code VARCHAR(30) NULL UNIQUE,
  name        VARCHAR(190) NOT NULL,
  client_id   INT UNSIGNED NOT NULL,
  description TEXT NULL,
  category    VARCHAR(80)  NULL,
  start_date  DATE NULL,
  deadline    DATE NULL,
  budget      DECIMAL(12,2) NOT NULL DEFAULT 0,
  priority    ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  status      ENUM('new','planning','scheduled','production','editing','review','revision','approved','delivered','completed','cancelled') NOT NULL DEFAULT 'new',
  manager_id  INT UNSIGNED NULL,
  created_by  INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_projects_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_projects_manager FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_projects_client (client_id),
  INDEX idx_projects_status (status),
  INDEX idx_projects_deadline (deadline)
) ENGINE=InnoDB;

CREATE TABLE project_services (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id  INT UNSIGNED NOT NULL,
  service_name VARCHAR(120) NOT NULL,
  quantity    INT UNSIGNED NOT NULL DEFAULT 1,
  rate        DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_ps_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE project_team (
  project_id     INT UNSIGNED NOT NULL,
  team_member_id INT UNSIGNED NOT NULL,
  role_on_project VARCHAR(80) NULL,
  PRIMARY KEY (project_id, team_member_id),
  CONSTRAINT fk_pt_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_member  FOREIGN KEY (team_member_id) REFERENCES team_members(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------ videos
CREATE TABLE videos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id  INT UNSIGNED NOT NULL,
  client_id   INT UNSIGNED NULL,
  title       VARCHAR(190) NOT NULL,
  video_type  VARCHAR(80)  NULL,
  duration_seconds INT UNSIGNED NULL,
  aspect_ratio VARCHAR(20) NULL,
  resolution  VARCHAR(20)  NULL,
  platform    VARCHAR(60)  NULL,
  editor_id   INT UNSIGNED NULL,
  priority    ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  deadline    DATE NULL,
  stage       ENUM('brief_received','script','shoot_planning','shooting','footage_received','editing','internal_review','client_review','revision','final_approval','export','delivered') NOT NULL DEFAULT 'brief_received',
  editing_status ENUM('not_started','assigned','in_progress','internal_review','client_review','revision_required','completed') NOT NULL DEFAULT 'not_started',
  instructions TEXT NULL,
  editor_notes TEXT NULL,
  estimated_hours DECIMAL(5,1) NULL,
  actual_hours    DECIMAL(6,1) NULL DEFAULT 0,
  revision_count    INT UNSIGNED NOT NULL DEFAULT 0,
  revision_limit    INT UNSIGNED NOT NULL DEFAULT 2,
  extra_revision_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  final_file_path VARCHAR(255) NULL,
  preview_link    VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_videos_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_videos_client  FOREIGN KEY (client_id)  REFERENCES clients(id)  ON DELETE SET NULL,
  CONSTRAINT fk_videos_editor  FOREIGN KEY (editor_id)  REFERENCES team_members(id) ON DELETE SET NULL,
  INDEX idx_videos_project (project_id),
  INDEX idx_videos_stage (stage),
  INDEX idx_videos_editor (editor_id)
) ENGINE=InnoDB;

CREATE TABLE editing_logs (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  video_id   INT UNSIGNED NOT NULL,
  editor_id  INT UNSIGNED NULL,
  hours      DECIMAL(5,1) NOT NULL DEFAULT 0,
  note       VARCHAR(500) NULL,
  log_date   DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_el_video FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
  CONSTRAINT fk_el_editor FOREIGN KEY (editor_id) REFERENCES team_members(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------ team members
CREATE TABLE team_members (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(150) NOT NULL,
  email         VARCHAR(190) NULL,
  phone         VARCHAR(30)  NULL,
  role          VARCHAR(80)  NULL,
  photo_path    VARCHAR(255) NULL,
  skills        VARCHAR(255) NULL,
  joining_date  DATE NULL,
  employment_type ENUM('full_time','part_time','freelancer','intern') NOT NULL DEFAULT 'freelancer',
  payment_type  ENUM('fixed','per_video','custom') NOT NULL DEFAULT 'per_video',
  salary_amount DECIMAL(10,2) NULL,
  per_video_rate DECIMAL(10,2) NULL,
  status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_team_status (status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------- tasks
CREATE TABLE tasks (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(190) NOT NULL,
  description TEXT NULL,
  project_id  INT UNSIGNED NULL,
  video_id    INT UNSIGNED NULL,
  assignee_id INT UNSIGNED NULL,
  created_by  INT UNSIGNED NULL,
  due_date    DATE NULL,
  priority    ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  status      ENUM('todo','in_progress','review','done') NOT NULL DEFAULT 'todo',
  position    INT UNSIGNED NOT NULL DEFAULT 0,
  completed_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tasks_project  FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE SET NULL,
  CONSTRAINT fk_tasks_video    FOREIGN KEY (video_id)    REFERENCES videos(id)   ON DELETE SET NULL,
  CONSTRAINT fk_tasks_assignee FOREIGN KEY (assignee_id) REFERENCES team_members(id) ON DELETE SET NULL,
  INDEX idx_tasks_status (status),
  INDEX idx_tasks_assignee (assignee_id),
  INDEX idx_tasks_due (due_date)
) ENGINE=InnoDB;

CREATE TABLE task_comments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  comment    TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tc_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE task_checklists (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id    INT UNSIGNED NOT NULL,
  item       VARCHAR(255) NOT NULL,
  is_done    TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_tcl_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------- schedules
CREATE TABLE schedules (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(190) NOT NULL,
  category    ENUM('client_meeting','video_shoot','editing_deadline','review_meeting','payment_followup','final_delivery','team_meeting') NOT NULL,
  start_at    DATETIME NOT NULL,
  end_at      DATETIME NULL,
  location    VARCHAR(190) NULL,
  project_id  INT UNSIGNED NULL,
  client_id   INT UNSIGNED NULL,
  notes       TEXT NULL,
  created_by  INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_sch_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
  CONSTRAINT fk_sch_client  FOREIGN KEY (client_id)  REFERENCES clients(id)  ON DELETE SET NULL,
  INDEX idx_sch_start (start_at)
) ENGINE=InnoDB;

-- -------------------------------------------------------- deliveries
CREATE TABLE deliveries (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id  INT UNSIGNED NOT NULL,
  video_id    INT UNSIGNED NULL,
  version     VARCHAR(40) NOT NULL DEFAULT 'v1',
  delivery_date DATE NULL,
  status      ENUM('preparing','uploaded','sent','viewed','approved','revision_requested','final_delivery') NOT NULL DEFAULT 'preparing',
  file_link   VARCHAR(500) NULL,
  download_link VARCHAR(500) NULL,
  access_token CHAR(40) NULL UNIQUE,
  link_expires_at DATETIME NULL,
  client_notes TEXT NULL,
  created_by  INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_del_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_del_video   FOREIGN KEY (video_id)   REFERENCES videos(id)   ON DELETE SET NULL,
  INDEX idx_del_project (project_id),
  INDEX idx_del_status (status)
) ENGINE=InnoDB;

CREATE TABLE approvals (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  delivery_id  INT UNSIGNED NOT NULL,
  client_id    INT UNSIGNED NOT NULL,
  decision     ENUM('approved','revision_requested') NOT NULL,
  feedback     TEXT NULL,
  decided_at   DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_appr_delivery FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE CASCADE,
  CONSTRAINT fk_appr_client   FOREIGN KEY (client_id)   REFERENCES clients(id)
) ENGINE=InnoDB;

CREATE TABLE revisions (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  video_id    INT UNSIGNED NOT NULL,
  delivery_id INT UNSIGNED NULL,
  revision_no INT UNSIGNED NOT NULL DEFAULT 1,
  feedback    TEXT NULL,
  requested_by INT UNSIGNED NULL,
  status      ENUM('requested','in_progress','completed') NOT NULL DEFAULT 'requested',
  charge_applied DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rev_video FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
  CONSTRAINT fk_rev_delivery FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE SET NULL,
  INDEX idx_rev_video (video_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------- quotations
CREATE TABLE quotations (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quotation_no VARCHAR(40) NOT NULL UNIQUE,
  client_id   INT UNSIGNED NOT NULL,
  project_id  INT UNSIGNED NULL,
  issue_date  DATE NOT NULL,
  valid_until DATE NULL,
  discount    DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount_type ENUM('flat','percent') NOT NULL DEFAULT 'flat',
  tax_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  subtotal    DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_amount  DECIMAL(12,2) NOT NULL DEFAULT 0,
  total       DECIMAL(12,2) NOT NULL DEFAULT 0,
  status      ENUM('draft','sent','approved','rejected','expired','converted') NOT NULL DEFAULT 'draft',
  terms       TEXT NULL,
  notes       TEXT NULL,
  created_by  INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_quote_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_quote_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
  INDEX idx_quote_status (status)
) ENGINE=InnoDB;

CREATE TABLE quotation_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quotation_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  video_count INT UNSIGNED NOT NULL DEFAULT 1,
  rate_per_video DECIMAL(10,2) NOT NULL DEFAULT 0,
  amount      DECIMAL(12,2) NOT NULL DEFAULT 0,
  sort_order  INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_qi_quote FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------- invoices
CREATE TABLE invoices (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_no  VARCHAR(40) NOT NULL UNIQUE,
  client_id   INT UNSIGNED NOT NULL,
  project_id  INT UNSIGNED NULL,
  quotation_id INT UNSIGNED NULL,
  issue_date  DATE NOT NULL,
  due_date    DATE NULL,
  subtotal    DECIMAL(12,2) NOT NULL DEFAULT 0,
  additional_charges DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount    DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount_type ENUM('flat','percent') NOT NULL DEFAULT 'flat',
  tax_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  tax_amount  DECIMAL(12,2) NOT NULL DEFAULT 0,
  grand_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  advance_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  balance     DECIMAL(12,2) NOT NULL DEFAULT 0,
  status      ENUM('draft','sent','partial','paid','overdue','cancelled') NOT NULL DEFAULT 'draft',
  notes       TEXT NULL,
  created_by  INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_inv_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_inv_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
  CONSTRAINT fk_inv_quote FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE SET NULL,
  INDEX idx_inv_client (client_id),
  INDEX idx_inv_status (status),
  INDEX idx_inv_due (due_date)
) ENGINE=InnoDB;

CREATE TABLE invoice_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id  INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  quantity    DECIMAL(8,2) NOT NULL DEFAULT 1,
  unit_price  DECIMAL(12,2) NOT NULL DEFAULT 0,
  amount      DECIMAL(12,2) NOT NULL DEFAULT 0,
  sort_order  INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_ii_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------- payments
CREATE TABLE payments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id  INT UNSIGNED NULL,
  client_id   INT UNSIGNED NOT NULL,
  amount      DECIMAL(12,2) NOT NULL,
  payment_date DATE NOT NULL,
  payment_method ENUM('cash','upi','bank_transfer','card','other') NOT NULL DEFAULT 'upi',
  transaction_ref VARCHAR(120) NULL,
  kind        ENUM('payment','refund','advance') NOT NULL DEFAULT 'payment',
  notes       VARCHAR(500) NULL,
  created_by  INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pay_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL,
  CONSTRAINT fk_pay_client  FOREIGN KEY (client_id)  REFERENCES clients(id),
  INDEX idx_pay_invoice (invoice_id),
  INDEX idx_pay_date (payment_date)
) ENGINE=InnoDB;

-- --------------------------------------------------------- expenses
CREATE TABLE expenses (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category    ENUM('salary','freelancer','software','equipment','travel','internet','office_rent','marketing','transport','other') NOT NULL DEFAULT 'other',
  title       VARCHAR(190) NOT NULL,
  amount      DECIMAL(12,2) NOT NULL,
  expense_date DATE NOT NULL,
  payment_method ENUM('cash','upi','bank_transfer','card','other') NOT NULL DEFAULT 'upi',
  project_id  INT UNSIGNED NULL,
  team_member_id INT UNSIGNED NULL,
  receipt_path VARCHAR(255) NULL,
  notes       VARCHAR(500) NULL,
  created_by  INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_exp_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
  CONSTRAINT fk_exp_member  FOREIGN KEY (team_member_id) REFERENCES team_members(id) ON DELETE SET NULL,
  INDEX idx_exp_date (expense_date),
  INDEX idx_exp_category (category)
) ENGINE=InnoDB;

-- -------------------------------------------------------- reminders
CREATE TABLE reminders (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(190) NOT NULL,
  category    ENUM('shoot','editing_deadline','client_followup','payment','invoice_due','final_delivery','team_task','custom') NOT NULL DEFAULT 'custom',
  remind_at   DATETIME NOT NULL,
  alert_offsets SET('exact','15m','1h','1d') NOT NULL DEFAULT ('exact'),
  repeat_rule ENUM('none','daily','weekly','monthly') NOT NULL DEFAULT 'none',
  related_type VARCHAR(40) NULL,
  related_id  INT UNSIGNED NULL,
  notes       VARCHAR(500) NULL,
  snoozed_until DATETIME NULL,
  status      ENUM('pending','completed','dismissed') NOT NULL DEFAULT 'pending',
  completed_at DATETIME NULL,
  created_by  INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_rem_time (status, remind_at)
) ENGINE=InnoDB;

CREATE TABLE reminder_log (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reminder_id INT UNSIGNED NOT NULL,
  alert_type  VARCHAR(20) NOT NULL,
  fired_at    DATETIME NOT NULL,
  CONSTRAINT fk_rl_reminder FOREIGN KEY (reminder_id) REFERENCES reminders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------- notifications
CREATE TABLE notifications (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NULL,
  category    VARCHAR(60) NOT NULL,
  title       VARCHAR(190) NOT NULL,
  body        VARCHAR(500) NULL,
  link        VARCHAR(255) NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notif_user_read (user_id, is_read, created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------ media files
CREATE TABLE media_files (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category    ENUM('client_asset','footage','reference','image','audio','export','invoice','contract','document') NOT NULL DEFAULT 'document',
  original_name VARCHAR(255) NOT NULL,
  stored_path VARCHAR(255) NOT NULL,
  mime_type   VARCHAR(120) NULL,
  size_bytes  BIGINT UNSIGNED NOT NULL DEFAULT 0,
  project_id  INT UNSIGNED NULL,
  client_id   INT UNSIGNED NULL,
  uploaded_by INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_file_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
  CONSTRAINT fk_file_client  FOREIGN KEY (client_id)  REFERENCES clients(id)  ON DELETE SET NULL,
  INDEX idx_file_project (project_id),
  INDEX idx_file_client (client_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------- activity logs
CREATE TABLE activity_logs (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(120) NOT NULL,
  entity     VARCHAR(60) NULL,
  entity_id  INT UNSIGNED NULL,
  details    VARCHAR(500) NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_log_entity (entity, entity_id),
  INDEX idx_log_time (created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------ business settings
CREATE TABLE business_settings (
  setting_key   VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE backups (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file_name   VARCHAR(190) NOT NULL,
  size_bytes  BIGINT UNSIGNED NOT NULL DEFAULT 0,
  kind        ENUM('sql','json') NOT NULL DEFAULT 'sql',
  created_by  INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
