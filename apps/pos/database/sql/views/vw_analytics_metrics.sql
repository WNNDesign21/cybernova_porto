-- ============================================================================
-- vw_outlet_performance_metrics.sql & vw_product_performance_metrics.sql
-- High-Performance Aggregate Views for Real-Time Analytics & Profit/Loss
-- ============================================================================

-- 1. View: Performa Penjualan & Margin Multi-Outlet
CREATE OR REPLACE VIEW `vw_outlet_performance_metrics` AS
SELECT 
    BIN_TO_UUID(o.`id`) AS `outlet_id`,
    o.`code` AS `outlet_code`,
    o.`name` AS `outlet_name`,
    COUNT(po.`id`) AS `total_transactions`,
    IFNULL(SUM(po.`grand_total`), 0.0000) AS `total_gross_revenue`,
    IFNULL(SUM(po.`discount_total`), 0.0000) AS `total_discount_given`,
    IFNULL(SUM(po.`tax_total`), 0.0000) AS `total_tax_collected`,
    IFNULL(SUM(poi.`total_cost`), 0.0000) AS `total_cogs`,
    (IFNULL(SUM(po.`grand_total` - po.`tax_total`), 0.0000) - IFNULL(SUM(poi.`total_cost`), 0.0000)) AS `net_estimated_margin`,
    MAX(po.`created_at`) AS `last_sale_timestamp`
FROM `outlets` o
LEFT JOIN `pos_orders` po 
    ON po.`outlet_id` = o.`id` AND po.`order_status` = 'COMPLETED'
LEFT JOIN (
    SELECT 
        `order_id`, 
        SUM(`quantity` * `cost_price_snap`) AS `total_cost`
    FROM `pos_order_items`
    GROUP BY `order_id`
) poi ON poi.`order_id` = po.`id`
GROUP BY o.`id`, o.`code`, o.`name`;

-- 2. View: Performa Penjualan Produk & Margin Kontribusi
CREATE OR REPLACE VIEW `vw_product_performance_metrics` AS
SELECT 
    BIN_TO_UUID(p.`id`) AS `product_id`,
    p.`sku`,
    p.`name` AS `product_name`,
    c.`name` AS `category_name`,
    p.`base_price`,
    p.`cost_price`,
    IFNULL(SUM(poi.`quantity`), 0.00) AS `total_units_sold`,
    IFNULL(SUM(poi.`line_total`), 0.0000) AS `total_sales_value`,
    IFNULL(SUM(poi.`quantity` * poi.`cost_price_snap`), 0.0000) AS `total_cogs_incurred`,
    (IFNULL(SUM(poi.`line_total`), 0.0000) - IFNULL(SUM(poi.`quantity` * poi.`cost_price_snap`), 0.0000)) AS `gross_profit_contribution`,
    CASE 
        WHEN IFNULL(SUM(poi.`line_total`), 0) > 0 THEN 
            ROUND(((IFNULL(SUM(poi.`line_total`), 0) - IFNULL(SUM(poi.`quantity` * poi.`cost_price_snap`), 0)) / SUM(poi.`line_total`)) * 100, 2)
        ELSE 0.00 
    END AS `margin_percentage`
FROM `products` p
LEFT JOIN `categories` c ON c.`id` = p.`category_id`
LEFT JOIN `pos_order_items` poi ON poi.`product_id` = p.`id`
GROUP BY p.`id`, p.`sku`, p.`name`, c.`name`, p.`base_price`, p.`cost_price`;
