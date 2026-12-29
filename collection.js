/* collection.js - Task 3: collection list (Heimora web shop)
 *
 * How it works:
 *  - every product element has the class "product" and the attributes
 *    data-id, data-name and data-price
 *  - inside it, a quantity field (.add-quantity) and a button (.add-button)
 *  - the list lives in the array "collection" (in memory only, no files)
 *  - the section #collection-section is rebuilt by renderCollection()
 *  - Sheet 5: "Add all to shopping cart" sends the list to the cart (postToCart in script.js)
 */

var COLLECTION_STORAGE_KEY = "heimoraCollectionList";
var collection = [];          // each entry: { id, name, price, quantity }

// Keep the collection list when customers move between search/category/product pages.
try {
    var savedCollection = JSON.parse(localStorage.getItem(COLLECTION_STORAGE_KEY) || "[]");
    if (Array.isArray(savedCollection)) {
        collection = savedCollection.filter(function (item) {
            return item && typeof item.id === "string" && typeof item.name === "string" &&
                Number.isFinite(Number(item.price)) && Number.isFinite(Number(item.quantity));
        });
    }
} catch (error) {
    collection = [];
}

function saveCollection() {
    try {
        localStorage.setItem(COLLECTION_STORAGE_KEY, JSON.stringify(collection));
    } catch (error) {
        // The list still works for the current page if browser storage is unavailable.
    }
}
var MIN_QUANTITY = 1;
var MAX_QUANTITY = 99;

var currencyFormat = new Intl.NumberFormat("en-IE", {
    style: "currency",
    currency: "EUR"
});

/* returns a valid whole number between MIN and MAX, or 0 if the input is not usable */
function parseQuantity(value) {
    var number = parseInt(value, 10);
    if (isNaN(number) || number < MIN_QUANTITY) {
        return 0;
    }
    return Math.min(number, MAX_QUANTITY);
}

function findItem(id) {
    for (var i = 0; i < collection.length; i++) {
        if (collection[i].id === id) {
            return collection[i];
        }
    }
    return null;
}

/* adds a product; if it is already in the list, only the quantity is increased */
function addToCollection(id, name, price, quantity) {
    var item = findItem(id);
    if (item) {
        item.quantity = Math.min(item.quantity + quantity, MAX_QUANTITY);
    } else {
        collection.push({ id: id, name: name, price: price, quantity: quantity });
    }
    saveCollection();
    renderCollection();
}

function removeFromCollection(id) {
    collection = collection.filter(function (item) {
        return item.id !== id;
    });
    saveCollection();
    renderCollection();
}

function clearCollection() {
    collection = [];
    saveCollection();
    renderCollection();
}

/* small helper: creates an element with text */
function createElement(tag, text) {
    var element = document.createElement(tag);
    if (text !== undefined) {
        element.textContent = text;
    }
    return element;
}

/* builds one table row for one item in the list */
function createRow(item) {
    var row = document.createElement("tr");

    row.appendChild(createElement("td", item.name));
    row.appendChild(createElement("td", currencyFormat.format(item.price)));

    // quantity can be changed directly in the list
    var quantityCell = document.createElement("td");
    var quantityInput = document.createElement("input");
    quantityInput.type = "number";
    quantityInput.className = "list-quantity";
    quantityInput.min = MIN_QUANTITY;
    quantityInput.max = MAX_QUANTITY;
    quantityInput.value = item.quantity;
    quantityInput.setAttribute("aria-label", "Quantity of " + item.name);
    quantityInput.addEventListener("change", function () {
        var newQuantity = parseQuantity(quantityInput.value);
        if (newQuantity === 0) {
            quantityInput.value = item.quantity;   // invalid input: restore old value
            return;
        }
        item.quantity = newQuantity;
        saveCollection();
        renderCollection();
    });
    quantityCell.appendChild(quantityInput);
    row.appendChild(quantityCell);

    row.appendChild(createElement("td", currencyFormat.format(item.price * item.quantity)));

    var removeCell = document.createElement("td");
    var removeButton = createElement("button", "Remove");
    removeButton.type = "button";
    removeButton.className = "remove-button";
    removeButton.addEventListener("click", function () {
        removeFromCollection(item.id);
    });
    removeCell.appendChild(removeButton);
    row.appendChild(removeCell);

    return row;
}

/* redraws the whole collection list from the array */
function renderCollection() {
    var container = document.getElementById("collection-content");
    if (!container) {
        return;
    }
    container.textContent = "";

    if (collection.length === 0) {
        container.appendChild(createElement("p", "Your collection list is empty. Use \"Add to collection list\" above to add products."));
        return;
    }

    var table = document.createElement("table");
    var head = document.createElement("thead");
    var headRow = document.createElement("tr");
    ["Product", "Price", "Quantity", "Subtotal", ""].forEach(function (title) {
        headRow.appendChild(createElement("th", title));
    });
    head.appendChild(headRow);
    table.appendChild(head);

    var body = document.createElement("tbody");
    var totalItems = 0;
    var totalPrice = 0;
    collection.forEach(function (item) {
        body.appendChild(createRow(item));
        totalItems += item.quantity;
        totalPrice += item.price * item.quantity;
    });
    table.appendChild(body);
    container.appendChild(table);

    var summary = createElement("p", "Items in total: " + totalItems + " | Total: " + currencyFormat.format(totalPrice));
    summary.className = "collection-summary";
    container.appendChild(summary);

    var buttons = document.createElement("div");
    buttons.className = "collection-buttons";

    var cartButton = createElement("button", "Add all to shopping cart");
    cartButton.type = "button";
    cartButton.className = "cart-button";
    cartButton.addEventListener("click", function () {
        addCollectionToCart(cartButton);
    });
    buttons.appendChild(cartButton);

    var clearButton = createElement("button", "Clear collection list");
    clearButton.type = "button";
    clearButton.className = "clear-button";
    clearButton.addEventListener("click", clearCollection);
    buttons.appendChild(clearButton);

    container.appendChild(buttons);
}

/* puts everything of the collection list into the shopping cart (script.js: postToCart) */
function addCollectionToCart(button) {
    var section = document.getElementById("collection-section");
    var data = new FormData();
    data.append("csrf", section.getAttribute("data-csrf"));
    data.append("action", "addmany");
    collection.forEach(function (item) {
        data.append("items[" + item.id + "]", item.quantity);
    });

    button.disabled = true;
    postToCart(data)
        .then(function (result) {
            if (result.ok) {
                // the products are in the cart now, so the list starts empty again
                collection = [];
                renderCollection();
                var container = document.getElementById("collection-content");
                showCartMessage(container.lastElementChild, true, result.message);
            } else {
                button.disabled = false;
                showCartMessage(button.parentNode, false, result.message);
            }
        })
        .catch(function () {
            button.disabled = false;
            showCartMessage(button.parentNode, false, "The shopping cart could not be reached. Please try again.");
        });
}

/* click on "add to collection list" for one product */
function handleAddClick(product) {
    var quantityInput = product.querySelector(".add-quantity");
    var message = product.querySelector(".add-message");
    var quantity = parseQuantity(quantityInput.value);

    if (quantity === 0) {
        message.textContent = "Please enter a quantity between " + MIN_QUANTITY + " and " + MAX_QUANTITY + ".";
        message.className = "add-message add-error";
        quantityInput.focus();
        return;
    }

    addToCollection(
        product.getAttribute("data-id"),
        product.getAttribute("data-name"),
        parseFloat(product.getAttribute("data-price")),
        quantity
    );
    message.textContent = quantity + " x added to the collection list.";
    message.className = "add-message add-ok";
    quantityInput.value = MIN_QUANTITY;
}

/* connect all "add to collection list" buttons on the current page */
function initCollection() {
    var products = document.querySelectorAll(".product");
    products.forEach(function (product) {
        var button = product.querySelector(".add-button");
        if (button) {
            button.addEventListener("click", function () {
                handleAddClick(product);
            });
        }
    });
    renderCollection();
}

document.addEventListener("DOMContentLoaded", initCollection);
