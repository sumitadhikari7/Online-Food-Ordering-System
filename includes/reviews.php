<?php

function published_reviews($conn)
{
    try {
        return $conn->query("SELECT r.display_name, r.rating, r.review_text FROM customer_reviews r
            JOIN orders o ON o.id = r.order_id
            WHERE r.approved_at IS NOT NULL AND o.status = 'completed'
            ORDER BY r.approved_at DESC, r.order_id DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1146) {
            throw $error;
        }
        return [];
    }
}
