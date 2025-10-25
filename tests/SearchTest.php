<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../src/Search.php';

class SearchTest extends TestCase {
    // Thiết lập trước mỗi test: xóa dữ liệu test cũ và chèn một sản phẩm mẫu
    protected function setUp(): void {
        $db = Database::connect();
        $db->exec("DELETE FROM products WHERE name = 'Laptop'");
        $db->exec("DELETE FROM products WHERE name = 'Laptop Pro'");
        $db->exec("DELETE FROM products WHERE name = 'Phone+1'");
        $db->exec("DELETE FROM products WHERE name = '50%Discount'");
        // Chèn một bản ghi mẫu để các test có dữ liệu để tìm
        $db->exec("INSERT INTO products (name, description) VALUES ('Laptop', 'Gaming laptop')");
    }

    // Kiểm tra tìm thấy kết quả khi tìm chính xác tên sản phẩm
    public function testSearchFound() {
        $results = Search::searchProduct('Laptop');
        $this->assertNotEmpty($results);
    }

    // Kiểm tra không tìm thấy khi từ khóa không tồn tại
    public function testSearchNotFound() {
        $results = Search::searchProduct('NonExistentProduct');
        $this->assertEmpty($results);
    }

    // Kiểm tra khớp một phần của tên (substring)
    public function testSearchPartialMatch() {
        $results = Search::searchProduct('top'); // substring of "Laptop"
        $this->assertNotEmpty($results);
    }

    // Kiểm tra tìm kiếm không phân biệt hoa thường (nếu DB/collation hỗ trợ)
    public function testSearchCaseInsensitive() {
        $results = Search::searchProduct('laptop'); // different case
        $this->assertNotEmpty($results);
    }

    // Kiểm tra khi keyword rỗng => LIKE '%%' trả về mọi hàng, đảm bảo trả về mảng
    public function testSearchEmptyKeywordReturnsAll() {
        $results = Search::searchProduct(''); // LIKE '%%' -> all rows
        $this->assertIsArray($results);
        $this->assertGreaterThanOrEqual(1, count($results));
    }

    // Kiểm tra trả về nhiều kết quả khi có nhiều sản phẩm phù hợp
    public function testSearchMultipleResults() {
        $db = Database::connect();
        $db->exec("INSERT INTO products (name, description) VALUES ('Laptop Pro', 'High-end laptop')");
        $results = Search::searchProduct('Laptop');
        $this->assertGreaterThanOrEqual(2, count($results));
    }

    // Kiểm tra rằng tìm kiếm chỉ so sánh với trường name, không so sánh với description
    public function testSearchDoesNotMatchDescription() {
        $results = Search::searchProduct('Gaming'); // "Gaming" is in description only
        $this->assertEmpty($results);
    }

    // Kiểm tra tìm kiếm với ký tự đặc biệt trong tên sản phẩm
    public function testSearchWithSpecialCharacters() {
        $db = Database::connect();
        $db->exec("INSERT INTO products (name, description) VALUES ('Phone+1', 'Special chars')");
        $results = Search::searchProduct('Phone+1');
        $this->assertNotEmpty($results);
    }

    // Kiểm tra payload cố gắng SQL injection không gây hại nhờ prepared statement
    public function testSearchSqlInjectionAttemptDoesNotDropTable() {
        $db = Database::connect();
        $payload = "Laptop'; DROP TABLE products; --";
        $results = Search::searchProduct($payload);
        $this->assertIsArray($results);

        // đảm bảo bảng products vẫn tồn tại và có ít nhất một hàng
        $stmt = $db->query("SELECT COUNT(*) FROM products");
        $count = $stmt->fetchColumn();
        $this->assertGreaterThanOrEqual(1, $count);
    }

    // Kiểm tra truyền null làm keyword (hàm nên xử lý hoặc trả về mảng rỗng/mảng)
    public function testSearchWithNullKeyword() {
        $results = Search::searchProduct(null);
        $this->assertIsArray($results);
        $this->assertGreaterThanOrEqual(1, count($results));
    }
}