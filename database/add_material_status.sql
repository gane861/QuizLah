-- Adds the review status to study materials.
-- Run once, after importing quizlah.sql (or running create_table.php).
ALTER TABLE materials
  ADD COLUMN status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending'
  AFTER resource_url;
