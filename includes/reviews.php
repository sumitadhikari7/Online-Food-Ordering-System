<?php

const HOMEPAGE_REVIEW_LIMIT = 6;

function published_reviews($conn)
{
    try {
        return $conn->query("SELECT r.order_id, r.display_name, r.rating, r.review_text FROM customer_reviews r
            JOIN orders o ON o.id = r.order_id
            WHERE r.approved_at IS NOT NULL AND o.status = 'completed'
            ORDER BY r.approved_at DESC, r.order_id DESC LIMIT " . HOMEPAGE_REVIEW_LIMIT)->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1146) {
            throw $error;
        }
        return [];
    }
}

function save_homepage_reviews($conn, $orderIds)
{
    $conn->begin_transaction();
    try {
        $available = $conn->query("SELECT r.order_id, o.status FROM customer_reviews r
            JOIN orders o ON o.id = r.order_id ORDER BY r.order_id FOR UPDATE")->fetch_all(MYSQLI_ASSOC);
        $completed = array_column(array_filter($available, static function ($review) {
            return $review['status'] === 'completed';
        }), 'order_id');
        if (array_diff($orderIds, $completed)) {
            $conn->rollback();
            return false;
        }

        if (!$orderIds) {
            $conn->query('UPDATE customer_reviews SET approved_at = NULL WHERE approved_at IS NOT NULL');
        } else {
            $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
            $stmt = $conn->prepare("UPDATE customer_reviews
                SET approved_at = CASE WHEN order_id IN ($placeholders) THEN COALESCE(approved_at, NOW()) ELSE NULL END");
            $stmt->bind_param(str_repeat('i', count($orderIds)), ...$orderIds);
            $stmt->execute();
        }
        $conn->commit();
        return true;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}
