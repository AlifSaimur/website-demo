-- AI Foundry Prototype Database Schema & Sample Data (v2 - Role-Based Access)
CREATE DATABASE IF NOT EXISTS `ai_foundry` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ai_foundry`;

DROP TABLE IF EXISTS `project_requests`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `role` ENUM('staff', 'management') NOT NULL DEFAULT 'staff',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(20) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `project_title` VARCHAR(150) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `requester_name` VARCHAR(100) NOT NULL,
  `requester_email` VARCHAR(150) NOT NULL,
  `ai_category` VARCHAR(80) NOT NULL,
  `priority` ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
  `status` ENUM('Pending Review', 'In Discovery', 'In Development', 'Deployed', 'Declined') NOT NULL DEFAULT 'Pending Review',
  `problem_statement` TEXT NOT NULL,
  `expected_impact` TEXT NOT NULL,
  `data_sources` VARCHAR(255) DEFAULT NULL,
  `reviewer_notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_requests_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seeded Demo Users (Password for all demo accounts: password123)
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `department`, `role`) VALUES
(1, 'Saimur Rahman Alif', 'admin@aifoundry.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'AI Foundry Leadership', 'management'),
(2, 'Ujwala Chaudhari', 'director@aifoundry.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Enterprise Governance', 'management'),
(3, 'Elena Rostova', 'elena.rostova@example.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Finance & Procurement', 'staff'),
(4, 'Marcus Vance', 'm.vance@example.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Customer Experience', 'staff'),
(5, 'David Chen', 'd.chen@example.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Supply Chain & Logistics', 'staff'),
(6, 'Sarah Jenkins', 'sarah.jenkins@example.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Legal & Compliance', 'staff');

-- Sample Fictional Project Requests
INSERT INTO `project_requests` 
(`reference_code`, `user_id`, `project_title`, `department`, `requester_name`, `requester_email`, `ai_category`, `priority`, `status`, `problem_statement`, `expected_impact`, `data_sources`, `reviewer_notes`, `created_at`) 
VALUES
('AIF-2026-001', 3, 'Automated Invoice Anomaly Detection', 'Finance & Procurement', 'Elena Rostova', 'elena.rostova@example.org', 'Predictive Analytics', 'High', 'In Development', 'Manual auditing of over 12,000 monthly vendor invoices delays payment cycles and occasionally misses duplicate billing or pricing discrepancies.', 'Reduce invoice processing time by 65% and prevent an estimated £140,000 in annual billing leakage.', 'ERP Ledger, PDF Vendor Invoices, Historical PO Database', 'Approved by Data Governance Board. Model training underway on 24 months of historical invoice logs.', DATE_SUB(NOW(), INTERVAL 14 DAY)),

('AIF-2026-002', 4, 'Customer Support Triage & Draft Assistant', 'Customer Experience', 'Marcus Vance', 'm.vance@example.org', 'Generative AI / LLM', 'Critical', 'Deployed', 'Tier-1 support agents spend 40% of ticket handling time categorizing inbound queries and searching internal knowledge bases for standard resolutions.', 'Cut average first-response time from 4 hours to 15 minutes while improving CSAT scores by 18%.', 'Zendesk Ticket Archive, Confluence Help Center', 'Successfully rolled out to 45 support specialists. Weekly accuracy audits show 94% routing precision.', DATE_SUB(NOW(), INTERVAL 28 DAY)),

('AIF-2026-003', 5, 'Predictive Cold-Chain Equipment Maintenance', 'Supply Chain & Logistics', 'David Chen', 'd.chen@example.org', 'Machine Learning / IoT', 'High', 'In Discovery', 'Unscheduled refrigeration unit failures in regional transit hubs lead to perishable inventory spoilage and emergency repair surcharges.', 'Predict compressor degradation 72 hours prior to failure, reducing spoilage losses by 50%.', 'Warehouse IoT Telemetry, Maintenance Work Orders', 'Data engineering team currently assessing sensor sampling frequency across 14 distribution centers.', DATE_SUB(NOW(), INTERVAL 7 DAY)),

('AIF-2026-004', 6, 'Internal Policy & Compliance Q&A Bot', 'Legal & Compliance', 'Sarah Jenkins', 'sarah.jenkins@example.org', 'RAG / Knowledge Search', 'Medium', 'Pending Review', 'Employees across global offices struggle to locate up-to-date regional compliance guidelines, resulting in repetitive inquiries to the legal team.', 'Deflect 70% of routine policy questions and provide instant citation-backed answers to staff.', 'SharePoint Policy Repository, HR Handbooks', 'Awaiting initial feasibility review and document access clearance.', DATE_SUB(NOW(), INTERVAL 2 DAY)),

('AIF-2026-005', 6, 'Contract Clause Extraction & Risk Scoring', 'Legal & Procurement', 'Liam O''Connor', 'liam.oconnor@example.org', 'Natural Language Processing', 'Medium', 'Pending Review', 'Reviewing third-party vendor MSAs takes an average of 5 business days per contract due to manual redline checks.', 'Accelerate contract review turnaround by 60% by automatically flagging non-standard liability and indemnity clauses.', 'DocuSign Archive, Standard Clause Playbook', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),

('AIF-2026-006', 4, 'Social Media Meme Sentiment Generator', 'Marketing', 'Chloe Bennett', 'chloe.b@example.org', 'Generative AI / LLM', 'Low', 'Declined', 'Generate automated meme captions based on trending topics for internal Slack channels.', 'Minor boost to internal team engagement.', 'Public Social Feeds', 'Declined during triage: low business ROI and outside current enterprise AI governance scope.', DATE_SUB(NOW(), INTERVAL 19 DAY));
