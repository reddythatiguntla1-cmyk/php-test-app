
const bookList = document.getElementById("bookList");
const searchInput = document.getElementById("searchInput");
const cartCount = document.getElementById("cartCount");

let books = [];
let cart = 0;

async function loadBooks() {
    try {
        const response = await fetch("../backend/books.php");
        books = await response.json();
        displayBooks(books);
    } catch (error) {
        bookList.innerHTML = "<p>Unable to load books.</p>";
        console.error(error);
    }
}

function displayBooks(bookItems) {
    bookList.innerHTML = "";

    bookItems.forEach(book => {
        const card = document.createElement("div");
        card.className = "book-card";

        card.innerHTML = `
            <h2>${book.title}</h2>
            <p>Author: ${book.author}</p>
            <p>Price: ₹${book.price}</p>
            <button>Add to Cart</button>
        `;

        card.querySelector("button").addEventListener("click", () => {
            cart++;
            cartCount.textContent = cart;
        });

        bookList.appendChild(card);
    });
}

searchInput.addEventListener("input", () => {
    const search = searchInput.value.toLowerCase();

    const filteredBooks = books.filter(book =>
        book.title.toLowerCase().includes(search) ||
        book.author.toLowerCase().includes(search)
    );

    displayBooks(filteredBooks);
});

loadBooks();
