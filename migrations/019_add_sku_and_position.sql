-- The React client edits a product SKU and an employee position.
-- Add the matching columns so those values are stored instead of dropped.
ALTER TABLE IF EXISTS products  ADD COLUMN IF NOT EXISTS sku varchar(50);
ALTER TABLE IF EXISTS employees ADD COLUMN IF NOT EXISTS "position" varchar(80);
