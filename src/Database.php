<?php 
class Database {
    public static function connect() {
        return new PDO('mysql:host=localhost;dbname=shop;charset=utf8mb4', 'root', 'Quyen_1501');
    }
}