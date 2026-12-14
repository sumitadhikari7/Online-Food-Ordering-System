-- Run against the existing site database. Add a starter item only when the
-- menu has no matching name, including common variants such as Chicken Burger.
INSERT INTO `foods` (`name`, `description`, `price`, `photo`, `availability`, `category`)
SELECT seed.name, seed.description, seed.price, seed.photo, 'available', seed.category
FROM (
    SELECT 'Momo' AS name, 'Steamed momo with tomato achar' AS description,
           199 AS price, 'menu/momo.jpg' AS photo, 'Starters' AS category, 'momos?|मोमो' AS pattern
    UNION ALL
    SELECT 'Chicken Burger', 'Grilled chicken with lettuce and tomato in a toasted bun.',
           349, 'menu/chicken-burger.webp', 'Main Course', 'burgers?|बर्गर'
    UNION ALL
    SELECT 'Pizza', 'Special Pizza', 499, 'menu/pizza.jpg', 'Starters', 'pizzas?|पिज्जा|पिज़्ज़ा'
) AS seed
WHERE NOT EXISTS (
    SELECT 1 FROM `foods` AS food
    WHERE LOWER(food.name) REGEXP CONCAT('(^|[^[:alnum:]])(', seed.pattern, ')([^[:alnum:]]|$)')
);
