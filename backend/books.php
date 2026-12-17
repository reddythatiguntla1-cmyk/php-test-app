<?php
header("Content-Type: application/json");

$requiredEnv = ["DB_HOST", "DB_PORT", "DB_NAME", "DB_USER", "PGPASSWORD"];
$missingEnv = array_values(array_filter(
    $requiredEnv,
    fn($name) => getenv($name) === false || getenv($name) === ""
));

if ($missingEnv) {
    error_log("books.php: missing environment variables: " . implode(", ", $missingEnv));
    http_response_code(500);
    echo json_encode(["error" => "Missing required environment variables: " . implode(", ", $missingEnv)]);
    exit;
}

$host = getenv("DB_HOST");
$port = getenv("DB_PORT");
$dbname = getenv("DB_NAME");
$user = getenv("DB_USER");
$password = getenv("PGPASSWORD");

$sampleBooks = [
    ["The Alchemist", "Paulo Coelho", "299.00"],
    ["Atomic Habits", "James Clear", "399.00"],
    ["Rich Dad Poor Dad", "Robert Kiyosaki", "350.00"],
    ["Wings of Fire", "A.P.J. Abdul Kalam", "250.00"],
];

try {
    $conn = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $conn->exec("CREATE TABLE IF NOT EXISTS books (
        id SERIAL PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        author VARCHAR(255) NOT NULL,
        price NUMERIC(10,2) NOT NULL
    )");

    $insert = $conn->prepare(
        "INSERT INTO books (title, author, price)
         SELECT :title, :author, :price
         WHERE NOT EXISTS (SELECT 1 FROM books WHERE title = :check)"
    );
    foreach ($sampleBooks as [$title, $author, $price]) {
        $insert->execute([
            ":title" => $title,
            ":author" => $author,
            ":price" => $price,
            ":check" => $title,
        ]);
    }

    $stmt = $conn->query("SELECT id, title, author, price FROM books ORDER BY id");
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($books);

} catch (PDOException $e) {
    error_log("books.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["error" => "Database unavailable. Check server configuration."]);
}