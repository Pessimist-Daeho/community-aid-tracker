<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET') {
    echo json_encode(['status' => 'error', 'message' => 'Only GET is supported']);
    exit;
}

$type = $_GET['type'] ?? '';

switch ($type) {

    case 'category_stock_summary':
        $stmt = $pdo->query("
            SELECT
                a.category,
                COUNT(a.item_id)       AS total_items,
                SUM(a.stock_quantity)  AS total_stock,
                AVG(a.stock_quantity)  AS avg_stock,
                MAX(a.stock_quantity)  AS max_stock,
                MIN(a.stock_quantity)  AS min_stock
            FROM aid_items a
            GROUP BY a.category
            ORDER BY total_stock DESC
        ");
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;

    case 'full_distribution_report':
        $stmt = $pdo->query("
            SELECT
                dt.distribution_id,
                dt.distribution_date,
                b.full_name        AS beneficiary_name,
                b.family_size,
                a.item_name,
                a.category,
                a.unit,
                dt.quantity,
                v.full_name        AS volunteer_name,
                v.availability     AS volunteer_schedule,
                dt.notes
            FROM distributions dt
            JOIN beneficiaries b ON dt.beneficiary_id = b.beneficiary_id
            JOIN aid_items     a ON dt.item_id         = a.item_id
            JOIN volunteers    v ON dt.volunteer_id    = v.volunteer_id
            ORDER BY dt.distribution_date DESC
        ");
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;


    case 'above_avg_beneficiaries':
        $stmt = $pdo->query("
            SELECT
                b.full_name,
                b.address,
                b.family_size,
                SUM(dt.quantity) AS total_received
            FROM beneficiaries b
            JOIN distributions dt ON b.beneficiary_id = dt.beneficiary_id
            GROUP BY b.beneficiary_id, b.full_name, b.address, b.family_size
            HAVING SUM(dt.quantity) > (
                SELECT AVG(total_qty)
                FROM (
                    SELECT SUM(quantity) AS total_qty
                    FROM distributions
                    GROUP BY beneficiary_id
                ) AS sub_avg
            )
            ORDER BY total_received DESC
        ");
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;

  
    case 'below_avg_stock':
        $stmt = $pdo->query("
            SELECT
                item_name,
                category,
                unit,
                stock_quantity,
                ROUND((SELECT AVG(stock_quantity) FROM aid_items), 2) AS avg_stock,
                ROUND((SELECT AVG(stock_quantity) FROM aid_items) - stock_quantity, 0) AS shortfall
            FROM aid_items
            WHERE stock_quantity < (
                SELECT AVG(stock_quantity) FROM aid_items
            )
            ORDER BY stock_quantity ASC
        ");
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;



    case 'top_donors':
        $stmt = $pdo->query("
            SELECT
                donor_name,
                COUNT(donation_id)  AS num_donations,
                SUM(quantity)       AS total_donated
            FROM donations
            WHERE donor_name IN (
                SELECT donor_name
                FROM donations
                GROUP BY donor_name
                HAVING SUM(quantity) > 100
            )
            GROUP BY donor_name
            ORDER BY total_donated DESC
        ");
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;


    case 'monthly_ledger':
        $stmt = $pdo->query("
            WITH monthly_distribution AS (
                SELECT
                    DATE_FORMAT(dt.distribution_date, '%Y-%m')   AS dist_month,
                    DATE_FORMAT(dt.distribution_date, '%b %Y')   AS dist_label,
                    COUNT(DISTINCT dt.distribution_id)           AS num_distributions,
                    COUNT(DISTINCT dt.beneficiary_id)            AS unique_beneficiaries,
                    COUNT(DISTINCT dt.volunteer_id)              AS active_volunteers,
                    SUM(dt.quantity)                             AS total_distributed,
                    AVG(dt.quantity)                             AS avg_qty_per_dist,
                    MAX(dt.quantity)                             AS max_single_dist,
                    MIN(dt.quantity)                             AS min_single_dist
                FROM distributions dt
                GROUP BY DATE_FORMAT(dt.distribution_date, '%Y-%m'),
                         DATE_FORMAT(dt.distribution_date, '%b %Y')
            ),
            monthly_donations AS (
                SELECT
                    DATE_FORMAT(dn.donation_date, '%Y-%m')       AS don_month,
                    DATE_FORMAT(dn.donation_date, '%b %Y')       AS don_label,
                    COUNT(DISTINCT dn.donation_id)               AS num_donations,
                    SUM(dn.quantity)                             AS total_donated,
                    MAX(dn.quantity)                             AS max_single_donation,
                    MIN(dn.quantity)                             AS min_single_donation
                FROM donations dn
                GROUP BY DATE_FORMAT(dn.donation_date, '%Y-%m'),
                         DATE_FORMAT(dn.donation_date, '%b %Y')
            )
            SELECT
                COALESCE(md.dist_month,  mdn.don_month)          AS sort_month,
                COALESCE(md.dist_label,  mdn.don_label)          AS month_label,
                COALESCE(mdn.num_donations, 0)                   AS donations_received,
                COALESCE(mdn.total_donated, 0)                   AS total_donated,
                COALESCE(mdn.max_single_donation, 0)             AS max_donation,
                COALESCE(mdn.min_single_donation, 0)             AS min_donation,
                COALESCE(md.num_distributions, 0)                AS distributions_made,
                COALESCE(md.unique_beneficiaries, 0)             AS beneficiaries_served,
                COALESCE(md.active_volunteers, 0)                AS volunteers_deployed,
                COALESCE(md.total_distributed, 0)               AS total_distributed,
                ROUND(COALESCE(md.avg_qty_per_dist, 0), 2)       AS avg_per_distribution,
                COALESCE(md.max_single_dist, 0)                  AS max_distribution,
                COALESCE(md.min_single_dist, 0)                  AS min_distribution,
                (COALESCE(mdn.total_donated, 0) - COALESCE(md.total_distributed, 0)) AS monthly_net
            FROM monthly_distribution md
            LEFT JOIN monthly_donations mdn ON md.dist_month = mdn.don_month
            UNION
            SELECT
                mdn.don_month,
                mdn.don_label,
                mdn.num_donations,
                mdn.total_donated,
                mdn.max_single_donation,
                mdn.min_single_donation,
                0, 0, 0, 0, 0, 0, 0,
                mdn.total_donated
            FROM monthly_donations mdn
            WHERE mdn.don_month NOT IN (SELECT dist_month FROM monthly_distribution)
            ORDER BY sort_month ASC
        ");
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Unknown analytics type. Use: category_stock_summary, full_distribution_report, above_avg_beneficiaries, below_avg_stock, top_donors, monthly_ledger']);
}
?>
