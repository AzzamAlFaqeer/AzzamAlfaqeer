-- Report views derived from the historical pre-merge schema update flow (now consolidated into config/database.sql)

SET search_path TO public;

CREATE OR REPLACE VIEW customer_reports AS
SELECT
    c.tenant_id,
    c.id AS customer_id,
    c.name AS customer_name,
    c.phone AS customer_phone,
    c.customer_type,
    cc.id AS car_id,
    cc.plate_number,
    cc.car_name,
    cc.car_type,
    cc.car_model,
    COALESCE(SUM(i.total_amount), 0) AS total_spent,
    COALESCE(SUM(i.remaining_credit), 0) AS total_credit,
    COUNT(DISTINCT i.id) AS total_invoices,
    MAX(i.invoice_date) AS last_visit
FROM customers c
LEFT JOIN customer_cars cc ON cc.customer_id = c.id AND cc.tenant_id = c.tenant_id AND cc.is_active = 1
LEFT JOIN invoices i ON i.customer_id = c.id AND i.tenant_id = c.tenant_id
WHERE c.is_active = 1
GROUP BY c.tenant_id, c.id, c.name, c.phone, c.customer_type, cc.id, cc.plate_number, cc.car_name, cc.car_type, cc.car_model;

CREATE OR REPLACE VIEW customer_payment_tracking AS
SELECT
    c.tenant_id,
    c.id AS customer_id,
    c.name AS customer_name,
    c.phone,
    cc.plate_number,
    cc.car_name,
    cc.car_type,
    i.id AS invoice_id,
    i.invoice_number,
    i.invoice_date,
    i.total_amount,
    i.cash_paid,
    i.network_paid,
    i.credit_amount,
    i.remaining_credit,
    i.status,
    COALESCE(SUM(cp.amount), 0) AS total_payments,
    (i.total_amount - COALESCE(SUM(cp.amount), 0)) AS actual_remaining
FROM customers c
LEFT JOIN customer_cars cc ON cc.customer_id = c.id AND cc.tenant_id = c.tenant_id AND cc.is_active = 1
LEFT JOIN invoices i ON i.customer_id = c.id AND i.tenant_id = c.tenant_id
LEFT JOIN customer_payments cp ON cp.invoice_id = i.id AND cp.tenant_id = c.tenant_id
WHERE c.is_active = 1 AND i.id IS NOT NULL
GROUP BY c.tenant_id, c.id, c.name, c.phone, cc.plate_number, cc.car_name, cc.car_type, i.id, i.invoice_number, i.invoice_date, i.total_amount, i.cash_paid, i.network_paid, i.credit_amount, i.remaining_credit, i.status;
