<?php
// Admin page: a report on all business data from the first order until today.
$needRole = "admin";
$pageTitle = "Business report";
include "header.php";

// Small helper for this page: runs a query that gives back one number
function oneNumber($db, $sql) {
    return fetchAll($db, $sql)[0]["n"] ?? 0;
}

// ---------- Customers ----------
$customers   = oneNumber($db, "SELECT COUNT(*) AS n FROM users WHERE role = 'client' AND is_active = 1");
$activeUsers = oneNumber($db, "SELECT COUNT(DISTINCT user_id) AS n FROM subscriptions WHERE status = 'active' AND start_date <= CURDATE()");
$firstDay    = oneNumber($db, "SELECT MIN(date_requested) AS n FROM pickup_requests");

// ---------- Collectors ----------
// Pickups that were rejected or cancelled are not counted: nobody collected anything
$collectors = fetchAll($db, "SELECT c.company_id, c.company_name, COUNT(r.request_id) AS total
    FROM collection_companies c
    LEFT JOIN pickup_requests r ON r.company_id = c.company_id AND r.status IN ('pending', 'accepted', 'completed')
    GROUP BY c.company_id
    ORDER BY total DESC, c.company_name");
// The list is sorted by number of pickups, so the first one is the most popular
$topCollector = $collectors && $collectors[0]["total"] > 0 ? $collectors[0] : null;

// ---------- Orders ----------
$totalOrders     = oneNumber($db, "SELECT COUNT(*) AS n FROM pickup_requests");
$scheduledOrders = oneNumber($db, "SELECT COUNT(*) AS n FROM pickup_requests WHERE request_type = 'scheduled'");
$extraOrders     = oneNumber($db, "SELECT COUNT(*) AS n FROM pickup_requests WHERE request_type = 'immediate'");
$completed       = oneNumber($db, "SELECT COUNT(*) AS n FROM pickup_requests WHERE status = 'completed'");
$pending         = oneNumber($db, "SELECT COUNT(*) AS n FROM pickup_requests WHERE status = 'pending'");
$accepted        = oneNumber($db, "SELECT COUNT(*) AS n FROM pickup_requests WHERE status = 'accepted'");
$rejected        = oneNumber($db, "SELECT COUNT(*) AS n FROM pickup_requests WHERE status = 'rejected'");
$cancelled       = oneNumber($db, "SELECT COUNT(*) AS n FROM pickup_requests WHERE status = 'cancelled'");

// ---------- Money ----------
// Only money that was paid and not refunded
$revenue = oneNumber($db, "SELECT SUM(amount) AS n FROM payments WHERE status = 'paid'");
$refunds = oneNumber($db, "SELECT SUM(amount) AS n FROM payments WHERE status = 'refunded'");
$nyansapoEarnings = $revenue * $nyansapoShare;
$collectorEarnings = $revenue - $nyansapoEarnings;

// ---------- Locations ----------
$areas = coveredAreas($db);
?>
        <div class="narrow">
            <h1 class="center">Business report</h1>
            <p class="intro center">Report on all business data from the beginning of operations till date.</p>

            <section class="panel report">
                <h2>Nyansapo business report</h2>
                <p>Date: <?= $firstDay ? date("d/m/Y", strtotime($firstDay)) : "No orders yet" ?> - <?= date("d/m/Y") ?></p>

                <h3>Customers</h3>
                <p><?= $customers ?> users signed up<br>
                   Active users: <?= $activeUsers ?> (users subscribed to scheduled pickups)</p>

                <h3>Collectors</h3>
                <p>All collectors signed up:</p>
                <ul>
                    <?php foreach ($collectors as $c) { ?>
                    <li><?= e($c["company_name"]) ?> (<?= $c["total"] ?> pickups)</li>
                    <?php } ?>
                </ul>
                <?php if ($topCollector) { ?>
                <p>Most popular collector: <?= e($topCollector["company_name"]) ?><br>
                   Most popular location for this collector: <?= e(popularCity($db, $topCollector["company_id"])) ?><br>
                   Total number of pickups: <?= $topCollector["total"] ?></p>
                <?php } ?>

                <h3>Orders</h3>
                <p>Total number of orders: <?= $totalOrders ?><br>
                   Total number of scheduled pickups: <?= $scheduledOrders ?><br>
                   Total number of additional pickups: <?= $extraOrders ?><br>
                   Completed: <?= $completed ?> · Accepted, not collected yet: <?= $accepted ?> · Waiting for the company: <?= $pending ?><br>
                   Rejected: <?= $rejected ?> · Cancelled (plan stopped): <?= $cancelled ?><br>
                   Most popular location (all collectors): <?= e(popularCity($db)) ?></p>

                <h3>Finances</h3>
                <p>Total revenue generated: GH₵ <?= number_format($revenue, 2) ?><br>
                   Collector earnings: GH₵ <?= number_format($collectorEarnings, 2) ?><br>
                   Nyansapo earnings: GH₵ <?= number_format($nyansapoEarnings, 2) ?><br>
                   Refunded to clients: GH₵ <?= number_format($refunds, 2) ?> (not part of the revenue)</p>
                <p class="form-note">Calculated from total revenue generated. Nyansapo earnings: <?= $nyansapoShare * 100 ?>% of total revenue.</p>

                <h3>Locations covered</h3>
                <ul>
                    <?php foreach ($areas as $a) { ?>
                    <li><?= e($a) ?></li>
                    <?php } ?>
                </ul>
            </section>
        </div>
<?php include "footer.php"; ?>
