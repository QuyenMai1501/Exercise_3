<?php
require_once 'Database.php';

class Search {
    public static function searchProduct($keyword) {
        $db = Database::connect();

        $stmt = $db->prepare("SELECT * FROM products WHERE name LIKE ?");
        $stmt->execute(["%$keyword%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}