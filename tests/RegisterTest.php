<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../src/Register.php';

class RegisterTest extends TestCase {
    protected function setUp(): void {
        $db = Database::connect();
        $db->exec("DELETE FROM users WHERE email = 'test@example.com'");
        $db->exec("DELETE FROM users WHERE email = 'test2@example.com'");
        $db->exec("DELETE FROM users WHERE email = 'valid@test.com'");
        $db->exec("DELETE FROM users WHERE email = ''");
    }

    public function testRegisterUserSuccess() {
        $result = Register::registerUser('Test User', 'test@example.com', '123456');
        $this->assertTrue($result);
    }

    public function testRegisterDuplicateEmail() {
        Register::registerUser('Test User', 'test@example.com', '123456');
        $result = Register::registerUser('Test User', 'test@example.com', '123456');
        $this->assertFalse($result);
    }

    public function testRegisterWithEmptyName() {
        $result = Register::registerUser('', 'test2@example.com', '123456');
        $this->assertTrue($result);
    }

    public function testRegisterWithEmptyPassword() {
        $result = Register::registerUser('Test User', 'valid@example.com', '');
        $this->assertFalse($result);
    }

    public function testRegisterWithVeryLongName() {
        $longName = str_repeat('A', 100);
        $result = Register::registerUser($longName, 'test2@example.com', '123456');
        $this->assertTrue($result);
    }

    public function testRegisterWithSpecialCharactersInName() {
        $result = Register::registerUser('Test<>User', 'test2@example.com', '123456');
        $this->assertTrue($result);
    }

    public function testRegisterWithInvalidEmailFormat() {
        $result = Register::registerUser('Test User', 'notaemail', '123456');
        $this->assertFalse($result);
    }

    public function testRegisterWithVeryShortPassword() {
        $result = Register::registerUser('Test User', 'test2@example.com', '1');
        $this->assertTrue($result);
    }

    public function testRegisterWithVeryLongPassword() {
        $longPassword = str_repeat('A', 1000);
        $result = Register::registerUser('Test User', 'test2@example.com', $longPassword);
        $this->assertTrue($result);
    }

    public function testPasswordIsHashed() {
        $password = 'plaintext123';
        Register::registerUser('Test User', 'test2@example.com', $password);

        $db = Database::connect();
        $stmt = $db->prepare("SELECT password FROM users WHERE email = ?");
        $stmt->execute(['test2@example.com']);
        $storedPassword = $stmt->fetchColumn();

        $this->assertNotEquals($password, $storedPassword);
        $this->assertTrue(password_verify($password, $storedPassword));
    }
}